
<?php

// La sesión se inicializa de forma centralizada en verificar-sesion.php.

// Verificar estado y permisos actuales de la cuenta
require_once __DIR__ . '/../includes/verificar-sesion.php';

// Proteger el acceso al módulo
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../login.php');
    exit;
}

// Generar token para cerrar sesión
if (empty($_SESSION['logout_csrf'])) {
    $_SESSION['logout_csrf'] = bin2hex(random_bytes(32));
}

// Token de seguridad para eliminar propiedades
if (empty($_SESSION['eliminar_terreno_csrf'])) {
    $_SESSION['eliminar_terreno_csrf'] = bin2hex(random_bytes(32));
}

// Conexión con MySQL
require_once __DIR__ . '/../../../config/conexion.php';

// Consultar todas las propiedades registradas
$sql = "
    SELECT
        t.id,
        t.titulo,
        t.precio,
        t.area_m2,
        t.estado_comercial,
        t.publicado,
        t.destacado,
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

    ORDER BY t.fecha_creacion DESC, t.id DESC
";

$terrenos = $pdo->query($sql)->fetchAll();

$totalTerrenos = count($terrenos);

$actualizado = isset($_GET['actualizado'])
    && $_GET['actualizado'] === '1';

// Resultado de la eliminación
$eliminado = isset($_GET['eliminado'])
    && $_GET['eliminado'] === '1';

$errorEliminar = isset($_GET['error'])
    && $_GET['error'] === 'eliminar';

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestión de propiedades | CJINVERSIONES</title>

    <link rel="stylesheet" href="../../assets/css/admin.css">

    <?php require __DIR__ . '/../includes/favicon.php'; ?>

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

                <a href="../dashboard.php" class="admin-menu-item">
                    <span>▦</span>
                    Resumen
                </a>

                <p class="admin-menu-titulo">GESTIÓN</p>

                <a href="index.php" class="admin-menu-item activo">
                    <span>⌂</span>
                    Propiedades
                </a>

                <p class="admin-menu-titulo">SISTEMA</p>

                <?php if (($_SESSION['admin_rol'] ?? '') === 'administrador'): ?>

                    <a href="../usuarios/index.php" class="admin-menu-item">
                        <span>♙</span>
                        Usuarios
                    </a>

                <?php endif; ?>

            </nav>

            <div class="admin-sidebar-footer">

                <a href="../../index.php" target="_blank" rel="noopener noreferrer">
                    Ver sitio público ↗
                </a>

                <form action="../logout.php" method="POST" class="admin-logout-form">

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

                    <p class="admin-header-etiqueta">
                        GESTIÓN DE PROPIEDADES
                    </p>

                    <h1>Propiedades</h1>

                </div>

                <div class="admin-usuario">

                    <div class="admin-avatar">
                        <?= htmlspecialchars(
                            strtoupper(substr($_SESSION['admin_nombre'] ?? 'A', 0, 1)),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </div>

                    <div>

                        <strong>
                            <?= htmlspecialchars(
                                $_SESSION['admin_nombre'] ?? 'Administrador',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </strong>

                        <small>
                            <?= htmlspecialchars(
                                $_SESSION['admin_rol'] ?? 'administrador',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </small>

                    </div>

                </div>

            </header>


            <?php if ($actualizado): ?>

                <div class="admin-mensaje-exito">
                    ¡Los datos de la propiedad se actualizaron correctamente!
                </div>

            <?php endif; ?>


            <?php if ($eliminado): ?>

                <div class="admin-mensaje-exito">
                    La propiedad, sus fotografías y sus videos se eliminaron correctamente.
                </div>

            <?php endif; ?>


            <?php if ($errorEliminar): ?>

                <div class="admin-formulario-error">
                    No fue posible eliminar la propiedad. Intenta nuevamente.
                </div>

            <?php endif; ?>


            <!-- ENCABEZADO DEL LISTADO -->
            <section class="admin-listado-encabezado">

                <div>

                    <h2>Propiedades registradas</h2>

                    <p>
                        Consulta y administra las propiedades de CJINVERSIONES.
                    </p>

                </div>

                <div class="admin-total-terrenos">

                    <strong><?= $totalTerrenos ?></strong>

                    <span>
                        <?= $totalTerrenos === 1
                            ? 'propiedad registrada'
                            : 'propiedades registradas' ?>
                    </span>

                </div>

                <a href="crear.php" class="admin-btn-nuevo-terreno">
                    + Registrar nueva propiedad
                </a>

            </section>


            <!-- TABLA DE PROPIEDADES -->
            <section class="admin-tabla-contenedor">

                <div class="admin-tabla-encabezado">

                    <h3>Inventario de propiedades</h3>

                    <p>
                        Aquí se muestran todas las propiedades,
                        incluyendo las que todavía no están publicadas.
                    </p>

                </div>

                <div class="admin-tabla-scroll">

                    <table class="admin-tabla-terrenos">

                        <thead>

                            <tr>

                                <th>Propiedad</th>
                                <th>Ubicación</th>
                                <th>Precio</th>
                                <th>Área</th>
                                <th>Estado</th>
                                <th>Publicación</th>
                                <th>Destacado</th>
                                <th>Acciones</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php if (!empty($terrenos)): ?>

                                <?php foreach ($terrenos as $terreno): ?>

                                    <tr>

                                        <td>

                                            <div class="admin-propiedad">

                                                <?php if (!empty($terreno['imagen_portada'])): ?>

                                                    <img
                                                        src="../../<?= htmlspecialchars(
                                                            $terreno['imagen_portada'],
                                                            ENT_QUOTES,
                                                            'UTF-8'
                                                        ) ?>"
                                                        alt=""
                                                    >

                                                <?php else: ?>

                                                    <div class="admin-imagen-vacia">
                                                        ▧
                                                    </div>

                                                <?php endif; ?>

                                                <div>

                                                    <strong>
                                                        <?= htmlspecialchars(
                                                            $terreno['titulo'],
                                                            ENT_QUOTES,
                                                            'UTF-8'
                                                        ) ?>
                                                    </strong>

                                                    <small>
                                                        ID: <?= (int)$terreno['id'] ?>
                                                    </small>

                                                </div>

                                            </div>

                                        </td>

                                        <td>

                                            <?= htmlspecialchars(
                                                $terreno['municipio'] . ', ' . $terreno['departamento'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                        </td>

                                        <td>
                                            Q <?= number_format((float)$terreno['precio'], 2) ?>
                                        </td>

                                        <td>
                                            <?= number_format((float)$terreno['area_m2'], 2) ?> m²
                                        </td>

                                        <td>

                                            <span class="admin-etiqueta-estado estado-<?= htmlspecialchars($terreno['estado_comercial'], ENT_QUOTES, 'UTF-8') ?>">

                                                <?= htmlspecialchars(
                                                    [
                                                        'disponible' => 'Disponible',
                                                        'reservado' => 'Reservada',
                                                        'vendido' => 'Vendida'
                                                    ][$terreno['estado_comercial']] ?? 'No disponible',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>

                                            </span>

                                        </td>

                                        <td>

                                            <?php if ((int)$terreno['publicado'] === 1): ?>

                                                <span class="admin-etiqueta-estado estado-publicado">
                                                    Publicada
                                                </span>

                                            <?php else: ?>

                                                <span class="admin-etiqueta-estado estado-borrador">
                                                    Borrador
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td>

                                            <?php if ((int)$terreno['destacado'] === 1): ?>

                                                <span class="admin-etiqueta-estado estado-destacado">
                                                    ★ Destacada
                                                </span>

                                            <?php else: ?>

                                                <span class="admin-etiqueta-estado estado-normal">
                                                    Normal
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td>

                                            <div class="admin-acciones-terreno">

                                                <a
                                                    href="editar.php?id=<?= (int)$terreno['id'] ?>"
                                                    class="admin-btn-editar"
                                                >
                                                    ✎ Editar
                                                </a>

                                                <a
                                                    href="fotografias.php?id=<?= (int)$terreno['id'] ?>"
                                                    class="admin-btn-fotografias"
                                                >
                                                    ▧ Administrar multimedia
                                                </a>

                                                <?php if (($_SESSION['admin_rol'] ?? '') === 'administrador'): ?>

                                                    <form
                                                        action="eliminar.php"
                                                        method="POST"
                                                        onsubmit="return confirm('¿Estás seguro de eliminar esta propiedad? También se eliminarán sus fotografías y videos. Esta acción no se puede deshacer.');"
                                                    >

                                                        <input
                                                            type="hidden"
                                                            name="csrf_token"
                                                            value="<?= htmlspecialchars(
                                                                $_SESSION['eliminar_terreno_csrf'],
                                                                ENT_QUOTES,
                                                                'UTF-8'
                                                            ) ?>"
                                                        >

                                                        <input
                                                            type="hidden"
                                                            name="id"
                                                            value="<?= (int)$terreno['id'] ?>"
                                                        >

                                                        <button
                                                            type="submit"
                                                            class="admin-btn-eliminar-terreno"
                                                        >
                                                            Eliminar propiedad
                                                        </button>

                                                    </form>

                                                <?php endif; ?>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>

                                    <td colspan="8" class="admin-tabla-vacia">

                                        <span>▧</span>

                                        <strong>
                                            Todavía no hay propiedades registradas
                                        </strong>

                                        <p>
                                            Cuando registres una propiedad,
                                            aparecerá aquí automáticamente.
                                        </p>

                                    </td>

                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>


            <footer class="admin-footer">
                © <?= date('Y') ?> CJINVERSIONES. Todos los derechos reservados.
            </footer>

        </main>

    </div>

</body>
</html>
