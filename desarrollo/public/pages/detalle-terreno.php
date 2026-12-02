
<?php

// Asegurar la disponibilidad de los datos de contacto
if (!isset($contactoEmpresa)) {
    $contactoEmpresa = require __DIR__ . '/../includes/configuracion-contacto.php';
}

// Identificador del terreno recibido por la URL
$idTerreno = $_GET['id'] ?? null;


// Datos provisionales de los terrenos
$terrenos = [

    // TERRENO 1 - CUILAPA
    1 => [
        'nombre' => 'Terreno en Cuilapa',
        'ubicacion' => 'Cuilapa, Santa Rosa',
        'precio' => 350000,
        'area' => 1200,
        'imagen' => 'Tcuilapa.jpg',
        'galeria'=> ['Tcuilapa.jpg'],
        'estado' => 'Disponible'
    ],

    // TERRENO 2 - ORATORIO
    2 => [
        'nombre' => 'Terreno en Oratorio',
        'ubicacion' => 'Oratorio, Santa Rosa',
        'precio' => 250000,
        'area' => 900,
        'imagen' => 'Toratorio.jpg',
        'galeria' => [
            'Toratorio.jpg',
            'Tcuilapa.jpg',
            'Toratorio2.jpg',
            'Tcuilapa2.jpg',
            'Toratorio3.jpg',
            'Tcuilapa3.jpg'
            ],
        'estado' => 'Disponible'
    ],

    // TERRENO 3 - CUILAPA
    3 => [
        'nombre' => 'Terreno en Cuilapa',
        'ubicacion' => 'Cuilapa, Santa Rosa',
        'precio' => 120000,
        'area' => 950,
        'imagen' => 'Tcuilapa2.jpg',
        'galeria'=> ['Tcuilapa2.jpg'],
        'estado' => 'Disponible'
    ],

    // TERRENO 4 - ORATORIO
    4 => [
        'nombre' => 'Terreno en Oratorio',
        'ubicacion' => 'Oratorio, Santa Rosa',
        'precio' => 250000,
        'area' => 1000,
        'imagen' => 'Toratorio2.jpg',
        'galeria'=> ['Toratorio2.jpg'],
        'estado' => 'Disponible'
    ],

    // TERRENO 5 - CUILAPA
    5 => [
        'nombre' => 'Terreno en Cuilapa',
        'ubicacion' => 'Cuilapa, Santa Rosa',
        'precio' => 100000,
        'area' => 875,
        'imagen' => 'Tcuilapa3.jpg',
        'galeria'=> ['Tcuilapa3.jpg'],
        'estado' => 'Disponible'
    ],

    // TERRENO 6 - ORATORIO
    6 => [
        'nombre' => 'Terreno en Oratorio',
        'ubicacion' => 'Oratorio, Santa Rosa',
        'precio' => 325000,
        'area' => 1200,
        'imagen' => 'Toratorio3.jpg',
        'galeria'=> ['Toratorio3.jpg'],
        'estado' => 'Disponible'
    ]

];


// Buscar el terreno solicitado
$terreno = $terrenos[$idTerreno] ?? null;

// Verificar si existe
if (!$terreno) {
    http_response_code(404);
    exit('Terreno no encontrado');
}


// Información adicional del terreno
// Estos valores se completarán con los datos oficiales.

$terreno += [

    'tipo_uso' => 'Por confirmar',

    'acceso' => 'Por confirmar',

    'servicios' => 'Por confirmar',

    'topografia' => 'Por confirmar',

    'uso_suelo' => 'Por confirmar',

    'descripcion' => 'Información descriptiva pendiente de confirmar.',

    'ideal_para' => [
        'Información por confirmar'
    ]

];

// Preparar las fotografías del terreno
$fotosTerreno = !empty($terreno['galeria'])
    ? array_values($terreno['galeria'])
    : [$terreno['imagen']];

// Índice inicial de la fotografía
$fotoInicial = 0;


?>
<main class="detalle-terreno">

    <!-- HERO DEL CARRUSEL -->
<section class="detalle-hero">

    <!-- Fotografía activa -->
    <img
        id="fotoHero"
        src="assets/img/terrenos/<?= htmlspecialchars($fotosTerreno[$fotoInicial]) ?>"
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
            Terreno en venta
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
                    <small>Área del terreno</small>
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
        <a href="index.php?pagina=terrenos">Terrenos</a>
        <span>›</span>
        <span><?= htmlspecialchars($terreno['nombre']) ?></span>
    </div>

    <!-- DISTRIBUCIÓN PRINCIPAL -->
<div class="detalle-contenido-layout">

    <!-- COLUMNA IZQUIERDA -->
    <div class="detalle-contenido-principal">

    <!-- CARACTERISTICAS DEL TERRENO -->
    <section class="detalle-informacion" id="caracteristicas-terreno">

        <h2>Características del terreno</h2>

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

    <!-- DESCRIPCIÓN DEL TERRENO -->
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
                src="assets/img/terrenos/<?= htmlspecialchars($fotosTerreno[$fotoInicial]) ?>"
                alt="<?= htmlspecialchars($terreno['nombre']) ?>"
            >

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
                <?= $fotoInicial + 1 ?> / <?= count($fotosTerreno) ?>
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
            src="https://www.google.com/maps?q=<?= rawurlencode($terreno['ubicacion']) ?>&output=embed"
            width="100%"
            height="220"
            style="border:0;"
            loading="lazy"
            allowfullscreen>
        </iframe>

    </div>

    <a
        href="https://www.google.com/maps/search/?api=1&query=<?= rawurlencode($terreno['ubicacion']) ?>"
        target="_blank"
        rel="noopener noreferrer"
        class="detalle-mapa-enlace">

        Ver en Google Maps →

    </a>

</section>


<!-- TARJETA DE CONTACTO -->
<section class="detalle-sidebar-card detalle-contacto-card">

    <h2>¿Te interesa este terreno?</h2>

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

        <h2>Terrenos relacionados</h2>

    </div>

    <div class="terrenos-relacionados-grid">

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
                            src="assets/img/terrenos/<?= htmlspecialchars($terrenoRelacionado['imagen'], ENT_QUOTES, 'UTF-8') ?>"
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

    </div>

</section>


<!-- DATOS DEL CARRUSEL PARA JAVASCRIPT -->
<script type="application/json" id="datos-fotos-terreno">
<?= json_encode(
    $fotosTerreno,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
) ?>
</script>


</main>
