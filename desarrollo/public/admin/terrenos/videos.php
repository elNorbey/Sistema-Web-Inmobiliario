
<?php

// La sesión se inicializa de forma centralizada en verificar-sesion.php.

// ==========================================
// VERIFICAR SESIÓN Y PERMISOS
// ==========================================

require_once __DIR__ . '/../includes/verificar-sesion.php';

if (
    !isset($_SESSION['admin_id']) ||
    !in_array($_SESSION['admin_rol'] ?? '', ['administrador', 'editor'], true)
) {
    header('Location: ../login.php');
    exit;
}

// ==========================================
// CONEXIÓN Y CONFIGURACIÓN
// ==========================================

require_once __DIR__ . '/../../../config/conexion.php';
require_once __DIR__ . '/../../../config/limites.php';
require_once __DIR__ . '/../../../config/validar-video.php';

// Límite de videos por propiedad.
$maximoVideos = 1;

$maximoPeso = MAX_VIDEO_MB * 1024 * 1024;

// Directorio físico.
$directorioVideos =
    dirname(__DIR__, 2) .
    DIRECTORY_SEPARATOR . 'uploads' .
    DIRECTORY_SEPARATOR . 'videos';

// Ruta pública.
$rutaPublica = 'uploads/videos/';

// ==========================================
// VALIDAR IDENTIFICADOR DE LA PROPIEDAD
// ==========================================

$idTerreno = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$idTerreno || $idTerreno < 1) {
    http_response_code(404);
    exit('Propiedad no encontrada.');
}

// ==========================================
// TOKEN CSRF
// ==========================================

if (empty($_SESSION['videos_csrf'])) {
    $_SESSION['videos_csrf'] = bin2hex(random_bytes(32));
}

$errores = [];
$mensajeExito = '';

// ==========================================
// CONSULTAR PROPIEDAD
// ==========================================

$stmtTerreno = $pdo->prepare("
    SELECT id, titulo
    FROM terrenos
    WHERE id = :id
    LIMIT 1
");

$stmtTerreno->execute([
    'id' => $idTerreno
]);

$terreno = $stmtTerreno->fetch();

if (!$terreno) {
    http_response_code(404);
    exit('Propiedad no encontrada.');
}


/**
 * Elimina un video únicamente si su ruta coincide con el formato
 * generado por esta aplicación y el archivo está dentro del directorio autorizado.
 */
function eliminarArchivoVideoSeguro(
    string $directorio,
    string $rutaRelativa
): void {

    $rutaNormalizada = str_replace('\\', '/', $rutaRelativa);

    // Los nombres creados por la aplicación son 48 caracteres hexadecimales.
    if (!preg_match(
        '~^uploads/videos/([a-f0-9]{48}\.mp4)$~D',
        $rutaNormalizada,
        $coincidencias
    )) {
        return;
    }

    $baseReal = realpath($directorio);

    if ($baseReal === false) {
        return;
    }

    $rutaReal = realpath(
        $directorio . DIRECTORY_SEPARATOR . $coincidencias[1]
    );

    if ($rutaReal === false || !is_file($rutaReal)) {
        return;
    }

    // Normalizar separadores y mayúsculas para rutas de Windows.
    $baseNormalizada = strtolower(
        rtrim(str_replace('\\', '/', $baseReal), '/') . '/'
    );

    $archivoNormalizado = strtolower(
        str_replace('\\', '/', $rutaReal)
    );

    if (!str_starts_with($archivoNormalizado, $baseNormalizada)) {
        return;
    }

    if (!unlink($rutaReal)) {
        error_log('No se pudo eliminar el video: ' . $rutaReal);
    }
}

// ==========================================
// CONSULTAR VIDEO ACTUAL
// ==========================================

function obtenerVideo(PDO $pdo, int $idTerreno): ?array
{
    $consulta = $pdo->prepare("
        SELECT *
        FROM videos_terreno
        WHERE terreno_id = :terreno_id
        ORDER BY id DESC
        LIMIT 1
    ");

    $consulta->execute([
        'terreno_id' => $idTerreno
    ]);

    $video = $consulta->fetch();

    return $video ?: null;
}

$videoActual = obtenerVideo($pdo, $idTerreno);

// ==========================================
// PROCESAR SOLICITUDES
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['videos_csrf'], $token)
    ) {

        $errores[] = 'La solicitud no es válida. Recarga la página.';

    } else {

        $accion = $_POST['accion'] ?? '';

        // ==================================
        // SUBIR O REEMPLAZAR VIDEO
        // ==================================

        if ($accion === 'subir') {

            if (!is_dir($directorioVideos)) {
                $errores[] = 'No se encontró la carpeta de videos.';
            } elseif (!is_writable($directorioVideos)) {
                $errores[] = 'La carpeta de videos no tiene permisos de escritura.';
            } elseif (
                !isset($_FILES['video']) ||
                !is_array($_FILES['video'])
            ) {
                $errores[] = 'Selecciona un video.';
            } else {

                $archivo = $_FILES['video'];

                if ($archivo['error'] !== UPLOAD_ERR_OK) {

                    $errores[] = 'Ocurrió un error al recibir el video.';

                } elseif (
                    !is_uploaded_file($archivo['tmp_name']) ||
                    $archivo['size'] <= 0 ||
                    $archivo['size'] > $maximoPeso
                ) {

                    $errores[] = 'El video supera los ' . MAX_VIDEO_MB . ' MB o no es válido.';

                } else {

                    // Comprobar el MIME detectado por el servidor.
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($archivo['tmp_name']);

                    $errorValidacion = null;

                    if ($mime !== 'video/mp4') {

                        $errores[] = 'El archivo debe ser un video MP4 válido.';

                    } elseif (
                        !validarVideoMp4ConFFprobe(
                            $archivo['tmp_name'],
                            $errorValidacion
                        )
                    ) {

                        // Guardar el motivo técnico en el log, no mostrarlo al usuario.
                        error_log(
                            'Validación MP4 rechazada: ' .
                            ($errorValidacion ?? 'motivo no especificado')
                        );

                        $errores[] = 'El video no es un MP4 válido o no contiene una pista de video.';

                    } else {

                        // Nombre aleatorio para evitar colisiones.
                        $nombreArchivo = bin2hex(random_bytes(24)) . '.mp4';

                        $destino = $directorioVideos .
                            DIRECTORY_SEPARATOR .
                            $nombreArchivo;

                        $rutaBD = $rutaPublica . $nombreArchivo;

                        if (!move_uploaded_file($archivo['tmp_name'], $destino)) {

                            $errores[] = 'No fue posible guardar el video.';

                        } else {

                            try {

                                $pdo->beginTransaction();

                                // Bloquear la propiedad para evitar
                                // cargas simultáneas.
                                $bloqueo = $pdo->prepare("
                                    SELECT id
                                    FROM terrenos
                                    WHERE id = :id
                                    FOR UPDATE
                                ");

                                $bloqueo->execute([
                                    'id' => $idTerreno
                                ]);

                                if (!$bloqueo->fetch()) {
                                    throw new RuntimeException(
                                        'La propiedad ya no existe.'
                                    );
                                }

                                $consultaAnterior = $pdo->prepare("
                                    SELECT id, ruta_archivo
                                    FROM videos_terreno
                                    WHERE terreno_id = :terreno_id
                                    LIMIT 1
                                    FOR UPDATE
                                ");

                                $consultaAnterior->execute([
                                    'terreno_id' => $idTerreno
                                ]);

                                $videoAnterior = $consultaAnterior->fetch();

                                if ($videoAnterior) {

                                    // Reemplazar el registro existente.
                                    $actualizar = $pdo->prepare("
                                        UPDATE videos_terreno
                                        SET
                                            nombre_archivo = :nombre,
                                            ruta_archivo = :ruta,
                                            tipo_mime = :mime,
                                            peso_bytes = :peso
                                        WHERE id = :id
                                    ");

                                    $actualizar->execute([
                                        'nombre' => $nombreArchivo,
                                        'ruta' => $rutaBD,
                                        'mime' => 'video/mp4',
                                        'peso' => $archivo['size'],
                                        'id' => $videoAnterior['id']
                                    ]);

                                } else {

                                    // Registrar el primer video.
                                    $insertar = $pdo->prepare("
                                        INSERT INTO videos_terreno (
                                            terreno_id,
                                            nombre_archivo,
                                            ruta_archivo,
                                            tipo_mime,
                                            peso_bytes
                                        ) VALUES (
                                            :terreno_id,
                                            :nombre,
                                            :ruta,
                                            :mime,
                                            :peso
                                        )
                                    ");

                                    $insertar->execute([
                                        'terreno_id' => $idTerreno,
                                        'nombre' => $nombreArchivo,
                                        'ruta' => $rutaBD,
                                        'mime' => 'video/mp4',
                                        'peso' => $archivo['size']
                                    ]);
                                }

                                $pdo->commit();

                                // Eliminar el archivo anterior después
                                // de confirmar el cambio en la base.
                                if ($videoAnterior) {

                                    eliminarArchivoVideoSeguro(
                                        $directorioVideos,
                                        (string)$videoAnterior['ruta_archivo']
                                    );
                                }

                                header(
                                    'Location: videos.php?id=' .
                                    $idTerreno .
                                    '&guardado=1'
                                );
                                exit;

                            } catch (Throwable $e) {

                                if ($pdo->inTransaction()) {
                                    $pdo->rollBack();
                                }

                                if (is_file($destino)) {
                                    unlink($destino);
                                }

                                error_log(
                                    'Error al guardar video: ' .
                                    $e->getMessage()
                                );

                                $errores[] = 'No fue posible registrar el video.';
                            }
                        }
                    }
                }
            }
        }

        // ==================================
        // ELIMINAR VIDEO
        // ==================================

        elseif ($accion === 'eliminar') {

            try {

                $pdo->beginTransaction();

                $consulta = $pdo->prepare("
                    SELECT id, ruta_archivo
                    FROM videos_terreno
                    WHERE terreno_id = :terreno_id
                    LIMIT 1
                    FOR UPDATE
                ");

                $consulta->execute([
                    'terreno_id' => $idTerreno
                ]);

                $videoEliminar = $consulta->fetch();

                if (!$videoEliminar) {

                    $pdo->rollBack();
                    $errores[] = 'No existe un video para eliminar.';

                } else {

                    $eliminar = $pdo->prepare("
                        DELETE FROM videos_terreno
                        WHERE id = :id
                    ");

                    $eliminar->execute([
                        'id' => $videoEliminar['id']
                    ]);

                    $pdo->commit();

                    // Eliminar el archivo físico después del commit.
                    eliminarArchivoVideoSeguro(
                        $directorioVideos,
                        (string)$videoEliminar['ruta_archivo']
                    );

                    header(
                        'Location: videos.php?id=' .
                        $idTerreno .
                        '&eliminado=1'
                    );
                    exit;
                }

            } catch (Throwable $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log(
                    'Error al eliminar video: ' .
                    $e->getMessage()
                );

                $errores[] = 'No fue posible eliminar el video.';
            }
        }
    }
}

// ==========================================
// ACTUALIZAR INFORMACIÓN
// ==========================================

$videoActual = obtenerVideo($pdo, $idTerreno);

if (isset($_GET['guardado'])) {
    $mensajeExito = 'El video se guardó correctamente.';
}

if (isset($_GET['eliminado'])) {
    $mensajeExito = 'El video se eliminó correctamente.';
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Administrar video | CJINVERSIONES</title>

    <link rel="stylesheet" href="../../assets/css/admin.css">

    <?php require __DIR__ . '/../includes/favicon.php'; ?>

</head>

<body class="admin-body">

    <div class="admin-layout">

        <main class="admin-main">

            <header class="admin-header">

                <div>
                    <p class="admin-header-etiqueta">
                        GESTIÓN DE PROPIEDADES
                    </p>

                    <h1>Video de la propiedad</h1>

                    <p>
                        <?= htmlspecialchars(
                            $terreno['titulo'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </p>
                </div>

            </header>

            <section class="admin-contenido">

                <p>
                    Puedes administrar un máximo de
                    <?= $maximoVideos ?> video por propiedad.
                </p>

                <p>
                    Formato permitido: MP4.
                    Tamaño máximo: <?= MAX_VIDEO_MB ?> MB.
                </p>

                <?php if ($mensajeExito !== ''): ?>

                    <p class="admin-alerta admin-alerta-exito">
                        <?= htmlspecialchars(
                            $mensajeExito,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </p>

                <?php endif; ?>

                <?php foreach ($errores as $error): ?>

                    <p class="admin-alerta admin-alerta-error">
                        <?= htmlspecialchars(
                            $error,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </p>

                <?php endforeach; ?>

                <?php if ($videoActual): ?>

                    <h2>Video actual</h2>

                    <video
                        controls
                        preload="metadata"
                        style="width:100%; max-width:700px;"
                    >
                        <source
                            src="../../<?= htmlspecialchars(
                                $videoActual['ruta_archivo'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            type="video/mp4"
                        >

                        Tu navegador no puede reproducir este video.
                    </video>

                    <p>
                        Tamaño:
                        <?= number_format(
                            $videoActual['peso_bytes'] / 1024 / 1024,
                            2
                        ) ?>
                        MB
                    </p>

                    <form method="POST">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars(
                                $_SESSION['videos_csrf'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                        >

                        <input
                            type="hidden"
                            name="accion"
                            value="eliminar"
                        >

                        <button
                            type="submit"
                            onclick="return confirm('¿Seguro que deseas eliminar este video?');"
                        >
                            Eliminar video
                        </button>

                    </form>

                    <h2>Reemplazar video</h2>

                <?php else: ?>

                    <h2>Subir video</h2>

                <?php endif; ?>

                <form
                    method="POST"
                    enctype="multipart/form-data"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                            $_SESSION['videos_csrf'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                    >

                    <input
                        type="hidden"
                        name="accion"
                        value="subir"
                    >

                    <label for="video">
                        Selecciona un video MP4
                    </label>

                    <input
                        type="file"
                        id="video"
                        name="video"
                        accept="video/mp4,.mp4"
                        required
                    >

                    <button type="submit">
                        <?= $videoActual
                            ? 'Reemplazar video'
                            : 'Subir video' ?>
                    </button>

                </form>

                <p>
                    <a href="index.php">
                        Volver al inventario de propiedades
                    </a>
                </p>

            </section>

        </main>

    </div>

</body>

</html>
