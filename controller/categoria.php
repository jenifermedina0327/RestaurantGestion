<?php

session_start();

require_once "../config/conexion.php";

$ruta = "../view/administrador/categorias.php";

// Verificar sesión administrativa
if (!isset($_SESSION["admin_id"])) {
    header("Location: ../view/autenticacion/login_admin.php");
    exit;
}

// Solo aceptar solicitudes POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: $ruta");
    exit;
}

$accion = $_POST["accion"] ?? "";

try {

    // =====================================
    // REGISTRAR CATEGORÍA
    // =====================================

    if ($accion === "registrar") {

        $nombre = trim($_POST["nombre"] ?? "");
        $descripcion = trim($_POST["descripcion"] ?? "");

        if ($nombre === "") {
            header("Location: $ruta?estado=vacio");
            exit;
        }

        $consulta = $pdo->prepare(
            "SELECT id_categoria FROM categorias
             WHERE nombre = ? LIMIT 1"
        );

        $consulta->execute([$nombre]);

        if ($consulta->fetch()) {
            header("Location: $ruta?estado=duplicado");
            exit;
        }

        $consulta = $pdo->prepare(
            "INSERT INTO categorias (nombre, descripcion, disponible)
             VALUES (?, ?, 1)"
        );

        $consulta->execute([$nombre, $descripcion]);

        header("Location: $ruta?estado=exito");
        exit;
    }


    // =====================================
    // EDITAR CATEGORÍA
    // =====================================

    if ($accion === "editar") {

        $id = filter_var(
            $_POST["id_categoria"] ?? null,
            FILTER_VALIDATE_INT
        );

        $nombre = trim($_POST["nombre"] ?? "");
        $descripcion = trim($_POST["descripcion"] ?? "");

        if (!$id || $nombre === "") {
            header("Location: $ruta?estado=datos_invalidos");
            exit;
        }

        // Comprobar que no exista otra categoría con ese nombre
        $consulta = $pdo->prepare(
            "SELECT id_categoria FROM categorias
             WHERE nombre = ? AND id_categoria != ?
             LIMIT 1"
        );

        $consulta->execute([$nombre, $id]);

        if ($consulta->fetch()) {
            header("Location: $ruta?estado=duplicado");
            exit;
        }

        $consulta = $pdo->prepare(
            "UPDATE categorias
             SET nombre = ?, descripcion = ?
             WHERE id_categoria = ?"
        );

        $consulta->execute([$nombre, $descripcion, $id]);

        header("Location: $ruta?estado=actualizado");
        exit;
    }


    // =====================================
    // CAMBIAR DISPONIBILIDAD
    // =====================================

    if ($accion === "disponibilidad") {

        $id = filter_var(
            $_POST["id_categoria"] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$id) {
            header("Location: $ruta?estado=datos_invalidos");
            exit;
        }

        $consulta = $pdo->prepare(
            "UPDATE categorias
             SET disponible = IF(disponible = 1, 0, 1)
             WHERE id_categoria = ?"
        );

        $consulta->execute([$id]);

        header("Location: $ruta?estado=disponibilidad");
        exit;
    }


    // =====================================
    // ELIMINAR CATEGORÍA
    // =====================================

    if ($accion === "eliminar") {

        $id = filter_var(
            $_POST["id_categoria"] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$id) {
            header("Location: $ruta?estado=datos_invalidos");
            exit;
        }

        // Comprobar si tiene platos asociados
        $consulta = $pdo->prepare(
            "SELECT COUNT(*) FROM platos
             WHERE id_categoria = ?"
        );

        $consulta->execute([$id]);

        $cantidadPlatos = $consulta->fetchColumn();

        if ($cantidadPlatos > 0) {
            header("Location: $ruta?estado=tiene_platos");
            exit;
        }

        $consulta = $pdo->prepare(
            "DELETE FROM categorias
             WHERE id_categoria = ?"
        );

        $consulta->execute([$id]);

        header("Location: $ruta?estado=eliminado");
        exit;
    }


    // Acción no reconocida
    header("Location: $ruta?estado=error");
    exit;

} catch (PDOException $e) {

    error_log("Error en gestión de categorías: " . $e->getMessage());

    header("Location: $ruta?estado=error");
    exit;
}
