-- ============================================================
-- VitaHome — Migración 013: Adendas y Lecturas Clínicas (Dominio 04, Fase C-2)
-- ============================================================
--   - `evolucion_adendas`: la única forma de "modificar" una evolución
--     firmada. Se escriben y firman en un solo acto, con hash propio.
--   - `accesos_clinicos`: en una HCE las lecturas también se auditan
--     (04 §1.3). El paciente podrá ver quién abrió su historia.
--
-- Ejecutar:
--   mysql -u root vitahome_db < database/migrations/013_adendas_accesos.sql
-- ============================================================

CREATE TABLE IF NOT EXISTS `evolucion_adendas` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `evolucion_id`   INT UNSIGNED NOT NULL,
    `tipo`           ENUM('ampliacion','correccion','aclaracion','nota_seguimiento') NOT NULL,
    `contenido`      TEXT NOT NULL,
    `autor_usuario_id` INT UNSIGNED NOT NULL,
    `firmada_en`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `hash_integridad` CHAR(64) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_adenda_evolucion` (`evolucion_id`),
    CONSTRAINT `fk_adenda_evolucion` FOREIGN KEY (`evolucion_id`) REFERENCES `evoluciones` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `accesos_clinicos` (
    `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id`    INT UNSIGNED NOT NULL,
    `rol_en_acceso` VARCHAR(30) NOT NULL,
    `paciente_id`   INT UNSIGNED NOT NULL,
    `evolucion_id`  INT UNSIGNED NULL,
    `motivo_acceso` ENUM('atencion_activa','autoria','consulta_propia','auditoria','administrativo_autorizado') NOT NULL,
    `ip`            VARCHAR(45) NULL,
    `fecha`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_acceso_paciente` (`paciente_id`, `fecha`),
    KEY `idx_acceso_usuario` (`usuario_id`, `fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migraciones` (`archivo`) VALUES ('013_adendas_accesos.sql');
