
/* =========================================
   CARRUSEL Y GALERÍA MULTIMEDIA
   CJINVERSIONES
========================================= */

document.addEventListener('DOMContentLoaded', () => {

    // ==========================================
    // ELEMENTOS PRINCIPALES
    // ==========================================

    const datosFotos = document.getElementById('datos-fotos-terreno');
    const datosMultimedia = document.getElementById('datos-multimedia-terreno');

    const fotoHero = document.getElementById('fotoHero');
    const fotoGaleria = document.getElementById('fotoGaleria');

    const videoGaleria = document.getElementById('videoGaleria');
    const videoGaleriaSource = document.getElementById('videoGaleriaSource');

    const miniaturas = document.getElementById('galeriaMiniaturas');
    const contador = document.getElementById('galeriaContador');

    const seccionHero = document.querySelector('.detalle-hero');
    const seccionGaleria = document.querySelector('.detalle-galeria-principal');

    // ==========================================
    // NAVBAR
    // ==========================================

    const navbar = document.querySelector('.navbar');

    if (navbar && seccionHero) {

        function actualizarNavbar() {

            const limite =
                seccionHero.getBoundingClientRect().bottom +
                window.scrollY -
                navbar.offsetHeight;

            navbar.classList.toggle(
                'navbar-clara',
                window.scrollY > limite
            );
        }

        actualizarNavbar();

        window.addEventListener(
            'scroll',
            actualizarNavbar,
            { passive: true }
        );

        window.addEventListener('resize', actualizarNavbar);
    }

    // ==========================================
    // VALIDAR ELEMENTOS
    // ==========================================

    if (
        !datosFotos ||
        !datosMultimedia ||
        !fotoHero ||
        !fotoGaleria ||
        !videoGaleria ||
        !videoGaleriaSource ||
        !miniaturas
    ) {
        return;
    }

    // ==========================================
    // CARGAR DATOS
    // ==========================================

    let fotos;
    let elementosGaleria;

    try {

        fotos = JSON.parse(datosFotos.textContent);

        elementosGaleria = JSON.parse(
            datosMultimedia.textContent
        );

    } catch (error) {

        console.error('Error al cargar la galería:', error);
        return;
    }

    if (
        !Array.isArray(fotos) ||
        fotos.length === 0 ||
        !Array.isArray(elementosGaleria) ||
        elementosGaleria.length === 0
    ) {
        return;
    }

    // ==========================================
    // ESTADOS INDEPENDIENTES
    // ==========================================

    let indiceHero = 0;
    let indiceGaleria = 0;

    // ==========================================
    // OBTENER RUTA
    // ==========================================

    function obtenerRuta(ruta) {

        if (ruta.startsWith('data:image/')) {
            return ruta;
        }

        return ruta
            .split('/')
            .map(segmento => encodeURIComponent(segmento))
            .join('/');
    }

    // ==========================================
    // CARRUSEL DEL HERO
    // ==========================================

    function mostrarFotoHero(indice) {

        indiceHero = (indice + fotos.length) % fotos.length;

        fotoHero.src = obtenerRuta(fotos[indiceHero]);

        actualizarIndicadores();
    }

    function actualizarIndicadores() {

        const indicadores = document.querySelectorAll(
            '.carrusel-indicador'
        );

        indicadores.forEach((indicador, indice) => {

            indicador.classList.toggle(
                'activo',
                indice === indiceHero
            );
        });
    }

    // ==========================================
    // GALERÍA MULTIMEDIA DE LA PROPIEDAD
    // ==========================================

    function mostrarElementoGaleria(indice) {

        indiceGaleria = (
            indice + elementosGaleria.length
        ) % elementosGaleria.length;

        const elemento = elementosGaleria[indiceGaleria];

        // Detener el video anterior.
        videoGaleria.pause();

        if (elemento.tipo === 'video') {

            // Mostrar reproductor.
            fotoGaleria.hidden = true;
            videoGaleria.hidden = false;

            const nuevaRuta = obtenerRuta(elemento.ruta);

            if (videoGaleriaSource.src !== new URL(
                nuevaRuta,
                window.location.href
            ).href) {

                videoGaleriaSource.src = nuevaRuta;
                videoGaleria.load();
            }

        } else {

            // Mostrar fotografía.
            videoGaleria.hidden = true;
            fotoGaleria.hidden = false;

            fotoGaleria.src = obtenerRuta(elemento.ruta);
        }

        // Actualizar contador.
        if (contador) {

            contador.textContent =
                `${indiceGaleria + 1} / ${elementosGaleria.length}`;
        }

        generarMiniaturas();
    }

    // ==========================================
    // GENERAR MINIATURAS
    // ==========================================

    function generarMiniaturas() {

        miniaturas.innerHTML = '';

        for (let posicion = 1; posicion <= 4; posicion++) {

            const indiceElemento = (
                indiceGaleria + posicion
            ) % elementosGaleria.length;

            if (posicion < elementosGaleria.length) {

                const elemento = elementosGaleria[indiceElemento];

                const boton = document.createElement('button');

                boton.type = 'button';
                boton.className = 'detalle-galeria-miniatura';

                boton.setAttribute(
                    'aria-label',
                    elemento.tipo === 'video'
                        ? 'Reproducir video de la propiedad'
                        : `Ver fotografía ${indiceElemento + 1} de la propiedad`
                );

                if (elemento.tipo === 'video') {

                    const contenedor = document.createElement('div');

                    contenedor.className = 'miniatura-video';

                    const icono = document.createElement('span');

                    icono.textContent = '▶';
                    icono.setAttribute('aria-hidden', 'true');

                    const texto = document.createElement('small');

                    texto.textContent = 'VIDEO';

                    contenedor.appendChild(icono);
                    contenedor.appendChild(texto);

                    boton.appendChild(contenedor);

                } else {

                    const imagen = document.createElement('img');

                    imagen.src = obtenerRuta(elemento.ruta);
                    imagen.alt = `Fotografía ${indiceElemento + 1} de la propiedad`;

                    boton.appendChild(imagen);
                }

                boton.addEventListener('click', () => {

                    mostrarElementoGaleria(indiceElemento);
                });

                miniaturas.appendChild(boton);

            } else {

                const espacio = document.createElement('div');

                espacio.className = 'detalle-galeria-placeholder';

                espacio.innerHTML = `
                    <span>+</span>
                    <small>Fotografía pendiente</small>
                `;

                miniaturas.appendChild(espacio);
            }
        }
    }

    // ==========================================
    // CONTROLES DEL HERO
    // ==========================================

    if (seccionHero) {

        seccionHero.querySelectorAll('.carrusel-flecha').forEach(boton => {

            boton.addEventListener('click', () => {

                if (boton.dataset.accion === 'siguiente') {
                    mostrarFotoHero(indiceHero + 1);
                }

                if (boton.dataset.accion === 'anterior') {
                    mostrarFotoHero(indiceHero - 1);
                }
            });
        });

        seccionHero.querySelectorAll('.carrusel-indicador').forEach(boton => {

            boton.addEventListener('click', () => {

                mostrarFotoHero(
                    Number(boton.dataset.fotoIndice)
                );
            });
        });
    }

    // ==========================================
    // CONTROLES DE LA GALERÍA
    // ==========================================

    if (seccionGaleria) {

        seccionGaleria.querySelectorAll('.carrusel-flecha').forEach(boton => {

            boton.addEventListener('click', () => {

                if (boton.dataset.accion === 'siguiente') {
                    mostrarElementoGaleria(indiceGaleria + 1);
                }

                if (boton.dataset.accion === 'anterior') {
                    mostrarElementoGaleria(indiceGaleria - 1);
                }
            });
        });
    }

    // ==========================================
    // INICIALIZAR
    // ==========================================

    mostrarFotoHero(0);
    mostrarElementoGaleria(0);

});
