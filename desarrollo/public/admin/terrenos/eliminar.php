
<?php

session_start();

// Verificar estado y permisos actuales de la cuenta
require_once __DIR__ . '/../includes/verificar-sesion.php';

// ==========================================
// PROTEGER EL ACCESO
// Solo el administrador puede eliminar terrenos.
// ==========================================

if (
    !isset($_SESSION['admin_id']) ||
    ($_SESSION['admin_rol'] ?? '') !== 'administrador'
) {
    http_response_code(403);
    exit('No tienes permisos para eliminar terrenos.');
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
    empty($_SESSION['eliminar_terreno_csrf']) ||
    !hash_equals($_SESSION['eliminar_terreno_csrf'], $token)
) {
    http_response_code(403);
    exit('La solicitud no es válida. Recarga la página.');
}

// ==========================================
// VALIDAR ID DEL TERRENO
// ==========================================

$idTerreno = filter_var(
    $_POST['id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$idTerreno || $idTerreno < 1) {
    http_response_code(400);
    exit('El identificador del terreno no es válido.');
}

// ==========================================
// CONEXIÓN A MYSQL
// ==========================================

require_once __DIR__ . '/../../../config/conexion.php';

// Directorio físico de las fotografías.
$directorioUploads =
    dirname(__DIR__, 2) .
    DIRECTORY_SEPARATOR . 'uploads' .
    DIRECTORY_SEPARATOR . 'terrenos';

try {

    $pdo->beginTransaction();

    // Comprobar que el terreno exista y bloquear su registro.
    $consultaTerreno = $pdo->prepare("
        SELECT id
        FROM terrenos
        WHERE id = :id
        LIMIT 1
        FOR UPDATE
    ");

    $consultaTerreno->execute([
        'id' => $idTerreno
    ]);

    if (!$consultaTerreno->fetch()) {

        $pdo->rollBack();

        http_response_code(404);
        exit('El terreno no existe.');

    }

    // Obtener las rutas de las fotografías asociadas.
    $consultaFotos = $pdo->prepare("
        SELECT ruta_imagen
        FROM fotos_terreno
        WHERE terreno_id = :id
    ");

    $consultaFotos->execute([
        'id' => $idTerreno
    ]);

    $rutasFotos = $consultaFotos->fetchAll(PDO::FETCH_COLUMN);

    // Eliminar el terreno.
    // La clave foránea elimina sus registros de fotografías
    // mediante ON DELETE CASCADE.
    $eliminarTerreno = $pdo->prepare("
        DELETE FROM terrenos
        WHERE id = :id
    ");

    $eliminarTerreno->execute([
        'id' => $idTerreno
    ]);

    // Confirmar primero la eliminación en la base de datos.
    $pdo->commit();

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        'Error al eliminar terreno: ' . $e->getMessage()
    );

    header('Location: index.php?error=eliminar');
    exit;

}

// ==========================================
// ELIMINAR ARCHIVOS FÍSICOS
// ==========================================

$baseReal = realpath($directorioUploads);

if ($baseReal !== false) {

    foreach ($rutasFotos as $rutaFoto) {

        if (
            !is_string($rutaFoto) ||
            !str_starts_with($rutaFoto, 'uploads/terrenos/')
        ) {
            continue;
        }

        // Evitar rutas externas al directorio de fotografías.
        $nombreArchivo = basename($rutaFoto);

        if ($nombreArchivo === '' || $nombreArchivo === '.') {
            continue;
        }

        $rutaArchivo = realpath(
            $directorioUploads .
            DIRECTORY_SEPARATOR .
            $nombreArchivo
        );

        if (
            $rutaArchivo !== false &&
            is_file($rutaArchivo) &&
            str_starts_with(
                $rutaArchivo,
                $baseReal . DIRECTORY_SEPARATOR
            )
        ) {

            if (!unlink($rutaArchivo)) {

                error_log(
                    'No se pudo eliminar la fotografía: ' .
                    $rutaArchivo
                );

            }

        }

    }

}

// ==========================================
// REGRESAR AL INVENTARIO
// ==========================================

header('Location: index.php?eliminado=1');
exit;
