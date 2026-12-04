USE cjinversiones_db;

CREATE TABLE IF NOT EXISTS fotos_terreno (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    terreno_id INT UNSIGNED NOT NULL,

    ruta_imagen VARCHAR(255) NOT NULL,
    texto_alternativo VARCHAR(200) NULL,

    orden INT UNSIGNED NOT NULL DEFAULT 0,
    es_portada TINYINT(1) NOT NULL DEFAULT 0,

    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_fotos_terrenos
    FOREIGN KEY (terreno_id)
    REFERENCES terrenos(id)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

    UNIQUE (terreno_id, orden),
    INDEX idx_fotos_terreno (terreno_id)
) ENGINE = InnoDB
DEFAULT CHARSET = utf8mb4
COLLATE = utf8mb4_0900_ai_ci;