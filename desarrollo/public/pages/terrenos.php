
<?php

require_once __DIR__ . '/../../config/conexion.php';

// Obtener las propiedades publicadas
$sqlTerrenos = "
    SELECT
        t.id,
        t.municipio_id,
        t.titulo,
        t.precio,
        t.area_m2,
        t.estado_comercial,
        m.nombre AS municipio,
        d.nombre AS departamento,

        (
            SELECT f.ruta_imagen
            FROM fotos_terreno f
            WHERE f.terreno_id = t.id
            ORDER BY f.es_portada DESC, f.orden ASC, f.id ASC
            LIMIT 1
        ) AS imagen_portada

    FROM terrenos t

    INNER JOIN municipios m
        ON m.id = t.municipio_id

    INNER JOIN departamentos d
        ON d.id = m.departamento_id

    WHERE t.publicado = 1

    ORDER BY t.fecha_creacion DESC, t.id DESC
";

$terrenos = $pdo->query($sqlTerrenos)->fetchAll();

// Obtener los municipios para los filtros
$sqlMunicipios = "
    SELECT id, nombre
    FROM municipios
    ORDER BY nombre ASC
";

$municipios = $pdo->query($sqlMunicipios)->fetchAll();

?>

<!-- Hero de propiedades -->
<section class="terrenos-hero">

    <div class="terrenos-hero-overlay"></div>

    <div class="container">

        <div class="terrenos-hero-contenido">

            <p class="terrenos-hero-etiqueta">
                ENCUENTRA TU PRÓXIMA INVERSIÓN
            </p>

            <h1>
                Propiedades que inspiran
                <span>grandes proyectos</span>
            </h1>

            <p class="terrenos-hero-descripcion">
                Explora nuestras propiedades disponibles y encuentra
                el espacio ideal para construir, invertir y hacer
                realidad tus próximos proyectos.
            </p>

        </div>

    </div>

</section>

<!-- Filtros de propiedades -->
<section class="terrenos-filtros">

    <div class="container">

        <div class="filtros-contenido">

            <div class="filtro-grupo">

                <label for="departamento">
                    Municipio
                </label>

                <select id="departamento">
                    <option value="">Todos</option>

                    <?php foreach ($municipios as $municipio): ?>

                        <option value="<?= htmlspecialchars(strtolower($municipio['nombre']), ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($municipio['nombre'], ENT_QUOTES, 'UTF-8') ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="filtro-grupo">

                <label for="precio">
                    Precio
                </label>

                <select id="precio">
                    <option value="">Cualquier precio</option>
                    <option value="100000">Hasta Q100,000</option>
                    <option value="250000">Hasta Q250,000</option>
                    <option value="350000">Hasta Q350,000</option>
                </select>

            </div>

            <div class="filtro-grupo">

                <label for="area">
                    Área
                </label>

                <select id="area">
                    <option value="">Cualquier área</option>
                    <option value="900">Hasta 900 m²</option>
                    <option value="1200">Hasta 1,200 m²</option>
                    <option value="1201">Más de 1,200 m²</option>
                </select>

            </div>

            <button class="filtros-btn" id="limpiarFiltros" type="button">
                Limpiar filtros
            </button>

        </div>

    </div>

</section>

<!-- Catálogo de propiedades -->
<section class="catalogo-terrenos">

    <div class="container">

        <div class="catalogo-encabezado">

            <div>
                <p class="catalogo-etiqueta">
                    PROPIEDADES DISPONIBLES
                </p>

                <h2>
                    Encuentra tu propiedad ideal
                </h2>
            </div>

            <p class="catalogo-resultados">
                <?= count($terrenos) ?>
                <?= count($terrenos) === 1 ? 'propiedad disponible' : 'propiedades disponibles' ?>
            </p>

        </div>

        <?php if (!empty($terrenos)): ?>

            <div class="catalogo-grid">

                <?php foreach ($terrenos as $terreno): ?>

                    <?php
                        $estadoTexto = [
                            'disponible' => 'Disponible',
                            'reservado'  => 'Reservada',
                            'vendido'    => 'Vendida'
                        ][$terreno['estado_comercial']] ?? 'No disponible';
                    ?>

                    <article
                        class="catalogo-card"
                        data-departamento="<?= htmlspecialchars(strtolower($terreno['municipio']), ENT_QUOTES, 'UTF-8') ?>"
                        data-precio="<?= htmlspecialchars((string)$terreno['precio'], ENT_QUOTES, 'UTF-8') ?>"
                        data-area="<?= htmlspecialchars((string)$terreno['area_m2'], ENT_QUOTES, 'UTF-8') ?>"
                    >

                        <div class="catalogo-imagen">

                            <?php if (!empty($terreno['imagen_portada'])): ?>

                                <img
                                    src="<?= htmlspecialchars($terreno['imagen_portada'], ENT_QUOTES, 'UTF-8') ?>"
                                    alt="Propiedad en <?= htmlspecialchars($terreno['municipio'], ENT_QUOTES, 'UTF-8') ?>"
                                >

                            <?php else: ?>

                                <div class="catalogo-sin-imagen">
                                    Fotografía no disponible
                                </div>

                            <?php endif; ?>

                            <span class="catalogo-estado">
                                <?= htmlspecialchars($estadoTexto, ENT_QUOTES, 'UTF-8') ?>
                            </span>

                        </div>

                        <div class="catalogo-info">

                            <p class="catalogo-ubicacion">
                                <?= htmlspecialchars($terreno['municipio'], ENT_QUOTES, 'UTF-8') ?>,
                                <?= htmlspecialchars($terreno['departamento'], ENT_QUOTES, 'UTF-8') ?>
                            </p>

                            <h3>
                                <?= htmlspecialchars($terreno['titulo'], ENT_QUOTES, 'UTF-8') ?>
                            </h3>

                            <div class="catalogo-datos">

                                <span>
                                    <?= number_format((float)$terreno['area_m2'], 2, '.', ',') ?> m²
                                </span>

                                <span>
                                    Q <?= number_format((float)$terreno['precio'], 2, '.', ',') ?>
                                </span>

                            </div>

                            <a href="index.php?pagina=detalle-terreno&id=<?= (int)$terreno['id'] ?>">
                                Ver detalles →
                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="catalogo-vacio">
                <p>
                    Actualmente no tenemos propiedades publicadas.
                    Estamos preparando nuevas opciones para ti.
                </p>
            </div>

        <?php endif; ?>

    </div>

</section>
