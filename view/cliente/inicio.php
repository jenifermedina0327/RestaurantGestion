<?php

session_start();

// Comprobar que el cliente haya iniciado sesión
if (!isset($_SESSION["cliente_id"])) {
    header("Location: ../autenticacion/login.php");
    exit;
}

$nombre = htmlspecialchars($_SESSION["cliente_nombre"]);

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi cuenta | Mesa & Sazón</title>

    <link rel="stylesheet" href="../../assets/css/estilos.css">
</head>
<body>

    <header class="encabezado">

        <a href="../../index.php" class="logo">
            <span class="logo-icono">🍴</span>
            <span>Mesa &amp; Sazón</span>
        </a>

        <a href="../../controller/cerrar_sesion.php"
   class="boton boton-admin"
   style="padding: 10px 16px;">
    Cerrar sesión
</a>

    </header>

    <main class="principal">

        <section class="bienvenida">

            <span class="etiqueta">MESA &amp; SAZÓN</span>

            <h1>¡Hola, <span><?php echo $nombre; ?></span>!</h1>

            <p>
                Bienvenido a tu espacio personal.
                ¿Qué te gustaría disfrutar hoy?
            </p>

        </section>

        <section class="opciones">

            <article class="tarjeta">
                <div class="icono">🍽️</div>

                <h2>Explorar menú</h2>

                <p>
                    Descubre nuestros platos y encuentra
                    tus próximos favoritos.
                </p>

                <a href="menu.php" class="boton boton-cliente">
                    Ver menú <span>→</span>
                </a>
            </article>

            <article class="tarjeta">
                <div class="icono">🛍️</div>

                <h2>Mis pedidos</h2>

                <p>
                    Consulta tus pedidos y revisa
                    su estado de preparación y entrega.
                </p>

                <a href="pedidos.php" class="boton boton-admin">
    Consultar pedidos <span>→</span>
</a>
            </article>

            <article class="tarjeta">
                <div class="icono">👤</div>

                <h2>Mi perfil</h2>

                <p>
                    Actualiza tus datos de contacto, tu dirección
                    de entrega y tu contraseña.
                </p>

                <a href="perfil.php" class="boton boton-admin">
                    Editar perfil <span>→</span>
                </a>
            </article>

        </section>

    </main>

    <footer class="pie">
        <p>© <?php echo date("Y"); ?> Mesa &amp; Sazón.</p>
    </footer>

</body>
</html>
