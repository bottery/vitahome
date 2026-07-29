-- ============================================================
-- VitaHome — Migración 019: Portal del profesional + Preferencias
--                            de notificación (Fases PR-1 y N-2)
-- ============================================================
-- 03-profesional.md §3 y §4:
--   - `profesional_idiomas` y `profesional_vehiculo`: autogestión.
--   - El profesional edita biografía, foto, idiomas, vehículo y
--     contacto; NUNCA registro médico ni especialidades (eso exige
--     verificación documental — PR-2/PR-3).
-- 09-transversales.md §1.2:
--   - `notificacion_preferencias`: el usuario activa/desactiva
--     canales POR CATEGORÍA. In-app siempre activo (es el registro).
--     Categorías obligatorias (seguridad, citas inminentes, alertas
--     clínicas) no son silenciables.
--   - `notificaciones.prioridad`: critica/alta/normal/baja.
--
-- Ejecutar:
--   mysql -u root --default-character-set=utf8mb4 vitahome_db < database/migrations/019_perfil_profesional_preferencias.sql
-- ============================================================

-- ── Idiomas del profesional (03 §3) ──────────────────────────
CREATE TABLE IF NOT EXISTS `profesional_idiomas` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `profesional_id` INT UNSIGNED NOT NULL,
    `idioma`         VARCHAR(50) NOT NULL,
    `nivel`          ENUM('basico','intermedio','avanzado','nativo') NOT NULL DEFAULT 'intermedio',
    `fecha_creacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_prof_idioma` (`profesional_id`, `idioma`),
    CONSTRAINT `fk_idiomas_profesional` FOREIGN KEY (`profesional_id`) REFERENCES `profesionales` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Idiomas del profesional — autogestión PR-1 (03 §3)';

-- ── Vehículo del profesional (03 §3, aplica a domicilio) ─────
CREATE TABLE IF NOT EXISTS `profesional_vehiculo` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `profesional_id`   INT UNSIGNED NOT NULL,
    `tipo`             ENUM('moto','carro','bicicleta','transporte_publico','a_pie') NOT NULL,
    `placa`            VARCHAR(10) NULL,
    `soat_vencimiento` DATE NULL COMMENT 'Entra al radar de vencimientos (03 §5)',
    `fecha_actualizacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_prof_vehiculo` (`profesional_id`),
    CONSTRAINT `fk_vehiculo_profesional` FOREIGN KEY (`profesional_id`) REFERENCES `profesionales` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Medio de transporte del profesional (03 §3) — insumo Dispatch futuro';

-- ── Preferencias de notificación por categoría/canal (09 §1.2) ─
CREATE TABLE IF NOT EXISTS `notificacion_preferencias` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id` INT UNSIGNED NOT NULL,
    `categoria`  VARCHAR(30) NOT NULL COMMENT 'citas, pagos, clinico, documentos, operativo…',
    `canal`      ENUM('email') NOT NULL DEFAULT 'email' COMMENT 'in-app siempre activo; sms/whatsapp/push en N-4',
    `habilitado` TINYINT(1) NOT NULL DEFAULT 1,
    `fecha_actualizacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_pref_usuario_cat_canal` (`usuario_id`, `categoria`, `canal`),
    CONSTRAINT `fk_pref_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Preferencias por tipo/canal (09 §1.2) — sin fila = habilitado';

-- ── Prioridad de la notificación (09 §1.2) ───────────────────
ALTER TABLE `notificaciones`
    ADD COLUMN `prioridad` ENUM('critica','alta','normal','baja') NOT NULL DEFAULT 'normal' AFTER `tipo`;

-- Backfill por tipo (mapa de NotificationService)
UPDATE `notificaciones` SET `prioridad` = 'critica'
 WHERE `tipo` IN ('servicio_cancelado','noshow_reportado','profesional_suspendido','sla_incumplido');
UPDATE `notificaciones` SET `prioridad` = 'alta'
 WHERE `tipo` IN ('recordatorio_cita','profesional_asignado','servicio_asignado','solicitud_reprogramada',
                  'profesional_en_camino','profesional_llego','pago_expirado','devolucion_requerida',
                  'reembolso_por_autorizar','sla_advertencia','documento_rechazado');
UPDATE `notificaciones` SET `prioridad` = 'baja'
 WHERE `tipo` IN ('encuesta_disponible','documento_subido');

-- ── Permisos (01 + 03 §4 + 09 §1.3) ──────────────────────────
INSERT INTO `permisos` (`codigo`, `descripcion`, `modulo`, `critico`) VALUES
('professionals.view_own',        'Ver el propio perfil profesional (Mi Perfil)',           'profesionales', 0),
('professionals.edit_own',        'Editar biografía, foto, idiomas, vehículo y contacto',   'profesionales', 0),
('notifications.configure_own',   'Configurar preferencias de notificación propias',        'notificaciones', 0);

-- Rol 2 (profesional): autogestión completa
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 2, id FROM `permisos` WHERE `codigo` IN ('professionals.view_own','professionals.edit_own','notifications.configure_own');

-- Todos los roles con sesión configuran sus preferencias
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 1, id FROM `permisos` WHERE `codigo` = 'notifications.configure_own';
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 3, id FROM `permisos` WHERE `codigo` = 'notifications.configure_own';
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 4, id FROM `permisos` WHERE `codigo` = 'notifications.configure_own';
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 6, id FROM `permisos` WHERE `codigo` = 'notifications.configure_own';

-- Superadmin: catch-all
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 5, id FROM `permisos`;

INSERT INTO `migraciones` (`archivo`) VALUES ('019_perfil_profesional_preferencias.sql');
