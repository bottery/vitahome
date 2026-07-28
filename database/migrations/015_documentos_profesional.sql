-- ============================================================
-- VitaHome — Migración 015: Ciclo de Documentos del Profesional (Dominio 03 §5, Fase PR-2)
-- ============================================================
-- La tabla `documentos_profesional` existía completa (tipos, vencimiento,
-- verificación); esta migración añade el ciclo de estados con motivo de
-- rechazo. "Vencido" se deriva de fecha_vencimiento — no se persiste.
--
-- Ejecutar:
--   mysql -u root vitahome_db < database/migrations/015_documentos_profesional.sql
-- ============================================================

ALTER TABLE `documentos_profesional`
    ADD COLUMN `estado` ENUM('pendiente','aprobado','rechazado') NOT NULL DEFAULT 'pendiente' AFTER `verificado`,
    ADD COLUMN `rechazado_motivo` VARCHAR(255) NULL AFTER `estado`;

-- Los ya verificados quedan aprobados
UPDATE `documentos_profesional` SET `estado` = 'aprobado' WHERE `verificado` = 1;

INSERT INTO `migraciones` (`archivo`) VALUES ('015_documentos_profesional.sql');
