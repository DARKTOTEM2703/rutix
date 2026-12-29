-- 001_transiciones_indices.sql: define FSM y performance
START TRANSACTION;

CREATE TABLE IF NOT EXISTS estado_envio_transiciones ( -- Tabla de transiciones válidas
    id INT AUTO_INCREMENT PRIMARY KEY, -- PK autoincremental
    estado_origen VARCHAR(40) NOT NULL, -- Estado actual
    estado_destino VARCHAR(40) NOT NULL, -- Estado al que se permite pasar
    UNIQUE KEY u_origen_destino (estado_origen, estado_destino) -- Evita duplicados
);

INSERT IGNORE INTO
    estado_envio_transiciones (estado_origen, estado_destino)
VALUES ('Procesando', 'En tránsito'),
    ('En tránsito', 'En ruta'),
    ('En ruta', 'Entregado'),
    ('En ruta', 'Intento fallido'),
    ('Intento fallido', 'En ruta'),
    ('Procesando', 'Cancelado'),
    ('En tránsito', 'Cancelado'),
    ('En ruta', 'Cancelado'),
    ('Procesando','Recibido bodega'),
    ('Recibido bodega','En tránsito'),
    ('En tránsito','Cargado camión'),
    ('Cargado camión','En ruta');

-- Índices recomendados (crea sólo si no existen)
CREATE INDEX idx_envios_status_created ON envios (status, created_at);
-- Dashboards por estado/fecha
CREATE UNIQUE INDEX uidx_envios_tracking ON envios (tracking_number);
-- Garantiza tracking único
CREATE INDEX idx_envios_usuario_status ON envios (usuario_id, status);
-- Filtrado por cliente
CREATE INDEX idx_tracking_envio_created ON tracking_history (envio_id, created_at);
-- Último tracking

COMMIT;