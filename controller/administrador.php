<?php

session_start();

require_once "../config/conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../view/autenticacion/login_admin.php");
    exit;
}

$accion = $_POST["accion"] ?? "";

// ======================================
// REGISTRO DE ADMINISTRADORES
// ======================================

if ($accion === "registrar") {

    $nombre = trim($_POST["nombre"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmar = $_POST["confirmar_password"] ?? "";

    if (
        $nombre === "" ||
        $email === "" ||
        $password === ""
    ) {
        header("Location: ../view/autenticacion/registro_admin.php?estado=error");
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: ../view/autenticacion/registro_admin.php?estado=error");
        exit;
    }

    if ($password !== $confirmar) {
        header("Location: ../view/autenticacion/registro_admin.php?estado=contrasena");
        exit;
    }

    if (strlen($password) < 8) {
        header("Location: ../view/autenticacion/registro_admin.php?estado=error");
        exit;
    }

    try {

        // Comprobar si el correo ya existe
        $consulta = $pdo->prepare(
            "SELECT id_administrador
             FROM administradores
             WHERE email = ?
             LIMIT 1"
        );

        $consulta->execute([$email]);

        if ($consulta->fetch()) {
            header("Location: ../view/autenticacion/registro_admin.php?estado=correo");
            exit;
        }

        // Proteger la contraseña
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        // Registrar administrador
        $sql = "INSERT INTO administradores
                (nombre, email, password)
                VALUES (?, ?, ?)";

        $insertar = $pdo->prepare($sql);

        $insertar->execute([
            $nombre,
            $email,
            $passwordHash
        ]);

        header("Location: ../view/autenticacion/registro_admin.php?estado=exito");
        exit;

    } catch (PDOException $e) {

        error_log($e->getMessage());

        header("Location: ../view/autenticacion/registro_admin.php?estado=error");
        exit;
    }
}

// ======================================
// INICIO DE SESIÓN ADMINISTRATIVO
// ======================================

if ($accion === "login") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {
        header("Location: ../view/autenticacion/login_admin.php?estado=error");
        exit;
    }

    try {

        $consulta = $pdo->prepare(
            "SELECT id_administrador, nombre, email, password
             FROM administradores
             WHERE email = ? AND activo = 1
             LIMIT 1"
        );

        $consulta->execute([$email]);

        $administrador = $consulta->fetch();

        if (
            !$administrador ||
            !password_verify($password, $administrador["password"])
        ) {
            header("Location: ../view/autenticacion/login_admin.php?estado=credenciales");
            exit;
        }

        session_regenerate_id(true);

        $_SESSION["admin_id"] = $administrador["id_administrador"];
        $_SESSION["admin_nombre"] = $administrador["nombre"];
        $_SESSION["admin_email"] = $administrador["email"];

        header("Location: ../view/administrador/inicio.php");
        exit;

    } catch (PDOException $e) {

        error_log($e->getMessage());

        header("Location: ../view/autenticacion/login_admin.php?estado=error");
        exit;
    }
}

header("Location: ../index.php");
exit;

?>
