<?php

/*
 * Configuración de seguridad y recuperación de contraseña.
 */

// Clave secreta para firmar los enlaces de recuperación.
// Cámbiala por una propia y no la compartas.
define("CLAVE_SECRETA", "696d8f42e1ae76a4389f3cb1cf3c349060b0aa7c11f5b863d26c97d8f2ecd303");

// true  = (desarrollo) el enlace de recuperación se muestra en pantalla,
//         porque XAMPP normalmente no puede enviar correos.
// false = (producción) el enlace solo se envía por correo.
define("MODO_DESARROLLO", true);

// Minutos de validez del enlace de recuperación.
define("RECUPERACION_MINUTOS", 60);

// Dirección del sitio, por ejemplo "https://www.mirestaurante.com".
// Déjalo vacío para detectarla automáticamente (solo recomendado en desarrollo).
define("URL_SITIO", "");

// Remitente de los correos del sistema.
define("EMAIL_REMITENTE", "no-responder@mesaysazon.local");


/**
 * Firma de un enlace de recuperación. Incluye parte del hash actual de la
 * contraseña, así el enlace deja de servir en cuanto la contraseña cambia.
 */
function firmaRecuperacion(int $idCliente, int $expira, string $hashPassword): string
{
    $datos = $idCliente . "." . $expira . "." . substr(hash("sha256", $hashPassword), 0, 16);

    return hash_hmac("sha256", $datos, CLAVE_SECRETA);
}

function generarTokenRecuperacion(array $cliente): string
{
    $expira = time() + RECUPERACION_MINUTOS * 60;
    $idCliente = (int)$cliente["id_cliente"];

    return $idCliente . "." . $expira . "." . firmaRecuperacion($idCliente, $expira, $cliente["password"]);
}

/**
 * Devuelve los datos del cliente si el token es válido, o null si no lo es
 * (mal formado, vencido, ya usado o de un cliente desactivado).
 */
function validarTokenRecuperacion(PDO $pdo, string $token): ?array
{
    $partes = explode(".", $token);

    if (count($partes) !== 3 || !ctype_digit($partes[0]) || !ctype_digit($partes[1])) {
        return null;
    }

    [$id, $expira, $firma] = $partes;

    if ((int)$expira < time()) {
        return null;
    }

    $stmt = $pdo->prepare(
        "SELECT id_cliente, nombre, email, password
         FROM clientes
         WHERE id_cliente = ? AND activo = 1
         LIMIT 1"
    );
    $stmt->execute([(int)$id]);
    $cliente = $stmt->fetch();

    if (!$cliente) {
        return null;
    }

    $esperada = firmaRecuperacion((int)$id, (int)$expira, $cliente["password"]);

    return hash_equals($esperada, $firma) ? $cliente : null;
}

function urlSitio(): string
{
    if (URL_SITIO !== "") {
        return rtrim(URL_SITIO, "/");
    }

    $https = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off");
    $carpeta = rtrim(dirname(dirname($_SERVER["SCRIPT_NAME"])), "/\\");

    return ($https ? "https" : "http") . "://" . $_SERVER["HTTP_HOST"] . $carpeta;
}
