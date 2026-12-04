
<?php

session_start();

// Proteger el acceso al dashboard
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Generar token para cerrar sesión de forma segura
if (empty($_SESSION['logout_csrf'])) {
    $_SESSION['logout_csrf'] = bin2hex(random_bytes(32));
}

// Conexión con MySQL
require_once __DIR__ . '/../../config/conexion.php';

// Obtener estadísticas de los terrenos
$sqlEstadisticas = "
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN publicado = 1 THEN 1 ELSE 0 END) AS publicados,
        SUM(CASE WHEN publicado = 1 AND destacado = 1 THEN 1 ELSE 0 END) AS destacados,
        SUM(CASE WHEN estado_comercial = 'disponible' THEN 1 ELSE 0 END) AS disponibles,
        SUM(CASE WHEN estado_comercial = 'reservado' THEN 1 ELSE 0 END) AS reservados,
        SUM(CASE WHEN estado_comercial = 'vendido' THEN 1 ELSE 0 END) AS vendidos
    FROM terrenos
";

$estadisticas = $pdo->query($sqlEstadisticas)->fetch();

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | CJINVERSIONES</title>

    <link rel="stylesheet" href="../assets/css/admin.css">

</head>

<body class="admin-body">

    <div class="admin-layout">

        <!-- MENÚ LATERAL -->
        <aside class="admin-sidebar">

            <div class="admin-logo">
                <h2>CJINVERSIONES</h2>
                <p>Panel administrativo</p>
            </div>

            <nav class="admin-menu">

                <p class="admin-menu-titulo">PRINCIPAL</p>

                <a href="dashboard.php" class="admin-menu-item activo">
                    <span>▦</span>
                    Resumen
                </a>

                <p class="admin-menu-titulo">GESTIÓN</p>

                <div class="admin-menu-item pendiente">
                    <span>⌂</span>
                    Terrenos
                    <small>Próximamente</small>
                </div>

                <div class="admin-menu-item pendiente">
                    <span>▧</span>
                    Fotografías
                    <small>Próximamente</small>
                </div>

                <div class="admin-menu-item pendiente">
                    <span>★</span>
                    Destacados
                    <small>Próximamente</small>
                </div>

                <p class="admin-menu-titulo">SISTEMA</p>

                <div class="admin-menu-item pendiente">
                    <span>♙</span>
                    Usuarios
                    <small>Próximamente</small>
                </div>

            </nav>

            <div class="admin-sidebar-footer">

                <a href="../index.php" target="_blank">
                    Ver sitio público ↗
                </a>

                <form action="logout.php" method="POST" class="admin-logout-form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['logout_csrf'], ENT_QUOTES, 'UTF-8') ?>"
                    >

                    <button type="submit" class="admin-logout-btn">
                        ↪ Cerrar sesión
                    </button>

                </form>

            </div>

        </aside>


        <!-- CONTENIDO PRINCIPAL -->
        <main class="admin-main">

            <header class="admin-header">

                <div>
                    <p class="admin-header-etiqueta">PANEL DE CONTROL</p>
                    <h1>Dashboard</h1>
                </div>

                <div class="admin-usuario">

                    <div class="admin-avatar">
                        <?= strtoupper(substr($_SESSION['admin_nombre'] ?? 'A', 0, 1)) ?>
                    </div>

                    <div>
                        <strong>
                            <?= htmlspecialchars($_SESSION['admin_nombre'] ?? 'Administrador', ENT_QUOTES, 'UTF-8') ?>
                        </strong>

                        <small>
                            <?= htmlspecialchars($_SESSION['admin_rol'] ?? 'administrador', ENT_QUOTES, 'UTF-8') ?>
                        </small>
                    </div>

                </div>

            </header>


            <!-- BIENVENIDA -->
            <section class="admin-bienvenida">

                <div>
                    <h2>¡Bienvenido al panel administrativo!</h2>

                    <p>
                        Desde aquí podrás administrar las propiedades
                        y mantener actualizado el catálogo de CJINVERSIONES.
                    </p>
                </div>

                <div class="admin-bienvenida-icono">
                    ◆
                </div>

            </section>


            <!-- ESTADÍSTICAS -->
            <section class="admin-estadisticas">

                <div class="admin-seccion-encabezado">
                    <h2>Resumen de propiedades</h2>
                    <p>Estado general de los terrenos registrados.</p>
                </div>


                <div class="admin-estadisticas-grid">

                    <article class="admin-stat-card">

                        <span class="admin-stat-icono">▦</span>

                        <p>Total de terrenos</p>

                        <strong>
                            <?= (int)$estadisticas['total'] ?>
                        </strong>

                    </article>


                    <article class="admin-stat-card">

                        <span class="admin-stat-icono">✓</span>

                        <p>Publicados</p>

                        <strong>
                            <?= (int)$estadisticas['publicados'] ?>
                        </strong>

                    </article>


                    <article class="admin-stat-card">

                        <span class="admin-stat-icono">★</span>

                        <p>Destacados</p>

                        <strong>
                            <?= (int)$estadisticas['destacados'] ?>
                        </strong>

                    </article>


                    <article class="admin-stat-card">

                        <span class="admin-stat-icono">⌂</span>

                        <p>Disponibles</p>

                        <strong>
                            <?= (int)$estadisticas['disponibles'] ?>
                        </strong>

                    </article>


                    <article class="admin-stat-card">

                        <span class="admin-stat-icono">◷</span>

                        <p>Reservados</p>

                        <strong>
                            <?= (int)$estadisticas['reservados'] ?>
                        </strong>

                    </article>


                    <article class="admin-stat-card">

                        <span class="admin-stat-icono">◆</span>

                        <p>Vendidos</p>

                        <strong>
                            <?= (int)$estadisticas['vendidos'] ?>
                        </strong>

                    </article>

                </div>

            </section>


            <!-- ACCESOS RÁPIDOS -->
            <section class="admin-accesos">

                <div class="admin-seccion-encabezado">
                    <h2>Gestión del sistema</h2>
                    <p>Próximas herramientas administrativas.</p>
                </div>

                <div class="admin-accesos-grid">

                    <article class="admin-acceso-card">

                        <span>⌂</span>

                        <h3>Gestión de terrenos</h3>

                        <p>
                            Registra, modifica y administra las propiedades.
                        </p>

                        <small>En desarrollo</small>

                    </article>


                    <article class="admin-acceso-card">

                        <span>▧</span>

                        <h3>Galerías fotográficas</h3>

                        <p>
                            Administra las imágenes y portadas de cada terreno.
                        </p>

                        <small>En desarrollo</small>

                    </article>


                    <article class="admin-acceso-card">

                        <span>★</span>

                        <h3>Terrenos destacados</h3>

                        <p>
                            Selecciona las propiedades que aparecerán en Inicio.
                        </p>

                        <small>En desarrollo</small>

                    </article>

                </div>

            </section>


            <footer class="admin-footer">
                © <?= date('Y') ?> CJINVERSIONES. Todos los derechos reservados.
            </footer>

        </main>

    </div>

</body>
</html>
