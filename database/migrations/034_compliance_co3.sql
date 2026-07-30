-- ============================================================
-- Migración 034 — CO-3: Registro de riesgos + políticas versionadas
-- (dominio 09 §4.2 — cierra el dominio Compliance)
-- ============================================================
-- - `riesgos`: la base del gobierno de datos — descripción, dominio,
--   probabilidad×impacto (severidad calculada), controles, dueño y
--   revisión periódica.
-- - `politicas`: TODA política vive versionada con vigencia y
--   aprobador (doble control: quien crea el borrador no lo aprueba).
--   `PolicyChanged` siempre auditado. La publicación de versiones de
--   consentimientos generales (P-3) obtiene aquí su UI.
--
-- Ejecutar:
--   mysql -u root vitahome_db --default-character-set=utf8mb4 < database/migrations/034_compliance_co3.sql

-- ================================================================
-- 1. Registro de riesgos (09 §4.2)
-- ================================================================

CREATE TABLE IF NOT EXISTS `riesgos` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo`           VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE',
    `titulo`           VARCHAR(150) NOT NULL,
    `descripcion`      VARCHAR(500) NOT NULL,
    `dominio`          VARCHAR(40) NOT NULL COMMENT 'Dominio del corpus u operativo: clinico, financiero, operaciones, identidad, tecnologia…',
    `probabilidad`     TINYINT UNSIGNED NOT NULL COMMENT '1-5',
    `impacto`          TINYINT UNSIGNED NOT NULL COMMENT '1-5',
    `severidad`        TINYINT UNSIGNED GENERATED ALWAYS AS (`probabilidad` * `impacto`) STORED,
    `controles`        VARCHAR(500) NULL COMMENT 'Controles vigentes que lo mitigan',
    `dueno_usuario_id` INT UNSIGNED NOT NULL COMMENT 'Responsable de la revisión',
    `estado`           ENUM('abierto','mitigado','aceptado','cerrado') NOT NULL DEFAULT 'abierto',
    `estado_nota`      VARCHAR(255) NULL,
    `proxima_revision` DATE NULL,
    `creado_por`       INT UNSIGNED NOT NULL,
    `fecha_creacion`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `actualizado_en`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_riesgo_severidad` (`estado`, `severidad`),
    CONSTRAINT `fk_riesgo_dueno` FOREIGN KEY (`dueno_usuario_id`) REFERENCES `usuarios`(`id`),
    CONSTRAINT `fk_riesgo_creador` FOREIGN KEY (`creado_por`) REFERENCES `usuarios`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- 2. Políticas versionadas (09 §4.2)
-- ================================================================

CREATE TABLE IF NOT EXISTS `politicas` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo`         VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE',
    `clave`          VARCHAR(60) NOT NULL COMMENT 'Identidad estable de la política (slug)',
    `version`        SMALLINT UNSIGNED NOT NULL,
    `titulo`         VARCHAR(150) NOT NULL,
    `contenido`      TEXT NOT NULL,
    `ambito`         VARCHAR(40) NOT NULL COMMENT 'seguridad, privacidad, retencion, grabacion, operacion…',
    `estado`         ENUM('borrador','vigente','historica') NOT NULL DEFAULT 'borrador',
    `creado_por`     INT UNSIGNED NOT NULL,
    `aprobado_por`   INT UNSIGNED NULL COMMENT 'Doble control: distinto del creador',
    `aprobado_en`    DATETIME NULL,
    `vigente_desde`  DATETIME NULL,
    `fecha_creacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_politica_version` (`clave`, `version`),
    KEY `idx_politica_estado` (`clave`, `estado`),
    CONSTRAINT `fk_politica_creador` FOREIGN KEY (`creado_por`) REFERENCES `usuarios`(`id`),
    CONSTRAINT `fk_politica_aprobador` FOREIGN KEY (`aprobado_por`) REFERENCES `usuarios`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Políticas iniciales v1 VIGENTES: formalizan reglas que el sistema
-- ya aplica (el aprobador semilla es el admin — bootstrap documentado)
INSERT IGNORE INTO `politicas`
    (`codigo`, `clave`, `version`, `titulo`, `contenido`, `ambito`, `estado`, `creado_por`, `aprobado_por`, `aprobado_en`, `vigente_desde`)
VALUES
    ('POL-00000001', 'retencion_datos', 1, 'Política de retención de datos',
     'La historia clínica y los consentimientos se retienen SIEMPRE (mínimo legal 15 años, Res. 1995/1999 y 839/2017); los registros financieros y el rastro de auditoría 10 años; los logs técnicos 1 año con eliminación lógica. El motor de retención (CO-2) nunca elimina artefactos clínicos ni de auditoría. Los pisos legales son inmodificables desde la interfaz.',
     'retencion', 'vigente', 1, 1, NOW(), NOW()),
    ('POL-00000002', 'grabacion_telemedicina', 1, 'Política de grabación en telemedicina',
     'La grabación de sesiones de telemedicina está APAGADA por defecto (07 §4.5.4). Habilitarla exigirá consentimiento específico de ambas partes por sesión, aviso permanente en pantalla y retención según la política de retención de datos. El coordinador nunca accede a grabaciones.',
     'grabacion', 'vigente', 1, 1, NOW(), NOW()),
    ('POL-00000003', 'acceso_historia_clinica', 1, 'Política de acceso a la historia clínica',
     'Toda lectura de una historia clínica queda registrada con lector, rol y motivo (C-2). El paciente puede consultar quién abrió su expediente. El profesional accede solo con servicio activo asignado; el coordinador nunca ve contenido clínico; el auditor tiene lectura sin escritura (garantía estructural verificada en la suite).',
     'privacidad', 'vigente', 1, 1, NOW(), NOW());

-- ================================================================
-- 3. Permisos CO-3 (09 §4.3)
-- ================================================================

INSERT IGNORE INTO `permisos` (`codigo`, `modulo`, `descripcion`, `critico`) VALUES
    ('compliance.view_risks',      'compliance', 'Ver el registro de riesgos', 0),
    ('compliance.manage_risks',    'compliance', 'Crear y gestionar riesgos (dueño, controles, estado)', 0),
    ('compliance.view_policies',   'compliance', 'Ver las políticas versionadas y su historial', 0),
    ('compliance.manage_policies', 'compliance', 'Crear borradores y aprobar políticas (doble control)', 1);

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 4, id FROM `permisos`
WHERE `codigo` IN ('compliance.view_risks','compliance.manage_risks','compliance.view_policies','compliance.manage_policies');

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 6, id FROM `permisos` WHERE `codigo` IN ('compliance.view_risks','compliance.view_policies');

-- Superadmin (5): catch-all
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 5, id FROM `permisos`;

-- ================================================================
-- 4. Riesgos semilla: los tres reales del proyecto hoy
-- ================================================================

INSERT IGNORE INTO `riesgos`
    (`codigo`, `titulo`, `descripcion`, `dominio`, `probabilidad`, `impacto`, `controles`, `dueno_usuario_id`, `estado`, `proxima_revision`, `creado_por`)
VALUES
    ('RSK-00000001', 'Verificación manual de pagos como cuello de botella',
     'Todo pago depende de la revisión humana del comprobante por el coordinador: retrasa la asignación y concentra el fraude en un solo control.',
     'financiero', 3, 4, 'SLA de verificación 4h con semáforos (O-3); conciliación bancaria y cierres (F-4); doble control en reembolsos y nómina.',
     1, 'abierto', DATE_ADD(CURDATE(), INTERVAL 3 MONTH), 1),
    ('RSK-00000002', 'Tratamiento de datos sensibles de salud',
     'La plataforma custodia historia clínica y datos sensibles: una fuga tendría impacto legal y reputacional máximo.',
     'privacidad', 2, 5, 'RBAC default-deny; lecturas clínicas auditadas; verificador de integridad diario (CO-2); retención legal; sellos criptográficos.',
     1, 'abierto', DATE_ADD(CURDATE(), INTERVAL 3 MONTH), 1),
    ('RSK-00000003', 'Infraestructura de un solo nodo (XAMPP/hosting compartido)',
     'Sin redundancia ni respaldo automatizado verificado: una falla de disco puede detener la operación y perder datos recientes.',
     'tecnologia', 3, 5, 'Pendiente: respaldos automatizados con prueba de restauración; el diseño E-1/outbox facilita la migración futura.',
     1, 'abierto', DATE_ADD(CURDATE(), INTERVAL 1 MONTH), 1);

INSERT INTO `migraciones` (`archivo`) VALUES ('034_compliance_co3.sql');
