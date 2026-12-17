-- =====================================================================
-- Migración: 202612170001_adelantos_aplicados
-- Qué hace:
--   Crea la tabla `adelantos_aplicados`, que registra cada uso de un
--   adelanto a favor del cliente, cada uno con su propio monto:
--   - Cobro de deuda (id_deuda + grupo_pago_id): desde el módulo de
--     Deudas (Cobrar / Pago total). Puede ser parcial.
--   - Presupuesto (id_presupuesto): lo que el presupuesto (y la venta
--     que sale de él) descuenta del adelanto.
--   - No se registra ningún ingreso: el dinero del adelanto ya entró
--     a caja cuando se cargó el adelanto.
--   - Disponible del adelanto = adelantos.monto - SUM(monto_aplicado)
--     de los registros con anulado = 0.
--   - anulado = 1 cuando se revierte el cobro o se libera el presupuesto;
--     solo ese monto vuelve al disponible del adelanto.
-- Dónde ejecutarlo:
--   Base de datos de la aplicación (local: `goldent`, y en producción).
--   El modelo `adelanto` también crea/actualiza la tabla automáticamente
--   si no existe o le falta la columna id_presupuesto.
-- =====================================================================

CREATE TABLE IF NOT EXISTS `adelantos_aplicados` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_adelanto` int(11) NOT NULL,
  `id_deuda` int(11) DEFAULT NULL,
  `id_presupuesto` int(11) DEFAULT NULL,
  `id_cliente` int(11) NOT NULL,
  `grupo_pago_id` varchar(100) DEFAULT NULL,
  `monto_aplicado` double NOT NULL,
  `fecha` datetime NOT NULL,
  `id_usuario` int(11) DEFAULT NULL,
  `anulado` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_aa_grupo` (`grupo_pago_id`),
  KEY `idx_aa_deuda` (`id_deuda`),
  KEY `idx_aa_presupuesto` (`id_presupuesto`),
  KEY `idx_aa_adelanto` (`id_adelanto`),
  KEY `idx_aa_cliente` (`id_cliente`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- Solo si la tabla ya existía con la versión anterior (sin id_presupuesto):
-- ALTER TABLE adelantos_aplicados
--   MODIFY `id_deuda` int(11) DEFAULT NULL,
--   MODIFY `grupo_pago_id` varchar(100) DEFAULT NULL,
--   ADD COLUMN `id_presupuesto` int(11) DEFAULT NULL AFTER `id_deuda`,
--   ADD KEY `idx_aa_presupuesto` (`id_presupuesto`);

-- Registrar lo que los presupuestos existentes ya tomaron de cada adelanto
-- (monto del adelanto menos lo usado en deudas). Se puede ejecutar más de una vez.
INSERT INTO adelantos_aplicados (id_adelanto, id_deuda, id_presupuesto, id_cliente, grupo_pago_id, monto_aplicado, fecha, id_usuario, anulado)
SELECT a.id, NULL, p.id_presupuesto, a.id_cliente, NULL,
       a.monto - COALESCE((SELECT SUM(x.monto_aplicado) FROM adelantos_aplicados x WHERE x.id_adelanto = a.id AND x.anulado = 0), 0),
       p.fecha, a.id_usuario, 0
FROM adelantos a
JOIN (
    SELECT id_presupuesto, REPLACE(id_adelanto, ' ', '') AS ids, MIN(fecha_presupuesto) AS fecha
    FROM presupuestos
    WHERE id_adelanto IS NOT NULL AND TRIM(id_adelanto) NOT IN ('', '0') AND COALESCE(anulado, 0) = 0
    GROUP BY id_presupuesto, REPLACE(id_adelanto, ' ', '')
) p ON FIND_IN_SET(a.id, p.ids) > 0
WHERE a.anulado = 0 AND a.activo = 'SI' AND a.estado = 'UTILIZADO'
  AND NOT EXISTS (SELECT 1 FROM adelantos_aplicados y WHERE y.id_adelanto = a.id AND y.id_presupuesto = p.id_presupuesto AND y.anulado = 0)
  AND a.monto - COALESCE((SELECT SUM(z.monto_aplicado) FROM adelantos_aplicados z WHERE z.id_adelanto = a.id AND z.anulado = 0), 0) > 0;
