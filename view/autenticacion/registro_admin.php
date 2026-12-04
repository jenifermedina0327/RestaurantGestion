<?php
$estado = $_GET["estado"] ?? "";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro administrativo | Mesa & Sazón</title>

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
                <h1>Crear cuenta administrativa</h1>
                <p>Regístrate para acceder a las herramientas de gestión del restaurante.</p>
            </div>

            <?php if ($estado === "exito"): ?>
                <div class="mensaje mensaje-exito">
                    ¡Cuenta administrativa creada correctamente!
                    Ya puedes iniciar sesión.
                </div>

            <?php elseif ($estado === "correo"): ?>
                <div class="mensaje mensaje-error">
                    Este correo electrónico ya está registrado.
                </div>

            <?php elseif ($estado === "contrasena"): ?>
                <div class="mensaje mensaje-error">
                    Las contraseñas no coinciden.
                </div>

            <?php elseif ($estado === "error"): ?>
                <div class="mensaje mensaje-error">
                    Ocurrió un error. Verifica los datos e inténtalo nuevamente.
                </div>
            <?php endif; ?>

            <form action="../../controller/administrador.php" method="POST">

                <input type="hidden" name="accion" value="registrar">

                <div class="campo">
                    <label for="nombre">Nombre completo</label>
                    <input type="text" id="nombre" name="nombre"
                           placeholder="Ej. María González" required>
                </div>

                <div class="campo">
                    <label for="email">Correo electrónico</label>
                    <input type="email" id="email" name="email"
                           placeholder="correo@ejemplo.com" required>
                </div>

                <div class="campo">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password"
                           placeholder="Mínimo 8 caracteres"
                           minlength="8" required>
                </div>

                <div class="campo">
                    <label for="confirmar_password">Confirmar contraseña</label>
                    <input type="password" id="confirmar_password"
                           name="confirmar_password"
                           placeholder="Repite tu contraseña"
                           minlength="8" required>
                </div>

                <button type="submit" class="auth-boton">
                    Crear cuenta administrativa
                </button>

            </form>

            <p class="auth-pie">
                ¿Ya tienes una cuenta?
                <a href="login_admin.php">Inicia sesión</a>
            </p>

        </section>

    </main>

</body>
</html>
