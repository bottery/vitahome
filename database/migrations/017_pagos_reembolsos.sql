-- ============================================================
-- VitaHome — Migración 017: Ciclo de pago completo + Reembolsos
-- (Fases F-1 y F-2 del dominio 06-financiero.md)
-- ============================================================
-- F-1 (06 §3.2, §3.5, §3.6): código formal del pago, snapshot
--   descuento/impuestos, dispositivo de aprobación, reversa
--   administrativa y anulación.
-- F-2 (06 §3.3): tabla `reembolsos` con circuito de doble control
--   (solicita coordinador → autoriza/ejecuta admin) + evidencia.
--
-- Ejecutar:
--   mysql -u root vitahome_db < database/migrations/017_pagos_reembolsos.sql
-- ============================================================

-- ── F-1: campos del pago (06 §3.2) ───────────────────────────
ALTER TABLE `pagos`
    ADD COLUMN `codigo` VARCHAR(40) NULL AFTER `solicitud_id`,
    ADD COLUMN `descuento` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `monto`,
    ADD COLUMN `impuestos` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `descuento`,
    ADD COLUMN `dispositivo_aprobacion` VARCHAR(255) NULL AFTER `notas_verificacion`;

-- Backfill: código formal propio, independiente de la referencia
-- bancaria que digita el paciente (determinístico y único).
UPDATE `pagos` SET `codigo` = CONCAT('PAY-', LPAD(`id`, 8, '0'))
WHERE `codigo` IS NULL;

ALTER TABLE `pagos` ADD UNIQUE KEY `uq_pagos_codigo` (`codigo`);

-- ── F-2: circuito de reembolsos (06 §3.3) ────────────────────
CREATE TABLE IF NOT EXISTS `reembolsos` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `pago_id`        INT UNSIGNED NOT NULL,
    `solicitud_id`   INT UNSIGNED NOT NULL,
    `monto`          DECIMAL(10,2) NOT NULL COMMENT 'Total o parcial (política no-show 05 §7)',
    `motivo`         VARCHAR(500) NOT NULL,
    `origen`         ENUM('cancelacion','no_show','error_operativo','garantia') NOT NULL,
    `estado`         ENUM('solicitado','autorizado','ejecutado','negado') NOT NULL DEFAULT 'solicitado',
    -- Doble control: quien solicita nunca autoriza (06 §3.3)
    `solicitado_por` INT UNSIGNED NOT NULL,
    `autorizado_por` INT UNSIGNED NULL,
    `ejecutado_por`  INT UNSIGNED NULL,
    `negado_motivo`  VARCHAR(500) NULL,
    -- Evidencia de la transferencia de devolución (File Storage)
    `evidencia`               VARCHAR(255) NULL,
    `evidencia_nombre`        VARCHAR(255) NULL,
    `evidencia_mime`          VARCHAR(100) NULL,
    `referencia_transferencia` VARCHAR(100) NULL,
    `fecha_solicitud`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_autorizacion` DATETIME NULL,
    `fecha_ejecucion`    DATETIME NULL,
    `fecha_actualizacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_reembolsos_pago` (`pago_id`),
    INDEX `idx_reembolsos_solicitud` (`solicitud_id`),
    INDEX `idx_reembolsos_estado` (`estado`),
    CONSTRAINT `fk_reembolsos_pago` FOREIGN KEY (`pago_id`) REFERENCES `pagos` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_reembolsos_solicitud` FOREIGN KEY (`solicitud_id`) REFERENCES `solicitudes` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_reembolsos_solicitante` FOREIGN KEY (`solicitado_por`) REFERENCES `usuarios` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `chk_reembolsos_monto` CHECK (`monto` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Circuito manual de reembolsos con doble control (06 §3.3)';

-- ── Permisos nuevos del dominio (06 §8, notación 01 §6.2) ────
INSERT INTO `permisos` (`codigo`, `descripcion`, `modulo`, `critico`) VALUES
('payments.revert',        'Reversa administrativa: deshacer una aprobación errónea (06 §3.6)', 'Pagos', 1),
('payments.void',          'Anular un pago que nunca debió existir (06 §3.1)',                  'Pagos', 1),
('refunds.request',        'Solicitar reembolso de un pago verificado',                          'Pagos', 0),
('refunds.authorize',      'Autorizar o negar reembolsos (doble control)',                       'Pagos', 1),
('refunds.execute',        'Ejecutar reembolsos autorizados registrando evidencia',              'Pagos', 1),
('refunds.view',           'Consultar el circuito de reembolsos',                                'Pagos', 0),
('receipts.download_own',  'Descargar recibos de pagos propios',                                 'Pagos', 0)
ON DUPLICATE KEY UPDATE `descripcion` = VALUES(`descripcion`);

-- Paciente (1): recibos propios
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 1, id FROM `permisos` WHERE `codigo` IN ('receipts.download_own');

-- Coordinador (3): solicita y consulta reembolsos
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 3, id FROM `permisos` WHERE `codigo` IN ('refunds.request','refunds.view');

-- Administrador (4): reversa, anulación y doble control del reembolso
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 4, id FROM `permisos` WHERE `codigo` IN (
    'payments.revert','payments.void',
    'refunds.request','refunds.authorize','refunds.execute','refunds.view'
);

-- Superadministrador (5): TODOS (regla de gobierno de la migración 008)
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 5, id FROM `permisos`;

-- Auditor (6): solo lectura del circuito
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 6, id FROM `permisos` WHERE `codigo` IN ('refunds.view');

-- ── Plantilla de correo del reembolso ejecutado (N-1) ────────
INSERT INTO `email_templates` (`codigo`, `nombre`, `asunto`, `cuerpo_html`, `variables`, `activo`) VALUES
('reembolso_ejecutado', 'Reembolso realizado',
 'Tu devolución de ${{monto}} fue realizada — {{codigo}}',
 '<p>Hola {{nombre}},</p><p>Te confirmamos que realizamos la devolución de <strong>${{monto}}</strong> correspondiente a la solicitud <strong>{{codigo}}</strong>.</p><p>Referencia de la transferencia: <strong>{{referencia}}</strong></p><p>El dinero puede tardar hasta 2 días hábiles en reflejarse según tu banco.</p><p>— Equipo VitaHome</p>',
 'nombre, monto, codigo, referencia', 1)
ON DUPLICATE KEY UPDATE `asunto` = VALUES(`asunto`), `cuerpo_html` = VALUES(`cuerpo_html`);

INSERT INTO `migraciones` (`archivo`) VALUES ('017_pagos_reembolsos.sql');
