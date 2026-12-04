<?php
session_start();

if (!isset($_SESSION["cliente_id"])) {
    header("Location: ../view/autenticacion/login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../view/cliente/perfil.php");
    exit;
}

require_once "../config/conexion.php";

$idCliente = (int)$_SESSION["cliente_id"];
$accion = $_POST["accion"] ?? "";

function volver(string $estado): void
{
    header("Location: ../view/cliente/perfil.php?estado=" . $estado);
    exit;
}

try {

    $stmt = $pdo->prepare("SELECT * FROM clientes WHERE id_cliente = ? AND activo = 1 LIMIT 1");
    $stmt->execute([$idCliente]);
    $cliente = $stmt->fetch();

    if (!$cliente) {
        session_destroy();
        header("Location: ../view/autenticacion/login.php?estado=inactivo");
        exit;
    }

    /* ---------- ACTUALIZAR DATOS PERSONALES ---------- */

    if ($accion === "actualizar_datos") {

        $nombre    = trim($_POST["nombre"] ?? "");
        $telefono  = trim($_POST["telefono"] ?? "");
        $direccion = trim($_POST["direccion"] ?? "");
        $email     = trim($_POST["email"] ?? "");
        $passwordActual = $_POST["password_actual"] ?? "";

        if ($nombre === "" || $telefono === "" || $direccion === "" || $email === "") {
            volver("datos_vacios");
        }

        if (
            mb_strlen($nombre) > 100 ||
            mb_strlen($direccion) > 255 ||
            mb_strlen($email) > 120 ||
            !preg_match('/^[0-9+\s()-]{6,20}$/', $telefono) ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            volver("datos_invalidos");
        }

        // Cambiar el correo (que es el usuario de acceso) exige confirmar la contraseña.
        if (strcasecmp($email, $cliente["email"]) !== 0) {

            if (!password_verify($passwordActual, $cliente["password"])) {
                volver("password_incorrecta");
            }

            $stmt = $pdo->prepare(
                "SELECT id_cliente FROM clientes WHERE email = ? AND id_cliente <> ? LIMIT 1"
            );
            $stmt->execute([$email, $idCliente]);

            if ($stmt->fetch()) {
                volver("correo_en_uso");
            }
        }

        $stmt = $pdo->prepare(
            "UPDATE clientes
             SET nombre = ?, telefono = ?, direccion = ?, email = ?
             WHERE id_cliente = ?"
        );
        $stmt->execute([$nombre, $telefono, $direccion, $email, $idCliente]);

        $_SESSION["cliente_nombre"] = $nombre;
        $_SESSION["cliente_email"]  = $email;

        volver("datos_actualizados");
    }

    /* ---------- CAMBIAR CONTRASEÑA ---------- */

    if ($accion === "cambiar_password") {

        $actual    = $_POST["password_actual"] ?? "";
        $nueva     = $_POST["password_nueva"] ?? "";
        $confirmar = $_POST["confirmar_password"] ?? "";

        if (!password_verify($actual, $cliente["password"])) {
            volver("password_incorrecta");
        }

        if ($nueva !== $confirmar) {
            volver("password_no_coincide");
        }

        if (strlen($nueva) < 8) {
            volver("password_corta");
        }

        if (password_verify($nueva, $cliente["password"])) {
            volver("password_igual");
        }

        $stmt = $pdo->prepare("UPDATE clientes SET password = ? WHERE id_cliente = ?");
        $stmt->execute([password_hash($nueva, PASSWORD_DEFAULT), $idCliente]);

        session_regenerate_id(true);

        volver("password_actualizada");
    }

    volver("datos_invalidos");

} catch (Throwable $e) {

    error_log("Error en perfil: " . $e->getMessage());
    volver("error");
}
