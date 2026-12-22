-- Tabla para limitar intentos fallidos de inicio de sesión administrativo.
-- Ejecutar una sola vez sobre cjinversiones_db.
CREATE TABLE IF NOT EXISTS admin_login_intentos (
    clave_hash CHAR(64) NOT NULL,
    intentos INT UNSIGNED NOT NULL DEFAULT 0,
    ventana_inicio DATETIME NOT NULL,
    bloqueado_hasta DATETIME NULL,
    PRIMARY KEY (clave_hash),
    INDEX idx_admin_login_bloqueado (bloqueado_hasta),
    INDEX idx_admin_login_ventana (ventana_inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
