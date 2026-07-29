-- ============================================================
-- VitaHome — Migración 026: Dispatch D2 — propuesta con score (Fase O-5)
-- ============================================================
-- 05-operaciones.md §5:
--   - D2: el motor pre-selecciona al mejor candidato con SCORE
--     EXPLICABLE (score = Σ peso_i × factor_i, pesos configurables);
--     el coordinador confirma con un clic o cambia.
--   - EXPLICABILIDAD OBLIGATORIA: toda propuesta guarda su desglose;
--     los cambios/rechazos registran motivo (DispatchRejected) para
--     re-entrenar pesos.
--   - La aptitud dura (especialidad+modalidad+licencia+contrato) es
--     FILTRO EXCLUYENTE, no puntúa. El humano sigue en el circuito
--     (D3 auto-dispatch queda para el futuro).
--
-- Ejecutar:
--   mysql -u root --default-character-set=utf8mb4 vitahome_db < database/migrations/026_dispatch_d2.sql
-- ============================================================

CREATE TABLE IF NOT EXISTS `dispatch_propuestas` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo`         VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE',
    `solicitud_id`   INT UNSIGNED NOT NULL,
    `profesional_id` INT UNSIGNED NOT NULL COMMENT 'El candidato propuesto por el motor',
    `score`          DECIMAL(6,2) NOT NULL,
    `desglose_json`  TEXT NOT NULL COMMENT 'Factores: peso × valor = puntos (explicabilidad 05 §5)',
    `total_candidatos` INT UNSIGNED NOT NULL DEFAULT 0,
    `estado` ENUM('propuesta','confirmada','cambiada','rechazada') NOT NULL DEFAULT 'propuesta',
    `profesional_final_id` INT UNSIGNED NULL COMMENT 'Si el coordinador eligió otro',
    `decidida_por`   INT UNSIGNED NULL,
    `decision_motivo` VARCHAR(255) NULL COMMENT 'Insumo para re-entrenar pesos',
    `fecha_creacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_decision` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_dispatch_codigo` (`codigo`),
    INDEX `idx_dispatch_solicitud` (`solicitud_id`, `estado`),
    CONSTRAINT `fk_dispatch_solicitud` FOREIGN KEY (`solicitud_id`) REFERENCES `solicitudes` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Propuestas del Dispatch D2 con score explicable (05 §5)';

-- ── Pesos configurables del score (Σ = 100) ──────────────────
INSERT IGNORE INTO `configuracion` (`clave`, `valor`, `descripcion`) VALUES
('dispatch_peso_icv',         '40', 'Peso del ICV/calificación en el score D2 (05 §5)'),
('dispatch_peso_carga',       '25', 'Peso de la carga del día (menos citas = más puntos)'),
('dispatch_peso_equidad',     '20', 'Peso de la equidad de reparto semanal'),
('dispatch_peso_experiencia', '15', 'Peso de la experiencia (atenciones totales)');

-- ── Permiso (05 §9) ──────────────────────────────────────────
INSERT INTO `permisos` (`codigo`, `descripcion`, `modulo`, `critico`) VALUES
('dispatch.configure', 'Configurar pesos del score y niveles del Dispatch', 'operaciones', 1);

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 4, id FROM `permisos` WHERE `codigo` = 'dispatch.configure';
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 5, id FROM `permisos`;

-- ── Activar el nivel D2 (la fase lo entrega funcionando) ─────
UPDATE `feature_flags` SET `activo` = 1 WHERE `clave` = 'dispatch.d2_propuesta';

INSERT INTO `migraciones` (`archivo`) VALUES ('026_dispatch_d2.sql');
