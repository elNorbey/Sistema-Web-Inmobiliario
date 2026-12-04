USE cjinversiones_db;

CREATE TABLE IF NOT EXISTS terrenos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    municipio_id INT UNSIGNED NOT NULL,

    titulo VARCHAR(150) NOT NULL,
    precio DECIMAL(12,2) NOT NULL,
    area_m2 DECIMAL(10,2) NOT NULL,

    tipo_uso VARCHAR(100),
    acceso VARCHAR(150),
    servicios TEXT,
    topografia VARCHAR(100),
    uso_suelo VARCHAR(100),

    descripcion TEXT,
    ideal_para TEXT,

    latitud DECIMAL(10,7) NULL,
    longitud DECIMAL(10,7) NULL,

    estado_comercial ENUM(
        'disponible',
        'reservado',
        'vendido'
    ) NOT NULL DEFAULT 'disponible',

    publicado TINYINT(1) NOT NULL DEFAULT 0,
    destacado TINYINT(1) NOT NULL DEFAULT 0,

    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_terrenos_municipios
    FOREIGN KEY (municipio_id)
    REFERENCES municipios(id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

    INDEX idx_terrenos_municipio (municipio_id),
    INDEX idx_terrenos_destacado (destacado),
    INDEX idx_terrenos_publicado (publicado)

) ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_0900_ai_ci;