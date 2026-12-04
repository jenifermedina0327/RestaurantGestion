<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: ../autenticacion/login_admin.php");
    exit;
}

require_once "../../config/conexion.php";

function e($valor)
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}

function dinero($valor)
{
    return "Gs. " . number_format((float)$valor, 0, ",", ".");
}

function etiquetaEstado($estado)
{
    $etiquetas = ["En Preparacion" => "En preparación", "En Camino" => "En camino"];
    return $etiquetas[$estado] ?? $estado;
}

function claseEstado($estado)
{
    $estado = strtr(mb_strtolower(trim($estado), "UTF-8"), "áéíóú", "aeiou");
    return str_replace(" ", "-", $estado);
}

$busqueda  = trim($_GET["q"] ?? "");
$filtro    = $_GET["filtro"] ?? "";
$resultado = $_GET["resultado"] ?? "";
$idVer     = (int)($_GET["ver"] ?? 0);

if (!in_array($filtro, ["", "activos", "inactivos"], true)) {
    $filtro = "";
}

// Contadores
$conteo = $pdo->query("
    SELECT COUNT(*) AS total,
           COALESCE(SUM(activo = 1), 0) AS activos,
           COALESCE(SUM(activo = 0), 0) AS inactivos
    FROM clientes
")->fetch();

// Listado con búsqueda y filtro
$sql = "
    SELECT c.id_cliente, c.nombre, c.email, c.telefono, c.fecha_registro, c.activo,
           COUNT(p.id_pedido) AS total_pedidos,
           COALESCE(SUM(CASE WHEN p.estado <> 'Cancelado' THEN p.total END), 0) AS total_gastado
    FROM clientes c
    LEFT JOIN pedidos p ON p.id_cliente = c.id_cliente
";

$condiciones = [];
$parametros  = [];

if ($busqueda !== "") {
    $condiciones[] = "(c.nombre LIKE ? OR c.email LIKE ? OR c.telefono LIKE ?)";
    $like = "%" . addcslashes($busqueda, "%_\\") . "%";
    array_push($parametros, $like, $like, $like);
}

if ($filtro === "activos") {
    $condiciones[] = "c.activo = 1";
} elseif ($filtro === "inactivos") {
    $condiciones[] = "c.activo = 0";
}

if ($condiciones) {
    $sql .= " WHERE " . implode(" AND ", $condiciones);
}

$sql .= " GROUP BY c.id_cliente ORDER BY c.nombre ASC LIMIT 200";

$stmt = $pdo->prepare($sql);
$stmt->execute($parametros);
$clientes = $stmt->fetchAll();

// Detalle de un cliente
$clienteVer = null;
$pedidosVer = [];

if ($idVer > 0) {
    $stmt = $pdo->prepare("SELECT * FROM clientes WHERE id_cliente = ?");
    $stmt->execute([$idVer]);
    $clienteVer = $stmt->fetch();

    if ($clienteVer) {
        $stmt = $pdo->prepare("
            SELECT id_pedido, fecha_hora, estado, total, metodo_pago, estado_pago
            FROM pedidos
            WHERE id_cliente = ?
            ORDER BY fecha_hora DESC
        ");
        $stmt->execute([$idVer]);
        $pedidosVer = $stmt->fetchAll();
    }
}

$mensajes = [
    "activado"        => ["exito", "El cliente fue activado. Ya puede iniciar sesión y hacer pedidos."],
    "desactivado"     => ["exito", "El cliente fue desactivado. Ya no podrá iniciar sesión ni hacer pedidos."],
    "no_existe"       => ["error", "El cliente indicado no existe."],
    "datos_invalidos" => ["error", "Los datos enviados no son válidos."],
    "error"           => ["error", "Ocurrió un error al realizar la operación."],
];

$parametrosLista = array_filter(["q" => $busqueda, "filtro" => $filtro]);
$queryLista = $parametrosLista ? "?" . http_build_query($parametrosLista) : "";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de clientes | Mesa &amp; Sazón</title>

    <link rel="stylesheet" href="../../assets/css/estilos.css">
    <link rel="stylesheet" href="../../assets/css/autenticacion.css">
    <link rel="stylesheet" href="../../assets/css/gestion.css">
</head>
<body>

<header class="encabezado">

    <a href="inicio.php" class="logo">
        <span class="logo-icono">🍴</span>
        <span>Mesa &amp; Sazón</span>
    </a>

    <a href="inicio.php" class="boton boton-admin" style="padding: 10px 16px;">
        Volver al panel
    </a>

</header>

<main class="gestion-contenedor">

    <div class="gestion-encabezado">
        <h1>Gestión de clientes</h1>
        <p>Consulta los clientes registrados, su historial de pedidos y controla su acceso.</p>
    </div>

    <?php if (isset($mensajes[$resultado])): ?>
        <p class="mensaje mensaje-<?= $mensajes[$resultado][0] ?>">
            <?= e($mensajes[$resultado][1]) ?>
        </p>
    <?php endif; ?>

    <!-- BÚSQUEDA Y FILTROS -->

    <form method="GET" action="clientes.php" class="buscador">
        <input type="hidden" name="filtro" value="<?= e($filtro) ?>">
        <input type="search" name="q" value="<?= e($busqueda) ?>"
               placeholder="Buscar por nombre, correo o teléfono...">
        <button type="submit" class="gestion-boton">Buscar</button>
    </form>

    <nav class="pedidos-filtros">
        <a href="clientes.php<?= $busqueda !== "" ? "?q=" . urlencode($busqueda) : "" ?>"
           class="<?= $filtro === "" ? "activo" : "" ?>">
            Todos <span><?= (int)$conteo["total"] ?></span>
        </a>
        <a href="clientes.php?filtro=activos<?= $busqueda !== "" ? "&q=" . urlencode($busqueda) : "" ?>"
           class="<?= $filtro === "activos" ? "activo" : "" ?>">
            Activos <span><?= (int)$conteo["activos"] ?></span>
        </a>
        <a href="clientes.php?filtro=inactivos<?= $busqueda !== "" ? "&q=" . urlencode($busqueda) : "" ?>"
           class="<?= $filtro === "inactivos" ? "activo" : "" ?>">
            Inactivos <span><?= (int)$conteo["inactivos"] ?></span>
        </a>
    </nav>

    <!-- DETALLE -->

    <?php if ($idVer > 0 && !$clienteVer): ?>

        <p class="mensaje mensaje-error">El cliente #<?= $idVer ?> no existe.</p>

    <?php elseif ($clienteVer): ?>

        <?php
            $pedidosValidos = array_filter($pedidosVer, fn($p) => $p["estado"] !== "Cancelado");
            $gastado = array_sum(array_column($pedidosValidos, "total"));
        ?>

        <section class="gestion-panel">

            <div class="pedido-detalle-titulo">
                <h2><?= e($clienteVer["nombre"]) ?></h2>
                <span class="gestion-estado <?= $clienteVer["activo"] ? "disponible" : "no-disponible" ?>">
                    <?= $clienteVer["activo"] ? "Activo" : "Inactivo" ?>
                </span>
            </div>

            <div class="pedido-datos">
                <div>
                    <small>Correo</small>
                    <strong><?= e($clienteVer["email"]) ?></strong>
                </div>
                <div>
                    <small>Teléfono</small>
                    <strong><?= e($clienteVer["telefono"]) ?></strong>
                </div>
                <div>
                    <small>Dirección</small>
                    <strong><?= e($clienteVer["direccion"]) ?></strong>
                </div>
                <div>
                    <small>Cliente desde</small>
                    <strong><?= e(date("d/m/Y", strtotime($clienteVer["fecha_registro"]))) ?></strong>
                </div>
                <div>
                    <small>Pedidos realizados</small>
                    <strong><?= count($pedidosVer) ?></strong>
                </div>
                <div>
                    <small>Total gastado</small>
                    <strong><?= dinero($gastado) ?></strong>
                    <span>sin contar pedidos cancelados</span>
                </div>
            </div>

            <h3 class="pedido-historial-titulo" style="margin-top: 0;">Historial de pedidos</h3>

            <?php if (count($pedidosVer) > 0): ?>

                <div class="gestion-tabla-contenedor">
                    <table class="gestion-tabla">
                        <thead>
                            <tr>
                                <th>N.º</th>
                                <th>Fecha</th>
                                <th>Total</th>
                                <th>Pago</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pedidosVer as $pedido): ?>
                                <tr>
                                    <td>#<?= (int)$pedido["id_pedido"] ?></td>
                                    <td><?= e(date("d/m/Y H:i", strtotime($pedido["fecha_hora"]))) ?></td>
                                    <td><?= dinero($pedido["total"]) ?></td>
                                    <td>
                                        <?= e($pedido["metodo_pago"]) ?><br>
                                        <span class="gestion-estado <?= $pedido["estado_pago"] === "Pagado" ? "disponible" : "no-disponible" ?>">
                                            <?= e($pedido["estado_pago"]) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="pedido-badge estado-<?= claseEstado($pedido["estado"]) ?>">
                                            <?= e(etiquetaEstado($pedido["estado"])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="gestion-acciones">
                                            <a class="gestion-editar" href="pedidos.php?ver=<?= (int)$pedido["id_pedido"] ?>">
                                                Ver pedido
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php else: ?>

                <p class="gestion-vacio">Este cliente todavía no ha realizado pedidos.</p>

            <?php endif; ?>

            <div class="gestion-acciones" style="margin-top: 22px;">

                <form action="../../controller/cliente_admin.php" method="POST"
                      <?php if ($clienteVer["activo"]): ?>
                          onsubmit="return confirm('¿Desactivar a este cliente? No podrá iniciar sesión ni hacer pedidos.');"
                      <?php endif; ?>>
                    <input type="hidden" name="accion" value="cambiar_activo">
                    <input type="hidden" name="id_cliente" value="<?= (int)$clienteVer["id_cliente"] ?>">
                    <input type="hidden" name="volver_a" value="detalle">
                    <input type="hidden" name="q" value="<?= e($busqueda) ?>">
                    <input type="hidden" name="filtro" value="<?= e($filtro) ?>">
                    <button type="submit" class="<?= $clienteVer["activo"] ? "gestion-desactivar" : "gestion-activar" ?>">
                        <?= $clienteVer["activo"] ? "Desactivar cliente" : "Activar cliente" ?>
                    </button>
                </form>

                <a class="gestion-editar" href="clientes.php<?= $queryLista ?>">Cerrar detalle</a>

            </div>

        </section>

    <?php endif; ?>

    <!-- LISTADO -->

    <section class="gestion-panel">

        <h2>Clientes registrados</h2>

        <?php if (count($clientes) > 0): ?>

            <div class="gestion-tabla-contenedor">
                <table class="gestion-tabla">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Contacto</th>
                            <th>Registro</th>
                            <th>Pedidos</th>
                            <th>Total gastado</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clientes as $c): ?>
                            <tr>
                                <td><?= e($c["nombre"]) ?></td>
                                <td>
                                    <?= e($c["email"]) ?><br>
                                    <small><?= e($c["telefono"]) ?></small>
                                </td>
                                <td><?= e(date("d/m/Y", strtotime($c["fecha_registro"]))) ?></td>
                                <td><?= (int)$c["total_pedidos"] ?></td>
                                <td><?= dinero($c["total_gastado"]) ?></td>
                                <td>
                                    <span class="gestion-estado <?= $c["activo"] ? "disponible" : "no-disponible" ?>">
                                        <?= $c["activo"] ? "Activo" : "Inactivo" ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="gestion-acciones">

                                        <a class="gestion-editar"
                                           href="clientes.php?ver=<?= (int)$c["id_cliente"] ?><?= $parametrosLista ? "&" . http_build_query($parametrosLista) : "" ?>">
                                            Ver detalle
                                        </a>

                                        <form action="../../controller/cliente_admin.php" method="POST" style="display:inline;">
                                            <input type="hidden" name="accion" value="cambiar_activo">
                                            <input type="hidden" name="id_cliente" value="<?= (int)$c["id_cliente"] ?>">
                                            <input type="hidden" name="q" value="<?= e($busqueda) ?>">
                                            <input type="hidden" name="filtro" value="<?= e($filtro) ?>">
                                            <button type="submit" class="<?= $c["activo"] ? "gestion-desactivar" : "gestion-activar" ?>">
                                                <?= $c["activo"] ? "Desactivar" : "Activar" ?>
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <p class="gestion-vacio">No se encontraron clientes.</p>

        <?php endif; ?>

    </section>

</main>

</body>
</html>
