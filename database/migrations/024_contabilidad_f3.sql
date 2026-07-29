-- ============================================================
-- VitaHome — Migración 024: Rol Contabilidad + nómina consolidada
--                            + notas de ajuste (Fase F-3)
-- ============================================================
-- 06-financiero.md §4:
--   - Rol semilla CONTABILIDAD (id 7) con SEGREGACIÓN DE FUNCIONES:
--     quien registra no aprueba, quien aprueba no concilia; sin
--     aprobación de pagos, sin dispersión y sin acceso clínico.
--   - `lotes_dispersion`: nómina consolidada por período
--     (borrador → aprobado → dispersado); la dispersión individual
--     vigente se mantiene para casos sueltos.
--   - `notas_ajuste`: crédito/débito con doble control (crea
--     Contabilidad, aprueba Admin); SIEMPRE como movimiento nuevo
--     en el ledger referenciando al original.
--
-- Ejecutar:
--   mysql -u root --default-character-set=utf8mb4 vitahome_db < database/migrations/024_contabilidad_f3.sql
-- ============================================================

-- ── Rol semilla + usuario de prueba ──────────────────────────
INSERT IGNORE INTO `roles` (`id`, `nombre`, `descripcion`) VALUES
(7, 'contabilidad', 'Rol financiero con segregación de funciones (06 §4.2)');

INSERT IGNORE INTO `usuarios` (`rol_id`, `email`, `password_hash`, `nombre`, `apellido`, `telefono`, `documento_tipo`, `documento_numero`, `activo`, `email_verificado`)
VALUES (7, 'contabilidad@vitahome.com', '$2y$10$HVbX7cENqH3kOLzIC9smZujw0lF1VjVYn4greqTi6IrCzarDLeHLu', 'Patricia', 'Contreras Mejía', '3007654321', 'CC', '1066554433', 1, 1);

INSERT IGNORE INTO `usuario_roles` (`usuario_id`, `rol_id`)
SELECT id, 7 FROM `usuarios` WHERE `email` = 'contabilidad@vitahome.com';

-- ── Nómina consolidada: lotes de dispersión (06 §4.1) ────────
CREATE TABLE IF NOT EXISTS `lotes_dispersion` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo`        VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE',
    `periodo_inicio` DATE NOT NULL,
    `periodo_fin`    DATE NOT NULL,
    `estado` ENUM('borrador','aprobado','dispersado','anulado') NOT NULL DEFAULT 'borrador',
    `total`               DECIMAL(14,2) NOT NULL DEFAULT 0,
    `total_liquidaciones` INT UNSIGNED NOT NULL DEFAULT 0,
    `total_profesionales` INT UNSIGNED NOT NULL DEFAULT 0,
    `creado_por`     INT UNSIGNED NOT NULL COMMENT 'Contabilidad',
    `aprobado_por`   INT UNSIGNED NULL COMMENT 'Admin (≠ creador)',
    `dispersado_por` INT UNSIGNED NULL,
    `referencia`     VARCHAR(100) NULL COMMENT 'Referencia bancaria de la dispersión',
    `anulado_motivo` VARCHAR(255) NULL,
    `fecha_creacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_aprobacion` DATETIME NULL,
    `fecha_dispersion` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_lote_codigo` (`codigo`),
    INDEX `idx_lote_estado` (`estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Nómina consolidada por período (06 §4.1, F-3)';

ALTER TABLE `liquidaciones`
    ADD COLUMN `lote_id` INT UNSIGNED NULL AFTER `generado_por`,
    ADD CONSTRAINT `fk_liquidaciones_lote` FOREIGN KEY (`lote_id`) REFERENCES `lotes_dispersion` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE;

-- ── Notas crédito/débito (06 §4.1) ───────────────────────────
CREATE TABLE IF NOT EXISTS `notas_ajuste` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo`         VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE',
    `tipo` ENUM('credito','debito') NOT NULL COMMENT 'credito = a favor del profesional',
    `liquidacion_id` INT UNSIGNED NOT NULL COMMENT 'Movimiento original que se ajusta',
    `monto`          DECIMAL(12,2) NOT NULL,
    `motivo`         VARCHAR(255) NOT NULL,
    `estado` ENUM('pendiente','aprobada','rechazada') NOT NULL DEFAULT 'pendiente',
    `creada_por`     INT UNSIGNED NOT NULL COMMENT 'Contabilidad',
    `decidida_por`   INT UNSIGNED NULL COMMENT 'Admin (≠ creador)',
    `decision_motivo` VARCHAR(255) NULL,
    `fecha_creacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_decision` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_nota_codigo` (`codigo`),
    INDEX `idx_nota_estado` (`estado`),
    CONSTRAINT `fk_nota_liquidacion` FOREIGN KEY (`liquidacion_id`) REFERENCES `liquidaciones` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Notas crédito/débito con doble control (06 §4.1, F-3)';

-- ── Permisos (06 §4.2, con segregación) ──────────────────────
INSERT INTO `permisos` (`codigo`, `descripcion`, `modulo`, `critico`) VALUES
('settlements.view',          'Consultar liquidaciones y lotes de dispersión',      'financiero', 0),
('settlements.batch_create',  'Armar lotes de nómina consolidada (borrador)',        'financiero', 0),
('settlements.batch_approve', 'Aprobar y dispersar lotes de nómina',                 'financiero', 1),
('adjustment_notes.create',   'Crear notas crédito/débito (quedan pendientes)',      'financiero', 0),
('adjustment_notes.approve',  'Aprobar o rechazar notas de ajuste',                  'financiero', 1),
('reports.export',            'Exportar reportes financieros',                       'financiero', 0),
('income_certificates.download_own', 'Descargar el certificado de ingresos propio',  'financiero', 0);

-- Contabilidad (7): registra y consulta — NUNCA aprueba ni dispersa
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 7, id FROM `permisos` WHERE `codigo` IN
('finance.view','ledger.view','settlements.view','settlements.batch_create','adjustment_notes.create','reports.export');

-- Admin (4): aprueba y dispersa — el doble control creador≠aprobador va en servidor
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 4, id FROM `permisos` WHERE `codigo` IN
('settlements.view','settlements.batch_approve','adjustment_notes.approve','reports.export');

-- Auditor (6): solo lectura
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 6, id FROM `permisos` WHERE `codigo` IN ('settlements.view');

-- Profesional (2): su propio certificado de ingresos
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 2, id FROM `permisos` WHERE `codigo` = 'income_certificates.download_own';

-- Superadmin: catch-all
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 5, id FROM `permisos`;

INSERT INTO `migraciones` (`archivo`) VALUES ('024_contabilidad_f3.sql');
