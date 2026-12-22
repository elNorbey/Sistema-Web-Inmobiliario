<?php
declare(strict_types=1);

/**
 * Configuración central de sesiones del panel administrativo.
 * Debe incluirse antes de cualquier session_start().
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    // No confiar en cabeceras X-Forwarded-Proto salvo que exista
    // una configuración explícita de proxy de confianza.
    $https = isset($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== ''
        && strtolower((string) $_SERVER['HTTPS']) !== 'off';

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    if (!session_start()) {
        http_response_code(500);
        exit('No fue posible iniciar una sesión segura.');
    }
}
