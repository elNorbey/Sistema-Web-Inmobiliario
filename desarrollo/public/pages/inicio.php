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

?>

<section class = "hero">

    <!-- Capa oscura sobre la imagen -->
    <div class = "hero-overlay"></div>

    <div class = "hero-content">
        <h1>
            Encuentra el terreno perfecto para construir tu futuro.
        </h1>

        <p>
            Descubre terrenos exclusivos en diferentes departamentos de Guatemala.
            Invierte con confianza y encuentra el lugar ideal para tu hogar,
            negocio o proxima inversion.
        </p>

        <a href = "#departamentos" class = "hero-button">
            Explorar departamentos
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
            Explora nuestros departamentos
        </h2>

        <p>
            Selecciona el departamento donde deseas encontrar el terreno ideal.
        </p>

        <div class = "departamentos-grid">
            <a href="index.php?pagina=terrenos&departamento=cuilapa" class = "departamento-card">
                <img src="assets/img/departamentos/Cuilapa.jpg" alt="Cuilapa">
                <div class = "departamento-info">
                    <h3>Cuilapa</h3>
                    <p>Descubre terrenos en Cuilapa, un lugar lleno de oportunidades para construir tu futuro.</p>
                    <p>12 terrenos disponibles</p>
                </div>
            </a>

            <a href="index.php?pagina=terrenos&departamento=oratorio" class = "departamento-card">
                <img src = "assets/img/departamentos/Oratorio.jpg" alt = "Oratorio">
                <div class = "departamento-info">
                    <h3>Oratorio</h3>
                    <p>Explora terrenos en Oratorio, un lugar ideal para tu próximo proyecto de inversión.</p>
                    <p>8 terrenos disponibles</p>
                </div>
            </a>
        </div>
    </div>
</section>

<!-- =======================================
     SECCION PARA TERRENOS DESTACADOS -->

<section class="terrenos-destacados">

    <div class="container">

        <h2>
            Terrenos destacados
        </h2>

        <p>
            Conoce algunos de los terrenos disponibles que podriaan ser el lugar perfecto para tu proxima inversion.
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
                                alt="Terreno en <?= htmlspecialchars($terrenoDestacado['municipio'], ENT_QUOTES, 'UTF-8') ?>"
                            >

                            <div class="terreno-info">

                                <h3>
                                    <?= htmlspecialchars($terrenoDestacado['titulo'], ENT_QUOTES, 'UTF-8') ?>
                                </h3>

                                <p>
                                    📍 <?= htmlspecialchars($terrenoDestacado['municipio'], ENT_QUOTES, 'UTF-8') ?>,
                                    <?= htmlspecialchars($terrenoDestacado['departamento'], ENT_QUOTES, 'UTF-8') ?>
                                </p>

                                <p>
                                    📐 <?= number_format((float)$terrenoDestacado['area_m2']) ?> m²
                                </p>

                                <p class="precio">
                                    💰 Q <?= number_format((float)$terrenoDestacado['precio']) ?>
                                </p>

                                <a href="index.php?pagina=detalle-terreno&id=<?= (int)$terrenoDestacado['id'] ?>">
                                    Ver detalles
                                </a>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p class="terrenos-destacados-vacio">
                        Actualmente no tenemos terrenos destacados.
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
     SECCION PARA INFORMACION DE LA EMPRESA -->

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
                    Facilitamos la busqueda de terrenos en diferentes
                    ubicaciones de Guatemala, brindando informacion clara
                    para ayudarte a encontrar una opcion que se adapte
                    a tus necesidades.
                </p>

                <a href = "#" class = "sobre-nosotros-btn">
                    Conoce mas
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
                Una inversion con confianza
            </h2>

            <p>
                Te ayudamos a encontrar terrenos que se adapten
                a tus necesidades y proyectos.
            </p>
        </div>
        
        <div class = "beneficios-grid">
            <div class = "beneficio-card">

                <div class = "beneficio-icono">
                    ✓
                </div>

                <h3>Asesoria Personalizada</h3>
                <p>
                    Te acompañamos durante el proceso para ayudarte
                    a encontrar una opcion adecuada para ti.
                </p>
            </div>

            <div class = "beneficio-card">

                <div class="beneficio-icono">
                    ⌖
                </div>

                <h3>Ubicaciones Estratégicas</h3>
                <p>
                    Encuentra terrenos en diferentes ubicaciones
                    con oportunidades para invertir y construir.
                </p>
            </div>

            <div class = "beneficio-card">

                <div class="beneficio-icono">
                    i
                </div>

                <h3>Informacion Clara</h3>
                <p>
                    Consulta caracteristicas, medidas y detalles
                    importantes de cada terreno.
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
                    tu terreno ideal?
                </span> 
            </h2>

            <p class = "cta-descripcion">
                Conoce nuestras opciones disponibles y encuentra
                el terreno que mejor se adapte a tus proyectos
                y necesidades.
            </p>

            <a href = "#" class = "cta-btn">
                Contáctanos
            </a>
        </div>
    </div>
</section>

<!-- =======================================
     SECCION PARA LLAMADA A LA ACCION -->

<footer class="footer">

    <div class="container">

        <div class="footer-contenido">

            <!-- Informacion de la empresa -->
            <div class="footer-empresa">

                <h2>CJINVERSIONES</h2>

                <p>
                    Encuentra terrenos para construir, invertir
                    y hacer realidad tus próximos proyectos.
                </p>

            </div>


            <!-- Navegacion -->
            <div class="footer-navegacion">

                <h3>Explora</h3>

                <a href="index.php?pagina=inicio">Inicio</a>
                <a href="index.php?pagina=terrenos">Terrenos</a>
                <a href="#">Nosotros</a>
                <a href="#">Contacto</a>

            </div>


            <!-- Contacto -->
            <div class="footer-contacto">

                <h3>Contacto</h3>

                <p>Guatemala</p>
                <p>Teléfono: +502 XXXX-XXXX</p>
                <p>Correo: contacto@cjinversiones.com</p>

            </div>

        </div>


        <div class="footer-inferior">

            <p>
                © 2026 CJINVERSIONES. Todos los derechos reservados.
            </p>

        </div>

    </div>

</footer>
