<?php
session_start();

if (!isset($_SESSION["cliente_id"])) {
    header("Location: ../view/autenticacion/login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../view/cliente/carrito.php");
    exit;
}

require_once "../config/conexion.php";

$idCliente = (int)$_SESSION["cliente_id"];

// Si el administrador desactivó al cliente, se cierra su sesión.
$consultaActivo = $pdo->prepare("SELECT activo FROM clientes WHERE id_cliente = ?");
$consultaActivo->execute([$idCliente]);

if ((int)$consultaActivo->fetchColumn() !== 1) {
    session_destroy();
    header("Location: ../view/autenticacion/login.php?estado=inactivo");
    exit;
}
$carrito = $_SESSION["carrito"] ?? [];

$direccion = trim($_POST["direccion_entrega"] ?? "");
$telefono = trim($_POST["telefono_contacto"] ?? "");
$metodoPago = $_POST["metodo_pago"] ?? "";
$observaciones = trim($_POST["observaciones"] ?? "");

$metodosPermitidos = ["Efectivo", "Tarjeta", "Transferencia"];

if (
    empty($carrito) ||
    $direccion === "" ||
    $telefono === "" ||
    !in_array($metodoPago, $metodosPermitidos, true) ||
    strlen($direccion) > 255 ||
    strlen($telefono) > 30 ||
    strlen($observaciones) > 500
) {
    header("Location: ../view/cliente/checkout.php?estado=error");
    exit;
}

// Valores iniciales del pago.
$estadoPago = "Pendiente";
$referenciaPago = null;

// Validación de la tarjeta de demostración.
if ($metodoPago === "Tarjeta") {

    $titularTarjeta = trim($_POST["titular_tarjeta"] ?? "");
    $numeroTarjeta = preg_replace('/\D/', '', $_POST["numero_tarjeta"] ?? "");
    $vencimiento = trim($_POST["vencimiento_tarjeta"] ?? "");
    $cvv = trim($_POST["cvv_tarjeta"] ?? "");

    // Validar titular.
    if ($titularTarjeta === "" || strlen($titularTarjeta) > 80) {
        header("Location: ../view/cliente/checkout.php?estado=tarjeta_invalida");
        exit;
    }

    // Validar número de tarjeta: entre 13 y 19 dígitos.
    if (!preg_match('/^[0-9]{13,19}$/', $numeroTarjeta)) {
        header("Location: ../view/cliente/checkout.php?estado=tarjeta_invalida");
        exit;
    }

    // Validar CVV: 3 o 4 dígitos.
    if (!preg_match('/^[0-9]{3,4}$/', $cvv)) {
        header("Location: ../view/cliente/checkout.php?estado=tarjeta_invalida");
        exit;
    }

    // Validar formato de vencimiento MM/YY.
    if (!preg_match('/^(0[1-9]|1[0-2])\/([0-9]{2})$/', $vencimiento)) {
        header("Location: ../view/cliente/checkout.php?estado=tarjeta_invalida");
        exit;
    }

    // Comprobar que la tarjeta no esté vencida.
    [$mes, $anio] = explode("/", $vencimiento);

    $fechaVencimiento = DateTime::createFromFormat(
        '!m/y',
        $vencimiento
    );

    $fechaActual = new DateTime('first day of this month');

    if (!$fechaVencimiento || $fechaVencimiento < $fechaActual) {
        header("Location: ../view/cliente/checkout.php?estado=tarjeta_invalida");
        exit;
    }

    // Simulación: el pago se considera aprobado.
    $estadoPago = "Pagado";
    $referenciaPago = "SIMULADO-TARJETA";
}

// Validación de la transferencia simulada.
if ($metodoPago === "Transferencia") {

    $referenciaTransferencia = trim(
        $_POST["referencia_transferencia"] ?? ""
    );

    if (
        strlen($referenciaTransferencia) < 4 ||
        strlen($referenciaTransferencia) > 80
    ) {
        header("Location: ../view/cliente/checkout.php?estado=error");
        exit;
    }

    // Se registra la referencia, pero el pago queda pendiente de verificación.
    $referenciaPago = "SIMULADO-TRANSFERENCIA-" .
        preg_replace('/[^a-zA-Z0-9_-]/', '', $referenciaTransferencia);
}

// Preparar los productos del carrito.
$ids = [];

foreach ($carrito as $id => $cantidad) {
    $id = (int)$id;
    $cantidad = (int)$cantidad;

    if ($id <= 0 || $cantidad < 1 || $cantidad > 99) {
        header("Location: ../view/cliente/carrito.php?estado=error");
        exit;
    }

    $ids[$id] = $cantidad;
}

try {
    $pdo->beginTransaction();

    $listaIds = array_keys($ids);
    $marcadores = implode(",", array_fill(0, count($listaIds), "?"));

    $sql = "
        SELECT p.id_plato, p.nombre, p.precio
        FROM platos p
        INNER JOIN categorias c ON c.id_categoria = p.id_categoria
        WHERE p.id_plato IN ($marcadores)
          AND p.disponible = 1
          AND c.disponible = 1
        FOR UPDATE
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($listaIds);
    $platos = $stmt->fetchAll();

    if (count($platos) !== count($ids)) {
        $pdo->rollBack();

        header("Location: ../view/cliente/checkout.php?estado=sin_disponibilidad");
        exit;
    }

    $total = 0;
    $detalles = [];

    foreach ($platos as $plato) {
        $idPlato = (int)$plato["id_plato"];
        $cantidad = $ids[$idPlato];
        $precio = (float)$plato["precio"];
        $subtotal = $precio * $cantidad;

        $total += $subtotal;

        $detalles[] = [
            "id_plato" => $idPlato,
            "nombre" => $plato["nombre"],
            "cantidad" => $cantidad,
            "precio" => $precio,
            "subtotal" => $subtotal
        ];
    }

    // Pago en efectivo: se valida con el total calculado en el servidor.
    $efectivoRecibido = null;
    $vuelto = 0;

    if ($metodoPago === "Efectivo") {

        if (isset($_POST["monto_exacto"])) {
            $efectivoRecibido = round($total, 2);
        } else {
            $digitos = preg_replace('/\D/', '', $_POST["efectivo_recibido"] ?? "");

            if ($digitos === "" || strlen($digitos) > 8) {
                $pdo->rollBack();
                header("Location: ../view/cliente/checkout.php?estado=efectivo_invalido");
                exit;
            }

            $efectivoRecibido = (float)$digitos;
        }

        if ($efectivoRecibido + 0.001 < $total) {
            $pdo->rollBack();
            header("Location: ../view/cliente/checkout.php?estado=efectivo_insuficiente");
            exit;
        }

        $vuelto = round($efectivoRecibido - $total, 2);
    }

    // Registrar el pedido y la información del pago.
    $sqlPedido = "
        INSERT INTO pedidos (
            id_cliente,
            fecha_hora,
            estado,
            total,
            direccion_entrega,
            telefono_contacto,
            metodo_pago,
            estado_pago,
            efectivo_recibido,
            vuelto,
            referencia_pago,
            observaciones
        ) VALUES (
            ?, NOW(), 'Pendiente', ?, ?, ?, ?, ?, ?, ?, ?, ?
        )
    ";

    $stmtPedido = $pdo->prepare($sqlPedido);
    $stmtPedido->execute([
        $idCliente,
        $total,
        $direccion,
        $telefono,
        $metodoPago,
        $estadoPago,
        $efectivoRecibido,
        $vuelto,
        $referenciaPago,
        $observaciones !== "" ? $observaciones : null
    ]);

    $idPedido = (int)$pdo->lastInsertId();

    // Registrar cada producto del pedido.
    $sqlDetalle = "
        INSERT INTO detalle_pedidos (
            id_pedido,
            id_plato,
            nombre_plato,
            cantidad,
            precio_unitario,
            subtotal
        ) VALUES (?, ?, ?, ?, ?, ?)
    ";

    $stmtDetalle = $pdo->prepare($sqlDetalle);

    foreach ($detalles as $detalle) {
        $stmtDetalle->execute([
            $idPedido,
            $detalle["id_plato"],
            $detalle["nombre"],
            $detalle["cantidad"],
            $detalle["precio"],
            $detalle["subtotal"]
        ]);
    }

    $pdo->commit();

    unset($_SESSION["carrito"]);

    header("Location: ../view/cliente/pedido_confirmado.php?id=" . $idPedido);
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("Error al registrar pedido: " . $e->getMessage());

    header("Location: ../view/cliente/checkout.php?estado=error");
    exit;
}
