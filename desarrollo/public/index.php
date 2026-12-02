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

        if($pagina === 'terrenos'){

            require_once "pages/terrenos.php";

        }elseif($pagina == 'detalle-terreno'){

            require_once "pages/detalle-terreno.php";

        } else{

            require_once "pages/inicio.php";

        }

    ?>

    <?php require_once "includes/footer.php"; ?>

    <?php require_once "includes/scripts.php"; ?>

    <?php if($pagina === 'inicio'): ?>

        <script>

            const track = document.querySelector('.terreno-track');

            const btnAnterior = document.querySelector('.anterior');

            const btnSiguiente = document.querySelector('.siguiente');

            const tarjetasOriginales =
                Array.from(document.querySelectorAll('.terreno-card'));

            const espacio = 35;

            const visibles = 3;

            const movimiento =
                tarjetasOriginales[0].offsetWidth + espacio;


        /* ==================================
        CLONAR TARJETAS
        ================================== */

            const primeras = tarjetasOriginales.slice(0, visibles);

            const ultimas = tarjetasOriginales.slice(-visibles);


            primeras.forEach(tarjeta => {

                track.appendChild(tarjeta.cloneNode(true));

            });


            ultimas.reverse().forEach(tarjeta => {

                track.prepend(tarjeta.cloneNode(true));

            });


        /* ==================================
        POSICIÓN INICIAL
        ================================== */

            let indice = visibles;

            let bloqueado = false;

            let intervalo;


            track.style.transition = 'none';

            track.style.transform =
                `translateX(-${indice * movimiento}px)`;


        /* ==================================
       BOTÓN SIGUIENTE
        ================================== */

            btnSiguiente.addEventListener('click', () => {

                if(bloqueado) return;

                bloqueado = true;

                indice++;

                track.style.transition = 'transform .5s ease';

                track.style.transform =
                    `translateX(-${indice * movimiento}px)`;

            });


        /* ==================================
       BOTÓN ANTERIOR
        ================================== */

            btnAnterior.addEventListener('click', () => {

                if(bloqueado) return;

                bloqueado = true;

                indice--;

                track.style.transition = 'transform .5s ease';

                track.style.transform =
                    `translateX(-${indice * movimiento}px)`;

            });


        /* ==================================
       REINICIO INVISIBLE
        ================================== */

            track.addEventListener('transitionend', () => {

                if(indice >= tarjetasOriginales.length + visibles){

                    track.style.transition = 'none';

                    indice = visibles;

                    track.style.transform =
                        `translateX(-${indice * movimiento}px)`;

                }


                if(indice < visibles){

                    track.style.transition = 'none';

                    indice = tarjetasOriginales.length + visibles - 1;

                    track.style.transform =
                        `translateX(-${indice * movimiento}px)`;

                }


                bloqueado = false;

            });

            function iniciarCarruselAutomatico(){

                intervalo = setInterval(() => {
                    btnSiguiente.click();
                }, 4000);

            }

            iniciarCarruselAutomatico();

            track.addEventListener('mouseenter', () => {

                clearInterval(intervalo);

            });

            track.addEventListener('mouseleave', () => {

                iniciarCarruselAutomatico();
            
            });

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
                    `${cantidadVisible} terrenos disponibles`;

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