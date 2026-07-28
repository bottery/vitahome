-- ============================================================
-- VitaHome MVP 1.0 — Migración: profesional_id nullable
-- ============================================================
-- Archivo:     003_solicitudes_profesional_nullable.sql
-- Fecha:       2026-06-23
-- Autor:       DBA VitaHome (Nivel 3)
-- Autorizado:  CTO VitaHome
-- Motivo:      Soportar flujo MCAI donde profesional_id puede
--              ser NULL temporalmente (rechazo, reasignación,
--              vuelta a cola).
-- ============================================================
-- IMPACTO SOBRE DATOS EXISTENTES:
--   - 1 registro en solicitudes con profesional_id = 1
--   - Este registro NO se modifica (ya tiene profesional asignado)
--   - La migración solo cambia la definición de la columna
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 1;
SET time_zone = '-05:00';


-- ============================================================
-- PASO 1: Eliminar la FK existente
-- ============================================================
-- La FK actual (fk_solicitudes_profesional) tiene:
--   ON DELETE RESTRICT  ON UPDATE CASCADE
-- No soporta NULL porque la columna es NOT NULL.
-- Debemos eliminarla para poder alterar la columna.
-- ============================================================

ALTER TABLE `solicitudes`
    DROP FOREIGN KEY `fk_solicitudes_profesional`;


-- ============================================================
-- PASO 2: Modificar la columna para permitir NULL
-- ============================================================
-- ANTES:  profesional_id INT UNSIGNED NOT NULL
-- DESPUÉS: profesional_id INT UNSIGNED NULL DEFAULT NULL
--
-- El tipo (INT UNSIGNED), nombre, e índice no cambian.
-- Solo cambia la restricción NOT NULL → NULL.
-- ============================================================

ALTER TABLE `solicitudes`
    MODIFY COLUMN `profesional_id` INT UNSIGNED NULL DEFAULT NULL
    COMMENT 'NULL permitido: solicitud sin profesional asignado (rechazo, cola, reasignación)';


-- ============================================================
-- PASO 3: Recrear la FK con regla SET NULL
-- ============================================================
-- Cambiamos ON DELETE de RESTRICT a SET NULL.
-- Esto es coherente con el modelo: si un profesional fuera
-- eliminado, la solicitud queda en cola (profesional_id=NULL).
-- ON UPDATE CASCADE se mantiene sin cambios.
-- ============================================================

ALTER TABLE `solicitudes`
    ADD CONSTRAINT `fk_solicitudes_profesional`
        FOREIGN KEY (`profesional_id`) REFERENCES `profesionales` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE;


-- ============================================================
-- PASO 4: Validación de integridad
-- ============================================================
-- Verificamos que la migración se aplicó correctamente.
-- Estas queries deben devolver los resultados esperados:
--   - Columna IS_NULLABLE = YES
--   - FK activa con DELETE_RULE = SET NULL
--   - Datos existentes intactos
-- ============================================================

-- 4.1 Verificar que la columna acepta NULL
SELECT
    COLUMN_NAME,
    COLUMN_TYPE,
    IS_NULLABLE,
    COLUMN_DEFAULT
FROM information_schema.COLUMNS
WHERE table_schema = DATABASE()
  AND table_name = 'solicitudes'
  AND COLUMN_NAME = 'profesional_id';

-- 4.2 Verificar que la FK existe y tiene la regla correcta
SELECT
    rc.CONSTRAINT_NAME,
    rc.DELETE_RULE,
    rc.UPDATE_RULE
FROM information_schema.REFERENTIAL_CONSTRAINTS rc
WHERE rc.CONSTRAINT_SCHEMA = DATABASE()
  AND rc.TABLE_NAME = 'solicitudes'
  AND rc.CONSTRAINT_NAME = 'fk_solicitudes_profesional';

-- 4.3 Verificar que los datos existentes no fueron alterados
SELECT id, codigo, profesional_id FROM solicitudes;


-- ============================================================
-- PASO 5: Registrar la migración
-- ============================================================

INSERT INTO `migraciones` (`archivo`) VALUES
('003_solicitudes_profesional_nullable.sql');


-- ============================================================
-- FIN DE MIGRACIÓN
-- ============================================================
