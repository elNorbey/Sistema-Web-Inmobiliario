
<?php

// La sesión se inicializa de forma centralizada en verificar-sesion.php.

// Verificar estado y permisos actuales de la cuenta
require_once __DIR__ . '/../includes/verificar-sesion.php';

// ==========================================
// PROTEGER EL ACCESO
// ==========================================

if (
    !isset($_SESSION['admin_id']) ||
    ($_SESSION['admin_rol'] ?? '') !== 'administrador'
) {
    http_response_code(403);
    exit('No tienes permisos para editar usuarios.');
}

require_once __DIR__ . '/../../../config/conexion.php';

// ==========================================
// IDENTIFICAR USUARIO
// ==========================================

$idUsuario = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$idUsuario || $idUsuario < 1) {
    http_response_code(404);
    exit('Usuario no encontrado.');
}

$consulta = $pdo->prepare("
    SELECT id, nombre_completo, correo, rol, activo
    FROM usuarios_admin
    WHERE id = :id
    LIMIT 1
");

$consulta->execute([
    'id' => $idUsuario
]);

$usuario = $consulta->fetch();

if (!$usuario) {
    http_response_code(404);
    exit('Usuario no encontrado.');
}

// ==========================================
// TOKEN CSRF
// ==========================================

if (empty($_SESSION['usuario_editar_csrf'])) {
    $_SESSION['usuario_editar_csrf'] = bin2hex(random_bytes(32));
}

// ==========================================
// DATOS DEL FORMULARIO
// ==========================================

$form = [
    'nombre_completo' => $usuario['nombre_completo'],
    'correo' => $usuario['correo'],
    'rol' => $usuario['rol']
];

$errores = [];

$esPropiaCuenta = (int)$idUsuario === (int)($_SESSION['admin_id'] ?? 0);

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

    $confirmar = is_string($_POST['confirmar_contrasena'] ?? null)
        ? $_POST['confirmar_contrasena']
        : '';

    // Validar token
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['usuario_editar_csrf'], $token)
    ) {
        $errores[] = 'La solicitud no es válida. Recarga la página.';
    }

    if ($esPropiaCuenta) {
        $form['rol'] = $_SESSION['admin_rol'];
    }

    // Validar nombre
    $longitudNombre = preg_match_all('/./us', $form['nombre_completo']);

    if (
        $form['nombre_completo'] === '' ||
        $longitudNombre === false ||
        $longitudNombre > 150
    ) {
        $errores[] = 'Ingresa un nombre válido de máximo 150 caracteres.';
    }

    // Validar correo
    if (
        !filter_var($form['correo'], FILTER_VALIDATE_EMAIL) ||
        strlen($form['correo']) > 150
    ) {
        $errores[] = 'Ingresa un correo electrónico válido.';
    }

    // Validar rol
    if (!in_array($form['rol'], ['administrador', 'editor'], true)) {
        $errores[] = 'Selecciona un rol válido.';
    }

    // La contraseña es opcional al editar
    if ($contrasena !== '' || $confirmar !== '') {

        if (strlen($contrasena) < 12 || strlen($contrasena) > 200) {
            $errores[] = 'La contraseña debe tener entre 12 y 200 caracteres.';
        }

        if ($contrasena !== $confirmar) {
            $errores[] = 'Las contraseñas no coinciden.';
        }
    }

    // ======================================
    // ACTUALIZAR USUARIO
    // ======================================

    if (empty($errores)) {

        try {

            $pdo->beginTransaction();

            // Bloquear registros para proteger
            // al último administrador activo.
            $consultaUsuarios = $pdo->query("
                SELECT id, rol, activo
                FROM usuarios_admin
                ORDER BY id
                FOR UPDATE
            ");

            $usuariosBloqueados = $consultaUsuarios->fetchAll();

            $usuarioActual = null;

            foreach ($usuariosBloqueados as $registro) {

                if ((int)$registro['id'] === (int)$idUsuario) {
                    $usuarioActual = $registro;
                    break;
                }
            }

            if (!$usuarioActual) {
                throw new RuntimeException('usuario_no_encontrado');
            }

            // Si se modifica el rol de un administrador activo,
            // comprobar que quede otro administrador activo.
            if (
                !$esPropiaCuenta &&
                $usuarioActual['rol'] === 'administrador' &&
                $form['rol'] !== 'administrador' &&
                (int)$usuarioActual['activo'] === 1
            ) {

                $totalAdministradores = 0;

                foreach ($usuariosBloqueados as $registro) {

                    if (
                        $registro['rol'] === 'administrador' &&
                        (int)$registro['activo'] === 1
                    ) {
                        $totalAdministradores++;
                    }
                }

                if ($totalAdministradores <= 1) {
                    throw new RuntimeException('ultimo_administrador');
                }
            }

            // Preparar actualización
            if ($contrasena !== '') {

                $passwordHash = password_hash(
                    $contrasena,
                    PASSWORD_DEFAULT
                );

                $sql = "
                    UPDATE usuarios_admin SET
                        nombre_completo = :nombre,
                        correo = :correo,
                        rol = :rol,
                        password_hash = :password_hash
                    WHERE id = :id
                    LIMIT 1
                ";

                $datos = [
                    'nombre' => $form['nombre_completo'],
                    'correo' => $form['correo'],
                    'rol' => $form['rol'],
                    'password_hash' => $passwordHash,
                    'id' => $idUsuario
                ];

            } else {

                $sql = "
                    UPDATE usuarios_admin SET
                        nombre_completo = :nombre,
                        correo = :correo,
                        rol = :rol
                    WHERE id = :id
                    LIMIT 1
                ";

                $datos = [
                    'nombre' => $form['nombre_completo'],
                    'correo' => $form['correo'],
                    'rol' => $form['rol'],
                    'id' => $idUsuario
                ];
            }

            $actualizar = $pdo->prepare($sql);
            $actualizar->execute($datos);

            $pdo->commit();

            header('Location: index.php?actualizado=1');
            exit;

        } catch (RuntimeException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $mensajes = [
                'ultimo_administrador' =>
                    'No puedes quitar el rol al último administrador activo.',
                'usuario_no_encontrado' =>
                    'El usuario seleccionado ya no existe.'
            ];

            $errores[] = $mensajes[$e->getMessage()] ??
                'No fue posible actualizar el usuario.';

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($e->getCode() === '23000') {

                $errores[] = 'Ya existe una cuenta con ese correo electrónico.';

            } else {

                error_log('Error al editar usuario: ' . $e->getMessage());

                $errores[] = 'No fue posible actualizar el usuario.';
            }

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Error al editar usuario: ' . $e->getMessage());

            $errores[] = 'Ocurrió un error inesperado.';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Editar usuario | CJINVERSIONES</title>

    <link rel="stylesheet" href="../../assets/css/admin.css">

    <?php require __DIR__ . '/../includes/favicon.php'; ?>

</head>

<body class="admin-body">

    <div class="admin-layout">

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


        <main class="admin-main admin-formulario-pagina">

            <header class="admin-header">

                <div>

                    <p class="admin-header-etiqueta">
                        CONFIGURACIÓN DEL SISTEMA
                    </p>

                    <h1>Editar usuario</h1>

                </div>

                <a href="index.php" class="admin-btn-secundario">
                    ← Volver al listado
                </a>

            </header>


            <section class="admin-formulario-contenedor">

                <div class="admin-formulario-encabezado">

                    <h2>Información de la cuenta</h2>

                    <p>
                        Modifica los datos y permisos del usuario seleccionado.
                    </p>

                </div>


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


                <form
                    method="POST"
                    action="editar.php?id=<?= (int)$idUsuario ?>"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                            $_SESSION['usuario_editar_csrf'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                    >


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
                                    required
                                >

                            </div>

                        </div>

                    </div>


                    <div class="admin-form-seccion">

                        <h3>Seguridad de la cuenta</h3>

                        <div class="admin-form-grid">

                            <div class="admin-form-grupo">

                                <label for="contrasena">
                                    Nueva contraseña
                                </label>

                                <input
                                    type="password"
                                    id="contrasena"
                                    name="contrasena"
                                    minlength="12"
                                    maxlength="200"
                                    autocomplete="new-password"
                                    placeholder="Dejar vacío para conservarla"
                                >

                                <small>
                                    Solo escribe una contraseña si deseas cambiarla.
                                    Mínimo 12 caracteres.
                                </small>

                            </div>


                            <div class="admin-form-grupo">

                                <label for="confirmar_contrasena">
                                    Confirmar nueva contraseña
                                </label>

                                <input
                                    type="password"
                                    id="confirmar_contrasena"
                                    name="confirmar_contrasena"
                                    minlength="12"
                                    maxlength="200"
                                    autocomplete="new-password"
                                    placeholder="Repite la nueva contraseña"
                                >

                            </div>

                        </div>

                    </div>


                    <div class="admin-form-seccion">

                        <h3>Permisos del usuario</h3>

                        <div class="admin-form-grupo admin-form-completo">

                            <label for="rol">Rol de usuario *</label>

                            <?php if ($esPropiaCuenta): ?>

                                <input
                                    type="hidden"
                                    name="rol"
                                    value="<?= htmlspecialchars(
                                        $form['rol'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                                >

                                <input
                                    type="text"
                                    value="Administrador"
                                    disabled
                                >

                                <small>
                                    No puedes cambiar tu propio rol desde esta pantalla.
                                </small>

                            <?php else: ?>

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
                                    Los administradores gestionan usuarios y eliminan propiedades. Los editores administran propiedades
                                    y fotografías.
                                </small>

                            <?php endif; ?>

                        </div>

                    </div>


                    <div class="admin-formulario-acciones">

                        <a href="index.php" class="admin-btn-secundario">
                            Cancelar
                        </a>

                        <button
                            type="submit"
                            class="admin-btn-principal"
                        >
                            Guardar cambios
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
