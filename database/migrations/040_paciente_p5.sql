-- ============================================================
-- Migración 040 — P-5: Perfil ampliado + export auditado
-- (dominio 02 §4/§8) — CIERRA el dominio Paciente
-- ============================================================
-- - `uuid_publico`: identificador para contratos nuevos (los FKs
--   internos siguen numéricos dentro del monolito — doc 10).
-- - Perfil ampliado: estado civil, nacionalidad y separación
--   sexo biológico / identidad de género (`genero` existente se
--   conserva como identidad).
-- - `observaciones_administrativas`: notas operativas internas
--   (coordinación/admin) — JAMÁS contenido clínico.
-- - Export: patients.export_own (habeas data del propio paciente)
--   y patients.export (admin, crítico, auditado con alcance).
--
-- Ejecutar:
--   mysql -u root vitahome_db --default-character-set=utf8mb4 < database/migrations/040_paciente_p5.sql

ALTER TABLE `pacientes`
    ADD COLUMN `uuid_publico` CHAR(36) NULL AFTER `id`,
    ADD COLUMN `estado_civil` ENUM('soltero','casado','union_libre','separado','divorciado','viudo') NULL AFTER `genero`,
    ADD COLUMN `nacionalidad` VARCHAR(60) NULL DEFAULT 'Colombiana' AFTER `estado_civil`,
    ADD COLUMN `sexo_biologico` ENUM('masculino','femenino','intersexual','no_informado') NULL
        COMMENT 'Dato clínico-administrativo, separado de la identidad de género (columna genero)'
        AFTER `nacionalidad`,
    ADD COLUMN `observaciones_administrativas` TEXT NULL
        COMMENT 'Notas operativas internas (roles 3/4) — jamás contenido clínico'
        AFTER `condiciones_preexistentes`;

-- Backfill de UUIDs públicos + unicidad
UPDATE `pacientes` SET `uuid_publico` = UUID() WHERE `uuid_publico` IS NULL;
ALTER TABLE `pacientes` ADD UNIQUE KEY `uq_paciente_uuid` (`uuid_publico`);

-- Todo paciente NUEVO nace con UUID sin tocar el código de inserción
DROP TRIGGER IF EXISTS `trg_paciente_uuid`;
CREATE TRIGGER `trg_paciente_uuid` BEFORE INSERT ON `pacientes`
FOR EACH ROW SET NEW.uuid_publico = COALESCE(NEW.uuid_publico, UUID());

-- Permisos P-5
INSERT IGNORE INTO `permisos` (`codigo`, `modulo`, `descripcion`, `critico`) VALUES
    ('patients.export_own', 'patients', 'Exportar los datos propios (habeas data)',            0),
    ('patients.export',     'patients', 'Exportar datos de cualquier paciente (auditado)',     1),
    ('patients.edit_admin_notes', 'patients', 'Editar observaciones administrativas del paciente', 0);

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 1, id FROM `permisos` WHERE codigo = 'patients.export_own';

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 4, id FROM `permisos` WHERE codigo = 'patients.export';

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT r.rol_id, p.id FROM (SELECT 3 AS rol_id UNION SELECT 4) r
JOIN `permisos` p ON p.codigo = 'patients.edit_admin_notes';

-- Superadmin (5): catch-all
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 5, id FROM `permisos`;

INSERT INTO `migraciones` (`archivo`) VALUES ('040_paciente_p5.sql');
