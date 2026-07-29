-- ============================================================
-- VitaHome — Migración 025: Conciliación + cierres contables (Fase F-4)
-- ============================================================
-- 06-financiero.md §4.1:
--   - Conciliación: cruce de pagos aprobados vs. extracto bancario
--     (carga manual CSV en MVP); las diferencias quedan como
--     PARTIDAS EN INVESTIGACIÓN con responsable.
--   - Cierre mensual: CONGELA el período (ningún movimiento
--     retroactivo), genera el resumen (ingresos, comisiones,
--     honorarios, reembolsos, saldos) y lo FIRMA quien cierra.
--     Reapertura solo Superadmin, auditada, excepcional.
--
-- Ejecutar:
--   mysql -u root --default-character-set=utf8mb4 vitahome_db < database/migrations/025_conciliacion_cierres.sql
-- ============================================================

-- ── Corridas de conciliación ─────────────────────────────────
CREATE TABLE IF NOT EXISTS `conciliaciones` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo`         VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE',
    `extracto_nombre` VARCHAR(150) NOT NULL,
    `total_lineas`   INT UNSIGNED NOT NULL DEFAULT 0,
    `total_cruzadas` INT UNSIGNED NOT NULL DEFAULT 0,
    `total_partidas` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Líneas sin cruce → investigación',
    `cargado_por`    INT UNSIGNED NOT NULL,
    `fecha_carga`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_conciliacion_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Corridas de conciliación bancaria (06 §4.1, F-4)';

-- ── Líneas del extracto y su cruce ───────────────────────────
CREATE TABLE IF NOT EXISTS `conciliacion_partidas` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `conciliacion_id` INT UNSIGNED NOT NULL,
    `referencia`      VARCHAR(100) NOT NULL,
    `monto`           DECIMAL(12,2) NOT NULL,
    `fecha_movimiento` DATE NULL,
    `estado` ENUM('cruzada','investigacion','resuelta') NOT NULL,
    `pago_id`        INT UNSIGNED NULL COMMENT 'Pago cruzado (si hubo match)',
    `diferencia`     DECIMAL(12,2) NULL COMMENT 'Monto extracto - monto pago (si difieren)',
    `responsable_id` INT UNSIGNED NULL,
    `resolucion`     VARCHAR(255) NULL,
    `fecha_resolucion` DATETIME NULL,
    PRIMARY KEY (`id`),
    INDEX `idx_partida_estado` (`estado`),
    CONSTRAINT `fk_partida_conciliacion` FOREIGN KEY (`conciliacion_id`) REFERENCES `conciliaciones` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Líneas del extracto: cruzadas o partidas en investigación (F-4)';

-- ── Cierres contables mensuales ──────────────────────────────
CREATE TABLE IF NOT EXISTS `cierres_contables` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `periodo`     CHAR(7) NOT NULL COMMENT 'YYYY-MM',
    `estado` ENUM('cerrado','reabierto') NOT NULL DEFAULT 'cerrado',
    `resumen_json` TEXT NOT NULL COMMENT 'Ingresos, comisiones, honorarios, reembolsos, saldos — congelado',
    `firma_hash`  CHAR(64) NOT NULL COMMENT 'SHA-256 de periodo|resumen|actor|momento',
    `cerrado_por` INT UNSIGNED NOT NULL,
    `fecha_cierre` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `reabierto_por` INT UNSIGNED NULL,
    `reapertura_motivo` VARCHAR(255) NULL,
    `fecha_reapertura` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_cierre_periodo` (`periodo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Cierres mensuales con congelamiento y firma (06 §4.1, F-4)';

-- ── Permisos (06 §4.2) ───────────────────────────────────────
INSERT INTO `permisos` (`codigo`, `descripcion`, `modulo`, `critico`) VALUES
('reconciliation.manage', 'Cargar extractos y resolver partidas en investigación', 'financiero', 0),
('closings.manage',       'Cerrar períodos contables (congela el mes)',            'financiero', 1),
('closings.reopen',       'Reabrir un período cerrado — excepcional',              'financiero', 1);

-- Contabilidad (7): concilia y cierra
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 7, id FROM `permisos` WHERE `codigo` IN ('reconciliation.manage','closings.manage');

-- Reapertura: SOLO Superadmin (catch-all); ningún otro rol la recibe
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 5, id FROM `permisos`;

INSERT INTO `migraciones` (`archivo`) VALUES ('025_conciliacion_cierres.sql');
