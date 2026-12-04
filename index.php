
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurante | Gestión de Pedidos</title>

    <link rel="stylesheet" href="assets/css/estilos.css">
    <link rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>

    <header class="encabezado">
        <a href="index.php" class="logo">
    <span class="logo-icono">
        <i class="fa-solid fa-utensils"></i>
    </span>
    <span>Mesa &amp; Sazón</span>
</a>

        <span class="encabezado-texto">Sistema de pedidos</span>
    </header>

    <main class="principal">

        <section class="bienvenida">
            <span class="etiqueta">BIENVENIDO A NUESTRO RESTAURANTE</span>

            <h1>Una buena comida<br>
                comienza con un <span>pedido fácil.</span>
            </h1>

            <p>
                Explora nuestro menú, elige tus platos favoritos
                y recibe tu pedido cómodamente.
            </p>
        </section>

        <section class="opciones">

            <article class="tarjeta">
                <div class="icono">🍽️</div>

                <h2>Cliente</h2>

                <p>
                    Accede como cliente para explorar el menú,
                    realizar pedidos y consultar su estado.
                </p>

                <a href="view/autenticacion/login.php" class="boton boton-cliente">
                    Ingresar como cliente
                    <span>→</span>
                </a>
            </article>

            <article class="tarjeta">
                <div class="icono">📋</div>

                <h2>Administrador</h2>

                <p>
                    Accede al panel administrativo para gestionar
                    pedidos, platos, clientes y repartidores.
                </p>

                <a href="view/autenticacion/login_admin.php" class="boton boton-admin">
                    Panel de administración
                    <span>→</span>
                </a>
            </article>

        </section>

    </main>

    <footer class="pie">
        <p>© <?php echo date("Y"); ?> Restaurante. Todos los derechos reservados.</p>
    </footer>

</body>
</html>
