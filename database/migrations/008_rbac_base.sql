-- ============================================================
-- VitaHome — Migración 008: RBAC Base (Dominio 01, Fase I-1)
-- ============================================================
-- Implementa el modelo de autorización de docs/dominios/01-identidad.md:
--   - Catálogo de permisos atómicos (notación dominio.accion)
--   - Composición rol → permisos
--   - Multi-rol por usuario (usuario_roles, sincronizada con usuarios.rol_id)
--   - Permisos individuales (conceder/denegar; el deny siempre gana)
--   - Roles nuevos: superadministrador (5) y auditor (6)
--
-- Los 4 roles existentes conservan sus ids. Los middleware de rol
-- actuales siguen funcionando; las rutas migran módulo a módulo al
-- middleware de permiso ('can:permiso').
--
-- Ejecutar:
--   mysql -u root vitahome_db < database/migrations/008_rbac_base.sql
-- ============================================================

-- ──────────────────────────────────────────────
-- 1. Catálogo de permisos
-- ──────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `permisos` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo`      VARCHAR(80)  NOT NULL COMMENT 'dominio.accion — inmutable una vez creado',
    `descripcion` VARCHAR(255) NOT NULL,
    `modulo`      VARCHAR(50)  NOT NULL COMMENT 'Agrupador para la UI de administración',
    `critico`     TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Solo el Superadministrador gestiona permisos críticos',
    `fecha_creacion` DATETIME  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_permiso_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────
-- 2. Composición rol → permisos
-- ──────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `rol_permisos` (
    `rol_id`       INT UNSIGNED NOT NULL,
    `permiso_id`   INT UNSIGNED NOT NULL,
    `otorgado_por` INT UNSIGNED NULL,
    `otorgado_en`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`rol_id`, `permiso_id`),
    CONSTRAINT `fk_rp_rol`     FOREIGN KEY (`rol_id`)     REFERENCES `roles` (`id`)    ON DELETE CASCADE,
    CONSTRAINT `fk_rp_permiso` FOREIGN KEY (`permiso_id`) REFERENCES `permisos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────
-- 3. Multi-rol por usuario
--    (usuarios.rol_id se conserva como rol principal durante la
--     transición; usuario_roles es la fuente para autorización)
-- ──────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `usuario_roles` (
    `usuario_id`  INT UNSIGNED NOT NULL,
    `rol_id`      INT UNSIGNED NOT NULL,
    `asignado_por` INT UNSIGNED NULL,
    `asignado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`usuario_id`, `rol_id`),
    CONSTRAINT `fk_ur_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ur_rol`     FOREIGN KEY (`rol_id`)     REFERENCES `roles` (`id`)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────
-- 4. Permisos individuales (excepciones quirúrgicas)
--    Resolución: denegar > conceder > rol > default-deny
-- ──────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `usuario_permisos` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id`   INT UNSIGNED NOT NULL,
    `permiso_id`   INT UNSIGNED NOT NULL,
    `efecto`       ENUM('conceder','denegar') NOT NULL,
    `motivo`       VARCHAR(255) NULL,
    `otorgado_por` INT UNSIGNED NULL,
    `expira_en`    DATETIME NULL COMMENT 'NULL = sin expiración',
    `fecha_creacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_up` (`usuario_id`, `permiso_id`),
    CONSTRAINT `fk_up_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_up_permiso` FOREIGN KEY (`permiso_id`) REFERENCES `permisos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────
-- 5. Roles nuevos (los 4 existentes conservan sus ids)
-- ──────────────────────────────────────────────

INSERT INTO `roles` (`id`, `nombre`, `descripcion`, `activo`) VALUES
(5, 'superadministrador', 'Control total de la plataforma, incluidos permisos críticos y políticas de seguridad', 1),
(6, 'auditor', 'Acceso estructural de solo lectura para auditoría y cumplimiento', 1)
ON DUPLICATE KEY UPDATE `nombre` = VALUES(`nombre`);

-- ──────────────────────────────────────────────
-- 6. Seed del catálogo de permisos (01-identidad.md §6.2)
-- ──────────────────────────────────────────────

INSERT INTO `permisos` (`codigo`, `descripcion`, `modulo`, `critico`) VALUES
-- Usuarios
('users.view',            'Consultar usuarios del sistema',                    'Usuarios', 0),
('users.create',          'Crear usuarios internos',                           'Usuarios', 0),
('users.edit',            'Editar información de usuarios',                    'Usuarios', 0),
('users.activate',        'Activar cuentas de usuario',                        'Usuarios', 0),
('users.suspend',         'Suspender cuentas de usuario',                      'Usuarios', 0),
('users.block',           'Bloquear cuentas de usuario',                       'Usuarios', 0),
('users.unlock',          'Desbloquear cuentas de usuario',                    'Usuarios', 0),
('users.reset_password',  'Restablecer contraseñas de otros usuarios',         'Usuarios', 0),
('users.export',          'Exportar información de usuarios',                  'Usuarios', 0),
('users.assign_roles',    'Asignar o quitar roles a usuarios',                 'Usuarios', 1),
-- Roles y permisos
('roles.view',            'Consultar roles y su composición',                  'Roles', 0),
('roles.create',          'Crear roles personalizados',                        'Roles', 0),
('roles.edit',            'Editar composición de roles no críticos',           'Roles', 0),
('roles.delete',          'Eliminar roles personalizados',                     'Roles', 1),
('permissions.grant',     'Conceder permisos individuales',                    'Roles', 1),
('permissions.revoke',    'Revocar permisos individuales',                     'Roles', 1),
-- Pacientes
('patients.view',                  'Consulta administrativa de pacientes',     'Pacientes', 0),
('patients.edit_own',              'Editar el perfil propio de paciente',      'Pacientes', 0),
('patients.manage_dependents_own', 'Gestionar beneficiarios propios',          'Pacientes', 0),
('patients.manage_addresses_own',  'Gestionar direcciones propias',            'Pacientes', 0),
-- Solicitudes / Agenda
('appointments.request',        'Solicitar servicios médicos',                 'Agenda', 0),
('appointments.view_own',       'Consultar solicitudes propias/asignadas',     'Agenda', 0),
('appointments.cancel_own',     'Cancelar solicitudes propias',                'Agenda', 0),
('appointments.reschedule_own', 'Reprogramar solicitudes propias',             'Agenda', 0),
('appointments.view_all',       'Consultar todas las solicitudes',             'Agenda', 0),
('appointments.assign',         'Asignar profesional a solicitudes',           'Agenda', 0),
('appointments.reassign',       'Reasignar profesional',                       'Agenda', 0),
-- Pagos
('payments.report_transfer', 'Reportar transferencia y subir comprobante',     'Pagos', 0),
('payments.view_own',        'Consultar pagos/liquidaciones propios',          'Pagos', 0),
('payments.approve',         'Aprobar pagos (verificación manual)',            'Pagos', 0),
('payments.reject',          'Rechazar comprobantes de pago',                  'Pagos', 0),
('payments.view_all',        'Consultar todos los pagos',                      'Pagos', 0),
('payments.view_receipt',    'Ver comprobantes de transferencia',              'Pagos', 0),
-- Clínico
('clinical_records.create',           'Iniciar evolución clínica',             'Clínico', 0),
('clinical_records.edit_draft',       'Editar borradores clínicos propios',    'Clínico', 0),
('clinical_records.sign',             'Firmar y sellar historia clínica',      'Clínico', 0),
('clinical_records.view_own_patient', 'Ver expediente del paciente en atención','Clínico', 0),
-- Disponibilidad
('availability.manage_own', 'Gestionar disponibilidad y bloqueos propios',     'Disponibilidad', 0),
('availability.view',       'Consultar disponibilidad de profesionales',       'Disponibilidad', 0),
-- Finanzas
('finance.view',     'Consultar el panel financiero',                          'Finanzas', 0),
('settlements.pay',  'Marcar liquidaciones como pagadas (dispersión)',         'Finanzas', 0),
('ledger.view',      'Consultar el ledger financiero',                         'Finanzas', 0),
-- Calidad
('surveys.respond_own',   'Responder encuestas de calidad propias',            'Calidad', 0),
('quality.view_metrics',  'Consultar métricas de calidad e ICV',               'Calidad', 0),
-- Notificaciones
('notifications.view_own', 'Ver notificaciones propias',                       'Notificaciones', 0),
-- Auditoría
('audit.view',       'Consultar el registro de auditoría',                     'Auditoría', 0),
('access_log.view',  'Consultar historial de accesos',                         'Auditoría', 0),
-- Sistema
('catalogs.manage',          'Administrar catálogos del sistema',              'Sistema', 0),
('feature_flags.manage',     'Administrar feature flags',                      'Sistema', 1),
('security_policies.manage', 'Configurar políticas de seguridad',              'Sistema', 1),
('system.configure',         'Configurar parámetros del sistema',              'Sistema', 1)
ON DUPLICATE KEY UPDATE `descripcion` = VALUES(`descripcion`);

-- ──────────────────────────────────────────────
-- 7. Composición de roles semilla (01-identidad.md §6.3)
-- ──────────────────────────────────────────────

-- Paciente (1)
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 1, id FROM `permisos` WHERE `codigo` IN (
    'patients.edit_own','patients.manage_dependents_own','patients.manage_addresses_own',
    'appointments.request','appointments.view_own','appointments.cancel_own','appointments.reschedule_own',
    'payments.report_transfer','payments.view_own',
    'surveys.respond_own','notifications.view_own'
);

-- Profesional (2)
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 2, id FROM `permisos` WHERE `codigo` IN (
    'availability.manage_own','appointments.view_own',
    'clinical_records.create','clinical_records.edit_draft','clinical_records.sign','clinical_records.view_own_patient',
    'payments.view_own','notifications.view_own'
);

-- Coordinador (3)
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 3, id FROM `permisos` WHERE `codigo` IN (
    'users.view','users.activate','users.suspend','users.reset_password',
    'patients.view','access_log.view',
    'appointments.view_all','appointments.assign','appointments.reassign',
    'payments.approve','payments.reject','payments.view_all','payments.view_receipt',
    'availability.view','quality.view_metrics','notifications.view_own'
);

-- Administrador (4): todo lo del coordinador + gestión, sin críticos
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 4, id FROM `permisos` WHERE `critico` = 0;

-- Superadministrador (5): TODOS los permisos, incluidos críticos.
-- Nota de gobierno: cada permiso nuevo que se agregue al catálogo debe
-- otorgarse también a este rol (las migraciones futuras deben repetir
-- este INSERT SELECT).
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 5, id FROM `permisos`;

-- Auditor (6): solo lectura estructural
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 6, id FROM `permisos` WHERE `codigo` IN (
    'users.view','roles.view','patients.view',
    'appointments.view_all','payments.view_all','payments.view_receipt',
    'finance.view','ledger.view','quality.view_metrics',
    'audit.view','access_log.view','notifications.view_own','availability.view'
);

-- ──────────────────────────────────────────────
-- 8. Poblar usuario_roles desde el rol principal existente
-- ──────────────────────────────────────────────

INSERT IGNORE INTO `usuario_roles` (`usuario_id`, `rol_id`)
SELECT `id`, `rol_id` FROM `usuarios`;

INSERT INTO `migraciones` (`archivo`) VALUES ('008_rbac_base.sql');
