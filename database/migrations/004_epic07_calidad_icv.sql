-- ============================================================
-- MIGRACIÓN EPIC 07 - SLICE 7.1: CALIDAD E ICV
-- Descripción: Creación de catálogo de preguntas y encuestas bidireccionales.
-- ============================================================

-- Tabla: preguntas_encuesta
CREATE TABLE `preguntas_encuesta` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `direccion` ENUM('paciente_a_profesional', 'profesional_a_paciente') NOT NULL,
    `codigo` VARCHAR(50) NOT NULL,
    `texto` VARCHAR(500) NOT NULL,
    `descripcion` VARCHAR(255) NULL DEFAULT NULL,
    `orden` SMALLINT UNSIGNED NOT NULL,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `fecha_creacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_preguntas_codigo` (`codigo`),
    INDEX `idx_preguntas_dir_activo` (`direccion`, `activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: encuestas
CREATE TABLE `encuestas` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `atencion_id` INT UNSIGNED NOT NULL,
    `evaluador_usuario_id` INT UNSIGNED NOT NULL,
    `evaluado_usuario_id` INT UNSIGNED NOT NULL,
    `direccion` ENUM('paciente_a_profesional', 'profesional_a_paciente') NOT NULL,
    `estado` ENUM('pendiente', 'respondida', 'expirada') NOT NULL DEFAULT 'pendiente',
    `puntuacion_promedio` DECIMAL(3,2) NULL DEFAULT NULL,
    `comentario_general` TEXT NULL DEFAULT NULL,
    `congelada` TINYINT(1) NOT NULL DEFAULT 0,
    `motivo_congelamiento` VARCHAR(255) NULL DEFAULT NULL,
    `fecha_creacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_encuestas_atencion_dir` (`atencion_id`, `direccion`),
    INDEX `idx_encuestas_evaluador` (`evaluador_usuario_id`),
    INDEX `idx_encuestas_evaluado` (`evaluado_usuario_id`),
    INDEX `idx_encuestas_congelada` (`congelada`),
    INDEX `idx_encuestas_fecha` (`fecha_creacion`),
    CONSTRAINT `fk_encuestas_atencion`
        FOREIGN KEY (`atencion_id`) REFERENCES `atenciones` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_encuestas_evaluador`
        FOREIGN KEY (`evaluador_usuario_id`) REFERENCES `usuarios` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_encuestas_evaluado`
        FOREIGN KEY (`evaluado_usuario_id`) REFERENCES `usuarios` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `chk_encuestas_usuarios` CHECK (`evaluador_usuario_id` != `evaluado_usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: respuestas_encuesta
CREATE TABLE `respuestas_encuesta` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `encuesta_id` INT UNSIGNED NOT NULL,
    `pregunta_id` INT UNSIGNED NOT NULL,
    `puntuacion` TINYINT UNSIGNED NOT NULL,
    `fecha_creacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_resp_enc_preg` (`encuesta_id`, `pregunta_id`),
    INDEX `idx_respuestas_pregunta` (`pregunta_id`),
    CONSTRAINT `fk_respuestas_encuesta`
        FOREIGN KEY (`encuesta_id`) REFERENCES `encuestas` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_respuestas_pregunta`
        FOREIGN KEY (`pregunta_id`) REFERENCES `preguntas_encuesta` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `chk_respuestas_puntuacion` CHECK (`puntuacion` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEEDS
-- ============================================================
INSERT INTO `preguntas_encuesta` (`direccion`, `codigo`, `texto`, `orden`) VALUES
('paciente_a_profesional', 'puntualidad_pp', '¿El profesional inició el servicio a la hora acordada?', 1),
('paciente_a_profesional', 'trato_humano_pp', '¿El profesional fue respetuoso, empático y claro?', 2),
('paciente_a_profesional', 'calidad_clinica_pp', '¿El profesional atendió adecuadamente el motivo de consulta?', 3),
('paciente_a_profesional', 'higiene_pp', '¿El profesional se presentó con vestimenta e higiene adecuadas?', 4),
('paciente_a_profesional', 'recomendacion_pp', '¿Recomendaría a este profesional a familiares o conocidos?', 5),

('profesional_a_paciente', 'puntualidad_rp', '¿El paciente estaba listo y disponible a la hora acordada?', 1),
('profesional_a_paciente', 'veracidad_rp', '¿Los síntomas/condiciones coincidieron con la realidad clínica?', 2),
('profesional_a_paciente', 'trato_respeto_rp', '¿El comportamiento del paciente y su familia fue apropiado?', 3),
('profesional_a_paciente', 'entorno_seguro_rp', '¿El lugar tenía condiciones mínimas de seguridad e higiene?', 4),
('profesional_a_paciente', 'facilidad_rp', '¿El paciente facilitó el acceso/conexión sin demoras?', 5);
