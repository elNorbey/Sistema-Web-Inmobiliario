
<?php

// ==========================================
// VERIFICAR SESIÓN Y PERMISOS ACTUALES
// ==========================================

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Si no hay sesión, las páginas protegidas
// se encargarán de redirigir al inicio de sesión.
if (!isset($_SESSION['admin_id'])) {
    return;
}

// ==========================================
// CONEXIÓN A MYSQL
// ==========================================

require_once __DIR__ . '/../../../config/conexion.php';

try {

    $consulta = $pdo->prepare("
        SELECT
            nombre_completo,
            rol,
            activo
        FROM usuarios_admin
        WHERE id = :id
        LIMIT 1
    ");

    $consulta->execute([
        'id' => $_SESSION['admin_id']
    ]);

    $usuarioActual = $consulta->fetch();

    // ======================================
    // COMPROBAR QUE LA CUENTA SIGA ACTIVA
    // ======================================

    if (
        !$usuarioActual ||
        (int)$usuarioActual['activo'] !== 1
    ) {

        // Destruir la sesión
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {

            $parametros = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $parametros['path'],
                $parametros['domain'],
                $parametros['secure'],
                $parametros['httponly']
            );

        }

        session_destroy();

        // Obtener la ruta del inicio de sesión
        $script = str_replace(
            '\\',
            '/',
            $_SERVER['SCRIPT_NAME'] ?? ''
        );

        $posicionAdmin = strpos($script, '/admin/');

        $rutaBase = $posicionAdmin !== false
            ? substr($script, 0, $posicionAdmin + 7)
            : 'admin/';

        header('Location: ' . $rutaBase . 'login.php');
        exit;
    }

    // ======================================
    // ACTUALIZAR LOS DATOS DE LA SESIÓN
    // ======================================

    $_SESSION['admin_nombre'] =
        $usuarioActual['nombre_completo'];

    $_SESSION['admin_rol'] =
        $usuarioActual['rol'];

} catch (Throwable $e) {

    error_log(
        'Error al verificar la sesión administrativa: ' .
        $e->getMessage()
    );

    // Si no podemos verificar los permisos,
    // no permitimos continuar al panel.
    http_response_code(503);

    exit('No fue posible verificar tu sesión. Intenta nuevamente.');

}
