<?php
session_start();

// Solo los clientes que iniciaron sesión pueden ver el menú.
if (!isset($_SESSION["cliente_id"])) {
    header("Location: ../autenticacion/login.php");
    exit;
}

require_once "../../config/conexion.php";

$nombreCliente = htmlspecialchars($_SESSION["cliente_nombre"] ?? "Cliente");
$carrito = $_SESSION["carrito"] ?? [];
$cantidadCarrito = array_sum($carrito);

function escapar($valor) {
    return htmlspecialchars((string)($valor ?? ""), ENT_QUOTES, "UTF-8");
}

// Obtener categorías y platos disponibles.
$sql = "
    SELECT
        c.id_categoria,
        c.nombre AS categoria_nombre,
        p.id_plato,
        p.nombre AS plato_nombre,
        p.descripcion,
        p.precio,
        p.imagen
    FROM categorias c
    INNER JOIN platos p ON p.id_categoria = c.id_categoria
    WHERE c.disponible = 1
      AND p.disponible = 1
    ORDER BY c.nombre ASC, p.nombre ASC
";

$stmt = $pdo->query($sql);
$resultados = $stmt->fetchAll();

// Agrupar los platos por categoría.
$categorias = [];

foreach ($resultados as $fila) {
    $idCategoria = $fila["id_categoria"];

    if (!isset($categorias[$idCategoria])) {
        $categorias[$idCategoria] = [
            "nombre" => $fila["categoria_nombre"],
            "platos" => []
        ];
    }

    $categorias[$idCategoria]["platos"][] = $fila;
}

// Mensajes del carrito.
$mensaje = $_GET["estado"] ?? "";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menú | Mesa &amp; Sazón</title>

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
        <a href="carrito.php" class="enlace-carrito">
    🛒 Mi carrito
    <span class="contador-carrito" data-carrito-total>
        <?php echo (int)$cantidadCarrito; ?>
    </span>
</a>
        <a href="../../controller/cerrar_sesion.php"
           class="boton boton-admin">
            Cerrar sesión
        </a>
    </nav>
</header>

<main class="menu-principal">
<div id="menu-notificacion" class="menu-notificacion"></div>
    <section class="menu-bienvenida">
        <span class="menu-etiqueta">MESA &amp; SAZÓN</span>
        <h1>¡Hola, <?php echo $nombreCliente; ?>!</h1>
        <p>Descubre nuestro menú y elige algo delicioso para disfrutar.</p>
    </section>

    <?php if ($mensaje === "agregado"): ?>
        <div class="menu-mensaje menu-mensaje-exito">
            ¡Plato agregado al carrito correctamente!
        </div>
    <?php elseif ($mensaje === "no_disponible"): ?>
        <div class="menu-mensaje menu-mensaje-error">
            Ese plato ya no está disponible.
        </div>
    <?php elseif ($mensaje === "error"): ?>
        <div class="menu-mensaje menu-mensaje-error">
            No se pudo agregar el plato. Inténtalo nuevamente.
        </div>
    <?php endif; ?>

    <?php if (!empty($categorias)): ?>

        <nav class="categorias-navegacion">
            <?php foreach ($categorias as $idCategoria => $categoria): ?>
                <a href="#categoria-<?php echo (int)$idCategoria; ?>">
                    <?php echo escapar($categoria["nombre"]); ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php foreach ($categorias as $idCategoria => $categoria): ?>

            <section class="menu-categoria"
                     id="categoria-<?php echo (int)$idCategoria; ?>">

                <div class="menu-categoria-encabezado">
    <h2><?php echo escapar($categoria["nombre"]); ?></h2>
    <span>
        <?php echo count($categoria["platos"]); ?>
        <?php echo count($categoria["platos"]) === 1 ? "plato" : "platos"; ?>
    </span>
</div>

<div class="menu-platos">

    <?php foreach ($categoria["platos"] as $plato): ?>

        <article class="menu-plato">

    <?php
    $idPlatoActual = (int)$plato["id_plato"];
    $cantidadEnCarrito = (int)($_SESSION["carrito"][$idPlatoActual] ?? 0);
    ?>

    <?php if (!empty($plato["imagen"])): ?>
        <img
            class="menu-plato-imagen"
            src="../../<?php echo escapar($plato["imagen"]); ?>"
            alt="<?php echo escapar($plato["plato_nombre"]); ?>"
        >
    <?php else: ?>
        <div class="menu-plato-sin-imagen">
            <span>🍽️</span>
            <small>Imagen no disponible</small>
        </div>
    <?php endif; ?>

    <div class="menu-plato-contenido">

        <h3><?php echo escapar($plato["plato_nombre"]); ?></h3>

        <p class="menu-plato-descripcion">
            <?php
            echo !empty($plato["descripcion"])
                ? escapar($plato["descripcion"])
                : "Un delicioso plato de nuestro menú.";
            ?>
        </p>

        <div class="menu-plato-pie">
            <strong class="menu-plato-precio">
                G. <?php echo number_format((float)$plato["precio"], 0, ",", "."); ?>
            </strong>

            <form
                action="../../controller/carrito.php"
                method="POST"
                class="form-agregar-carrito"
                data-id-plato="<?php echo $idPlatoActual; ?>"
            >
                <input type="hidden" name="accion" value="agregar">

                <input
                    type="hidden"
                    name="id_plato"
                    value="<?php echo $idPlatoActual; ?>"
                >

                <button type="submit" class="menu-boton-agregar">
                    + Agregar
                </button>

                <span
                    class="menu-plato-cantidad"
                    id="cantidad-plato-<?php echo $idPlatoActual; ?>"
                    <?php echo $cantidadEnCarrito === 0 ? 'hidden' : ''; ?>
                >
                    En el carrito: <?php echo $cantidadEnCarrito; ?>
                </span>
            </form>
        </div>

    </div>
</article>


                    <?php endforeach; ?>

                </div>
            </section>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="menu-vacio">
            <span>🍽️</span>
            <h2>Estamos preparando nuestro menú</h2>
            <p>Por el momento no hay platos disponibles. Vuelve a visitarnos pronto.</p>
        </div>

    <?php endif; ?>

</main>

<footer class="pie">
    <p>© <?php echo date("Y"); ?> Mesa &amp; Sazón.</p>
</footer>




<script>
document.addEventListener("DOMContentLoaded", function () {

    const formularios = document.querySelectorAll(".form-agregar-carrito");

    // Crear un mensaje flotante para las confirmaciones.
    let notificacion = document.getElementById("notificacion-carrito");

    if (!notificacion) {
        notificacion = document.createElement("div");
        notificacion.id = "notificacion-carrito";
        notificacion.className = "menu-notificacion";
        document.body.appendChild(notificacion);
    }

    let temporizadorNotificacion;

    function mostrarNotificacion(mensaje, error = false) {
        notificacion.textContent = mensaje;
        notificacion.classList.toggle("error", error);
        notificacion.classList.add("visible");

        clearTimeout(temporizadorNotificacion);

        temporizadorNotificacion = setTimeout(function () {
            notificacion.classList.remove("visible");
        }, 2800);
    }

    formularios.forEach(function (formulario) {

        formulario.addEventListener("submit", async function (evento) {
            evento.preventDefault();

            const boton = formulario.querySelector("button[type='submit']");
            const idPlato = formulario.dataset.idPlato;

            if (boton.disabled) {
                return;
            }

            boton.disabled = true;

            try {
                const respuesta = await fetch(formulario.action, {
                    method: "POST",
                    body: new FormData(formulario),
                    headers: {
                        "X-Requested-With": "XMLHttpRequest"
                    }
                });

                const datos = await respuesta.json();

                if (!respuesta.ok || !datos.exito) {

                    if (datos.mensaje === "no_disponible") {
                        mostrarNotificacion(
                            "Este plato ya no está disponible.",
                            true
                        );

                        const contador = document.getElementById(
                            "cantidad-plato-" + idPlato
                        );

                        if (contador) {
                            contador.hidden = true;
                        }

                    } else if (datos.mensaje === "limite_alcanzado") {
                        mostrarNotificacion(
                            "Alcanzaste el máximo de 99 unidades.",
                            true
                        );

                    } else if (datos.mensaje === "sesion_expirada") {
                        mostrarNotificacion(
                            "Tu sesión expiró. Inicia sesión nuevamente.",
                            true
                        );

                    } else {
                        mostrarNotificacion(
                            "No se pudo agregar el plato. Inténtalo nuevamente.",
                            true
                        );
                    }

                    return;
                }

                // Actualizar la cantidad del plato en su tarjeta.
                const contador = document.getElementById(
                    "cantidad-plato-" + idPlato
                );

                if (contador) {
                    contador.textContent = "En el carrito: " + datos.cantidad;
                    contador.hidden = false;
                }

                // Actualizar todos los contadores generales del carrito.
                document.querySelectorAll("[data-carrito-total]").forEach(function (elemento) {
                    elemento.textContent = datos.total_carrito;
                });

                mostrarNotificacion("¡Plato agregado al carrito!");

            } catch (error) {
                mostrarNotificacion(
                    "Ocurrió un problema. Inténtalo nuevamente.",
                    true
                );

            } finally {
                boton.disabled = false;
            }
        });

    });

});
</script>


</body>
</html>
