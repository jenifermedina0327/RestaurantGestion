<?php
session_start();

// Solo administradores autenticados
if (!isset($_SESSION["admin_id"])) {
    header("Location: ../view/autenticacion/login_admin.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../view/administrador/pedidos.php");
    exit;
}

require_once "../config/conexion.php";

// Valores exactos de los ENUM de la tabla pedidos.
$estadosPedido  = ["Pendiente", "En Preparacion", "En Camino", "Entregado", "Cancelado"];
$estadosPago    = ["Pendiente", "Pagado"];
$estadosFinales = ["Entregado", "Cancelado"];

$accion  = $_POST["accion"] ?? "";
$idPedido = (int)($_POST["id_pedido"] ?? 0);
$filtro  = $_POST["filtro"] ?? "";
$idAdmin = (int)$_SESSION["admin_id"];

function volver(int $idPedido, string $filtro, string $resultado): void
{
    $params = ["resultado" => $resultado];

    if ($idPedido > 0) {
        $params["ver"] = $idPedido;
    }

    if ($filtro !== "") {
        $params["filtro"] = $filtro;
    }

    header("Location: ../view/administrador/pedidos.php?" . http_build_query($params));
    exit;
}

if ($idPedido <= 0) {
    volver(0, $filtro, "datos_invalidos");
}

try {

    $pdo->beginTransaction();

    // Se bloquea la fila para evitar cambios simultáneos.
    $stmt = $pdo->prepare(
        "SELECT estado, id_repartidor, metodo_pago, estado_pago
         FROM pedidos WHERE id_pedido = ? FOR UPDATE"
    );
    $stmt->execute([$idPedido]);
    $pedido = $stmt->fetch();

    if (!$pedido) {
        $pdo->rollBack();
        volver(0, $filtro, "no_existe");
    }

    $estadoActual = $pedido["estado"];
    $repartidorActual = $pedido["id_repartidor"] !== null ? (int)$pedido["id_repartidor"] : null;

    // Un pedido entregado o cancelado ya no se modifica.
    if (in_array($estadoActual, $estadosFinales, true)) {
        $pdo->rollBack();
        volver($idPedido, $filtro, "finalizado");
    }

    /* ---------- CAMBIAR ESTADO DEL PEDIDO ---------- */

    if ($accion === "cambiar_estado") {

        $nuevoEstado = $_POST["estado"] ?? "";

        if (!in_array($nuevoEstado, $estadosPedido, true)) {
            $pdo->rollBack();
            volver($idPedido, $filtro, "datos_invalidos");
        }

        if ($nuevoEstado === $estadoActual) {
            $pdo->rollBack();
            volver($idPedido, $filtro, "sin_cambios");
        }

        // Para enviar un pedido debe tener repartidor.
        if ($nuevoEstado === "En Camino" && $repartidorActual === null) {
            $pdo->rollBack();
            volver($idPedido, $filtro, "falta_repartidor");
        }

        $stmt = $pdo->prepare("UPDATE pedidos SET estado = ? WHERE id_pedido = ?");
        $stmt->execute([$nuevoEstado, $idPedido]);

        $stmt = $pdo->prepare("
            INSERT INTO historial_estados_pedido
                (id_pedido, id_administrador, estado_anterior, estado_nuevo)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$idPedido, $idAdmin, $estadoActual, $nuevoEstado]);

        // Pedido en efectivo entregado: el dinero ya fue cobrado.
        if (
            $nuevoEstado === "Entregado" &&
            $pedido["metodo_pago"] === "Efectivo" &&
            $pedido["estado_pago"] === "Pendiente"
        ) {
            $stmt = $pdo->prepare("UPDATE pedidos SET estado_pago = 'Pagado' WHERE id_pedido = ?");
            $stmt->execute([$idPedido]);
        }

        // Al finalizar el pedido, el repartidor queda libre.
        if (in_array($nuevoEstado, $estadosFinales, true) && $repartidorActual !== null) {
            $stmt = $pdo->prepare(
                "UPDATE repartidores SET estado = 'Disponible'
                 WHERE id_repartidor = ? AND estado = 'Ocupado'"
            );
            $stmt->execute([$repartidorActual]);
        }

        $pdo->commit();
        volver($idPedido, $filtro, "estado_actualizado");
    }

    /* ---------- CAMBIAR ESTADO DEL PAGO ---------- */

    if ($accion === "cambiar_pago") {

        $nuevoPago = $_POST["estado_pago"] ?? "";

        if (!in_array($nuevoPago, $estadosPago, true)) {
            $pdo->rollBack();
            volver($idPedido, $filtro, "datos_invalidos");
        }

        $stmt = $pdo->prepare("UPDATE pedidos SET estado_pago = ? WHERE id_pedido = ?");
        $stmt->execute([$nuevoPago, $idPedido]);

        $pdo->commit();
        volver($idPedido, $filtro, "pago_actualizado");
    }

    /* ---------- ASIGNAR / QUITAR REPARTIDOR ---------- */

    if ($accion === "asignar_repartidor") {

        $nuevoRepartidor = (int)($_POST["id_repartidor"] ?? 0);

        // 0 = quitar repartidor
        if ($nuevoRepartidor === 0) {

            if ($estadoActual === "En Camino") {
                $pdo->rollBack();
                volver($idPedido, $filtro, "repartidor_requerido");
            }

            if ($repartidorActual !== null) {
                $stmt = $pdo->prepare(
                    "UPDATE repartidores SET estado = 'Disponible'
                     WHERE id_repartidor = ? AND estado = 'Ocupado'"
                );
                $stmt->execute([$repartidorActual]);
            }

            $stmt = $pdo->prepare("UPDATE pedidos SET id_repartidor = NULL WHERE id_pedido = ?");
            $stmt->execute([$idPedido]);

            $pdo->commit();
            volver($idPedido, $filtro, "repartidor_quitado");
        }

        if ($nuevoRepartidor === $repartidorActual) {
            $pdo->rollBack();
            volver($idPedido, $filtro, "sin_cambios");
        }

        $stmt = $pdo->prepare(
            "SELECT estado FROM repartidores WHERE id_repartidor = ? FOR UPDATE"
        );
        $stmt->execute([$nuevoRepartidor]);
        $repartidor = $stmt->fetch();

        if (!$repartidor) {
            $pdo->rollBack();
            volver($idPedido, $filtro, "datos_invalidos");
        }

        if ($repartidor["estado"] !== "Disponible") {
            $pdo->rollBack();
            volver($idPedido, $filtro, "repartidor_no_disponible");
        }

        // Liberar al repartidor anterior, si lo había.
        if ($repartidorActual !== null) {
            $stmt = $pdo->prepare(
                "UPDATE repartidores SET estado = 'Disponible'
                 WHERE id_repartidor = ? AND estado = 'Ocupado'"
            );
            $stmt->execute([$repartidorActual]);
        }

        $stmt = $pdo->prepare("UPDATE repartidores SET estado = 'Ocupado' WHERE id_repartidor = ?");
        $stmt->execute([$nuevoRepartidor]);

        $stmt = $pdo->prepare("UPDATE pedidos SET id_repartidor = ? WHERE id_pedido = ?");
        $stmt->execute([$nuevoRepartidor, $idPedido]);

        $pdo->commit();
        volver($idPedido, $filtro, "repartidor_asignado");
    }

    $pdo->rollBack();
    volver($idPedido, $filtro, "datos_invalidos");

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("Error al actualizar pedido: " . $e->getMessage());
    volver($idPedido, $filtro, "error");
}
