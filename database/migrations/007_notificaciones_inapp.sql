-- ============================================================
-- VitaHome — Migración 007: Notificaciones In-App
-- ============================================================
-- Notification Platform (ARQUITECTURA.md §14): centro de
-- notificaciones dentro de la aplicación. La campana del navbar
-- muestra el contador de no leídas y las últimas notificaciones.
--
-- Ejecutar:
--   mysql -u root vitahome_db < database/migrations/007_notificaciones_inapp.sql
-- ============================================================

CREATE TABLE IF NOT EXISTS `notificaciones` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id`     INT UNSIGNED NOT NULL,
    `tipo`           VARCHAR(50)  NOT NULL COMMENT 'pago_aprobado, pago_rechazado, profesional_asignado, servicio_cancelado, servicio_reprogramado, encuesta_disponible, liquidacion_pagada, comprobante_recibido...',
    `titulo`         VARCHAR(150) NOT NULL,
    `mensaje`        VARCHAR(500) NOT NULL,
    `url`            VARCHAR(255) NULL COMMENT 'Ruta interna (?route=...) a la que lleva el clic',
    `leida`          TINYINT(1)   NOT NULL DEFAULT 0,
    `fecha_creacion` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_leida`    DATETIME     NULL,
    PRIMARY KEY (`id`),
    KEY `idx_notif_usuario_leida` (`usuario_id`, `leida`, `id`),
    CONSTRAINT `fk_notif_usuario` FOREIGN KEY (`usuario_id`)
        REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migraciones` (`archivo`) VALUES ('007_notificaciones_inapp.sql');
