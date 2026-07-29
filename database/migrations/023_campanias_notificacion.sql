-- ============================================================
-- VitaHome — Migración 023: Envíos manuales y campañas (Fase N-3)
-- ============================================================
-- 09-transversales.md §1.2:
--   - Mensaje a un usuario o a un segmento (rol, pacientes con cita
--     mañana, todos los activos), con registro de QUIÉN lo envió y
--     A CUÁNTOS llegó.
--   - In-app siempre (es el registro); email opcional respetando las
--     preferencias N-2 del destinatario (lo no operativo es
--     silenciable — el envío manual usa la categoría 'operativo').
--
-- Ejecutar:
--   mysql -u root --default-character-set=utf8mb4 vitahome_db < database/migrations/023_campanias_notificacion.sql
-- ============================================================

CREATE TABLE IF NOT EXISTS `campanias_notificacion` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo`       VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE',
    `titulo`       VARCHAR(150) NOT NULL,
    `mensaje`      VARCHAR(500) NOT NULL,
    `url`          VARCHAR(255) NULL COMMENT 'Ruta interna opcional del aviso',
    `segmento` ENUM('usuario','rol','cita_manana','activos') NOT NULL,
    `segmento_valor` VARCHAR(50) NULL COMMENT 'usuario_id o rol_id según el segmento',
    `prioridad` ENUM('normal','alta') NOT NULL DEFAULT 'normal',
    `con_email`  TINYINT(1) NOT NULL DEFAULT 0,
    `total_destinatarios` INT UNSIGNED NOT NULL DEFAULT 0,
    `total_emails`        INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Emails despachados (tras preferencias N-2)',
    `enviado_por`  INT UNSIGNED NOT NULL,
    `fecha_envio`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_campania_codigo` (`codigo`),
    INDEX `idx_campania_fecha` (`fecha_envio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Envíos manuales y campañas segmentadas (09 §1.2, N-3)';

-- ── Permisos (09 §1.3) ───────────────────────────────────────
INSERT INTO `permisos` (`codigo`, `descripcion`, `modulo`, `critico`) VALUES
('notifications.send_manual',      'Enviar avisos manuales a usuarios o segmentos', 'notificaciones', 0),
('notifications.manage_campaigns', 'Gestionar campañas segmentadas',                'notificaciones', 1);

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 3, id FROM `permisos` WHERE `codigo` = 'notifications.send_manual';
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 4, id FROM `permisos` WHERE `codigo` IN ('notifications.send_manual','notifications.manage_campaigns');
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 5, id FROM `permisos`;

INSERT INTO `migraciones` (`archivo`) VALUES ('023_campanias_notificacion.sql');
