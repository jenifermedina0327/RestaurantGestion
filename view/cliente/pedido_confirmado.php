<?php
session_start();

if (!isset($_SESSION["cliente_id"])) {
    header("Location: ../autenticacion/login.php");
    exit;
}

require_once "../../config/conexion.php";

$idPedido = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$idPedido || $idPedido <= 0) {
    header("Location: inicio.php");
    exit;
}

// Comprobar que el pedido pertenezca al cliente que inició sesión.
$stmt = $pdo->prepare("
    SELECT id_pedido, fecha_hora, estado, total, metodo_pago,
           estado_pago, referencia_pago, efectivo_recibido, vuelto
    FROM pedidos
    WHERE id_pedido = ? AND id_cliente = ?
    LIMIT 1
");

$stmt->execute([$idPedido, (int)$_SESSION["cliente_id"]]);
$pedido = $stmt->fetch();

if (!$pedido) {
    header("Location: inicio.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedido confirmado | Mesa &amp; Sazón</title>

    <link rel="stylesheet" href="../../assets/css/estilos.css">
    <link rel="stylesheet" href="../../assets/css/menu.css">
</head>
<body>

<header class="encabezado">
    <a href="../../index.php" class="logo">
        <span class="logo-icono">🍴</span>
        <span>Mesa &amp; Sazón</span>
    </a>
</header>

<main class="menu-principal">

    <section class="pedido-confirmacion">

        <div class="pedido-confirmacion-icono">✓</div>

        <span class="menu-etiqueta">¡GRACIAS POR TU COMPRA!</span>

        <h1>Tu pedido fue confirmado</h1>

        <p>
            Hemos recibido tu pedido correctamente.
            Pronto comenzaremos a prepararlo.
        </p>

        <div class="pedido-confirmacion-detalle">
            <div>
                <span>Número de pedido</span>
                <strong>#<?php echo (int)$pedido["id_pedido"]; ?></strong>
            </div>

            <div>
                <span>Estado</span>
                <strong><?php echo htmlspecialchars(str_replace(["En Preparacion", "En Camino"], ["En preparación", "En camino"], $pedido["estado"])); ?></strong>
            </div>

            <div>
                <span>Método de pago</span>
                <strong><?php echo htmlspecialchars($pedido["metodo_pago"]); ?></strong>
            </div>


<div>
    <span>Estado del pago</span>
    <strong>
        <?php echo htmlspecialchars($pedido["estado_pago"] ?? "Pendiente"); ?>
    </strong>
</div>


            <?php if ($pedido["metodo_pago"] === "Efectivo" && $pedido["efectivo_recibido"] !== null): ?>
                <div>
                    <span>Pagas con</span>
                    <strong>G. <?php echo number_format((float)$pedido["efectivo_recibido"], 0, ",", "."); ?></strong>
                </div>

                <div>
                    <span>Vuelto a recibir</span>
                    <strong>G. <?php echo number_format((float)$pedido["vuelto"], 0, ",", "."); ?></strong>
                </div>
            <?php endif; ?>

            <div>
                <span>Total</span>
                <strong>
                    G. <?php echo number_format((float)$pedido["total"], 0, ",", "."); ?>
                </strong>
            </div>
        </div>

        <a href="inicio.php" class="checkout-boton-confirmar">
            Volver a mi cuenta
        </a>

    </section>

</main>

<footer class="pie">
    <p>© <?php echo date("Y"); ?> Mesa &amp; Sazón.</p>
</footer>

</body>
</html>
