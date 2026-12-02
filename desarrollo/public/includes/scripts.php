<script>
    const menuToggle = document.querySelector('.menu-toggle');
    const menu = document.querySelector('.navbar ul');

    menuToggle.addEventListener('click', () => {
        menu.classList.toggle('menu-abierto');

        if (menu.classList.contains('menu-abierto')) {
            menuToggle.textContent = '✕';
            menuToggle.setAttribute('aria-label', 'Cerrar menú');
        } else {
            menuToggle.textContent = '☰';
            menuToggle.setAttribute('aria-label', 'Abrir menú');
        }
    });
</script>

<?php if (($_GET['pagina'] ?? 'inicio') === 'detalle-terreno'): ?>

    <script src="assets/js/detalle-terreno.js"></script>

<?php endif; ?>