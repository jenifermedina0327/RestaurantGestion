<?php

session_start();

// Proteger la página: solo administradores autenticados
if (!isset($_SESSION["admin_id"])) {
    header("Location: ../autenticacion/login_admin.php");
    exit;
}

$nombre = htmlspecialchars($_SESSION["admin_nombre"]);

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración | Mesa & Sazón</title>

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

            <span class="etiqueta">PANEL DE ADMINISTRACIÓN</span>

            <h1>¡Bienvenido, <span><?php echo $nombre; ?></span>!</h1>

            <p>
                Desde aquí podrás administrar el restaurante,
                gestionar los pedidos y supervisar las operaciones.
            </p>

        </section>

        <section class="opciones">

            <article class="tarjeta">
                <div class="icono">📦</div>
                <h2>Gestión de pedidos</h2>
                <p>Consulta los pedidos recibidos y actualiza sus estados.</p>
                <a href="pedidos.php" class="boton boton-admin">
                    Ver pedidos <span>→</span>
                </a>
            </article>


            
            <article class="tarjeta">
    <div class="icono">🍽️</div>
    <h2>Gestión del menú</h2>
    <p>Administra los platos, precios y categorías disponibles.</p>

    <div class="acciones-tarjeta">
        <a href="categorias.php" class="boton boton-admin">
            Administrar categorías
        </a>

        <a href="platos.php" class="boton boton-admin">
            Administrar platos
        </a>
    </div>
</article>




            <article class="tarjeta">
                <div class="icono">🛵</div>
                <h2>Repartidores</h2>
                <p>Consulta y administra los datos de los repartidores.</p>
                <a href="repartidores.php" class="boton boton-admin">
                    Ver repartidores <span>→</span>
                </a>
            </article>

            <article class="tarjeta">
                <div class="icono">👥</div>
                <h2>Clientes</h2>
                <p>Consulta la información de los clientes registrados.</p>
                <a href="clientes.php" class="boton boton-admin">
                    Ver clientes <span>→</span>
                </a>
            </article>

        </section>

    </main>

    <footer class="pie">
        <p>© <?php echo date("Y"); ?> Mesa &amp; Sazón.</p>
    </footer>

</body>
</html>
