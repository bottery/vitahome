-- ============================================================
-- VitaHome — Migración 011: Evolución Clínica Estructurada (Dominio 04, Fase C-1)
-- ============================================================
--   - Tabla `evoluciones`: el contenido clínico sale del hack JSON de
--     atenciones.observaciones hacia estructura real (migración incluida).
--   - `signos_vitales` estructurados por toma.
--   - `catalogo_cie10` con subconjunto curado de atención primaria
--     (el catálogo oficial completo ~14k códigos se importa después
--     sin cambio de esquema).
--   - `diagnosticos` CIE-10 por evolución (principal/secundario/impresión).
--
-- Las atenciones legadas migran con su contenido mapeado y quedan
-- firmadas (selladas) si su atención estaba Completada (14), con hash
-- calculado al migrar.
--
-- Ejecutar:
--   mysql -u root vitahome_db < database/migrations/011_clinico_estructurado.sql
-- ============================================================

CREATE TABLE IF NOT EXISTS `evoluciones` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `uuid_publico`     CHAR(36) NOT NULL,
    `atencion_id`      INT UNSIGNED NOT NULL,
    `paciente_id`      INT UNSIGNED NOT NULL,
    `beneficiario_id`  INT UNSIGNED NULL,
    `profesional_id`   INT UNSIGNED NOT NULL,
    `especialidad_id`  INT UNSIGNED NULL,
    `tipo_atencion`    VARCHAR(30) NULL COMMENT 'domicilio/consultorio/virtual (denormalizado: autocontenido)',
    `ubicacion`        VARCHAR(255) NULL,
    `motivo_consulta`  TEXT NULL,
    `enfermedad_actual` TEXT NULL,
    `examen_fisico`    TEXT NULL,
    `analisis_evolucion` TEXT NULL,
    `plan_manejo`      TEXT NULL,
    `recomendaciones`  TEXT NULL,
    `observaciones`    TEXT NULL,
    `estado`           ENUM('borrador','firmada') NOT NULL DEFAULT 'borrador',
    `firmada_en`       DATETIME NULL,
    `firmada_por`      INT UNSIGNED NULL,
    `hash_integridad`  CHAR(64) NULL COMMENT 'SHA-256 del contenido al firmar (04 §3)',
    `creada_en`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `actualizada_en`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_evolucion_atencion` (`atencion_id`),
    UNIQUE KEY `uq_evolucion_uuid` (`uuid_publico`),
    KEY `idx_evolucion_paciente` (`paciente_id`, `id`),
    CONSTRAINT `fk_evo_atencion` FOREIGN KEY (`atencion_id`) REFERENCES `atenciones` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `signos_vitales` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `evolucion_id`  INT UNSIGNED NOT NULL,
    `tomado_en`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `tomado_por`    INT UNSIGNED NULL,
    `peso_kg`       DECIMAL(5,2) NULL,
    `talla_cm`      DECIMAL(5,1) NULL,
    `imc`           DECIMAL(4,1) NULL COMMENT 'Calculado, nunca digitado',
    `ta_sistolica`  SMALLINT UNSIGNED NULL,
    `ta_diastolica` SMALLINT UNSIGNED NULL,
    `frecuencia_cardiaca`    SMALLINT UNSIGNED NULL,
    `frecuencia_respiratoria` SMALLINT UNSIGNED NULL,
    `saturacion_o2` TINYINT UNSIGNED NULL,
    `temperatura_c` DECIMAL(3,1) NULL,
    `glucemia_mg_dl` SMALLINT UNSIGNED NULL,
    `dolor_escala`  TINYINT UNSIGNED NULL COMMENT '0-10',
    PRIMARY KEY (`id`),
    KEY `idx_sv_evolucion` (`evolucion_id`),
    CONSTRAINT `fk_sv_evolucion` FOREIGN KEY (`evolucion_id`) REFERENCES `evoluciones` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `catalogo_cie10` (
    `codigo`      VARCHAR(8) NOT NULL,
    `descripcion` VARCHAR(255) NOT NULL,
    `capitulo`    VARCHAR(120) NULL,
    `activo`      TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `diagnosticos` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `evolucion_id` INT UNSIGNED NOT NULL,
    `cie10_codigo` VARCHAR(8) NOT NULL,
    `tipo`         ENUM('principal','secundario','impresion_diagnostica') NOT NULL DEFAULT 'principal',
    `observacion`  VARCHAR(500) NULL,
    `fecha_creacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_dx_evolucion` (`evolucion_id`),
    CONSTRAINT `fk_dx_evolucion` FOREIGN KEY (`evolucion_id`) REFERENCES `evoluciones` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_dx_cie10` FOREIGN KEY (`cie10_codigo`) REFERENCES `catalogo_cie10` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────
-- Catálogo CIE-10: subconjunto curado de atención primaria/domiciliaria
-- ──────────────────────────────────────────────

INSERT IGNORE INTO `catalogo_cie10` (`codigo`, `descripcion`, `capitulo`) VALUES
('Z00.0','Examen médico general','Factores que influyen en el estado de salud'),
('Z00.1','Control de salud de rutina del niño','Factores que influyen en el estado de salud'),
('Z71.9','Consejo y consulta médica, no especificada','Factores que influyen en el estado de salud'),
('Z76.0','Consulta para repetición de receta','Factores que influyen en el estado de salud'),
('J00','Rinofaringitis aguda [resfriado común]','Enfermedades del sistema respiratorio'),
('J01.9','Sinusitis aguda, no especificada','Enfermedades del sistema respiratorio'),
('J02.9','Faringitis aguda, no especificada','Enfermedades del sistema respiratorio'),
('J03.9','Amigdalitis aguda, no especificada','Enfermedades del sistema respiratorio'),
('J04.0','Laringitis aguda','Enfermedades del sistema respiratorio'),
('J06.9','Infección aguda de las vías respiratorias superiores, no especificada','Enfermedades del sistema respiratorio'),
('J11','Influenza con otras manifestaciones respiratorias, virus no identificado','Enfermedades del sistema respiratorio'),
('J18.9','Neumonía, no especificada','Enfermedades del sistema respiratorio'),
('J20.9','Bronquitis aguda, no especificada','Enfermedades del sistema respiratorio'),
('J44.9','Enfermedad pulmonar obstructiva crónica, no especificada','Enfermedades del sistema respiratorio'),
('J45.9','Asma, no especificada','Enfermedades del sistema respiratorio'),
('A09','Diarrea y gastroenteritis de presunto origen infeccioso','Enfermedades infecciosas'),
('B34.9','Infección viral, no especificada','Enfermedades infecciosas'),
('A90','Fiebre del dengue [dengue clásico]','Enfermedades infecciosas'),
('B01.9','Varicela sin complicaciones','Enfermedades infecciosas'),
('K21.0','Enfermedad del reflujo gastroesofágico con esofagitis','Enfermedades del aparato digestivo'),
('K29.7','Gastritis, no especificada','Enfermedades del aparato digestivo'),
('K30','Dispepsia','Enfermedades del aparato digestivo'),
('K59.0','Constipación','Enfermedades del aparato digestivo'),
('K52.9','Colitis y gastroenteritis no infecciosas, no especificadas','Enfermedades del aparato digestivo'),
('I10','Hipertensión esencial (primaria)','Enfermedades del sistema circulatorio'),
('I25.9','Enfermedad isquémica crónica del corazón, no especificada','Enfermedades del sistema circulatorio'),
('I48','Fibrilación y aleteo auricular','Enfermedades del sistema circulatorio'),
('I50.9','Insuficiencia cardíaca, no especificada','Enfermedades del sistema circulatorio'),
('I83.9','Venas varicosas de los miembros inferiores sin úlcera ni inflamación','Enfermedades del sistema circulatorio'),
('E11.9','Diabetes mellitus tipo 2 sin complicaciones','Enfermedades endocrinas y metabólicas'),
('E11.5','Diabetes mellitus tipo 2 con complicaciones circulatorias periféricas','Enfermedades endocrinas y metabólicas'),
('E03.9','Hipotiroidismo, no especificado','Enfermedades endocrinas y metabólicas'),
('E66.9','Obesidad, no especificada','Enfermedades endocrinas y metabólicas'),
('E78.5','Hiperlipidemia, no especificada','Enfermedades endocrinas y metabólicas'),
('E86','Depleción de volumen [deshidratación]','Enfermedades endocrinas y metabólicas'),
('N39.0','Infección de vías urinarias, sitio no especificado','Enfermedades del aparato genitourinario'),
('N30.9','Cistitis, no especificada','Enfermedades del aparato genitourinario'),
('N18.9','Enfermedad renal crónica, no especificada','Enfermedades del aparato genitourinario'),
('M54.5','Lumbago no especificado','Enfermedades del sistema osteomuscular'),
('M54.2','Cervicalgia','Enfermedades del sistema osteomuscular'),
('M25.5','Dolor en articulación','Enfermedades del sistema osteomuscular'),
('M19.9','Artrosis, no especificada','Enfermedades del sistema osteomuscular'),
('M79.1','Mialgia','Enfermedades del sistema osteomuscular'),
('M62.6','Contractura muscular','Enfermedades del sistema osteomuscular'),
('G43.9','Migraña, no especificada','Enfermedades del sistema nervioso'),
('G44.2','Cefalea tensional','Enfermedades del sistema nervioso'),
('G40.9','Epilepsia, no especificada','Enfermedades del sistema nervioso'),
('G62.9','Polineuropatía, no especificada','Enfermedades del sistema nervioso'),
('R50.9','Fiebre, no especificada','Síntomas y signos'),
('R51','Cefalea','Síntomas y signos'),
('R05','Tos','Síntomas y signos'),
('R10.4','Otros dolores abdominales y los no especificados','Síntomas y signos'),
('R11','Náusea y vómito','Síntomas y signos'),
('R42','Mareo y desvanecimiento','Síntomas y signos'),
('R53','Malestar y fatiga','Síntomas y signos'),
('R06.0','Disnea','Síntomas y signos'),
('R52.9','Dolor, no especificado','Síntomas y signos'),
('L03.9','Celulitis, no especificada','Enfermedades de la piel'),
('L23.9','Dermatitis alérgica de contacto, causa no especificada','Enfermedades de la piel'),
('L29.9','Prurito, no especificado','Enfermedades de la piel'),
('L02.9','Absceso cutáneo, furúnculo y carbunco, no especificado','Enfermedades de la piel'),
('L89.9','Úlcera de decúbito y área de presión, no especificada','Enfermedades de la piel'),
('H10.9','Conjuntivitis, no especificada','Enfermedades del ojo'),
('H66.9','Otitis media, no especificada','Enfermedades del oído'),
('H81.1','Vértigo paroxístico benigno','Enfermedades del oído'),
('F32.9','Episodio depresivo, no especificado','Trastornos mentales y del comportamiento'),
('F41.9','Trastorno de ansiedad, no especificado','Trastornos mentales y del comportamiento'),
('F41.0','Trastorno de pánico [ansiedad paroxística episódica]','Trastornos mentales y del comportamiento'),
('F03','Demencia, no especificada','Trastornos mentales y del comportamiento'),
('F51.0','Insomnio no orgánico','Trastornos mentales y del comportamiento'),
('O26.9','Complicación relacionada con el embarazo, no especificada','Embarazo, parto y puerperio'),
('Z34.9','Supervisión de embarazo normal, no especificado','Factores que influyen en el estado de salud'),
('S93.4','Esguince y torcedura del tobillo','Traumatismos'),
('S61.9','Herida de la muñeca y de la mano, parte no especificada','Traumatismos'),
('T14.9','Traumatismo, no especificado','Traumatismos'),
('W19','Caída no especificada','Causas externas'),
('Z47.9','Cuidado de seguimiento ortopédico, no especificado','Factores que influyen en el estado de salud'),
('Z48.9','Cuidado de seguimiento quirúrgico, no especificado','Factores que influyen en el estado de salud'),
('Z51.5','Atención paliativa','Factores que influyen en el estado de salud'),
('R54','Senilidad (vejez, debilidad senil)','Síntomas y signos');

-- ──────────────────────────────────────────────
-- Migración del contenido legado (JSON en atenciones.observaciones)
-- ──────────────────────────────────────────────

INSERT INTO `evoluciones`
    (uuid_publico, atencion_id, paciente_id, beneficiario_id, profesional_id, especialidad_id,
     tipo_atencion, motivo_consulta, enfermedad_actual, examen_fisico,
     analisis_evolucion, plan_manejo, recomendaciones, observaciones,
     estado, firmada_en, firmada_por, creada_en)
SELECT
    UUID(),
    a.id,
    s.paciente_id,
    s.beneficiario_id,
    a.profesional_id,
    s.especialidad_id,
    LOWER(m.nombre),
    s.motivo_consulta,
    JSON_UNQUOTE(JSON_EXTRACT(a.observaciones, '$.anamnesis')),
    JSON_UNQUOTE(JSON_EXTRACT(a.observaciones, '$.examen_fisico')),
    CONCAT('Diagnóstico (registro legado, texto libre): ', COALESCE(a.diagnostico, '—')),
    a.tratamiento,
    a.recomendaciones,
    CONCAT_WS('\n',
        NULLIF(JSON_UNQUOTE(JSON_EXTRACT(a.observaciones, '$.observaciones')), ''),
        CONCAT('Signos vitales (registro legado, texto libre): ',
               COALESCE(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(a.observaciones, '$.signos_vitales')), ''), '—'))
    ),
    IF(a.estado_id = 14, 'firmada', 'borrador'),
    IF(a.estado_id = 14, COALESCE(a.fecha_fin, a.fecha_actualizacion), NULL),
    IF(a.estado_id = 14, (SELECT p.usuario_id FROM profesionales p WHERE p.id = a.profesional_id), NULL),
    a.fecha_creacion
FROM atenciones a
INNER JOIN solicitudes s ON a.solicitud_id = s.id
INNER JOIN modalidades m ON s.modalidad_id = m.id
WHERE NOT EXISTS (SELECT 1 FROM evoluciones e WHERE e.atencion_id = a.id);

-- Hash de integridad de las evoluciones legadas firmadas (sellado al migrar)
UPDATE evoluciones e
SET e.hash_integridad = SHA2(CONCAT_WS('|',
        e.uuid_publico, e.atencion_id, e.paciente_id, e.profesional_id,
        COALESCE(e.motivo_consulta,''), COALESCE(e.enfermedad_actual,''),
        COALESCE(e.examen_fisico,''), COALESCE(e.analisis_evolucion,''),
        COALESCE(e.plan_manejo,''), COALESCE(e.recomendaciones,''),
        COALESCE(e.observaciones,''), COALESCE(e.firmada_en,'')
    ), 256)
WHERE e.estado = 'firmada' AND e.hash_integridad IS NULL;

INSERT INTO `migraciones` (`archivo`) VALUES ('011_clinico_estructurado.sql');
