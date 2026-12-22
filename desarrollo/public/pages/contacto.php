
<?php
/*
=================================================
PÁGINA: CONTÁCTANOS - CJINVERSIONES
=================================================
*/

// Recuperar configuración centralizada de contacto
$contactoEmpresa = $contactoEmpresa
    ?? require __DIR__ . '/../includes/configuracion-contacto.php';

?>

<main class="contacto-page">

    <!-- =================================
         PRESENTACIÓN
    ================================== -->

    <section class="contacto-hero">

        <div class="contacto-contenedor">

            <span class="contacto-etiqueta">
                ESTAMOS PARA AYUDARTE
            </span>

            <h1>
                Hablemos de tu
                <span>próximo proyecto.</span>
            </h1>

            <p>
                ¿Te interesa alguna de nuestras propiedades?
                ¿Tienes alguna consulta? Estamos aquí para
                ayudarte a encontrar una opción adecuada.
            </p>

        </div>

    </section>


    <!-- =================================
         INFORMACIÓN Y FORMULARIO
    ================================== -->

    <section class="contacto-seccion">

        <div class="contacto-contenedor">

            <div class="contacto-grid">


                <!-- INFORMACIÓN DE CONTACTO -->

                <div class="contacto-informacion">

                    <span class="contacto-etiqueta">
                        INFORMACIÓN DE CONTACTO
                    </span>

                    <h2>
                        Estamos a tu disposición.
                    </h2>

                    <p class="contacto-descripcion">
                        Puedes comunicarte con nosotros directamente
                        mediante cualquiera de nuestros canales de atención.
                    </p>


                    <!-- WHATSAPP -->

                    <a
                        href="<?= htmlspecialchars(
                            $contactoEmpresa['whatsapp_url'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="contacto-card"
                    >

                        <span class="contacto-icono">W</span>

                        <div>
                            <strong>WhatsApp</strong>

                            <p>
                                <?= htmlspecialchars(
                                    $contactoEmpresa['whatsapp'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </p>

                            <small>Escríbenos directamente →</small>
                        </div>

                    </a>


                    <!-- TELÉFONO -->

                    <a
                        href="<?= htmlspecialchars(
                            $contactoEmpresa['telefono_url'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        class="contacto-card"
                    >

                        <span class="contacto-icono">T</span>

                        <div>
                            <strong>Teléfono</strong>

                            <p>
                                <?= htmlspecialchars(
                                    $contactoEmpresa['telefono'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </p>

                            <small>Llámanos →</small>
                        </div>

                    </a>


                    <!-- CORREO -->

                    <a
                        href="<?= htmlspecialchars(
                            $contactoEmpresa['correo_url'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        class="contacto-card"
                    >

                        <span class="contacto-icono">@</span>

                        <div>
                            <strong>Correo electrónico</strong>

                            <p>
                                <?= htmlspecialchars(
                                    $contactoEmpresa['correo'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </p>

                            <small>Envíanos un correo →</small>
                        </div>

                    </a>

                </div>


                <!-- FORMULARIO DE CONTACTO -->

                <div class="contacto-formulario">

                    <div class="contacto-formulario-encabezado">

                        <span class="contacto-etiqueta">
                            ENVÍANOS UN MENSAJE
                        </span>

                        <h2>
                            ¿En qué podemos ayudarte?
                        </h2>

                        <p>
                            Completa los siguientes datos y
                            prepararemos tu consulta para enviarla
                            directamente por WhatsApp.
                        </p>

                    </div>


                    <form
                        id="formulario-contacto"
                        data-whatsapp="<?= htmlspecialchars(
                            $contactoEmpresa['whatsapp_url'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                    >

                        <div class="contacto-campo">

                            <label for="contacto-nombre">
                                Nombre completo *
                            </label>

                            <input
                                type="text"
                                id="contacto-nombre"
                                name="nombre"
                                maxlength="120"
                                placeholder="Escribe tu nombre"
                                autocomplete="name"
                                required
                            >

                        </div>


                        <div class="contacto-campo">

                            <label for="contacto-correo">
                                Correo electrónico *
                            </label>

                            <input
                                type="email"
                                id="contacto-correo"
                                name="correo"
                                maxlength="150"
                                placeholder="tucorreo@ejemplo.com"
                                autocomplete="email"
                                required
                            >

                        </div>


                        <div class="contacto-campo">

                            <label for="contacto-telefono">
                                Número de teléfono
                            </label>

                            <input
                                type="tel"
                                id="contacto-telefono"
                                name="telefono"
                                maxlength="25"
                                placeholder="Tu número de contacto"
                                autocomplete="tel"
                            >

                        </div>


                        <div class="contacto-campo">

                            <label for="contacto-asunto">
                                Motivo de consulta *
                            </label>

                            <select
                                id="contacto-asunto"
                                name="asunto"
                                required
                            >

                                <option value="">
                                    Selecciona una opción
                                </option>

                                <option value="Información sobre propiedades">
                                    Información sobre propiedades
                                </option>

                                <option value="Precios y disponibilidad">
                                    Precios y disponibilidad
                                </option>

                                <option value="Ubicación de una propiedad">
                                    Ubicación de una propiedad
                                </option>

                                <option value="Otra consulta">
                                    Otra consulta
                                </option>

                            </select>

                        </div>


                        <div class="contacto-campo">

                            <label for="contacto-mensaje">
                                Tu mensaje *
                            </label>

                            <textarea
                                id="contacto-mensaje"
                                name="mensaje"
                                rows="5"
                                maxlength="1500"
                                placeholder="Cuéntanos cómo podemos ayudarte..."
                                required
                            ></textarea>

                        </div>


                        <button
                            type="submit"
                            class="contacto-boton"
                        >
                            Enviar consulta por WhatsApp
                            <span>→</span>
                        </button>


                        <p class="contacto-nota">
                            Al continuar, se abrirá WhatsApp con
                            tu mensaje preparado para enviarlo.
                        </p>

                    </form>

                </div>

            </div>

        </div>

    </section>

</main>


<!-- =================================
     FUNCIONALIDAD DEL FORMULARIO
================================== -->

<script>

document.addEventListener('DOMContentLoaded', () => {

    const formulario = document.getElementById(
        'formulario-contacto'
    );

    if (!formulario) {
        return;
    }

    formulario.addEventListener('submit', (evento) => {

        evento.preventDefault();

        if (!formulario.reportValidity()) {
            return;
        }

        const datos = new FormData(formulario);

        const nombre = datos.get('nombre').trim();
        const correo = datos.get('correo').trim();
        const telefono = datos.get('telefono').trim();
        const asunto = datos.get('asunto');
        const mensaje = datos.get('mensaje').trim();

        const mensajeWhatsApp = [
            'Hola, CJINVERSIONES.',
            '',
            'Me gustaría realizar una consulta.',
            '',
            'Nombre: ' + nombre,
            'Correo: ' + correo,
            'Teléfono: ' + (telefono || 'No proporcionado'),
            'Motivo: ' + asunto,
            '',
            'Mensaje:',
            mensaje
        ].join('\n');

        const urlWhatsApp =
            formulario.dataset.whatsapp +
            '?text=' +
            encodeURIComponent(mensajeWhatsApp);

        window.open(
            urlWhatsApp,
            '_blank',
            'noopener,noreferrer'
        );

    });

});

</script>
