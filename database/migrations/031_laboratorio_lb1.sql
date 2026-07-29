-- ============================================================
-- Migración 031 — LB-1: Laboratorio, ciclo manual (dominio 07 §3)
-- ============================================================
-- - `laboratorios`: catálogo de laboratorios aliados (convenio).
-- - `ordenes_laboratorio_proceso`: extiende OPERATIVAMENTE la orden
--   clínica tipo laboratorio (04 C-4) — 1:1, con las etapas
--   intermedias del proceso. La verdad clínica sigue en 04:
--   Programada ↔ orden 'programada', Resultado disponible ↔ orden
--   'ejecutada' + adjunto. Este dominio guarda referencias y
--   proceso, JAMÁS contenido clínico.
-- - La toma domiciliaria ES una cita (especialidad "Laboratorio
--   Clínico", motor 05) — aquí solo se liga por solicitud_toma_id.
-- - Permisos LB-1 + flag laboratory.enabled encendido.
--
-- Ejecutar:
--   mysql -u root vitahome_db --default-character-set=utf8mb4 < database/migrations/031_laboratorio_lb1.sql

-- ================================================================
-- 1. Catálogo de laboratorios aliados
-- ================================================================

CREATE TABLE IF NOT EXISTS `laboratorios` (
    `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre`              VARCHAR(120) NOT NULL,
    `convenio`            VARCHAR(200) NULL COMMENT 'Referencia del convenio comercial',
    `examenes`            VARCHAR(300) NULL COMMENT 'Qué procesa (legible)',
    `tiempo_entrega_dias` TINYINT UNSIGNED NOT NULL DEFAULT 3 COMMENT 'Compromiso de entrega',
    `activo`              TINYINT(1) NOT NULL DEFAULT 1,
    `creado_en`           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_laboratorio_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `laboratorios` (`nombre`, `convenio`, `examenes`, `tiempo_entrega_dias`) VALUES
    ('Laboratorio Clínico Central', 'CONV-2026-001', 'Química sanguínea, hematología, uroanálisis', 2),
    ('Synlab Colombia', 'CONV-2026-002', 'Perfil completo, hormonas, marcadores', 3),
    ('Dinámica IPS Laboratorio', 'CONV-2026-003', 'Microbiología, coprología, pruebas rápidas', 2);

-- ================================================================
-- 2. Proceso operativo de la orden de laboratorio (1:1 con 04)
-- ================================================================

CREATE TABLE IF NOT EXISTS `ordenes_laboratorio_proceso` (
    `id`                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo`                VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE',
    `orden_medica_id`       INT UNSIGNED NOT NULL COMMENT '1:1 con la orden clínica tipo laboratorio (04)',
    `solicitud_toma_id`     INT UNSIGNED NULL COMMENT 'Cita de toma domiciliaria (motor 05); NULL = el paciente va al laboratorio',
    `laboratorio_id`        INT UNSIGNED NOT NULL,
    `codigo_muestra`        VARCHAR(40) NULL COMMENT 'Etiqueta de trazabilidad — nace al tomar la muestra',
    `estado`                ENUM('programada','muestra_tomada','en_procesamiento','resultado_disponible','revisado','cancelada')
                            NOT NULL DEFAULT 'programada',
    `resultado_adjunto_id`  INT UNSIGNED NULL COMMENT 'Referencia al adjunto clínico (04) — jamás el contenido',
    `resultado_revisado_por` INT UNSIGNED NULL,
    `revisado_en`           DATETIME NULL,
    `cancelado_motivo`      VARCHAR(255) NULL,
    `creado_por`            INT UNSIGNED NULL,
    `fecha_creacion`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `actualizado_en`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_proceso_orden` (`orden_medica_id`),
    KEY `idx_proceso_estado` (`estado`),
    CONSTRAINT `fk_lab_orden` FOREIGN KEY (`orden_medica_id`) REFERENCES `ordenes_medicas`(`id`),
    CONSTRAINT `fk_lab_toma` FOREIGN KEY (`solicitud_toma_id`) REFERENCES `solicitudes`(`id`),
    CONSTRAINT `fk_lab_laboratorio` FOREIGN KEY (`laboratorio_id`) REFERENCES `laboratorios`(`id`),
    CONSTRAINT `fk_lab_revisor` FOREIGN KEY (`resultado_revisado_por`) REFERENCES `usuarios`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- 3. Permisos LB-1 (07 §3.5)
-- ================================================================

INSERT IGNORE INTO `permisos` (`codigo`, `modulo`, `descripcion`, `critico`) VALUES
    ('lab.view_own',              'laboratorio', 'El paciente ve sus procesos de laboratorio', 0),
    ('lab.download_results_own',  'laboratorio', 'El paciente descarga sus resultados', 0),
    ('lab.view_results',          'laboratorio', 'El profesional ve resultados de pacientes con servicio activo', 0),
    ('lab.annotate',              'laboratorio', 'Anotar un resultado (adenda clínica en 04)', 0),
    ('lab.schedule_sample',       'laboratorio', 'Programar la toma de muestra (cita del motor 05)', 0),
    ('lab.track',                 'laboratorio', 'Tablero de seguimiento de procesos de laboratorio', 0),
    ('lab.upload_result',         'laboratorio', 'Cargar el resultado (siempre como adjunto clínico 04)', 0),
    ('lab.resolve_incidents',     'laboratorio', 'Resolver incidencias del proceso (cancelar, reprocesar)', 0),
    ('lab.manage_catalog',        'laboratorio', 'Administrar el catálogo de laboratorios y convenios', 0),
    ('lab.configure',             'laboratorio', 'Configurar el dominio y el flag laboratory.enabled', 1);

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 1, id FROM `permisos` WHERE `codigo` IN ('lab.view_own','lab.download_results_own');

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 2, id FROM `permisos` WHERE `codigo` IN ('lab.view_results','lab.annotate');

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 3, id FROM `permisos` WHERE `codigo` IN ('lab.schedule_sample','lab.track','lab.upload_result','lab.resolve_incidents');

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 4, id FROM `permisos` WHERE `codigo` IN ('lab.track','lab.manage_catalog','lab.configure');

-- Superadmin (5): catch-all
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 5, id FROM `permisos`;

-- ================================================================
-- 4. Encender el laboratorio (flag sembrado apagado en la 009)
-- ================================================================

UPDATE `feature_flags` SET `activo` = 1 WHERE `clave` = 'laboratory.enabled';

INSERT INTO `migraciones` (`archivo`) VALUES ('031_laboratorio_lb1.sql');
