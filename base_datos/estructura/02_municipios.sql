USE cjinversiones_db;

CREATE TABLE IF NOT EXISTS municipios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    departamento_id INT UNSIGNED NOT NULL,
    nombre VARCHAR(100) NOT NULL,

    UNIQUE (departamento_id, nombre),

    CONSTRAINT fk_municipios_departamentos
        FOREIGN KEY (departamento_id)
        REFERENCES departamentos(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_0900_ai_ci;