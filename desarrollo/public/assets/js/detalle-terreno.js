
/* =========================================
   CARRUSEL SINCRONIZADO
   CJINVERSIONES
========================================= */

document.addEventListener('DOMContentLoaded', () => {

    // Elementos principales
    const datosFotos = document.getElementById('datos-fotos-terreno');
    const fotoHero = document.getElementById('fotoHero');
    const fotoGaleria = document.getElementById('fotoGaleria');
    const miniaturas = document.getElementById('galeriaMiniaturas');
    const contador = document.getElementById('galeriaContador');

    // =========================================
// CAMBIO DE COLOR DEL NAVBAR AL DESPLAZARSE
// =========================================

const navbar = document.querySelector('.navbar');
const hero = document.querySelector('.detalle-hero');

if (navbar && hero) {

    function actualizarNavbar() {

        const limite =
            hero.getBoundingClientRect().bottom +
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

    // Comprobar que estamos en la página de detalle
    if (!datosFotos || !fotoHero || !fotoGaleria || !miniaturas) {
        return;
    }

    // Obtener fotografías enviadas desde PHP
    let fotos;

    try {
        fotos = JSON.parse(datosFotos.textContent);
    } catch (error) {
        console.error('Error al cargar las fotografías:', error);
        return;
    }

    if (!Array.isArray(fotos) || fotos.length === 0) {
        return;
    }

    // Estado del carrusel
    let indiceActual = 0;

    // Obtener la ruta de cada fotografía
    function obtenerRuta(foto) {

        // Las imágenes de reemplazo utilizan una URL data:
        if (foto.startsWith('data:image/')) {
         return foto;
        }

        // Conservar las carpetas y codificar cada segmento de la ruta
        return foto
            .split('/')
            .map(segmento => encodeURIComponent(segmento))
            .join('/');
    }

    // Cambiar fotografía activa
    function mostrarFoto(indice) {

        indiceActual = (indice + fotos.length) % fotos.length;

        const ruta = obtenerRuta(fotos[indiceActual]);

        // Sincronizar Hero y galería
        fotoHero.src = ruta;
        fotoGaleria.src = ruta;

        // Actualizar contador
        if (contador) {
            contador.textContent =
                `${indiceActual + 1} / ${fotos.length}`;
        }

        actualizarIndicadores();
        generarMiniaturas();
    }

    // Actualizar indicadores del Hero
    function actualizarIndicadores() {

        const indicadores = document.querySelectorAll(
            '.carrusel-indicador'
        );

        indicadores.forEach((indicador, indice) => {

            indicador.classList.toggle(
                'activo',
                indice === indiceActual
            );

        });
    }

    // Generar las cuatro miniaturas siguientes
    function generarMiniaturas() {

        miniaturas.innerHTML = '';

        for (let posicion = 1; posicion <= 4; posicion++) {

            const indiceFoto = (indiceActual + posicion) % fotos.length;

            if (posicion < fotos.length) {

                const boton = document.createElement('button');

                boton.type = 'button';
                boton.className = 'detalle-galeria-miniatura';

                boton.setAttribute(
                    'aria-label',
                    `Ver fotografía ${indiceFoto + 1}`
                );

                const imagen = document.createElement('img');

                imagen.src = obtenerRuta(fotos[indiceFoto]);
                imagen.alt = `Fotografía ${indiceFoto + 1}`;

                boton.appendChild(imagen);

                boton.addEventListener('click', () => {
                    mostrarFoto(indiceFoto);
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

    // Conectar todas las flechas
    document.querySelectorAll('.carrusel-flecha').forEach(boton => {

        boton.addEventListener('click', () => {

            if (boton.dataset.accion === 'siguiente') {
                mostrarFoto(indiceActual + 1);
            }

            if (boton.dataset.accion === 'anterior') {
                mostrarFoto(indiceActual - 1);
            }

        });

    });

    // Conectar los indicadores
    document.querySelectorAll('.carrusel-indicador').forEach(boton => {

        boton.addEventListener('click', () => {

            mostrarFoto(Number(boton.dataset.fotoIndice));

        });

    });

    // Inicializar carrusel
    mostrarFoto(0);

});
