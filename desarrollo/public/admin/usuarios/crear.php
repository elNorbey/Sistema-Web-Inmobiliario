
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
    exit('No tienes permisos para crear usuarios.');
}

// ==========================================
// CONEXIÓN A MYSQL
// ==========================================

require_once __DIR__ . '/../../../config/conexion.php';

// Token CSRF
if (empty($_SESSION['usuario_crear_csrf'])) {
    $_SESSION['usuario_crear_csrf'] = bin2hex(random_bytes(32));
}

// ==========================================
// VARIABLES DEL FORMULARIO
// ==========================================

$errores = [];

$form = [
    'nombre_completo' => '',
    'correo' => '',
    'rol' => 'editor'
];

// ==========================================
// PROCESAR FORMULARIO
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $form['nombre_completo'] = is_string($_POST['nombre_completo'] ?? null)
        ? trim($_POST['nombre_completo'])
        : '';

    $form['correo'] = is_string($_POST['correo'] ?? null)
        ? strtolower(trim($_POST['correo']))
        : '';

    $form['rol'] = is_string($_POST['rol'] ?? null)
        ? trim($_POST['rol'])
        : '';

    $contrasena = is_string($_POST['contrasena'] ?? null)
        ? $_POST['contrasena']
        : '';

    $confirmarContrasena = is_string($_POST['confirmar_contrasena'] ?? null)
        ? $_POST['confirmar_contrasena']
        : '';

    // ======================================
    // VALIDAR TOKEN CSRF
    // ======================================

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['usuario_crear_csrf'], $token)
    ) {
        $errores[] = 'La solicitud no es válida. Recarga la página.';
    }

    // ======================================
    // VALIDAR NOMBRE
    // ======================================

    if (
        $form['nombre_completo'] === '' ||
        strlen($form['nombre_completo']) > 150
    ) {
        $errores[] = 'Ingresa un nombre completo válido.';
    }

    // ======================================
    // VALIDAR CORREO
    // ======================================

    if (
        !filter_var($form['correo'], FILTER_VALIDATE_EMAIL) ||
        strlen($form['correo']) > 150
    ) {
        $errores[] = 'Ingresa un correo electrónico válido.';
    }

    // ======================================
    // VALIDAR CONTRASEÑA
    // ======================================

    if (strlen($contrasena) < 12 || strlen($contrasena) > 200) {
        $errores[] = 'La contraseña debe tener entre 12 y 200 caracteres.';
    }

    if ($contrasena !== $confirmarContrasena) {
        $errores[] = 'Las contraseñas no coinciden.';
    }

    // ======================================
    // VALIDAR ROL
    // ======================================

    $rolesPermitidos = [
        'administrador',
        'editor'
    ];

    if (!in_array($form['rol'], $rolesPermitidos, true)) {
        $errores[] = 'Selecciona un rol válido.';
    }

    // ======================================
    // REGISTRAR USUARIO
    // ======================================

    if (empty($errores)) {

        try {

            $passwordHash = password_hash(
                $contrasena,
                PASSWORD_DEFAULT
            );

            $sql = "
                INSERT INTO usuarios_admin (
                    nombre_completo,
                    correo,
                    password_hash,
                    rol,
                    activo
                )
                VALUES (
                    :nombre,
                    :correo,
                    :password_hash,
                    :rol,
                    1
                )
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                'nombre' => $form['nombre_completo'],
                'correo' => $form['correo'],
                'password_hash' => $passwordHash,
                'rol' => $form['rol']
            ]);

            header('Location: index.php?creado=1');
            exit;

        } catch (PDOException $e) {

            // Correo duplicado
            if ($e->getCode() === '23000') {

                $errores[] = 'Ya existe una cuenta registrada con ese correo electrónico.';

            } else {

                error_log(
                    'Error al crear usuario: ' . $e->getMessage()
                );

                $errores[] = 'No fue posible crear el usuario. Intenta nuevamente.';

            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Registrar usuario | CJINVERSIONES</title>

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

                <a href="index.php" class="admin-menu-item activo">
                    <span>♙</span>
                    Usuarios
                </a>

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
                            $_SESSION['logout_csrf'] ?? '',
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

        <main class="admin-main admin-formulario-pagina">

            <header class="admin-header">

                <div>

                    <p class="admin-header-etiqueta">
                        CONFIGURACIÓN DEL SISTEMA
                    </p>

                    <h1>Registrar usuario</h1>

                </div>

                <a href="index.php" class="admin-btn-secundario">
                    ← Volver al listado
                </a>

            </header>


            <section class="admin-formulario-contenedor">

                <div class="admin-formulario-encabezado">

                    <h2>Información de la cuenta</h2>

                    <p>
                        Registra un nuevo usuario para acceder al
                        panel administrativo de CJINVERSIONES.
                    </p>

                </div>


                <!-- MENSAJES DE ERROR -->

                <?php if (!empty($errores)): ?>

                    <div class="admin-formulario-error">

                        <?php foreach ($errores as $error): ?>

                            <p>
                                <?= htmlspecialchars(
                                    $error,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </p>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>


                <form method="POST" action="crear.php">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                            $_SESSION['usuario_crear_csrf'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                    >


                    <!-- INFORMACIÓN PERSONAL -->

                    <div class="admin-form-seccion">

                        <h3>Datos del usuario</h3>

                        <div class="admin-form-grid">

                            <div class="admin-form-grupo admin-form-completo">

                                <label for="nombre_completo">
                                    Nombre completo *
                                </label>

                                <input
                                    type="text"
                                    id="nombre_completo"
                                    name="nombre_completo"
                                    maxlength="150"
                                    value="<?= htmlspecialchars(
                                        $form['nombre_completo'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                                    placeholder="Nombre y apellidos"
                                    required
                                >

                            </div>


                            <div class="admin-form-grupo admin-form-completo">

                                <label for="correo">
                                    Correo electrónico *
                                </label>

                                <input
                                    type="email"
                                    id="correo"
                                    name="correo"
                                    maxlength="150"
                                    value="<?= htmlspecialchars(
                                        $form['correo'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                                    placeholder="usuario@correo.com"
                                    autocomplete="off"
                                    required
                                >

                            </div>

                        </div>

                    </div>


                    <!-- SEGURIDAD -->

                    <div class="admin-form-seccion">

                        <h3>Seguridad de la cuenta</h3>

                        <div class="admin-form-grid">

                            <div class="admin-form-grupo">

                                <label for="contrasena">
                                    Contraseña inicial *
                                </label>

                                <input
                                    type="password"
                                    id="contrasena"
                                    name="contrasena"
                                    minlength="12"
                                    maxlength="200"
                                    autocomplete="new-password"
                                    placeholder="Mínimo 12 caracteres"
                                    required
                                >

                                <small>
                                    Utiliza una contraseña única y difícil de adivinar.
                                </small>

                            </div>


                            <div class="admin-form-grupo">

                                <label for="confirmar_contrasena">
                                    Confirmar contraseña *
                                </label>

                                <input
                                    type="password"
                                    id="confirmar_contrasena"
                                    name="confirmar_contrasena"
                                    minlength="12"
                                    maxlength="200"
                                    autocomplete="new-password"
                                    placeholder="Repite la contraseña"
                                    required
                                >

                            </div>

                        </div>

                    </div>


                    <!-- PERMISOS -->

                    <div class="admin-form-seccion">

                        <h3>Permisos del usuario</h3>

                        <div class="admin-form-grid">

                            <div class="admin-form-grupo admin-form-completo">

                                <label for="rol">
                                    Rol de usuario *
                                </label>

                                <select id="rol" name="rol" required>

                                    <option
                                        value="editor"
                                        <?= $form['rol'] === 'editor' ? 'selected' : '' ?>
                                    >
                                        Editor
                                    </option>

                                    <option
                                        value="administrador"
                                        <?= $form['rol'] === 'administrador' ? 'selected' : '' ?>
                                    >
                                        Administrador
                                    </option>

                                </select>

                                <small>
                                    Los administradores pueden gestionar usuarios
                                    y eliminar propiedades. Los editores pueden
                                    registrar y modificar propiedades y fotografías.
                                </small>

                            </div>

                        </div>

                    </div>


                    <!-- BOTONES -->

                    <div class="admin-formulario-acciones">

                        <a href="index.php" class="admin-btn-secundario">
                            Cancelar
                        </a>

                        <button
                            type="submit"
                            class="admin-btn-principal"
                        >
                            Registrar usuario
                        </button>

                    </div>

                </form>

            </section>


            <footer class="admin-footer">
                © <?= date('Y') ?> CJINVERSIONES. Todos los derechos reservados.
            </footer>

        </main>

    </div>

</body>
</html>
