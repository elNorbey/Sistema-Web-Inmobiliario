
<?php

// La sesión se inicializa de forma centralizada en verificar-sesion.php.

// Verificar estado y permisos actuales de la cuenta
require_once __DIR__ . '/../includes/verificar-sesion.php';

// ==========================================
// PROTEGER EL ACCESO
// ==========================================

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

$idTerreno = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$idTerreno || $idTerreno < 1) {
    http_response_code(404);
    exit('Propiedad no encontrada.');
}

// Directorio físico para almacenar fotografías de propiedades
$directorioUploads =
    dirname(__DIR__, 2) .
    DIRECTORY_SEPARATOR . 'uploads' .
    DIRECTORY_SEPARATOR . 'terrenos';

// Límite de carga
$maximoFotos = 20;
$maximoPeso = 20 * 1024 * 1024;


// ==========================================
// CONFIGURACIÓN DE VIDEOS
// ==========================================

// Directorio físico de videos.
$directorioVideos =
    dirname(__DIR__, 2) .
    DIRECTORY_SEPARATOR . 'uploads' .
    DIRECTORY_SEPARATOR . 'videos';

// Ruta pública de los videos.
$rutaPublicaVideos = 'uploads/videos/';

// Límite de videos por propiedad.
$maximoVideos = 1;

$maximoPesoVideo = MAX_VIDEO_MB * 1024 * 1024;


// Formatos permitidos
$formatosPermitidos = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp'
];


/**
 * Redimensiona y convierte una fotografía a WebP.
 */
function optimizarFotografiaWebp(
    string $origen,
    string $mime,
    string $destino,
    int $dimensionMaxima = 2000,
    int $calidad = 82
): bool {

    if (!function_exists('imagewebp')) {
        throw new RuntimeException('La extensión GD no permite generar imágenes WebP.');
    }

    switch ($mime) {
        case 'image/jpeg':
            $imagenOriginal = @imagecreatefromjpeg($origen);
            break;

        case 'image/png':
            $imagenOriginal = @imagecreatefrompng($origen);
            break;

        case 'image/webp':
            $imagenOriginal = @imagecreatefromwebp($origen);
            break;

        default:
            throw new RuntimeException('Formato de imagen no compatible.');
    }

    if (!$imagenOriginal) {
        throw new RuntimeException('No fue posible procesar una fotografía.');
    }

    $imagenOptimizada = null;

    try {

        $anchoOriginal = imagesx($imagenOriginal);
        $altoOriginal = imagesy($imagenOriginal);

        // Evitar imágenes con dimensiones excesivas.
        if (
            $anchoOriginal <= 0 ||
            $altoOriginal <= 0 ||
            ($anchoOriginal * $altoOriginal) > 20000000
        ) {
            throw new RuntimeException(
                'Una fotografía tiene dimensiones demasiado grandes.'
            );
        }

        // Calcular dimensiones sin deformar la imagen.
        $factor = min(
            1,
            $dimensionMaxima / max($anchoOriginal, $altoOriginal)
        );

        $anchoNuevo = max(1, (int) round($anchoOriginal * $factor));
        $altoNuevo = max(1, (int) round($altoOriginal * $factor));

        $imagenOptimizada = imagecreatetruecolor(
            $anchoNuevo,
            $altoNuevo
        );

        if (!$imagenOptimizada) {
            throw new RuntimeException('No se pudo crear la imagen optimizada.');
        }

        // Conservar transparencia en PNG y WebP.
        imagealphablending($imagenOptimizada, false);
        imagesavealpha($imagenOptimizada, true);

        $transparente = imagecolorallocatealpha(
            $imagenOptimizada,
            0,
            0,
            0,
            127
        );

        imagefill($imagenOptimizada, 0, 0, $transparente);

        imagecopyresampled(
            $imagenOptimizada,
            $imagenOriginal,
            0,
            0,
            0,
            0,
            $anchoNuevo,
            $altoNuevo,
            $anchoOriginal,
            $altoOriginal
        );

        return imagewebp(
            $imagenOptimizada,
            $destino,
            $calidad
        );

    } finally {

        imagedestroy($imagenOriginal);

        if ($imagenOptimizada !== null) {
            imagedestroy($imagenOptimizada);
        }
    }
}


/**
 * Elimina un video únicamente si pertenece
 * al directorio autorizado de videos.
 */
function eliminarArchivoVideo(
    string $directorio,
    string $rutaRelativa
): void {

    // Solo aceptar rutas relativas del directorio público esperado.
    if (!preg_match(
        '~^uploads/videos/([a-f0-9]{48}\\.mp4)$~D',
        str_replace('\\\\', '/', $rutaRelativa),
        $coincidencias
    )) {
        return;
    }

    $baseReal = realpath($directorio);

    if ($baseReal === false) {
        return;
    }

    $nombreArchivo = $coincidencias[1];

    $rutaReal = realpath(
        $directorio . DIRECTORY_SEPARATOR . $nombreArchivo
    );

    if ($rutaReal === false || !is_file($rutaReal)) {
        return;
    }

    // Comparación normalizada para funcionar también en Windows.
    $baseNormalizada = strtolower(
        rtrim(str_replace('\\\\', '/', $baseReal), '/') . '/'
    );

    $archivoNormalizado = strtolower(
        str_replace('\\\\', '/', $rutaReal)
    );

    if (!str_starts_with($archivoNormalizado, $baseNormalizada)) {
        return;
    }

    if (!unlink($rutaReal)) {
        error_log('No se pudo eliminar el video: ' . $rutaReal);
    }
}


// Token CSRF
if (empty($_SESSION['fotografias_csrf'])) {
    $_SESSION['fotografias_csrf'] = bin2hex(random_bytes(32));
}

$errores = [];
$mensajeExito = '';

// ==========================================
// CONSULTAR PROPIEDAD
// ==========================================

$sqlTerreno = "
    SELECT
        t.id,
        t.titulo,
        t.precio,
        t.publicado,
        m.nombre AS municipio,
        d.nombre AS departamento

    FROM terrenos t

    INNER JOIN municipios m
        ON m.id = t.municipio_id

    INNER JOIN departamentos d
        ON d.id = m.departamento_id

    WHERE t.id = :id
    LIMIT 1
";

$stmtTerreno = $pdo->prepare($sqlTerreno);

$stmtTerreno->execute([
    'id' => $idTerreno
]);

$terreno = $stmtTerreno->fetch();

if (!$terreno) {
    http_response_code(404);
    exit('Propiedad no encontrada.');
}

// ==========================================
// PROCESAR ACCIONES
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['fotografias_csrf'], $token)
    ) {

        $errores[] = 'La solicitud no es válida. Recarga la página.';

    } else {

        $accion = $_POST['accion'] ?? '';

        // Solo el administrador puede publicar propiedades.
        if (
            $accion === 'publicar' &&
            ($_SESSION['admin_rol'] ?? '') !== 'administrador'
        ) {
            http_response_code(403);
            exit('No tienes permisos para publicar esta propiedad.');
        }

        // ==================================
        // ESTABLECER FOTOGRAFÍA PRINCIPAL
        // ==================================

        if ($accion === 'portada') {

            $idFoto = filter_var(
                $_POST['foto_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$idFoto || $idFoto < 1) {

                $errores[] = 'La fotografía seleccionada no es válida.';

            } else {

                try {

                    $pdo->beginTransaction();

                    $consultaFoto = $pdo->prepare("
                        SELECT id
                        FROM fotos_terreno
                        WHERE id = :foto_id
                          AND terreno_id = :terreno_id
                        LIMIT 1
                    ");

                    $consultaFoto->execute([
                        'foto_id' => $idFoto,
                        'terreno_id' => $idTerreno
                    ]);

                    if (!$consultaFoto->fetch()) {

                        throw new RuntimeException(
                            'La fotografía no pertenece a esta propiedad.'
                        );

                    }

                    // Quitar fotografía principal anterior
                    $quitarPortada = $pdo->prepare("
                        UPDATE fotos_terreno
                        SET es_portada = 0
                        WHERE terreno_id = :terreno_id
                    ");

                    $quitarPortada->execute([
                        'terreno_id' => $idTerreno
                    ]);

                    // Asignar nueva fotografía principal
                    $asignarPortada = $pdo->prepare("
                        UPDATE fotos_terreno
                        SET es_portada = 1
                        WHERE id = :foto_id
                          AND terreno_id = :terreno_id
                    ");

                    $asignarPortada->execute([
                        'foto_id' => $idFoto,
                        'terreno_id' => $idTerreno
                    ]);

                    $pdo->commit();

                    header(
                        'Location: fotografias.php?id=' .
                        $idTerreno . '&estado=portada'
                    );

                    exit;

                } catch (Throwable $e) {

                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }

                    error_log(
                        'Error al cambiar portada: ' . $e->getMessage()
                    );

                    $errores[] = 'No fue posible cambiar la fotografía de portada.';
                }
            }
        }

        // ==================================
        // ELIMINAR FOTOGRAFÍA
        // ==================================

        elseif ($accion === 'eliminar') {

            $idFoto = filter_var(
                $_POST['foto_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$idFoto || $idFoto < 1) {

                $errores[] = 'La fotografía seleccionada no es válida.';

            } else {

                $consultaFoto = $pdo->prepare("
                    SELECT id, ruta_imagen
                    FROM fotos_terreno
                    WHERE id = :foto_id
                      AND terreno_id = :terreno_id
                    LIMIT 1
                ");

                $consultaFoto->execute([
                    'foto_id' => $idFoto,
                    'terreno_id' => $idTerreno
                ]);

                $foto = $consultaFoto->fetch();

                if (!$foto) {

                    $errores[] = 'La fotografía no existe.';

                } else {

                    try {

                        $eliminar = $pdo->prepare("
                            DELETE FROM fotos_terreno
                            WHERE id = :foto_id
                              AND terreno_id = :terreno_id
                        ");

                        $eliminar->execute([
                            'foto_id' => $idFoto,
                            'terreno_id' => $idTerreno
                        ]);

                        // Eliminar archivo físico
                        $baseReal = realpath($directorioUploads);

                        $nombreArchivo = basename(
                            $foto['ruta_imagen']
                        );

                        $rutaArchivo = realpath(
                            $directorioUploads .
                            DIRECTORY_SEPARATOR .
                            $nombreArchivo
                        );

                        if (
                            $baseReal &&
                            $rutaArchivo &&
                            is_file($rutaArchivo) &&
                            str_starts_with(
                                $rutaArchivo,
                                $baseReal . DIRECTORY_SEPARATOR
                            )
                        ) {

                            if (!unlink($rutaArchivo)) {
                                error_log(
                                    'No se pudo eliminar el archivo: ' .
                                    $rutaArchivo
                                );
                            }

                        }

                        header(
                            'Location: fotografias.php?id=' .
                            $idTerreno . '&estado=eliminada'
                        );

                        exit;

                    } catch (PDOException $e) {

                        error_log(
                            'Error al eliminar fotografía: ' . $e->getMessage()
                        );

                        $errores[] = 'No fue posible eliminar la fotografía.';
                    }
                }
            }
        }


// ==================================
// SUBIR O REEMPLAZAR VIDEO DE LA PROPIEDAD
// ==================================

elseif ($accion === 'subir_video') {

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
            $archivo['size'] > $maximoPesoVideo
        ) {

            $errores[] = 'El video supera los ' . MAX_VIDEO_MB . ' MB o no es válido.';

        } else {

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

                // No mostrar detalles internos de FFprobe al usuario.
                error_log(
                    'Validación MP4 rechazada: ' .
                    ($errorValidacion ?? 'motivo no especificado')
                );

                $errores[] = 'El video no es un MP4 válido o no contiene una pista de video.';

            } else {

                $nombreArchivo =
                    bin2hex(random_bytes(24)) . '.mp4';

                $destino =
                    $directorioVideos .
                    DIRECTORY_SEPARATOR .
                    $nombreArchivo;

                $rutaBD =
                    $rutaPublicaVideos . $nombreArchivo;

                if (!move_uploaded_file($archivo['tmp_name'], $destino)) {

                    $errores[] = 'No fue posible guardar el video.';

                } else {

                    $videoAnterior = null;

                    try {

                        $pdo->beginTransaction();

                        // Bloquear la propiedad durante la operación.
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
                            throw new RuntimeException('La propiedad ya no existe.');
                        }

                        // Consultar video existente.
                        $consultaVideo = $pdo->prepare("
                            SELECT id, ruta_archivo
                            FROM videos_terreno
                            WHERE terreno_id = :id
                            LIMIT 1
                            FOR UPDATE
                        ");

                        $consultaVideo->execute([
                            'id' => $idTerreno
                        ]);

                        $videoAnterior = $consultaVideo->fetch();

                        if ($videoAnterior) {

                            // Reemplazar video.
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

                            // Registrar primer video.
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

                        // Eliminar video anterior después del commit.
                        if ($videoAnterior) {
                            eliminarArchivoVideo(
                                $directorioVideos,
                                $videoAnterior['ruta_archivo']
                            );
                        }

                        header(
                            'Location: fotografias.php?id=' .
                            $idTerreno . '&estado=video_guardado'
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
                            'Error al guardar video: ' . $e->getMessage()
                        );

                        $errores[] = 'No fue posible guardar el video.';
                    }
                }
            }
        }
    }
}

// ==========================================
// ELIMINAR VIDEO DE LA PROPIEDAD
// ==========================================

elseif ($accion === 'eliminar_video') {

    try {

        $pdo->beginTransaction();

        $consultaVideo = $pdo->prepare("
            SELECT id, ruta_archivo
            FROM videos_terreno
            WHERE terreno_id = :id
            LIMIT 1
            FOR UPDATE
        ");

        $consultaVideo->execute([
            'id' => $idTerreno
        ]);

        $videoEliminar = $consultaVideo->fetch();

        if (!$videoEliminar) {

            $pdo->rollBack();

            $errores[] = 'Esta propiedad no tiene un video registrado.';

        } else {

            $eliminar = $pdo->prepare("
                DELETE FROM videos_terreno
                WHERE id = :id
            ");

            $eliminar->execute([
                'id' => $videoEliminar['id']
            ]);

            $pdo->commit();

            eliminarArchivoVideo(
                $directorioVideos,
                $videoEliminar['ruta_archivo']
            );

            header(
                'Location: fotografias.php?id=' .
                $idTerreno . '&estado=video_eliminado'
            );

            exit;
        }

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log(
            'Error al eliminar video: ' . $e->getMessage()
        );

        $errores[] = 'No fue posible eliminar el video.';
    }
}


        // ==================================
        // SUBIR FOTOGRAFÍAS
        // ==================================

        elseif ($accion === 'subir') {

            if (!is_dir($directorioUploads)) {

                $errores[] = 'No se encontró la carpeta de fotografías.';

            } elseif (!is_writable($directorioUploads)) {

                $errores[] = 'La carpeta de fotografías no tiene permisos de escritura.';

            } elseif (
                !isset($_FILES['fotografias']) ||
                !is_array($_FILES['fotografias']['name'] ?? null)
            ) {

                $errores[] = 'Selecciona al menos una fotografía.';

            } else {

                
$archivos = $_FILES['fotografias'];

$cantidad = count($archivos['name']);

$archivosValidos = [];

// Detectar si PHP descartó archivos por superar su límite.
if (
    $cantidad >= (int) ini_get('max_file_uploads') &&
    (int) ini_get('max_file_uploads') < $maximoFotos
) {
    $errores[] = 'PHP alcanzó su límite de archivos por solicitud. Revisa max_file_uploads.';
}


                if ($cantidad > $maximoFotos) {

                    $errores[] = 'Puedes subir un máximo de 20 fotografías por operación.';

                } else {

                    // Validar todas las imágenes antes de guardarlas
                    $finfo = new finfo(FILEINFO_MIME_TYPE);

                    foreach ($archivos['name'] as $indice => $nombreOriginal) {

                        $codigoError = $archivos['error'][$indice];

                        if ($codigoError === UPLOAD_ERR_NO_FILE) {
                            continue;
                        }

                        if ($codigoError !== UPLOAD_ERR_OK) {

                            $errores[] = 'Ocurrió un error al recibir una fotografía.';
                            continue;

                        }

                        $archivoTemporal = $archivos['tmp_name'][$indice];
                        $peso = $archivos['size'][$indice];

                        if (
                            !is_uploaded_file($archivoTemporal) ||
                            $peso <= 0 ||
                            $peso > $maximoPeso
                        ) {

                            $errores[] = 'Una fotografía supera el límite de 20 MB o no es válida.';
                            continue;

                        }

                        $tipoMime = $finfo->file($archivoTemporal);

                        if (!isset($formatosPermitidos[$tipoMime])) {

                            $errores[] = 'Solo se permiten imágenes JPG, PNG y WEBP.';
                            continue;

                        }

                        // Comprobar que realmente sea una imagen
                        $informacionImagen = @getimagesize($archivoTemporal);

                        if (
                            $informacionImagen === false ||
                            ($informacionImagen['mime'] ?? '') !== $tipoMime
                        ) {

                            $errores[] = 'Una de las imágenes está dañada o no es válida.';
                            continue;

                        }

                        $archivosValidos[] = [
                            'temporal' => $archivoTemporal,
                            'mime' => $tipoMime,
                        ];
                    }

                    if (empty($archivosValidos) && empty($errores)) {

                        $errores[] = 'Selecciona al menos una fotografía válida.';

                    }

                    // Guardar fotografías
                    if (empty($errores)) {

                        $archivosMovidos = [];

                        try {

                            $pdo->beginTransaction();

                            // Obtener orden y estado de portada actuales
                            $estadoFotos = $pdo->prepare("
                                SELECT
                                    COALESCE(MAX(orden), -1) AS max_orden,
                                    COALESCE(SUM(es_portada), 0) AS total_portadas
                                FROM fotos_terreno
                                WHERE terreno_id = :id
                            ");

                            $estadoFotos->execute([
                                'id' => $idTerreno
                            ]);

                            $datosFotos = $estadoFotos->fetch();

                            $orden = (int)$datosFotos['max_orden'] + 1;

                            $tienePortada =
                                (int)$datosFotos['total_portadas'] > 0;

                            $insertarFoto = $pdo->prepare("
                                INSERT INTO fotos_terreno (
                                    terreno_id,
                                    ruta_imagen,
                                    texto_alternativo,
                                    orden,
                                    es_portada
                                )
                                VALUES (
                                    :terreno_id,
                                    :ruta,
                                    :texto,
                                    :orden,
                                    :portada
                                )
                            ");

                            foreach ($archivosValidos as $archivo) {

                                
$nombreArchivo =
    bin2hex(random_bytes(16)) . '.webp';

$destino =
    $directorioUploads .
    DIRECTORY_SEPARATOR .
    $nombreArchivo;

// Convertir y guardar directamente en WebP.
if (!optimizarFotografiaWebp(
    $archivo['temporal'],
    $archivo['mime'],
    $destino
)) {
    throw new RuntimeException(
        'No se pudo optimizar una fotografía.'
    );
}

$archivosMovidos[] = $destino;

$rutaRelativa =
    'uploads/terrenos/' .
    $nombreArchivo;

                                // La primera fotografía será la principal
                                // si todavía no existe una.
                                $esPortada = (
                                    !$tienePortada && $orden ===
                                    (int)$datosFotos['max_orden'] + 1
                                ) ? 1 : 0;

                                $insertarFoto->execute([
                                    'terreno_id' => $idTerreno,
                                    'ruta' => $rutaRelativa,
                                    'texto' => 'Fotografía de la propiedad ' . $terreno['titulo'],
                                    'orden' => $orden,
                                    'portada' => $esPortada
                                ]);

                                if ($esPortada === 1) {
                                    $tienePortada = true;
                                }

                                $orden++;
                            }

                            $pdo->commit();

                            header(
                                'Location: fotografias.php?id=' .
                                $idTerreno . '&estado=subidas'
                            );

                            exit;

                        } catch (Throwable $e) {

                            if ($pdo->inTransaction()) {
                                $pdo->rollBack();
                            }

                            // Eliminar archivos si falló la operación
                            foreach ($archivosMovidos as $archivoMovido) {

                                if (is_file($archivoMovido)) {
                                    unlink($archivoMovido);
                                }

                            }

                            error_log(
                                'Error al subir fotografías: ' . $e->getMessage()
                            );

                            $errores[] = 'No fue posible guardar las fotografías. Intenta nuevamente.';
                        }
                    }
                }
            }
        }

        // ==================================
// FINALIZAR Y PUBLICAR PROPIEDAD
// ==================================

elseif ($accion === 'publicar') {

    try {

        $pdo->beginTransaction();

        // Comprobar que exista al menos una fotografía
        $consultaCantidad = $pdo->prepare("
            SELECT COUNT(*)
            FROM fotos_terreno
            WHERE terreno_id = :id
        ");

        $consultaCantidad->execute([
            'id' => $idTerreno
        ]);

        $totalFotos = (int)$consultaCantidad->fetchColumn();

        if ($totalFotos < 1) {

            throw new RuntimeException(
                'Debes subir al menos una fotografía antes de publicar.'
            );

        }

        // Seleccionar la portada actual o la primera fotografía
        $consultaPortada = $pdo->prepare("
            SELECT id
            FROM fotos_terreno
            WHERE terreno_id = :id
            ORDER BY es_portada DESC, orden ASC, id ASC
            LIMIT 1
        ");

        $consultaPortada->execute([
            'id' => $idTerreno
        ]);

        $fotoPrincipal = (int)$consultaPortada->fetchColumn();

        // Garantizar que solamente exista una portada
        $actualizarPortada = $pdo->prepare("
            UPDATE fotos_terreno
            SET es_portada =
                CASE WHEN id = :foto_id THEN 1 ELSE 0 END
            WHERE terreno_id = :terreno_id
        ");

        $actualizarPortada->execute([
            'foto_id' => $fotoPrincipal,
            'terreno_id' => $idTerreno
        ]);

        // Publicar la propiedad
        $publicar = $pdo->prepare("
            UPDATE terrenos
            SET publicado = 1
            WHERE id = :id
        ");

        $publicar->execute([
            'id' => $idTerreno
        ]);

        $pdo->commit();

        header(
            'Location: fotografias.php?id=' .
            $idTerreno . '&estado=publicado'
        );

        exit;

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log(
            'Error al publicar propiedad: ' . $e->getMessage()
        );

        $errores[] = $e instanceof RuntimeException
            ? $e->getMessage()
            : 'No fue posible publicar la propiedad. Intenta nuevamente.';
    }
}

        else {

            $errores[] = 'La acción solicitada no es válida.';

        }
    }
}

// ==========================================
// MENSAJES DE OPERACIONES
// ==========================================

if (isset($_GET['estado'])) {

    $mensajes = [
        'subidas' => 'Las fotografías se guardaron correctamente.',
        'portada' => 'La fotografía principal se actualizó correctamente.',
        'eliminada' => 'La fotografía se eliminó correctamente.',
        'publicado' => 'La propiedad se publicó correctamente.',
        'video_guardado' => 'El video se guardó correctamente.',
        'video_eliminado' => 'El video se eliminó correctamente.'
    ];

    $mensajeExito = $mensajes[$_GET['estado']] ?? '';
}

// ==========================================
// CONSULTAR GALERÍA DE LA PROPIEDAD
// ==========================================

$sqlFotos = "
    SELECT
        id,
        ruta_imagen,
        orden,
        es_portada,
        fecha_creacion
    FROM fotos_terreno
    WHERE terreno_id = :id
    ORDER BY orden ASC, id ASC
";

$stmtFotos = $pdo->prepare($sqlFotos);

$stmtFotos->execute([
    'id' => $idTerreno
]);

$fotografias = $stmtFotos->fetchAll();


// ==========================================
// CONSULTAR VIDEO DE LA PROPIEDAD
// ==========================================

$stmtVideo = $pdo->prepare("
    SELECT *
    FROM videos_terreno
    WHERE terreno_id = :id
    LIMIT 1
");

$stmtVideo->execute([
    'id' => $idTerreno
]);

$videoTerreno = $stmtVideo->fetch(PDO::FETCH_ASSOC);


?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Fotografías de la propiedad | CJINVERSIONES</title>

    <link rel="stylesheet" href="../../assets/css/admin.css">

    <?php require __DIR__ . '/../includes/favicon.php'; ?>

</head>

<body class="admin-body">

    <main class="admin-main admin-formulario-pagina">

        <header class="admin-header">

            <div>

                <p class="admin-header-etiqueta">
                    GESTIÓN DE PROPIEDADES
                </p>

                <h1>Fotografías de la propiedad</h1>

            </div>

            <a href="index.php" class="admin-btn-secundario">
                ← Volver al listado
            </a>

        </header>


        <!-- INFORMACIÓN DE LA PROPIEDAD -->

        <section class="admin-formulario-contenedor">

            <div class="admin-formulario-encabezado">

                <h2>
                    <?= htmlspecialchars(
                        $terreno['titulo'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </h2>

                <p>

                    <?= htmlspecialchars(
                        $terreno['municipio'] . ', ' . $terreno['departamento'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                    · Q <?= number_format((float)$terreno['precio'], 2) ?>

                </p>

            </div>


            <!-- MENSAJES -->

            <?php if ($mensajeExito !== ''): ?>

                <div class="admin-mensaje-exito">
                    <?= htmlspecialchars($mensajeExito, ENT_QUOTES, 'UTF-8') ?>
                </div>

            <?php endif; ?>


            <?php if (!empty($errores)): ?>

                <div class="admin-formulario-error">

                    <?php foreach ($errores as $error): ?>

                        <p>
                            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                        </p>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>


            <!-- FORMULARIO DE CARGA -->

            <section class="admin-form-seccion">

                <h3>Subir fotografías</h3>

                <form
                    method="POST"
                    action="fotografias.php?id=<?= $idTerreno ?>"
                    enctype="multipart/form-data"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                            $_SESSION['fotografias_csrf'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                    >

                    <input
                        type="hidden"
                        name="accion"
                        value="subir"
                    >

                    <div class="admin-form-grupo">

                        <label for="fotografias">
                            Seleccionar imágenes
                        </label>

                        <input
                            type="file"
                            id="fotografias"
                            name="fotografias[]"
                            accept="image/jpeg,image/png,image/webp"
                            multiple
                            required
                        >

                        <small>
                            Formatos permitidos: JPG, PNG y WEBP.
                            Máximo 20 MB por imagen y 20 imágenes por operación.
                        </small>

                    </div>

                    <div class="admin-formulario-acciones">

                        <button
                            type="submit"
                            class="admin-btn-principal"
                        >
                            Subir fotografías
                        </button>

                    </div>

                </form>

            </section>


<!-- ==========================================
     VIDEO DEL TERRENO
========================================== -->

<section class="admin-form-seccion admin-video-seccion">

    <h3>Video de la propiedad</h3>

    <p>
        Agrega un recorrido audiovisual para complementar
        las fotografías de esta propiedad.
    </p>

    <?php if ($videoTerreno): ?>

        <div class="admin-video-actual">

            <video
                controls
                preload="metadata"
                class="admin-video-reproductor"
            >
                <source
                    src="../../<?= htmlspecialchars(
                        $videoTerreno['ruta_archivo'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                    type="video/mp4"
                >
                Tu navegador no puede reproducir este video.
            </video>

            <div class="admin-video-informacion">

                <strong>Video registrado</strong>

                <small>
                    <?= number_format(
                        $videoTerreno['peso_bytes'] / 1024 / 1024,
                        2
                    ) ?> MB
                </small>

            </div>

            <form
                method="POST"
                onsubmit="return confirm('¿Seguro que deseas eliminar el video?');"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(
                        $_SESSION['fotografias_csrf'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >

                <input
                    type="hidden"
                    name="accion"
                    value="eliminar_video"
                >

                <button
                    type="submit"
                    class="admin-foto-btn admin-foto-btn-eliminar"
                >
                    Eliminar video
                </button>

            </form>

        </div>

        <h4>Reemplazar video</h4>

    <?php else: ?>

        <div class="admin-galeria-vacia">

            <span>▶</span>

            <strong>Esta propiedad todavía no tiene video.</strong>

            <p>
                Puedes agregar un recorrido en formato MP4.
            </p>

        </div>

    <?php endif; ?>

    <form
        method="POST"
        action="fotografias.php?id=<?= (int)$idTerreno ?>"
        enctype="multipart/form-data"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(
                $_SESSION['fotografias_csrf'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
        >

        <input
            type="hidden"
            name="accion"
            value="subir_video"
        >

        <div class="admin-form-grupo">

            <label for="video">
                Seleccionar video MP4
            </label>

            <input
                type="file"
                id="video"
                name="video"
                accept="video/mp4,.mp4"
                required
            >

            <small>
                Formato permitido: MP4.
                Tamaño máximo: <?= MAX_VIDEO_MB ?> MB.
                Máximo <?= $maximoVideos ?> video por propiedad.
            </small>

        </div>

        <div class="admin-formulario-acciones">

            <button
                type="submit"
                class="admin-btn-principal"
            >
                <?= $videoTerreno
                    ? 'Reemplazar video'
                    : 'Subir video' ?>
            </button>

        </div>

    </form>

</section>



            <!-- GALERÍA -->

            <section class="admin-form-seccion">

                <h3>
                    Galería de fotografías
                    (<?= count($fotografias) ?>)
                </h3>

                <?php if (!empty($fotografias)): ?>

                    <div class="admin-galeria-grid">

                        <?php foreach ($fotografias as $foto): ?>

                            <article class="admin-foto-card">

                                <div class="admin-foto-imagen">

                                    <img
                                        src="../../<?= htmlspecialchars(
                                            $foto['ruta_imagen'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>"
                                        alt="Fotografía de la propiedad"
                                        loading="lazy"
                                    >

                                    <?php if ((int)$foto['es_portada'] === 1): ?>

                                        <span class="admin-foto-portada">
                                            ★ Fotografía principal
                                        </span>

                                    <?php endif; ?>

                                </div>


                                <div class="admin-foto-acciones">

                                    <?php if ((int)$foto['es_portada'] !== 1): ?>

                                        <form method="POST">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= htmlspecialchars(
                                                    $_SESSION['fotografias_csrf'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="accion"
                                                value="portada"
                                            >

                                            <input
                                                type="hidden"
                                                name="foto_id"
                                                value="<?= (int)$foto['id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="admin-foto-btn"
                                            >
                                                ★ Elegir portada
                                            </button>

                                        </form>

                                    <?php endif; ?>


                                    <form
                                        method="POST"
                                        onsubmit="return confirm('¿Seguro que deseas eliminar esta fotografía?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars(
                                                $_SESSION['fotografias_csrf'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="accion"
                                            value="eliminar"
                                        >

                                        <input
                                            type="hidden"
                                            name="foto_id"
                                            value="<?= (int)$foto['id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="admin-foto-btn admin-foto-btn-eliminar"
                                        >
                                            Eliminar
                                        </button>

                                    </form>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="admin-galeria-vacia">

                        <span>▧</span>

                        <strong>
                            Esta propiedad todavía no tiene fotografías.
                        </strong>

                        <p>
                            Sube imágenes para crear su galería.
                        </p>

                    </div>

                <?php endif; ?>

            </section>

            <!-- FINALIZAR REGISTRO -->

<section class="admin-form-seccion">

    <h3>Finalizar registro</h3>

    <?php if ((int)$terreno['publicado'] === 1): ?>

        <div class="admin-mensaje-exito">
            Esta propiedad ya está publicada.
        </div>

    <?php elseif (!empty($fotografias) && ($_SESSION['admin_rol'] ?? '') === 'administrador'): ?>

        <p>
            Las fotografías están listas.
            Puedes finalizar el registro y publicar la propiedad.
        </p>

        <form
            method="POST"
            action="fotografias.php?id=<?= (int)$idTerreno ?>"
            onsubmit="return confirm('¿Estás seguro de que deseas publicar esta propiedad?');"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    $_SESSION['fotografias_csrf'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >

            <input
                type="hidden"
                name="accion"
                value="publicar"
            >

            <div class="admin-formulario-acciones">

                <button
                    type="submit"
                    class="admin-btn-principal"
                >
                    Finalizar y publicar propiedad
                </button>

            </div>

        </form>

    <?php elseif (($_SESSION['admin_rol'] ?? '') !== 'administrador' && (int)$terreno['publicado'] !== 1): ?>

        <p>
            Las fotografías están listas. La publicación de propiedades
            está reservada al administrador.
        </p>

    <?php else: ?>

        <p>
            Primero debes subir al menos una fotografía
            para poder publicar esta propiedad.
        </p>

    <?php endif; ?>

</section>

        </section>


        <footer class="admin-footer">
            © <?= date('Y') ?> CJINVERSIONES. Todos los derechos reservados.
        </footer>

    </main>

</body>
</html>
