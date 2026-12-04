<?php
session_start();

require_once "../../config/conexion.php";
require_once "../../config/seguridad.php";

$estado = $_GET["estado"] ?? "";
$token  = $_GET["token"] ?? "";

// El enlace es válido solo si está firmado, no venció y no se usó antes.
$cliente = ($token !== "" && $estado !== "invalido")
    ? validarTokenRecuperacion($pdo, $token)
    : null;
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <title>Nueva contraseña | Mesa &amp; Sazón</title>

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

            <?php if (!$cliente): ?>

                <div class="auth-encabezado">
                    <span class="auth-etiqueta">MESA &amp; SAZÓN</span>
                    <h1>Enlace no válido</h1>
                    <p>Este enlace venció, ya fue utilizado o no es correcto.</p>
                </div>

                <a href="recuperar.php" class="auth-boton" style="display:block; text-align:center; text-decoration:none;">
                    Solicitar un nuevo enlace
                </a>

            <?php else: ?>

                <div class="auth-encabezado">
                    <span class="auth-etiqueta">MESA &amp; SAZÓN</span>
                    <h1>Crea tu nueva contraseña</h1>
                    <p>Hola, <?= htmlspecialchars($cliente["nombre"], ENT_QUOTES, "UTF-8") ?>. Elige una contraseña de al menos 8 caracteres.</p>
                </div>

                <?php if ($estado === "contrasena"): ?>
                    <div class="mensaje mensaje-error">Las contraseñas no coinciden.</div>
                <?php elseif ($estado === "corta"): ?>
                    <div class="mensaje mensaje-error">La contraseña debe tener al menos 8 caracteres.</div>
                <?php endif; ?>

                <form action="../../controller/recuperar.php" method="POST">

                    <input type="hidden" name="accion" value="restablecer">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, "UTF-8") ?>">

                    <div class="campo">
                        <label for="password">Nueva contraseña</label>
                        <input type="password" id="password" name="password"
                               minlength="8" required autocomplete="new-password">
                    </div>

                    <div class="campo">
                        <label for="confirmar_password">Confirmar contraseña</label>
                        <input type="password" id="confirmar_password" name="confirmar_password"
                               minlength="8" required autocomplete="new-password">
                    </div>

                    <button type="submit" class="auth-boton">Guardar contraseña</button>

                </form>

            <?php endif; ?>

        </section>

    </main>

</body>
</html>
