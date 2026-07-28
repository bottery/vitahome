-- ============================================================
-- VitaHome — Migración 016: Compuerta de Aptitud + SLA (Fases PR-3 y O-3)
-- ============================================================
-- PR-3 (03 §5-§6): estado contractual del profesional persistido y
--   compuerta documental: sin licencia vigente aprobada (tarjeta
--   profesional o RETHUS) no hay asignación.
-- O-3 (05 §8): prioridad de la cita + umbrales SLA configurables.
--
-- Ejecutar:
--   mysql -u root vitahome_db < database/migrations/016_aptitud_sla.sql
-- ============================================================

-- ── PR-3: estado contractual ─────────────────
ALTER TABLE `profesionales`
    ADD COLUMN `estado_contractual` ENUM('pendiente','activo','suspendido','inactivo')
        NOT NULL DEFAULT 'activo' AFTER `perfil_completo`,
    ADD COLUMN `suspension_motivo` VARCHAR(255) NULL AFTER `estado_contractual`;

-- Los profesionales existentes quedan activos (default). La aptitud
-- DOCUMENTAL se evalúa aparte contra documentos_profesional.

-- ── O-3: prioridad de la cita ────────────────
ALTER TABLE `solicitudes`
    ADD COLUMN `prioridad` ENUM('programada','prioritaria','urgente')
        NOT NULL DEFAULT 'programada' AFTER `estado_id`;

-- ── O-3: umbrales SLA (ConfigService, precedencia BD) ──
INSERT INTO `configuracion` (`clave`, `valor`, `tipo`, `descripcion`, `categoria`) VALUES
('sla_verificacion_pago_horas', '4',  'integer', 'Horas máximas para verificar un comprobante subido',      'sla'),
('sla_asignacion_horas',        '8',  'integer', 'Horas máximas para asignar profesional tras aprobar pago', 'sla'),
('sla_factor_prioritaria',      '50', 'integer', 'Porcentaje del SLA estándar para citas prioritarias',      'sla'),
('sla_factor_urgente',          '25', 'integer', 'Porcentaje del SLA estándar para citas urgentes',          'sla')
ON DUPLICATE KEY UPDATE `descripcion` = VALUES(`descripcion`);

-- ── PR-3: flag de la compuerta (activable tras regularizar documentos) ──
INSERT INTO `feature_flags` (`clave`, `descripcion`, `activo`) VALUES
('professionals.aptitude_gate', 'Compuerta de aptitud documental: sin licencia vigente aprobada no hay asignación (03 §5)', 1)
ON DUPLICATE KEY UPDATE `descripcion` = VALUES(`descripcion`);

INSERT INTO `migraciones` (`archivo`) VALUES ('016_aptitud_sla.sql');
