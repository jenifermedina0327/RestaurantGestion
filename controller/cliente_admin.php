<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: ../view/autenticacion/login_admin.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../view/administrador/clientes.php");
    exit;
}

require_once "../config/conexion.php";

$accion    = $_POST["accion"] ?? "";
$idCliente = (int)($_POST["id_cliente"] ?? 0);

// Para volver a la misma búsqueda / el mismo detalle
$busqueda = trim($_POST["q"] ?? "");
$filtro   = $_POST["filtro"] ?? "";
$volverA  = $_POST["volver_a"] ?? "lista";

function volver(int $idCliente, string $busqueda, string $filtro, string $volverA, string $resultado): void
{
    $params = ["resultado" => $resultado];

    if ($volverA === "detalle" && $idCliente > 0) {
        $params["ver"] = $idCliente;
    }

    if ($busqueda !== "") {
        $params["q"] = $busqueda;
    }

    if ($filtro !== "") {
        $params["filtro"] = $filtro;
    }

    header("Location: ../view/administrador/clientes.php?" . http_build_query($params));
    exit;
}

try {

    if ($accion === "cambiar_activo" && $idCliente > 0) {

        $stmt = $pdo->prepare("SELECT activo FROM clientes WHERE id_cliente = ?");
        $stmt->execute([$idCliente]);
        $cliente = $stmt->fetch();

        if (!$cliente) {
            volver(0, $busqueda, $filtro, "lista", "no_existe");
        }

        $nuevo = (int)$cliente["activo"] === 1 ? 0 : 1;

        $stmt = $pdo->prepare("UPDATE clientes SET activo = ? WHERE id_cliente = ?");
        $stmt->execute([$nuevo, $idCliente]);

        volver($idCliente, $busqueda, $filtro, $volverA, $nuevo === 1 ? "activado" : "desactivado");
    }

    volver(0, $busqueda, $filtro, "lista", "datos_invalidos");

} catch (Throwable $e) {

    error_log("Error al actualizar cliente: " . $e->getMessage());
    volver(0, $busqueda, $filtro, "lista", "error");
}
