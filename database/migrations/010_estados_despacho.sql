-- ============================================================
-- VitaHome — Migración 010: Estados de Despacho (Dominio 05, Fase O-1)
-- ============================================================
-- Máquina de estados reconciliada (05 §2): nacen los estados
-- persistidos del despacho físico. Ids nuevos, jamás se renumeran
-- los existentes (hay historial y snapshots financieros).
--
--   22 = Profesional en Camino   (solo modalidad Domicilio)
--   23 = Profesional Llegó       (solo modalidad Domicilio)
--   24 = No Show                 (catálogo; el flujo llega en O-2)
--
-- Ejecutar:
--   mysql -u root vitahome_db < database/migrations/010_estados_despacho.sql
-- ============================================================

INSERT INTO `tabla_estados` (`id`, `nombre`, `codigo`) VALUES
(22, 'En Camino', 'en_camino'),
(23, 'Profesional en Sitio', 'profesional_en_sitio'),
(24, 'No Show', 'no_show')
ON DUPLICATE KEY UPDATE `nombre` = VALUES(`nombre`);

INSERT INTO `migraciones` (`archivo`) VALUES ('010_estados_despacho.sql');
