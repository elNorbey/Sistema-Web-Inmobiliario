<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/iniciar-sesion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

$token = $_POST['csrf_token'] ?? '';

if (
    !isset($_SESSION['logout_csrf']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['logout_csrf'], $token)
) {
    http_response_code(403);
    exit('Solicitud no válida.');
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $parametros = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $parametros['path'],
        'domain' => $parametros['domain'],
        'secure' => $parametros['secure'],
        'httponly' => $parametros['httponly'],
        'samesite' => $parametros['samesite'] ?? 'Lax',
    ]);
}

session_destroy();
header('Location: login.php?cerrada=1');
exit;
