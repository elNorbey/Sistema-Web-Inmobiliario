<?php
declare(strict_types=1);

require_once __DIR__ . '/iniciar-sesion.php';

// Las páginas protegidas realizan su propia redirección si no hay sesión.
if (!isset($_SESSION['admin_id'])) {
    return;
}

require_once __DIR__ . '/../../../config/conexion.php';

try {
    $consulta = $pdo->prepare("
        SELECT nombre_completo, rol, activo
        FROM usuarios_admin
        WHERE id = :id
        LIMIT 1
    ");
    $consulta->execute(['id' => $_SESSION['admin_id']]);
    $usuarioActual = $consulta->fetch(PDO::FETCH_ASSOC);

    $rolesPermitidos = ['administrador', 'editor'];

    if (
        !$usuarioActual ||
        (int) $usuarioActual['activo'] !== 1 ||
        !in_array($usuarioActual['rol'], $rolesPermitidos, true)
    ) {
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

        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $posicionAdmin = strpos($script, '/admin/');
        $rutaBase = $posicionAdmin !== false
            ? substr($script, 0, $posicionAdmin + 7)
            : 'admin/';

        header('Location: ' . $rutaBase . 'login.php');
        exit;
    }

    $_SESSION['admin_nombre'] = $usuarioActual['nombre_completo'];
    $_SESSION['admin_rol'] = $usuarioActual['rol'];
} catch (Throwable $e) {
    error_log('Error al verificar la sesión administrativa: ' . $e->getMessage());
    http_response_code(503);
    exit('No fue posible verificar tu sesión. Intenta nuevamente.');
}
