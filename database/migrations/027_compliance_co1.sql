-- ============================================================
-- VitaHome — Migración 027: Compliance CO-1 (Fase CO-1)
-- ============================================================
-- 09-transversales.md §4:
--   - Visor de auditoría con filtros (usuario, entidad, rango,
--     acción) para Admin/Auditor — deuda de la Ola 2 original.
--     La tabla `auditoria` ya cumple el estándar de campos
--     (actor + IP + user_agent + antes/después).
--   - Visor de accesos clínicos (lecturas de HC con motivo) y
--     "quién ha visto mi historia" para el propio paciente (04 §1.3).
--   - Inventario de consentimientos (04 clínicos; los generales de
--     02 se suman cuando esa fase se implemente).
--   - El AUDITOR ejerce aquí su rol pleno: todas las vistas, cero
--     escritura (garantía estructural 01 §6.3).
--
-- Ejecutar:
--   mysql -u root --default-character-set=utf8mb4 vitahome_db < database/migrations/027_compliance_co1.sql
-- ============================================================

-- ── Usuario semilla del rol Auditor (6) ──────────────────────
INSERT IGNORE INTO `usuarios` (`rol_id`, `email`, `password_hash`, `nombre`, `apellido`, `telefono`, `documento_tipo`, `documento_numero`, `activo`, `email_verificado`)
VALUES (6, 'auditor@vitahome.com', '$2y$10$ofHHl004yJZuBxvacxTj6e9zqeRAtaqf6XKaegEd3CK4Hj/a88o26', 'Ricardo', 'Salazar Peña', '3001112233', 'CC', '1055443322', 1, 1);

INSERT IGNORE INTO `usuario_roles` (`usuario_id`, `rol_id`)
SELECT id, 6 FROM `usuarios` WHERE `email` = 'auditor@vitahome.com';

-- ── Permisos (09 §4.3 + 04 §5) ───────────────────────────────
INSERT INTO `permisos` (`codigo`, `descripcion`, `modulo`, `critico`) VALUES
('clinical_access_log.view',  'Ver el registro de lecturas clínicas (quién abrió qué HC)', 'compliance', 0),
('compliance.view_consents',  'Inventario consolidado de consentimientos',                 'compliance', 0);

-- Admin (4) y Auditor (6): vistas de Compliance
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 4, id FROM `permisos` WHERE `codigo` IN ('clinical_access_log.view','compliance.view_consents');
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 6, id FROM `permisos` WHERE `codigo` IN ('clinical_access_log.view','compliance.view_consents');

-- Superadmin: catch-all
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 5, id FROM `permisos`;

INSERT INTO `migraciones` (`archivo`) VALUES ('027_compliance_co1.sql');
