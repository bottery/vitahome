-- ============================================================
-- Migración 035 — P-4: Familiares autorizados + fusión de
-- duplicados (dominio 02 §3/§7)
-- ============================================================
-- - `familiares_autorizados`: persona autorizada a recibir
--   información administrativa, gestionar citas o acompañar —
--   distinta del beneficiario (que RECIBE servicios). Revocable y
--   temporal (vigencias).
-- - Fusión de duplicados: `pacientes.fusionado_en_paciente_id`
--   (el absorbido pasa a Eliminado, NUNCA se borra). La historia
--   clínica conserva su paciente de origen — jamás se mezcla.
-- - Permiso patients.merge (sensible: propio permiso).
--
-- Ejecutar:
--   mysql -u root vitahome_db --default-character-set=utf8mb4 < database/migrations/035_paciente_p4.sql

-- ================================================================
-- 1. Familiares autorizados (02 §3)
-- ================================================================

CREATE TABLE IF NOT EXISTS `familiares_autorizados` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `paciente_id`     INT UNSIGNED NOT NULL,
    `nombre`          VARCHAR(120) NOT NULL,
    `documento`       VARCHAR(30) NOT NULL,
    `parentesco`      VARCHAR(50) NULL,
    `telefono`        VARCHAR(20) NOT NULL,
    `autorizado_para` SET('recibir_informacion','gestionar_citas','acompanar') NOT NULL,
    `vigente_desde`   DATE NOT NULL,
    `vigente_hasta`   DATE NULL COMMENT 'NULL = vigente; revocar la cierra (historial, no borrado)',
    `creado_en`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_familiar_paciente` (`paciente_id`, `vigente_hasta`),
    CONSTRAINT `fk_familiar_paciente` FOREIGN KEY (`paciente_id`) REFERENCES `pacientes`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- 2. Traza de fusión (02 §7)
-- ================================================================

ALTER TABLE `pacientes`
    ADD COLUMN `fusionado_en_paciente_id` INT UNSIGNED NULL
        COMMENT 'Fusión de duplicados: el registro absorbido apunta al superviviente' AFTER `estado_cambiado_en`,
    ADD CONSTRAINT `fk_paciente_fusion` FOREIGN KEY (`fusionado_en_paciente_id`) REFERENCES `pacientes`(`id`);

-- ================================================================
-- 3. Permiso P-4
-- ================================================================

INSERT IGNORE INTO `permisos` (`codigo`, `modulo`, `descripcion`, `critico`) VALUES
    ('patients.merge', 'patients', 'Fusionar pacientes duplicados (transaccional, auditada)', 1);

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT r.rol_id, p.id FROM (SELECT 3 AS rol_id UNION SELECT 4) r
JOIN `permisos` p ON p.codigo = 'patients.merge';

-- Superadmin (5): catch-all
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 5, id FROM `permisos`;

INSERT INTO `migraciones` (`archivo`) VALUES ('035_paciente_p4.sql');
