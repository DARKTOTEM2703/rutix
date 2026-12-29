-- Migración: Sistema completo de roles y permisos
START TRANSACTION;

-- Actualizar tabla roles con nuevos roles
INSERT IGNORE INTO roles (id, nombre, descripcion) VALUES
(1, 'admin', 'Administrador general del sistema'),
(2, 'cliente', 'Cliente que envía paquetes'),
(3, 'repartidor', 'Encargado de entregas'),
(4, 'bodeguista', 'Personal de bodega y recepción'),
(5, 'soporte', 'Atención al cliente y resolución de incidencias'),
(6, 'supervisor', 'Supervisor de operaciones'),
(7, 'contador', 'Manejo de facturación y finanzas'),
(8, 'super_admin', 'Super usuario programador - acceso total');

-- Renombrar id=4 si quedó “cliente_repartidor”
UPDATE roles SET nombre='bodeguista', descripcion='Personal de bodega'
WHERE id=4 AND (nombre='cliente_repartidor' OR nombre='cliente' OR nombre='repartidor');

-- Tabla de permisos específicos
CREATE TABLE IF NOT EXISTS permisos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    modulo VARCHAR(50) NOT NULL,
    accion VARCHAR(50) NOT NULL,
    descripcion VARCHAR(200),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_permiso (modulo, accion)
);

-- Insertar permisos por módulos
INSERT IGNORE INTO permisos (modulo, accion, descripcion) VALUES
-- Envíos
('envios', 'ver', 'Ver lista de envíos'),
('envios', 'crear', 'Crear nuevos envíos'),
('envios', 'editar', 'Modificar envíos existentes'),
('envios', 'eliminar', 'Eliminar envíos'),
('envios', 'asignar_repartidor', 'Asignar repartidores a envíos'),
('envios', 'cambiar_estado', 'Cambiar estado de envíos'),
('envios', 'ver_todos', 'Ver todos los envíos del sistema'),

-- Bodega
('bodega', 'recibir_paquetes', 'Recibir paquetes en bodega'),
('bodega', 'escanear', 'Escanear códigos QR/barras'),
('bodega', 'cargar_camion', 'Marcar paquetes como cargados'),
('bodega', 'inventario', 'Ver inventario de bodega'),

-- Repartidores
('repartidores', 'ver', 'Ver lista de repartidores'),
('repartidores', 'aprobar', 'Aprobar nuevos repartidores'),
('repartidores', 'suspender', 'Suspender repartidores'),
('repartidores', 'asignar_envios', 'Asignar envíos a repartidores'),

-- Clientes
('clientes', 'ver', 'Ver lista de clientes'),
('clientes', 'activar', 'Activar/desactivar clientes'),
('clientes', 'soporte', 'Brindar soporte a clientes'),

-- Facturación
('facturas', 'ver', 'Ver facturas'),
('facturas', 'crear', 'Generar facturas'),
('facturas', 'editar', 'Modificar facturas'),
('facturas', 'eliminar', 'Eliminar facturas'),
('facturas', 'enviar_email', 'Enviar facturas por email'),

-- Finanzas
('finanzas', 'ver_reportes', 'Ver reportes financieros'),
('finanzas', 'registrar_pagos', 'Registrar pagos'),
('finanzas', 'ver_movimientos', 'Ver movimientos contables'),

-- Sistema
('sistema', 'ver_logs', 'Ver logs del sistema'),
('sistema', 'configuracion', 'Modificar configuración'),
('sistema', 'usuarios', 'Gestionar usuarios del sistema'),
('sistema', 'roles', 'Gestionar roles y permisos'),

-- PWA/Móvil
('pwa', 'escanear', 'Usar escáner móvil'),
('pwa', 'tracking', 'Ver tracking de envíos asignados'),
('pwa', 'actualizar_estado', 'Actualizar estado desde móvil');

-- Tabla de relación roles-permisos
CREATE TABLE IF NOT EXISTS roles_permisos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rol_id INT NOT NULL,
    permiso_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (rol_id) REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY (permiso_id) REFERENCES permisos(id) ON DELETE CASCADE,
    UNIQUE KEY unique_rol_permiso (rol_id, permiso_id)
);

-- Asignar permisos por rol

-- SUPER ADMIN (8) - Acceso total
INSERT IGNORE INTO roles_permisos (rol_id, permiso_id) 
SELECT 8, id FROM permisos;

-- ADMIN (1) - Casi todo excepto configuración del sistema
INSERT IGNORE INTO roles_permisos (rol_id, permiso_id) 
SELECT 1, id FROM permisos 
WHERE modulo NOT IN ('sistema') OR (modulo = 'sistema' AND accion NOT IN ('configuracion', 'roles'));

-- CLIENTE (2) - Solo sus propios envíos
INSERT IGNORE INTO roles_permisos (rol_id, permiso_id) 
SELECT 2, id FROM permisos 
WHERE (modulo = 'envios' AND accion IN ('ver', 'crear')) 
   OR (modulo = 'pwa' AND accion = 'tracking');

-- REPARTIDOR (3) - PWA y sus envíos asignados
INSERT IGNORE INTO roles_permisos (rol_id, permiso_id) 
SELECT 3, id FROM permisos 
WHERE modulo IN ('pwa') 
   OR (modulo = 'envios' AND accion IN ('ver', 'cambiar_estado'));

-- BODEGUISTA (4) - Operaciones de bodega
INSERT IGNORE INTO roles_permisos (rol_id, permiso_id) 
SELECT 4, id FROM permisos 
WHERE modulo IN ('bodega') 
   OR (modulo = 'envios' AND accion IN ('ver', 'cambiar_estado'))
   OR (modulo = 'pwa' AND accion = 'escanear');

-- SOPORTE (5) - Atención a clientes y seguimiento
INSERT IGNORE INTO roles_permisos (rol_id, permiso_id) 
SELECT 5, id FROM permisos 
WHERE modulo IN ('clientes') 
   OR (modulo = 'envios' AND accion IN ('ver', 'ver_todos', 'cambiar_estado'));

-- SUPERVISOR (6) - Supervisión operativa
INSERT IGNORE INTO roles_permisos (rol_id, permiso_id) 
SELECT 6, id FROM permisos 
WHERE modulo IN ('envios', 'repartidores', 'bodega', 'clientes')
   AND accion NOT IN ('eliminar');

-- CONTADOR (7) - Finanzas y facturación
INSERT IGNORE INTO roles_permisos (rol_id, permiso_id) 
SELECT 7, id FROM permisos 
WHERE modulo IN ('facturas', 'finanzas')
   OR (modulo = 'envios' AND accion = 'ver_todos');

COMMIT;
