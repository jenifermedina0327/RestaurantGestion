<?php
$estado = $_GET["estado"] ?? "";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear cuenta | Mesa & Sazón</title>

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
                <h1>Crear una cuenta</h1>
                <p>Regístrate para comenzar a realizar tus pedidos.</p>
            </div>

            <?php if ($estado === "exito"): ?>
                <div class="mensaje mensaje-exito">
                    ¡Tu cuenta fue creada correctamente!
                </div>
            <?php elseif ($estado === "correo"): ?>
                <div class="mensaje mensaje-error">
                    Ese correo electrónico ya está registrado.
                </div>
            <?php elseif ($estado === "error"): ?>
                <div class="mensaje mensaje-error">
                    Ocurrió un error. Verifica los datos e inténtalo nuevamente.
                </div>
            <?php elseif ($estado === "contrasena"): ?>
                <div class="mensaje mensaje-error">
                    Las contraseñas no coinciden.
                </div>
            <?php endif; ?>

            <form action="../../controller/cliente.php" method="POST">

                <input type="hidden" name="accion" value="registrar">

                <div class="campo">
                    <label for="nombre">Nombre completo</label>
                    <input type="text" id="nombre" name="nombre"
                           placeholder="Ej. María González" required>
                </div>

                <div class="campo">
                    <label for="direccion">Dirección de entrega</label>
                    <input type="text" id="direccion" name="direccion"
                           placeholder="Ej. Calle, número, barrio..." required>
                </div>

                <div class="campo">
                    <label for="telefono">Teléfono</label>
                    <input type="tel" id="telefono" name="telefono"
                           placeholder="Ej. 0981 123 456" required>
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
                    Crear mi cuenta
                </button>

            </form>

            <p class="auth-pie">
                ¿Ya tienes una cuenta?
                <a href="login.php">Inicia sesión</a>
            </p>

        </section>

    </main>

</body>
</html>
