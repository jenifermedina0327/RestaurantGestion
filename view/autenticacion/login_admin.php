<?php
$estado = $_GET["estado"] ?? "";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso administrativo | Mesa & Sazón</title>

    <link rel="stylesheet" href="../../assets/css/estilos.css">
    <link rel="stylesheet" href="../../assets/css/autenticacion.css">
</head>
<body>

    <header class="encabezado">
        <a href="../../index.php" class="logo">
            <span class="logo-icono">🍴</span>
            <span>Mesa &amp; Sazón</span>
        </a>
    </header>

    <main class="auth-contenedor">

        <section class="auth-tarjeta">

            <div class="auth-encabezado">
                <span class="auth-etiqueta">MESA &amp; SAZÓN</span>
                <h1>Panel administrativo</h1>
                <p>Ingresa con tus credenciales de administrador.</p>
            </div>

            <?php if ($estado === "credenciales"): ?>
                <div class="mensaje mensaje-error">
                    Correo o contraseña incorrectos, o cuenta deshabilitada.
                </div>
            <?php elseif ($estado === "error"): ?>
                <div class="mensaje mensaje-error">
                    Ocurrió un error. Inténtalo nuevamente.
                </div>
            <?php endif; ?>

            <form action="../../controller/administrador.php" method="POST">

                <input type="hidden" name="accion" value="login">

                <div class="campo">
                    <label for="email">Correo electrónico</label>
                    <input type="email" id="email" name="email"
                           placeholder="admin@mesaysazon.com" required>
                </div>

                <div class="campo">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password"
                           placeholder="Ingresa tu contraseña" required>
                </div>

                <button type="submit" class="auth-boton">
                    Iniciar sesión
                </button>

            </form>

             <p class="auth-pie">
    ¿Todavía no tienes una cuenta administrativa?
    <a href="registro_admin.php">Regístrate aquí</a>
</p>

<p class="auth-pie">
    <a href="../../index.php">Volver al inicio</a>
</p>


        </section>

    </main>

</body>
</html>
