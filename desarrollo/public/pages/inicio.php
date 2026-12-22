<?php

require_once __DIR__ . '/../../config/conexion.php';

// Consultar terrenos publicados y destacados
$sqlDestacados = "
    SELECT
        t.id,
        t.titulo,
        t.precio,
        t.area_m2,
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
      AND t.destacado = 1

    ORDER BY t.fecha_creacion DESC, t.id DESC
";

$terrenosDestacados = $pdo->query($sqlDestacados)->fetchAll();

// ==========================================
// MUNICIPIOS DINÁMICOS PARA INICIO
// ==========================================

$sqlMunicipiosInicio = "
    SELECT
        m.id,
        m.nombre,
        d.nombre AS departamento,
        COUNT(t.id) AS total_publicados

    FROM municipios m

    INNER JOIN departamentos d
        ON d.id = m.departamento_id

    LEFT JOIN terrenos t
        ON t.municipio_id = m.id
        AND t.publicado = 1

    GROUP BY
        m.id,
        m.nombre,
        d.nombre

    ORDER BY
        d.nombre ASC,
        m.nombre ASC
";

$municipiosInicio = $pdo
    ->query($sqlMunicipiosInicio)
    ->fetchAll();
?>

<section class = "hero">

    <!-- Capa oscura sobre la imagen -->
    <div class = "hero-overlay"></div>

    <div class = "hero-content">
        <h1>
            Encuentra la propiedad perfecta para construir tu futuro.
        </h1>

        <p>
            Descubre propiedades exclusivas en diferentes municipios de Santa Rosa.
            Invierte con confianza y encuentra el lugar ideal para tu hogar,
            negocio o próxima inversión.
        </p>

        <a href = "#departamentos" class = "hero-button">
            Explorar municipios
        </a>
    </div>
    <!-- Difuminado inferior -->
     <div class = "hero-fade"></div>

</section>

<!-- =======================================
     SECCION PARA DEPARTAMENTOS -->

<section class= "departamentos" id = "departamentos">
    <div class = "container">
        <h2>
            Explora nuestros municipios
        </h2>

        <p>
            Selecciona el municipio donde deseas encontrar tu propiedad ideal.
        </p>

        <div class="departamentos-grid">

    <?php if (!empty($municipiosInicio)): ?>

        <?php foreach ($municipiosInicio as $municipioInicio): ?>

            <?php

                $nombreMunicipio = $municipioInicio['nombre'];

                $nombreMunicipioMostrar = mb_convert_case(
                    mb_strtolower(trim($nombreMunicipio), 'UTF-8'),
                    MB_CASE_TITLE,
                    'UTF-8'
                );

                // Preparar nombre del archivo de imagen
                $nombreArchivo = function_exists('iconv')
                    ? iconv(
                        'UTF-8',
                        'ASCII//TRANSLIT//IGNORE',
                        $nombreMunicipio
                    )
                    : $nombreMunicipio;

                if ($nombreArchivo === false) {
                    $nombreArchivo = $nombreMunicipio;
                }

                $nombreArchivo = preg_replace(
                    '/[^a-zA-Z0-9]/',
                    '',
                    $nombreArchivo
                );

                $nombreArchivo = ucfirst(
                    strtolower($nombreArchivo)
                );

                $imagenMunicipio =
                    'assets/img/departamentos/' .
                    $nombreArchivo . '.jpg';

                $rutaFisicaImagen =
                    __DIR__ . '/../' . $imagenMunicipio;

                $totalPublicados =
                    (int)$municipioInicio['total_publicados'];

            ?>

            <a
                href="index.php?pagina=terrenos&departamento=<?= rawurlencode(strtolower($nombreMunicipioMostrar)) ?>"
                class="departamento-card"
            >

                <?php if (is_file($rutaFisicaImagen)): ?>

                    <img
                        src="<?= htmlspecialchars($imagenMunicipio, ENT_QUOTES, 'UTF-8') ?>"
                        alt="Propiedades en <?= htmlspecialchars($nombreMunicipioMostrar, ENT_QUOTES, 'UTF-8') ?>"
                    >

                <?php else: ?>

                    <div class="departamento-imagen-placeholder">

                        <span>
                            <?= htmlspecialchars(
                                $nombreMunicipioMostrar,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </span>

                    </div>

                <?php endif; ?>


                <div class="departamento-info">

                    <h3>
                        <?= htmlspecialchars(
                            $nombreMunicipioMostrar,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </h3>

                    <p>
                        Explora las propiedades de
                        <?= htmlspecialchars(
                            $nombreMunicipioMostrar,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?> y descubre nuevas oportunidades
                        para tus proyectos.
                    </p>

                    <p>
                        <?= $totalPublicados ?>

                        <?= $totalPublicados === 1
                            ? 'propiedad publicada'
                            : 'propiedades publicadas' ?>
                    </p>

                </div>

            </a>

        <?php endforeach; ?>

    <?php else: ?>

        <p>
            Actualmente no tenemos municipios registrados.
        </p>

    <?php endif; ?>

</div>
    </div>
</section>

<!-- =======================================
     SECCION PARA PROPIEDADES DESTACADAS -->

<section class="terrenos-destacados">

    <div class="container">

        <h2>
            Propiedades destacadas
        </h2>

        <p>
            Conoce algunas de las propiedades disponibles que podrían ser el lugar perfecto para tu próxima inversión.
        </p>

        <div class="terrenos-carousel">

            <div class="terreno-track">

                <?php if (!empty($terrenosDestacados)): ?>

                    <?php foreach ($terrenosDestacados as $terrenoDestacado): ?>

                        <?php
                            $imagenDestacada = $terrenoDestacado['imagen_portada']
                                ?: 'assets/img/terrenos/Tcuilapa.jpg';
                        ?>

                        <div class="terreno-card">

                            <img
                                src="<?= htmlspecialchars($imagenDestacada, ENT_QUOTES, 'UTF-8') ?>"
                                alt="Propiedad en <?= htmlspecialchars($terrenoDestacado['municipio'], ENT_QUOTES, 'UTF-8') ?>"
                            >

                            <div class="terreno-info">

                                <h3>
                                    <?= htmlspecialchars($terrenoDestacado['titulo'], ENT_QUOTES, 'UTF-8') ?>
                                </h3>

                                <p>
                                     <?= htmlspecialchars($terrenoDestacado['municipio'], ENT_QUOTES, 'UTF-8') ?>,
                                    <?= htmlspecialchars($terrenoDestacado['departamento'], ENT_QUOTES, 'UTF-8') ?>
                                </p>

                                <p>
                                     <?= number_format((float)$terrenoDestacado['area_m2']) ?> m²
                                </p>

                                <p class="precio">
                                     Q <?= number_format((float)$terrenoDestacado['precio']) ?>
                                </p>

                                <a href="index.php?pagina=detalle-terreno&id=<?= (int)$terrenoDestacado['id'] ?>">
                                    Ver detalles
                                </a>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p class="terrenos-destacados-vacio">
                        Actualmente no tenemos propiedades destacadas.
                        Pronto encontrarás nuevas propiedades aquí.
                    </p>

                <?php endif; ?>

            </div>
            <!-- Fin de terreno-track -->


            <div class="carousel-controles">

                <button class="carousel-btn anterior">←</button>

                <button class="carousel-btn siguiente">→</button>

            </div>
            <!-- Fin de carousel-controles -->

        </div>
        <!-- Fin de terrenos-carousel -->

    </div>
    <!-- Fin de container -->

</section>

<!-- =======================================
     SECCION PARA INFORMACIÓN DE LA EMPRESA -->

<section class = "sobre-nosotros">
    <div class = "container">
        <div class = "sobre-nosotros-contenido">
            <div class = "sobre-nosotros-imagen">
                <img src = "assets/img/empresa/oficina.jpg" alt = "Oficina de CJinversiones">
            </div>

            <div class = "sobre-nosotros-info">
                <p class = "sobre-nosotros-etiqueta">
                    SOBRE NOSOTROS
                </p>

                <h2>
                    Te acompañamos a encontrar el lugar ideal para invertir
                </h2>

                <p>
                    Facilitamos la búsqueda de propiedades en diferentes
                    ubicaciones de Guatemala, brindando información clara
                    para ayudarte a encontrar una opción que se adapte
                    a tus necesidades.
                </p>

                <a href="index.php?pagina=nosotros" class="sobre-nosotros-btn">
                    Conoce más
                </a>

            </div>
        </div>
    </div>
</section>

<!-- =======================================
            SECCION PARA BENEFICIOS -->

<section class = "beneficios">
    <div class = "container">
        <div class = "beneficios-encabezado">
            <p class = "beneficios-etiqueta">
                ¿POR QUÉ ELEGIRNOS?
            </p>

            <h2>
                Una inversión con confianza
            </h2>

            <p>
                Te ayudamos a encontrar propiedades que se adapten
                a tus necesidades y proyectos.
            </p>
        </div>

        <div class = "beneficios-grid">
            <div class = "beneficio-card">

                <div class = "beneficio-icono">
                    ✓
                </div>

                <h3>Asesoría Personalizada</h3>
                <p>
                    Te acompañamos durante el proceso para ayudarte
                    a encontrar una opción adecuada para ti.
                </p>
            </div>

            <div class = "beneficio-card">

                <div class="beneficio-icono">
                    ⌖
                </div>

                <h3>Ubicaciones Estratégicas</h3>
                <p>
                    Encuentra propiedades en diferentes ubicaciones
                    con oportunidades para invertir y construir.
                </p>
            </div>

            <div class = "beneficio-card">

                <div class="beneficio-icono">
                    i
                </div>

                <h3>Información Clara</h3>
                <p>
                    Consulta características, medidas y detalles
                    importantes de cada propiedad.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- =======================================
     SECCION PARA LLAMADA A LA ACCION -->

<section class = "cta-contacto">
    <div class = "container">
        <div class = "cta-contenido">
            <p class = "cta-etiqueta">
                DA EL SIGUIENTE PASO
            </p>

            <h2>
                ¿Listo para encontrar
                <span>
                    tu propiedad ideal?
                </span>
            </h2>

            <p class = "cta-descripcion">
                Conoce nuestras opciones disponibles y encuentra
                la propiedad que mejor se adapte a tus proyectos
                y necesidades.
            </p>

            <a href="index.php?pagina=contacto" class="cta-btn">
                Contáctanos
            </a>

        </div>
    </div>
</section>