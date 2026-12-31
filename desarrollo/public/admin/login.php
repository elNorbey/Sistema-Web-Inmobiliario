<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/iniciar-sesion.php';
require_once __DIR__ . '/../../config/conexion.php';

const LOGIN_MAX_INTENTOS_CORREO_IP = 5;
const LOGIN_MAX_INTENTOS_IP = 10;
const LOGIN_MINUTOS_VENTANA = 15;
const LOGIN_MINUTOS_BLOQUEO = 15;

/** Devuelve claves irreversibles para limitar por IP y por IP+correo. */
function obtenerClavesIntentos(string $ip, string $correo): array
{
    $claves = [
        hash('sha256', 'ip:' . $ip) => LOGIN_MAX_INTENTOS_IP,
    ];

    if ($correo !== '') {
        $claves[hash('sha256', 'ip-correo:' . $ip . ':' . strtolower($correo))] = LOGIN_MAX_INTENTOS_CORREO_IP;
    }

    ksort($claves, SORT_STRING);
    return $claves;
}

/** Crea los contadores si no existen y bloquea sus filas para lectura segura. */
function bloquearFilasIntentos(PDO $pdo, array $claves): array
{
    foreach (array_keys($claves) as $clave) {
        $insertar = $pdo->prepare(
            'INSERT INTO admin_login_intentos (clave_hash, intentos, ventana_inicio)
             VALUES (:clave, 0, NOW())
             ON DUPLICATE KEY UPDATE clave_hash = VALUES(clave_hash)'
        );
        $insertar->execute(['clave' => $clave]);
    }

    $estados = [];
    $consulta = $pdo->prepare(
        'SELECT intentos,
                (ventana_inicio < DATE_SUB(NOW(), INTERVAL ' . LOGIN_MINUTOS_VENTANA . ' MINUTE)) AS ventana_expirada,
                (bloqueado_hasta IS NOT NULL AND bloqueado_hasta > NOW()) AS bloqueado
         FROM admin_login_intentos
         WHERE clave_hash = :clave
         FOR UPDATE'
    );

    foreach (array_keys($claves) as $clave) {
        $consulta->execute(['clave' => $clave]);
        $estado = $consulta->fetch(PDO::FETCH_ASSOC);
        if (!$estado) {
            throw new RuntimeException('No fue posible consultar el contador de intentos.');
        }
        $estados[] = $estado;
    }

    return $estados;
}

/** Comprueba si la IP o la combinación IP+correo sigue bloqueada. */
function estaBloqueado(PDO $pdo, array $claves): bool
{
    $pdo->beginTransaction();
    try {
        $estados = bloquearFilasIntentos($pdo, $claves);
        $bloqueado = false;
        foreach ($estados as $estado) {
            if ((int) $estado['bloqueado'] === 1) {
                $bloqueado = true;
                break;
            }
        }
        $pdo->commit();
        return $bloqueado;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/** Registra un fallo en todos los contadores de forma transaccional. */
function registrarIntentoFallido(PDO $pdo, array $claves): void
{
    $pdo->beginTransaction();
    try {
        $estados = bloquearFilasIntentos($pdo, $claves);
        $actualizar = $pdo->prepare(
            'UPDATE admin_login_intentos
             SET intentos = :intentos,
                 ventana_inicio = IF(:expirada = 1, NOW(), ventana_inicio),
                 bloqueado_hasta = IF(:bloquear = 1, DATE_ADD(NOW(), INTERVAL ' . LOGIN_MINUTOS_BLOQUEO . ' MINUTE), NULL)
             WHERE clave_hash = :clave'
        );

        $indice = 0;
        foreach ($claves as $clave => $limite) {
            $estado = $estados[$indice++];
            $expirada = (int) $estado['ventana_expirada'] === 1;
            $intentos = $expirada ? 1 : ((int) $estado['intentos'] + 1);
            $bloquear = $intentos >= $limite ? 1 : 0;

            $actualizar->execute([
                'intentos' => $intentos,
                'expirada' => $expirada ? 1 : 0,
                'bloquear' => $bloquear,
                'clave' => $clave,
            ]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/** Borra los contadores asociados después de un inicio de sesión correcto. */
function limpiarIntentos(PDO $pdo, array $claves): void
{
    $hashes = array_keys($claves);
    $marcadores = implode(',', array_fill(0, count($hashes), '?'));
    $stmt = $pdo->prepare("DELETE FROM admin_login_intentos WHERE clave_hash IN ($marcadores)");
    $stmt->execute($hashes);
}

if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

if (empty($_SESSION['admin_csrf']) || !is_string($_SESSION['admin_csrf'])) {
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['admin_csrf'], $token)) {
        $error = 'La solicitud no es válida. Recarga la página.';
    } else {
        $correo = isset($_POST['correo']) && is_string($_POST['correo'])
            ? trim($_POST['correo'])
            : '';
        $contrasena = isset($_POST['contrasena']) && is_string($_POST['contrasena'])
            ? $_POST['contrasena']
            : '';

        $ip = $_SERVER['REMOTE_ADDR'] ?? 'desconocida';
        if (!is_string($ip) || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            $ip = 'desconocida';
        }

        $correoValido = filter_var($correo, FILTER_VALIDATE_EMAIL) !== false;
        $claves = obtenerClavesIntentos($ip, $correoValido ? $correo : '');

        try {
            if (estaBloqueado($pdo, $claves)) {
                $error = 'Demasiados intentos fallidos. Espera 15 minutos antes de volver a intentarlo.';
            } elseif (!$correoValido || $contrasena === '') {
                registrarIntentoFallido($pdo, $claves);
                $error = 'Correo electrónico o contraseña incorrectos.';
            } else {
                $sql = '
                    SELECT id, nombre_completo, correo, password_hash, rol, activo
                    FROM usuarios_admin
                    WHERE correo = :correo
                    LIMIT 1
                ';
                $stmt = $pdo->prepare($sql);
                $stmt->execute(['correo' => $correo]);
                $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

                $rolesPermitidos = ['administrador', 'editor'];
                $credencialesValidas = $usuario
                    && (int) $usuario['activo'] === 1
                    && in_array($usuario['rol'], $rolesPermitidos, true)
                    && password_verify($contrasena, $usuario['password_hash']);

                if ($credencialesValidas) {
                    limpiarIntentos($pdo, $claves);

                    if (!session_regenerate_id(true)) {
                        http_response_code(500);
                        exit('No fue posible establecer una sesión segura.');
                    }

                    unset($_SESSION['admin_csrf']);
                    $_SESSION['admin_id'] = (int) $usuario['id'];
                    $_SESSION['admin_nombre'] = $usuario['nombre_completo'];
                    $_SESSION['admin_rol'] = $usuario['rol'];
                    $_SESSION['logout_csrf'] = bin2hex(random_bytes(32));

                    $actualizar = $pdo->prepare(
                        'UPDATE usuarios_admin SET ultimo_acceso = NOW() WHERE id = :id'
                    );
                    $actualizar->execute(['id' => $usuario['id']]);

                    header('Location: dashboard.php');
                    exit;
                }

                registrarIntentoFallido($pdo, $claves);
                $error = 'Correo electrónico o contraseña incorrectos.';
            }
        } catch (Throwable $e) {
            error_log('Error en protección de inicio de sesión: ' . $e->getMessage());
            http_response_code(503);
            $error = 'No fue posible procesar el inicio de sesión. Inténtalo más tarde.';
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
    <?php require __DIR__ . '/includes/favicon.php'; ?>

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
                        <label for="correo">Correo electrónico</label>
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
                        <label for="contrasena">Contraseña</label>
                        <input
                            type="password"
                            id="contrasena"
                            name="contrasena"
                            placeholder="Ingresa tu contraseña"
                            autocomplete="current-password"
                            required
                        >
                    </div>
                    <button type="submit" class="login-boton">Iniciar sesión</button>
                </form>
            </div>
            <div class="login-footer">
                <p>© <?= date('Y') ?> CJINVERSIONES</p>
            </div>
        </section>
    </main>
</body>
</html>
