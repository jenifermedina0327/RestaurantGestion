<?php
session_start();

$estado = $_GET["estado"] ?? "";

// Solo en modo desarrollo: enlace guardado por el controlador.
$enlaceDesarrollo = $_SESSION["enlace_recuperacion"] ?? "";
unset($_SESSION["enlace_recuperacion"]);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar contraseña | Mesa &amp; Sazón</title>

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
                <h1>Recuperar contraseña</h1>
                <p>Escribe tu correo y te enviaremos un enlace para crear una nueva contraseña.</p>
            </div>

            <?php if ($estado === "enviado"): ?>
                <div class="mensaje mensaje-exito">
                    Si el correo está registrado, te enviamos un enlace para restablecer tu contraseña.
                    Revisa tu bandeja de entrada.
                </div>

                <?php if ($enlaceDesarrollo !== ""): ?>
                    <div class="mensaje mensaje-aviso">
                        <strong>Modo desarrollo:</strong> como el servidor local no envía correos,
                        usa este enlace:<br>
                        <a href="<?= htmlspecialchars($enlaceDesarrollo, ENT_QUOTES, "UTF-8") ?>">
                            Restablecer mi contraseña
                        </a>
                    </div>
                <?php endif; ?>
            <?php elseif ($estado === "error"): ?>
                <div class="mensaje mensaje-error">
                    Ingresa un correo electrónico válido e inténtalo nuevamente.
                </div>
            <?php endif; ?>

            <form action="../../controller/recuperar.php" method="POST">

                <input type="hidden" name="accion" value="solicitar">

                <div class="campo">
                    <label for="email">Correo electrónico</label>
                    <input type="email" id="email" name="email"
                           placeholder="correo@ejemplo.com" required>
                </div>

                <button type="submit" class="auth-boton">Enviar enlace</button>

            </form>

            <p class="auth-pie">
                <a href="login.php">← Volver a iniciar sesión</a>
            </p>

        </section>

    </main>

</body>
</html>
