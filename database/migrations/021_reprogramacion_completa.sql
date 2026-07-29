-- ============================================================
-- VitaHome — Migración 021: Reprogramación completa (Fase O-4)
-- ============================================================
-- 05-operaciones.md §6:
--   - Con profesional asignado (estado 2) el paciente SOLICITA la
--     reprogramación: si el mismo profesional tiene el nuevo slot se
--     reprograma directo; si no, pasa a la bandeja del coordinador
--     (aprobar / reasignar / rechazar con motivo).
--   - Tope antiabuso `veces_reprogramada` (default 3, configurable);
--     al exceder, solo el coordinador reprograma.
--   - "Reagendada" es un HECHO, no un estado (se ratifica de Ola 1).
--
-- Ejecutar:
--   mysql -u root --default-character-set=utf8mb4 vitahome_db < database/migrations/021_reprogramacion_completa.sql
-- ============================================================

-- ── Contador antiabuso (05 §6) ───────────────────────────────
ALTER TABLE `solicitudes`
    ADD COLUMN `veces_reprogramada` TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER `prioridad`;

-- Backfill desde el historial de estados (reprogramaciones de Ola 1)
UPDATE `solicitudes` s
SET s.veces_reprogramada = LEAST(255, (
    SELECT COUNT(*) FROM `solicitud_estados` se
    WHERE se.solicitud_id = s.id AND se.motivo LIKE 'Reprogramada%'
));

-- ── Solicitudes de reprogramación con profesional asignado ───
CREATE TABLE IF NOT EXISTS `reprogramacion_solicitudes` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `solicitud_id`   INT UNSIGNED NOT NULL,
    `solicitado_por` INT UNSIGNED NOT NULL COMMENT 'usuario_id del paciente',
    `fecha_anterior` DATE NOT NULL,
    `hora_anterior`  TIME NOT NULL,
    `fecha_propuesta` DATE NOT NULL,
    `hora_propuesta_inicio` TIME NOT NULL,
    `hora_propuesta_fin`    TIME NOT NULL,
    `motivo`         VARCHAR(255) NOT NULL,
    -- auto = el mismo profesional tenía el slot: se aplicó al instante
    `estado` ENUM('auto','pendiente','aprobada','reasignada','rechazada') NOT NULL,
    `resuelto_por`   INT UNSIGNED NULL COMMENT 'usuario_id del coordinador',
    `resuelto_motivo` VARCHAR(255) NULL,
    `fecha_creacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_resolucion` DATETIME NULL,
    PRIMARY KEY (`id`),
    INDEX `idx_reprog_solicitud` (`solicitud_id`),
    INDEX `idx_reprog_estado` (`estado`),
    CONSTRAINT `fk_reprog_solicitud` FOREIGN KEY (`solicitud_id`) REFERENCES `solicitudes` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Reprogramaciones de citas asignadas (05 §6, O-4)';

-- ── Tope configurable ────────────────────────────────────────
INSERT IGNORE INTO `configuracion` (`clave`, `valor`, `descripcion`)
VALUES ('reprogramacion_tope', '3', 'Máximo de reprogramaciones por el paciente; al exceder, solo coordinador (05 §6)');

-- ── Permiso (05 §9) ──────────────────────────────────────────
INSERT INTO `permisos` (`codigo`, `descripcion`, `modulo`, `critico`) VALUES
('appointments.request_reschedule', 'Solicitar reprogramación de una cita ya asignada', 'operaciones', 0);

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 1, id FROM `permisos` WHERE `codigo` = 'appointments.request_reschedule';

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 5, id FROM `permisos`;

INSERT INTO `migraciones` (`archivo`) VALUES ('021_reprogramacion_completa.sql');
