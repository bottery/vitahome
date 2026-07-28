-- ============================================================
-- VitaHome — Migración 018: Antecedentes + Prescripciones (Fase C-3)
-- ============================================================
-- 04-clinico.md §4 y §6:
--   - `antecedentes`: longitudinales del PACIENTE (no de la consulta),
--     nacen siempre dentro de un encuentro clínico.
--   - `evolucion_antecedentes_revision`: constancia médico-legal por
--     encuentro de "antecedentes interrogados" (sin_cambios/actualizados).
--   - `prescripciones` + `prescripcion_items`: formulación estructurada;
--     la prescripción emitida es INMUTABLE y genera la fórmula PDF
--     descargable (04 §9.9: los errores se anulan, nunca se editan).
--
-- Ejecutar:
--   mysql -u root vitahome_db < database/migrations/018_antecedentes_prescripciones.sql
-- ============================================================

-- ── Antecedentes longitudinales (04 §6) ──────────────────────
CREATE TABLE IF NOT EXISTS `antecedentes` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `paciente_id`    INT UNSIGNED NOT NULL,
    `beneficiario_id` INT UNSIGNED NULL COMMENT 'El expediente puede ser de un dependiente',
    `tipo` ENUM('personal','familiar','patologico','quirurgico','traumatico',
                'farmacologico','alergico','gineco_obstetrico','habito') NOT NULL,
    `descripcion`    VARCHAR(500) NOT NULL,
    `estado`         ENUM('activo','resuelto','descartado') NOT NULL DEFAULT 'activo',
    -- Siempre nace dentro de un encuentro (04 §6)
    `registrado_por` INT UNSIGNED NOT NULL COMMENT 'usuario_id del profesional',
    `registrado_en_evolucion_id` INT UNSIGNED NOT NULL,
    `resuelto_por`   INT UNSIGNED NULL,
    `resuelto_en_evolucion_id` INT UNSIGNED NULL,
    `fecha_registro` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_antecedentes_paciente` (`paciente_id`, `beneficiario_id`, `estado`),
    CONSTRAINT `fk_antecedentes_paciente` FOREIGN KEY (`paciente_id`) REFERENCES `pacientes` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_antecedentes_evolucion` FOREIGN KEY (`registrado_en_evolucion_id`) REFERENCES `evoluciones` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Antecedentes longitudinales del expediente (04 §6)';

-- ── Constancia de revisión por encuentro (04 §6) ─────────────
CREATE TABLE IF NOT EXISTS `evolucion_antecedentes_revision` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `evolucion_id` INT UNSIGNED NOT NULL,
    `resultado`    ENUM('sin_cambios','actualizados') NOT NULL,
    `revisado_por` INT UNSIGNED NOT NULL,
    `fecha`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_revision_evolucion` (`evolucion_id`),
    CONSTRAINT `fk_revision_evolucion` FOREIGN KEY (`evolucion_id`) REFERENCES `evoluciones` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Antecedentes interrogados: constancia por encuentro (04 §6)';

-- ── Prescripciones (04 §4) ───────────────────────────────────
CREATE TABLE IF NOT EXISTS `prescripciones` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo`        VARCHAR(30) NOT NULL COMMENT 'RX-XXXXXXXX, público en la fórmula',
    `evolucion_id`  INT UNSIGNED NOT NULL,
    `estado`        ENUM('emitida','anulada') NOT NULL DEFAULT 'emitida',
    `emitida_por`   INT UNSIGNED NOT NULL COMMENT 'usuario_id del profesional',
    `anulada_por`   INT UNSIGNED NULL,
    `anulada_motivo` VARCHAR(255) NULL,
    `fecha_emision` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_anulacion` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_prescripciones_codigo` (`codigo`),
    INDEX `idx_prescripciones_evolucion` (`evolucion_id`),
    CONSTRAINT `fk_prescripciones_evolucion` FOREIGN KEY (`evolucion_id`) REFERENCES `evoluciones` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Prescripciones emitidas — inmutables; error = anulación (04 §9.9)';

CREATE TABLE IF NOT EXISTS `prescripcion_items` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `prescripcion_id`  INT UNSIGNED NOT NULL,
    `medicamento_nombre` VARCHAR(200) NOT NULL COMMENT 'Texto libre en C-3; catálogo gradual',
    `medicamento_catalogo_id` INT UNSIGNED NULL,
    `concentracion`    VARCHAR(80) NULL,
    `forma_farmaceutica` VARCHAR(80) NULL,
    `dosis`            VARCHAR(120) NOT NULL,
    `via` ENUM('oral','intravenosa','intramuscular','subcutanea','topica',
               'inhalada','oftalmica','otica','rectal') NOT NULL DEFAULT 'oral',
    `frecuencia`       VARCHAR(120) NOT NULL,
    `duracion`         VARCHAR(120) NULL,
    `indicaciones`     VARCHAR(500) NULL COMMENT 'Instrucciones al paciente',
    PRIMARY KEY (`id`),
    INDEX `idx_presitems_prescripcion` (`prescripcion_id`),
    CONSTRAINT `fk_presitems_prescripcion` FOREIGN KEY (`prescripcion_id`) REFERENCES `prescripciones` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Permisos del dominio (04 §5, notación 01 §6.2) ───────────
INSERT INTO `permisos` (`codigo`, `descripcion`, `modulo`, `critico`) VALUES
('prescriptions.create',        'Formular prescripciones dentro del encuentro clínico', 'Clinico', 0),
('prescriptions.download_own',  'Descargar las fórmulas médicas propias',               'Clinico', 0),
('antecedents.manage',          'Registrar y resolver antecedentes del expediente',     'Clinico', 0)
ON DUPLICATE KEY UPDATE `descripcion` = VALUES(`descripcion`);

-- Paciente (1): descarga sus fórmulas
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 1, id FROM `permisos` WHERE `codigo` IN ('prescriptions.download_own');

-- Profesional (2): formula y gestiona antecedentes
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 2, id FROM `permisos` WHERE `codigo` IN ('prescriptions.create','antecedents.manage');

-- Administrador (4) y Superadministrador (5): regla de gobierno 008
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 4, id FROM `permisos` WHERE `codigo` IN ('prescriptions.create','prescriptions.download_own','antecedents.manage');
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 5, id FROM `permisos`;

INSERT INTO `migraciones` (`archivo`) VALUES ('018_antecedentes_prescripciones.sql');
