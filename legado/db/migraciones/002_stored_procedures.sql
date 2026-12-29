-- 002_stored_procedures.sql: encapsula reglas de negocio
DELIMITER $$

DROP PROCEDURE IF EXISTS sp_asignar_repartidor $$
CREATE PROCEDURE sp_asignar_repartidor(
  IN p_envio_id INT,
  IN p_repartidor_usuario_id INT,
  IN p_actor INT,
  OUT p_ok TINYINT,
  OUT p_msg VARCHAR(120)
)
proc: BEGIN
  -- Las declaraciones DECLARE deben ir PRIMERO
  DECLARE v_status VARCHAR(40);
  
  -- Luego las demás instrucciones
  SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
  SET p_ok=0; SET p_msg=NULL;
  
  SELECT status INTO v_status
    FROM envios WHERE id=p_envio_id FOR UPDATE;
  IF v_status IS NULL THEN
     SET p_msg='No existe envío'; LEAVE proc;
  END IF;
  IF v_status NOT IN ('Procesando','En tránsito') THEN
     SET p_msg='Estado no asignable'; LEAVE proc;
  END IF;
  INSERT INTO repartidores_envios(usuario_id,envio_id,fecha_asignacion)
    VALUES(p_repartidor_usuario_id,p_envio_id,NOW())
    ON DUPLICATE KEY UPDATE fecha_asignacion=NOW();
  IF v_status='Procesando' THEN
     SET @estado_transito = 'En tránsito';
     
     UPDATE envios SET status=@estado_transito
      WHERE id=p_envio_id;
      
     INSERT INTO tracking_history(envio_id,status,notes,created_by)
       VALUES(p_envio_id,@estado_transito,'Asignación repartidor',p_actor);
  END IF;
  SET p_ok=1; SET p_msg='OK';
END$$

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
  -- Las declaraciones DECLARE deben ir PRIMERO
  DECLARE v_actual VARCHAR(40);
  DECLARE v_valid INT DEFAULT 0;
  
  -- Luego las demás instrucciones
  SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
  SET p_ok=0; SET p_msg=NULL;
  
  SELECT status INTO v_actual FROM envios
    WHERE id=p_envio_id FOR UPDATE;
  IF v_actual IS NULL THEN
     SET p_msg='No existe envío'; LEAVE proc;
  END IF;
  SELECT COUNT(*) INTO v_valid FROM estado_envio_transiciones
    WHERE estado_origen=v_actual AND estado_destino=p_nuevo_estado;
  IF v_valid=0 AND p_nuevo_estado NOT IN ('Intento fallido') THEN
     SET p_msg=CONCAT('Transición inválida ',v_actual,' -> ',p_nuevo_estado);
     LEAVE proc;
  END IF;
  UPDATE envios SET
     status=p_nuevo_estado,
     lat=IFNULL(p_lat,lat),
     lng=IFNULL(p_lng,lng),
     delivery_date=IF(p_nuevo_estado='Entregado',NOW(),delivery_date),
     updated_at=NOW()
   WHERE id=p_envio_id;
  INSERT INTO tracking_history(
    envio_id,status,location,notes,created_by)
    VALUES(
      p_envio_id,
      p_nuevo_estado,
      IF(p_lat IS NULL OR p_lng IS NULL,NULL,CONCAT('Lat: ',p_lat,', Lng: ',p_lng)),
      p_notes,
      p_usuario_id
    );
  SET p_ok=1; SET p_msg='OK';
END$$

DROP PROCEDURE IF EXISTS sp_crear_envio $$
CREATE PROCEDURE sp_crear_envio(
  IN p_usuario_id INT,
  IN p_name VARCHAR(255),
  IN p_email VARCHAR(255),
  IN p_phone VARCHAR(20),
  IN p_origin TEXT,
  IN p_destination TEXT,
  IN p_package_type VARCHAR(50),
  IN p_weight DECIMAL(10,2),
  IN p_urgent TINYINT,
  IN p_insurance TINYINT,
  OUT p_envio_id INT,
  OUT p_tracking VARCHAR(20)
)
proc: BEGIN
  DECLARE v_tracking VARCHAR(20);
  SET v_tracking = CONCAT('RUTIX-', UPPER(SUBSTRING(MD5(UUID()),1,8)));
  INSERT INTO envios(usuario_id,name,email,phone,origin,destination,package_type,weight,urgent,insurance,tracking_number,status,created_at)
  VALUES(p_usuario_id,p_name,p_email,p_phone,p_origin,p_destination,p_package_type,p_weight,p_urgent,p_insurance,v_tracking,'Procesando',NOW());
  SET p_envio_id = LAST_INSERT_ID();
  SET p_tracking = v_tracking;
END $$

DROP PROCEDURE IF EXISTS sp_intake_envio $$
CREATE PROCEDURE sp_intake_envio(
  IN p_tracking VARCHAR(20),
  IN p_usuario_bodega INT,
  OUT p_ok TINYINT,
  OUT p_msg VARCHAR(120)
)
proc: BEGIN
  DECLARE v_id INT; DECLARE v_status VARCHAR(40);
  SET p_ok=0; SET p_msg=NULL;
  SELECT id,status INTO v_id,v_status FROM envios WHERE tracking_number=p_tracking FOR UPDATE;
  IF v_id IS NULL THEN SET p_msg='No encontrado'; LEAVE proc; END IF;
  IF v_status<>'Procesando' THEN SET p_msg='Estado no válido para recepción'; LEAVE proc; END IF;
  UPDATE envios SET status='Recibido bodega', updated_at=NOW() WHERE id=v_id;
  INSERT INTO tracking_history(envio_id,status,notes,created_by) VALUES(v_id,'Recibido bodega','Ingreso a bodega',p_usuario_bodega);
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
  DECLARE v_estado VARCHAR(40);
  SET p_ok=0; SET p_msg=NULL;
  SELECT status INTO v_estado FROM envios WHERE id=p_envio_id FOR UPDATE;
  IF v_estado NOT IN ('En ruta','Intento fallido') THEN
     SET p_msg='No se puede registrar intento en este estado'; LEAVE proc;
  END IF;
  IF p_exito=1 THEN
     CALL sp_cambiar_estado_envio(p_envio_id,'Entregado',p_usuario_id,p_lat,p_lng,p_notes,@ok,@m);
     SELECT @ok,@m INTO p_ok,p_msg;
  ELSE
     CALL sp_cambiar_estado_envio(p_envio_id,'Intento fallido',p_usuario_id,p_lat,p_lng,p_notes,@ok,@m);
     SELECT @ok,@m INTO p_ok,p_msg;
  END IF;
END $$

DROP PROCEDURE IF EXISTS sp_generar_factura_envio $$
CREATE PROCEDURE sp_generar_factura_envio(
  IN p_envio_id INT,
  IN p_actor INT,
  OUT p_ok TINYINT,
  OUT p_msg VARCHAR(140)
)
proc: BEGIN
  DECLARE v_status VARCHAR(40); DECLARE v_cost DECIMAL(10,2); DECLARE v_exists INT;
  SET p_ok=0; SET p_msg=NULL;
  SELECT status,estimated_cost INTO v_status,v_cost FROM envios WHERE id=p_envio_id FOR UPDATE;
  IF v_status IS NULL THEN SET p_msg='Envío no existe'; LEAVE proc; END IF;
  IF v_status<>'Entregado' THEN SET p_msg='Envío no entregado'; LEAVE proc; END IF;
  SELECT COUNT(*) INTO v_exists FROM facturas WHERE envio_id=p_envio_id;
  IF v_exists>0 THEN SET p_msg='Factura ya existe'; LEAVE proc; END IF;
  INSERT INTO facturas(envio_id,numero_factura,monto,status,fecha_vencimiento)
    VALUES(p_envio_id, CONCAT('FAC-',DATE_FORMAT(NOW(),'%Y%m%d'),'-',p_envio_id), IFNULL(v_cost,0),'pendiente',DATE_ADD(NOW(),INTERVAL 30 DAY));
  INSERT INTO movimientos_contables(tipo,factura_id,concepto,monto,fecha_movimiento,categoria,created_by)
    VALUES('ingreso',LAST_INSERT_ID(),CONCAT('Servicio envío #',p_envio_id),IFNULL(v_cost,0),CURDATE(),'ventas',p_actor);
  SET p_ok=1; SET p_msg='OK';
END $$

DROP PROCEDURE IF EXISTS sp_registrar_pago_factura $$
CREATE PROCEDURE sp_registrar_pago_factura(
  IN p_factura_id INT,
  IN p_monto DECIMAL(10,2),
  IN p_metodo VARCHAR(40),
  IN p_referencia VARCHAR(80),
  IN p_actor INT,
  OUT p_ok TINYINT,
  OUT p_msg VARCHAR(140)
)
proc: BEGIN
  DECLARE v_status VARCHAR(20); DECLARE v_envio INT;
  SET p_ok=0; SET p_msg=NULL;
  SELECT status,envio_id INTO v_status,v_envio FROM facturas WHERE id=p_factura_id FOR UPDATE;
  IF v_status IS NULL THEN SET p_msg='Factura no existe'; LEAVE proc; END IF;
  IF v_status='pagado' THEN SET p_msg='Ya pagada'; LEAVE proc; END IF;
  UPDATE facturas SET status='pagado', metodo_pago=p_metodo, referencia_pago=p_referencia, fecha_pago=NOW()
    WHERE id=p_factura_id;
  UPDATE envios SET estado_pago='pagado', fecha_pago=NOW() WHERE id=v_envio;
  INSERT INTO movimientos_contables(tipo,factura_id,concepto,monto,fecha_movimiento,categoria,created_by)
    VALUES('ingreso',p_factura_id,CONCAT('Pago factura #',p_factura_id),p_monto,CURDATE(),'pagos',p_actor);
  SET p_ok=1; SET p_msg='OK';
END $$

DROP PROCEDURE IF EXISTS sp_calcular_costo_envio $$
CREATE PROCEDURE sp_calcular_costo_envio(
  IN p_dist_km DECIMAL(10,2),
  IN p_peso DECIMAL(10,2),
  IN p_tipo VARCHAR(50),
  IN p_urgente TINYINT,
  IN p_seguro TINYINT,
  OUT p_total DECIMAL(10,2)
)
proc: BEGIN
  DECLARE v_base DECIMAL(10,2) DEFAULT 50;
  SET v_base = v_base + (p_dist_km * 10) + (p_peso * 5);
  IF p_tipo='paquete_mediano' THEN SET v_base=v_base*1.2;
  ELSEIF p_tipo='paquete_grande' THEN SET v_base=v_base*1.5;
  ELSEIF p_tipo='carga_voluminosa' THEN SET v_base=v_base*2.5;
  END IF;
  IF p_urgente=1 THEN SET v_base=v_base*1.3; END IF;
  IF p_seguro=1 THEN SET v_base=v_base+50; END IF;
  SET p_total=ROUND(v_base,2);
END $$

DROP PROCEDURE IF EXISTS sp_soft_delete_usuario $$
CREATE PROCEDURE sp_soft_delete_usuario(
  IN p_usuario_id INT,
  IN p_actor INT,
  OUT p_ok TINYINT
)
proc: BEGIN
  UPDATE usuarios SET status='eliminado' WHERE id=p_usuario_id;
  SET p_ok = (ROW_COUNT()>0);
END $$

DROP PROCEDURE IF EXISTS sp_reasignar_envio $$
CREATE PROCEDURE sp_reasignar_envio(
  IN p_envio_id INT,
  IN p_nuevo_repartidor INT,
  IN p_actor INT,
  OUT p_ok TINYINT,
  OUT p_msg VARCHAR(100)
)
proc: BEGIN
  DECLARE v_exists INT;
  SET p_ok=0; SET p_msg=NULL;
  SELECT COUNT(*) INTO v_exists FROM envios WHERE id=p_envio_id;
  IF v_exists=0 THEN SET p_msg='Envío no existe'; LEAVE proc; END IF;
  INSERT INTO repartidores_envios(usuario_id,envio_id,fecha_asignacion)
    VALUES(p_nuevo_repartidor,p_envio_id,NOW())
    ON DUPLICATE KEY UPDATE fecha_asignacion=NOW();
  INSERT INTO tracking_history(envio_id,status,notes,created_by)
    VALUES(p_envio_id,'En tránsito','Reasignado',p_actor);
  SET p_ok=1; SET p_msg='OK';
END $$

DROP PROCEDURE IF EXISTS sp_programar_recoleccion $$
CREATE PROCEDURE sp_programar_recoleccion(
  IN p_envio_id INT,
  IN p_actor INT,
  OUT p_ok TINYINT,
  OUT p_msg VARCHAR(120)
)
proc:BEGIN
  DECLARE v_status VARCHAR(40);
  SET p_ok=0; SET p_msg=NULL;
  SELECT status INTO v_status FROM envios WHERE id=p_envio_id FOR UPDATE;
  IF v_status<>'Procesando' THEN SET p_msg='No programable'; LEAVE proc; END IF;
  UPDATE envios SET status='Programado recolección', updated_at=NOW() WHERE id=p_envio_id;
  INSERT INTO tracking_history(envio_id,status,notes,created_by) VALUES(p_envio_id,'Programado recolección','Agenda pickup',p_actor);
  SET p_ok=1; SET p_msg='OK';
END $$

DROP PROCEDURE IF EXISTS sp_confirmar_recoleccion $$
CREATE PROCEDURE sp_confirmar_recoleccion(
  IN p_envio_id INT,
  IN p_actor INT,
  OUT p_ok TINYINT,
  OUT p_msg VARCHAR(120)
)
proc:BEGIN
  DECLARE v_status VARCHAR(40);
  SET p_ok=0;
  SELECT status INTO v_status FROM envios WHERE id=p_envio_id FOR UPDATE;
  IF v_status NOT IN ('Programado recolección') THEN SET p_msg='Estado no válido'; LEAVE proc; END IF;
  UPDATE envios SET status='Recolectado', updated_at=NOW() WHERE id=p_envio_id;
  INSERT INTO tracking_history(envio_id,status,notes,created_by) VALUES(p_envio_id,'Recolectado','Pickup confirmado',p_actor);
  SET p_ok=1; SET p_msg='OK';
END $$

DROP PROCEDURE IF EXISTS sp_cargar_camion $$
CREATE PROCEDURE sp_cargar_camion(
  IN p_envio_id INT,
  IN p_actor INT,
  OUT p_ok TINYINT,
  OUT p_msg VARCHAR(120)
)
proc:BEGIN
  DECLARE v_status VARCHAR(40);
  SET p_ok=0;
  SELECT status INTO v_status FROM envios WHERE id=p_envio_id FOR UPDATE;
  IF v_status<>'Recibido bodega' THEN SET p_msg='Debe estar Recibido bodega'; LEAVE proc; END IF;
  UPDATE envios SET status='Cargado camión', updated_at=NOW() WHERE id=p_envio_id;
  INSERT INTO tracking_history(envio_id,status,notes,created_by) VALUES(p_envio_id,'Cargado camión','Asignado a unidad',p_actor);
  SET p_ok=1; SET p_msg='OK';
END $$

DROP PROCEDURE IF EXISTS sp_scan_event $$
CREATE PROCEDURE sp_scan_event(
  IN p_tracking VARCHAR(40),
  IN p_evento VARCHAR(40),
  IN p_usuario INT,
  OUT p_ok TINYINT,
  OUT p_msg VARCHAR(120)
)
proc:BEGIN
  DECLARE v_id INT;
  SET p_ok=0; SET p_msg=NULL;
  SELECT id INTO v_id FROM envios WHERE tracking_number=p_tracking FOR UPDATE;
  IF v_id IS NULL THEN SET p_msg='Tracking no existe'; LEAVE proc; END IF;
  CALL sp_cambiar_estado_envio(v_id,p_evento,p_usuario,NULL,NULL,'Scan',@ok,@m);
  SELECT @ok,@m INTO p_ok,p_msg;
END $$

DELIMITER ;
-- Restaura delimitador