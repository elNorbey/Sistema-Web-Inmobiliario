<?php

// Iniciar la sesión actual
session_start();

// Solo permitir solicitudes POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

// Comprobar el token de seguridad
$token = $_POST['csrf_token'] ?? '';

if (
    !isset($_SESSION['logout_csrf']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['logout_csrf'], $token)
) {
    http_response_code(403);
    exit('Solicitud no válida.');
}

// Vaciar los datos de la sesión
$_SESSION = [];

// Eliminar la cookie de sesión
if (ini_get('session.use_cookies')) {

    $parametros = session_get_cookie_params();

    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $parametros['path'],
        'domain' => $parametros['domain'],
        'secure' => $parametros['secure'],
        'httponly' => $parametros['httponly'],
        'samesite' => $parametros['samesite'] ?? 'Lax'
    ]);
}

// Destruir la sesión
session_destroy();

// Regresar al inicio de sesión
header('Location: login.php?cerrada=1');
exit;