<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: ../autenticacion/login_admin.php");
    exit;
}

require_once "../../config/conexion.php";

// Debe coincidir con controller/pedido_admin.php y con la base de datos.
$estadosPedido = ["Pendiente", "En Preparacion", "En Camino", "Entregado", "Cancelado"];
$estadosPago   = ["Pendiente", "Pagado"];
$estadosFinales = ["Entregado", "Cancelado"];

function e($valor)
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}

function dinero($valor)
{
    return "Gs. " . number_format((float)$valor, 0, ",", ".");
}

// Texto que ve el administrador (en la BD se guarda sin tilde)
function etiquetaEstado($estado)
{
    $etiquetas = [
        "En Preparacion" => "En preparación",
        "En Camino"      => "En camino",
    ];

    return $etiquetas[$estado] ?? $estado;
}

// "En Preparacion" -> "en-preparacion" (para usarlo como clase CSS)
function claseEstado($estado)
{
    $estado = strtr(mb_strtolower(trim($estado), "UTF-8"), "áéíóú", "aeiou");
    return str_replace(" ", "-", $estado);
}

$filtro    = $_GET["filtro"] ?? "";
$resultado = $_GET["resultado"] ?? "";
$busqueda  = trim($_GET["q"] ?? "");
$idVer     = (int)($_GET["ver"] ?? 0);

if ($filtro !== "" && !in_array($filtro, $estadosPedido, true)) {
    $filtro = "";
}

// Contadores por estado
$conteos = array_fill_keys($estadosPedido, 0);

foreach ($pdo->query("SELECT estado, COUNT(*) AS total FROM pedidos GROUP BY estado") as $fila) {
    $conteos[$fila["estado"]] = (int)$fila["total"];
}

$totalPedidos = array_sum($conteos);

// Listado de pedidos (con filtro opcional)
$sql = "
    SELECT p.id_pedido, p.fecha_hora, p.estado, p.total,
           p.metodo_pago, p.estado_pago, c.nombre AS cliente_nombre,
           r.nombre AS repartidor_nombre
    FROM pedidos p
    INNER JOIN clientes c ON c.id_cliente = p.id_cliente
    LEFT JOIN repartidores r ON r.id_repartidor = p.id_repartidor
";

$parametros = [];
$condiciones = [];

if ($filtro !== "") {
    $condiciones[] = "p.estado = ?";
    $parametros[] = $filtro;
}

// Búsqueda por número de pedido o nombre del cliente
if ($busqueda !== "") {
    $condiciones[] = "(p.id_pedido = ? OR c.nombre LIKE ?)";
    $parametros[] = (int)ltrim($busqueda, "#");
    $parametros[] = "%" . addcslashes($busqueda, "%_\\") . "%";
}

if ($condiciones) {
    $sql .= " WHERE " . implode(" AND ", $condiciones);
}

$sql .= " ORDER BY p.fecha_hora DESC LIMIT 200";

$stmt = $pdo->prepare($sql);
$stmt->execute($parametros);
$pedidos = $stmt->fetchAll();

// Detalle del pedido seleccionado
$pedidoVer = null;
$itemsVer  = [];
$repartidoresVer = [];
$historialVer = [];

if ($idVer > 0) {
    $stmt = $pdo->prepare("
        SELECT p.*, c.nombre AS cliente_nombre, c.email AS cliente_email,
               r.nombre AS repartidor_nombre, r.telefono AS repartidor_telefono
        FROM pedidos p
        INNER JOIN clientes c ON c.id_cliente = p.id_cliente
        LEFT JOIN repartidores r ON r.id_repartidor = p.id_repartidor
        WHERE p.id_pedido = ?
    ");
    $stmt->execute([$idVer]);
    $pedidoVer = $stmt->fetch();

    if ($pedidoVer) {
        $stmt = $pdo->prepare("
            SELECT nombre_plato, cantidad, precio_unitario, subtotal
            FROM detalle_pedidos
            WHERE id_pedido = ?
        ");
        $stmt->execute([$idVer]);
        $itemsVer = $stmt->fetchAll();

        // Repartidores que se pueden asignar: los disponibles y el ya asignado.
        $stmt = $pdo->prepare("
            SELECT id_repartidor, nombre, vehiculo
            FROM repartidores
            WHERE estado = 'Disponible' OR id_repartidor = ?
            ORDER BY nombre
        ");
        $stmt->execute([$pedidoVer["id_repartidor"] ?? 0]);
        $repartidoresVer = $stmt->fetchAll();

        // Historial de cambios de estado
        $stmt = $pdo->prepare("
            SELECT h.estado_anterior, h.estado_nuevo, h.fecha_cambio,
                   a.nombre AS administrador
            FROM historial_estados_pedido h
            LEFT JOIN administradores a ON a.id_administrador = h.id_administrador
            WHERE h.id_pedido = ?
            ORDER BY h.fecha_cambio DESC, h.id_historial DESC
        ");
        $stmt->execute([$idVer]);
        $historialVer = $stmt->fetchAll();
    }
}

$mensajes = [
    "estado_actualizado" => ["exito", "El estado del pedido se actualizó correctamente."],
    "pago_actualizado"   => ["exito", "El estado del pago se actualizó correctamente."],
    "sin_cambios"        => ["error", "No hay ningún cambio que guardar."],
    "falta_repartidor"   => ["error", "Asigna un repartidor antes de marcar el pedido como En camino."],
    "repartidor_requerido" => ["error", "No puedes quitar el repartidor de un pedido que está en camino."],
    "repartidor_no_disponible" => ["error", "El repartidor seleccionado ya no está disponible."],
    "repartidor_asignado" => ["exito", "El repartidor se asignó correctamente."],
    "repartidor_quitado" => ["exito", "Se quitó el repartidor del pedido."],
    "finalizado"         => ["error", "Este pedido ya está finalizado y no puede modificarse."],
    "no_existe"          => ["error", "El pedido indicado no existe."],
    "datos_invalidos"    => ["error", "Los datos enviados no son válidos."],
    "error"              => ["error", "Ocurrió un error al realizar la operación."],
];

$queryFiltro = $filtro !== "" ? "&filtro=" . urlencode($filtro) : "";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de pedidos | Mesa &amp; Sazón</title>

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
        <h1>Gestión de pedidos</h1>
        <p>Consulta los pedidos recibidos y actualiza su estado de preparación, entrega y pago.</p>
    </div>

    <?php if (isset($mensajes[$resultado])): ?>
        <p class="mensaje mensaje-<?= $mensajes[$resultado][0] ?>">
            <?= e($mensajes[$resultado][1]) ?>
        </p>
    <?php endif; ?>

    <!-- BÚSQUEDA -->

    <form method="GET" action="pedidos.php" class="buscador">
        <input type="hidden" name="filtro" value="<?= e($filtro) ?>">
        <input type="search" name="q" value="<?= e($busqueda) ?>"
               placeholder="Buscar por número de pedido o nombre del cliente...">
        <button type="submit" class="gestion-boton">Buscar</button>
    </form>

    <!-- FILTROS POR ESTADO -->

    <nav class="pedidos-filtros">
        <a href="pedidos.php" class="<?= $filtro === "" ? "activo" : "" ?>">
            Todos <span><?= $totalPedidos ?></span>
        </a>

        <?php foreach ($estadosPedido as $estado): ?>
            <a href="pedidos.php?filtro=<?= urlencode($estado) ?>"
               class="<?= $filtro === $estado ? "activo" : "" ?>">
                <?= e(etiquetaEstado($estado)) ?> <span><?= $conteos[$estado] ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <!-- DETALLE DEL PEDIDO SELECCIONADO -->

    <?php if ($idVer > 0 && !$pedidoVer): ?>

        <p class="mensaje mensaje-error">El pedido #<?= $idVer ?> no existe.</p>

    <?php elseif ($pedidoVer): ?>

        <?php $bloqueado = in_array($pedidoVer["estado"], $estadosFinales, true); ?>

        <section class="gestion-panel">

            <div class="pedido-detalle-titulo">
                <h2>Pedido #<?= (int)$pedidoVer["id_pedido"] ?></h2>
                <span class="pedido-badge estado-<?= claseEstado($pedidoVer["estado"]) ?>">
                    <?= e(etiquetaEstado($pedidoVer["estado"])) ?>
                </span>
            </div>

            <div class="pedido-datos">
                <div>
                    <small>Cliente</small>
                    <strong><?= e($pedidoVer["cliente_nombre"]) ?></strong>
                    <span><?= e($pedidoVer["cliente_email"]) ?></span>
                </div>
                <div>
                    <small>Fecha</small>
                    <strong><?= e(date("d/m/Y H:i", strtotime($pedidoVer["fecha_hora"]))) ?></strong>
                </div>
                <div>
                    <small>Teléfono de contacto</small>
                    <strong><?= e($pedidoVer["telefono_contacto"]) ?></strong>
                </div>
                <div>
                    <small>Dirección de entrega</small>
                    <strong><?= e($pedidoVer["direccion_entrega"]) ?></strong>
                </div>
                <div>
                    <small>Pago</small>
                    <strong><?= e($pedidoVer["metodo_pago"]) ?></strong>
                    <span><?= e($pedidoVer["estado_pago"]) ?>
                        <?php if (!empty($pedidoVer["referencia_pago"])): ?>
                            · <?= e($pedidoVer["referencia_pago"]) ?>
                        <?php endif; ?>
                    </span>
                    <?php if ($pedidoVer["metodo_pago"] === "Efectivo" && $pedidoVer["efectivo_recibido"] !== null): ?>
                        <span>Paga con <?= dinero($pedidoVer["efectivo_recibido"]) ?> · Llevar vuelto: <strong style="display:inline;"><?= dinero($pedidoVer["vuelto"]) ?></strong></span>
                    <?php endif; ?>
                </div>
                <div>
                    <small>Repartidor</small>
                    <?php if (!empty($pedidoVer["repartidor_nombre"])): ?>
                        <strong><?= e($pedidoVer["repartidor_nombre"]) ?></strong>
                        <span><?= e($pedidoVer["repartidor_telefono"]) ?></span>
                    <?php else: ?>
                        <strong>Sin asignar</strong>
                    <?php endif; ?>
                </div>
                <?php if (!empty($pedidoVer["observaciones"])): ?>
                    <div>
                        <small>Observaciones</small>
                        <strong><?= e($pedidoVer["observaciones"]) ?></strong>
                    </div>
                <?php endif; ?>
            </div>

            <div class="gestion-tabla-contenedor">
                <table class="gestion-tabla">
                    <thead>
                        <tr>
                            <th>Plato</th>
                            <th>Cantidad</th>
                            <th>Precio unitario</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($itemsVer as $item): ?>
                            <tr>
                                <td><?= e($item["nombre_plato"]) ?></td>
                                <td><?= (int)$item["cantidad"] ?></td>
                                <td><?= dinero($item["precio_unitario"]) ?></td>
                                <td><?= dinero($item["subtotal"]) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr>
                            <td colspan="3"><strong>Total</strong></td>
                            <td><strong><?= dinero($pedidoVer["total"]) ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <?php if ($bloqueado): ?>

                <p class="gestion-vacio" style="margin-top: 20px;">
                    Este pedido está <?= e(mb_strtolower(etiquetaEstado($pedidoVer["estado"]), "UTF-8")) ?> y ya no puede modificarse.
                </p>

            <?php else: ?>

                <div class="pedido-formularios">

                    <form action="../../controller/pedido_admin.php" method="POST">
                        <input type="hidden" name="accion" value="cambiar_estado">
                        <input type="hidden" name="id_pedido" value="<?= (int)$pedidoVer["id_pedido"] ?>">
                        <input type="hidden" name="filtro" value="<?= e($filtro) ?>">

                        <label for="estado">Estado del pedido</label>
                        <div class="pedido-formulario-fila">
                            <select name="estado" id="estado">
                                <?php foreach ($estadosPedido as $estado): ?>
                                    <option value="<?= e($estado) ?>"
                                        <?= $estado === $pedidoVer["estado"] ? "selected" : "" ?>>
                                        <?= e(etiquetaEstado($estado)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="gestion-boton">Actualizar</button>
                        </div>
                    </form>

                    <form action="../../controller/pedido_admin.php" method="POST">
                        <input type="hidden" name="accion" value="cambiar_pago">
                        <input type="hidden" name="id_pedido" value="<?= (int)$pedidoVer["id_pedido"] ?>">
                        <input type="hidden" name="filtro" value="<?= e($filtro) ?>">

                        <label for="estado_pago">Estado del pago</label>
                        <div class="pedido-formulario-fila">
                            <select name="estado_pago" id="estado_pago">
                                <?php foreach ($estadosPago as $estadoPago): ?>
                                    <option value="<?= e($estadoPago) ?>"
                                        <?= $estadoPago === $pedidoVer["estado_pago"] ? "selected" : "" ?>>
                                        <?= e($estadoPago) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="gestion-boton">Actualizar</button>
                        </div>
                    </form>

                    <form action="../../controller/pedido_admin.php" method="POST">
                        <input type="hidden" name="accion" value="asignar_repartidor">
                        <input type="hidden" name="id_pedido" value="<?= (int)$pedidoVer["id_pedido"] ?>">
                        <input type="hidden" name="filtro" value="<?= e($filtro) ?>">

                        <label for="id_repartidor">Repartidor</label>
                        <div class="pedido-formulario-fila">
                            <select name="id_repartidor" id="id_repartidor">
                                <option value="0">— Sin repartidor —</option>
                                <?php foreach ($repartidoresVer as $rep): ?>
                                    <option value="<?= (int)$rep["id_repartidor"] ?>"
                                        <?= (int)$rep["id_repartidor"] === (int)$pedidoVer["id_repartidor"] ? "selected" : "" ?>>
                                        <?= e($rep["nombre"]) ?> (<?= e($rep["vehiculo"]) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="gestion-boton">Guardar</button>
                        </div>
                    </form>

                </div>

            <?php endif; ?>

            <?php if (count($historialVer) > 0): ?>
                <h3 class="pedido-historial-titulo">Historial de estados</h3>
                <ul class="pedido-historial">
                    <?php foreach ($historialVer as $h): ?>
                        <li>
                            <strong><?= e(etiquetaEstado($h["estado_anterior"] ?? "—")) ?> → <?= e(etiquetaEstado($h["estado_nuevo"])) ?></strong>
                            <span>
                                <?= e(date("d/m/Y H:i", strtotime($h["fecha_cambio"]))) ?>
                                <?php if (!empty($h["administrador"])): ?>
                                    · <?= e($h["administrador"]) ?>
                                <?php endif; ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <p style="margin-top: 20px;">
                <a href="pedidos.php<?= $filtro !== "" ? "?filtro=" . urlencode($filtro) : "" ?>"
                   class="gestion-editar" style="padding: 8px 12px; border-radius: 7px; text-decoration: none; font-weight: 600; font-size: 0.85rem;">
                    Cerrar detalle
                </a>
            </p>

        </section>

    <?php endif; ?>

    <!-- LISTADO -->

    <section class="gestion-panel">

        <h2><?= $filtro !== "" ? "Pedidos: " . e(etiquetaEstado($filtro)) : "Todos los pedidos" ?></h2>

        <?php if (count($pedidos) > 0): ?>

            <div class="gestion-tabla-contenedor">
                <table class="gestion-tabla">
                    <thead>
                        <tr>
                            <th>N.º</th>
                            <th>Fecha</th>
                            <th>Cliente</th>
                            <th>Total</th>
                            <th>Pago</th>
                            <th>Estado</th>
                            <th>Repartidor</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pedidos as $pedido): ?>
                            <tr>
                                <td>#<?= (int)$pedido["id_pedido"] ?></td>
                                <td><?= e(date("d/m/Y H:i", strtotime($pedido["fecha_hora"]))) ?></td>
                                <td><?= e($pedido["cliente_nombre"]) ?></td>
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
                                <td><?= !empty($pedido["repartidor_nombre"]) ? e($pedido["repartidor_nombre"]) : "—" ?></td>
                                <td>
                                    <div class="gestion-acciones">
                                        <a class="gestion-editar"
                                           href="pedidos.php?ver=<?= (int)$pedido["id_pedido"] ?><?= $queryFiltro ?>">
                                            Ver detalle
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <p class="gestion-vacio">No hay pedidos para mostrar.</p>

        <?php endif; ?>

    </section>

</main>

</body>
</html>
