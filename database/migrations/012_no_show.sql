-- ============================================================
-- VitaHome — Migración 012: Actas de No Show (Dominio 05 §7, Fase O-2)
-- ============================================================
-- Un no-show NO es una cancelación: la cita llegó a su ventana de
-- ejecución y no pudo ejecutarse. El acta registra el reporte, la
-- evidencia y la resolución del coordinador (responsable + desenlace).
-- Sin acta resuelta la cita no puede cerrarse.
--
-- Ejecutar:
--   mysql -u root vitahome_db < database/migrations/012_no_show.sql
-- ============================================================

CREATE TABLE IF NOT EXISTS `actas_no_show` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `solicitud_id`    INT UNSIGNED NOT NULL,
    `reportado_por`   INT UNSIGNED NOT NULL,
    `rol_reportante`  ENUM('profesional','coordinador','admin') NOT NULL,
    `motivo`          ENUM('paciente_ausente','profesional_ausente','direccion_incorrecta',
                           'cancelacion_tardia','emergencia','clima','incidente_operativo') NOT NULL,
    `observaciones`   TEXT NULL,
    `evidencia_path`  VARCHAR(255) NULL COMMENT 'storage/novedades/, servida por ruta autenticada',
    `evidencia_mime`  VARCHAR(100) NULL,
    `reportado_en`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `responsable`     ENUM('paciente','profesional','plataforma','fuerza_mayor') NULL COMMENT 'Lo determina el coordinador al resolver',
    `resolucion`      ENUM('reagendada','cerrada_con_devolucion','cerrada_sin_devolucion','en_disputa') NULL,
    `comentario_resolucion` VARCHAR(500) NULL,
    `resuelto_por`    INT UNSIGNED NULL,
    `resuelto_en`     DATETIME NULL,
    PRIMARY KEY (`id`),
    KEY `idx_acta_solicitud` (`solicitud_id`),
    KEY `idx_acta_abiertas` (`resolucion`, `reportado_en`),
    CONSTRAINT `fk_acta_solicitud` FOREIGN KEY (`solicitud_id`) REFERENCES `solicitudes` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migraciones` (`archivo`) VALUES ('012_no_show.sql');
