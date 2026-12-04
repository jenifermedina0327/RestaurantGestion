<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: ../autenticacion/login_admin.php");
    exit;
}

require_once "../../config/conexion.php";

function e($valor)
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}

$estado = $_GET["estado"] ?? "";

// Repartidor a editar (si corresponde)
$repartidorEditar = null;

if (isset($_GET["editar"])) {
    $stmt = $pdo->prepare("SELECT * FROM repartidores WHERE id_repartidor = ?");
    $stmt->execute([(int)$_GET["editar"]]);
    $repartidorEditar = $stmt->fetch() ?: null;
}

$repartidores = $pdo->query("SELECT * FROM repartidores ORDER BY nombre ASC")->fetchAll();

$mensajes = [
    "exito"          => ["exito", "¡Repartidor registrado correctamente!"],
    "actualizado"    => ["exito", "¡Repartidor actualizado correctamente!"],
    "estado_cambiado" => ["exito", "Se cambió la disponibilidad del repartidor."],
    "eliminado"      => ["exito", "Repartidor eliminado correctamente."],
    "vacio"          => ["error", "Nombre, teléfono y vehículo son obligatorios."],
    "datos_invalidos" => ["error", "Los datos enviados no son válidos."],
    "ocupado"        => ["error", "El repartidor está atendiendo un pedido; su estado cambia solo al finalizarlo."],
    "tiene_pedidos"  => ["error", "No puedes eliminar un repartidor con pedidos asociados. Puedes marcarlo como inactivo."],
    "error"          => ["error", "Ocurrió un error al realizar la operación."],
];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de repartidores | Mesa &amp; Sazón</title>

    <link rel="stylesheet" href="../../assets/css/estilos.css">
    <link rel="stylesheet" href="../../assets/css/autenticacion.css">
    <link rel="stylesheet" href="../../assets/css/gestion.css">
</head>
<body>

<header class="encabezado">

    <a href="inicio.php" class="logo">
        <span class="logo-icono">🍴</span>
        <span>Mesa &amp; Sazón</span>
    </a>

    <a href="inicio.php" class="boton boton-admin" style="padding: 10px 16px;">
        Volver al panel
    </a>

</header>

<main class="gestion-contenedor">

    <div class="gestion-encabezado">
        <h1>Gestión de repartidores</h1>
        <p>Administra el equipo de reparto que se asigna a los pedidos.</p>
    </div>

    <?php if (isset($mensajes[$estado])): ?>
        <p class="mensaje mensaje-<?= $mensajes[$estado][0] ?>">
            <?= e($mensajes[$estado][1]) ?>
        </p>
    <?php endif; ?>

    <!-- FORMULARIO -->

    <div class="gestion-panel">

        <h2><?= $repartidorEditar ? "Editar repartidor" : "Nuevo repartidor" ?></h2>

        <form action="../../controller/repartidor.php" method="POST">

            <input type="hidden" name="accion" value="<?= $repartidorEditar ? "editar" : "registrar" ?>">

            <?php if ($repartidorEditar): ?>
                <input type="hidden" name="id_repartidor" value="<?= (int)$repartidorEditar["id_repartidor"] ?>">
            <?php endif; ?>

            <div class="campo">
                <label for="nombre">Nombre completo</label>
                <input type="text" id="nombre" name="nombre" maxlength="100" required
                       placeholder="Ej. Carlos Benítez"
                       value="<?= e($repartidorEditar["nombre"] ?? "") ?>">
            </div>

            <div class="campo">
                <label for="telefono">Teléfono</label>
                <input type="text" id="telefono" name="telefono" maxlength="20" required
                       placeholder="Ej. 0981 123 456"
                       value="<?= e($repartidorEditar["telefono"] ?? "") ?>">
            </div>

            <div class="campo">
                <label for="vehiculo">Vehículo</label>
                <input type="text" id="vehiculo" name="vehiculo" maxlength="80" required
                       placeholder="Ej. Moto Honda 150cc"
                       value="<?= e($repartidorEditar["vehiculo"] ?? "") ?>">
            </div>

            <button type="submit" class="auth-boton">
                <?= $repartidorEditar ? "Guardar cambios" : "Registrar repartidor" ?>
            </button>

            <?php if ($repartidorEditar): ?>
                <p class="auth-pie"><a href="repartidores.php">Cancelar edición</a></p>
            <?php endif; ?>

        </form>

    </div>

    <!-- LISTADO -->

    <div class="gestion-panel">

        <h2>Repartidores registrados</h2>

        <?php if (count($repartidores) > 0): ?>

            <div class="gestion-tabla-contenedor">
                <table class="gestion-tabla">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Teléfono</th>
                            <th>Vehículo</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($repartidores as $r): ?>
                            <tr>
                                <td><?= (int)$r["id_repartidor"] ?></td>
                                <td><?= e($r["nombre"]) ?></td>
                                <td><?= e($r["telefono"]) ?></td>
                                <td><?= e($r["vehiculo"]) ?></td>
                                <td>
                                    <span class="gestion-estado <?= $r["estado"] === "Disponible" ? "disponible" : ($r["estado"] === "Ocupado" ? "ocupado" : "no-disponible") ?>">
                                        <?= e($r["estado"]) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="gestion-acciones">

                                        <a class="gestion-editar"
                                           href="repartidores.php?editar=<?= (int)$r["id_repartidor"] ?>">
                                            Editar
                                        </a>

                                        <?php if ($r["estado"] !== "Ocupado"): ?>
                                            <form action="../../controller/repartidor.php" method="POST" style="display:inline;">
                                                <input type="hidden" name="accion" value="cambiar_estado">
                                                <input type="hidden" name="id_repartidor" value="<?= (int)$r["id_repartidor"] ?>">
                                                <button type="submit"
                                                        class="<?= $r["estado"] === "Disponible" ? "gestion-desactivar" : "gestion-activar" ?>">
                                                    <?= $r["estado"] === "Disponible" ? "Desactivar" : "Activar" ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <form action="../../controller/repartidor.php" method="POST" style="display:inline;"
                                              onsubmit="return confirm('¿Seguro que deseas eliminar este repartidor?');">
                                            <input type="hidden" name="accion" value="eliminar">
                                            <input type="hidden" name="id_repartidor" value="<?= (int)$r["id_repartidor"] ?>">
                                            <button type="submit" class="gestion-eliminar">Eliminar</button>
                                        </form>

                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <p class="gestion-vacio">Todavía no hay repartidores registrados.</p>

        <?php endif; ?>

    </div>

</main>

</body>
</html>
