
<?php

session_start();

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

$idTerreno = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$idTerreno || $idTerreno < 1) {
    http_response_code(404);
    exit('Terreno no encontrado.');
}

// Directorio físico para almacenar fotografías
$directorioUploads =
    dirname(__DIR__, 2) .
    DIRECTORY_SEPARATOR . 'uploads' .
    DIRECTORY_SEPARATOR . 'terrenos';

// Límite de carga
$maximoFotos = 10;
$maximoPeso = 5 * 1024 * 1024;

// Formatos permitidos
$formatosPermitidos = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp'
];

// Token CSRF
if (empty($_SESSION['fotografias_csrf'])) {
    $_SESSION['fotografias_csrf'] = bin2hex(random_bytes(32));
}

$errores = [];
$mensajeExito = '';

// ==========================================
// CONSULTAR TERRENO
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
    exit('Terreno no encontrado.');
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

        // ==================================
        // ESTABLECER PORTADA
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
                            'La fotografía no pertenece a este terreno.'
                        );

                    }

                    // Quitar portada anterior
                    $quitarPortada = $pdo->prepare("
                        UPDATE fotos_terreno
                        SET es_portada = 0
                        WHERE terreno_id = :terreno_id
                    ");

                    $quitarPortada->execute([
                        'terreno_id' => $idTerreno
                    ]);

                    // Asignar nueva portada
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

                if ($cantidad > $maximoFotos) {

                    $errores[] = 'Puedes subir un máximo de 10 fotografías por operación.';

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

                            $errores[] = 'Una fotografía supera el límite de 5 MB o no es válida.';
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
                            'extension' => $formatosPermitidos[$tipoMime]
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
                                    bin2hex(random_bytes(16)) .
                                    '.' . $archivo['extension'];

                                $destino =
                                    $directorioUploads .
                                    DIRECTORY_SEPARATOR .
                                    $nombreArchivo;

                                if (!move_uploaded_file(
                                    $archivo['temporal'],
                                    $destino
                                )) {

                                    throw new RuntimeException(
                                        'No se pudo guardar una fotografía.'
                                    );

                                }

                                $archivosMovidos[] = $destino;

                                $rutaRelativa =
                                    'uploads/terrenos/' .
                                    $nombreArchivo;

                                // La primera fotografía será portada
                                // si todavía no existe una.
                                $esPortada = (
                                    !$tienePortada && $orden ===
                                    (int)$datosFotos['max_orden'] + 1
                                ) ? 1 : 0;

                                $insertarFoto->execute([
                                    'terreno_id' => $idTerreno,
                                    'ruta' => $rutaRelativa,
                                    'texto' => 'Fotografía del terreno ' . $terreno['titulo'],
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
// FINALIZAR Y PUBLICAR TERRENO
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

        // Publicar el terreno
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
            'Error al publicar terreno: ' . $e->getMessage()
        );

        $errores[] = $e instanceof RuntimeException
            ? $e->getMessage()
            : 'No fue posible publicar el terreno. Intenta nuevamente.';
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
        'portada' => 'La fotografía de portada se actualizó correctamente.',
        'eliminada' => 'La fotografía se eliminó correctamente.',
        'publicado' => 'El terreno se publicó correctamente.'
    ];

    $mensajeExito = $mensajes[$_GET['estado']] ?? '';
}

// ==========================================
// CONSULTAR GALERÍA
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

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Fotografías | CJINVERSIONES</title>

    <link rel="stylesheet" href="../../assets/css/admin.css">

</head>

<body class="admin-body">

    <main class="admin-main admin-formulario-pagina">

        <header class="admin-header">

            <div>

                <p class="admin-header-etiqueta">
                    GESTIÓN DE PROPIEDADES
                </p>

                <h1>Fotografías del terreno</h1>

            </div>

            <a href="index.php" class="admin-btn-secundario">
                ← Volver al listado
            </a>

        </header>


        <!-- INFORMACIÓN DEL TERRENO -->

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
                            Máximo 5 MB por imagen y 10 imágenes por operación.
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
                                        alt="Fotografía del terreno"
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
                            Este terreno todavía no tiene fotografías.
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
            Este terreno ya está publicado.
        </div>

    <?php elseif (!empty($fotografias)): ?>

        <p>
            Las fotografías están listas.
            Puedes finalizar el registro y publicar el terreno.
        </p>

        <form
            method="POST"
            action="fotografias.php?id=<?= (int)$idTerreno ?>"
            onsubmit="return confirm('¿Estás seguro de que deseas publicar este terreno?');"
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
                    Finalizar y publicar terreno
                </button>

            </div>

        </form>

    <?php else: ?>

        <p>
            Primero debes subir al menos una fotografía
            para poder publicar este terreno.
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
