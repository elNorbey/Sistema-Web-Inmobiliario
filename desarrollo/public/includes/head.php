
<?php
/*
===========================================================
SISTEMA WEB INMOBILIARIO "CJINVERSIONES"
============================================================

ARCHIVO:
head.php

DESCRIPCION:
Contiene toda la configuracion del documento HTML.
Aqui se cargan los estilos, fuentes, iconos y metadatos.

Este archivo sera reutilizado por todas las paginas del sitio

===========================================================
*/

?>

<head>

    <!-- Codificacion de caracteres -->
    <meta charset="UTF-8">

    <!-- Adaptacion para dispositivos moviles -->
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <!-- Identidad visual: favicon CJINVERSIONES -->
    <link rel="icon" href="assets/img/favicon/favicon.ico?v=1" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/img/favicon/favicon-32x32.png?v=1">
    <link rel="icon" type="image/png" sizes="16x16" href="assets/img/favicon/favicon-16x16.png?v=1">
    <link rel="apple-touch-icon" sizes="180x180" href="assets/img/favicon/apple-touch-icon.png?v=1">
    <link rel="manifest" href="assets/img/favicon/site.webmanifest">

    <!-- Descripcion para buscadores (SEO) -->
    <meta name="description"
          content="Descubre propiedades en venta en diferentes ubicaciones de Guatemala. Encuentra opciones para invertir, construir y desarrollar tus proyectos.">

    <!-- Palabras clave -->
    <meta name="keywords"
          content="Propiedades, Guatemala, Venta, Inmobiliaria, Inversion inmobiliaria">

    <!-- Autor del sitio web -->
    <meta name="author"
          content="Inge. Norbey Castillo">

    <!-- Titulo -->
    <title>CJINVERSIONES - Propiedades en Guatemala</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Hojas de estilo -->
    <link rel="stylesheet" href="assets/css/variables.css">
    <link rel="stylesheet" href="assets/css/navbar.css">
    <link rel="stylesheet" href="assets/css/hero.css">
    <link rel="stylesheet" href="assets/css/animations.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/responsive.css">

    <?php if (($_GET['pagina'] ?? 'inicio') === 'detalle-terreno'): ?>

        <link rel="stylesheet" href="assets/css/detalle-terreno.css">

    <?php endif; ?>

    <?php if (($_GET['pagina'] ?? 'inicio') === 'nosotros'): ?>

        <link rel="stylesheet" href="assets/css/nosotros.css">

    <?php endif; ?>

    <?php if (($_GET['pagina'] ?? 'inicio') === 'contacto'): ?>

        <link rel="stylesheet" href="assets/css/contacto.css">

    <?php endif; ?>

</head>
