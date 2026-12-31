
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
    http_response_code(403);
    exit('No tienes permisos para registrar propiedades.');
}

// El rol procede de la sesión verificada en el servidor.
$esAdministrador = ($_SESSION['admin_rol'] ?? '') === 'administrador';

// ==========================================
// CONEXIÓN A MYSQL
// ==========================================

require_once __DIR__ . '/../../../config/conexion.php';

// Generar token CSRF
if (empty($_SESSION['terreno_csrf'])) {
    $_SESSION['terreno_csrf'] = bin2hex(random_bytes(32));
}

// ==========================================
// OBTENER MUNICIPIOS
// ==========================================

$sqlMunicipios = "
    SELECT
        m.id,
        m.nombre AS municipio,
        d.nombre AS departamento,
        m.latitud_centro,
        m.longitud_centro
    FROM municipios m
    INNER JOIN departamentos d
        ON d.id = m.departamento_id
    ORDER BY d.nombre, m.nombre
";

$municipios = $pdo->query($sqlMunicipios)->fetchAll();

// ==========================================
// VARIABLES DEL FORMULARIO
// ==========================================

$errores = [];

$form = [
    'titulo' => '',
    'municipio_id' => '',
    'precio' => '',
    'area_m2' => '',
    'tipo_uso' => '',
    'acceso' => '',
    'servicios' => '',
    'topografia' => '',
    'uso_suelo' => '',
    'descripcion' => '',
    'ideal_para' => '',
    'latitud' => '',
    'longitud' => '',
    'estado_comercial' => 'disponible'
];

// ==========================================
// PROCESAR FORMULARIO
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $form['titulo'] = is_string($_POST['titulo'] ?? null)
        ? trim($_POST['titulo']) : '';

    $form['municipio_id'] = is_string($_POST['municipio_id'] ?? null)
        ? trim($_POST['municipio_id']) : '';

    $form['precio'] = is_string($_POST['precio'] ?? null)
        ? trim($_POST['precio']) : '';

    $form['area_m2'] = is_string($_POST['area_m2'] ?? null)
        ? trim($_POST['area_m2']) : '';

    $camposTexto = [
        'tipo_uso',
        'acceso',
        'servicios',
        'topografia',
        'uso_suelo',
        'descripcion',
        'ideal_para',
        'latitud',
        'longitud',
        'estado_comercial'
    ];

    foreach ($camposTexto as $campo) {
        $form[$campo] = is_string($_POST[$campo] ?? null)
            ? trim($_POST[$campo]) : '';
    }

    // Validar token CSRF
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['terreno_csrf'], $token)
    ) {
        $errores[] = 'La solicitud no es válida. Recarga la página.';
    }

    // Validar título
    if (
        $form['titulo'] === '' ||
        strlen($form['titulo']) > 150
    ) {
        $errores[] = 'El título es obligatorio y no debe superar 150 caracteres.';
    }

    // Validar municipio
    $municipioId = filter_var(
        $form['municipio_id'],
        FILTER_VALIDATE_INT
    );

    if (!$municipioId || $municipioId < 1) {
        $errores[] = 'Selecciona un municipio válido.';
    }

    // Validar precio
    if (
        !is_numeric($form['precio']) ||
        (float)$form['precio'] < 0
    ) {
        $errores[] = 'Ingresa un precio válido.';
    }

    // Validar área
    if (
        !is_numeric($form['area_m2']) ||
        (float)$form['area_m2'] <= 0
    ) {
        $errores[] = 'El área debe ser mayor que cero.';
    }

    // Validar estado comercial
    $estadosPermitidos = [
        'disponible',
        'reservado',
        'vendido'
    ];

    if (!in_array($form['estado_comercial'], $estadosPermitidos, true)) {
        $errores[] = 'Selecciona un estado comercial válido.';
    }

    // Validar ubicación geográfica opcional
    if (
        ($form['latitud'] === '') !==
        ($form['longitud'] === '')
    ) {
        $errores[] = 'Debes ingresar ambas coordenadas o dejar ambas vacías.';
    }

    if ($form['latitud'] !== '' && $form['longitud'] !== '') {

        if (
            !is_numeric($form['latitud']) ||
            (float)$form['latitud'] < -90 ||
            (float)$form['latitud'] > 90 ||
            !is_numeric($form['longitud']) ||
            (float)$form['longitud'] < -180 ||
            (float)$form['longitud'] > 180
        ) {
            $errores[] = 'Las coordenadas geográficas no son válidas.';
        }
    }

    // Comprobar que el municipio exista
    if ($municipioId && $municipioId > 0) {

        $consultaMunicipio = $pdo->prepare("
            SELECT COUNT(*)
            FROM municipios
            WHERE id = :id
        ");

        $consultaMunicipio->execute([
            'id' => $municipioId
        ]);

        if ((int)$consultaMunicipio->fetchColumn() === 0) {
            $errores[] = 'El municipio seleccionado no existe.';
        }
    }

    // ======================================
    // INSERTAR PROPIEDAD EN MYSQL
    // ======================================

    if (empty($errores)) {

        $usosIdeales = array_filter(
            array_map('trim', explode(',', $form['ideal_para'])),
            fn($uso) => $uso !== ''
        );

        $idealParaJson = json_encode(
            array_values($usosIdeales),
            JSON_UNESCAPED_UNICODE
        );

        try {

            $sqlInsertar = "
                INSERT INTO terrenos (
                    municipio_id,
                    titulo,
                    precio,
                    area_m2,
                    tipo_uso,
                    acceso,
                    servicios,
                    topografia,
                    uso_suelo,
                    descripcion,
                    ideal_para,
                    latitud,
                    longitud,
                    estado_comercial,
                    publicado,
                    destacado
                )
                VALUES (
                    :municipio_id,
                    :titulo,
                    :precio,
                    :area_m2,
                    :tipo_uso,
                    :acceso,
                    :servicios,
                    :topografia,
                    :uso_suelo,
                    :descripcion,
                    :ideal_para,
                    :latitud,
                    :longitud,
                    :estado_comercial,
                    :publicado,
                    :destacado
                )
            ";

            $stmt = $pdo->prepare($sqlInsertar);

            $stmt->execute([

                'municipio_id' => $municipioId,
                'titulo' => $form['titulo'],
                'precio' => $form['precio'],
                'area_m2' => $form['area_m2'],

                'tipo_uso' => $form['tipo_uso'] ?: null,
                'acceso' => $form['acceso'] ?: null,
                'servicios' => $form['servicios'] ?: null,
                'topografia' => $form['topografia'] ?: null,
                'uso_suelo' => $form['uso_suelo'] ?: null,

                'descripcion' => $form['descripcion'] ?: null,
                'ideal_para' => $idealParaJson,

                'latitud' => $form['latitud'] !== ''
                    ? $form['latitud'] : null,

                'longitud' => $form['longitud'] !== ''
                    ? $form['longitud'] : null,

                'estado_comercial' => $form['estado_comercial'],

                // Solo el administrador puede publicar o destacar.
                'publicado' => ($esAdministrador && isset($_POST['publicado'])) ? 1 : 0,

                // Una propiedad destacada siempre debe estar publicada.
                'destacado' => (
                    $esAdministrador &&
                    isset($_POST['publicado']) &&
                    isset($_POST['destacado'])
                ) ? 1 : 0

            ]);

            // Obtener el ID dla propiedad recién registrada
            $idNuevoTerreno = (int)$pdo->lastInsertId();

            // Ir directamente a administrar sus fotografías
            header('Location: fotografias.php?id=' . $idNuevoTerreno . '&creado=1');
            exit;

        } catch (PDOException $e) {

            error_log('Error al registrar propiedad: ' . $e->getMessage());

            $errores[] = 'No fue posible registrar la propiedad. Revisa los datos e inténtalo nuevamente.';

        }
    }
}

$registroExitoso = isset($_GET['creado']) && $_GET['creado'] === '1';

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Registrar propiedad | CJINVERSIONES</title>

    <link rel="stylesheet" href="../../assets/css/admin.css">

    <!-- Leaflet: estilos del mapa -->
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
        crossorigin=""
    >

    <!-- Leaflet: funcionamiento del mapa -->
    <script
        src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
        crossorigin=""
    ></script>

    <?php require __DIR__ . '/../includes/favicon.php'; ?>

</head>

<body class="admin-body">

    <main class="admin-main admin-formulario-pagina">

        <header class="admin-header">

            <div>
                <p class="admin-header-etiqueta">
                    GESTIÓN DE PROPIEDADES
                </p>

                <h1>Registrar propiedad</h1>
            </div>

            <div class="admin-usuario">

                <strong>
                    <?= htmlspecialchars(
                        $_SESSION['admin_nombre'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </strong>

            </div>

        </header>

        <section class="admin-formulario-contenedor">

            <div class="admin-formulario-encabezado">

                <h2>Información de la propiedad</h2>

                <p>
                    Completa los datos de la propiedad que deseas registrar.
                </p>

            </div>

            <?php if ($registroExitoso): ?>

                <div class="admin-mensaje-exito">
                    ¡La propiedad se registró correctamente!
                    Ahora puedes administrar sus fotografías.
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

            <form method="POST" action="crear.php">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['terreno_csrf'], ENT_QUOTES, 'UTF-8') ?>"
                >

                <!-- INFORMACIÓN GENERAL -->

                <div class="admin-form-seccion">

                    <h3>Información general</h3>

                    <div class="admin-form-grid">

                        <div class="admin-form-grupo admin-form-completo">

                            <label for="titulo">Nombre de la propiedad *</label>

                            <input
                                type="text"
                                id="titulo"
                                name="titulo"
                                maxlength="150"
                                value="<?= htmlspecialchars($form['titulo'], ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="Ej. Propiedad residencial en Cuilapa"
                                required
                            >

                        </div>

                        <div class="admin-form-grupo">

                            <label for="precio">Precio de venta (Q) *</label>

                            <input
                                type="number"
                                id="precio"
                                name="precio"
                                min="0"
                                step="0.01"
                                value="<?= htmlspecialchars($form['precio'], ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >

                        </div>

                        <div class="admin-form-grupo">

                            <label for="area_m2">Área en metros cuadrados *</label>

                            <input
                                type="number"
                                id="area_m2"
                                name="area_m2"
                                min="0.01"
                                step="0.01"
                                value="<?= htmlspecialchars($form['area_m2'], ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >

                        </div>

                        <div class="admin-form-grupo admin-form-completo">

                            <label for="municipio_id">Municipio *</label>

                            <select id="municipio_id" name="municipio_id" required>

                                <option value="">Seleccionar municipio</option>

                                <?php foreach ($municipios as $municipio): ?>

                                    <option
                                        value="<?= (int)$municipio['id'] ?>"
                                        data-latitud="<?= htmlspecialchars((string)($municipio['latitud_centro'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                        data-longitud="<?= htmlspecialchars((string)($municipio['longitud_centro'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $form['municipio_id'] == $municipio['id'] ? 'selected' : '' ?>
                                    >

                                        <?= htmlspecialchars(
                                            $municipio['municipio'] . ', ' . $municipio['departamento'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <!-- MAPA INTERACTIVO -->
                            <div class="admin-form-grupo admin-form-completo">

                                <label>
                                    Ubicación exacta de la propiedad
                                </label>

                                <p class="admin-mapa-instruccion">
                                    Selecciona un municipio y luego haz clic en el mapa
                                    para indicar dónde se encuentra la propiedad.
                                </p>

                                <div id="mapa-terreno"></div>

                                <p id="mapa-coordenadas-estado" class="admin-mapa-estado">
                                    Primero selecciona un municipio para localizar la zona.
                                </p>

                            </div>

                            <?php if (empty($municipios)): ?>

                                <small>
                                    Todavía no hay municipios registrados.
                                </small>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>


                <!-- CARACTERÍSTICAS -->

                <div class="admin-form-seccion">

                    <h3>Características de la propiedad</h3>

                    <div class="admin-form-grid">

                        <div class="admin-form-grupo">

                            <label for="tipo_uso">Tipo de uso</label>

                            <input
                                type="text"
                                id="tipo_uso"
                                name="tipo_uso"
                                maxlength="100"
                                value="<?= htmlspecialchars($form['tipo_uso'], ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="Ej. Residencial"
                            >

                        </div>

                        <div class="admin-form-grupo">

                            <label for="acceso">Acceso vehicular</label>

                            <input
                                type="text"
                                id="acceso"
                                name="acceso"
                                maxlength="150"
                                value="<?= htmlspecialchars($form['acceso'], ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="Ej. Calle asfaltada"
                            >

                        </div>

                        <div class="admin-form-grupo">

                            <label for="topografia">Topografía</label>

                            <input
                                type="text"
                                id="topografia"
                                name="topografia"
                                maxlength="100"
                                value="<?= htmlspecialchars($form['topografia'], ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="Ej. Plana"
                            >

                        </div>

                        <div class="admin-form-grupo">

                            <label for="uso_suelo">Uso de suelo</label>

                            <input
                                type="text"
                                id="uso_suelo"
                                name="uso_suelo"
                                maxlength="100"
                                value="<?= htmlspecialchars($form['uso_suelo'], ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="Ej. Residencial"
                            >

                        </div>

                        <div class="admin-form-grupo admin-form-completo">

                            <label for="servicios">Servicios disponibles</label>

                            <textarea
                                id="servicios"
                                name="servicios"
                                rows="3"
                                placeholder="Ej. Agua potable, energía eléctrica y drenajes"
                            ><?= htmlspecialchars($form['servicios'], ENT_QUOTES, 'UTF-8') ?></textarea>

                        </div>

                        <div class="admin-form-grupo admin-form-completo">

                            <label for="descripcion">Descripción de la propiedad</label>

                            <textarea
                                id="descripcion"
                                name="descripcion"
                                rows="5"
                                placeholder="Describe las características y ventajas de la propiedad..."
                            ><?= htmlspecialchars($form['descripcion'], ENT_QUOTES, 'UTF-8') ?></textarea>

                        </div>

                        <div class="admin-form-grupo admin-form-completo">

                            <label for="ideal_para">Ideal para</label>

                            <input
                                type="text"
                                id="ideal_para"
                                name="ideal_para"
                                value="<?= htmlspecialchars($form['ideal_para'], ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="Ej. Vivienda, inversión, comercio"
                            >

                            <small>
                                Separa cada opción utilizando una coma.
                            </small>

                        </div>

                    </div>

                </div>


                <!-- COORDENADAS -->

                <div class="admin-form-seccion">

                    <h3>Ubicación geográfica (opcional)</h3>

                    <div class="admin-form-grid">

                        <div class="admin-form-grupo">

                            <label for="latitud">Latitud</label>

                            <input
                                type="number"
                                id="latitud"
                                name="latitud"
                                step="any"
                                value="<?= htmlspecialchars($form['latitud'], ENT_QUOTES, 'UTF-8') ?>"
                            >

                        </div>

                        <div class="admin-form-grupo">

                            <label for="longitud">Longitud</label>

                            <input
                                type="number"
                                id="longitud"
                                name="longitud"
                                step="any"
                                value="<?= htmlspecialchars($form['longitud'], ENT_QUOTES, 'UTF-8') ?>"
                            >

                        </div>

                    </div>

                </div>


                <!-- PUBLICACIÓN Y ESTADO -->

                <div class="admin-form-seccion">

                    <h3>Estado y publicación</h3>

                    <div class="admin-form-grid">

                        <div class="admin-form-grupo">

                            <label for="estado_comercial">Estado comercial</label>

                            <select
                                id="estado_comercial"
                                name="estado_comercial"
                            >

                                <option value="disponible"
                                    <?= $form['estado_comercial'] === 'disponible' ? 'selected' : '' ?>>
                                    Disponible
                                </option>

                                <option value="reservado"
                                    <?= $form['estado_comercial'] === 'reservado' ? 'selected' : '' ?>>
                                    Reservado
                                </option>

                                <option value="vendido"
                                    <?= $form['estado_comercial'] === 'vendido' ? 'selected' : '' ?>>
                                    Vendido
                                </option>

                            </select>

                        </div>

                        <?php if ($esAdministrador): ?>
                            <div class="admin-form-grupo admin-form-completo">
                                <label class="admin-checkbox-opcion">
                                    <input type="checkbox" name="publicado" value="1"
                                        <?= isset($_POST['publicado']) ? 'checked' : '' ?>
                                    >
                                    <span>Publicar esta propiedad en el catálogo</span>
                                </label>

                                <label class="admin-checkbox-opcion">
                                    <input type="checkbox" name="destacado" value="1"
                                        <?= isset($_POST['destacado']) ? 'checked' : '' ?>
                                    >
                                    <span>Mostrar esta propiedad en destacados</span>
                                </label>

                                <small>Las propiedades destacadas deben estar publicadas para aparecer en Inicio.</small>
                            </div>
                        <?php endif; ?>

                    </div>

                </div>


                <!-- BOTONES -->

                <div class="admin-formulario-acciones">

                    <a href="index.php" class="admin-btn-secundario">
                        Cancelar
                    </a>

                    <button type="submit" class="admin-btn-principal">
                        Guardar propiedad
                    </button>

                </div>

            </form>

        </section>

    </main>


<script>
// ==========================================
// MAPA INTERACTIVO - CJINVERSIONES
// ==========================================

document.addEventListener('DOMContentLoaded', () => {

    const selectorMunicipio = document.getElementById('municipio_id');
    const campoLatitud = document.getElementById('latitud');
    const campoLongitud = document.getElementById('longitud');
    const estadoMapa = document.getElementById('mapa-coordenadas-estado');

    if (
        !selectorMunicipio ||
        !campoLatitud ||
        !campoLongitud ||
        !document.getElementById('mapa-terreno') ||
        typeof L === 'undefined'
    ) {
        console.error('No se pudieron iniciar los elementos del mapa.');
        return;
    }

    // Configuración inicial: Guatemala
    const mapa = L.map('mapa-terreno').setView(
        [14.5, -90.5],
        7
    );

    // Proveedor cartográfico para desarrollo local.
    // En producción cambiaremos esta URL por la del proveedor contratado.
    L.tileLayer(
        'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }
    ).addTo(mapa);

    let marcador = null;

    // Actualizar el mensaje de estado
    function actualizarEstado(mensaje) {
        estadoMapa.textContent = mensaje;
    }

    // Obtener las coordenadas del municipio seleccionado
    function obtenerCentroMunicipio() {

        const opcion = selectorMunicipio.selectedOptions[0];

        if (!opcion || !opcion.value) {
            return null;
        }

        const latitud = Number(opcion.dataset.latitud);
        const longitud = Number(opcion.dataset.longitud);

        if (
            !Number.isFinite(latitud) ||
            !Number.isFinite(longitud) ||
            Math.abs(latitud) > 90 ||
            Math.abs(longitud) > 180
        ) {
            return null;
        }

        return [latitud, longitud];
    }

    // Mostrar y actualizar el marcador
    function colocarMarcador(latitud, longitud) {

        const coordenadas = [latitud, longitud];

        if (!marcador) {

            marcador = L.marker(coordenadas, {
                draggable: true
            }).addTo(mapa);

            // Permitir mover el marcador
            marcador.on('dragend', function () {

                const posicion = marcador.getLatLng();

                colocarMarcador(posicion.lat, posicion.lng);

            });

        } else {

            marcador.setLatLng(coordenadas);

        }

        // Guardar las coordenadas en el formulario
        campoLatitud.value = latitud.toFixed(7);
        campoLongitud.value = longitud.toFixed(7);

        actualizarEstado(
            `Ubicación seleccionada: ${latitud.toFixed(7)}, ${longitud.toFixed(7)}. Puedes arrastrar el marcador para ajustar su posición.`
        );

    }

    // Eliminar el marcador y sus coordenadas
    function limpiarUbicacion() {

        if (marcador) {
            mapa.removeLayer(marcador);
            marcador = null;
        }

        campoLatitud.value = '';
        campoLongitud.value = '';

    }

    // Seleccionar municipio
    selectorMunicipio.addEventListener('change', function () {

        limpiarUbicacion();

        const centro = obtenerCentroMunicipio();

        if (centro) {

            mapa.setView(centro, 15);

            actualizarEstado(
                'Municipio localizado. Haz clic en el mapa para seleccionar la propiedad.'
            );

        } else {

            mapa.setView([14.5, -90.5], 7);

            actualizarEstado(
                'No hay coordenadas de referencia para este municipio.'
            );

        }

    });

    // Seleccionar ubicación mediante un clic
    mapa.on('click', function (evento) {

        if (!selectorMunicipio.value) {

            actualizarEstado(
                'Primero debes seleccionar un municipio.'
            );

            return;
        }

        colocarMarcador(
            evento.latlng.lat,
            evento.latlng.lng
        );

    });

    // Recuperar ubicación si el formulario se recarga por errores
    const latitudGuardada = Number(campoLatitud.value);
    const longitudGuardada = Number(campoLongitud.value);

    if (
        campoLatitud.value !== '' &&
        campoLongitud.value !== '' &&
        Number.isFinite(latitudGuardada) &&
        Number.isFinite(longitudGuardada)
    ) {

        mapa.setView(
            [latitudGuardada, longitudGuardada],
            17
        );

        colocarMarcador(
            latitudGuardada,
            longitudGuardada
        );

    } else {

        const centro = obtenerCentroMunicipio();

        if (centro) {

            mapa.setView(centro, 15);

            actualizarEstado(
                'Municipio localizado. Haz clic en el mapa para seleccionar la propiedad.'
            );

        } else {

            actualizarEstado(
                'Selecciona un municipio para localizar la zona.'
            );

        }

    }

    // Corregir dimensiones iniciales del mapa
    requestAnimationFrame(() => {
        mapa.invalidateSize();
    });

});
</script>

</body>

</html>
