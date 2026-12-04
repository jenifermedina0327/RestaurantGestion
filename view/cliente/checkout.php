<?php
session_start();

if (!isset($_SESSION["cliente_id"])) {
    header("Location: ../autenticacion/login.php");
    exit;
}

require_once "../../config/conexion.php";

$idCliente = (int)$_SESSION["cliente_id"];
$carrito = $_SESSION["carrito"] ?? [];

if (empty($carrito)) {
    header("Location: carrito.php");
    exit;
}

// Obtener los datos guardados del cliente.
$stmt = $pdo->prepare("
    SELECT nombre, direccion, telefono
    FROM clientes
    WHERE id_cliente = ?
    LIMIT 1
");
$stmt->execute([$idCliente]);
$cliente = $stmt->fetch();

if (!$cliente) {
    header("Location: inicio.php");
    exit;
}

// Obtener los platos y sus precios actuales.
$ids = array_filter(array_map("intval", array_keys($carrito)));

if (empty($ids)) {
    header("Location: carrito.php");
    exit;
}

$marcadores = implode(",", array_fill(0, count($ids), "?"));

$sql = "
    SELECT p.id_plato, p.nombre, p.precio
    FROM platos p
    INNER JOIN categorias c ON c.id_categoria = p.id_categoria
    WHERE p.id_plato IN ($marcadores)
      AND p.disponible = 1
      AND c.disponible = 1
";

$stmt = $pdo->prepare($sql);
$stmt->execute($ids);
$platos = $stmt->fetchAll();

$total = 0;
foreach ($platos as $plato) {
    $cantidad = max(1, (int)($carrito[$plato["id_plato"]] ?? 1));
    $total += (float)$plato["precio"] * $cantidad;
}

function escaparCheckout($valor) {
    return htmlspecialchars((string)($valor ?? ""), ENT_QUOTES, "UTF-8");
}

$mensaje = $_GET["estado"] ?? "";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finalizar compra | Mesa &amp; Sazón</title>

    <link rel="stylesheet" href="../../assets/css/estilos.css">
    <link rel="stylesheet" href="../../assets/css/menu.css">
</head>
<body>

<header class="encabezado">
    <a href="../../index.php" class="logo">
        <span class="logo-icono">🍴</span>
        <span>Mesa &amp; Sazón</span>
    </a>

    <nav class="menu-navegacion">
        <a href="menu.php">Menú</a>
        <a href="carrito.php">Mi carrito</a>
    </nav>
</header>

<main class="menu-principal">

    <section class="menu-bienvenida">
        <span class="menu-etiqueta">ÚLTIMO PASO</span>
        <h1>Finalizar pedido</h1>
        <p>Completa los datos para que podamos llevar tu pedido hasta ti.</p>
    </section>

    <?php if ($mensaje === "error"): ?>
        <div class="menu-mensaje menu-mensaje-error">
            No se pudo procesar el pedido. Revisa los datos e inténtalo nuevamente.
        </div>
        
    <?php elseif ($mensaje === "sin_disponibilidad"): ?>
        <div class="menu-mensaje menu-mensaje-error">
            Uno o más platos ya no están disponibles. Revisa tu carrito.
        </div>
 
<?php elseif ($mensaje === "efectivo_invalido"): ?>

    <div class="menu-mensaje menu-mensaje-error">
        Indica con cuánto vas a pagar en efectivo (solo números).
    </div>

<?php elseif ($mensaje === "efectivo_insuficiente"): ?>

    <div class="menu-mensaje menu-mensaje-error">
        El monto con el que pagarás debe ser igual o mayor al total del pedido.
    </div>

<?php elseif ($mensaje === "tarjeta_invalida"): ?>

    <div class="menu-mensaje menu-mensaje-error">
        Los datos de la tarjeta no tienen un formato válido.
        Revisa los campos e inténtalo nuevamente.
    </div>

<?php endif; ?>



    <div class="checkout-contenedor">

        <form action="../../controller/pedido.php" method="POST" class="checkout-formulario">

            <section class="checkout-seccion">
                <h2>Datos de entrega</h2>

                <div class="checkout-campo">
                    <label>Nombre del cliente</label>
                    <input type="text" value="<?php echo escaparCheckout($cliente["nombre"]); ?>" disabled>
                </div>

                <div class="checkout-campo">
                    <label for="direccion">Dirección de entrega</label>
                    <input
                        type="text"
                        id="direccion"
                        name="direccion_entrega"
                        value="<?php echo escaparCheckout($cliente["direccion"]); ?>"
                        maxlength="255"
                        required
                    >
                </div>

                <div class="checkout-campo">
                    <label for="telefono">Teléfono de contacto</label>
                    <input
                        type="tel"
                        id="telefono"
                        name="telefono_contacto"
                        value="<?php echo escaparCheckout($cliente["telefono"]); ?>"
                        maxlength="30"
                        required
                    >
                </div>

                <div class="checkout-campo">
                    <label for="observaciones">Observaciones (opcional)</label>
                    <textarea
                        id="observaciones"
                        name="observaciones"
                        rows="3"
                        maxlength="500"
                        placeholder="Indicaciones para la entrega, referencias, etc."
                    ></textarea>
                </div>
            </section>

            <section class="checkout-seccion">
    <h2>Método de pago</h2>

    <div class="checkout-metodos">

        <label class="checkout-metodo">
            <input
                type="radio"
                name="metodo_pago"
                value="Efectivo"
                required
                onchange="mostrarPago()"
            >
            <span>
                <strong>💵 Efectivo</strong>
                <small>Pagas cuando recibas tu pedido.</small>
            </span>
        </label>

        <label class="checkout-metodo">
            <input
                type="radio"
                name="metodo_pago"
                value="Tarjeta"
                onchange="mostrarPago()"
            >
            <span>
                <strong>💳 Tarjeta de crédito o débito</strong>
                <small>Simulación de pago electrónico.</small>
            </span>
        </label>

        <label class="checkout-metodo">
            <input
                type="radio"
                name="metodo_pago"
                value="Transferencia"
                onchange="mostrarPago()"
            >
            <span>
                <strong>🏦 Transferencia bancaria</strong>
                <small>Realiza una transferencia simulada.</small>
            </span>
        </label>

    </div>

    <!-- PAGO EN EFECTIVO -->
    <div id="pago-efectivo" class="pago-detalle" hidden>

        <div class="pago-detalle-encabezado">
            <span>💵</span>
            <div>
                <h3>Pago en efectivo</h3>
                <p>Indica con qué billete pagarás para que el repartidor lleve tu vuelto.</p>
            </div>
        </div>

        <div class="efectivo-fila">
            <span>Total a pagar</span>
            <strong>G. <?php echo number_format($total, 0, ",", "."); ?></strong>
        </div>

        <label class="efectivo-exacto">
            <input type="checkbox" id="monto_exacto" name="monto_exacto" value="1" disabled>
            <span>Pagaré con el monto exacto (no necesito vuelto)</span>
        </label>

        <div class="checkout-campo" id="campo-efectivo">
            <label for="efectivo_recibido">¿Con cuánto vas a pagar? (Gs.)</label>
            <input
                type="text"
                id="efectivo_recibido"
                name="efectivo_recibido"
                inputmode="numeric"
                placeholder="Ej. 100.000"
                maxlength="11"
                autocomplete="off"
                disabled
            >
            <small>Debe ser igual o mayor al total del pedido.</small>
        </div>

        <div class="efectivo-fila efectivo-vuelto" id="efectivo-vuelto" hidden>
            <span>Vuelto estimado</span>
            <strong id="efectivo-vuelto-valor">G. 0</strong>
        </div>

    </div>

    <!-- PAGO CON TARJETA -->
    <div id="pago-tarjeta" class="pago-detalle" hidden>

        <div class="pago-detalle-encabezado">
            <span>💳</span>
            <div>
                <h3>Datos de la tarjeta</h3>
                <p>Completa los datos de prueba para simular el pago.</p>
            </div>
        </div>

        <div class="pago-aviso">
            <strong>Modo de demostración</strong>
            <p>
                No ingreses datos de una tarjeta real. Utiliza exclusivamente
                los datos de prueba indicados en esta pantalla.
            </p>
        </div>

        <div class="checkout-campo">
            <label for="titular_tarjeta">Nombre del titular</label>
            <input
                type="text"
                id="titular_tarjeta"
                name="titular_tarjeta"
                placeholder="Ej. JUAN PEREZ"
                maxlength="80"
                autocomplete="off"
                disabled
            >
        </div>

        <div class="checkout-campo">
            <label for="numero_tarjeta">Número de tarjeta de prueba</label>
            <input
                type="text"
                id="numero_tarjeta"
                name="numero_tarjeta"
                placeholder="4242 4242 4242 4242"
                inputmode="numeric"
                maxlength="19"
                autocomplete="off"
                disabled
            >
        </div>

        <div class="pago-campos-dobles">

            <div class="checkout-campo">
                <label for="vencimiento_tarjeta">Vencimiento</label>
                <input
                    type="text"
                    id="vencimiento_tarjeta"
                    name="vencimiento_tarjeta"
                    placeholder="MM/AA"
                    maxlength="5"
                    autocomplete="off"
                    disabled
                >
            </div>

            <div class="checkout-campo">
                <label for="cvv_tarjeta">CVV de prueba</label>
                <input
                    type="password"
                    id="cvv_tarjeta"
                    name="cvv_tarjeta"
                    placeholder="123"
                    inputmode="numeric"
                    maxlength="3"
                    autocomplete="off"
                    disabled
                >
            </div>

        </div>

        <div class="pago-datos-prueba">
            **Datos para la simulación**

            <p>Número: 4242 4242 4242 4242</p>
            <p>Vencimiento: cualquier fecha futura</p>
            <p>CVV: 123</p>
        </div>

    </div>

    <!-- PAGO POR TRANSFERENCIA -->
    <div id="pago-transferencia" class="pago-detalle" hidden>

        <div class="pago-detalle-encabezado">
            <span>🏦</span>
            <div>
                <h3>Datos para la transferencia</h3>
                <p>Utiliza estos datos bancarios ficticios para la demostración.</p>
            </div>
        </div>

        <div class="transferencia-cuenta">

            <span class="transferencia-etiqueta">CUENTA DE MESA &amp; SAZÓN</span>

            <div class="transferencia-dato">
                <span>Entidad bancaria</span>
                <strong>Banco Demo Paraguay</strong>
            </div>

            <div class="transferencia-dato">
                <span>Titular</span>
                <strong>Mesa &amp; Sazón S.A.</strong>
            </div>

            <div class="transferencia-dato">
                <span>Cuenta</span>
                <strong>000-000000-0</strong>
            </div>

            <div class="transferencia-dato">
                <span>Moneda</span>
                <strong>Guaraníes (Gs.)</strong>
            </div>

            <div class="transferencia-total">
                <span>Importe a transferir</span>
                <strong>
                    G. <?php echo number_format($total, 0, ",", "."); ?>
                </strong>
            </div>

        </div>

        <div class="pago-aviso">
            <strong>Importante</strong>
            <p>
                Esta cuenta es ficticia. No realices transferencias bancarias.
                La operación se simulará dentro del sistema.
            </p>
        </div>

        <div class="checkout-campo">
            <label for="referencia_transferencia">Referencia de la operación</label>
            <input
                type="text"
                id="referencia_transferencia"
                name="referencia_transferencia"
                placeholder="Ej. TRANSFERENCIA-DEMO-001"
                maxlength="80"
                autocomplete="off"
                disabled
            >
            <small>Escribe una referencia ficticia para identificar tu operación.</small>
        </div>

    </div>

</section>

            <section class="checkout-resumen">
                <h2>Resumen del pedido</h2>

                <?php foreach ($platos as $plato): ?>
                    <?php
                    $cantidad = max(1, (int)($carrito[$plato["id_plato"]] ?? 1));
                    $subtotal = (float)$plato["precio"] * $cantidad;
                    ?>
                    <div class="checkout-resumen-linea">
                        <span>
                            <?php echo escaparCheckout($plato["nombre"]); ?>
                            × <?php echo $cantidad; ?>
                        </span>
                        <strong>
                            G. <?php echo number_format($subtotal, 0, ",", "."); ?>
                        </strong>
                    </div>
                <?php endforeach; ?>

                <div class="checkout-total">
                    <span>Total</span>
                    <strong>G. <?php echo number_format($total, 0, ",", "."); ?></strong>
                </div>
            </section>

            <button type="submit" class="checkout-boton-confirmar">
                Confirmar pedido
            </button>

            <a href="carrito.php" class="checkout-volver">
                Volver al carrito
            </a>

        </form>
    </div>

</main>

<footer class="pie">
    <p>© <?php echo date("Y"); ?> Mesa &amp; Sazón.</p>
</footer>




<script>
const totalPedido = <?php echo json_encode((float)$total); ?>;
const efectivo = document.getElementById("pago-efectivo");
const montoExacto = document.getElementById("monto_exacto");
const efectivoInput = document.getElementById("efectivo_recibido");
const campoEfectivo = document.getElementById("campo-efectivo");
const vueltoCaja = document.getElementById("efectivo-vuelto");
const vueltoValor = document.getElementById("efectivo-vuelto-valor");

function formatoGs(n) {
    return "G. " + Math.round(n).toLocaleString("es-PY");
}

function actualizarEfectivo() {
    campoEfectivo.hidden = montoExacto.checked;

    const recibido = parseInt(efectivoInput.value.replace(/\D/g, ""), 10) || 0;
    const mostrar = !efectivo.hidden && !montoExacto.checked && recibido > 0;

    vueltoCaja.hidden = !mostrar;
    vueltoCaja.classList.toggle("efectivo-insuficiente", recibido < totalPedido);

    vueltoValor.textContent = recibido >= totalPedido
        ? formatoGs(recibido - totalPedido)
        : "Falta " + formatoGs(totalPedido - recibido);
}

function mostrarPago() {
    const metodo = document.querySelector(
        'input[name="metodo_pago"]:checked'
    )?.value;

    const tarjeta = document.getElementById("pago-tarjeta");
    const transferencia = document.getElementById("pago-transferencia");

    tarjeta.hidden = metodo !== "Tarjeta";
    transferencia.hidden = metodo !== "Transferencia";
    efectivo.hidden = metodo !== "Efectivo";

    // Efectivo: los campos solo se envían si se eligió este método.
    montoExacto.disabled = metodo !== "Efectivo";
    efectivoInput.disabled = metodo !== "Efectivo" || montoExacto.checked;
    efectivoInput.required = metodo === "Efectivo" && !montoExacto.checked;
    actualizarEfectivo();

    // Activar o desactivar los campos según el método seleccionado.
    tarjeta.querySelectorAll("input").forEach(input => {
        input.disabled = metodo !== "Tarjeta";
        input.required = metodo === "Tarjeta";
    });

    transferencia.querySelectorAll("input").forEach(input => {
        input.disabled = metodo !== "Transferencia";
        input.required = metodo === "Transferencia";
    });
}

// Mantener el comportamiento si el navegador restaura el formulario.
document.querySelectorAll('input[name="metodo_pago"]').forEach(input => {
    input.addEventListener("change", mostrarPago);
});

mostrarPago();

// Efectivo: separador de miles mientras se escribe y vuelto en vivo.
efectivoInput.addEventListener("input", function () {
    const digitos = this.value.replace(/\D/g, "").slice(0, 8);
    this.value = digitos.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    actualizarEfectivo();
});

montoExacto.addEventListener("change", mostrarPago);

// Formatear el número de tarjeta de prueba.
const numeroTarjeta = document.getElementById("numero_tarjeta");

numeroTarjeta.addEventListener("input", function () {
    let valor = this.value.replace(/\D/g, "").slice(0, 16);
    this.value = valor.replace(/(\d{4})(?=\d)/g, "$1 ");
});

// Formatear el vencimiento.
const vencimiento = document.getElementById("vencimiento_tarjeta");

vencimiento.addEventListener("input", function () {
    let valor = this.value.replace(/\D/g, "").slice(0, 4);

    if (valor.length > 2) {
        valor = valor.slice(0, 2) + "/" + valor.slice(2);
    }

    this.value = valor;
});
</script>



</body>
</html>
