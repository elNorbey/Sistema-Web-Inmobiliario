
<?php

// Recuperar configuración centralizada de contacto
$contactoEmpresa = $contactoEmpresa
    ?? require __DIR__ . '/configuracion-contacto.php';

?>

<footer class="footer">

    <div class="footer-contenido">

        <!-- IDENTIDAD -->

        <div class="footer-marca">

            <h2>CJINVERSIONES</h2>

            <p>
                Encuentra la propiedad ideal para tus proyectos.
                Explora nuestras propiedades y descubre nuevas oportunidades.
            </p>

        </div>


        <!-- NAVEGACIÓN -->

        <div class="footer-enlaces">

            <h3>Explora</h3>

            <ul>

                <li>
                    <a href="index.php?pagina=inicio">Inicio</a>
                </li>

                <li>
                    <a href="index.php?pagina=nosotros">Nosotros</a>
                </li>

                <li>
                    <a href="index.php?pagina=terrenos">Propiedades</a>
                </li>

                <li>
                    <a href="index.php?pagina=contacto">Contáctanos</a>
                </li>

            </ul>

        </div>


        <!-- CONTACTO -->

        <div class="footer-contacto">

            <h3>Contáctanos</h3>

            <ul>

                <li>
                    <a
                        href="<?= htmlspecialchars($contactoEmpresa['whatsapp_url'], ENT_QUOTES, 'UTF-8') ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        WhatsApp:
                        <?= htmlspecialchars($contactoEmpresa['whatsapp'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </li>

                <li>
                    <a href="<?= htmlspecialchars($contactoEmpresa['telefono_url'], ENT_QUOTES, 'UTF-8') ?>">
                        Teléfono:
                        <?= htmlspecialchars($contactoEmpresa['telefono'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </li>

                <li>
                    <a href="<?= htmlspecialchars($contactoEmpresa['correo_url'], ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($contactoEmpresa['correo'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </li>

            </ul>

        </div>


        <!-- ADMINISTRACIÓN -->

        <div class="footer-administracion">

            <h3>Administración</h3>

            <p>
                Acceso exclusivo para el personal autorizado.
            </p>

            <a href="admin/login.php">
                <span>♙</span>
                Acceso administrativo
            </a>

        </div>

    </div>


    <!-- PARTE INFERIOR -->

    <div class="footer-inferior">

        <p>
            © <?= date('Y') ?> CJINVERSIONES.
            Todos los derechos reservados.
        </p>

    </div>

</footer>
