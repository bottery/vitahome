-- ============================================================
-- Migración 036 — El coordinador puede crear usuarios, pero
-- SOLO profesionales (decisión de negocio, 30/07/2026)
-- ============================================================
-- Se concede `users.create` al rol 3 (coordinador). La restricción
-- de QUÉ roles puede crear cada actor vive en
-- AdminUsuariosService::crearUsuario:
--   - coordinador (sin rol 4/5): SOLO rol 2 profesional
--   - admin (rol 4): roles internos salvo superadmin
--   - superadmin (rol 5): todos los internos
--
-- Ejecutar:
--   mysql -u root vitahome_db --default-character-set=utf8mb4 < database/migrations/036_coordinador_crea_profesionales.sql

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 3, p.id FROM `permisos` p WHERE p.codigo = 'users.create';

INSERT INTO `migraciones` (`archivo`) VALUES ('036_coordinador_crea_profesionales.sql');
