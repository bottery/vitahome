-- ============================================================
-- Migración 030 — TM-1: Telemedicina, sala gestionada (dominio 07 §4)
-- ============================================================
-- - `sesiones_telemedicina`: sala por sesión (1:1 con la cita
--   virtual) con enlace ÚNICO por sesión — nunca el enlace personal
--   fijo del profesional. Compuerta: sin consentimiento de
--   telemedicina aceptado (04 C-5) la sala no se crea.
-- - `sesion_conexiones`: quién estuvo y cuándo (auditable).
-- - Grabación: columnas presentes pero OFF por defecto — habilitarla
--   es TM-3 (doble consentimiento + retención Compliance).
-- - Permisos TM-1 + activación del flag telemedicine.enabled.
--
-- Ejecutar:
--   mysql -u root vitahome_db --default-character-set=utf8mb4 < database/migrations/030_telemedicina_tm1.sql

-- ================================================================
-- 1. Sesiones de telemedicina
-- ================================================================

CREATE TABLE IF NOT EXISTS `sesiones_telemedicina` (
    `id`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo`             VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE',
    `solicitud_id`       INT UNSIGNED NOT NULL,
    `atencion_id`        INT UNSIGNED NULL COMMENT 'Se enlaza al iniciar la atención (04)',
    `consentimiento_id`  INT UNSIGNED NOT NULL COMMENT 'Compuerta: consentimiento telemedicina ACEPTADO (C-5)',
    `proveedor`          VARCHAR(30) NOT NULL DEFAULT 'jitsi',
    `sala_id`            VARCHAR(80) NOT NULL COMMENT 'Nombre de sala único por sesión',
    `enlace_token`       CHAR(32) NOT NULL COMMENT 'Token único de la sesión — jamás el enlace fijo del profesional',
    `estado`             ENUM('sala_creada','esperando_paciente','esperando_profesional','en_curso','finalizada','fallida','cancelada')
                         NOT NULL DEFAULT 'sala_creada',
    `paciente_presente`     TINYINT(1) NOT NULL DEFAULT 0,
    `profesional_presente`  TINYINT(1) NOT NULL DEFAULT 0,
    `iniciada_en`        DATETIME NULL,
    `finalizada_en`      DATETIME NULL,
    `motivo_fallo`       VARCHAR(255) NULL,
    `calidad_puntuacion` TINYINT UNSIGNED NULL COMMENT '1-5 reportada al finalizar',
    `grabacion_habilitada`   TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'TM-3: off por defecto, doble consentimiento',
    `grabacion_documento_id` INT UNSIGNED NULL,
    `creada_por`         INT UNSIGNED NULL COMMENT 'NULL = cron',
    `fecha_creacion`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_sesion_solicitud` (`solicitud_id`),
    UNIQUE KEY `uq_sesion_token` (`enlace_token`),
    KEY `idx_sesion_estado` (`estado`),
    CONSTRAINT `fk_tm_solicitud` FOREIGN KEY (`solicitud_id`) REFERENCES `solicitudes`(`id`),
    CONSTRAINT `fk_tm_atencion` FOREIGN KEY (`atencion_id`) REFERENCES `atenciones`(`id`),
    CONSTRAINT `fk_tm_consentimiento` FOREIGN KEY (`consentimiento_id`) REFERENCES `consentimientos_clinicos`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- 2. Registro de conexiones ("quién estuvo y cuándo")
-- ================================================================

CREATE TABLE IF NOT EXISTS `sesion_conexiones` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `sesion_id`      INT UNSIGNED NOT NULL,
    `usuario_id`     INT UNSIGNED NOT NULL,
    `rol_en_sesion`  ENUM('paciente','profesional') NOT NULL,
    `evento`         ENUM('entra','sale') NOT NULL,
    `ip`             VARCHAR(45) NULL,
    `user_agent`     VARCHAR(300) NULL,
    `momento`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_conexion_sesion` (`sesion_id`, `momento`),
    CONSTRAINT `fk_cx_sesion` FOREIGN KEY (`sesion_id`) REFERENCES `sesiones_telemedicina`(`id`),
    CONSTRAINT `fk_cx_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- 3. Permisos TM-1 (07 §4.4)
-- ================================================================

INSERT IGNORE INTO `permisos` (`codigo`, `modulo`, `descripcion`, `critico`) VALUES
    ('telemedicine.join_own',          'telemedicina', 'Entrar a la sesión propia (paciente)', 0),
    ('telemedicine.host',              'telemedicina', 'Iniciar y finalizar la sesión propia (profesional)', 0),
    ('telemedicine.monitor',           'telemedicina', 'Tablero de sesiones: estados y calidad, jamás el contenido', 0),
    ('telemedicine.resolve_incidents', 'telemedicina', 'Resolver incidencias de sesión (fallida → circuito no-show)', 0),
    ('telemedicine.configure',         'telemedicina', 'Configurar proveedor y flag de telemedicina', 1);

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 1, id FROM `permisos` WHERE `codigo` = 'telemedicine.join_own';

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 2, id FROM `permisos` WHERE `codigo` = 'telemedicine.host';

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT r.rol_id, p.id FROM (SELECT 3 AS rol_id UNION SELECT 4) r
JOIN `permisos` p ON p.codigo IN ('telemedicine.monitor', 'telemedicine.resolve_incidents');

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 4, id FROM `permisos` WHERE `codigo` = 'telemedicine.configure';

-- Superadmin (5): catch-all
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 5, id FROM `permisos`;

-- ================================================================
-- 4. Encender la telemedicina (flag sembrado apagado en la 009)
-- ================================================================

UPDATE `feature_flags` SET `activo` = 1 WHERE `clave` = 'telemedicine.enabled';

INSERT INTO `migraciones` (`archivo`) VALUES ('030_telemedicina_tm1.sql');
