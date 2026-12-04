<?php

session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: ../autenticacion/login_admin.php");
    exit;
}

require_once "../../config/conexion.php";

// Consultar categorías
$consulta = $pdo->query(
    "SELECT * FROM categorias ORDER BY nombre ASC"
);

$categorias = $consulta->fetchAll();

// Consultar platos y sus categorías
$consulta = $pdo->query(
    "SELECT p.*, c.nombre AS categoria_nombre
     FROM platos p
     INNER JOIN categorias c ON p.id_categoria = c.id_categoria
     ORDER BY p.id_plato DESC"
);

$platos = $consulta->fetchAll();

// Consultar plato que se desea editar
$platoEditar = null;

if (isset($_GET["editar"])) {

    $idEditar = filter_input(
        INPUT_GET,
        "editar",
        FILTER_VALIDATE_INT
    );

    if ($idEditar) {

        $consulta = $pdo->prepare(
            "SELECT * FROM platos WHERE id_plato = ?"
        );

        $consulta->execute([$idEditar]);
        $platoEditar = $consulta->fetch();
    }
}

$estado = $_GET["estado"] ?? "";

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestión de platos | Mesa & Sazón</title>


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
    <section>

            <div class="gestion-encabezado">
    <h1>Gestión de Platos</h1>
    <p>
        Administra los platos que forman parte del menú.
    </p>
</div>


            <!-- MENSAJES -->

            <?php if ($estado === "exito"): ?>

                <p class="mensaje mensaje-exito">
                    ¡Plato registrado correctamente!
                </p>

            <?php elseif ($estado === "editado"): ?>

                <p class="mensaje mensaje-exito">
                    ¡Plato actualizado correctamente!
                </p>

            <?php elseif ($estado === "eliminado"): ?>

                <p class="mensaje mensaje-exito">
                    Plato eliminado correctamente.
                </p>

            <?php elseif ($estado === "disponibilidad"): ?>

                <p class="mensaje mensaje-exito">
                    La disponibilidad se actualizó correctamente.
                </p>

            <?php elseif ($estado === "tiene_pedidos"): ?>

                <p class="mensaje mensaje-error">
                    No puedes eliminar este plato porque forma parte
                    de uno o más pedidos anteriores. Puedes desactivarlo.
                </p>

            <?php elseif ($estado === "datos_invalidos"): ?>

                <p class="mensaje mensaje-error">
                    Verifica los datos ingresados.
                </p>

            <?php elseif ($estado === "categoria_invalida"): ?>

                <p class="mensaje mensaje-error">
                    La categoría seleccionada no existe.
                </p>

            <?php elseif ($estado === "no_encontrado"): ?>

                <p class="mensaje mensaje-error">
                    No se encontró el plato solicitado.
                </p>

            <?php elseif ($estado === "error"): ?>

                <p class="mensaje mensaje-error">
                    Ocurrió un error al procesar la solicitud.
                    Comprueba que la imagen sea válida y no supere los 5 MB.
                </p>

            <?php endif; ?>


            <!-- FORMULARIO -->

            <div class="gestion-panel">

                <?php if ($platoEditar): ?>

                    <h2>Editar plato</h2>

                <?php else: ?>

                    <h2>Registrar nuevo plato</h2>

                <?php endif; ?>


                <?php if (count($categorias) > 0): ?>

                    <form
                        action="../../controller/plato.php"
                        method="POST"
                        enctype="multipart/form-data"
                     >

                        <input
                            type="hidden"
                            name="accion"
                            value="<?= $platoEditar ? "editar" : "registrar" ?>"
                        >

                        <?php if ($platoEditar): ?>

                            <input
                                type="hidden"
                                name="id_plato"
                                value="<?= htmlspecialchars($platoEditar["id_plato"]) ?>"
                            >

                        <?php endif; ?>


                        <div class="campo">

                            <label for="nombre">Nombre del plato</label>

                            <input
                                type="text"
                                id="nombre"
                                name="nombre"
                                maxlength="150"
                                placeholder="Ej. Hamburguesa clásica"
                                value="<?= htmlspecialchars($platoEditar["nombre"] ?? "") ?>"
                                required
                            >

                        </div>


                        <div class="campo">

                            <label for="id_categoria">Categoría</label>

                            <select
                                id="id_categoria"
                                name="id_categoria"
                                required
                            >

                                <option value="">Selecciona una categoría</option>

                                <?php foreach ($categorias as $categoria): ?>

                                    <option
                                        value="<?= $categoria["id_categoria"] ?>"
                                        <?= (
                                            isset($platoEditar["id_categoria"]) &&
                                            $platoEditar["id_categoria"] == $categoria["id_categoria"]
                                        ) ? "selected" : "" ?>
                                    >

                                        <?= htmlspecialchars($categoria["nombre"]) ?>

                                        <?= !$categoria["disponible"] ? "(No disponible)" : "" ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="campo">

                            <label for="descripcion">Descripción</label>

                            <textarea
                                id="descripcion"
                                name="descripcion"
                                rows="3"
                                placeholder="Describe los ingredientes o características del plato..."
                            ><?= htmlspecialchars($platoEditar["descripcion"] ?? "") ?></textarea>

                        </div>


                        <div class="campo">

                            <label for="precio">Precio (Gs.)</label>

                            <input
                                type="number"
                                id="precio"
                                name="precio"
                                min="0"
                                step="1"
                                placeholder="Ej. 35000"
                                value="<?= htmlspecialchars($platoEditar["precio"] ?? "") ?>"
                                required
                            >

                        </div>


                        <div class="campo">

                            <label for="imagen">Fotografía del plato</label>

                            <input
                                type="file"
                                id="imagen"
                                name="imagen"
                                accept="image/jpeg,image/png,image/webp"
                            >

                            <small>
                                Formatos permitidos: JPG, PNG y WEBP.
                                Tamaño máximo: 5 MB.
                            </small>

                        </div>


                        <?php if ($platoEditar && !empty($platoEditar["imagen"])): ?>

                            <p>Fotografía actual:</p>

                            <img
                                src="../../<?= htmlspecialchars($platoEditar["imagen"]) ?>"
                                alt="Fotografía actual del plato"
                                style="width: 150px; height: 110px; object-fit: cover; border-radius: 10px;"
                            >

                            <p>
                                <small>
                                    Si no seleccionas otra imagen, se conservará esta.
                                </small>
                            </p>

                        <?php endif; ?>


                        <button type="submit" class="auth-boton">

                            <?= $platoEditar
                                ? "Guardar cambios"
                                : "Registrar plato" ?>

                        </button>


                        <?php if ($platoEditar): ?>

                            <p class="auth-pie">
                                <a href="platos.php">Cancelar edición</a>
                            </p>

                        <?php endif; ?>

                    </form>

                <?php else: ?>

                    <p class="mensaje mensaje-error">
                        Primero debes registrar al menos una categoría
                        antes de agregar platos.
                    </p>

                    <a href="categorias.php">
                        Ir a gestión de categorías
                    </a>

                <?php endif; ?>

            </div>


            <!-- LISTADO DE PLATOS -->

            <div class="gestion-panel">

                <h2>Platos registrados</h2>

                <?php if (count($platos) > 0): ?>

                    <div class="gestion-tabla-contenedor">

                        <table class="gestion-tabla">

                            <thead>

                                <tr>
                                    <th>Imagen</th>
                                    <th>Nombre</th>
                                    <th>Categoría</th>
                                    <th>Precio</th>
                                    <th>Disponibilidad</th>
                                    <th>Acciones</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($platos as $plato): ?>

                                    <tr>

                                        <td>

                                            <?php if (!empty($plato["imagen"])): ?>

                                                <img
                                                    src="../../<?= htmlspecialchars($plato["imagen"]) ?>"
                                                    alt="<?= htmlspecialchars($plato["nombre"]) ?>"
                                                    class="gestion-imagen"
                                                >

                                            <?php else: ?>

                                                <span class="gestion-imagen-vacia">Sin imagen</span>

                                            <?php endif; ?>

                                        </td>

                                        <td>
                                            <?= htmlspecialchars($plato["nombre"]) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($plato["categoria_nombre"]) ?>
                                        </td>

                                        <td>
                                            Gs. <?= number_format((float)$plato["precio"], 0, ",", ".") ?>
                                        </td>

                                        <td>
                                            <?php if ($plato["disponible"]): ?>
                                                <span class="gestion-estado disponible">Disponible</span>
                                            <?php else: ?>
                                                <span class="gestion-estado no-disponible">No disponible</span>
                                            <?php endif; ?>
                                        </td>

                                        <td>
<div class="gestion-acciones">
                                            <a class="gestion-editar" href="platos.php?editar=<?= $plato["id_plato"] ?>">
                                                Editar
                                            </a>

                                            <form
                                                action="../../controller/plato.php"
                                                method="POST"
                                                style="display: inline;"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="accion"
                                                    value="cambiar_disponibilidad"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="id_plato"
                                                    value="<?= $plato["id_plato"] ?>"
                                                >

                                                <button type="submit" class="<?= $plato["disponible"] ? "gestion-desactivar" : "gestion-activar" ?>">

                                                    <?= $plato["disponible"]
                                                        ? "Desactivar"
                                                        : "Activar" ?>

                                                </button>

                                            </form>


                                            <form
                                                action="../../controller/plato.php"
                                                method="POST"
                                                style="display: inline;"
                                                onsubmit="return confirm('¿Estás seguro de eliminar este plato?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="accion"
                                                    value="eliminar"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="id_plato"
                                                    value="<?= $plato["id_plato"] ?>"
                                                >

                                                <button type="submit" class="gestion-eliminar">
                                                    Eliminar
                                                </button>

                                            </form>
</div>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <p class="gestion-vacio">
                        Todavía no hay platos registrados.
                    </p>

                <?php endif; ?>

            </div>

        </section>

    </main>

</body>
</html>
