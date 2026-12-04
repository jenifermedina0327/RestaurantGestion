<?php

session_start();

require_once "../config/conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../index.php");
    exit;
}

$accion = $_POST["accion"] ?? "";

// ======================================
// REGISTRO DE CLIENTES
// ======================================

if ($accion === "registrar") {

    $nombre = trim($_POST["nombre"] ?? "");
    $direccion = trim($_POST["direccion"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmar = $_POST["confirmar_password"] ?? "";

    if (
        $nombre === "" ||
        $direccion === "" ||
        $telefono === "" ||
        $email === "" ||
        $password === ""
    ) {
        header("Location: ../view/autenticacion/registro.php?estado=error");
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: ../view/autenticacion/registro.php?estado=error");
        exit;
    }

    if ($password !== $confirmar) {
        header("Location: ../view/autenticacion/registro.php?estado=contrasena");
        exit;
    }

    if (strlen($password) < 8) {
        header("Location: ../view/autenticacion/registro.php?estado=error");
        exit;
    }

    try {

        $consulta = $pdo->prepare(
            "SELECT id_cliente FROM clientes WHERE email = ? LIMIT 1"
        );

        $consulta->execute([$email]);

        if ($consulta->fetch()) {
            header("Location: ../view/autenticacion/registro.php?estado=correo");
            exit;
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO clientes
                (nombre, direccion, telefono, email, password)
                VALUES (?, ?, ?, ?, ?)";

        $insertar = $pdo->prepare($sql);

        $insertar->execute([
            $nombre,
            $direccion,
            $telefono,
            $email,
            $passwordHash
        ]);

        header("Location: ../view/autenticacion/registro.php?estado=exito");
        exit;

    } catch (PDOException $e) {

        error_log($e->getMessage());

        header("Location: ../view/autenticacion/registro.php?estado=error");
        exit;
    }
}

// ======================================
// INICIO DE SESIÓN DE CLIENTES
// ======================================

if ($accion === "login") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {
        header("Location: ../view/autenticacion/login.php?estado=error");
        exit;
    }

    try {

        // Buscar al cliente por su correo
        $consulta = $pdo->prepare(
            "SELECT id_cliente, nombre, email, password, activo
             FROM clientes
             WHERE email = ?
             LIMIT 1"
        );

        $consulta->execute([$email]);

        $cliente = $consulta->fetch();

        // Comprobar que exista y que su contraseña coincida
        if (!$cliente || !password_verify($password, $cliente["password"])) {
            header("Location: ../view/autenticacion/login.php?estado=credenciales");
            exit;
        }

        // Un cliente desactivado por el administrador no puede ingresar
        if ((int)$cliente["activo"] !== 1) {
            header("Location: ../view/autenticacion/login.php?estado=inactivo");
            exit;
        }

        // Regenerar el identificador de sesión
        session_regenerate_id(true);

        // Guardar los datos necesarios del cliente en la sesión
        $_SESSION["cliente_id"] = $cliente["id_cliente"];
        $_SESSION["cliente_nombre"] = $cliente["nombre"];
        $_SESSION["cliente_email"] = $cliente["email"];

        // Dirigir al cliente a su página principal
        header("Location: ../view/cliente/inicio.php");
        exit;

    } catch (PDOException $e) {

        error_log($e->getMessage());

        header("Location: ../view/autenticacion/login.php?estado=error");
        exit;
    }
}

// Si llega una acción desconocida
header("Location: ../index.php");
exit;

?>
