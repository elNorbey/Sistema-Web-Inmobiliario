<?php

// Configuración de contacto
if (!isset($contactoEmpresa)) {
    $contactoEmpresa = require __DIR__ . '/../includes/configuracion-contacto.php';
}

// Conexión a MySQL
require_once __DIR__ . '/../../config/conexion.php';

// Obtener el ID del terreno
$idTerreno = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$idTerreno || $idTerreno < 1) {
    http_response_code(404);
    exit('Propiedad no encontrada');
}

// Consultar el terreno solicitado
$sqlTerreno = "
    SELECT
        t.id,
        t.municipio_id,
        t.titulo AS nombre,
        CONCAT(m.nombre, ', ', d.nombre) AS ubicacion,
        t.precio,
        t.area_m2 AS area,
        t.latitud,
        t.longitud,
        t.tipo_uso,
        t.acceso,
        t.servicios,
        t.topografia,
        t.uso_suelo,
        t.descripcion,
        t.ideal_para,
        t.estado_comercial AS estado

    FROM terrenos t

    INNER JOIN municipios m
        ON m.id = t.municipio_id

    INNER JOIN departamentos d
        ON d.id = m.departamento_id

    WHERE t.id = :id
      AND t.publicado = 1

    LIMIT 1
";

$stmtTerreno = $pdo->prepare($sqlTerreno);
$stmtTerreno->execute(['id' => $idTerreno]);

$terreno = $stmtTerreno->fetch();

if (!$terreno) {
    http_response_code(404);
    exit('Propiedad no encontrada');
}

    // ==========================================
    // PREPARAR UBICACIÓN DEL MAPA
    // ==========================================

    $tieneCoordenadas =
        $terreno['latitud'] !== null &&
        $terreno['longitud'] !== null;

    $ubicacionMapa = $tieneCoordenadas
        ? $terreno['latitud'] . ',' . $terreno['longitud']
        : $terreno['ubicacion'];

// Valores provisionales para características pendientes
$camposPendientes = [
    'tipo_uso',
    'acceso',
    'servicios',
    'topografia',
    'uso_suelo',
    'descripcion'
];

foreach ($camposPendientes as $campo) {
    if (empty($terreno[$campo])) {
        $terreno[$campo] = 'Por confirmar';
    }
}

// Recuperar los usos ideales almacenados como JSON
$usosIdeales = json_decode($terreno['ideal_para'] ?? '', true);

$terreno['ideal_para'] = (
    is_array($usosIdeales) && !empty($usosIdeales)
)
    ? $usosIdeales
    : ['Información por confirmar'];


// Imagen de reemplazo cuando no existen fotografías
$imagenSinFoto = 'data:image/svg+xml,' . rawurlencode(
    '<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="800">
        <rect width="1200" height="800" fill="#eef1ec"/>
        <text x="600" y="400"
              text-anchor="middle"
              font-family="Arial"
              font-size="38"
              fill="#52665b">
            Fotografía no disponible
        </text>
    </svg>'
);


// Consultar fotografías del terreno
$sqlFotos = "
    SELECT ruta_imagen
    FROM fotos_terreno
    WHERE terreno_id = :id
    ORDER BY es_portada DESC, orden ASC, id ASC
";

$stmtFotos = $pdo->prepare($sqlFotos);
$stmtFotos->execute(['id' => $idTerreno]);

$fotosTerreno = array_column(
    $stmtFotos->fetchAll(),
    'ruta_imagen'
);

// ==========================================
// CONSULTAR VIDEO DEL TERRENO
// ==========================================

$sqlVideo = "
    SELECT ruta_archivo
    FROM videos_terreno
    WHERE terreno_id = :id
    LIMIT 1
";

$stmtVideo = $pdo->prepare($sqlVideo);
$stmtVideo->execute(['id' => $idTerreno]);

$videoTerreno = $stmtVideo->fetchColumn();

// ==========================================
// CONSTRUIR LISTA MULTIMEDIA DE LA GALERÍA
// ==========================================

$elementosGaleria = [];

// El video siempre ocupa la primera posición.
if ($videoTerreno) {
    $elementosGaleria[] = [
        'tipo' => 'video',
        'ruta' => $videoTerreno
    ];
}

// Después agregamos las fotografías.
foreach ($fotosTerreno as $foto) {
    $elementosGaleria[] = [
        'tipo' => 'imagen',
        'ruta' => $foto
    ];
}

// Si no hay fotografías ni video, mostramos el reemplazo.
if (empty($elementosGaleria)) {
    $elementosGaleria[] = [
        'tipo' => 'imagen',
        'ruta' => $imagenSinFoto
    ];
}


// Si no tiene fotografías, utilizar una imagen de reemplazo
if (empty($fotosTerreno)) {
    $fotosTerreno = [$imagenSinFoto];
}

$fotoInicial = 0;


// Consultar terrenos relacionados
$sqlRelacionados = "
    SELECT
        t.id,
        t.titulo AS nombre,
        CONCAT(m.nombre, ', ', d.nombre) AS ubicacion,
        t.precio,
        t.area_m2 AS area,

        COALESCE(
            (
                SELECT f.ruta_imagen
                FROM fotos_terreno f
                WHERE f.terreno_id = t.id
                ORDER BY f.es_portada DESC, f.orden ASC, f.id ASC
                LIMIT 1
            ),
            :imagen_fallback
        ) AS imagen

    FROM terrenos t

    INNER JOIN municipios m
        ON m.id = t.municipio_id

    INNER JOIN departamentos d
        ON d.id = m.departamento_id

    WHERE t.publicado = 1
        AND t.id <> :id_terreno
        AND t.municipio_id = :municipio_id

    ORDER BY t.fecha_creacion DESC, t.id DESC
    LIMIT 3
";

$stmtRelacionados = $pdo->prepare($sqlRelacionados);

$stmtRelacionados->execute([
    'imagen_fallback' => $imagenSinFoto,
    'id_terreno' => $idTerreno,
    'municipio_id' => (int)$terreno['municipio_id']
]);

// Indexar los relacionados por su ID
$terrenos = [];

while ($relacionado = $stmtRelacionados->fetch()) {
    $terrenos[$relacionado['id']] = $relacionado;
}

?>

<main class="detalle-terreno">

    <!-- HERO DEL CARRUSEL -->
<section class="detalle-hero">

    <!-- Fotografía activa -->
    <img
        id="fotoHero"
        src="<?= htmlspecialchars($fotosTerreno[$fotoInicial], ENT_QUOTES, 'UTF-8') ?>"
        alt="<?= htmlspecialchars($terreno['nombre']) ?>"
        class="detalle-hero-imagen"
    >

    <div class="detalle-hero-overlay"></div>

    <!-- Controles del carrusel -->
    <?php if (count($fotosTerreno) > 1): ?>

        <button
            type="button"
            class="carrusel-flecha carrusel-anterior"
            data-accion="anterior"
            aria-label="Fotografía anterior">
            ‹
        </button>

        <button
            type="button"
            class="carrusel-flecha carrusel-siguiente"
            data-accion="siguiente"
            aria-label="Fotografía siguiente">
            ›
        </button>

        <!-- Indicadores -->
        <div class="carrusel-indicadores" id="heroIndicadores">

            <?php foreach ($fotosTerreno as $indice => $foto): ?>

                <button
                    type="button"
                    class="carrusel-indicador <?= $indice === $fotoInicial ? 'activo' : '' ?>"
                    data-foto-indice="<?= $indice ?>"
                    aria-label="Ver fotografía <?= $indice + 1 ?>">
                </button>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

    <!-- Tarjeta de información -->
    <div class="detalle-hero-tarjeta">

        <span class="detalle-hero-etiqueta">
            Propiedad en venta
        </span>

        <h1>
            <?= htmlspecialchars($terreno['nombre']) ?>
        </h1>

        <p class="detalle-hero-ubicacion">
            <span>📍</span>
            <?= htmlspecialchars($terreno['ubicacion']) ?>
        </p>

        <h2 class="detalle-hero-precio">
            Q <?= number_format($terreno['precio']) ?>
        </h2>

        <div class="detalle-hero-datos">

            <div class="detalle-hero-dato">
                <span class="detalle-hero-icono">□</span>

                <div>
                    <strong>
                        <?= number_format($terreno['area']) ?> m²
                    </strong>
                    <small>Área de la propiedad</small>
                </div>
            </div>

            <div class="detalle-hero-dato">
                <span class="detalle-hero-icono">♧</span>

                <div>
                    <strong>
                        <?= htmlspecialchars($terreno['tipo_uso']) ?>
                    </strong>
                    <small>Tipo de uso</small>
                </div>
            </div>

        </div>

        <a href="#caracteristicas-terreno" class="detalle-hero-boton">
            <span>◎</span>
            Ver detalles
        </a>

    </div>

</section>

   
    <!-- MIGAS DE PAN -->
    <div class="detalle-breadcrumb">
        <a href="index.php">⌂ Inicio</a>
        <span>›</span>
        <a href="index.php?pagina=terrenos">Propiedades</a>
        <span>›</span>
        <span><?= htmlspecialchars($terreno['nombre']) ?></span>
    </div>

    <!-- DISTRIBUCIÓN PRINCIPAL -->
<div class="detalle-contenido-layout">

    <!-- COLUMNA IZQUIERDA -->
    <div class="detalle-contenido-principal">

    <!-- CARACTERISTICAS DE LA PROPIEDAD -->
    <section class="detalle-informacion" id="caracteristicas-terreno">

        <h2>Características de la propiedad</h2>

        <div class="detalle-caracteristicas">

            <article class="detalle-caracteristica">
                <span class="caracteristica-icono">□</span>
                <strong><?= number_format($terreno['area']) ?> m²</strong>
                <small>Área total</small>
            </article>

            <article class="detalle-caracteristica">
                <span class="caracteristica-icono">⌁</span>
                <strong><?= htmlspecialchars($terreno['acceso']) ?></strong>
                <small>Acceso vehicular</small>
            </article>

            <article class="detalle-caracteristica">
                <span class="caracteristica-icono">ϟ</span>
                <strong><?= htmlspecialchars($terreno['servicios']) ?></strong>
                <small>Servicios</small>
            </article>

            <article class="detalle-caracteristica">
                <span class="caracteristica-icono">⌃</span>
                <strong><?= htmlspecialchars($terreno['topografia']) ?></strong>
                <small>Topografía</small>
            </article>

            <article class="detalle-caracteristica">
                <span class="caracteristica-icono">♧</span>
                <strong><?= htmlspecialchars($terreno['uso_suelo']) ?></strong>
                <small>Uso de suelo</small>
            </article>

        </div>

    </section>

    <!-- DESCRIPCIÓN DE LA PROPIEDAD -->
    <section class="detalle-descripcion">

        <div class="detalle-descripcion-texto">

            <h2>Descripción</h2>

            <p>
                <?= htmlspecialchars($terreno['descripcion']) ?>
            </p>

        </div>

        <aside class="detalle-ideal">

            <h3>♧ Ideal para:</h3>

            <ul>

                <?php foreach ($terreno['ideal_para'] as $uso): ?>

                    <li>
                        <span>✓</span>
                        <?= htmlspecialchars($uso) ?>
                    </li>

                <?php endforeach; ?>

            </ul>

        </aside>

    </section>


    <!-- GALERÍA FOTOGRÁFICA SINCRONIZADA -->
<section class="detalle-galeria-seccion">

    <div class="detalle-galeria-encabezado">
        <div>
            <p class="detalle-galeria-etiqueta">
                CONOCE LA PROPIEDAD
            </p>

            <h2>Galería fotográfica</h2>
        </div>
    </div>

    <div class="detalle-galeria-grid">

        <!-- IMAGEN PRINCIPAL -->
        <div class="detalle-galeria-principal">

            <img
    id="fotoGaleria"
    src="<?= htmlspecialchars($fotosTerreno[$fotoInicial], ENT_QUOTES, 'UTF-8') ?>"
    alt="<?= htmlspecialchars($terreno['nombre']) ?>"
>

<video
    id="videoGaleria"
    controls
    preload="metadata"
    playsinline
    hidden
>
    <source id="videoGaleriaSource" src="" type="video/mp4">
    Tu navegador no puede reproducir este video.
</video>

            <!-- Controles de la galería -->
            <button
                type="button"
                class="carrusel-flecha carrusel-anterior"
                data-accion="anterior"
                aria-label="Fotografía anterior">
                ‹
            </button>

            <button
                type="button"
                class="carrusel-flecha carrusel-siguiente"
                data-accion="siguiente"
                aria-label="Fotografía siguiente">
                ›
            </button>

            <span id="galeriaContador" class="galeria-contador">
                1 / <?= count($elementosGaleria) ?>
            </span>

        </div>

        <!-- CUATRO MINIATURAS -->
        <div class="detalle-galeria-miniaturas" id="galeriaMiniaturas">
        </div>

    </div>

</section>

    </div>
    <!-- FIN COLUMNA IZQUIERDA -->

    <!-- COLUMNA DERECHA -->
    <aside class="detalle-sidebar">

<!-- TARJETA DE UBICACIÓN -->
<section class="detalle-sidebar-card">

    <h2>Ubicación</h2>

    <p class="detalle-sidebar-ubicacion">
        <?= htmlspecialchars($terreno['ubicacion']) ?>
    </p>

    <div class="detalle-mapa">

        <iframe
            src="https://www.google.com/maps?q=<?= rawurlencode($ubicacionMapa) ?>&output=embed"
            width="100%"
            height="220"
            style="border:0;"
            loading="lazy"
            allowfullscreen>
        </iframe>

    </div>

    <a
        href="https://www.google.com/maps/search/?api=1&query=<?= rawurlencode($ubicacionMapa) ?>"
        target="_blank"
        rel="noopener noreferrer"
        class="detalle-mapa-enlace">

        Ver en Google Maps →

    </a>

</section>


<!-- TARJETA DE CONTACTO -->
<section class="detalle-sidebar-card detalle-contacto-card">

    <h2>¿Te interesa esta propiedad?</h2>

    <p>
        Comunícate con nuestro equipo para recibir
        información sobre esta propiedad.
    </p>

    
<div class="detalle-contacto-acciones">

    <!-- WHATSAPP -->
    <a
        href="<?= htmlspecialchars(
            $contactoEmpresa['whatsapp_url'] . '?text=' . rawurlencode(
                'Hola, estoy interesado en ' .
                $terreno['nombre'] . ' ubicado en ' .
                $terreno['ubicacion'] .
                '. ¿Podrían brindarme más información?'
            ),
            ENT_QUOTES,
            'UTF-8'
        ) ?>"
        target="_blank"
        rel="noopener noreferrer"
        class="detalle-contacto-boton contacto-whatsapp">

        <span>◉</span>
        Contactar por WhatsApp

    </a>

    <!-- TELÉFONO -->
    <a
        href="<?= htmlspecialchars($contactoEmpresa['telefono_url']) ?>"
        class="detalle-contacto-boton contacto-telefono">

        <span>☎</span>
        Llamar directamente

    </a>

    <!-- CORREO -->
    <a
        href="<?= htmlspecialchars(
            $contactoEmpresa['correo_url'] .
            '?subject=' . rawurlencode('Consulta sobre ' . $terreno['nombre'])
        ) ?>"
        class="detalle-contacto-boton contacto-correo">

        <span>✉</span>
        Enviar correo electrónico

    </a>

</div>


</section>
</aside>
<!-- FIN COLUMNA DERECHA -->

</div>
<!-- FIN DISTRIBUCIÓN PRINCIPAL -->


<!-- TERRENOS RELACIONADOS -->
<section class="terrenos-relacionados">

    <div class="terrenos-relacionados-encabezado">

        <p>DESCUBRE MÁS OPCIONES</p>

        <h2>Propiedades relacionadas</h2>

    </div>

    <div class="terrenos-relacionados-grid">

        <?php if (empty($terrenos)): ?>

            <p class="terrenos-relacionados-vacio">
                No hay más propiedades disponibles en este municipio.
            </p>

        <?php else: ?>

        <?php
        $contadorRelacionados = 0;

        foreach ($terrenos as $idRelacionado => $terrenoRelacionado):

            if ((int)$idRelacionado === (int)$idTerreno) {
                continue;
            }

            if ($contadorRelacionados >= 3) {
                break;
            }

            $contadorRelacionados++;
        ?>

            <article class="terreno-relacionado-card">

                <a href="index.php?pagina=detalle-terreno&id=<?= (int)$idRelacionado ?>">

                    <div class="terreno-relacionado-imagen">

                        <img
                            src="<?= htmlspecialchars($terrenoRelacionado['imagen'], ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= htmlspecialchars($terrenoRelacionado['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                        >

                    </div>

                    <div class="terreno-relacionado-info">

                        <p>
                            <?= htmlspecialchars($terrenoRelacionado['ubicacion'], ENT_QUOTES, 'UTF-8') ?>
                        </p>

                        <h3>
                            <?= htmlspecialchars($terrenoRelacionado['nombre'], ENT_QUOTES, 'UTF-8') ?>
                        </h3>

                        <div class="terreno-relacionado-datos">

                            <span>
                                <?= number_format($terrenoRelacionado['area']) ?> m²
                            </span>

                            <strong>
                                Q <?= number_format($terrenoRelacionado['precio']) ?>
                            </strong>

                        </div>

                        <span class = "terreno-relacionado-boton">
                            ver detalles →
                        </span>

                    </div>

                </a>

            </article>

        <?php endforeach; ?>
        
        <?php endif; ?>

    </div>

</section>


<!-- DATOS DEL CARRUSEL PARA JAVASCRIPT -->
<script type="application/json" id="datos-fotos-terreno">
<?= json_encode(
    $fotosTerreno,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
) ?>
</script>

<script type="application/json" id="datos-multimedia-terreno">
<?= json_encode(
    $elementosGaleria,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
) ?>
</script>


</main>
