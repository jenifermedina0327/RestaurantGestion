<?php

session_start();

require_once "../config/conexion.php";

// Solo administradores
if (!isset($_SESSION["admin_id"])) {
    header("Location: ../view/autenticacion/login_admin.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../view/administrador/platos.php");
    exit;
}

$accion = $_POST["accion"] ?? "";

$rutaDestino = __DIR__ . "/../assets/img/platos/";

function volverPlatos($estado) {
    header("Location: ../view/administrador/platos.php?estado=" . $estado);
    exit;
}

// Procesar una fotografía subida
function guardarImagen($archivo, $rutaDestino) {

    if (!isset($archivo) || $archivo["error"] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($archivo["error"] !== UPLOAD_ERR_OK) {
        throw new Exception("Error al subir la imagen.");
    }

    // Máximo 5 MB
    if ($archivo["size"] > 5 * 1024 * 1024) {
        throw new Exception("La imagen supera los 5 MB.");
    }

    // Comprobar que sea una imagen real
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $tipo = $finfo->file($archivo["tmp_name"]);

    $tiposPermitidos = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp"
    ];

    if (!isset($tiposPermitidos[$tipo])) {
        throw new Exception("Formato de imagen no permitido.");
    }

    $nombreArchivo = bin2hex(random_bytes(16)) . "." . $tiposPermitidos[$tipo];

    if (!move_uploaded_file(
        $archivo["tmp_name"],
        $rutaDestino . $nombreArchivo
    )) {
        throw new Exception("No se pudo guardar la imagen.");
    }

    return "assets/img/platos/" . $nombreArchivo;
}

// Eliminar una fotografía del servidor
function eliminarImagen($ruta) {

    if (!$ruta) {
        return;
    }

    $rutaArchivo = realpath(__DIR__ . "/../" . $ruta);
    $carpetaPermitida = realpath(__DIR__ . "/../assets/img/platos");

    if (
        $rutaArchivo &&
        $carpetaPermitida &&
        strpos($rutaArchivo, $carpetaPermitida . DIRECTORY_SEPARATOR) === 0 &&
        is_file($rutaArchivo)
    ) {
        unlink($rutaArchivo);
    }
}

try {

    // ==========================================
    // REGISTRAR PLATO
    // ==========================================

    if ($accion === "registrar") {

        $nombre = trim($_POST["nombre"] ?? "");
        $descripcion = trim($_POST["descripcion"] ?? "");
        $idCategoria = filter_input(
            INPUT_POST,
            "id_categoria",
            FILTER_VALIDATE_INT
        );
        $precio = $_POST["precio"] ?? "";

        if (
            $nombre === "" ||
            !$idCategoria ||
            !is_numeric($precio) ||
            !is_finite((float)$precio) ||
            (float)$precio < 0
        ) {
            volverPlatos("datos_invalidos");
        }

        // Comprobar que exista la categoría
        $consulta = $pdo->prepare(
            "SELECT id_categoria FROM categorias WHERE id_categoria = ?"
        );

        $consulta->execute([$idCategoria]);

        if (!$consulta->fetch()) {
            volverPlatos("categoria_invalida");
        }

        $imagen = guardarImagen($_FILES["imagen"] ?? null, $rutaDestino);

        $consulta = $pdo->prepare(
            "INSERT INTO platos
            (id_categoria, nombre, descripcion, precio, imagen, disponible)
            VALUES (?, ?, ?, ?, ?, 1)"
        );

        $consulta->execute([
            $idCategoria,
            $nombre,
            $descripcion,
            $precio,
            $imagen
        ]);

        volverPlatos("exito");
    }


    // ==========================================
    // EDITAR PLATO
    // ==========================================

    elseif ($accion === "editar") {

        $id = filter_input(
            INPUT_POST,
            "id_plato",
            FILTER_VALIDATE_INT
        );

        $nombre = trim($_POST["nombre"] ?? "");
        $descripcion = trim($_POST["descripcion"] ?? "");
        $idCategoria = filter_input(
            INPUT_POST,
            "id_categoria",
            FILTER_VALIDATE_INT
        );
        $precio = $_POST["precio"] ?? "";

        if (
            !$id ||
            $nombre === "" ||
            !$idCategoria ||
            !is_numeric($precio) ||
            !is_finite((float)$precio) ||
            (float)$precio < 0
        ) {
            volverPlatos("datos_invalidos");
        }

        // Buscar el plato actual
        $consulta = $pdo->prepare(
            "SELECT * FROM platos WHERE id_plato = ?"
        );

        $consulta->execute([$id]);
        $platoActual = $consulta->fetch();

        if (!$platoActual) {
            volverPlatos("no_encontrado");
        }

        // Comprobar categoría
        $consulta = $pdo->prepare(
            "SELECT id_categoria FROM categorias WHERE id_categoria = ?"
        );

        $consulta->execute([$idCategoria]);

        if (!$consulta->fetch()) {
            volverPlatos("categoria_invalida");
        }

        // Mantener la fotografía anterior si no se sube otra
        $imagen = $platoActual["imagen"];
        $nuevaImagen = guardarImagen(
            $_FILES["imagen"] ?? null,
            $rutaDestino
        );

        if ($nuevaImagen !== null) {
            $imagen = $nuevaImagen;
        }

        $consulta = $pdo->prepare(
            "UPDATE platos
             SET id_categoria = ?,
                 nombre = ?,
                 descripcion = ?,
                 precio = ?,
                 imagen = ?
             WHERE id_plato = ?"
        );

        $consulta->execute([
            $idCategoria,
            $nombre,
            $descripcion,
            $precio,
            $imagen,
            $id
        ]);

        // Si se reemplazó la imagen, eliminar la anterior
        if ($nuevaImagen !== null) {
            eliminarImagen($platoActual["imagen"]);
        }

        volverPlatos("editado");
    }


    // ==========================================
    // CAMBIAR DISPONIBILIDAD
    // ==========================================

    elseif ($accion === "cambiar_disponibilidad") {

        $id = filter_input(
            INPUT_POST,
            "id_plato",
            FILTER_VALIDATE_INT
        );

        if (!$id) {
            volverPlatos("datos_invalidos");
        }

        $consulta = $pdo->prepare(
            "UPDATE platos
             SET disponible = IF(disponible = 1, 0, 1)
             WHERE id_plato = ?"
        );

        $consulta->execute([$id]);

        volverPlatos("disponibilidad");
    }


    // ==========================================
    // ELIMINAR PLATO
    // ==========================================

    elseif ($accion === "eliminar") {

        $id = filter_input(
            INPUT_POST,
            "id_plato",
            FILTER_VALIDATE_INT
        );

        if (!$id) {
            volverPlatos("datos_invalidos");
        }

        $consulta = $pdo->prepare(
            "SELECT * FROM platos WHERE id_plato = ?"
        );

        $consulta->execute([$id]);
        $plato = $consulta->fetch();

        if (!$plato) {
            volverPlatos("no_encontrado");
        }

        // Comprobar si el plato aparece en pedidos anteriores
        $consulta = $pdo->prepare(
            "SELECT COUNT(*) FROM detalle_pedidos WHERE id_plato = ?"
        );

        $consulta->execute([$id]);

        if ($consulta->fetchColumn() > 0) {
            volverPlatos("tiene_pedidos");
        }

        $consulta = $pdo->prepare(
            "DELETE FROM platos WHERE id_plato = ?"
        );

        $consulta->execute([$id]);

        eliminarImagen($plato["imagen"]);

        volverPlatos("eliminado");
    }


    else {
        volverPlatos("error");
    }

} catch (Throwable $e) {

    error_log("Error en gestión de platos: " . $e->getMessage());

    volverPlatos("error");
}
