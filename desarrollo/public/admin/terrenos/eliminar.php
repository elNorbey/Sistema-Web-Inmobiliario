<?php

// La sesión se inicializa de forma centralizada en verificar-sesion.php.

// Verificar estado y permisos actuales de la cuenta.
require_once __DIR__ . '/../includes/verificar-sesion.php';

// ==========================================
// PROTEGER EL ACCESO
// Solo el administrador puede eliminar propiedades.
// ==========================================

if (
    !isset($_SESSION['admin_id']) ||
    ($_SESSION['admin_rol'] ?? '') !== 'administrador'
) {
    http_response_code(403);
    exit('No tienes permisos para eliminar propiedades.');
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
// VALIDAR ID DE LA PROPIEDAD
// ==========================================

$idTerreno = filter_var(
    $_POST['id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$idTerreno || $idTerreno < 1) {
    http_response_code(400);
    exit('El identificador de la propiedad no es válido.');
}

// ==========================================
// CONEXIÓN A MYSQL
// ==========================================

require_once __DIR__ . '/../../../config/conexion.php';

// Directorios físicos.
$directorioUploads = dirname(__DIR__, 2)
    . DIRECTORY_SEPARATOR . 'uploads'
    . DIRECTORY_SEPARATOR . 'terrenos';

$directorioVideos = dirname(__DIR__, 2)
    . DIRECTORY_SEPARATOR . 'uploads'
    . DIRECTORY_SEPARATOR . 'videos';

// ==========================================
// OBTENER Y ELIMINAR REGISTROS
// ==========================================

try {

    $pdo->beginTransaction();

    // Comprobar que la propiedad exista y bloquear su registro.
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
        exit('La propiedad no existe.');

    }

    // ==========================================
    // OBTENER FOTOGRAFÍAS
    // ==========================================

    $consultaFotos = $pdo->prepare("
        SELECT ruta_imagen
        FROM fotos_terreno
        WHERE terreno_id = :id
    ");

    $consultaFotos->execute([
        'id' => $idTerreno
    ]);

    $rutasFotos = $consultaFotos->fetchAll(PDO::FETCH_COLUMN);

    // ==========================================
    // OBTENER VIDEO
    // ==========================================

    $consultaVideo = $pdo->prepare("
        SELECT ruta_archivo
        FROM videos_terreno
        WHERE terreno_id = :id
    ");

    $consultaVideo->execute([
        'id' => $idTerreno
    ]);

    $rutasVideos = $consultaVideo->fetchAll(PDO::FETCH_COLUMN);

    // ==========================================
    // ELIMINAR PROPIEDAD
    // ==========================================

    // Las claves foráneas eliminan automáticamente
    // los registros relacionados de fotografías y videos.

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
        'Error al eliminar propiedad: ' . $e->getMessage()
    );

    header('Location: index.php?error=eliminar');
    exit;

}

// ==========================================
// FUNCIÓN PARA ELIMINAR ARCHIVOS
// ==========================================

function eliminarArchivoSeguro(
    string $directorio,
    string $rutaRelativa,
    string $prefijoEsperado
): void {

    // Comprobar que la ruta relativa corresponda
    // al directorio esperado.

    if (!str_starts_with($rutaRelativa, $prefijoEsperado)) {
        return;
    }

    $baseReal = realpath($directorio);

    if ($baseReal === false) {
        return;
    }

    // Obtener únicamente el nombre del archivo.
    $nombreArchivo = basename($rutaRelativa);

    if ($nombreArchivo === '' || $nombreArchivo === '.') {
        return;
    }

    $rutaArchivo = realpath(
        $directorio . DIRECTORY_SEPARATOR . $nombreArchivo
    );

    // Comprobar que sea un archivo dentro del directorio permitido.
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
                'No se pudo eliminar el archivo: ' . $rutaArchivo
            );

        }

    }

}

// ==========================================
// ELIMINAR FOTOGRAFÍAS FÍSICAS
// ==========================================

foreach ($rutasFotos as $rutaFoto) {

    if (!is_string($rutaFoto)) {
        continue;
    }

    eliminarArchivoSeguro(
        $directorioUploads,
        $rutaFoto,
        'uploads/terrenos/'
    );

}

// ==========================================
// ELIMINAR VIDEOS FÍSICOS
// ==========================================

foreach ($rutasVideos as $rutaVideo) {

    if (!is_string($rutaVideo)) {
        continue;
    }

    eliminarArchivoSeguro(
        $directorioVideos,
        $rutaVideo,
        'uploads/videos/'
    );

}

// ==========================================
// REGRESAR AL INVENTARIO
// ==========================================

header('Location: index.php?eliminado=1');
exit;
