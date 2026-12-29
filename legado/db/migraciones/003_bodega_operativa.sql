DROP VIEW IF EXISTS vista_envios_detallados;
CREATE VIEW vista_envios_detallados AS
SELECT 
  e.*,
  uc.nombre_usuario AS cliente,
  uc.email AS cliente_email,
  re.usuario_id AS repartidor_usuario_id,
  ur.nombre_usuario AS repartidor_nombre,
  re.fecha_asignacion
FROM envios e
LEFT JOIN usuarios uc ON uc.id = e.usuario_id
LEFT JOIN (
  SELECT re1.envio_id, re1.usuario_id, re1.fecha_asignacion
  FROM repartidores_envios re1
  JOIN (
    SELECT envio_id, MAX(fecha_asignacion) AS maxf
    FROM repartidores_envios
    GROUP BY envio_id
  ) x ON x.envio_id = re1.envio_id AND x.maxf = re1.fecha_asignacion
) re ON re.envio_id = e.id
LEFT JOIN usuarios ur ON ur.id = re.usuario_id;

DROP VIEW IF EXISTS vista_bodega_pendientes;
CREATE VIEW vista_bodega_pendientes AS
SELECT e.id, e.tracking_number, e.name, e.destination, e.status, e.created_at
FROM envios e
WHERE e.status IN ('Procesando','Recibido bodega')
ORDER BY e.created_at ASC;

DELIMITER $$

DROP PROCEDURE IF EXISTS sp_cambiar_estado_envio $$
CREATE PROCEDURE sp_cambiar_estado_envio(
  IN p_envio_id INT,
  IN p_nuevo_estado VARCHAR(40),
  IN p_usuario_id INT,
  IN p_lat DECIMAL(10,8),
  IN p_lng DECIMAL(11,8),
  IN p_notes TEXT,
  OUT p_ok TINYINT,
  OUT p_msg VARCHAR(150)
)
proc: BEGIN
  DECLARE v_actual VARCHAR(40);
  DECLARE v_valid INT DEFAULT 0;
  DECLARE v_loc VARCHAR(100);

  SET p_ok=0; SET p_msg=NULL; SET v_loc=NULL;

  SELECT status INTO v_actual FROM envios WHERE id=p_envio_id FOR UPDATE;
  IF v_actual IS NULL THEN SET p_msg='No existe envío'; LEAVE proc; END IF;

  SELECT COUNT(*) INTO v_valid
  FROM estado_envio_transiciones
  WHERE estado_origen=v_actual AND estado_destino=p_nuevo_estado;

  IF v_valid=0 AND p_nuevo_estado NOT IN ('Intento fallido') THEN
    SET p_msg=CONCAT('Transición inválida ',v_actual,' -> ',p_nuevo_estado);
    LEAVE proc;
  END IF;

  IF p_lat IS NOT NULL AND p_lng IS NOT NULL THEN
    SET v_loc = CONCAT('Lat: ',p_lat,', Lng: ',p_lng);
  END IF;

  UPDATE envios SET status=p_nuevo_estado, updated_at=NOW() WHERE id=p_envio_id;

  INSERT INTO tracking_history(envio_id,status,location,notes,created_by,created_at)
  VALUES(p_envio_id,p_nuevo_estado,v_loc,p_notes,p_usuario_id,NOW());

  SET p_ok=1; SET p_msg='OK';
END $$

DROP PROCEDURE IF EXISTS sp_intake_envio $$
CREATE PROCEDURE sp_intake_envio(
  IN p_tracking VARCHAR(40),
  IN p_usuario_bodega INT,
  OUT p_ok TINYINT,
  OUT p_msg VARCHAR(120)
)
proc: BEGIN
  DECLARE v_id INT; DECLARE v_status VARCHAR(40);
  SET p_ok=0; SET p_msg=NULL;
  SELECT id,status INTO v_id,v_status FROM envios WHERE tracking_number=p_tracking FOR UPDATE;
  IF v_id IS NULL THEN SET p_msg='No encontrado'; LEAVE proc; END IF;
  IF v_status NOT IN ('Procesando','Recibido bodega') THEN SET p_msg='Estado no válido'; LEAVE proc; END IF;

  UPDATE envios SET status='Recibido bodega', updated_at=NOW() WHERE id=v_id;
  INSERT INTO tracking_history(envio_id,status,location,notes,created_by,created_at)
  VALUES(v_id,'Recibido bodega','Bodega','Ingreso a bodega',p_usuario_bodega,NOW());

  SET p_ok=1; SET p_msg='OK';
END $$

DROP PROCEDURE IF EXISTS sp_cargar_camion $$
CREATE PROCEDURE sp_cargar_camion(
  IN p_envio_id INT,
  IN p_usuario_bodega INT,
  OUT p_ok TINYINT,
  OUT p_msg VARCHAR(120)
)
proc: BEGIN
  DECLARE v_status VARCHAR(40);
  SET p_ok=0; SET p_msg=NULL;

  SELECT status INTO v_status FROM envios WHERE id=p_envio_id FOR UPDATE;
  IF v_status IS NULL THEN SET p_msg='No existe envío'; LEAVE proc; END IF;
  IF v_status NOT IN ('Recibido bodega','En tránsito') THEN
    SET p_msg='No se puede cargar en este estado';
    LEAVE proc;
  END IF;

  UPDATE envios SET status='Cargado camión', updated_at=NOW() WHERE id=p_envio_id;
  INSERT INTO tracking_history(envio_id,status,location,notes,created_by,created_at)
  VALUES(p_envio_id,'Cargado camión','Bodega','Cargado a unidad',p_usuario_bodega,NOW());

  SET p_ok=1; SET p_msg='OK';
END $$

DROP PROCEDURE IF EXISTS sp_registrar_intento_entrega $$
CREATE PROCEDURE sp_registrar_intento_entrega(
  IN p_envio_id INT,
  IN p_exito TINYINT,
  IN p_usuario_id INT,
  IN p_lat DECIMAL(10,8),
  IN p_lng DECIMAL(11,8),
  IN p_notes TEXT,
  OUT p_ok TINYINT,
  OUT p_msg VARCHAR(150)
)
proc: BEGIN
  IF p_exito=1 THEN
    CALL sp_cambiar_estado_envio(p_envio_id,'Entregado',p_usuario_id,p_lat,p_lng,p_notes,@ok,@m);
  ELSE
    CALL sp_cambiar_estado_envio(p_envio_id,'Intento fallido',p_usuario_id,p_lat,p_lng,p_notes,@ok,@m);
  END IF;
  SELECT @ok,@m INTO p_ok,p_msg;
END $$

DROP PROCEDURE IF EXISTS sp_asignar_repartidor $$
CREATE PROCEDURE sp_asignar_repartidor(
  IN p_envio_id INT,
  IN p_repartidor_usuario_id INT,
  IN p_actor INT,
  OUT p_ok TINYINT,
  OUT p_msg VARCHAR(120)
)
proc: BEGIN
  DECLARE v_status VARCHAR(40);
  SET p_ok=0; SET p_msg=NULL;

  SELECT status INTO v_status FROM envios WHERE id=p_envio_id FOR UPDATE;
  IF v_status IS NULL THEN SET p_msg='No existe envío'; LEAVE proc; END IF;

  INSERT INTO repartidores_envios(usuario_id,envio_id,fecha_asignacion)
  VALUES(p_repartidor_usuario_id,p_envio_id,NOW())
  ON DUPLICATE KEY UPDATE fecha_asignacion=VALUES(fecha_asignacion);

  IF v_status='Procesando' THEN
    UPDATE envios SET status='En tránsito', updated_at=NOW() WHERE id=p_envio_id;
    INSERT INTO tracking_history(envio_id,status,location,notes,created_by,created_at)
    VALUES(p_envio_id,'En tránsito',NULL,'Asignación repartidor',p_actor,NOW());
  END IF;

  SET p_ok=1; SET p_msg='OK';
END $$

DROP PROCEDURE IF EXISTS sp_toggle_cliente_status $$
CREATE PROCEDURE sp_toggle_cliente_status(
  IN p_usuario_id INT,
  IN p_nuevo_status VARCHAR(20),
  OUT p_ok TINYINT
)
proc: BEGIN
  UPDATE usuarios SET status=p_nuevo_status WHERE id=p_usuario_id AND rol_id=2;
  SET p_ok = (ROW_COUNT()>0);
END $$

-- Opcional: generar factura simple por envío (si no existe)
DROP PROCEDURE IF EXISTS sp_generar_factura_envio $$
CREATE PROCEDURE sp_generar_factura_envio(
  IN p_envio_id INT,
  IN p_actor INT,
  OUT p_ok TINYINT,
  OUT p_msg VARCHAR(140)
)
proc: BEGIN
  DECLARE v_exists INT DEFAULT 0;
  DECLARE v_monto DECIMAL(10,2) DEFAULT 0;
  SET p_ok=0; SET p_msg=NULL;

  SELECT COUNT(*), COALESCE(estimated_cost,0) INTO v_exists, v_monto
  FROM envios WHERE id=p_envio_id;

  IF v_exists=0 THEN SET p_msg='Envío no existe'; LEAVE proc; END IF;

  SELECT COUNT(*) INTO v_exists FROM facturas WHERE envio_id=p_envio_id;
  IF v_exists>0 THEN SET p_msg='Ya existe factura'; LEAVE proc; END IF;

  INSERT INTO facturas(envio_id,numero_factura,fecha_emision,fecha_vencimiento,monto,status)
  VALUES(p_envio_id, CONCAT('FAC-',DATE_FORMAT(NOW(),'%Y%m%d'),'-',LPAD(p_envio_id,6,'0')), NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY), v_monto,'pendiente');

  SET p_ok=1; SET p_msg='OK';
END $$

DELIMITER ;

COMMIT;