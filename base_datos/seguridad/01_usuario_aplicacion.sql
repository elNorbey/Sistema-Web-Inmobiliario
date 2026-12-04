-- =========================================
-- USUARIO DE CONEXIÓN DE CJINVERSIONES
-- =========================================

CREATE USER IF NOT EXISTS 'cjinversiones_app'@'127.0.0.1'
IDENTIFIED BY 'REEMPLAZAR_POR_UNA_CONTRASENA_SEGURA';

-- Permisos exclusivos para nuestra base de datos
GRANT SELECT, INSERT, UPDATE, DELETE
ON cjinversiones_db.*
TO 'cjinversiones_app'@'127.0.0.1';

FLUSH PRIVILEGES;