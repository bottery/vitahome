-- ============================================================
-- Migración 037 — I-2: Estados de cuenta + sesiones activas +
-- historial de accesos (dominio 01 §5.2/§7/§9)
-- ============================================================
-- - `usuarios.estado`: máquina de estados de la CUENTA (§7),
--   independiente del estado administrativo del paciente (P-3).
--   `activo` se conserva como columna espejo legada (activo=1 solo
--   cuando estado='activo') — todas las queries existentes siguen
--   funcionando sin tocar.
-- - `sesiones_activas`: una fila por sesión PHP (fingerprint =
--   SHA-256 del session_id, nunca el ID en claro). Habilita "Mis
--   sesiones", revocación remota e invalidación masiva al cambiar
--   contraseña.
-- - `historial_accesos`: todo evento de acceso (login ok/fallo,
--   logout, resets, cambios de contraseña) con user-agent parseado.
-- - `eventos_seguridad`: cada disparo de regla de anomalía (§9).
--
-- Ejecutar:
--   mysql -u root vitahome_db --default-character-set=utf8mb4 < database/migrations/037_identidad_i2.sql

-- ================================================================
-- 1. Estado de la cuenta (§7)
-- ================================================================

ALTER TABLE `usuarios`
    ADD COLUMN `estado` ENUM('verificacion_pendiente','pendiente','activo','suspendido','bloqueado','eliminado')
        NOT NULL DEFAULT 'activo' AFTER `activo`,
    ADD COLUMN `estado_motivo` VARCHAR(255) NULL AFTER `estado`,
    ADD COLUMN `estado_cambiado_por` INT UNSIGNED NULL AFTER `estado_motivo`,
    ADD COLUMN `estado_cambiado_en` DATETIME NULL AFTER `estado_cambiado_por`;

-- Backfill desde la columna legada
UPDATE `usuarios` SET `estado` = IF(`activo` = 1, 'activo', 'suspendido');

-- ================================================================
-- 2. Sesiones activas (§5.2)
-- ================================================================

CREATE TABLE IF NOT EXISTS `sesiones_activas` (
    `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id`          INT UNSIGNED NOT NULL,
    `session_fingerprint` CHAR(64) NOT NULL COMMENT 'SHA-256 del session_id PHP — nunca el ID en claro',
    `ip`                  VARCHAR(45) NULL,
    `user_agent`          VARCHAR(255) NULL,
    `dispositivo`         VARCHAR(30) NULL,
    `navegador`           VARCHAR(40) NULL,
    `so`                  VARCHAR(40) NULL,
    `creada_en`           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `ultima_actividad`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `cerrada_en`          DATETIME NULL,
    `motivo_cierre`       ENUM('logout','expiracion','invalidada_por_cambio_password','revocada_por_usuario','revocada_por_admin','seguridad') NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_sesion_fingerprint` (`session_fingerprint`),
    KEY `idx_sesion_usuario` (`usuario_id`, `cerrada_en`),
    CONSTRAINT `fk_sesion_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='I-2: sesiones visibles y revocables (01 §5.2)';

-- ================================================================
-- 3. Historial de accesos (§9)
-- ================================================================

CREATE TABLE IF NOT EXISTS `historial_accesos` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id`      INT UNSIGNED NULL COMMENT 'NULL cuando el email no existe (también se registra)',
    `email_intentado` VARCHAR(255) NULL,
    `exito`           TINYINT(1) NOT NULL DEFAULT 0,
    `tipo`            ENUM('login','logout','reset_solicitado','reset_completado','cambio_password','sesion_revocada','desbloqueo') NOT NULL,
    `ip`              VARCHAR(45) NULL,
    `user_agent`      VARCHAR(255) NULL,
    `dispositivo`     VARCHAR(30) NULL,
    `navegador`       VARCHAR(40) NULL,
    `so`              VARCHAR(40) NULL,
    `fecha`           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_acceso_usuario` (`usuario_id`, `fecha`),
    KEY `idx_acceso_tipo` (`tipo`, `fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='I-2: registro de accesos (01 §9)';

-- ================================================================
-- 4. Eventos de seguridad (disparos de reglas de anomalía)
-- ================================================================

CREATE TABLE IF NOT EXISTS `eventos_seguridad` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id` INT UNSIGNED NULL,
    `regla`      VARCHAR(60) NOT NULL COMMENT 'intentos_fallidos · dispositivo_nuevo · sesiones_simultaneas · bloqueo_por_fallos · resets_repetidos',
    `detalle`    VARCHAR(255) NULL,
    `ip`         VARCHAR(45) NULL,
    `fecha`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_evtseg_usuario` (`usuario_id`, `fecha`),
    KEY `idx_evtseg_regla` (`regla`, `fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='I-2: reglas de anomalía disparadas (01 §9)';

-- ================================================================
-- 5. Permisos
-- ================================================================

INSERT IGNORE INTO `permisos` (`codigo`, `modulo`, `descripcion`, `critico`) VALUES
    ('sessions.view_own',    'usuarios', 'Ver las sesiones activas propias',                    0),
    ('sessions.revoke_own',  'usuarios', 'Cerrar sesiones propias remotas',                     0),
    ('sessions.revoke_any',  'usuarios', 'Revocar sesiones de cualquier usuario',               1),
    ('users.delete',         'usuarios', 'Eliminación lógica de cuentas (irreversible por UI)', 1),
    ('access_log.view',      'auditoria', 'Ver historial de accesos y eventos de seguridad',    0);

-- Sesiones propias: todos los roles operativos
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT r.rol_id, p.id
FROM (SELECT 1 AS rol_id UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 6 UNION SELECT 7) r
JOIN `permisos` p ON p.codigo IN ('sessions.view_own', 'sessions.revoke_own');

-- Revocación administrativa y eliminación de cuentas: admin
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 4, id FROM `permisos` WHERE codigo IN ('sessions.revoke_any', 'users.delete');

-- Historial de accesos: admin y auditor (solo lectura estructural)
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT r.rol_id, p.id FROM (SELECT 4 AS rol_id UNION SELECT 6) r
JOIN `permisos` p ON p.codigo = 'access_log.view';

-- Superadmin (5): catch-all
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 5, id FROM `permisos`;

-- ================================================================
-- 6. Configuración de las reglas de anomalía
-- ================================================================

INSERT IGNORE INTO `configuracion` (`clave`, `valor`, `tipo`, `descripcion`, `categoria`) VALUES
    ('seguridad_sesiones_umbral', '3', 'integer', 'Sesiones activas simultáneas que disparan la alerta al usuario (01 §9)', 'seguridad'),
    ('seguridad_fallos_bloqueo_24h', '15', 'integer', 'Intentos fallidos en 24h que bloquean la cuenta (≈3 ventanas de rate limit)', 'seguridad'),
    ('seguridad_resets_alerta_24h', '3', 'integer', 'Solicitudes de reset en 24h que alertan a administradores', 'seguridad');

INSERT INTO `migraciones` (`archivo`) VALUES ('037_identidad_i2.sql');
