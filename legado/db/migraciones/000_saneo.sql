-- 000_saneo.sql: limpia datos incoherentes antes de introducir reglas estrictas
START TRANSACTION;
-- Inicia transacción para atomicidad
DELETE FROM envios -- Elimina envíos corruptos
WHERE
    usuario_id IS NULL -- Criterio: falta usuario
    OR tracking_number IS NULL
    OR tracking_number = '';
-- O falta tracking (clave operativa)
UPDATE envios -- Asegura valores únicos de tracking temporales
SET
    tracking_number = CONCAT('FIX-', id)
WHERE
    tracking_number = ''
    OR tracking_number LIKE 'TMP-%';
-- Reconstruye tabla roles si hay inconsistencias
DELETE FROM roles;

INSERT INTO
    roles (
        id,
        nombre,
        descripcion,
        created_at
    )
VALUES (
        1,
        'Administrador',
        'Administrador del sistema',
        NOW()
    ),
    (
        2,
        'cliente',
        'Usuario que realiza envíos',
        NOW()
    ),
    (
        3,
        'repartidor',
        'Usuario que entrega paquetes',
        NOW()
    ),
    (
        4,
        'cliente_repartidor',
        'Cliente con rol repartidor',
        NOW()
    );

COMMIT;
-- Confirma cambios