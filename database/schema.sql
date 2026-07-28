-- ============================================================
-- VitaHome MVP 1.0 — Schema SQL Definitivo
-- ============================================================
-- Motor:       MySQL 8+
-- Engine:      InnoDB
-- Charset:     utf8mb4
-- Collation:   utf8mb4_unicode_ci
-- Autor:       DBA VitaHome (Nivel 3)
-- Fecha:       2026-06-15
-- Versión:     1.0
-- ============================================================
-- Compatibilidad: Hosting compartido, cPanel, PHP PDO
-- Nota: NO incluye CREATE DATABASE.
--       Crear la BD manualmente en cPanel y ejecutar este script.
-- ============================================================

-- -------------------------------------------------
-- Configuración de sesión
-- -------------------------------------------------
SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;
SET collation_connection = 'utf8mb4_unicode_ci';
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
SET time_zone = '-05:00';

-- ============================================================
-- LIMPIEZA: DROP en orden inverso de dependencias
-- ============================================================

DROP TABLE IF EXISTS `migraciones`;
DROP TABLE IF EXISTS `tickets_soporte`;
DROP TABLE IF EXISTS `errores_sistema`;
DROP TABLE IF EXISTS `auditoria`;
DROP TABLE IF EXISTS `password_reset_tokens`;
DROP TABLE IF EXISTS `notificaciones_email`;
DROP TABLE IF EXISTS `email_templates`;
DROP TABLE IF EXISTS `configuracion`;
DROP TABLE IF EXISTS `calificaciones`;
DROP TABLE IF EXISTS `adjuntos_clinicos`;
DROP TABLE IF EXISTS `atenciones`;
DROP TABLE IF EXISTS `pagos`;
DROP TABLE IF EXISTS `solicitud_estados`;
DROP TABLE IF EXISTS `solicitudes`;
DROP TABLE IF EXISTS `bloqueos_horario`;
DROP TABLE IF EXISTS `horarios`;
DROP TABLE IF EXISTS `tarifas`;
DROP TABLE IF EXISTS `profesional_modalidad`;
DROP TABLE IF EXISTS `profesional_ciudad`;
DROP TABLE IF EXISTS `profesional_especialidad`;
DROP TABLE IF EXISTS `documentos_profesional`;
DROP TABLE IF EXISTS `profesionales`;
DROP TABLE IF EXISTS `direcciones`;
DROP TABLE IF EXISTS `beneficiarios`;
DROP TABLE IF EXISTS `pacientes`;
DROP TABLE IF EXISTS `usuarios`;
DROP TABLE IF EXISTS `tabla_estados`;
DROP TABLE IF EXISTS `motivos_cancelacion`;
DROP TABLE IF EXISTS `metodos_pago`;
DROP TABLE IF EXISTS `modalidades`;
DROP TABLE IF EXISTS `especialidades`;
DROP TABLE IF EXISTS `ciudades`;
DROP TABLE IF EXISTS `departamentos`;
DROP TABLE IF EXISTS `paises`;
DROP TABLE IF EXISTS `roles`;


-- ============================================================
-- MÓDULO 1: CATÁLOGOS BASE (9 tablas)
-- ============================================================

-- -------------------------------------------------
-- Tabla 1: roles
-- Catálogo de roles del sistema
-- -------------------------------------------------
CREATE TABLE `roles` (
    `id`                   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `nombre`               VARCHAR(50)     NOT NULL,
    `descripcion`          VARCHAR(255)    NULL DEFAULT NULL,
    `activo`               TINYINT(1)      NOT NULL DEFAULT 1,
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_roles_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -------------------------------------------------
-- Tabla 2: paises
-- Catálogo geográfico nivel 1
-- -------------------------------------------------
CREATE TABLE `paises` (
    `id`                   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `nombre`               VARCHAR(100)    NOT NULL,
    `codigo_iso`           VARCHAR(3)      NOT NULL,
    `activo`               TINYINT(1)      NOT NULL DEFAULT 1,
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_paises_nombre` (`nombre`),
    UNIQUE KEY `uq_paises_codigo_iso` (`codigo_iso`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -------------------------------------------------
-- Tabla 3: departamentos
-- Catálogo geográfico nivel 2
-- -------------------------------------------------
CREATE TABLE `departamentos` (
    `id`                   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `pais_id`              INT UNSIGNED    NOT NULL,
    `nombre`               VARCHAR(100)    NOT NULL,
    `codigo`               VARCHAR(10)     NULL DEFAULT NULL COMMENT 'Código DANE',
    `activo`               TINYINT(1)      NOT NULL DEFAULT 1,
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_departamentos_pais_nombre` (`pais_id`, `nombre`),
    INDEX `idx_departamentos_pais_id` (`pais_id`),
    CONSTRAINT `fk_departamentos_pais`
        FOREIGN KEY (`pais_id`) REFERENCES `paises` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -------------------------------------------------
-- Tabla 4: ciudades
-- Catálogo geográfico nivel 3
-- -------------------------------------------------
CREATE TABLE `ciudades` (
    `id`                   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `departamento_id`      INT UNSIGNED    NOT NULL,
    `nombre`               VARCHAR(100)    NOT NULL,
    `activo`               TINYINT(1)      NOT NULL DEFAULT 1,
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_ciudades_depto_nombre` (`departamento_id`, `nombre`),
    INDEX `idx_ciudades_departamento_id` (`departamento_id`),
    CONSTRAINT `fk_ciudades_departamento`
        FOREIGN KEY (`departamento_id`) REFERENCES `departamentos` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -------------------------------------------------
-- Tabla 5: especialidades
-- Catálogo de especialidades médicas (~25-30, activables/desactivables)
-- -------------------------------------------------
CREATE TABLE `especialidades` (
    `id`                   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `nombre`               VARCHAR(100)    NOT NULL,
    `descripcion`          TEXT            NULL DEFAULT NULL,
    `icono`                VARCHAR(50)     NULL DEFAULT NULL COMMENT 'Clase CSS o emoji',
    `activo`               TINYINT(1)      NOT NULL DEFAULT 1,
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_especialidades_nombre` (`nombre`),
    INDEX `idx_especialidades_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -------------------------------------------------
-- Tabla 6: modalidades
-- Catálogo de modalidades de atención
-- -------------------------------------------------
CREATE TABLE `modalidades` (
    `id`                   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `nombre`               VARCHAR(50)     NOT NULL,
    `descripcion`          VARCHAR(255)    NULL DEFAULT NULL,
    `activo`               TINYINT(1)      NOT NULL DEFAULT 1,
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_modalidades_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -------------------------------------------------
-- Tabla 7: metodos_pago
-- Catálogo de métodos de pago
-- -------------------------------------------------
CREATE TABLE `metodos_pago` (
    `id`                   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `nombre`               VARCHAR(100)    NOT NULL,
    `descripcion`          VARCHAR(255)    NULL DEFAULT NULL,
    `requiere_comprobante` TINYINT(1)      NOT NULL DEFAULT 1,
    `activo`               TINYINT(1)      NOT NULL DEFAULT 1,
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_metodos_pago_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -------------------------------------------------
-- Tabla 8: motivos_cancelacion
-- Catálogo de motivos de cancelación
-- -------------------------------------------------
CREATE TABLE `motivos_cancelacion` (
    `id`                   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `nombre`               VARCHAR(100)    NOT NULL,
    `aplica_a`             ENUM('paciente','profesional','coordinador','sistema','todos') NOT NULL DEFAULT 'todos',
    `activo`               TINYINT(1)      NOT NULL DEFAULT 1,
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_motivos_cancelacion_aplica` (`aplica_a`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -------------------------------------------------
-- Tabla 9: tabla_estados
-- Catálogo maestro de estados por entidad
-- -------------------------------------------------
CREATE TABLE `tabla_estados` (
    `id`                   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `entidad`              VARCHAR(50)     NOT NULL COMMENT 'solicitud, pago, atencion, ticket, email',
    `codigo`               VARCHAR(50)     NOT NULL COMMENT 'Código interno: pendiente, aceptada, etc.',
    `nombre`               VARCHAR(100)    NOT NULL COMMENT 'Nombre visible al usuario',
    `descripcion`          VARCHAR(255)    NULL DEFAULT NULL,
    `color`                VARCHAR(7)      NULL DEFAULT NULL COMMENT 'Color hex para UI: #FF9800',
    `orden`                SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `activo`               TINYINT(1)      NOT NULL DEFAULT 1,
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_tabla_estados_entidad_codigo` (`entidad`, `codigo`),
    INDEX `idx_tabla_estados_entidad` (`entidad`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- MÓDULO 2: IDENTIDAD (4 tablas)
-- ============================================================

-- -------------------------------------------------
-- Tabla 10: usuarios
-- Todos los usuarios del sistema
-- -------------------------------------------------
CREATE TABLE `usuarios` (
    `id`                   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `rol_id`               INT UNSIGNED    NOT NULL,
    `email`                VARCHAR(255)    NOT NULL,
    `password_hash`        VARCHAR(255)    NOT NULL COMMENT 'BCrypt cost=12',
    `nombre`               VARCHAR(100)    NOT NULL,
    `apellido`             VARCHAR(100)    NOT NULL,
    `telefono`             VARCHAR(20)     NULL DEFAULT NULL,
    `documento_tipo`       ENUM('CC','CE','TI','PP','RC','NIT','PA') NOT NULL,
    `documento_numero`     VARCHAR(20)     NOT NULL,
    `avatar`               VARCHAR(255)    NULL DEFAULT NULL COMMENT 'Ruta al archivo en storage/',
    `activo`               TINYINT(1)      NOT NULL DEFAULT 1,
    `email_verificado`     TINYINT(1)      NOT NULL DEFAULT 0,
    `token_verificacion`   VARCHAR(100)    NULL DEFAULT NULL COMMENT 'Token one-time post-registro',
    `ultimo_login`         DATETIME        NULL DEFAULT NULL,
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_usuarios_email` (`email`),
    UNIQUE KEY `uq_usuarios_documento` (`documento_numero`),
    INDEX `idx_usuarios_rol_id` (`rol_id`),
    INDEX `idx_usuarios_activo` (`activo`),
    CONSTRAINT `fk_usuarios_rol`
        FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -------------------------------------------------
-- Tabla 11: pacientes
-- Extensión de datos clínicos del paciente
-- -------------------------------------------------
CREATE TABLE `pacientes` (
    `id`                          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `usuario_id`                  INT UNSIGNED    NOT NULL,
    `fecha_nacimiento`            DATE            NULL DEFAULT NULL,
    `genero`                      ENUM('M','F','O') NULL DEFAULT NULL,
    `tipo_sangre`                 VARCHAR(5)      NULL DEFAULT NULL COMMENT 'A+, O-, AB+, etc.',
    `alergias`                    TEXT            NULL DEFAULT NULL,
    `condiciones_preexistentes`   TEXT            NULL DEFAULT NULL,
    `contacto_emergencia_nombre`  VARCHAR(100)    NULL DEFAULT NULL,
    `contacto_emergencia_telefono` VARCHAR(20)    NULL DEFAULT NULL,
    `fecha_creacion`              DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_pacientes_usuario_id` (`usuario_id`),
    CONSTRAINT `fk_pacientes_usuario`
        FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -------------------------------------------------
-- Tabla 12: beneficiarios
-- Familiares/dependientes del paciente (máx. 10 configurable)
-- -------------------------------------------------
CREATE TABLE `beneficiarios` (
    `id`                          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `paciente_id`                 INT UNSIGNED    NOT NULL,
    `nombre`                      VARCHAR(100)    NOT NULL,
    `apellido`                    VARCHAR(100)    NOT NULL,
    `documento_tipo`              ENUM('CC','CE','TI','PP','RC','NIT','PA') NOT NULL,
    `documento_numero`            VARCHAR(20)     NOT NULL,
    `fecha_nacimiento`            DATE            NULL DEFAULT NULL,
    `genero`                      ENUM('M','F','O') NULL DEFAULT NULL,
    `parentesco`                  ENUM('hijo','hija','padre','madre','conyuge','hermano','hermana','otro') NOT NULL,
    `tipo_sangre`                 VARCHAR(5)      NULL DEFAULT NULL,
    `alergias`                    TEXT            NULL DEFAULT NULL,
    `condiciones_preexistentes`   TEXT            NULL DEFAULT NULL,
    `activo`                      TINYINT(1)      NOT NULL DEFAULT 1,
    `fecha_creacion`              DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_beneficiarios_paciente_id` (`paciente_id`),
    CONSTRAINT `fk_beneficiarios_paciente`
        FOREIGN KEY (`paciente_id`) REFERENCES `pacientes` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -------------------------------------------------
-- Tabla 13: direcciones
-- Direcciones del paciente (máx. 5 configurable)
-- -------------------------------------------------
CREATE TABLE `direcciones` (
    `id`                   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `paciente_id`          INT UNSIGNED    NOT NULL,
    `etiqueta`             VARCHAR(50)     NULL DEFAULT NULL COMMENT 'Casa, Oficina, etc.',
    `direccion`            VARCHAR(255)    NOT NULL,
    `complemento`          VARCHAR(100)    NULL DEFAULT NULL COMMENT 'Apto, piso, torre',
    `ciudad_id`            INT UNSIGNED    NOT NULL,
    `barrio`               VARCHAR(100)    NULL DEFAULT NULL,
    `indicaciones`         TEXT            NULL DEFAULT NULL COMMENT 'Instrucciones de acceso',
    `latitud`              DECIMAL(10,8)   NULL DEFAULT NULL,
    `longitud`             DECIMAL(11,8)   NULL DEFAULT NULL,
    `principal`            TINYINT(1)      NOT NULL DEFAULT 0 COMMENT 'Solo 1 principal por paciente',
    `activo`               TINYINT(1)      NOT NULL DEFAULT 1,
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_direcciones_paciente_id` (`paciente_id`),
    INDEX `idx_direcciones_ciudad_id` (`ciudad_id`),
    CONSTRAINT `fk_direcciones_paciente`
        FOREIGN KEY (`paciente_id`) REFERENCES `pacientes` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_direcciones_ciudad`
        FOREIGN KEY (`ciudad_id`) REFERENCES `ciudades` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- MÓDULO 3: PROFESIONALES (5 tablas)
-- ============================================================

-- -------------------------------------------------
-- Tabla 14: profesionales
-- Extensión de datos del profesional de salud
-- -------------------------------------------------
CREATE TABLE `profesionales` (
    `id`                        INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `usuario_id`                INT UNSIGNED    NOT NULL,
    `coordinador_usuario_id`    INT UNSIGNED    NULL DEFAULT NULL COMMENT 'FK directa a usuarios (D-03)',
    `registro_medico`           VARCHAR(50)     NULL DEFAULT NULL,
    `titulo_profesional`        VARCHAR(150)    NULL DEFAULT NULL,
    `universidad`               VARCHAR(150)    NULL DEFAULT NULL,
    `anos_experiencia`          SMALLINT UNSIGNED NULL DEFAULT NULL,
    `biografia`                 TEXT            NULL DEFAULT NULL,
    `direccion_consultorio`     VARCHAR(255)    NULL DEFAULT NULL COMMENT 'Para modalidad consultorio',
    `enlace_consulta_virtual`   VARCHAR(500)    NULL DEFAULT NULL COMMENT 'Enlace externo: Zoom, Meet',
    `perfil_completo`           TINYINT(1)      NOT NULL DEFAULT 0,
    `disponible`                TINYINT(1)      NOT NULL DEFAULT 1,
    `acepta_nuevas_solicitudes` TINYINT(1)      NOT NULL DEFAULT 1 COMMENT 'Control de recepción de solicitudes',
    `calificacion_promedio`     DECIMAL(3,2)    NOT NULL DEFAULT 0.00,
    `total_atenciones`          INT UNSIGNED    NOT NULL DEFAULT 0,
    `fecha_creacion`            DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_profesionales_usuario_id` (`usuario_id`),
    INDEX `idx_profesionales_coordinador` (`coordinador_usuario_id`),
    INDEX `idx_profesionales_disponible` (`disponible`),
    INDEX `idx_profesionales_perfil` (`perfil_completo`),
    INDEX `idx_profesionales_acepta` (`acepta_nuevas_solicitudes`),
    CONSTRAINT `fk_profesionales_usuario`
        FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_profesionales_coordinador`
        FOREIGN KEY (`coordinador_usuario_id`) REFERENCES `usuarios` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -------------------------------------------------
-- Tabla 15: documentos_profesional
-- Documentos médico-legales del profesional
-- -------------------------------------------------
CREATE TABLE `documentos_profesional` (
    `id`                   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `profesional_id`       INT UNSIGNED    NOT NULL,
    `tipo_documento`       ENUM('diploma','tarjeta_profesional','rethus','rut','certificacion','poliza_seguro','otro') NOT NULL,
    `nombre_archivo`       VARCHAR(255)    NOT NULL COMMENT 'Nombre original del archivo',
    `ruta_archivo`         VARCHAR(500)    NOT NULL COMMENT 'Ruta en storage/',
    `mime_type`            VARCHAR(100)    NOT NULL,
    `tamano_bytes`         INT UNSIGNED    NOT NULL,
    `fecha_expedicion`     DATE            NULL DEFAULT NULL,
    `fecha_vencimiento`    DATE            NULL DEFAULT NULL COMMENT 'Control de vigencia',
    `verificado`           TINYINT(1)      NOT NULL DEFAULT 0,
    `verificado_por`       INT UNSIGNED    NULL DEFAULT NULL,
    `fecha_verificacion`   DATETIME        NULL DEFAULT NULL,
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_documentos_profesional_id` (`profesional_id`),
    INDEX `idx_documentos_tipo` (`tipo_documento`),
    CONSTRAINT `fk_documentos_profesional`
        FOREIGN KEY (`profesional_id`) REFERENCES `profesionales` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_documentos_verificado_por`
        FOREIGN KEY (`verificado_por`) REFERENCES `usuarios` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -------------------------------------------------
-- Tabla 16: profesional_especialidad
-- Pivote N:M profesional ↔ especialidad
-- -------------------------------------------------
CREATE TABLE `profesional_especialidad` (
    `id`                   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `profesional_id`       INT UNSIGNED    NOT NULL,
    `especialidad_id`      INT UNSIGNED    NOT NULL,
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_prof_especialidad` (`profesional_id`, `especialidad_id`),
    INDEX `idx_prof_esp_especialidad` (`especialidad_id`),
    CONSTRAINT `fk_prof_esp_profesional`
        FOREIGN KEY (`profesional_id`) REFERENCES `profesionales` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_prof_esp_especialidad`
        FOREIGN KEY (`especialidad_id`) REFERENCES `especialidades` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -------------------------------------------------
-- Tabla 17: profesional_ciudad
-- Pivote N:M profesional ↔ ciudad de cobertura
-- -------------------------------------------------
CREATE TABLE `profesional_ciudad` (
    `id`                   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `profesional_id`       INT UNSIGNED    NOT NULL,
    `ciudad_id`            INT UNSIGNED    NOT NULL,
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_prof_ciudad` (`profesional_id`, `ciudad_id`),
    INDEX `idx_prof_ciu_ciudad` (`ciudad_id`),
    CONSTRAINT `fk_prof_ciu_profesional`
        FOREIGN KEY (`profesional_id`) REFERENCES `profesionales` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_prof_ciu_ciudad`
        FOREIGN KEY (`ciudad_id`) REFERENCES `ciudades` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -------------------------------------------------
-- Tabla 18: profesional_modalidad
-- Pivote N:M profesional ↔ modalidad de atención
-- -------------------------------------------------
CREATE TABLE `profesional_modalidad` (
    `id`                   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `profesional_id`       INT UNSIGNED    NOT NULL,
    `modalidad_id`         INT UNSIGNED    NOT NULL,
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_prof_modalidad` (`profesional_id`, `modalidad_id`),
    INDEX `idx_prof_mod_modalidad` (`modalidad_id`),
    CONSTRAINT `fk_prof_mod_profesional`
        FOREIGN KEY (`profesional_id`) REFERENCES `profesionales` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_prof_mod_modalidad`
        FOREIGN KEY (`modalidad_id`) REFERENCES `modalidades` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- MÓDULO 4: TARIFAS (1 tabla)
-- ============================================================

-- -------------------------------------------------
-- Tabla 19: tarifas
-- Tarifa por profesional × modalidad
-- -------------------------------------------------
CREATE TABLE `tarifas` (
    `id`                   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `profesional_id`       INT UNSIGNED    NOT NULL,
    `modalidad_id`         INT UNSIGNED    NOT NULL,
    `monto`                DECIMAL(10,2)   NOT NULL COMMENT 'Valor en COP',
    `moneda`               VARCHAR(3)      NOT NULL DEFAULT 'COP',
    `activo`               TINYINT(1)      NOT NULL DEFAULT 1,
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_tarifas_prof_mod` (`profesional_id`, `modalidad_id`),
    INDEX `idx_tarifas_modalidad` (`modalidad_id`),
    CONSTRAINT `fk_tarifas_profesional`
        FOREIGN KEY (`profesional_id`) REFERENCES `profesionales` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_tarifas_modalidad`
        FOREIGN KEY (`modalidad_id`) REFERENCES `modalidades` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- MÓDULO 5: AGENDA (2 tablas)
-- ============================================================

-- -------------------------------------------------
-- Tabla 20: horarios
-- Bloques de disponibilidad semanal
-- -------------------------------------------------
CREATE TABLE `horarios` (
    `id`                   INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    `profesional_id`       INT UNSIGNED      NOT NULL,
    `dia_semana`           TINYINT UNSIGNED  NOT NULL COMMENT '0=Domingo, 6=Sábado',
    `hora_inicio`          TIME              NOT NULL,
    `hora_fin`             TIME              NOT NULL,
    `modalidad_id`         INT UNSIGNED      NOT NULL,
    `duracion_slot`        SMALLINT UNSIGNED NOT NULL DEFAULT 60 COMMENT 'Minutos por slot (D-08: 60 min default)',
    `activo`               TINYINT(1)        NOT NULL DEFAULT 1,
    `fecha_creacion`       DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`  DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_horarios_profesional_dia` (`profesional_id`, `dia_semana`),
    INDEX `idx_horarios_modalidad` (`modalidad_id`),
    CONSTRAINT `chk_horarios_dia_semana` CHECK (`dia_semana` BETWEEN 0 AND 6),
    CONSTRAINT `fk_horarios_profesional`
        FOREIGN KEY (`profesional_id`) REFERENCES `profesionales` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_horarios_modalidad`
        FOREIGN KEY (`modalidad_id`) REFERENCES `modalidades` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -------------------------------------------------
-- Tabla 21: bloqueos_horario
-- Bloqueos temporales de disponibilidad
-- -------------------------------------------------
CREATE TABLE `bloqueos_horario` (
    `id`                   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `profesional_id`       INT UNSIGNED    NOT NULL,
    `fecha_inicio`         DATETIME        NOT NULL,
    `fecha_fin`            DATETIME        NOT NULL,
    `motivo`               VARCHAR(255)    NULL DEFAULT NULL,
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_bloqueos_profesional_fechas` (`profesional_id`, `fecha_inicio`, `fecha_fin`),
    CONSTRAINT `fk_bloqueos_profesional`
        FOREIGN KEY (`profesional_id`) REFERENCES `profesionales` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- MÓDULO 6: SOLICITUDES (2 tablas)
-- ============================================================

-- -------------------------------------------------
-- Tabla 22: solicitudes
-- Solicitud de servicio médico
-- -------------------------------------------------
CREATE TABLE `solicitudes` (
    `id`                         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `codigo`                     VARCHAR(20)     NOT NULL COMMENT 'Formato: VH-YYYYMMDD-XXXX',
    `paciente_id`                INT UNSIGNED    NOT NULL,
    `beneficiario_id`            INT UNSIGNED    NULL DEFAULT NULL COMMENT 'Si el servicio es para un beneficiario',
    `profesional_id`             INT UNSIGNED    NULL DEFAULT NULL COMMENT 'NULL permitido: solicitud sin profesional (rechazo, cola, reasignación)',
    `especialidad_id`            INT UNSIGNED    NOT NULL,
    `direccion_id`               INT UNSIGNED    NULL DEFAULT NULL COMMENT 'Solo para modalidad domicilio',
    `modalidad_id`               INT UNSIGNED    NOT NULL,
    `fecha_solicitud`            DATE            NOT NULL COMMENT 'Fecha de la cita',
    `hora_inicio`                TIME            NOT NULL,
    `hora_fin`                   TIME            NOT NULL,
    `motivo_consulta`            TEXT            NULL DEFAULT NULL,
    `estado_id`                  INT UNSIGNED    NOT NULL COMMENT 'FK a tabla_estados (entidad=solicitud)',
    `motivo_cancelacion_id`      INT UNSIGNED    NULL DEFAULT NULL COMMENT 'Solo si fue cancelada',
    `cancelada_por_usuario_id`   INT UNSIGNED    NULL DEFAULT NULL COMMENT 'D-12: NULL=sistema',
    `enlace_virtual`             VARCHAR(500)    NULL DEFAULT NULL COMMENT 'Copiado del profesional al aceptar',
    `notas_paciente`             TEXT            NULL DEFAULT NULL,
    `tarifa`                     DECIMAL(10,2)   NOT NULL COMMENT 'Monto snapshot al crear solicitud',
    `fecha_creacion`             DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_solicitudes_codigo` (`codigo`),
    INDEX `idx_solicitudes_paciente` (`paciente_id`),
    INDEX `idx_solicitudes_profesional` (`profesional_id`),
    INDEX `idx_solicitudes_estado` (`estado_id`),
    INDEX `idx_solicitudes_fecha` (`fecha_solicitud`),
    INDEX `idx_solicitudes_modalidad` (`modalidad_id`),
    INDEX `idx_solicitudes_especialidad` (`especialidad_id`),
    CONSTRAINT `fk_solicitudes_paciente`
        FOREIGN KEY (`paciente_id`) REFERENCES `pacientes` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_solicitudes_beneficiario`
        FOREIGN KEY (`beneficiario_id`) REFERENCES `beneficiarios` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_solicitudes_profesional`
        FOREIGN KEY (`profesional_id`) REFERENCES `profesionales` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_solicitudes_especialidad`
        FOREIGN KEY (`especialidad_id`) REFERENCES `especialidades` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_solicitudes_direccion`
        FOREIGN KEY (`direccion_id`) REFERENCES `direcciones` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_solicitudes_modalidad`
        FOREIGN KEY (`modalidad_id`) REFERENCES `modalidades` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_solicitudes_estado`
        FOREIGN KEY (`estado_id`) REFERENCES `tabla_estados` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_solicitudes_motivo_cancelacion`
        FOREIGN KEY (`motivo_cancelacion_id`) REFERENCES `motivos_cancelacion` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_solicitudes_cancelada_por`
        FOREIGN KEY (`cancelada_por_usuario_id`) REFERENCES `usuarios` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -------------------------------------------------
-- Tabla 23: solicitud_estados
-- Historial de transiciones de estado
-- -------------------------------------------------
CREATE TABLE `solicitud_estados` (
    `id`                   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `solicitud_id`         INT UNSIGNED    NOT NULL,
    `estado_anterior_id`   INT UNSIGNED    NULL DEFAULT NULL COMMENT 'NULL en la primera transición',
    `estado_nuevo_id`      INT UNSIGNED    NOT NULL,
    `cambiado_por`         INT UNSIGNED    NULL DEFAULT NULL COMMENT 'NULL=sistema',
    `motivo`               VARCHAR(255)    NULL DEFAULT NULL COMMENT 'Razón del cambio de estado',
    `comentario_interno`   TEXT            NULL DEFAULT NULL COMMENT 'Nota interna no visible al paciente',
    `ip`                   VARCHAR(45)     NULL DEFAULT NULL COMMENT 'IPv4 o IPv6',
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Timestamp de la transición',
    PRIMARY KEY (`id`),
    INDEX `idx_sol_estados_solicitud` (`solicitud_id`),
    INDEX `idx_sol_estados_fecha` (`fecha_creacion`),
    INDEX `idx_sol_estados_estado_nuevo` (`estado_nuevo_id`),
    CONSTRAINT `fk_sol_estados_solicitud`
        FOREIGN KEY (`solicitud_id`) REFERENCES `solicitudes` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_sol_estados_anterior`
        FOREIGN KEY (`estado_anterior_id`) REFERENCES `tabla_estados` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_sol_estados_nuevo`
        FOREIGN KEY (`estado_nuevo_id`) REFERENCES `tabla_estados` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_sol_estados_usuario`
        FOREIGN KEY (`cambiado_por`) REFERENCES `usuarios` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- MÓDULO 7: PAGOS (1 tabla)
-- ============================================================

-- -------------------------------------------------
-- Tabla 24: pagos
-- Registro de pagos (1 solicitud → N pagos, D-02)
-- -------------------------------------------------
CREATE TABLE `pagos` (
    `id`                            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `solicitud_id`                  INT UNSIGNED    NOT NULL COMMENT 'Sin UNIQUE: 1 solicitud → N pagos (D-02)',
    `monto`                         DECIMAL(10,2)   NOT NULL,
    `metodo_pago_id`                INT UNSIGNED    NOT NULL,
    `referencia_pago`               VARCHAR(100)    NULL DEFAULT NULL COMMENT 'Número de transacción',
    `comprobante`                   VARCHAR(255)    NULL DEFAULT NULL COMMENT 'Ruta al archivo de comprobante',
    `nombre_archivo_comprobante`    VARCHAR(255)    NULL DEFAULT NULL COMMENT 'Nombre original del archivo',
    `mime_type_comprobante`         VARCHAR(100)    NULL DEFAULT NULL COMMENT 'Tipo MIME del comprobante',
    `tamano_bytes_comprobante`      INT UNSIGNED    NULL DEFAULT NULL COMMENT 'Tamaño del archivo en bytes',
    `estado_id`                     INT UNSIGNED    NOT NULL COMMENT 'FK a tabla_estados (entidad=pago)',
    `verificado_por`                INT UNSIGNED    NULL DEFAULT NULL COMMENT 'Coordinador que verificó',
    `fecha_verificacion`            DATETIME        NULL DEFAULT NULL,
    `notas_verificacion`            VARCHAR(255)    NULL DEFAULT NULL,
    `fecha_creacion`                DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`           DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_pagos_solicitud` (`solicitud_id`),
    INDEX `idx_pagos_estado` (`estado_id`),
    INDEX `idx_pagos_metodo` (`metodo_pago_id`),
    CONSTRAINT `fk_pagos_solicitud`
        FOREIGN KEY (`solicitud_id`) REFERENCES `solicitudes` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_pagos_metodo`
        FOREIGN KEY (`metodo_pago_id`) REFERENCES `metodos_pago` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_pagos_estado`
        FOREIGN KEY (`estado_id`) REFERENCES `tabla_estados` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_pagos_verificado_por`
        FOREIGN KEY (`verificado_por`) REFERENCES `usuarios` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- MÓDULO 8: ATENCIÓN MÉDICA (2 tablas)
-- ============================================================

-- -------------------------------------------------
-- Tabla 25: atenciones
-- Registro clínico de la atención médica (1:1 con solicitud)
-- -------------------------------------------------
CREATE TABLE `atenciones` (
    `id`                       INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `solicitud_id`             INT UNSIGNED    NOT NULL,
    `profesional_id`           INT UNSIGNED    NOT NULL,
    `fecha_inicio`             DATETIME        NOT NULL,
    `fecha_fin`                DATETIME        NULL DEFAULT NULL COMMENT 'Se llena al cerrar el servicio',
    `diagnostico`              TEXT            NULL DEFAULT NULL,
    `tratamiento`              TEXT            NULL DEFAULT NULL,
    `observaciones`            TEXT            NULL DEFAULT NULL,
    `recomendaciones`          TEXT            NULL DEFAULT NULL,
    `requiere_seguimiento`     TINYINT(1)      NOT NULL DEFAULT 0,
    `fecha_seguimiento`        DATE            NULL DEFAULT NULL,
    `notas_seguimiento`        TEXT            NULL DEFAULT NULL,
    `estado_id`                INT UNSIGNED    NOT NULL COMMENT 'FK a tabla_estados (entidad=atencion)',
    `fecha_creacion`           DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_atenciones_solicitud` (`solicitud_id`),
    INDEX `idx_atenciones_profesional` (`profesional_id`),
    INDEX `idx_atenciones_estado` (`estado_id`),
    CONSTRAINT `fk_atenciones_solicitud`
        FOREIGN KEY (`solicitud_id`) REFERENCES `solicitudes` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_atenciones_profesional`
        FOREIGN KEY (`profesional_id`) REFERENCES `profesionales` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_atenciones_estado`
        FOREIGN KEY (`estado_id`) REFERENCES `tabla_estados` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -------------------------------------------------
-- Tabla 26: adjuntos_clinicos
-- Archivos clínicos adjuntos a una atención
-- -------------------------------------------------
CREATE TABLE `adjuntos_clinicos` (
    `id`                   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `atencion_id`          INT UNSIGNED    NOT NULL,
    `tipo`                 ENUM('orden_medica','formula','examen','imagen','otro') NOT NULL,
    `nombre_archivo`       VARCHAR(255)    NOT NULL COMMENT 'Nombre original',
    `ruta_archivo`         VARCHAR(500)    NOT NULL COMMENT 'Ruta en storage/',
    `mime_type`            VARCHAR(100)    NOT NULL,
    `tamano_bytes`         INT UNSIGNED    NOT NULL,
    `descripcion`          VARCHAR(255)    NULL DEFAULT NULL,
    `subido_por`           INT UNSIGNED    NOT NULL,
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_adjuntos_atencion` (`atencion_id`),
    CONSTRAINT `fk_adjuntos_atencion`
        FOREIGN KEY (`atencion_id`) REFERENCES `atenciones` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_adjuntos_subido_por`
        FOREIGN KEY (`subido_por`) REFERENCES `usuarios` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- MÓDULO 9: CALIDAD (1 tabla)
-- ============================================================

-- -------------------------------------------------
-- Tabla 27: calificaciones
-- Calificación obligatoria post-servicio (1:1 con solicitud)
-- -------------------------------------------------
CREATE TABLE `calificaciones` (
    `id`                   INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    `solicitud_id`         INT UNSIGNED      NOT NULL,
    `paciente_id`          INT UNSIGNED      NOT NULL,
    `profesional_id`       INT UNSIGNED      NOT NULL,
    `puntuacion`           TINYINT UNSIGNED  NOT NULL COMMENT 'Valor de 1 a 5',
    `comentario`           TEXT              NULL DEFAULT NULL,
    `fecha_creacion`       DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_calificaciones_solicitud` (`solicitud_id`),
    INDEX `idx_calificaciones_profesional` (`profesional_id`),
    INDEX `idx_calificaciones_paciente` (`paciente_id`),
    CONSTRAINT `chk_calificaciones_puntuacion` CHECK (`puntuacion` BETWEEN 1 AND 5),
    CONSTRAINT `fk_calificaciones_solicitud`
        FOREIGN KEY (`solicitud_id`) REFERENCES `solicitudes` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_calificaciones_paciente`
        FOREIGN KEY (`paciente_id`) REFERENCES `pacientes` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_calificaciones_profesional`
        FOREIGN KEY (`profesional_id`) REFERENCES `profesionales` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- MÓDULO 10: CONFIGURACIÓN (1 tabla)
-- ============================================================

-- -------------------------------------------------
-- Tabla 28: configuracion
-- Parámetros clave-valor del sistema
-- -------------------------------------------------
CREATE TABLE `configuracion` (
    `id`                   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `clave`                VARCHAR(100)    NOT NULL,
    `valor`                TEXT            NULL DEFAULT NULL,
    `tipo`                 ENUM('string','integer','boolean','json') NOT NULL DEFAULT 'string',
    `descripcion`          VARCHAR(255)    NULL DEFAULT NULL,
    `categoria`            VARCHAR(50)     NULL DEFAULT NULL COMMENT 'general, mail, limites, seguridad',
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_configuracion_clave` (`clave`),
    INDEX `idx_configuracion_categoria` (`categoria`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- MÓDULO 11: COMUNICACIONES (2 tablas)
-- ============================================================

-- -------------------------------------------------
-- Tabla 29: email_templates
-- Plantillas de correo electrónico
-- -------------------------------------------------
CREATE TABLE `email_templates` (
    `id`                   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `codigo`               VARCHAR(50)     NOT NULL COMMENT 'Ej: verificacion_email, pago_verificado',
    `nombre`               VARCHAR(100)    NOT NULL,
    `asunto`               VARCHAR(255)    NOT NULL COMMENT 'Puede contener {{variables}}',
    `cuerpo_html`          TEXT            NOT NULL COMMENT 'Template HTML con {{variables}}',
    `variables`            TEXT            NULL DEFAULT NULL COMMENT 'Lista de variables disponibles (JSON)',
    `activo`               TINYINT(1)      NOT NULL DEFAULT 1,
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_email_templates_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -------------------------------------------------
-- Tabla 30: notificaciones_email
-- Log de correos enviados
-- -------------------------------------------------
CREATE TABLE `notificaciones_email` (
    `id`                   INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    `usuario_id`           INT UNSIGNED      NULL DEFAULT NULL COMMENT 'Puede ser NULL si es correo de sistema',
    `template_id`          INT UNSIGNED      NULL DEFAULT NULL,
    `destinatario`         VARCHAR(255)      NOT NULL,
    `asunto`               VARCHAR(255)      NOT NULL COMMENT 'Asunto renderizado',
    `cuerpo`               TEXT              NOT NULL COMMENT 'HTML renderizado',
    `estado`               ENUM('enviado','fallido') NOT NULL,
    `error_mensaje`        TEXT              NULL DEFAULT NULL,
    `intentos`             TINYINT UNSIGNED  NOT NULL DEFAULT 1,
    `fecha_creacion`       DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_notif_email_usuario` (`usuario_id`),
    INDEX `idx_notif_email_estado` (`estado`),
    INDEX `idx_notif_email_fecha` (`fecha_creacion`),
    CONSTRAINT `fk_notif_email_usuario`
        FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_notif_email_template`
        FOREIGN KEY (`template_id`) REFERENCES `email_templates` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- MÓDULO 12: SEGURIDAD (3 tablas)
-- ============================================================

-- -------------------------------------------------
-- Tabla 31: password_reset_tokens
-- Tokens de recuperación de contraseña
-- -------------------------------------------------
CREATE TABLE `password_reset_tokens` (
    `id`                   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `usuario_id`           INT UNSIGNED    NOT NULL,
    `token`                VARCHAR(100)    NOT NULL COMMENT 'bin2hex(random_bytes(32))',
    `expira_en`            DATETIME        NOT NULL,
    `usado`                TINYINT(1)      NOT NULL DEFAULT 0,
    `ip`                   VARCHAR(45)     NULL DEFAULT NULL,
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_prt_token` (`token`),
    INDEX `idx_prt_usuario` (`usuario_id`),
    INDEX `idx_prt_expira` (`expira_en`),
    CONSTRAINT `fk_prt_usuario`
        FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -------------------------------------------------
-- Tabla 32: auditoria
-- Registro de acciones del sistema
-- -------------------------------------------------
CREATE TABLE `auditoria` (
    `id`                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'BIGINT por alto volumen',
    `usuario_id`           INT UNSIGNED    NULL DEFAULT NULL COMMENT 'NULL=acción del sistema',
    `accion`               VARCHAR(100)    NOT NULL COMMENT 'crear, actualizar, eliminar, login, logout, etc.',
    `tabla_afectada`       VARCHAR(100)    NULL DEFAULT NULL,
    `registro_id`          INT UNSIGNED    NULL DEFAULT NULL COMMENT 'ID del registro afectado',
    `datos_anteriores`     JSON            NULL DEFAULT NULL,
    `datos_nuevos`         JSON            NULL DEFAULT NULL,
    `ip`                   VARCHAR(45)     NULL DEFAULT NULL,
    `user_agent`           VARCHAR(500)    NULL DEFAULT NULL,
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_auditoria_usuario` (`usuario_id`),
    INDEX `idx_auditoria_accion` (`accion`),
    INDEX `idx_auditoria_tabla` (`tabla_afectada`),
    INDEX `idx_auditoria_fecha` (`fecha_creacion`),
    CONSTRAINT `fk_auditoria_usuario`
        FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -------------------------------------------------
-- Tabla 33: errores_sistema
-- Log de errores críticos del sistema
-- -------------------------------------------------
CREATE TABLE `errores_sistema` (
    `id`                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'BIGINT por volumen',
    `nivel`                ENUM('error','critical') NOT NULL,
    `mensaje`              TEXT            NOT NULL,
    `archivo`              VARCHAR(500)    NULL DEFAULT NULL COMMENT 'Archivo PHP donde ocurrió',
    `linea`                INT UNSIGNED    NULL DEFAULT NULL,
    `traza`                TEXT            NULL DEFAULT NULL COMMENT 'Stack trace',
    `url`                  VARCHAR(500)    NULL DEFAULT NULL COMMENT 'URL solicitada',
    `ip`                   VARCHAR(45)     NULL DEFAULT NULL,
    `usuario_id`           INT UNSIGNED    NULL DEFAULT NULL COMMENT 'Si había sesión activa',
    `resuelto`             TINYINT(1)      NOT NULL DEFAULT 0,
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_errores_nivel` (`nivel`),
    INDEX `idx_errores_fecha` (`fecha_creacion`),
    INDEX `idx_errores_resuelto` (`resuelto`),
    CONSTRAINT `fk_errores_usuario`
        FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- MÓDULO 13: SOPORTE (1 tabla)
-- ============================================================

-- -------------------------------------------------
-- Tabla 34: tickets_soporte
-- Sistema de tickets de soporte
-- -------------------------------------------------
CREATE TABLE `tickets_soporte` (
    `id`                   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `codigo`               VARCHAR(20)     NOT NULL COMMENT 'Formato: TK-YYYYMMDD-XXXX',
    `usuario_id`           INT UNSIGNED    NOT NULL,
    `asunto`               VARCHAR(255)    NOT NULL,
    `descripcion`          TEXT            NOT NULL,
    `categoria`            ENUM('tecnico','pago','servicio','otro') NOT NULL,
    `prioridad`            ENUM('baja','media','alta') NOT NULL DEFAULT 'media',
    `estado_id`            INT UNSIGNED    NOT NULL COMMENT 'FK a tabla_estados (entidad=ticket)',
    `respuesta`            TEXT            NULL DEFAULT NULL,
    `respondido_por`       INT UNSIGNED    NULL DEFAULT NULL,
    `fecha_respuesta`      DATETIME        NULL DEFAULT NULL,
    `fecha_creacion`       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_tickets_codigo` (`codigo`),
    INDEX `idx_tickets_usuario` (`usuario_id`),
    INDEX `idx_tickets_estado` (`estado_id`),
    INDEX `idx_tickets_prioridad` (`prioridad`),
    INDEX `idx_tickets_fecha` (`fecha_creacion`),
    CONSTRAINT `fk_tickets_usuario`
        FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_tickets_estado`
        FOREIGN KEY (`estado_id`) REFERENCES `tabla_estados` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_tickets_respondido_por`
        FOREIGN KEY (`respondido_por`) REFERENCES `usuarios` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- TABLA DE CONTROL (1 tabla)
-- ============================================================

-- -------------------------------------------------
-- Tabla 35: migraciones
-- Control de versiones del esquema
-- -------------------------------------------------
CREATE TABLE `migraciones` (
    `id`                   INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `archivo`              VARCHAR(255)    NOT NULL COMMENT 'Nombre del script SQL',
    `checksum`             VARCHAR(64)     NULL DEFAULT NULL COMMENT 'SHA-256 del archivo',
    `ejecutado_en`         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_migraciones_archivo` (`archivo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- -------------------------------------------------
-- Restaurar verificación de claves foráneas
-- -------------------------------------------------
SET FOREIGN_KEY_CHECKS = 1;


-- ============================================================
-- FIN DEL SCHEMA — VitaHome MVP 1.0
-- ============================================================
-- Total tablas:         35
-- Total Foreign Keys:   ~65
-- Total Índices:        ~45
-- Total UNIQUE:         ~20
-- Total CHECK:          2 (puntuacion, dia_semana)
-- Motor:                InnoDB (todas)
-- Charset:              utf8mb4 (todas)
-- Collation:            utf8mb4_unicode_ci (todas)
-- ============================================================
