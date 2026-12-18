-- ======================================================================
-- PRÉSTAMOS: retiro de pedidos, estado de la devolución y fecha estimada
-- Base de datos: inventariocomputadorasA
-- ----------------------------------------------------------------------
-- Este script SOLO AGREGA columnas y un estado nuevo. No borra tablas ni
-- registros.
--
--  * Herramientas (prestamos_articulos):
--      - estados nuevos "Por retirar" (pedido de un profesor que todavía
--        no se llevó) y "Cancelado" (pedido anulado antes de retirarlo)
--      - fecha_retiro: cuándo se lo llevó
--      - condicion_devolucion y detalle_devolucion: si volvió en
--        condiciones o con daños, y qué se dañó
--  * Máquinas de Impresión 3D (prestamos_insumos):
--      - fecha_devolucion_estimada: hasta cuándo lo tiene. Antes se guardaba
--        en fecha_devolucion y se perdía al registrar la devolución real.
--
-- Cómo usarlo: phpMyAdmin > base inventariocomputadorasA > pestaña SQL >
-- pegar todo este archivo > Continuar. EJECUTARLO ANTES DE SUBIR LOS
-- ARCHIVOS NUEVOS DEL SITIO.
-- Se puede ejecutar más de una vez sin problemas.
--
-- Si usted importa desde cero inventariocomputadorasA.sql, ESTE SCRIPT NO
-- HACE FALTA: todo eso ya viene incluido.
-- ======================================================================

USE `inventariocomputadorasA`;

-- ---------- Herramientas ----------

ALTER TABLE `prestamos_articulos`
  MODIFY `estado` enum('Por retirar','Pendiente','Devuelto','Cancelado') NOT NULL DEFAULT 'Pendiente';

ALTER TABLE `prestamos_articulos`
  ADD COLUMN IF NOT EXISTS `fecha_retiro` datetime DEFAULT NULL AFTER `fecha_prestamo`,
  ADD COLUMN IF NOT EXISTS `condicion_devolucion` enum('En condiciones','Con daños') DEFAULT NULL AFTER `fecha_devolucion`,
  ADD COLUMN IF NOT EXISTS `detalle_devolucion` varchar(500) DEFAULT NULL AFTER `condicion_devolucion`;

-- Los préstamos que ya existían se entregaron en el momento
UPDATE `prestamos_articulos`
   SET `fecha_retiro` = `fecha_prestamo`
 WHERE `fecha_retiro` IS NULL
   AND `estado` IN ('Pendiente', 'Devuelto');

-- ---------- Máquinas de Impresión 3D ----------

ALTER TABLE `prestamos_insumos`
  ADD COLUMN IF NOT EXISTS `fecha_devolucion_estimada` datetime DEFAULT NULL AFTER `fecha_entrega`;

-- En los pendientes, lo que había en fecha_devolucion era la fecha estimada
UPDATE `prestamos_insumos`
   SET `fecha_devolucion_estimada` = `fecha_devolucion`,
       `fecha_devolucion` = NULL
 WHERE `estado` = 'Pendiente'
   AND `fecha_devolucion` IS NOT NULL;
