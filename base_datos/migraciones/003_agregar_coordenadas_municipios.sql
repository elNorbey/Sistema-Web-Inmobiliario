USE cjinversiones_db;

ALTER TABLE municipios
ADD COLUMN latitud_centro DECIMAL(10,7) NULL,
ADD COLUMN longitud_centro DECIMAL(10,7) NULL;

-- Centro de Cuilapa
UPDATE municipios m
INNER JOIN departamentos d
    ON d.id = m.departamento_id
SET
    m.latitud_centro = 14.2771900,
    m.longitud_centro = -90.2992000
WHERE m.nombre = 'Cuilapa'
AND d.nombre = 'Santa Rosa';

-- Centro de Oratorio
UPDATE municipios m
INNER JOIN departamentos d
    ON d.id = m.departamento_id
SET
    m.latitud_centro = 14.2320972,
    m.longitud_centro = -90.1829333
WHERE m.nombre = 'Oratorio'
AND d.nombre = 'Santa Rosa';