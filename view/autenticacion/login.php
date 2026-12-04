<?php
$estado = $_GET["estado"] ?? "";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión | Mesa & Sazón</title>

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
                <h1>¡Qué bueno verte!</h1>
                <p>Inicia sesión para realizar y consultar tus pedidos.</p>
            </div>

            <?php if ($estado === "cambiada"): ?>
                <div class="mensaje mensaje-exito">
                    Tu contraseña se actualizó correctamente. Ya puedes iniciar sesión.
                </div>
            <?php elseif ($estado === "credenciales"): ?>
                <div class="mensaje mensaje-error">
                    El correo o la contraseña son incorrectos.
                </div>
            <?php elseif ($estado === "inactivo"): ?>
                <div class="mensaje mensaje-error">
                    Tu cuenta está desactivada. Comunícate con el restaurante.
                </div>
            <?php elseif ($estado === "error"): ?>
                <div class="mensaje mensaje-error">
                    Ocurrió un error. Inténtalo nuevamente.
                </div>
            <?php endif; ?>

            <form action="../../controller/cliente.php" method="POST">

                <input type="hidden" name="accion" value="login">

                <div class="campo">
                    <label for="email">Correo electrónico</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="correo@ejemplo.com"
                        required
                    >
                </div>

                <div class="campo">
                    <label for="password">Contraseña</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Ingresa tu contraseña"
                        required
                    >
                </div>

                <p class="auth-olvido">
                    <a href="recuperar.php">¿Olvidaste tu contraseña?</a>
                </p>

                <button type="submit" class="auth-boton">
                    Iniciar sesión
                </button>

            </form>

            <p class="auth-pie">
                ¿Todavía no tienes una cuenta?
                <a href="registro.php">Regístrate aquí</a>
            </p>

        </section>

    </main>

</body>
</html>
