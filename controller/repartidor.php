<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: ../view/autenticacion/login_admin.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../view/administrador/repartidores.php");
    exit;
}

require_once "../config/conexion.php";

function volver(string $estado): void
{
    header("Location: ../view/administrador/repartidores.php?estado=" . $estado);
    exit;
}

$accion = $_POST["accion"] ?? "";

try {

    /* ---------- REGISTRAR / EDITAR ---------- */

    if ($accion === "registrar" || $accion === "editar") {

        $nombre   = trim($_POST["nombre"] ?? "");
        $telefono = trim($_POST["telefono"] ?? "");
        $vehiculo = trim($_POST["vehiculo"] ?? "");

        if ($nombre === "" || $telefono === "" || $vehiculo === "") {
            volver("vacio");
        }

        if (
            mb_strlen($nombre) > 100 ||
            mb_strlen($telefono) > 20 ||
            mb_strlen($vehiculo) > 80 ||
            !preg_match('/^[0-9+\s()-]{6,20}$/', $telefono)
        ) {
            volver("datos_invalidos");
        }

        if ($accion === "registrar") {

            $stmt = $pdo->prepare(
                "INSERT INTO repartidores (nombre, telefono, vehiculo) VALUES (?, ?, ?)"
            );
            $stmt->execute([$nombre, $telefono, $vehiculo]);

            volver("exito");
        }

        $id = (int)($_POST["id_repartidor"] ?? 0);

        $stmt = $pdo->prepare(
            "UPDATE repartidores SET nombre = ?, telefono = ?, vehiculo = ?
             WHERE id_repartidor = ?"
        );
        $stmt->execute([$nombre, $telefono, $vehiculo, $id]);

        volver("actualizado");
    }

    /* ---------- DISPONIBLE / INACTIVO ---------- */

    if ($accion === "cambiar_estado") {

        $id = (int)($_POST["id_repartidor"] ?? 0);

        $stmt = $pdo->prepare("SELECT estado FROM repartidores WHERE id_repartidor = ?");
        $stmt->execute([$id]);
        $repartidor = $stmt->fetch();

        if (!$repartidor) {
            volver("datos_invalidos");
        }

        // "Ocupado" lo controlan los pedidos, no se cambia a mano.
        if ($repartidor["estado"] === "Ocupado") {
            volver("ocupado");
        }

        $nuevo = $repartidor["estado"] === "Disponible" ? "Inactivo" : "Disponible";

        $stmt = $pdo->prepare("UPDATE repartidores SET estado = ? WHERE id_repartidor = ?");
        $stmt->execute([$nuevo, $id]);

        volver("estado_cambiado");
    }

    /* ---------- ELIMINAR ---------- */

    if ($accion === "eliminar") {

        $id = (int)($_POST["id_repartidor"] ?? 0);

        // No se elimina un repartidor con pedidos asociados (se perdería el historial).
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM pedidos WHERE id_repartidor = ?");
        $stmt->execute([$id]);

        if ((int)$stmt->fetchColumn() > 0) {
            volver("tiene_pedidos");
        }

        $stmt = $pdo->prepare("DELETE FROM repartidores WHERE id_repartidor = ?");
        $stmt->execute([$id]);

        volver("eliminado");
    }

    volver("datos_invalidos");

} catch (Throwable $e) {

    error_log("Error en repartidores: " . $e->getMessage());
    volver("error");
}
