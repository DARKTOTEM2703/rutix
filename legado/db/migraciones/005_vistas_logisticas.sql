START TRANSACTION;

-- Vista para repartidores con sus métricas de rendimiento
DROP VIEW IF EXISTS vista_repartidores_metricas;
CREATE VIEW vista_repartidores_metricas AS
SELECT 
    r.usuario_id,
    u.nombre_usuario,
    r.status,
    r.vehiculo,
    r.placa,
    r.capacidad_carga,
    COUNT(DISTINCT re.envio_id) AS total_envios_asignados,
    SUM(CASE WHEN e.status = 'Entregado' THEN 1 ELSE 0 END) AS total_entregados,
    SUM(CASE WHEN e.status = 'Entregado' AND e.urgent = 1 THEN 1 ELSE 0 END) AS urgentes_entregados,
    ROUND(AVG(CASE WHEN e.status = 'Entregado' THEN 
        TIMESTAMPDIFF(HOUR, re.fecha_asignacion, e.updated_at) ELSE NULL END), 2) AS tiempo_promedio_entrega_horas,
    COUNT(DISTINCT CASE WHEN e.status IN ('En tránsito', 'En ruta', 'Cargado camión') THEN e.id END) AS envios_activos
FROM 
    repartidores r
    LEFT JOIN usuarios u ON r.usuario_id = u.id
    LEFT JOIN repartidores_envios re ON r.usuario_id = re.usuario_id
    LEFT JOIN envios e ON re.envio_id = e.id
GROUP BY 
    r.usuario_id, u.nombre_usuario, r.status, r.vehiculo, r.placa, r.capacidad_carga;

-- Vista para bodega con detalles de repartidores
DROP VIEW IF EXISTS vista_bodega_envios_completa;
CREATE VIEW vista_bodega_envios_completa AS
SELECT 
    e.id, 
    e.tracking_number, 
    e.name AS cliente_nombre, 
    e.destination, 
    e.status, 
    e.created_at, 
    e.urgent,
    e.package_type,
    e.weight,
    re.usuario_id AS repartidor_id,
    u.nombre_usuario AS repartidor_nombre,
    r.vehiculo,
    r.placa,
    re.fecha_asignacion
FROM 
    envios e
    LEFT JOIN repartidores_envios re ON e.id = re.envio_id
    LEFT JOIN usuarios u ON re.usuario_id = u.id
    LEFT JOIN repartidores r ON u.id = r.usuario_id
WHERE 
    e.status IN ('Procesando', 'Recibido bodega', 'Cargado camión')
ORDER BY 
    e.urgent DESC, 
    e.created_at ASC;

-- Vista para repartidores con sus envíos pendientes
DROP VIEW IF EXISTS vista_repartidor_envios_pendientes;
CREATE VIEW vista_repartidor_envios_pendientes AS
SELECT 
    re.usuario_id AS repartidor_id,
    e.id AS envio_id,
    e.tracking_number,
    e.name AS cliente_nombre,
    e.phone AS cliente_telefono,
    e.destination,
    e.package_type,
    e.weight,
    e.urgent,
    e.status,
    e.created_at,
    re.fecha_asignacion
FROM 
    repartidores_envios re
    JOIN envios e ON re.envio_id = e.id
WHERE 
    e.status IN ('Cargado camión', 'En tránsito', 'En ruta')
ORDER BY 
    e.urgent DESC, 
    re.fecha_asignacion ASC;

-- Vista para estadísticas de dashboard
DROP VIEW IF EXISTS vista_dashboard_estadisticas;
CREATE VIEW vista_dashboard_estadisticas AS
SELECT
    COUNT(DISTINCT e.id) AS total_envios,
    SUM(CASE WHEN e.status = 'Procesando' THEN 1 ELSE 0 END) AS procesando,
    SUM(CASE WHEN e.status = 'Recibido bodega' THEN 1 ELSE 0 END) AS en_bodega,
    SUM(CASE WHEN e.status = 'Cargado camión' THEN 1 ELSE 0 END) AS cargados,
    SUM(CASE WHEN e.status = 'En tránsito' THEN 1 ELSE 0 END) AS en_transito,
    SUM(CASE WHEN e.status = 'En ruta' THEN 1 ELSE 0 END) AS en_ruta,
    SUM(CASE WHEN e.status = 'Entregado' THEN 1 ELSE 0 END) AS entregados,
    SUM(CASE WHEN e.status = 'Cancelado' THEN 1 ELSE 0 END) AS cancelados,
    SUM(CASE WHEN e.urgent = 1 THEN 1 ELSE 0 END) AS urgentes,
    SUM(CASE WHEN DATE(e.created_at) = CURDATE() THEN 1 ELSE 0 END) AS creados_hoy,
    SUM(CASE WHEN e.status = 'Entregado' AND DATE(e.updated_at) = CURDATE() THEN 1 ELSE 0 END) AS entregados_hoy,
    COUNT(DISTINCT re.usuario_id) AS repartidores_activos,
    AVG(CASE WHEN e.status = 'Entregado' THEN 
        TIMESTAMPDIFF(HOUR, e.created_at, e.updated_at) ELSE NULL END) AS tiempo_promedio_entrega_horas
FROM 
    envios e
    LEFT JOIN repartidores_envios re ON e.id = re.envio_id AND 
        re.usuario_id IN (SELECT usuario_id FROM repartidores WHERE status = 'activo');

COMMIT;