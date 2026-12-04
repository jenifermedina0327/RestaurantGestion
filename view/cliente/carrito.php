<?php
session_start();

if (!isset($_SESSION["cliente_id"])) {
    header("Location: ../autenticacion/login.php");
    exit;
}

require_once "../../config/conexion.php";

$carrito = $_SESSION["carrito"] ?? [];
$platosCarrito = [];
$total = 0;

if (!empty($carrito)) {
    $ids = array_filter(array_map("intval", array_keys($carrito)));

    if (!empty($ids)) {
        $marcadores = implode(",", array_fill(0, count($ids), "?"));

        $sql = "
            SELECT p.id_plato, p.nombre, p.descripcion, p.precio, p.imagen
            FROM platos p
            INNER JOIN categorias c ON c.id_categoria = p.id_categoria
            WHERE p.id_plato IN ($marcadores)
              AND p.disponible = 1
              AND c.disponible = 1
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($ids);

        $platosEncontrados = $stmt->fetchAll();

        foreach ($platosEncontrados as $plato) {
            $id = (int)$plato["id_plato"];
            $cantidad = max(1, (int)($carrito[$id] ?? 1));

            $plato["cantidad"] = $cantidad;
            $plato["subtotal"] = (float)$plato["precio"] * $cantidad;

            $platosCarrito[] = $plato;
            $total += $plato["subtotal"];
        }
    }
}

function escaparCarrito($valor) {
    return htmlspecialchars((string)($valor ?? ""), ENT_QUOTES, "UTF-8");
}

$mensaje = $_GET["estado"] ?? "";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi carrito | Mesa &amp; Sazón</title>

    <link rel="stylesheet" href="../../assets/css/estilos.css">
    <link rel="stylesheet" href="../../assets/css/menu.css">
</head>
<body>

<header class="encabezado">
    <a href="../../index.php" class="logo">
        <span class="logo-icono">🍴</span>
        <span>Mesa &amp; Sazón</span>
    </a>

    <nav class="menu-navegacion">
        <a href="inicio.php">Mi cuenta</a>
        <a href="menu.php">← Volver al menú</a>
        <a href="../../controller/cerrar_sesion.php" class="boton boton-admin">
            Cerrar sesión
        </a>
    </nav>
</header>

<main class="menu-principal">

    <section class="menu-bienvenida">
        <span class="menu-etiqueta">TU SELECCIÓN</span>
        <h1>Mi carrito</h1>
        <p>Revisa los platos que elegiste antes de continuar.</p>
    </section>

    <?php if ($mensaje === "actualizado"): ?>
        <div class="menu-mensaje menu-mensaje-exito">
            Cantidad actualizada correctamente.
        </div>
    <?php elseif ($mensaje === "eliminado"): ?>
        <div class="menu-mensaje menu-mensaje-exito">
            Plato eliminado del carrito.
        </div>
    <?php endif; ?>

    <?php if (!empty($platosCarrito)): ?>

        <div class="carrito-lista">

            <?php foreach ($platosCarrito as $plato): ?>

                <article class="carrito-plato">

                    <?php if (!empty($plato["imagen"])): ?>
                        <img
                            src="../../<?php echo escaparCarrito($plato["imagen"]); ?>"
                            alt="<?php echo escaparCarrito($plato["nombre"]); ?>"
                        >
                    <?php else: ?>
                        <div class="carrito-sin-imagen">🍽️</div>
                    <?php endif; ?>

                    <div class="carrito-plato-info">
                        <h2><?php echo escaparCarrito($plato["nombre"]); ?></h2>

                        <p>
                            G. <?php echo number_format((float)$plato["precio"], 0, ",", "."); ?>
                            por unidad
                        </p>

                        <strong>
                            Subtotal: G. <?php echo number_format($plato["subtotal"], 0, ",", "."); ?>
                        </strong>
                    </div>

                    <div class="carrito-plato-acciones">

                        <form action="../../controller/carrito.php" method="POST"
                              class="carrito-cantidad-form">

                            <input type="hidden" name="accion" value="actualizar">
                            <input type="hidden" name="id_plato"
                                   value="<?php echo (int)$plato["id_plato"]; ?>">

                            <label for="cantidad-<?php echo (int)$plato["id_plato"]; ?>">
                                Cantidad
                            </label>

                            <input
                                type="number"
                                id="cantidad-<?php echo (int)$plato["id_plato"]; ?>"
                                name="cantidad"
                                min="1"
                                max="99"
                                value="<?php echo (int)$plato["cantidad"]; ?>"
                                required
                            >

                            <button type="submit" class="menu-boton-agregar">
                                Actualizar
                            </button>
                        </form>

                        <form action="../../controller/carrito.php" method="POST">
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="id_plato"
                                   value="<?php echo (int)$plato["id_plato"]; ?>">

                            <button type="submit" class="carrito-boton-eliminar">
                                Quitar
                            </button>
                        </form>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

        <section class="carrito-resumen">
            <span>Total del pedido</span>
            <strong>
                G. <?php echo number_format($total, 0, ",", "."); ?>
            </strong>

            <a href="checkout.php" class="carrito-boton-continuar">
    Continuar con el pedido
</a>

            <p>La confirmación del pedido y el método de pago se habilitarán en el siguiente módulo.</p>
        </section>

    <?php else: ?>

        <div class="menu-vacio">
            <span>🛒</span>
            <h2>Tu carrito está vacío</h2>
            <p>¡Todavía no has agregado ningún plato!</p>
            <a href="menu.php" class="menu-boton-volver">
                Explorar menú
            </a>
        </div>

    <?php endif; ?>

</main>

<footer class="pie">
    <p>© <?php echo date("Y"); ?> Mesa &amp; Sazón.</p>
</footer>

</body>
</html>
