
<?php

// La sesión se inicializa de forma centralizada en verificar-sesion.php.

// Verificar estado y permisos actuales de la cuenta
require_once __DIR__ . '/../includes/verificar-sesion.php';

// ==========================================
// PROTEGER EL ACCESO
// SOLO ADMINISTRADORES
// ==========================================

if (
    !isset($_SESSION['admin_id']) ||
    ($_SESSION['admin_rol'] ?? '') !== 'administrador'
) {
    http_response_code(403);
    exit('No tienes permisos para administrar usuarios.');
}

// ==========================================
// CONEXIÓN A MYSQL
// ==========================================

require_once __DIR__ . '/../../../config/conexion.php';

// Token para cerrar sesión
if (empty($_SESSION['logout_csrf'])) {
    $_SESSION['logout_csrf'] = bin2hex(random_bytes(32));
}

// Token para activar o desactivar usuarios
if (empty($_SESSION['usuario_estado_csrf'])) {
    $_SESSION['usuario_estado_csrf'] = bin2hex(random_bytes(32));
}

// ==========================================
// CONSULTAR USUARIOS
// ==========================================

$sql = "
    SELECT
        id,
        nombre_completo,
        correo,
        rol,
        activo,
        ultimo_acceso,
        fecha_creacion
    FROM usuarios_admin
    ORDER BY fecha_creacion DESC, id DESC
";

$usuarios = $pdo->query($sql)->fetchAll();

$totalUsuarios = count($usuarios);

$creado = isset($_GET['creado'])
    && $_GET['creado'] === '1';

    // Resultado de activar o desactivar
    $estadoUsuario = $_GET['estado'] ?? '';

    $errorUsuario = $_GET['error'] ?? '';

?>



<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestión de usuarios | CJINVERSIONES</title>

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

                <a href="../terrenos/index.php" class="admin-menu-item">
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
                        value="<?= htmlspecialchars(
                            $_SESSION['logout_csrf'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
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
                        CONFIGURACIÓN DEL SISTEMA
                    </p>

                    <h1>Usuarios</h1>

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

                        <small>Administrador</small>

                    </div>

                </div>

            </header>

            <?php if ($creado): ?>

                <div class="admin-mensaje-exito">
                    ¡El usuario se registró correctamente!
               </div>

            <?php endif; ?>

            <?php if ($estadoUsuario === 'activado'): ?>

                <div class="admin-mensaje-exito">
                    El usuario se activó correctamente.
                </div>

            <?php elseif ($estadoUsuario === 'desactivado'): ?>

                <div class="admin-mensaje-exito">
                El usuario se desactivó correctamente.
                </div>

            <?php endif; ?>


            <?php

            $mensajesError = [
                'cuenta_propia' => 'No puedes desactivar tu propia cuenta.',
                'ultimo_administrador' => 'No puedes desactivar al último administrador activo.',
                'usuario_no_encontrado' => 'El usuario seleccionado no existe.',
                'operacion' => 'No fue posible cambiar el estado del usuario.'
            ];

            ?>

            <?php if (isset($mensajesError[$errorUsuario])): ?>

                <div class="admin-formulario-error">
                    <?= htmlspecialchars(
                        $mensajesError[$errorUsuario],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </div>

            <?php endif; ?>


            <!-- ENCABEZADO DEL LISTADO -->

            <section class="admin-listado-encabezado">

                <div>

                    <h2>Usuarios del sistema</h2>

                    <p>
                        Administra las cuentas que tienen acceso
                        al panel de CJINVERSIONES.
                    </p>

                </div>

                <div class="admin-total-terrenos">

                    <strong><?= $totalUsuarios ?></strong>

                    <span>
                        <?= $totalUsuarios === 1
                            ? 'usuario registrado'
                            : 'usuarios registrados' ?>
                    </span>

                </div>

                <a href="crear.php" class="admin-btn-nuevo-terreno">
                    + Registrar usuario
                </a>

            </section>


            <!-- TABLA DE USUARIOS -->

            <section class="admin-tabla-contenedor">

                <div class="admin-tabla-encabezado">

                    <h3>Directorio de usuarios</h3>

                    <p>
                        Consulta los roles, estados y últimos accesos.
                    </p>

                </div>

                <div class="admin-tabla-scroll">

                    <table class="admin-tabla-terrenos">

                        <thead>

                            <tr>
                                <th>Nombre completo</th>
                                <th>Correo electrónico</th>
                                <th>Rol</th>
                                <th>Estado</th>
                                <th>Último acceso</th>
                                <th>Acciones</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php if (!empty($usuarios)): ?>

                                <?php foreach ($usuarios as $usuario): ?>

                                    <tr>

                                        <td>

                                            <strong>
                                                <?= htmlspecialchars(
                                                    $usuario['nombre_completo'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </strong>

                                            <br>

                                            <small>
                                                ID: <?= (int)$usuario['id'] ?>
                                            </small>

                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $usuario['correo'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>

                                            <?php if ($usuario['rol'] === 'administrador'): ?>

                                                <span class="admin-etiqueta-estado estado-destacado">
                                                    Administrador
                                                </span>

                                            <?php else: ?>

                                                <span class="admin-etiqueta-estado estado-normal">
                                                    Editor
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td>

                                            <?php if ((int)$usuario['activo'] === 1): ?>

                                                <span class="admin-etiqueta-estado estado-publicado">
                                                    Activo
                                                </span>

                                            <?php else: ?>

                                                <span class="admin-etiqueta-estado estado-borrador">
                                                    Inactivo
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td>

                                            <?php if (!empty($usuario['ultimo_acceso'])): ?>

                                                <?= htmlspecialchars(
                                                    date(
                                                        'd/m/Y H:i',
                                                        strtotime($usuario['ultimo_acceso'])
                                                    ),
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>

                                            <?php else: ?>

                                                <span>Sin iniciar sesión</span>

                                            <?php endif; ?>

                                        </td>

                                        <td>

                                            <div class="admin-acciones-terreno">

                                                <a
                                                    href="editar.php?id=<?= (int)$usuario['id'] ?>"
                                                    class="admin-btn-editar"
                                                >
                                                    ✎ Editar
                                                </a>

                                                <?php if ((int)$usuario['id'] !== (int)$_SESSION['admin_id']): ?>

                                                    <form
                                                        action="estado.php"
                                                        method="POST"
                                                        onsubmit="return confirm('¿Estás seguro de cambiar el estado de este usuario?');"
                                                    >

                                                        <input
                                                            type="hidden"
                                                            name="csrf_token"
                                                            value="<?= htmlspecialchars(
                                                                $_SESSION['usuario_estado_csrf'],
                                                                ENT_QUOTES,
                                                                'UTF-8'
                                                            ) ?>"
                                                        >

                                                        <input
                                                            type="hidden"
                                                            name="id"
                                                            value="<?= (int)$usuario['id'] ?>"
                                                        >

                                                        <input
                                                            type="hidden"
                                                            name="accion"
                                                            value="<?= (int)$usuario['activo'] === 1 ? 'desactivar' : 'activar' ?>"
                                                        >

                                                        <button
                                                            type="submit"
                                                            class="admin-btn-usuario-estado <?= (int)$usuario['activo'] === 1 ? 'desactivar' : 'activar' ?>"
                                                        >
                                                            <?= (int)$usuario['activo'] === 1 ? 'Desactivar' : 'Activar' ?>
                                                        </button>

                                                    </form>

                                                <?php else: ?>

                                                <small>Tu cuenta</small>

                                                <?php endif; ?>

                                            </div>

                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>

                                <tr>

                                    <td colspan="6" class="admin-tabla-vacia">

                                        <span>♙</span>

                                        <strong>
                                            No hay usuarios registrados.
                                        </strong>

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
