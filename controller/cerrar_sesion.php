<?php

session_start();

// Eliminar todos los datos de la sesión
$_SESSION = [];

// Destruir la sesión
session_destroy();

// Regresar a la página principal
header("Location: ../index.php");
exit;

?>
