<?php
session_start();

if (!isset($_SESSION["cliente_id"])) {
    header("Location: ../autenticacion/login.php");
    exit;
}

require_once "../../config/conexion.php";

$idCliente = (int)$_SESSION["cliente_id"];
$nombreCliente = htmlspecialchars($_SESSION["cliente_nombre"]);

// Obtener los pedidos del cliente.
$stmt = $pdo->prepare("
    SELECT id_pedido, fecha_hora, estado, total,
           metodo_pago, estado_pago, efectivo_recibido, vuelto
    FROM pedidos
    WHERE id_cliente = ?
    ORDER BY fecha_hora DESC
");

$stmt->execute([$idCliente]);
$pedidos = $stmt->fetchAll();

// Obtener los detalles de cada pedido.
$detallesPedidos = [];

$stmtDetalles = $pdo->prepare("
    SELECT nombre_plato, cantidad, precio_unitario, subtotal
    FROM detalle_pedidos
    WHERE id_pedido = ?
");

foreach ($pedidos as $pedido) {
    $stmtDetalles->execute([$pedido["id_pedido"]]);
    $detallesPedidos[$pedido["id_pedido"]] = $stmtDetalles->fetchAll();
}

function escapar($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}

function etiquetaEstado($estado) {
    $etiquetas = ["En Preparacion" => "En preparación", "En Camino" => "En camino"];
    return $etiquetas[$estado] ?? $estado;
}

function formatoEstado($estado) {
    $estado = strtr(mb_strtolower(trim($estado), "UTF-8"), "áéíóú", "aeiou");
    return str_replace(" ", "-", $estado);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis pedidos | Mesa &amp; Sazón</title>

    <link rel="stylesheet" href="../../assets/css/estilos.css">
    <link rel="stylesheet" href="../../assets/css/menu.css">
</head>
<body>

<header class="encabezado">

    <a href="../../index.php" class="logo">
        <span class="logo-icono">🍴</span>
        <span>Mesa &amp; Sazón</span>
    </a>

    <a href="inicio.php" class="boton boton-admin" style="padding: 10px 16px;">
        Mi cuenta
    </a>

</header>

<main class="mis-pedidos-principal">

    <section class="menu-bienvenida">
        <span class="menu-etiqueta">MESA &amp; SAZÓN</span>
        <h1>Mis pedidos</h1>
        <p>
            Hola, <?php echo $nombreCliente; ?>.
            Aquí puedes consultar tus compras y seguir su estado.
        </p>
    </section>

    <?php if (!empty($pedidos)): ?>

        <div class="mis-pedidos-lista">

            <?php foreach ($pedidos as $pedido): ?>

                <article class="pedido-cliente">

                    <div class="pedido-cliente-encabezado">

                        <div>
                            <span class="pedido-cliente-etiqueta">
                                PEDIDO N.º <?php echo (int)$pedido["id_pedido"]; ?>
                            </span>

                            <h2>
                                <?php
                                echo date(
                                    "d/m/Y - H:i",
                                    strtotime($pedido["fecha_hora"])
                                );
                                ?>
                            </h2>
                        </div>

                        <span class="pedido-estado estado-<?php echo escapar(formatoEstado($pedido["estado"])); ?>">
                            <?php echo escapar(etiquetaEstado($pedido["estado"])); ?>
                        </span>

                    </div>

                    <div class="pedido-cliente-platos">

                        <h3>Tu pedido</h3>

                        <?php foreach ($detallesPedidos[$pedido["id_pedido"]] as $detalle): ?>

                            <div class="pedido-cliente-plato">

                                <div>
                                    <strong>
                                        <?php echo escapar($detalle["nombre_plato"]); ?>
                                    </strong>

                                    <span>
                                        <?php echo (int)$detalle["cantidad"]; ?> unidad(es)
                                    </span>
                                </div>

                                <strong>
                                    G. <?php echo number_format((float)$detalle["subtotal"], 0, ",", "."); ?>
                                </strong>

                            </div>

                        <?php endforeach; ?>

                    </div>

                    <div class="pedido-cliente-resumen">

                        <div>
                            <span>Método de pago</span>
                            <strong><?php echo escapar($pedido["metodo_pago"]); ?></strong>
                        </div>

                        <div>
                            <span>Estado del pago</span>
                            <strong><?php echo escapar($pedido["estado_pago"]); ?></strong>
                        </div>

                        <?php if ($pedido["metodo_pago"] === "Efectivo" && $pedido["efectivo_recibido"] !== null): ?>
                            <div>
                                <span>Pagas con</span>
                                <strong>G. <?php echo number_format((float)$pedido["efectivo_recibido"], 0, ",", "."); ?></strong>
                            </div>

                            <div>
                                <span>Vuelto</span>
                                <strong>G. <?php echo number_format((float)$pedido["vuelto"], 0, ",", "."); ?></strong>
                            </div>
                        <?php endif; ?>

                        <div class="pedido-cliente-total">
                            <span>Total</span>
                            <strong>
                                G. <?php echo number_format((float)$pedido["total"], 0, ",", "."); ?>
                            </strong>
                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <section class="mis-pedidos-vacio">

            <span>🛍️</span>

            <h2>Aún no tienes pedidos</h2>

            <p>
                Cuando realices tu primera compra,
                podrás consultar aquí todos sus detalles.
            </p>

            <a href="menu.php" class="boton boton-cliente">
                Explorar menú →
            </a>

        </section>

    <?php endif; ?>

</main>

<footer class="pie">
    <p>© <?php echo date("Y"); ?> Mesa &amp; Sazón.</p>
</footer>

</body>
</html>
