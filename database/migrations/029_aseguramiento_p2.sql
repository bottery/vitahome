-- ============================================================
-- Migración 029 — P-2: Aseguramiento declarativo (dominio 02 §4/§10)
-- ============================================================
-- - `aseguradoras`: catálogo administrable (eps · prepagada ·
--   seguro_particular) con semillas del mercado colombiano.
-- - `paciente_aseguramiento`: afiliaciones DECLARADAS por el
--   paciente (una vigente por tipo; pueden convivir EPS +
--   prepagada + seguro). Registrar NO implica cobertura — la
--   validación real es del futuro Insurance Platform (02 §9.6).
--   El coordinador puede marcar la afiliación como verificada.
-- - Permisos insurances.manage_own (paciente) e insurances.verify
--   (coordinador/admin).
--
-- Ejecutar:
--   mysql -u root vitahome_db --default-character-set=utf8mb4 < database/migrations/029_aseguramiento_p2.sql

-- ================================================================
-- 1. Catálogo de aseguradoras
-- ================================================================

CREATE TABLE IF NOT EXISTS `aseguradoras` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre`     VARCHAR(120) NOT NULL,
    `tipo`       ENUM('eps','prepagada','seguro_particular') NOT NULL,
    `activo`     TINYINT(1) NOT NULL DEFAULT 1,
    `creado_en`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_aseguradora` (`nombre`, `tipo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `aseguradoras` (`nombre`, `tipo`) VALUES
    ('Nueva EPS', 'eps'),
    ('EPS Sura', 'eps'),
    ('Sanitas EPS', 'eps'),
    ('Salud Total EPS', 'eps'),
    ('Compensar EPS', 'eps'),
    ('Famisanar EPS', 'eps'),
    ('Coosalud EPS', 'eps'),
    ('Mutual Ser EPS', 'eps'),
    ('Aliansalud EPS', 'eps'),
    ('Colsanitas Medicina Prepagada', 'prepagada'),
    ('Colmédica Medicina Prepagada', 'prepagada'),
    ('Sura Medicina Prepagada', 'prepagada'),
    ('Medplus Medicina Prepagada', 'prepagada'),
    ('Seguros Bolívar', 'seguro_particular'),
    ('Allianz Seguros', 'seguro_particular'),
    ('AXA Colpatria Seguros', 'seguro_particular'),
    ('Mapfre Seguros', 'seguro_particular');

-- ================================================================
-- 2. Afiliaciones declaradas del paciente
-- ================================================================

CREATE TABLE IF NOT EXISTS `paciente_aseguramiento` (
    `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `paciente_id`       INT UNSIGNED NOT NULL,
    `aseguradora_id`    INT UNSIGNED NOT NULL,
    `tipo`              ENUM('eps','prepagada','seguro_particular') NOT NULL
                        COMMENT 'Copiado del catálogo al declarar (estable ante cambios del catálogo)',
    `numero_afiliacion` VARCHAR(50) NULL,
    `vigente_desde`     DATE NOT NULL,
    `vigente_hasta`     DATE NULL COMMENT 'NULL = vigente; se cierra al declarar otra del mismo tipo o al retirar',
    `verificado`        TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Declarativo: verificado NO implica cobertura (02 §9.6)',
    `verificado_por`    INT UNSIGNED NULL,
    `verificado_en`     DATETIME NULL,
    `creado_en`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_pas_paciente` (`paciente_id`, `tipo`, `vigente_hasta`),
    CONSTRAINT `fk_pas_paciente` FOREIGN KEY (`paciente_id`) REFERENCES `pacientes`(`id`),
    CONSTRAINT `fk_pas_aseguradora` FOREIGN KEY (`aseguradora_id`) REFERENCES `aseguradoras`(`id`),
    CONSTRAINT `fk_pas_verificador` FOREIGN KEY (`verificado_por`) REFERENCES `usuarios`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- 3. Permisos P-2
-- ================================================================

INSERT IGNORE INTO `permisos` (`codigo`, `modulo`, `descripcion`, `critico`) VALUES
    ('insurances.manage_own', 'patients', 'El paciente declara y retira su aseguramiento', 0),
    ('insurances.verify',     'patients', 'Marcar una afiliación declarada como verificada', 0);

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 1, id FROM `permisos` WHERE `codigo` = 'insurances.manage_own';

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT r.rol_id, p.id FROM (SELECT 3 AS rol_id UNION SELECT 4) r
JOIN `permisos` p ON p.codigo = 'insurances.verify';

-- Superadmin (5): catch-all
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 5, id FROM `permisos`;

INSERT INTO `migraciones` (`archivo`) VALUES ('029_aseguramiento_p2.sql');
