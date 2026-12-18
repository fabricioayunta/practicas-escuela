-- ======================================================================
-- ACTUALIZACIÓN DE LA BASE DE DATOS (un solo script para todo)
-- ----------------------------------------------------------------------
-- Deja una base instalada con una versión anterior del sistema igual a la
-- de inventariocomputadorasA.sql. SOLO AGREGA columnas, tablas y estados:
-- no borra tablas ni registros.
--
--  1. Laboratorios: relevamientos por turno
--      - tickets.componentes_afectados (si una base vieja no la tiene)
--      - tablas relevamientos y relevamiento_detalle
--  2. Herramientas (prestamos_articulos)
--      - estados "Por retirar" (pedido de un profesor que todavía no se
--        llevó) y "Cancelado" (pedido anulado antes de retirarlo)
--      - fecha_retiro: cuándo se lo llevó
--      - condicion_devolucion y detalle_devolucion: si volvió en
--        condiciones o con daños, y qué se dañó
--  3. Máquinas de Impresión 3D (prestamos_insumos)
--      - fecha_devolucion_estimada: hasta cuándo lo tiene (antes se guardaba
--        en fecha_devolucion y se perdía al registrar la devolución real)
--      - lo mismo que Herramientas: estados "Por retirar" y "Cancelado",
--        fecha_pedido, condicion_devolucion y detalle_devolucion
--
-- CÓMO USARLO (phpMyAdmin):
--   1. Haga una copia de la base: pestaña Exportar > Continuar.
--   2. En la columna de la izquierda, haga clic en la base del sistema
--      (en el servidor puede tener otro nombre, por ejemplo con un prefijo).
--   3. Pestaña SQL > pegue todo este archivo > Continuar.
--   Hágalo ANTES de subir los archivos nuevos del sitio.
--
-- Se puede ejecutar más de una vez: lo que ya existe no se vuelve a crear.
-- Funciona en MariaDB y en MySQL.
--
-- Si usted importa desde cero inventariocomputadorasA.sql, ESTE SCRIPT NO
-- HACE FALTA: todo eso ya viene incluido.
-- ======================================================================

SET NAMES utf8mb4;

-- Cada columna nueva se agrega solo si todavía no existe en la base elegida.
-- (Se arma la instrucción y se ejecuta; "DO 0" significa "no hacer nada".)


-- ======================================================================
-- 1. LABORATORIOS: RELEVAMIENTOS POR TURNO
-- ======================================================================

-- Componentes marcados al crear un ticket (Mother, Monitor, etc.)
SET @paso := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tickets' AND COLUMN_NAME = 'componentes_afectados') = 0,
  'ALTER TABLE `tickets` ADD COLUMN `componentes_afectados` varchar(255) DEFAULT NULL AFTER `descripcion`',
  'DO 0');
PREPARE instruccion FROM @paso; EXECUTE instruccion; DEALLOCATE PREPARE instruccion;

-- Un registro por cada relevamiento confirmado.
-- Nunca se modifica ni se borra desde el sistema (queda como historial).
CREATE TABLE IF NOT EXISTS `relevamientos` (
  `id_relevamiento`    int(11) NOT NULL AUTO_INCREMENT,
  `id_laboratorio`     int(11) DEFAULT NULL,
  `laboratorio_nombre` varchar(50) NOT NULL,
  `turno`              varchar(20) NOT NULL,
  `id_usuario`         int(11) NOT NULL,
  `fecha`              datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `resultado`          enum('Todo OK','Con inconvenientes') NOT NULL,
  `total_computadoras` int(11) NOT NULL DEFAULT 0,
  `revisadas`          int(11) NOT NULL DEFAULT 0,
  `con_inconvenientes` int(11) NOT NULL DEFAULT 0,
  `observaciones`      varchar(255) DEFAULT NULL,
  `token_envio`        char(32) NOT NULL,
  PRIMARY KEY (`id_relevamiento`),
  UNIQUE KEY `uq_relevamiento_token` (`token_envio`),
  KEY `idx_rel_laboratorio_fecha` (`id_laboratorio`, `fecha`),
  KEY `idx_rel_usuario` (`id_usuario`),
  KEY `idx_rel_fecha` (`fecha`),
  CONSTRAINT `fk_rel_laboratorio` FOREIGN KEY (`id_laboratorio`) REFERENCES `laboratorios` (`id_laboratorio`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_rel_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Una fila por cada computadora del laboratorio en ese relevamiento.
--  * numero_pc se guarda también como número fijo: si más adelante se borra
--    la computadora, el historial sigue mostrando de qué equipo se trataba.
--  * id_ticket vincula el inconveniente con un ticket (nuevo o existente).
--  * ticket_nuevo = 1 si el ticket se creó desde este relevamiento.
CREATE TABLE IF NOT EXISTS `relevamiento_detalle` (
  `id_detalle`      int(11) NOT NULL AUTO_INCREMENT,
  `id_relevamiento` int(11) NOT NULL,
  `id_computadora`  int(11) DEFAULT NULL,
  `numero_pc`       int(11) NOT NULL,
  `estado`          enum('En condiciones','Con inconvenientes','Fuera de servicio') NOT NULL,
  `observacion`     varchar(500) DEFAULT NULL,
  `id_ticket`       int(11) DEFAULT NULL,
  `ticket_nuevo`    tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_detalle`),
  UNIQUE KEY `uq_detalle_relevamiento_pc` (`id_relevamiento`, `numero_pc`),
  KEY `idx_det_computadora` (`id_computadora`, `id_relevamiento`),
  KEY `idx_det_ticket` (`id_ticket`),
  CONSTRAINT `fk_det_relevamiento` FOREIGN KEY (`id_relevamiento`) REFERENCES `relevamientos` (`id_relevamiento`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_det_computadora` FOREIGN KEY (`id_computadora`) REFERENCES `computadoras` (`id_computadora`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_det_ticket` FOREIGN KEY (`id_ticket`) REFERENCES `tickets` (`id_ticket`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- ======================================================================
-- 2. HERRAMIENTAS (prestamos_articulos)
-- ======================================================================

ALTER TABLE `prestamos_articulos`
  MODIFY `estado` enum('Por retirar','Pendiente','Devuelto','Cancelado') NOT NULL DEFAULT 'Pendiente';

SET @paso := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'prestamos_articulos' AND COLUMN_NAME = 'fecha_retiro') = 0,
  'ALTER TABLE `prestamos_articulos` ADD COLUMN `fecha_retiro` datetime DEFAULT NULL AFTER `fecha_prestamo`',
  'DO 0');
PREPARE instruccion FROM @paso; EXECUTE instruccion; DEALLOCATE PREPARE instruccion;

SET @paso := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'prestamos_articulos' AND COLUMN_NAME = 'condicion_devolucion') = 0,
  'ALTER TABLE `prestamos_articulos` ADD COLUMN `condicion_devolucion` enum(''En condiciones'',''Con daños'') DEFAULT NULL AFTER `fecha_devolucion`',
  'DO 0');
PREPARE instruccion FROM @paso; EXECUTE instruccion; DEALLOCATE PREPARE instruccion;

SET @paso := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'prestamos_articulos' AND COLUMN_NAME = 'detalle_devolucion') = 0,
  'ALTER TABLE `prestamos_articulos` ADD COLUMN `detalle_devolucion` varchar(500) DEFAULT NULL AFTER `condicion_devolucion`',
  'DO 0');
PREPARE instruccion FROM @paso; EXECUTE instruccion; DEALLOCATE PREPARE instruccion;

-- Los préstamos que ya existían se entregaron en el momento
UPDATE `prestamos_articulos`
   SET `fecha_retiro` = `fecha_prestamo`
 WHERE `fecha_retiro` IS NULL
   AND `estado` IN ('Pendiente', 'Devuelto');


-- ======================================================================
-- 3. MÁQUINAS DE IMPRESIÓN 3D (prestamos_insumos)
-- ======================================================================

SET @paso := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'prestamos_insumos' AND COLUMN_NAME = 'fecha_devolucion_estimada') = 0,
  'ALTER TABLE `prestamos_insumos` ADD COLUMN `fecha_devolucion_estimada` datetime DEFAULT NULL AFTER `fecha_entrega`',
  'DO 0');
PREPARE instruccion FROM @paso; EXECUTE instruccion; DEALLOCATE PREPARE instruccion;

-- En los pendientes, lo que había en fecha_devolucion era la fecha estimada
-- (el sistema nuevo nunca guarda fecha_devolucion en un pendiente, así que
-- volver a ejecutar esto no cambia nada)
UPDATE `prestamos_insumos`
   SET `fecha_devolucion_estimada` = `fecha_devolucion`,
       `fecha_devolucion` = NULL
 WHERE `estado` = 'Pendiente'
   AND `fecha_devolucion` IS NOT NULL;

-- Igual que en Herramientas: el pedido de un profesor queda "Por retirar"
-- hasta que el EMATP marca que se lo llevó, y al devolverlo se indica si
-- volvió en condiciones o con daños.
--   fecha_pedido  -> cuándo lo pidió el profesor desde el sitio
--                    (vacía si el EMATP lo entregó en el momento)
--   fecha_entrega -> cuándo se lo llevó (vacía mientras está "Por retirar")
ALTER TABLE `prestamos_insumos`
  MODIFY `estado` enum('Por retirar','Pendiente','Devuelto','Cancelado') NOT NULL DEFAULT 'Pendiente';

SET @paso := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'prestamos_insumos' AND COLUMN_NAME = 'fecha_pedido') = 0,
  'ALTER TABLE `prestamos_insumos` ADD COLUMN `fecha_pedido` datetime DEFAULT NULL AFTER `persona`',
  'DO 0');
PREPARE instruccion FROM @paso; EXECUTE instruccion; DEALLOCATE PREPARE instruccion;

SET @paso := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'prestamos_insumos' AND COLUMN_NAME = 'condicion_devolucion') = 0,
  'ALTER TABLE `prestamos_insumos` ADD COLUMN `condicion_devolucion` enum(''En condiciones'',''Con daños'') DEFAULT NULL AFTER `fecha_devolucion`',
  'DO 0');
PREPARE instruccion FROM @paso; EXECUTE instruccion; DEALLOCATE PREPARE instruccion;

SET @paso := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'prestamos_insumos' AND COLUMN_NAME = 'detalle_devolucion') = 0,
  'ALTER TABLE `prestamos_insumos` ADD COLUMN `detalle_devolucion` varchar(500) DEFAULT NULL AFTER `condicion_devolucion`',
  'DO 0');
PREPARE instruccion FROM @paso; EXECUTE instruccion; DEALLOCATE PREPARE instruccion;

-- Listo. Para comprobarlo: pestaña Estructura de prestamos_insumos, tienen
-- que aparecer fecha_pedido, condicion_devolucion y detalle_devolucion.
