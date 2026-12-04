<?php
session_start();

$esAjax = (
    isset($_SERVER["HTTP_X_REQUESTED_WITH"]) &&
    strtolower($_SERVER["HTTP_X_REQUESTED_WITH"]) === "xmlhttprequest"
);

function responderAjax($datos) {
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($datos);
    exit;
}

if (!isset($_SESSION["cliente_id"])) {
    if ($esAjax) {
        http_response_code(401);
        responderAjax([
            "exito" => false,
            "mensaje" => "sesion_expirada"
        ]);
    }

    header("Location: ../view/autenticacion/login.php");
    exit;
}

require_once "../config/conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    if ($esAjax) {
        http_response_code(405);
        responderAjax(["exito" => false, "mensaje" => "metodo_no_permitido"]);
    }

    header("Location: ../view/cliente/menu.php");
    exit;
}

$accion = $_POST["accion"] ?? "";
$idPlato = filter_input(INPUT_POST, "id_plato", FILTER_VALIDATE_INT);

if (!$idPlato || $idPlato <= 0) {
    if ($esAjax) {
        http_response_code(400);
        responderAjax(["exito" => false, "mensaje" => "plato_invalido"]);
    }

    header("Location: ../view/cliente/menu.php?estado=error");
    exit;
}

if (!isset($_SESSION["carrito"])) {
    $_SESSION["carrito"] = [];
}

try {

    if ($accion === "agregar" || $accion === "actualizar") {

        // Verificar que el plato y su categoría estén disponibles.
        $sql = "
            SELECT p.id_plato
            FROM platos p
            INNER JOIN categorias c ON c.id_categoria = p.id_categoria
            WHERE p.id_plato = ?
              AND p.disponible = 1
              AND c.disponible = 1
            LIMIT 1
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$idPlato]);

        if (!$stmt->fetch()) {
            unset($_SESSION["carrito"][$idPlato]);

            if ($esAjax) {
                responderAjax([
                    "exito" => false,
                    "mensaje" => "no_disponible",
                    "cantidad" => 0,
                    "total_carrito" => array_sum($_SESSION["carrito"])
                ]);
            }

            header("Location: ../view/cliente/carrito.php?estado=eliminado");
            exit;
        }

        if ($accion === "agregar") {

            $cantidadActual = (int)($_SESSION["carrito"][$idPlato] ?? 0);

            if ($cantidadActual >= 99) {
                if ($esAjax) {
                    responderAjax([
                        "exito" => false,
                        "mensaje" => "limite_alcanzado",
                        "cantidad" => $cantidadActual,
                        "total_carrito" => array_sum($_SESSION["carrito"])
                    ]);
                }

                header("Location: ../view/cliente/menu.php?estado=error");
                exit;
            }

            $_SESSION["carrito"][$idPlato] = $cantidadActual + 1;

            if ($esAjax) {
                responderAjax([
                    "exito" => true,
                    "mensaje" => "agregado",
                    "cantidad" => (int)$_SESSION["carrito"][$idPlato],
                    "total_carrito" => array_sum($_SESSION["carrito"])
                ]);
            }

            header("Location: ../view/cliente/menu.php?estado=agregado");
            exit;
        }

        // Actualizar cantidad desde la página del carrito.
        $cantidad = filter_input(INPUT_POST, "cantidad", FILTER_VALIDATE_INT);

        if (!$cantidad || $cantidad < 1 || $cantidad > 99) {
            header("Location: ../view/cliente/carrito.php?estado=error");
            exit;
        }

        $_SESSION["carrito"][$idPlato] = $cantidad;

        header("Location: ../view/cliente/carrito.php?estado=actualizado");
        exit;
    }

    if ($accion === "eliminar") {
        unset($_SESSION["carrito"][$idPlato]);

        header("Location: ../view/cliente/carrito.php?estado=eliminado");
        exit;
    }

} catch (PDOException $e) {
    error_log("Error en el carrito: " . $e->getMessage());

    if ($esAjax) {
        http_response_code(500);
        responderAjax([
            "exito" => false,
            "mensaje" => "error"
        ]);
    }

    header("Location: ../view/cliente/carrito.php?estado=error");
    exit;
}

header("Location: ../view/cliente/menu.php");
exit;
