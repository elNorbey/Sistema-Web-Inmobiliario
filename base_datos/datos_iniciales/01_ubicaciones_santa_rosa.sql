USE cjinversiones_db;

-- Registrar el departamento 
INSERT IGNORE INTO departamentos (nombre)
VALUES ('Santa Rosa');

-- Registrar sus municipios
INSERT IGNORE INTO municipios (departamento_id, nombre)
SELECT id, 'cuilapa'
FROM departamentos
WHERE nombre = 'Santa Rosa';

INSERT IGNORE INTO municipios (departamento_id, nombre)
SELECT id, 'Oratorio'
FROM departamentos
WHERE nombre = 'Santa Rosa';