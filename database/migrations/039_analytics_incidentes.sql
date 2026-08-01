-- ============================================================
-- Migración 039 — A-1 Analytics + OP-1/OP-2 Centro de incidentes
-- (dominio 09 §2/§3)
-- ============================================================
-- - `eventos_analiticos`: el hecho crudo, append-only, poblado por
--   el listener comodín del EventBus. Jamás contenido clínico.
-- - `agregados_diarios`: la métrica servida (cron nocturno +
--   refresco bajo demanda). REGLA: los KPIs nuevos se leen SOLO
--   de aquí — prohibido query directa a tablas funcionales.
-- - `incidentes` + `incidente_bitacora`: unidad de trabajo del
--   centro operativo (OPS-), ciclo abierto→en_gestion→escalado→
--   resuelto→cerrado con evidencia; automáticos §3.3 con dedupe.
--
-- Ejecutar:
--   mysql -u root vitahome_db --default-character-set=utf8mb4 < database/migrations/039_analytics_incidentes.sql

-- ================================================================
-- 1. Analytics A-1
-- ================================================================

CREATE TABLE IF NOT EXISTS `eventos_analiticos` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `evento`      VARCHAR(60) NOT NULL,
    `dominio`     VARCHAR(30) NOT NULL DEFAULT 'general',
    `entidad_id`  INT UNSIGNED NULL,
    `dimensiones` TEXT NULL COMMENT 'JSON plano: ciudad, especialidad, modalidad, rol… — jamás contenido clínico ni datos personales',
    `valor`       DECIMAL(12,2) NULL,
    `fecha`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ea_evento_fecha` (`evento`, `fecha`),
    KEY `idx_ea_fecha` (`fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='A-1: hecho analítico crudo (09 §2.2) — append-only';

CREATE TABLE IF NOT EXISTS `agregados_diarios` (
    `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `metrica`   VARCHAR(60) NOT NULL,
    `dimension` VARCHAR(120) NOT NULL DEFAULT '' COMMENT 'Clave plana opcional (ej: especialidad:Medicina General)',
    `fecha`     DATE NOT NULL,
    `valor`     DECIMAL(14,2) NOT NULL DEFAULT 0,
    `calculado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_agregado` (`metrica`, `dimension`, `fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='A-1: métrica diaria servida (09 §2.2) — los dashboards leen de aquí';

-- ================================================================
-- 2. Centro de incidentes OP-1
-- ================================================================

CREATE TABLE IF NOT EXISTS `incidentes` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo`        VARCHAR(20) NOT NULL,
    `tipo`          ENUM('profesional_ausente','paciente_ausente','pago_inconsistente','direccion_erronea',
                         'falla_telemedicina','falla_laboratorio','falla_farmacia','falla_tecnica',
                         'queja_servicio','sla_incumplido','integridad_clinica','otro') NOT NULL,
    `origen`        ENUM('manual','automatico') NOT NULL DEFAULT 'manual',
    `entidad_tipo`  VARCHAR(30) NULL COMMENT 'solicitud · pago · sesion_tm · pedido · usuario…',
    `entidad_id`    INT UNSIGNED NULL,
    `descripcion`   VARCHAR(500) NOT NULL,
    `prioridad`     ENUM('baja','media','alta','critica') NOT NULL DEFAULT 'media',
    `estado`        ENUM('abierto','en_gestion','escalado','resuelto','cerrado') NOT NULL DEFAULT 'abierto',
    `responsable_id` INT UNSIGNED NULL,
    `creado_por`    INT UNSIGNED NULL COMMENT 'NULL = el sistema (automático §3.3)',
    `resolucion`    VARCHAR(500) NULL,
    `evidencia_cierre` VARCHAR(500) NULL COMMENT 'Obligatoria al cerrar',
    `fecha_creacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `resuelto_en`   DATETIME NULL,
    `cerrado_en`    DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_incidente_codigo` (`codigo`),
    KEY `idx_inc_estado` (`estado`, `prioridad`),
    KEY `idx_inc_entidad` (`tipo`, `entidad_tipo`, `entidad_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='OP-1: unidad de trabajo del centro operativo (09 §3.2)';

CREATE TABLE IF NOT EXISTS `incidente_bitacora` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `incidente_id` INT UNSIGNED NOT NULL,
    `actor_id`     INT UNSIGNED NULL COMMENT 'NULL = el sistema',
    `entrada`      VARCHAR(500) NOT NULL,
    `fecha`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_bitacora_incidente` (`incidente_id`, `fecha`),
    CONSTRAINT `fk_bitacora_incidente` FOREIGN KEY (`incidente_id`) REFERENCES `incidentes`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='OP-1: historia cronológica inmutable del incidente';

-- ================================================================
-- 3. Permisos
-- ================================================================

INSERT IGNORE INTO `permisos` (`codigo`, `modulo`, `descripcion`, `critico`) VALUES
    ('incidents.create',           'operaciones', 'Abrir incidentes operativos',                     0),
    ('incidents.manage',           'operaciones', 'Gestionar incidentes (tomar, bitácora)',          0),
    ('incidents.escalate',         'operaciones', 'Escalar incidentes al siguiente nivel',           0),
    ('incidents.resolve',          'operaciones', 'Resolver y cerrar incidentes (con evidencia)',    0),
    ('analytics.view_operational', 'analitica',   'Ver métricas operativas y de calidad',            0),
    ('analytics.view_financial',   'analitica',   'Ver métricas financieras agregadas',              0),
    ('analytics.refresh',          'analitica',   'Recalcular los agregados del día bajo demanda',   0);

-- Incidentes: crear todo rol interno operativo; gestión coordinador+admin
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT r.rol_id, p.id
FROM (SELECT 2 AS rol_id UNION SELECT 3 UNION SELECT 4 UNION SELECT 7) r
JOIN `permisos` p ON p.codigo = 'incidents.create';

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT r.rol_id, p.id FROM (SELECT 3 AS rol_id UNION SELECT 4) r
JOIN `permisos` p ON p.codigo IN ('incidents.manage', 'incidents.escalate', 'incidents.resolve');

-- Analytics: operativas coordinador+admin+auditor+contabilidad (la
-- pantalla entra por view_operational; lo financiero exige el suyo)
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT r.rol_id, p.id FROM (SELECT 3 AS rol_id UNION SELECT 4 UNION SELECT 6 UNION SELECT 7) r
JOIN `permisos` p ON p.codigo = 'analytics.view_operational';

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT r.rol_id, p.id FROM (SELECT 4 AS rol_id UNION SELECT 6 UNION SELECT 7) r
JOIN `permisos` p ON p.codigo = 'analytics.view_financial';

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT r.rol_id, p.id FROM (SELECT 3 AS rol_id UNION SELECT 4) r
JOIN `permisos` p ON p.codigo = 'analytics.refresh';

-- Superadmin (5): catch-all
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 5, id FROM `permisos`;

INSERT INTO `migraciones` (`archivo`) VALUES ('039_analytics_incidentes.sql');
