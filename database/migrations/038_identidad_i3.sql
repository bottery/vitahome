-- ============================================================
-- Migración 038 — I-3: Tokens de identidad unificados (01 §4)
-- ============================================================
-- - `tokens_identidad`: generaliza password_reset_tokens. Se
--   almacena el HASH del token (nunca el claro), un solo uso,
--   expiración por tipo (reset 60 min · verificación 72 h ·
--   OTP 10 min · invitación 7 días) e intentos para OTP.
-- - Habilita el flujo COMPLETO de verificación de email (hasta
--   hoy `email_verificado`+`token_verificacion` existían sin
--   flujo: un auto-registrado jamás podía iniciar sesión).
-- - password_reset_tokens queda como tabla histórica (se deja de
--   escribir; el reset migra a tokens_identidad).
--
-- Ejecutar:
--   mysql -u root vitahome_db --default-character-set=utf8mb4 < database/migrations/038_identidad_i3.sql

CREATE TABLE IF NOT EXISTS `tokens_identidad` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id`   INT UNSIGNED NOT NULL,
    `tipo`         ENUM('password_reset','email_verification','otp_email','invitation') NOT NULL,
    `token_hash`   CHAR(64) NOT NULL COMMENT 'SHA-256 del token — el claro solo viaja en el enlace/correo',
    `expira_en`    DATETIME NOT NULL,
    `usado_en`     DATETIME NULL,
    `intentos`     TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Para OTP: 5 fallos queman el token',
    `ip_solicitud` VARCHAR(45) NULL,
    `creado_en`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_token_hash` (`token_hash`),
    KEY `idx_token_usuario_tipo` (`usuario_id`, `tipo`, `usado_en`),
    CONSTRAINT `fk_token_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='I-3: tokens de identidad unificados (01 §4)';

INSERT INTO `migraciones` (`archivo`) VALUES ('038_identidad_i3.sql');
