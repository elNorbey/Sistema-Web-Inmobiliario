<?php
/*
===================================================================
            SISTEMA WEB INMOBILIARIO CJINVERSIONES
===================================================================

Archivo:
    index.php

Descripcion:
    Punto de entrada principal del sitio web.
    Desde aqui se carga la estructura general de todas las paginas.
===================================================================

===================================================================
Desarrollador:
    Ing. Norbey Castillo

Version:
    0.1
===================================================================
*/

declare(strict_types = 1);

$pagina = $_GET['pagina'] ?? 'inicio';

$contactoEmpresa = require __DIR__ . '/includes/configuracion-contacto.php';

?>

<!DOCTYPE html>

<html lang = "es">

<?php
 
    include_once 'includes/head.php'; 
    
?>

<body class="<?= $pagina === 'detalle-terreno' ? 'pagina-detalle' : '' ?>">

    <?php require_once "includes/navbar.php"; ?>

    <?php

       if ($pagina === 'terrenos') {

            require_once "pages/terrenos.php";

        } elseif ($pagina === 'detalle-terreno') {

            require_once "pages/detalle-terreno.php";

        } elseif ($pagina === 'nosotros') {

            require_once "pages/nosotros.php";

        } elseif ($pagina === 'contacto') {

            require_once "pages/contacto.php";

        } else {

            require_once "pages/inicio.php";

        }

    ?>

    <?php require_once "includes/footer.php"; ?>

    <?php require_once "includes/scripts.php"; ?>

    <?php if($pagina === 'inicio'): ?>

        <script>

           /* ==================================
   CARRUSEL DINÁMICO DE DESTACADOS
================================== */

const carrusel = document.querySelector('.terrenos-carousel');
const track = carrusel?.querySelector('.terreno-track');

const btnAnterior = carrusel?.querySelector('.anterior');
const btnSiguiente = carrusel?.querySelector('.siguiente');

const controles = carrusel?.querySelector('.carousel-controles');

const tarjetas = track
    ? Array.from(track.querySelectorAll('.terreno-card'))
    : [];

if (!track || tarjetas.length === 0 || !btnAnterior || !btnSiguiente) {

    if (controles) {
        controles.style.display = 'none';
    }

} else {

    let posiciones = [0];
    let indiceActual = 0;
    let bloqueado = false;
    let intervalo = null;

    // Calcular posiciones según las dimensiones reales
    function calcularPosiciones() {

        const estilos = window.getComputedStyle(track);

        const gap = parseFloat(estilos.columnGap) || 0;

        const primera = tarjetas[0].getBoundingClientRect();
        const segunda = tarjetas[1]?.getBoundingClientRect();

        const paso = segunda
            ? segunda.left - primera.left
            : primera.width + gap;

        const desplazamientoMaximo = Math.max(
            0,
            track.scrollWidth - carrusel.clientWidth
        );

        posiciones = [0];

        if (desplazamientoMaximo > 1 && paso > 0) {

            let posicion = paso;

            while (posicion < desplazamientoMaximo - 1) {

                posiciones.push(posicion);

                posicion += paso;

            }

            if (
                desplazamientoMaximo -
                posiciones[posiciones.length - 1] > 1
            ) {

                posiciones.push(desplazamientoMaximo);

            }

        }

        indiceActual = Math.min(
            indiceActual,
            posiciones.length - 1
        );

        controles.style.display =
            posiciones.length > 1 ? 'flex' : 'none';

        aplicarPosicion(false);

    }


    // Aplicar desplazamiento
    function aplicarPosicion(animar = true) {

        track.style.transition = animar
            ? 'transform .5s ease'
            : 'none';

        track.style.transform =
            `translate3d(-${posiciones[indiceActual]}px, 0, 0)`;

    }


    // Siguiente posición
    function siguiente() {

        if (bloqueado || posiciones.length <= 1) return;

        bloqueado = true;

        indiceActual++;

        if (indiceActual >= posiciones.length) {
            indiceActual = 0;
        }

        aplicarPosicion();

    }


    // Posición anterior
    function anterior() {

        if (bloqueado || posiciones.length <= 1) return;

        bloqueado = true;

        indiceActual--;

        if (indiceActual < 0) {
            indiceActual = posiciones.length - 1;
        }

        aplicarPosicion();

    }


    // Liberar el movimiento cuando termina la transición
    track.addEventListener('transitionend', evento => {

        if (
            evento.target === track &&
            evento.propertyName === 'transform'
        ) {

            bloqueado = false;

        }

    });


    // Conectar botones
    btnSiguiente.addEventListener('click', siguiente);

    btnAnterior.addEventListener('click', anterior);


    // Reproducción automática
    function iniciarCarruselAutomatico() {

        clearInterval(intervalo);

        if (posiciones.length > 1) {

            intervalo = setInterval(siguiente, 4000);

        }

    }


    function detenerCarruselAutomatico() {

        clearInterval(intervalo);

    }


    // Pausar mientras el usuario observa el carrusel
    carrusel.addEventListener(
        'mouseenter',
        detenerCarruselAutomatico
    );

    carrusel.addEventListener(
        'mouseleave',
        iniciarCarruselAutomatico
    );


    // Recalcular cuando cambia el tamaño de pantalla
    window.addEventListener('resize', () => {

        detenerCarruselAutomatico();

        bloqueado = false;

        calcularPosiciones();

        iniciarCarruselAutomatico();

    });


    // Inicializar
    calcularPosiciones();

    iniciarCarruselAutomatico();

}


/* ==================================
   CAMBIO DE COLOR DEL NAVBAR
================================== */
            const navbar = document.querySelector('.navbar');
            const hero = document.querySelector('.hero');
            const cta = document.querySelector('.cta-contacto');

            window.addEventListener('scroll', () => {
                const navbarAltura = navbar.offsetHeight;

                const limiteHero = hero.offsetHeight - navbarAltura;

                const inicioCTA = cta.offsetTop - navbarAltura;
                const finCTA = cta.offsetTop + cta.offsetHeight;

                const scrollActual = window.scrollY;

                if(
                    scrollActual <= limiteHero ||
                    (scrollActual >= inicioCTA && scrollActual <= finCTA)
                ){

                    navbar.classList.remove('navbar-clara');

                } else {

                    navbar.classList.add('navbar-clara');

                }
            });
        
            </script>

        <?php endif; ?>



        <!--Filtros de la pagina TERRENOS-->
        <?php if($pagina === 'terrenos'): ?>

            <script>

                const filtroDepartamento =
                document.querySelector('#departamento');

                const filtroPrecio =
                document.querySelector('#precio');

                const filtroArea =
                document.querySelector('#area');

                const btnLimpiar =
                document.querySelector('#limpiarFiltros');

                const tarjetasTerrenos =
                document.querySelectorAll('.catalogo-card');

                const contadorResultados =
                document.querySelector('.catalogo-resultados');

                const parametrosURL =
                new URLSearchParams(window.location.search);

                const departamentoURL =
                parametrosURL.get('departamento');


                function filtrarTerrenos(){

                    const departamentoSeleccionado =
                    filtroDepartamento.value;

                    const precioSeleccionado =
                    filtroPrecio.value;

                    const areaSeleccionada =
                    filtroArea.value;

                    let cantidadVisible = 0;


                    tarjetasTerrenos.forEach(tarjeta => {

                        const departamentoTarjeta =
                        tarjeta.dataset.departamento;

                        const precioTarjeta =
                        Number(tarjeta.dataset.precio);

                        const areaTarjeta =
                        Number(tarjeta.dataset.area);


                        const cumpleDepartamento =
                        departamentoSeleccionado === '' ||
                        departamentoTarjeta === departamentoSeleccionado;

                        const cumpleArea =
                        areaSeleccionada === '' ||
                        (
                            areaSeleccionada === '1201'
                            ? areaTarjeta > 1200
                            : areaTarjeta <= Number(areaSeleccionada)
                        );


                        const cumplePrecio =
                        precioSeleccionado === '' ||
                        precioTarjeta <= Number(precioSeleccionado);


                        if(cumpleDepartamento && cumplePrecio && cumpleArea){

                            tarjeta.style.display = '';

                            cantidadVisible++;

                        } else {

                            tarjeta.style.display = 'none';

                        }

                    });


                    contadorResultados.textContent =
                    `${cantidadVisible} Propiedades disponibles`;

                }


                filtroDepartamento.addEventListener(
                    'change',
                    filtrarTerrenos
                );

                filtroPrecio.addEventListener(
                    'change',
                    filtrarTerrenos
                );

                filtroArea.addEventListener(
                    'change',
                    filtrarTerrenos
                );

                if(departamentoURL){

                    filtroDepartamento.value = departamentoURL;

                    filtrarTerrenos();
                }

                btnLimpiar.addEventListener('click', () => {

                    filtroDepartamento.value = '';

                    filtroPrecio.value = '';

                    filtroArea.value = '';

                    filtrarTerrenos();

                    window.history.replaceState(
                        {},
                        '',
                        'index.php?pagina=terrenos'
                    );
                });

            </script>

        <?php endif; ?>

    </body>

</html>