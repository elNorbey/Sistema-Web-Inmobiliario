
<?php

// Configurar sesión segura
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $https,
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();

// Si ya inició sesión, dirigir al dashboard
if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

// Conexión con MySQL
require_once __DIR__ . '/../../config/conexion.php';

// Crear token de seguridad CSRF
if (empty($_SESSION['admin_csrf'])) {
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
}

$error = '';

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['admin_csrf'], $token)
    ) {
        $error = 'La solicitud no es válida. Recarga la página.';

    } else {

        $correo = isset($_POST['correo']) && is_string($_POST['correo'])
            ? trim($_POST['correo'])
            : '';

        $contrasena = isset($_POST['contrasena']) && is_string($_POST['contrasena'])
            ? $_POST['contrasena']
            : '';

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || $contrasena === '') {

            $error = 'Correo electrónico o contraseña incorrectos.';

        } else {

            $sql = "
                SELECT
                    id,
                    nombre_completo,
                    correo,
                    password_hash,
                    rol,
                    activo
                FROM usuarios_admin
                WHERE correo = :correo
                LIMIT 1
            ";

            $stmt = $pdo->prepare($sql);
            $stmt->execute(['correo' => $correo]);

            $usuario = $stmt->fetch();

            if (
                $usuario &&
                (int)$usuario['activo'] === 1 &&
                password_verify($contrasena, $usuario['password_hash'])
            ) {

                // Regenerar ID para proteger la sesión
                session_regenerate_id(true);

                $_SESSION['admin_id'] = $usuario['id'];
                $_SESSION['admin_nombre'] = $usuario['nombre_completo'];
                $_SESSION['admin_rol'] = $usuario['rol'];

                // Registrar último acceso
                $actualizar = $pdo->prepare("
                    UPDATE usuarios_admin
                    SET ultimo_acceso = NOW()
                    WHERE id = :id
                ");

                $actualizar->execute([
                    'id' => $usuario['id']
                ]);

                // Ir al panel administrativo
                header('Location: dashboard.php');
                exit;

            } else {

                $error = 'Correo electrónico o contraseña incorrectos.';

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

    <title>Iniciar sesión | CJINVERSIONES</title>

    <link rel="stylesheet" href="../assets/css/admin.css">
</head>

<body>

    <main class="login-contenedor">

        <section class="login-tarjeta">

            <div class="login-encabezado">

                <h1>CJINVERSIONES</h1>

                <p>Panel administrativo</p>

            </div>

            <div class="login-contenido">

                <h2>Bienvenido</h2>

                <p>Ingresa tus credenciales para continuar.</p>

                <?php if ($error !== ''): ?>

                    <div class="login-error" role="alert">
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </div>

                <?php endif; ?>

                <form method="POST" action="login.php">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['admin_csrf'], ENT_QUOTES, 'UTF-8') ?>"
                    >

                    <div class="form-grupo">

                        <label for="correo">
                            Correo electrónico
                        </label>

                        <input
                            type="email"
                            id="correo"
                            name="correo"
                            placeholder="admin@cjinversiones.com"
                            autocomplete="username"
                            required
                        >

                    </div>

                    <div class="form-grupo">

                        <label for="contrasena">
                            Contraseña
                        </label>

                        <input
                            type="password"
                            id="contrasena"
                            name="contrasena"
                            placeholder="Ingresa tu contraseña"
                            autocomplete="current-password"
                            required
                        >

                    </div>

                    <button type="submit" class="login-boton">
                        Iniciar sesión
                    </button>

                </form>

            </div>

            <div class="login-footer">

                <p>© <?= date('Y') ?> CJINVERSIONES</p>

            </div>

        </section>

    </main>

</body>
</html>
