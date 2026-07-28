-- ============================================================
-- VitaHome — Migración 009: Feature Flags, Estados de Pago y Cron
-- ============================================================
-- Segundo paso de la ruta crítica (docs/dominios/10 §8):
--   - Feature Flags (10 §4.2) con los flags comprometidos por la serie
--   - Estados de pago nuevos 25/26/27 (06 §3.1) — habilitan el job de
--     expiración; ids nuevos, jamás se renumeran los existentes
--   - Registro de trabajos cron (heartbeat para Health Check, 10 §4.1)
--   - Multi-rol demostrado: la cuenta admin seed recibe además el rol
--     superadministrador para poder gestionar flags (permiso crítico)
--
-- Ejecutar:
--   mysql -u root vitahome_db < database/migrations/009_config_flags_cron.sql
-- ============================================================

-- ──────────────────────────────────────────────
-- 1. Feature Flags
-- ──────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `feature_flags` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `clave`         VARCHAR(80)  NOT NULL,
    `descripcion`   VARCHAR(255) NOT NULL,
    `activo`        TINYINT(1)   NOT NULL DEFAULT 0,
    `alcance`       TEXT NULL COMMENT 'JSON reservado: {ciudades:[], roles:[], porcentaje:} — NULL = global',
    `vigente_desde` DATETIME NULL,
    `vigente_hasta` DATETIME NULL,
    `modificado_por` INT UNSIGNED NULL,
    `fecha_creacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_flag_clave` (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Flags comprometidos por la serie de diseño (todos apagados al nacer)
INSERT INTO `feature_flags` (`clave`, `descripcion`, `activo`) VALUES
('insurance.enabled',     'Insurance Service: convenios, autorizaciones y multi-pagador (06 §7)', 0),
('telemedicine.enabled',  'Telemedicina TM-1: salas por sesión con consentimiento (07 §4)',        0),
('laboratory.enabled',    'Laboratory Service LB-1: ciclo de órdenes y toma de muestras (07 §3)',  0),
('pharmacy.enabled',      'Pharmacy Service PH-1: pedidos de fórmulas a domicilio (07 §2)',        0),
('ai.enabled',            'Plataforma de IA: interruptor maestro del AI Core (08)',                0),
('ai.clinical_external',  'Permite enviar contenido clínico seudonimizado a proveedores de IA (08 §4)', 0),
('dispatch.d2_propuesta', 'Dispatch D2: propuesta automática con score explicable (05 §5)',        0),
('payments.expiracion',   'Expiración automática de pagos sin comprobante (06 §3.4, job de cron)', 1)
ON DUPLICATE KEY UPDATE `descripcion` = VALUES(`descripcion`);

-- ──────────────────────────────────────────────
-- 2. Estados de pago nuevos (06 §3.1) — catálogo, sin renumerar
-- ──────────────────────────────────────────────

INSERT INTO `tabla_estados` (`id`, `nombre`, `codigo`) VALUES
(25, 'Reembolsado', 'reembolsado'),
(26, 'Anulado',     'anulado'),
(27, 'Expirado',    'expirado')
ON DUPLICATE KEY UPDATE `nombre` = VALUES(`nombre`);

-- ──────────────────────────────────────────────
-- 3. Registro de trabajos cron (heartbeat del Health Check)
-- ──────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `cron_jobs` (
    `job`             VARCHAR(80) NOT NULL,
    `ultima_corrida`  DATETIME NULL,
    `ultimo_estado`   ENUM('ok','error','omitido') NULL,
    `ultimo_detalle`  VARCHAR(500) NULL,
    `duracion_ms`     INT UNSIGNED NULL,
    `corridas_total`  INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`job`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Parámetros de los primeros jobs (ConfigService los lee con precedencia BD)
INSERT INTO `configuracion` (`clave`, `valor`, `tipo`, `descripcion`, `categoria`) VALUES
('pago_expiracion_dias',       '5', 'integer', 'Días sin comprobante antes de expirar un pago pendiente', 'pagos'),
('recordatorio_cita_horas',   '24', 'integer', 'Antelación en horas del recordatorio de cita',            'agenda')
ON DUPLICATE KEY UPDATE `descripcion` = VALUES(`descripcion`);

-- ──────────────────────────────────────────────
-- 4. Multi-rol: la cuenta admin seed también es superadministrador
--    (necesario para gestionar flags: feature_flags.manage es crítico)
-- ──────────────────────────────────────────────

INSERT IGNORE INTO `usuario_roles` (`usuario_id`, `rol_id`)
SELECT u.id, 5 FROM `usuarios` u WHERE u.email = 'admin@vitahome.com';

INSERT INTO `migraciones` (`archivo`) VALUES ('009_config_flags_cron.sql');
