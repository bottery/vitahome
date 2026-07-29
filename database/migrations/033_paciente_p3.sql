-- ============================================================
-- Migración 033 — P-3: Estados del paciente + consentimientos
-- generales versionados (dominio 02 §6 y §3)
-- ============================================================
-- - `pacientes.estado`: dimensión ADMINISTRATIVA propia,
--   independiente del estado de la cuenta (01). Suspendido no crea
--   solicitudes nuevas pero sigue viendo su historial; Eliminado es
--   lógico (historia clínica y trazas intocables).
-- - `plantillas_consentimiento_general` + `consentimientos_generales`:
--   términos, datos personales y comunicaciones, VERSIONADOS e
--   inmutables (nueva versión = nuevo registro). Un cambio de
--   versión exige re-aceptación en el siguiente ingreso.
--
-- Ejecutar:
--   mysql -u root vitahome_db --default-character-set=utf8mb4 < database/migrations/033_paciente_p3.sql

-- ================================================================
-- 1. Estado administrativo del paciente (02 §6)
-- ================================================================

ALTER TABLE `pacientes`
    ADD COLUMN `estado` ENUM('activo','suspendido','eliminado') NOT NULL DEFAULT 'activo'
        COMMENT 'Dimensión administrativa (02 §6) — independiente del estado de la cuenta (01)' AFTER `condiciones_preexistentes`,
    ADD COLUMN `estado_motivo` VARCHAR(255) NULL AFTER `estado`,
    ADD COLUMN `estado_cambiado_por` INT UNSIGNED NULL AFTER `estado_motivo`,
    ADD COLUMN `estado_cambiado_en` DATETIME NULL AFTER `estado_cambiado_por`,
    ADD KEY `idx_paciente_estado` (`estado`);

-- ================================================================
-- 2. Consentimientos generales versionados (02 §3)
-- ================================================================

CREATE TABLE IF NOT EXISTS `plantillas_consentimiento_general` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `tipo`       ENUM('terminos','datos_personales','comunicaciones') NOT NULL,
    `version`    SMALLINT UNSIGNED NOT NULL,
    `titulo`     VARCHAR(150) NOT NULL,
    `contenido`  TEXT NOT NULL,
    `obligatorio` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Obligatorio bloquea el uso hasta aceptar; comunicaciones es opcional',
    `vigente`    TINYINT(1) NOT NULL DEFAULT 1,
    `creado_por` INT UNSIGNED NULL,
    `creado_en`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_plantilla_gral` (`tipo`, `version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `plantillas_consentimiento_general` (`tipo`, `version`, `titulo`, `contenido`, `obligatorio`) VALUES
    ('terminos', 1, 'Términos y condiciones del servicio',
     'Al usar VitaHome aceptas nuestras condiciones de prestación de servicios de salud domiciliaria: agendamiento con profesionales verificados, tarifas visibles antes de pagar, políticas de cancelación y reprogramación publicadas, y canales de soporte. El servicio médico se presta bajo la autonomía profesional del personal asistencial.', 1),
    ('datos_personales', 1, 'Tratamiento de datos personales (Habeas Data)',
     'Autorizas a VitaHome el tratamiento de tus datos personales y sensibles (incluidos datos de salud) con la finalidad exclusiva de prestar el servicio: agendar, atender, facturar y custodiar tu historia clínica conforme a la Ley 1581 de 2012 y la Res. 839/2017. Puedes ejercer tus derechos de acceso, corrección y supresión (esta última no aplica a la historia clínica, de retención legal).', 1),
    ('comunicaciones', 1, 'Comunicaciones comerciales',
     'Aceptas recibir comunicaciones sobre programas de bienestar, campañas de prevención y novedades del servicio. Puedes retirar este consentimiento en cualquier momento desde tus preferencias — las notificaciones operativas y de seguridad no dependen de esta aceptación.', 0);

CREATE TABLE IF NOT EXISTS `consentimientos_generales` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id`  INT UNSIGNED NOT NULL,
    `tipo`        ENUM('terminos','datos_personales','comunicaciones') NOT NULL,
    `version`     SMALLINT UNSIGNED NOT NULL,
    `aceptado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `ip`          VARCHAR(45) NULL,
    `canal`       ENUM('registro','ingreso','preferencias') NOT NULL DEFAULT 'ingreso',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_consent_gral` (`usuario_id`, `tipo`, `version`),
    CONSTRAINT `fk_cg_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- 3. Permisos P-3
-- ================================================================

INSERT IGNORE INTO `permisos` (`codigo`, `modulo`, `descripcion`, `critico`) VALUES
    ('patients.activate',        'patients', 'Reactivar el estado administrativo de un paciente', 0),
    ('patients.suspend',         'patients', 'Suspender administrativamente a un paciente (con motivo)', 0),
    ('patients.delete',          'patients', 'Eliminación lógica de un paciente (historia y trazas intocables)', 1),
    ('consents.manage_versions', 'patients', 'Publicar nuevas versiones de términos/datos/comunicaciones', 1);

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT r.rol_id, p.id FROM (SELECT 3 AS rol_id UNION SELECT 4) r
JOIN `permisos` p ON p.codigo IN ('patients.activate', 'patients.suspend');

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 4, id FROM `permisos` WHERE `codigo` IN ('patients.delete', 'consents.manage_versions');

-- Superadmin (5): catch-all
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 5, id FROM `permisos`;

-- ================================================================
-- 4. Backfill: los usuarios existentes con rol paciente quedan con
--    los consentimientos v1 aceptados por canal 'registro' (el
--    checkbox histórico del registro se formaliza — 02 §2)
-- ================================================================

INSERT IGNORE INTO `consentimientos_generales` (`usuario_id`, `tipo`, `version`, `canal`)
SELECT u.id, t.tipo, 1, 'registro'
FROM `usuarios` u
CROSS JOIN (SELECT 'terminos' AS tipo UNION SELECT 'datos_personales') t
WHERE u.rol_id = 1;

INSERT INTO `migraciones` (`archivo`) VALUES ('033_paciente_p3.sql');
