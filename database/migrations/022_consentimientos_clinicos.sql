-- ============================================================
-- VitaHome — Migración 022: Consentimientos clínicos (Fase C-5)
-- ============================================================
-- 04-clinico.md §4:
--   - Distintos de los consentimientos generales del dominio 02.
--   - Plantillas VERSIONADAS: editar una plantilla nunca reescribe
--     consentimientos ya emitidos (el texto exacto que el paciente
--     vio queda congelado en `contenido_render`).
--   - Puede solicitarse antes del encuentro (evolucion_id NULL —
--     p. ej. telemedicina).
--   - metodo_firma: firma_en_pantalla (trazo) o aceptacion_registrada
--     (clic autenticado); siempre con IP y sello de integridad.
--
-- Ejecutar:
--   mysql -u root --default-character-set=utf8mb4 vitahome_db < database/migrations/022_consentimientos_clinicos.sql
-- ============================================================

-- ── Plantillas versionadas ───────────────────────────────────
CREATE TABLE IF NOT EXISTS `plantillas_consentimiento` (
    `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `tipo` ENUM('informado_procedimiento','tratamiento','telemedicina','uso_imagenes','especial') NOT NULL,
    `version`   SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `titulo`    VARCHAR(150) NOT NULL,
    `contenido` TEXT NOT NULL COMMENT 'Variables: {{paciente}}, {{documento}}, {{profesional}}, {{fecha}}',
    `activa`    TINYINT(1) NOT NULL DEFAULT 1,
    `fecha_creacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_plantilla_tipo_version` (`tipo`, `version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Plantillas versionadas de consentimiento clínico (04 §4, C-5)';

-- ── Consentimientos ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `consentimientos_clinicos` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo`         VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE',
    `paciente_id`    INT UNSIGNED NOT NULL,
    `beneficiario_id` INT UNSIGNED NULL,
    `solicitud_id`   INT UNSIGNED NOT NULL COMMENT 'Contexto del servicio',
    `evolucion_id`   INT UNSIGNED NULL COMMENT 'NULL si se firma antes del encuentro',
    `solicitado_por` INT UNSIGNED NOT NULL COMMENT 'usuario_id del profesional',
    `tipo` ENUM('informado_procedimiento','tratamiento','telemedicina','uso_imagenes','especial') NOT NULL,
    `plantilla_id`   INT UNSIGNED NOT NULL,
    `plantilla_version` SMALLINT UNSIGNED NOT NULL,
    `contenido_render` TEXT NOT NULL COMMENT 'Texto exacto que vio el paciente, congelado',
    `estado` ENUM('pendiente','aceptado','anulado') NOT NULL DEFAULT 'pendiente',
    `metodo_firma` ENUM('firma_en_pantalla','aceptacion_registrada') NULL,
    `firma_imagen`   VARCHAR(100) NULL COMMENT 'Archivo del trazo en storage/consentimientos/',
    `aceptado_en`    DATETIME NULL,
    `aceptado_ip`    VARCHAR(45) NULL,
    `sello_integridad` CHAR(64) NULL COMMENT 'SHA-256 de contenido + firma + momento',
    `anulado_por`    INT UNSIGNED NULL,
    `anulado_motivo` VARCHAR(255) NULL,
    `fecha_creacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_consentimiento_codigo` (`codigo`),
    INDEX `idx_consent_solicitud` (`solicitud_id`),
    INDEX `idx_consent_paciente` (`paciente_id`, `estado`),
    CONSTRAINT `fk_consent_paciente` FOREIGN KEY (`paciente_id`) REFERENCES `pacientes` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_consent_solicitud` FOREIGN KEY (`solicitud_id`) REFERENCES `solicitudes` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_consent_plantilla` FOREIGN KEY (`plantilla_id`) REFERENCES `plantillas_consentimiento` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Consentimientos clínicos firmados por el paciente (04 §4, C-5)';

-- ── Plantillas semilla (v1) ──────────────────────────────────
INSERT INTO `plantillas_consentimiento` (`tipo`, `version`, `titulo`, `contenido`) VALUES
('informado_procedimiento', 1, 'Consentimiento informado para procedimiento',
'Yo, {{paciente}}, identificado(a) con {{documento}}, declaro que el profesional {{profesional}} me ha explicado en lenguaje claro la naturaleza del procedimiento propuesto, sus beneficios esperados, los riesgos frecuentes e infrecuentes relevantes, y las alternativas disponibles, incluida la de no realizarlo.\n\nHe tenido la oportunidad de hacer preguntas y todas fueron resueltas a mi satisfacción. Entiendo que puedo retirar este consentimiento en cualquier momento antes del procedimiento sin que ello afecte mi atención.\n\nEn constancia, otorgo mi consentimiento libre e informado el {{fecha}}.'),
('tratamiento', 1, 'Consentimiento para plan de tratamiento',
'Yo, {{paciente}}, identificado(a) con {{documento}}, manifiesto que el profesional {{profesional}} me explicó el plan de tratamiento propuesto, su duración estimada, los resultados esperados, los posibles efectos adversos y la importancia de la adherencia a las indicaciones.\n\nComprendo que los resultados pueden variar entre personas y que debo informar oportunamente cualquier reacción inesperada.\n\nAcepto iniciar el tratamiento propuesto el {{fecha}}.'),
('telemedicina', 1, 'Consentimiento para atención por telemedicina',
'Yo, {{paciente}}, identificado(a) con {{documento}}, acepto ser atendido(a) por {{profesional}} mediante la modalidad de telemedicina.\n\nEntiendo sus alcances y limitaciones: la valoración se realiza sin examen físico presencial, puede requerir una consulta presencial complementaria, y depende de la calidad de la conexión. La sesión NO será grabada salvo autorización expresa y separada.\n\nDeclaro que la información que suministraré es veraz y otorgo este consentimiento el {{fecha}}.'),
('uso_imagenes', 1, 'Autorización de uso de imágenes clínicas',
'Yo, {{paciente}}, identificado(a) con {{documento}}, autorizo a {{profesional}} a capturar fotografías o videos clínicos exclusivamente con fines de registro en mi historia clínica, seguimiento de mi evolución y juntas médicas.\n\nEsta autorización NO incluye uso publicitario, académico ni su publicación en ningún medio, salvo autorización adicional expresa. Puedo revocarla en cualquier momento.\n\nOtorgado el {{fecha}}.'),
('especial', 1, 'Consentimiento especial',
'Yo, {{paciente}}, identificado(a) con {{documento}}, declaro que el profesional {{profesional}} me explicó de manera clara y suficiente la actuación clínica especial propuesta, sus riesgos, beneficios y alternativas.\n\nHabiendo comprendido la información y resuelto mis dudas, otorgo mi consentimiento libre, expreso e informado el {{fecha}}.');

-- ── Permisos (04 §5) ─────────────────────────────────────────
INSERT INTO `permisos` (`codigo`, `descripcion`, `modulo`, `critico`) VALUES
('clinical_consents.request',  'Solicitar consentimientos clínicos al paciente', 'clinico', 0),
('clinical_consents.sign_own', 'Firmar los consentimientos clínicos propios',    'clinico', 0),
('clinical_consents.view',     'Consulta administrativa de consentimientos',     'clinico', 0);

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 2, id FROM `permisos` WHERE `codigo` = 'clinical_consents.request';
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 1, id FROM `permisos` WHERE `codigo` = 'clinical_consents.sign_own';
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 4, id FROM `permisos` WHERE `codigo` = 'clinical_consents.view';
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 6, id FROM `permisos` WHERE `codigo` = 'clinical_consents.view';
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 5, id FROM `permisos`;

INSERT INTO `migraciones` (`archivo`) VALUES ('022_consentimientos_clinicos.sql');
