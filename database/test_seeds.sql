-- ============================================================
-- VitaHome MVP 1.0 — Datos de Prueba (Test Users)
-- ============================================================
-- IMPORTANTE: Ejecutar DESPUÉS de schema.sql y seeds.sql
-- ADVERTENCIA: Solo para entorno de desarrollo/pruebas.
--              NO ejecutar en producción.
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 1;
SET time_zone = '-05:00';


-- ============================================================
-- USUARIOS DE PRUEBA
-- ============================================================

-- -------------------------------------------------
-- Paciente de prueba
-- Contraseña: Paciente2026!
-- -------------------------------------------------
INSERT INTO `usuarios` (`id`, `rol_id`, `email`, `password_hash`, `nombre`, `apellido`, `telefono`, `documento_tipo`, `documento_numero`, `activo`, `email_verificado`) VALUES
(2, 1, 'paciente@vitahome.com', '$2y$12$DS7TuXiCEwcoPX.NIcGuS.c.wVG/cGn/zkUdEYyET52IsnwGKOV/O', 'María', 'García López', '3001234567', 'CC', '1001234567', 1, 1);

INSERT INTO `pacientes` (`id`, `usuario_id`, `fecha_nacimiento`, `genero`, `tipo_sangre`, `alergias`, `condiciones_preexistentes`, `contacto_emergencia_nombre`, `contacto_emergencia_telefono`) VALUES
(1, 2, '1990-03-15', 'F', 'O+', 'Penicilina', 'Ninguna', 'Carlos García', '3009876543');

-- Beneficiario de prueba para la paciente
INSERT INTO `beneficiarios` (`id`, `paciente_id`, `nombre`, `apellido`, `documento_tipo`, `documento_numero`, `fecha_nacimiento`, `genero`, `parentesco`, `tipo_sangre`, `activo`) VALUES
(1, 1, 'Sofía', 'García López', 'TI', '1101234567', '2015-08-20', 'F', 'hija', 'O+', 1);

-- Dirección de prueba para la paciente (Barranquilla)
INSERT INTO `direcciones` (`id`, `paciente_id`, `etiqueta`, `direccion`, `complemento`, `ciudad_id`, `barrio`, `indicaciones`, `principal`, `activo`) VALUES
(1, 1, 'Casa', 'Calle 72 #55-30', 'Apto 301, Torre 2', (SELECT id FROM ciudades WHERE nombre = 'Barranquilla'), 'Alto Prado', 'Edificio con portería 24h, timbre 301', 1, 1);


-- -------------------------------------------------
-- Profesional de prueba
-- Contraseña: Profesional2026!
-- -------------------------------------------------
INSERT INTO `usuarios` (`id`, `rol_id`, `email`, `password_hash`, `nombre`, `apellido`, `telefono`, `documento_tipo`, `documento_numero`, `activo`, `email_verificado`) VALUES
(3, 2, 'profesional@vitahome.com', '$2y$12$6n7UpILMSFv0dvT5OjhIveUt4q9isx.4I.51Lv.KEw/TuRLd8K836', 'Andrés', 'Martínez Ruiz', '3107654321', 'CC', '1087654321', 1, 1);

INSERT INTO `profesionales` (`id`, `usuario_id`, `coordinador_usuario_id`, `registro_medico`, `titulo_profesional`, `universidad`, `anos_experiencia`, `biografia`, `direccion_consultorio`, `enlace_consulta_virtual`, `perfil_completo`, `disponible`, `acepta_nuevas_solicitudes`) VALUES
(1, 3, NULL, 'RM-2024-54321', 'Médico Cirujano', 'Universidad del Norte', 8, 'Médico general con 8 años de experiencia en atención domiciliaria en la Costa Atlántica. Especialista en manejo de pacientes crónicos y adultos mayores.', 'Calle 84 #51-10 Consultorio 305, Barranquilla', 'https://meet.google.com/abc-defg-hij', 1, 1, 1);

-- Especialidades del profesional (Medicina General + Medicina Familiar)
INSERT INTO `profesional_especialidad` (`profesional_id`, `especialidad_id`) VALUES
(1, (SELECT id FROM especialidades WHERE nombre = 'Medicina General')),
(1, (SELECT id FROM especialidades WHERE nombre = 'Medicina Familiar'));

-- Ciudades de cobertura (Barranquilla + Soledad)
INSERT INTO `profesional_ciudad` (`profesional_id`, `ciudad_id`) VALUES
(1, (SELECT id FROM ciudades WHERE nombre = 'Barranquilla')),
(1, (SELECT id FROM ciudades WHERE nombre = 'Soledad'));

-- Modalidades que ofrece (domicilio + virtual)
INSERT INTO `profesional_modalidad` (`profesional_id`, `modalidad_id`) VALUES
(1, (SELECT id FROM modalidades WHERE nombre = 'domicilio')),
(1, (SELECT id FROM modalidades WHERE nombre = 'virtual'));

-- Tarifas
INSERT INTO `tarifas` (`profesional_id`, `modalidad_id`, `monto`) VALUES
(1, (SELECT id FROM modalidades WHERE nombre = 'domicilio'), 120000.00),
(1, (SELECT id FROM modalidades WHERE nombre = 'virtual'),    80000.00);

-- Horarios semanales (Lunes a Viernes, 8:00-16:00, domicilio)
INSERT INTO `horarios` (`profesional_id`, `dia_semana`, `hora_inicio`, `hora_fin`, `modalidad_id`, `duracion_slot`) VALUES
(1, 1, '08:00:00', '16:00:00', (SELECT id FROM modalidades WHERE nombre = 'domicilio'), 60),
(1, 2, '08:00:00', '16:00:00', (SELECT id FROM modalidades WHERE nombre = 'domicilio'), 60),
(1, 3, '08:00:00', '16:00:00', (SELECT id FROM modalidades WHERE nombre = 'domicilio'), 60),
(1, 4, '08:00:00', '16:00:00', (SELECT id FROM modalidades WHERE nombre = 'domicilio'), 60),
(1, 5, '08:00:00', '16:00:00', (SELECT id FROM modalidades WHERE nombre = 'domicilio'), 60);

-- Horarios semanales (Sábado, 8:00-12:00, virtual)
INSERT INTO `horarios` (`profesional_id`, `dia_semana`, `hora_inicio`, `hora_fin`, `modalidad_id`, `duracion_slot`) VALUES
(1, 6, '08:00:00', '12:00:00', (SELECT id FROM modalidades WHERE nombre = 'virtual'), 60);


-- -------------------------------------------------
-- Coordinador de prueba
-- Contraseña: Coordinador2026!
-- -------------------------------------------------
INSERT INTO `usuarios` (`id`, `rol_id`, `email`, `password_hash`, `nombre`, `apellido`, `telefono`, `documento_tipo`, `documento_numero`, `activo`, `email_verificado`) VALUES
(4, 3, 'coordinador@vitahome.com', '$2y$12$7eDz5LzUd0AnEuFDKOcyxupQqIQfJ3yFQalnoG48srqWP.9pmGpD.', 'Laura', 'Díaz Herrera', '3201234567', 'CC', '1051234567', 1, 1);


-- ============================================================
-- ASIGNAR COORDINADOR AL PROFESIONAL
-- ============================================================

UPDATE `profesionales` SET `coordinador_usuario_id` = 4 WHERE `id` = 1;


-- ============================================================
-- REGISTRO EN MIGRACIONES
-- ============================================================

INSERT INTO `migraciones` (`archivo`) VALUES ('test_seeds.sql');


-- ============================================================
-- FIN — Datos de prueba VitaHome MVP 1.0
-- ============================================================
-- Resumen:
--   Usuarios de prueba:       3 (paciente, profesional, coordinador)
--   Pacientes:                1
--   Beneficiarios:            1
--   Direcciones:              1
--   Profesionales:            1
--   Especialidades asignadas: 2
--   Ciudades cobertura:       2
--   Modalidades asignadas:    2
--   Tarifas:                  2
--   Horarios semanales:       6 (L-V domicilio + S virtual)
-- ============================================================
