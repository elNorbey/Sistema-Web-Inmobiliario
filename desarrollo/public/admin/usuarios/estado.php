
<?php

// La sesión se inicializa de forma centralizada en verificar-sesion.php.

// Verificar estado y permisos actuales de la cuenta
require_once __DIR__ . '/../includes/verificar-sesion.php';

// ==========================================
// PROTEGER EL ACCESO
// SOLO ADMINISTRADORES
// ==========================================

if (
    !isset($_SESSION['admin_id']) ||
    ($_SESSION['admin_rol'] ?? '') !== 'administrador'
) {
    http_response_code(403);
    exit('No tienes permisos para modificar usuarios.');
}

// ==========================================
// ACEPTAR SOLAMENTE SOLICITUDES POST
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

// ==========================================
// VALIDAR TOKEN CSRF
// ==========================================

$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    empty($_SESSION['usuario_estado_csrf']) ||
    !hash_equals($_SESSION['usuario_estado_csrf'], $token)
) {
    http_response_code(403);
    exit('La solicitud no es válida. Recarga la página.');
}

// ==========================================
// VALIDAR DATOS
// ==========================================

$idUsuario = filter_var(
    $_POST['id'] ?? null,
    FILTER_VALIDATE_INT
);

$accion = $_POST['accion'] ?? '';

if (!$idUsuario || $idUsuario < 1) {
    http_response_code(400);
    exit('El usuario seleccionado no es válido.');
}

if (!in_array($accion, ['activar', 'desactivar'], true)) {
    http_response_code(400);
    exit('La acción solicitada no es válida.');
}

// ==========================================
// EVITAR DESACTIVAR LA PROPIA CUENTA
// ==========================================

if (
    $accion === 'desactivar' &&
    (int)$idUsuario === (int)$_SESSION['admin_id']
) {
    header('Location: index.php?error=cuenta_propia');
    exit;
}

// ==========================================
// CONEXIÓN A MYSQL
// ==========================================

require_once __DIR__ . '/../../../config/conexion.php';

try {

    $pdo->beginTransaction();

    // Bloquear los registros mientras comprobamos
    // que no se desactive al último administrador.
    $consultaUsuarios = $pdo->query("
        SELECT id, rol, activo
        FROM usuarios_admin
        ORDER BY id
        FOR UPDATE
    ");

    $usuariosBloqueados = $consultaUsuarios->fetchAll();

    // Localizar el usuario seleccionado.
    $usuarioEncontrado = null;

    foreach ($usuariosBloqueados as $usuario) {

        if ((int)$usuario['id'] === (int)$idUsuario) {
            $usuarioEncontrado = $usuario;
            break;
        }

    }

    if (!$usuarioEncontrado) {
        throw new RuntimeException('usuario_no_encontrado');
    }

    // ======================================
    // PROTEGER AL ÚLTIMO ADMINISTRADOR
    // ======================================

    if (
        $accion === 'desactivar' &&
        $usuarioEncontrado['rol'] === 'administrador' &&
        (int)$usuarioEncontrado['activo'] === 1
    ) {

        $administradoresActivos = 0;

        foreach ($usuariosBloqueados as $usuario) {

            if (
                $usuario['rol'] === 'administrador' &&
                (int)$usuario['activo'] === 1
            ) {
                $administradoresActivos++;
            }

        }

        if ($administradoresActivos <= 1) {
            throw new RuntimeException('ultimo_administrador');
        }

    }

    // ======================================
    // ACTUALIZAR ESTADO
    // ======================================

    $nuevoEstado = $accion === 'activar' ? 1 : 0;

    $actualizar = $pdo->prepare("
        UPDATE usuarios_admin
        SET activo = :activo
        WHERE id = :id
        LIMIT 1
    ");

    $actualizar->execute([
        'activo' => $nuevoEstado,
        'id' => $idUsuario
    ]);

    $pdo->commit();

    // Regresar al listado con el resultado.
    $estadoResultado = $accion === 'activar'
        ? 'activado'
        : 'desactivado';

    header(
        'Location: index.php?estado=' . $estadoResultado
    );

    exit;

} catch (RuntimeException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    header(
        'Location: index.php?error=' . urlencode($e->getMessage())
    );

    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        'Error al cambiar estado del usuario: ' . $e->getMessage()
    );

    header('Location: index.php?error=operacion');
    exit;

}
