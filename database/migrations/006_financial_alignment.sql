-- ============================================================
-- MIGRACIÓN 006: ALINEACIÓN FINANCIERA (BIFM / ACE)
-- Fecha: 2026-07-27
-- ============================================================
-- Descripción:
--   1. Agrega el snapshot financiero a `solicitudes`
--      (honorario_profesional, margen_vitahome) y el flag
--      `estado_administrativo` que usa el ACE.
--   2. Crea la tabla `ledger` (append-only) referenciada por
--      LedgerModel y que hasta ahora no existía en el esquema.
--   3. Registra el estado de solicitud 21 = 'cerrada'
--      (Cierre Administrativo) usado por
--      AdministrativeClosureService.
--
-- Requiere: migración 005 (tabla liquidaciones) aplicada.
-- ============================================================

-- ------------------------------------------------------------
-- 1. Snapshot financiero en solicitudes
-- ------------------------------------------------------------
ALTER TABLE `solicitudes`
    ADD COLUMN `honorario_profesional` DECIMAL(10,2) NOT NULL DEFAULT 0.00
        COMMENT 'Snapshot: porción de la tarifa para el profesional (BIFM)'
        AFTER `tarifa`,
    ADD COLUMN `margen_vitahome` DECIMAL(10,2) NOT NULL DEFAULT 0.00
        COMMENT 'Snapshot: comisión de la plataforma (BIFM)'
        AFTER `honorario_profesional`,
    ADD COLUMN `estado_administrativo` ENUM('ABIERTO','CERRADO') NOT NULL DEFAULT 'ABIERTO'
        COMMENT 'Flag del Motor de Cierre Administrativo (ACE)'
        AFTER `margen_vitahome`;

-- Backfill de solicitudes existentes: 80% profesional / 20% VitaHome
UPDATE `solicitudes`
SET `honorario_profesional` = ROUND(`tarifa` * 0.80, 2),
    `margen_vitahome`       = `tarifa` - ROUND(`tarifa` * 0.80, 2)
WHERE `honorario_profesional` = 0.00 AND `margen_vitahome` = 0.00;

-- ------------------------------------------------------------
-- 2. Tabla ledger (append-only, sin UPDATE/DELETE desde la app)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ledger` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `liquidacion_id`  INT UNSIGNED NOT NULL COMMENT 'Liquidación que origina el movimiento',
    `tipo_movimiento` ENUM('CREDITO','DEBITO') NOT NULL,
    `monto`           DECIMAL(12,2) NOT NULL,
    `descripcion`     VARCHAR(500) NULL DEFAULT NULL,
    `fecha_registro`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_ledger_liquidacion` (`liquidacion_id`),
    INDEX `idx_ledger_fecha` (`fecha_registro`),
    CONSTRAINT `fk_ledger_liquidacion`
        FOREIGN KEY (`liquidacion_id`) REFERENCES `liquidaciones` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `chk_ledger_monto` CHECK (`monto` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Libro mayor inmutable de movimientos financieros (BIFM-01)';

-- ------------------------------------------------------------
-- 3. Estado de solicitud: Cierre Administrativo
-- ------------------------------------------------------------
INSERT INTO `tabla_estados` (`id`, `entidad`, `codigo`, `nombre`, `descripcion`, `color`, `orden`) VALUES
(21, 'solicitud', 'cerrada', 'Cerrada',
 'Cierre administrativo: ciclos clínico, financiero y de calidad concluidos (ACE)', '#607D8B', 10)
ON DUPLICATE KEY UPDATE `codigo` = VALUES(`codigo`);
