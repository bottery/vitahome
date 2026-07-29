-- ============================================================
-- Migración 028 — CO-2: Motor de retención + Verificador de integridad
-- (dominio 09 §4.2, presets legales Colombia)
-- ============================================================
-- - `politicas_retencion`: tipo de artefacto → periodo → acción al
--   vencer. Los artefactos clínicos y de auditoría están PROTEGIDOS:
--   el motor nunca los elimina, sin importar la configuración.
-- - `compliance_corridas`: registro de cada corrida del motor de
--   retención y del verificador de integridad (con detalle JSON).
-- - Eliminación lógica de logs técnicos: `eliminada_en` en
--   notificaciones (in-app) y notificaciones_email (se purga el
--   cuerpo, el rastro queda).
-- - Permisos CO-2 para Admin (4) y Auditor (6, solo lectura).
--
-- Ejecutar:
--   mysql -u root vitahome_db --default-character-set=utf8mb4 < database/migrations/028_compliance_co2.sql

-- ================================================================
-- 1. Políticas de retención (09 §4.2)
-- ================================================================

CREATE TABLE IF NOT EXISTS `politicas_retencion` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `clave`          VARCHAR(40) NOT NULL,
    `nombre`         VARCHAR(120) NOT NULL,
    `descripcion`    VARCHAR(400) NOT NULL,
    `artefactos`     VARCHAR(300) NOT NULL COMMENT 'Lista legible de tablas/artefactos cubiertos',
    `base_legal`     VARCHAR(200) NOT NULL,
    `periodo_anios`  TINYINT UNSIGNED NULL COMMENT 'NULL = retener siempre',
    `minimo_anios`   TINYINT UNSIGNED NULL COMMENT 'Piso legal: una edición nunca puede bajar de aquí',
    `accion`         ENUM('retener_siempre','archivar','eliminar_logico') NOT NULL,
    `proteccion`     ENUM('clinico','auditoria','ninguna') NOT NULL DEFAULT 'ninguna'
                     COMMENT 'clinico/auditoria: el motor jamás elimina, sin importar la acción configurada',
    `editable`       TINYINT(1) NOT NULL DEFAULT 0,
    `actualizado_por` INT UNSIGNED NULL,
    `actualizado_en` DATETIME NULL,
    `creado_en`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_politica_clave` (`clave`),
    CONSTRAINT `fk_politica_actor` FOREIGN KEY (`actualizado_por`) REFERENCES `usuarios`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Presets legales Colombia (09 §4.2: HC nunca se elimina — regla 04)
INSERT IGNORE INTO `politicas_retencion`
    (`clave`, `nombre`, `descripcion`, `artefactos`, `base_legal`, `periodo_anios`, `minimo_anios`, `accion`, `proteccion`, `editable`)
VALUES
    ('historia_clinica', 'Historia clínica',
     'Evoluciones firmadas, adendas, adjuntos, prescripciones, órdenes médicas e incapacidades. Nunca se elimina: mínimo legal 15 años y la plataforma la retiene siempre.',
     'evoluciones, evolucion_adendas, adjuntos_clinicos, prescripciones, ordenes_medicas, incapacidades',
     'Res. 1995/1999 y Res. 839/2017 (Minsalud)', NULL, 15, 'retener_siempre', 'clinico', 0),
    ('consentimientos', 'Consentimientos informados',
     'Consentimientos clínicos aceptados con su contenido congelado y sello de integridad. Forman parte de la historia clínica: se retienen siempre.',
     'consentimientos_clinicos, plantillas_consentimiento',
     'Res. 839/2017 — anexo de la historia clínica', NULL, 15, 'retener_siempre', 'clinico', 0),
    ('financieros', 'Registros financieros',
     'Pagos, liquidaciones, reembolsos, notas de ajuste, conciliaciones y cierres contables. Al vencer el periodo pasan a archivo (nunca se destruyen automáticamente).',
     'pagos, liquidaciones, reembolsos, notas_ajuste, conciliaciones, cierres_contables',
     'Art. 60 Código de Comercio / Ley 962 de 2005', 10, 10, 'archivar', 'ninguna', 1),
    ('auditoria', 'Rastro de auditoría',
     'Auditoría central y registro de lecturas clínicas. El motor jamás los elimina: son la evidencia del sistema.',
     'auditoria, clinical_access_log',
     'Estándar interno 09 §4.2 — evidencia de compliance', 10, 10, 'archivar', 'auditoria', 0),
    ('logs_tecnicos', 'Logs técnicos y notificaciones',
     'Notificaciones in-app leídas y correos enviados. Al vencer se eliminan lógicamente: el contenido se purga, el rastro (fecha, tipo, destinatario) queda.',
     'notificaciones, notificaciones_email',
     'Minimización de datos — Ley 1581 de 2012', 1, 1, 'eliminar_logico', 'ninguna', 1);

-- ================================================================
-- 2. Corridas de compliance (retención + integridad)
-- ================================================================

CREATE TABLE IF NOT EXISTS `compliance_corridas` (
    `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `tipo`              ENUM('retencion','integridad') NOT NULL,
    `estado`            ENUM('ok','anomalia') NOT NULL,
    `total_verificados` INT UNSIGNED NOT NULL DEFAULT 0,
    `anomalias`         INT UNSIGNED NOT NULL DEFAULT 0,
    `detalle_json`      TEXT NULL,
    `ejecutada_por`     INT UNSIGNED NULL COMMENT 'NULL = corrida programada (cron)',
    `ejecutada_en`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_corrida_tipo` (`tipo`, `ejecutada_en`),
    CONSTRAINT `fk_corrida_actor` FOREIGN KEY (`ejecutada_por`) REFERENCES `usuarios`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- 3. Eliminación lógica de logs técnicos
-- ================================================================

ALTER TABLE `notificaciones`
    ADD COLUMN `eliminada_en` DATETIME NULL COMMENT 'Retención CO-2: eliminación lógica al vencer' AFTER `fecha_leida`,
    ADD KEY `idx_notif_eliminada` (`eliminada_en`);

ALTER TABLE `notificaciones_email`
    ADD COLUMN `eliminada_en` DATETIME NULL COMMENT 'Retención CO-2: el cuerpo se purga, el rastro queda' AFTER `fecha_creacion`;

-- ================================================================
-- 4. Permisos CO-2
-- ================================================================

INSERT IGNORE INTO `permisos` (`codigo`, `modulo`, `descripcion`, `critico`) VALUES
    ('compliance.view_retention',   'compliance', 'Ver políticas de retención y corridas del motor', 0),
    ('compliance.manage_retention', 'compliance', 'Editar políticas de retención (respetando pisos legales)', 1),
    ('compliance.view_integrity',   'compliance', 'Ver corridas del verificador de integridad', 0),
    ('compliance.run_checks',       'compliance', 'Disparar bajo demanda el verificador y el motor de retención', 0);

-- Admin (4): gestión completa. Auditor (6): SOLO lectura (garantía estructural 01 §6.3)
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 4, id FROM `permisos`
WHERE `codigo` IN ('compliance.view_retention','compliance.manage_retention','compliance.view_integrity','compliance.run_checks');

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 6, id FROM `permisos`
WHERE `codigo` IN ('compliance.view_retention','compliance.view_integrity');

-- Superadmin (5): catch-all
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 5, id FROM `permisos`;

INSERT INTO `migraciones` (`archivo`) VALUES ('028_compliance_co2.sql');
