DELIMITER $$

-- Procedimiento para que el repartidor confirme recepción de paquete
DROP PROCEDURE IF EXISTS sp_confirmar_recepcion_paquete $$
CREATE PROCEDURE sp_confirmar_recepcion_paquete(
  IN p_envio_id INT,
  IN p_repartidor_id INT,
  OUT p_ok TINYINT,
  OUT p_msg VARCHAR(150)
)
BEGIN
  DECLARE v_status VARCHAR(40);
  DECLARE v_asignado INT;
  
  SET p_ok = 0;
  
  -- Verificar estado del envío
  SELECT status INTO v_status FROM envios WHERE id = p_envio_id FOR UPDATE;
  IF v_status IS NULL THEN
    SET p_msg = 'Envío no encontrado';
    LEAVE sp_confirmar_recepcion_paquete;
  END IF;
  
  IF v_status NOT IN ('Cargado camión', 'Recibido bodega') THEN
    SET p_msg = 'El estado actual no permite confirmar recepción';
    LEAVE sp_confirmar_recepcion_paquete;
  END IF;
  
  -- Verificar que el envío esté asignado a este repartidor
  SELECT COUNT(*) INTO v_asignado FROM repartidores_envios 
  WHERE envio_id = p_envio_id AND usuario_id = p_repartidor_id;
  
  IF v_asignado = 0 THEN
    SET p_msg = 'Este envío no está asignado a ti';
    LEAVE sp_confirmar_recepcion_paquete;
  END IF;
  
  -- Actualizar estado a "En tránsito"
  UPDATE envios SET status = 'En tránsito', updated_at = NOW() WHERE id = p_envio_id;
  
  -- Registrar en historial
  INSERT INTO tracking_history(envio_id, status, location, notes, created_by, created_at)
  VALUES(p_envio_id, 'En tránsito', 'Salida bodega', 'Paquete recibido por repartidor', p_repartidor_id, NOW());
  
  SET p_ok = 1;
  SET p_msg = 'Recepción confirmada correctamente';
END $$

-- Procedimiento para iniciar ruta de entrega
DROP PROCEDURE IF EXISTS sp_iniciar_ruta_entrega $$
CREATE PROCEDURE sp_iniciar_ruta_entrega(
  IN p_envio_id INT,
  IN p_repartidor_id INT,
  IN p_lat DECIMAL(10,8),
  IN p_lng DECIMAL(11,8),
  OUT p_ok TINYINT,
  OUT p_msg VARCHAR(150)
)
BEGIN
  DECLARE v_status VARCHAR(40);
  DECLARE v_asignado INT;
  
  SET p_ok = 0;
  
  -- Verificar estado del envío
  SELECT status INTO v_status FROM envios WHERE id = p_envio_id FOR UPDATE;
  IF v_status IS NULL THEN
    SET p_msg = 'Envío no encontrado';
    LEAVE sp_iniciar_ruta_entrega;
  END IF;
  
  IF v_status != 'En tránsito' THEN
    SET p_msg = 'El estado actual no permite iniciar ruta';
    LEAVE sp_iniciar_ruta_entrega;
  END IF;
  
  -- Verificar que el envío esté asignado a este repartidor
  SELECT COUNT(*) INTO v_asignado FROM repartidores_envios 
  WHERE envio_id = p_envio_id AND usuario_id = p_repartidor_id;
  
  IF v_asignado = 0 THEN
    SET p_msg = 'Este envío no está asignado a ti';
    LEAVE sp_iniciar_ruta_entrega;
  END IF;
  
  -- Actualizar estado y ubicación
  UPDATE envios 
  SET status = 'En ruta', updated_at = NOW(), lat = p_lat, lng = p_lng
  WHERE id = p_envio_id;
  
  -- Registrar en historial
  INSERT INTO tracking_history(envio_id, status, location, notes, created_by, created_at)
  VALUES(
    p_envio_id, 
    'En ruta', 
    CONCAT('Lat: ', p_lat, ', Lng: ', p_lng), 
    'Iniciando ruta de entrega', 
    p_repartidor_id, 
    NOW()
  );
  
  SET p_ok = 1;
  SET p_msg = 'Ruta iniciada correctamente';
END $$

-- Procedimiento para registrar intento de entrega
DROP PROCEDURE IF EXISTS sp_registrar_intento_entrega $$
CREATE PROCEDURE sp_registrar_intento_entrega(
  IN p_envio_id INT,
  IN p_repartidor_id INT,
  IN p_exitoso TINYINT,
  IN p_motivo VARCHAR(200),
  IN p_lat DECIMAL(10,8),
  IN p_lng DECIMAL(11,8),
  OUT p_ok TINYINT,
  OUT p_msg VARCHAR(150)
)
BEGIN
  DECLARE v_status VARCHAR(40);
  DECLARE v_asignado INT;
  
  SET p_ok = 0;
  
  -- Verificar estado del envío
  SELECT status INTO v_status FROM envios WHERE id = p_envio_id FOR UPDATE;
  IF v_status IS NULL THEN
    SET p_msg = 'Envío no encontrado';
    LEAVE sp_registrar_intento_entrega;
  END IF;
  
  IF v_status NOT IN ('En ruta') THEN
    SET p_msg = 'El estado actual no permite registrar entrega';
    LEAVE sp_registrar_intento_entrega;
  END IF;
  
  -- Verificar que el envío esté asignado a este repartidor
  SELECT COUNT(*) INTO v_asignado FROM repartidores_envios 
  WHERE envio_id = p_envio_id AND usuario_id = p_repartidor_id;
  
  IF v_asignado = 0 THEN
    SET p_msg = 'Este envío no está asignado a ti';
    LEAVE sp_registrar_intento_entrega;
  END IF;
  
  -- Si el intento fue exitoso
  IF p_exitoso = 1 THEN
    -- Actualizar estado y ubicación
    UPDATE envios 
    SET status = 'Entregado', updated_at = NOW(), lat = p_lat, lng = p_lng
    WHERE id = p_envio_id;
    
    -- Registrar en historial
    INSERT INTO tracking_history(envio_id, status, location, notes, created_by, created_at)
    VALUES(
      p_envio_id, 
      'Entregado', 
      CONCAT('Lat: ', p_lat, ', Lng: ', p_lng), 
      'Entrega completada exitosamente', 
      p_repartidor_id, 
      NOW()
    );
    
    SET p_msg = 'Entrega registrada exitosamente';
  ELSE
    -- Registrar intento fallido pero mantener el estado "En ruta"
    INSERT INTO tracking_history(envio_id, status, location, notes, created_by, created_at)
    VALUES(
      p_envio_id, 
      'Intento fallido', 
      CONCAT('Lat: ', p_lat, ', Lng: ', p_lng), 
      CONCAT('Intento de entrega fallido: ', p_motivo), 
      p_repartidor_id, 
      NOW()
    );
    
    SET p_msg = 'Intento fallido registrado correctamente';
  END IF;
  
  SET p_ok = 1;
END $$

-- Procedimiento para obtener envíos del repartidor
DROP PROCEDURE IF EXISTS sp_obtener_envios_repartidor $$
CREATE PROCEDURE sp_obtener_envios_repartidor(
  IN p_repartidor_id INT,
  IN p_filtro VARCHAR(20)
)
BEGIN
  DECLARE v_where VARCHAR(200);
  
  SET v_where = '';
  
  -- Aplicar filtros según sea necesario
  IF p_filtro = 'pendientes' THEN
    SET v_where = "AND e.status IN ('Cargado camión', 'En tránsito', 'En ruta')";
  ELSEIF p_filtro = 'entregados' THEN
    SET v_where = "AND e.status = 'Entregado'";
  ELSEIF p_filtro = 'hoy' THEN
    SET v_where = "AND DATE(re.fecha_asignacion) = CURDATE()";
  END IF;
  
  -- Ejecutar consulta con filtro dinámico
  SET @sql = CONCAT("
    SELECT 
        e.id, e.tracking_number, e.name as cliente_nombre, 
        e.destination, e.status, e.urgent, e.package_type, 
        e.weight, e.lat, e.lng, e.created_at, 
        re.fecha_asignacion
    FROM 
        envios e
    JOIN 
        repartidores_envios re ON e.id = re.envio_id
    WHERE 
        re.usuario_id = ", p_repartidor_id, " ", v_where, "
    ORDER BY 
        e.urgent DESC, 
        FIELD(e.status, 'Cargado camión', 'En tránsito', 'En ruta', 'Entregado', 'Cancelado'),
        re.fecha_asignacion DESC
  ");
  
  PREPARE stmt FROM @sql;
  EXECUTE stmt;
  DEALLOCATE PREPARE stmt;
END $$

-- Procedimiento para generar QR para envío
DROP PROCEDURE IF EXISTS sp_generar_qr_envio $$
CREATE PROCEDURE sp_generar_qr_envio(
  IN p_envio_id INT,
  OUT p_qr_data JSON,
  OUT p_ok TINYINT,
  OUT p_msg VARCHAR(150)
)
BEGIN
  DECLARE v_tracking VARCHAR(50);
  DECLARE v_repartidor_id INT;
  DECLARE v_status VARCHAR(40);
  
  SET p_ok = 0;
  
  -- Obtener datos del envío
  SELECT tracking_number, status INTO v_tracking, v_status 
  FROM envios WHERE id = p_envio_id;
  
  IF v_tracking IS NULL THEN
    SET p_msg = 'Envío no encontrado';
    SET p_qr_data = JSON_OBJECT('error', 'Envío no encontrado');
    LEAVE sp_generar_qr_envio;
  END IF;
  
  -- Obtener repartidor asignado si existe
  SELECT usuario_id INTO v_repartidor_id 
  FROM repartidores_envios 
  WHERE envio_id = p_envio_id
  ORDER BY fecha_asignacion DESC
  LIMIT 1;
  
  -- Generar objeto JSON para QR
  SET p_qr_data = JSON_OBJECT(
    'tipo', 'ENVIO',
    'id', p_envio_id,
    'tracking', v_tracking,
    'status', v_status,
    'timestamp', UNIX_TIMESTAMP(),
    'repartidor_id', v_repartidor_id,
    'validacion', MD5(CONCAT(p_envio_id, v_tracking, UNIX_TIMESTAMP()))
  );
  
  SET p_ok = 1;
  SET p_msg = 'QR generado correctamente';
END $$

DELIMITER ;