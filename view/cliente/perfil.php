<?php
session_start();

if (!isset($_SESSION["cliente_id"])) {
    header("Location: ../autenticacion/login.php");
    exit;
}

require_once "../../config/conexion.php";

function e($valor)
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}

$stmt = $pdo->prepare(
    "SELECT nombre, email, telefono, direccion, fecha_registro
     FROM clientes
     WHERE id_cliente = ?
     LIMIT 1"
);
$stmt->execute([(int)$_SESSION["cliente_id"]]);
$cliente = $stmt->fetch();

if (!$cliente) {
    header("Location: ../../controller/cerrar_sesion.php");
    exit;
}

$estado = $_GET["estado"] ?? "";

$mensajes = [
    "datos_actualizados"   => ["exito", "Tus datos se actualizaron correctamente."],
    "password_actualizada" => ["exito", "Tu contraseña se cambió correctamente."],
    "datos_vacios"         => ["error", "Completa todos los campos obligatorios."],
    "datos_invalidos"      => ["error", "Revisa los datos: el teléfono o el correo no tienen un formato válido."],
    "password_incorrecta"  => ["error", "La contraseña actual no es correcta."],
    "password_no_coincide" => ["error", "La nueva contraseña y su confirmación no coinciden."],
    "password_corta"       => ["error", "La nueva contraseña debe tener al menos 8 caracteres."],
    "password_igual"       => ["error", "La nueva contraseña debe ser distinta a la actual."],
    "correo_en_uso"        => ["error", "Ese correo ya está registrado en otra cuenta."],
    "error"                => ["error", "Ocurrió un error. Inténtalo nuevamente."],
];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi perfil | Mesa &amp; Sazón</title>

    <link rel="stylesheet" href="../../assets/css/estilos.css">
    <link rel="stylesheet" href="../../assets/css/autenticacion.css">
    <link rel="stylesheet" href="../../assets/css/perfil.css">
</head>
<body>

<header class="encabezado">

    <a href="../../index.php" class="logo">
        <span class="logo-icono">🍴</span>
        <span>Mesa &amp; Sazón</span>
    </a>

    <a href="inicio.php" class="boton boton-admin" style="padding: 10px 16px;">
        Mi cuenta
    </a>

</header>

<main class="perfil-contenedor">

    <div class="perfil-encabezado">
        <span class="auth-etiqueta">MESA &amp; SAZÓN</span>
        <h1>Mi perfil</h1>
        <p>Cliente desde el <?= e(date("d/m/Y", strtotime($cliente["fecha_registro"]))) ?>.</p>
    </div>

    <?php if (isset($mensajes[$estado])): ?>
        <div class="mensaje mensaje-<?= $mensajes[$estado][0] ?>">
            <?= e($mensajes[$estado][1]) ?>
        </div>
    <?php endif; ?>

    <!-- DATOS PERSONALES -->

    <section class="perfil-tarjeta">

        <h2>Datos personales</h2>
        <p class="perfil-ayuda">Estos datos se usan para tus entregas.</p>

        <form action="../../controller/perfil.php" method="POST">

            <input type="hidden" name="accion" value="actualizar_datos">

            <div class="campo">
                <label for="nombre">Nombre completo</label>
                <input type="text" id="nombre" name="nombre" maxlength="100" required
                       value="<?= e($cliente["nombre"]) ?>">
            </div>

            <div class="campo">
                <label for="telefono">Teléfono</label>
                <input type="tel" id="telefono" name="telefono" maxlength="20" required
                       value="<?= e($cliente["telefono"]) ?>">
            </div>

            <div class="campo">
                <label for="direccion">Dirección de entrega</label>
                <input type="text" id="direccion" name="direccion" maxlength="255" required
                       value="<?= e($cliente["direccion"]) ?>">
            </div>

            <div class="campo">
                <label for="email">Correo electrónico</label>
                <input type="email" id="email" name="email" maxlength="120" required
                       value="<?= e($cliente["email"]) ?>">
            </div>

            <div class="campo">
                <label for="password_confirmar_correo">Contraseña actual</label>
                <input type="password" id="password_confirmar_correo" name="password_actual"
                       autocomplete="current-password" placeholder="Solo si cambias tu correo">
                <small>Por seguridad, te la pedimos únicamente al cambiar el correo.</small>
            </div>

            <button type="submit" class="auth-boton">Guardar cambios</button>

        </form>

    </section>

    <!-- CONTRASEÑA -->

    <section class="perfil-tarjeta">

        <h2>Cambiar contraseña</h2>
        <p class="perfil-ayuda">Usa al menos 8 caracteres.</p>

        <form action="../../controller/perfil.php" method="POST">

            <input type="hidden" name="accion" value="cambiar_password">

            <div class="campo">
                <label for="password_actual">Contraseña actual</label>
                <input type="password" id="password_actual" name="password_actual"
                       required autocomplete="current-password">
            </div>

            <div class="campo">
                <label for="password_nueva">Nueva contraseña</label>
                <input type="password" id="password_nueva" name="password_nueva"
                       minlength="8" required autocomplete="new-password">
            </div>

            <div class="campo">
                <label for="confirmar_password">Confirmar nueva contraseña</label>
                <input type="password" id="confirmar_password" name="confirmar_password"
                       minlength="8" required autocomplete="new-password">
            </div>

            <button type="submit" class="auth-boton">Cambiar contraseña</button>

        </form>

    </section>

</main>

<footer class="pie">
    <p>© <?= date("Y") ?> Mesa &amp; Sazón.</p>
</footer>

</body>
</html>
