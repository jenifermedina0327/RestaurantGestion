<?php
session_start();

require_once "../config/conexion.php";
require_once "../config/seguridad.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../view/autenticacion/login.php");
    exit;
}

$accion = $_POST["accion"] ?? "";

/* ---------- SOLICITAR ENLACE ---------- */

if ($accion === "solicitar") {

    $email = trim($_POST["email"] ?? "");

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: ../view/autenticacion/recuperar.php?estado=error");
        exit;
    }

    try {

        $stmt = $pdo->prepare(
            "SELECT id_cliente, nombre, email, password
             FROM clientes
             WHERE email = ? AND activo = 1
             LIMIT 1"
        );
        $stmt->execute([$email]);
        $cliente = $stmt->fetch();

        if ($cliente) {

            $token = generarTokenRecuperacion($cliente);
            $enlace = urlSitio() . "/view/autenticacion/restablecer.php?token=" . $token;

            $asunto = "Recupera tu contraseña - Mesa & Sazón";
            $mensaje = "Hola " . $cliente["nombre"] . ",\r\n\r\n"
                . "Recibimos una solicitud para restablecer tu contraseña.\r\n"
                . "Ingresa al siguiente enlace (válido por " . RECUPERACION_MINUTOS . " minutos):\r\n\r\n"
                . $enlace . "\r\n\r\n"
                . "Si no fuiste tú, puedes ignorar este mensaje.\r\n";

            $cabeceras = "From: " . EMAIL_REMITENTE . "\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n";

            $enviado = @mail($cliente["email"], "=?UTF-8?B?" . base64_encode($asunto) . "?=", $mensaje, $cabeceras);

            if (!$enviado) {
                error_log("No se pudo enviar el correo de recuperación (mail() no está configurado).");
            }

            // En desarrollo se muestra el enlace en pantalla.
            if (MODO_DESARROLLO) {
                $_SESSION["enlace_recuperacion"] = $enlace;
            }
        }

        // La respuesta es la misma exista o no el correo, para no revelar quién está registrado.
        header("Location: ../view/autenticacion/recuperar.php?estado=enviado");
        exit;

    } catch (Throwable $e) {

        error_log("Error en recuperación de contraseña: " . $e->getMessage());
        header("Location: ../view/autenticacion/recuperar.php?estado=error");
        exit;
    }
}

/* ---------- RESTABLECER CONTRASEÑA ---------- */

if ($accion === "restablecer") {

    $token = $_POST["token"] ?? "";
    $password = $_POST["password"] ?? "";
    $confirmar = $_POST["confirmar_password"] ?? "";

    try {

        $cliente = validarTokenRecuperacion($pdo, $token);

        if (!$cliente) {
            header("Location: ../view/autenticacion/restablecer.php?estado=invalido");
            exit;
        }

        $volver = "../view/autenticacion/restablecer.php?token=" . urlencode($token) . "&estado=";

        if ($password !== $confirmar) {
            header("Location: " . $volver . "contrasena");
            exit;
        }

        if (strlen($password) < 8) {
            header("Location: " . $volver . "corta");
            exit;
        }

        $stmt = $pdo->prepare("UPDATE clientes SET password = ? WHERE id_cliente = ?");
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT), (int)$cliente["id_cliente"]]);

        unset($_SESSION["enlace_recuperacion"]);

        header("Location: ../view/autenticacion/login.php?estado=cambiada");
        exit;

    } catch (Throwable $e) {

        error_log("Error al restablecer contraseña: " . $e->getMessage());
        header("Location: ../view/autenticacion/restablecer.php?estado=invalido");
        exit;
    }
}

header("Location: ../view/autenticacion/login.php");
exit;
