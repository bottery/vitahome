-- ============================================================
-- VitaHome — Migración 020: Órdenes médicas + Incapacidades (Fase C-4)
-- ============================================================
-- 04-clinico.md §4:
--   - `ordenes_medicas`: nacen dentro del encuentro; ciclo operativo
--     pendiente → programada → ejecutada | cancelada (con motivo y
--     actor). El resultado llega como adjunto tipado.
--   - `incapacidades`: certificado INMUTABLE una vez emitido; la
--     anulación es un registro con motivo, nunca un borrado (04 §9.9).
--
-- Ejecutar:
--   mysql -u root --default-character-set=utf8mb4 vitahome_db < database/migrations/020_ordenes_incapacidades.sql
-- ============================================================

-- ── Órdenes médicas (04 §4) ──────────────────────────────────
CREATE TABLE IF NOT EXISTS `ordenes_medicas` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo`        VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE',
    `evolucion_id`  INT UNSIGNED NOT NULL,
    `tipo` ENUM('laboratorio','imagen_diagnostica','procedimiento','terapia','remision','interconsulta') NOT NULL,
    `detalle`       VARCHAR(500) NOT NULL COMMENT 'Qué se ordena',
    `justificacion` VARCHAR(500) NULL COMMENT 'Por qué (el CIE-10 vive en la evolución)',
    `estado` ENUM('pendiente','programada','ejecutada','cancelada') NOT NULL DEFAULT 'pendiente',
    `cancelada_motivo`    VARCHAR(255) NULL,
    `estado_cambiado_por` INT UNSIGNED NULL COMMENT 'usuario_id del último cambio operativo',
    `resultado_adjunto_id` INT UNSIGNED NULL COMMENT 'FK adjuntos_clinicos cuando llega el resultado',
    `emitida_por`   INT UNSIGNED NOT NULL COMMENT 'usuario_id del profesional',
    `fecha_emision` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_orden_codigo` (`codigo`),
    INDEX `idx_ordenes_evolucion` (`evolucion_id`),
    INDEX `idx_ordenes_estado` (`estado`),
    CONSTRAINT `fk_ordenes_evolucion` FOREIGN KEY (`evolucion_id`) REFERENCES `evoluciones` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Órdenes médicas con ciclo operativo (04 §4, C-4)';

-- ── Incapacidades (04 §4) ────────────────────────────────────
CREATE TABLE IF NOT EXISTS `incapacidades` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo`        VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE',
    `evolucion_id`  INT UNSIGNED NOT NULL,
    `tipo` ENUM('ambulatoria','hospitalaria') NOT NULL DEFAULT 'ambulatoria',
    `fecha_inicio`  DATE NOT NULL,
    `dias`          SMALLINT UNSIGNED NOT NULL,
    `motivo_cie10`  VARCHAR(10) NOT NULL COMMENT 'Código CIE-10 que la sustenta',
    `estado` ENUM('emitida','anulada') NOT NULL DEFAULT 'emitida',
    `emitida_por`   INT UNSIGNED NOT NULL,
    `anulada_por`   INT UNSIGNED NULL,
    `anulada_motivo` VARCHAR(255) NULL,
    `fecha_emision` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_anulacion` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_incapacidad_codigo` (`codigo`),
    INDEX `idx_incapacidades_evolucion` (`evolucion_id`),
    CONSTRAINT `fk_incapacidades_evolucion` FOREIGN KEY (`evolucion_id`) REFERENCES `evoluciones` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Certificados de incapacidad inmutables (04 §4, C-4)';

-- ── Permisos (04 §5) ─────────────────────────────────────────
INSERT INTO `permisos` (`codigo`, `descripcion`, `modulo`, `critico`) VALUES
('medical_orders.create',        'Emitir órdenes médicas en la atención propia',        'clinico', 0),
('medical_orders.update_status', 'Gestionar el estado operativo de las órdenes',        'clinico', 0),
('medical_orders.view_own',      'Consultar las órdenes propias (paciente)',            'clinico', 0),
('disabilities.issue',           'Emitir certificados de incapacidad',                  'clinico', 0),
('disabilities.download_own',    'Descargar las incapacidades propias (paciente)',      'clinico', 0);

-- Profesional: emite y también gestiona el estado de sus órdenes
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 2, id FROM `permisos` WHERE `codigo` IN
('medical_orders.create','medical_orders.update_status','disabilities.issue');

-- Paciente: consulta y descarga lo propio
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 1, id FROM `permisos` WHERE `codigo` IN
('medical_orders.view_own','disabilities.download_own');

-- Coordinador: SOLO gestión operativa del estado (04 §5: sin contenido clínico)
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 3, id FROM `permisos` WHERE `codigo` IN ('medical_orders.update_status');

-- Superadmin: catch-all
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 5, id FROM `permisos`;

INSERT INTO `migraciones` (`archivo`) VALUES ('020_ordenes_incapacidades.sql');
