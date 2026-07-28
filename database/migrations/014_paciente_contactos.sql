-- ============================================================
-- VitaHome — Migración 014: Contactos de Emergencia e Indicaciones (Dominio 02, Fase P-1)
-- ============================================================
--   - `contactos_emergencia`: normaliza los 2 campos planos de `pacientes`
--     (varios contactos con prioridad). Los datos existentes migran.
--   - `direcciones`: + latitud/longitud (opcionales, insumo futuro del
--     Dispatch) + indicaciones_acceso (portería, torre, referencias
--     para el profesional en domicilio).
--
-- Ejecutar:
--   mysql -u root vitahome_db < database/migrations/014_paciente_contactos.sql
-- ============================================================

CREATE TABLE IF NOT EXISTS `contactos_emergencia` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `paciente_id`  INT UNSIGNED NOT NULL,
    `nombre`       VARCHAR(100) NOT NULL,
    `parentesco`   VARCHAR(50) NULL,
    `telefono`     VARCHAR(20) NOT NULL,
    `telefono_alt` VARCHAR(20) NULL,
    `es_principal` TINYINT(1) NOT NULL DEFAULT 0,
    `fecha_creacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ce_paciente` (`paciente_id`),
    CONSTRAINT `fk_ce_paciente` FOREIGN KEY (`paciente_id`) REFERENCES `pacientes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Migrar los campos planos existentes
INSERT INTO `contactos_emergencia` (`paciente_id`, `nombre`, `telefono`, `es_principal`)
SELECT p.id, p.contacto_emergencia_nombre, p.contacto_emergencia_telefono, 1
FROM `pacientes` p
WHERE p.contacto_emergencia_nombre IS NOT NULL
  AND p.contacto_emergencia_nombre <> ''
  AND p.contacto_emergencia_telefono IS NOT NULL
  AND p.contacto_emergencia_telefono <> ''
  AND NOT EXISTS (SELECT 1 FROM contactos_emergencia c WHERE c.paciente_id = p.id);

-- Nota: `direcciones` ya contaba con `indicaciones`, `latitud` y `longitud`
-- en el esquema base — P-1 los pone en uso (formulario del paciente y
-- vista del profesional) sin cambio de estructura.

INSERT INTO `migraciones` (`archivo`) VALUES ('014_paciente_contactos.sql');
