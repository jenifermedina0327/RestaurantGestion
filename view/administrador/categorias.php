<?php

session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: ../autenticacion/login_admin.php");
    exit;
}

require_once "../../config/conexion.php";

// Consultar categorías
$consulta = $pdo->query(
    "SELECT * FROM categorias ORDER BY id_categoria DESC"
);

$categorias = $consulta->fetchAll();

$estado = $_GET["estado"] ?? "";

// Comprobar si se está editando una categoría
$categoriaEditar = null;

if (isset($_GET["editar"])) {

    $idEditar = filter_var($_GET["editar"], FILTER_VALIDATE_INT);

    if ($idEditar) {

        $consulta = $pdo->prepare(
            "SELECT * FROM categorias WHERE id_categoria = ?"
        );

        $consulta->execute([$idEditar]);

        $categoriaEditar = $consulta->fetch();
    }
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestión de categorías | Mesa & Sazón</title>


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
    <h1>Gestión de categorías</h1>
    <p>
        Administra las categorías que organizan el menú.
    </p>
</div>


        <!-- MENSAJES -->

        <?php if ($estado === "exito"): ?>

            <p class="mensaje mensaje-exito">
                ¡Categoría registrada correctamente!
            </p>

        <?php elseif ($estado === "actualizado"): ?>

            <p class="mensaje mensaje-exito">
                ¡Categoría actualizada correctamente!
            </p>

        <?php elseif ($estado === "disponibilidad"): ?>

            <p class="mensaje mensaje-exito">
                Se cambió la disponibilidad de la categoría.
            </p>

        <?php elseif ($estado === "eliminado"): ?>

            <p class="mensaje mensaje-exito">
                Categoría eliminada correctamente.
            </p>

        <?php elseif ($estado === "duplicado"): ?>

            <p class="mensaje mensaje-error">
                Ya existe una categoría con ese nombre.
            </p>

        <?php elseif ($estado === "vacio"): ?>

            <p class="mensaje mensaje-error">
                El nombre de la categoría es obligatorio.
            </p>

        <?php elseif ($estado === "tiene_platos"): ?>

            <p class="mensaje mensaje-error">
                No puedes eliminar esta categoría porque tiene platos asociados.
                Primero debes reasignarlos o eliminarlos.
            </p>

        <?php elseif ($estado === "datos_invalidos"): ?>

            <p class="mensaje mensaje-error">
                Los datos enviados no son válidos.
            </p>

        <?php elseif ($estado === "error"): ?>

            <p class="mensaje mensaje-error">
                Ocurrió un error al realizar la operación.
            </p>

        <?php endif; ?>


        <!-- FORMULARIO DE REGISTRO O EDICIÓN -->

        <div class="gestion-panel">

            <?php if ($categoriaEditar): ?>

                <h2>Editar categoría</h2>

                <form action="../../controller/categoria.php" method="POST" >

                    <input type="hidden" name="accion" value="editar">

                    <input
                        type="hidden"
                        name="id_categoria"
                        value="<?= htmlspecialchars($categoriaEditar["id_categoria"]) ?>"
                    >

                    <div class="campo">

                        <label for="nombre">Nombre de la categoría</label>

                        <input
                            type="text"
                            id="nombre"
                            name="nombre"
                            maxlength="100"
                            value="<?= htmlspecialchars($categoriaEditar["nombre"]) ?>"
                            required
                        >

                    </div>

                    <div class="campo">

                        <label for="descripcion">Descripción</label>

                        <textarea
                            id="descripcion"
                            name="descripcion"
                            rows="3"
                        ><?= htmlspecialchars($categoriaEditar["descripcion"] ?? "") ?></textarea>

                    </div>

                    <button type="submit" class="auth-boton">
                        Guardar cambios
                    </button>

                    <p class="auth-pie">
                        <a href="categorias.php">Cancelar edición</a>
                    </p>

                </form>

            <?php else: ?>

                <h2>Nueva categoría</h2>

                <form action="../../controller/categoria.php" method="POST">

                    <input type="hidden" name="accion" value="registrar">

                    <div class="campo">

                        <label for="nombre">Nombre de la categoría</label>

                        <input
                            type="text"
                            id="nombre"
                            name="nombre"
                            placeholder="Ej. Hamburguesas"
                            maxlength="100"
                            required
                        >

                    </div>

                    <div class="campo">

                        <label for="descripcion">Descripción</label>

                        <textarea
                            id="descripcion"
                            name="descripcion"
                            placeholder="Describe brevemente esta categoría..."
                            rows="3"
                        ></textarea>

                    </div>

                    <button type="submit" class="auth-boton">
                        Registrar categoría
                    </button>

                </form>

            <?php endif; ?>

        </div>


        <!-- TABLA DE CATEGORÍAS -->

        <div class="gestion-panel">

            <h2>Categorías registradas</h2>

            <?php if (count($categorias) > 0): ?>

                <div class="gestion-tabla-contenedor">

                    <table class="gestion-tabla">

                        <thead>

                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Descripción</th>
                                <th>Disponibilidad</th>
                                <th>Acciones</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($categorias as $categoria): ?>

                                <tr>

                                    <td>
                                        <?= htmlspecialchars($categoria["id_categoria"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($categoria["nombre"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($categoria["descripcion"] ?? "") ?>
                                    </td>

                                    <td>
                                        <?php if ($categoria["disponible"]): ?>
                                            <span class="gestion-estado disponible">Disponible</span>
                                        <?php else: ?>
                                            <span class="gestion-estado no-disponible">No disponible</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
<div class="gestion-acciones">
<a class="gestion-editar" href="categorias.php?editar=<?= $categoria["id_categoria"] ?>">
                                            Editar
                                        </a>

                                        <form
                                            action="../../controller/categoria.php"
                                            method="POST"
                                            style="display:inline;"
                                        >

                                            <input
                                                type="hidden"
                                                name="accion"
                                                value="disponibilidad"
                                            >

                                            <input
                                                type="hidden"
                                                name="id_categoria"
                                                value="<?= $categoria["id_categoria"] ?>"
                                            >

                                            <button type="submit" class="<?= $categoria["disponible"] ? "gestion-desactivar" : "gestion-activar" ?>">
                                                <?= $categoria["disponible"]
                                                    ? "Desactivar"
                                                    : "Activar" ?>
                                            </button>

                                        </form>

                                        <form
                                            action="../../controller/categoria.php"
                                            method="POST"
                                            style="display:inline;"
                                            onsubmit="return confirm('¿Seguro que deseas eliminar esta categoría?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="accion"
                                                value="eliminar"
                                            >

                                            <input
                                                type="hidden"
                                                name="id_categoria"
                                                value="<?= $categoria["id_categoria"] ?>"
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
                    Todavía no hay categorías registradas.
                </p>

            <?php endif; ?>

        </div>

    </section>

</main>

</body>
</html>
