-- ============================================================
-- VitaHome MVP 1.0 — Seeds SQL (Datos Iniciales)
-- ============================================================
-- Motor:       MySQL 8+
-- Base datos:  vitahome_db
-- Autor:       DBA VitaHome (Nivel 3)
-- Fecha:       2026-06-15
-- Versión:     1.0
-- ============================================================
-- IMPORTANTE: Ejecutar DESPUÉS de schema.sql
-- ============================================================

SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;
SET FOREIGN_KEY_CHECKS = 1;
SET time_zone = '-05:00';


-- ============================================================
-- 1. ROLES
-- ============================================================

INSERT INTO `roles` (`id`, `nombre`, `descripcion`) VALUES
(1, 'paciente',     'Usuario paciente que solicita servicios médicos'),
(2, 'profesional',  'Profesional de salud que presta servicios'),
(3, 'coordinador',  'Coordinador que gestiona profesionales y verifica pagos'),
(4, 'admin',        'Administrador con acceso total al sistema');


-- ============================================================
-- 2. MODALIDADES
-- ============================================================

INSERT INTO `modalidades` (`id`, `nombre`, `descripcion`) VALUES
(1, 'domicilio',    'Atención médica en el domicilio del paciente'),
(2, 'consultorio',  'Atención en el consultorio del profesional'),
(3, 'virtual',      'Consulta virtual mediante enlace externo');


-- ============================================================
-- 3. MÉTODOS DE PAGO
-- ============================================================

INSERT INTO `metodos_pago` (`id`, `nombre`, `descripcion`, `requiere_comprobante`) VALUES
(1, 'Transferencia bancaria', 'Transferencia desde cuenta bancaria',              1),
(2, 'Nequi',                  'Pago mediante billetera digital Nequi',            1),
(3, 'Daviplata',              'Pago mediante billetera digital Daviplata',         1),
(4, 'Efectivo',               'Pago en efectivo al profesional',                  0),
(5, 'Otro',                   'Otro método de pago (especificar en referencia)',   1);


-- ============================================================
-- 4. ESTADOS INICIALES (tabla_estados)
-- ============================================================

-- -------------------------------------------------
-- 4.1 Estados de Solicitud (9 estados)
-- -------------------------------------------------
INSERT INTO `tabla_estados` (`id`, `entidad`, `codigo`, `nombre`, `descripcion`, `color`, `orden`) VALUES
( 1, 'solicitud', 'pendiente',       'Pendiente',        'Solicitud creada, esperando respuesta del profesional',    '#FFA726', 1),
( 2, 'solicitud', 'aceptada',        'Aceptada',         'Profesional aceptó la solicitud',                         '#42A5F5', 2),
( 3, 'solicitud', 'rechazada',       'Rechazada',        'Profesional rechazó la solicitud',                        '#EF5350', 3),
( 4, 'solicitud', 'pago_pendiente',  'Pago Pendiente',   'Esperando comprobante de pago del paciente',              '#FF9800', 4),
( 5, 'solicitud', 'pago_verificado', 'Pago Verificado',  'Coordinador verificó el pago correctamente',              '#66BB6A', 5),
( 6, 'solicitud', 'pago_rechazado',  'Pago Rechazado',   'Coordinador rechazó el comprobante de pago',              '#EF5350', 6),
( 7, 'solicitud', 'en_curso',        'En Curso',         'La atención médica está en progreso',                     '#AB47BC', 7),
( 8, 'solicitud', 'completada',      'Completada',       'Servicio finalizado por el profesional',                  '#4CAF50', 8),
( 9, 'solicitud', 'cancelada',       'Cancelada',        'Solicitud cancelada',                                     '#9E9E9E', 9),
(21, 'solicitud', 'cerrada',         'Cerrada',          'Cierre administrativo: ciclos clínico, financiero y de calidad concluidos (ACE)', '#607D8B', 10);

-- -------------------------------------------------
-- 4.2 Estados de Pago (3 estados)
-- -------------------------------------------------
INSERT INTO `tabla_estados` (`id`, `entidad`, `codigo`, `nombre`, `descripcion`, `color`, `orden`) VALUES
(10, 'pago', 'pendiente',   'Pendiente',   'Pago registrado, pendiente de verificación',   '#FFA726', 1),
(11, 'pago', 'verificado',  'Verificado',  'Pago verificado por el coordinador',            '#4CAF50', 2),
(12, 'pago', 'rechazado',   'Rechazado',   'Pago rechazado por el coordinador',             '#EF5350', 3);

-- -------------------------------------------------
-- 4.3 Estados de Atención (2 estados)
-- -------------------------------------------------
INSERT INTO `tabla_estados` (`id`, `entidad`, `codigo`, `nombre`, `descripcion`, `color`, `orden`) VALUES
(13, 'atencion', 'en_curso',    'En Curso',    'Atención médica en progreso',       '#AB47BC', 1),
(14, 'atencion', 'completada',  'Completada',  'Atención médica finalizada',        '#4CAF50', 2);

-- -------------------------------------------------
-- 4.4 Estados de Ticket (4 estados)
-- -------------------------------------------------
INSERT INTO `tabla_estados` (`id`, `entidad`, `codigo`, `nombre`, `descripcion`, `color`, `orden`) VALUES
(15, 'ticket', 'abierto',     'Abierto',      'Ticket creado, pendiente de atención',       '#FFA726', 1),
(16, 'ticket', 'en_proceso',  'En Proceso',   'Ticket siendo atendido',                     '#42A5F5', 2),
(17, 'ticket', 'resuelto',    'Resuelto',     'Ticket resuelto satisfactoriamente',          '#4CAF50', 3),
(18, 'ticket', 'cerrado',     'Cerrado',      'Ticket cerrado definitivamente',              '#9E9E9E', 4);

-- -------------------------------------------------
-- 4.5 Estados de Email (2 estados)
-- -------------------------------------------------
INSERT INTO `tabla_estados` (`id`, `entidad`, `codigo`, `nombre`, `descripcion`, `color`, `orden`) VALUES
(19, 'email', 'enviado', 'Enviado', 'Correo enviado exitosamente', '#4CAF50', 1),
(20, 'email', 'fallido', 'Fallido', 'Error al enviar correo',      '#EF5350', 2);


-- ============================================================
-- 5. MOTIVOS DE CANCELACIÓN
-- ============================================================

INSERT INTO `motivos_cancelacion` (`nombre`, `aplica_a`) VALUES
('Cambio de horario',                  'paciente'),
('Emergencia personal',                'paciente'),
('Mejora del paciente',                'paciente'),
('Ya no requiere el servicio',         'paciente'),
('Duplicidad de solicitud',            'todos'),
('Indisponibilidad del profesional',   'profesional'),
('Emergencia del profesional',         'profesional'),
('Problemas de acceso al domicilio',   'profesional'),
('Reasignación de servicio',           'coordinador'),
('Incumplimiento de pago',            'sistema'),
('Tiempo de espera excedido',          'sistema'),
('Error en la solicitud',              'todos');


-- ============================================================
-- 6. CONFIGURACIONES INICIALES
-- ============================================================

INSERT INTO `configuracion` (`clave`, `valor`, `tipo`, `descripcion`, `categoria`) VALUES
-- Límites operativos
('max_beneficiarios_paciente',  '10',    'integer', 'Máximo de beneficiarios por paciente',                   'limites'),
('max_direcciones_paciente',    '5',     'integer', 'Máximo de direcciones por paciente',                     'limites'),
('max_calificaciones_pendientes', '3',   'integer', 'Máximo de servicios sin calificar antes de bloqueo',     'limites'),
('max_tamano_archivo_mb',       '5',     'integer', 'Tamaño máximo de archivos en MB',                        'limites'),

-- Agenda
('duracion_slot_default',       '60',    'integer', 'Duración predeterminada de slots en minutos',            'agenda'),
('horas_minimas_cancelacion',   '24',    'integer', 'Horas mínimas antes de cita para cancelar sin restricción', 'agenda'),

-- Seguridad
('intentos_login_max',          '5',     'integer', 'Intentos de login antes de bloqueo temporal',            'seguridad'),
('minutos_bloqueo_login',       '15',    'integer', 'Minutos de bloqueo por intentos fallidos',               'seguridad'),
('password_bcrypt_cost',        '12',    'integer', 'Costo del hash BCrypt',                                  'seguridad'),

-- Correo electrónico
('mail_driver',                 'smtp',             'string',  'Driver de correo: smtp o mail',               'mail'),
('smtp_host',                   '',                 'string',  'Servidor SMTP',                               'mail'),
('smtp_port',                   '587',              'integer', 'Puerto SMTP',                                 'mail'),
('smtp_user',                   '',                 'string',  'Usuario SMTP',                                'mail'),
('smtp_password',               '',                 'string',  'Contraseña SMTP (encriptar en producción)',    'mail'),
('smtp_encryption',             'tls',              'string',  'Encriptación: tls o ssl',                     'mail'),
('mail_from_address',           'no-reply@vitahome.com', 'string',  'Dirección de correo remitente',          'mail'),
('mail_from_name',              'VitaHome',         'string',  'Nombre del remitente',                        'mail'),

-- General
('app_name',                    'VitaHome',         'string',  'Nombre de la aplicación',                     'general'),
('app_version',                 '1.0.0',            'string',  'Versión del MVP',                             'general'),
('timezone',                    'America/Bogota',   'string',  'Zona horaria del sistema',                    'general'),
('moneda',                      'COP',              'string',  'Código ISO de moneda',                        'general'),
('pais_default',                'Colombia',         'string',  'País por defecto del sistema',                'general');


-- ============================================================
-- 7. USUARIO ADMINISTRADOR INICIAL
-- ============================================================
-- ⚠️  CAMBIAR CONTRASEÑA INMEDIATAMENTE DESPUÉS DEL PRIMER DESPLIEGUE
-- ⚠️  Contraseña temporal: VitaHome2026!
-- ⚠️  Hash generado con password_hash('VitaHome2026!', PASSWORD_BCRYPT, ['cost' => 12])

INSERT INTO `usuarios` (`id`, `rol_id`, `email`, `password_hash`, `nombre`, `apellido`, `telefono`, `documento_tipo`, `documento_numero`, `activo`, `email_verificado`) VALUES
(1, 4, 'admin@vitahome.com', '$2y$12$gJCHnVdv7F6ECKgD0uGEXepMg31TGDCYsWYD.7dzsO615VskLOUxG', 'Administrador', 'VitaHome', NULL, 'CC', 'ADMIN001', 1, 1);


-- ============================================================
-- 8. GEOGRAFÍA: COLOMBIA
-- ============================================================

-- -------------------------------------------------
-- 8.1 País
-- -------------------------------------------------
INSERT INTO `paises` (`id`, `nombre`, `codigo_iso`) VALUES
(1, 'Colombia', 'COL');

-- -------------------------------------------------
-- 8.2 Departamentos (32 + Bogotá D.C.)
-- -------------------------------------------------
INSERT INTO `departamentos` (`id`, `pais_id`, `nombre`, `codigo`) VALUES
( 1, 1, 'Amazonas',                '91'),
( 2, 1, 'Antioquia',               '05'),
( 3, 1, 'Arauca',                  '81'),
( 4, 1, 'Atlántico',               '08'),
( 5, 1, 'Bogotá D.C.',             '11'),
( 6, 1, 'Bolívar',                 '13'),
( 7, 1, 'Boyacá',                  '15'),
( 8, 1, 'Caldas',                  '17'),
( 9, 1, 'Caquetá',                 '18'),
(10, 1, 'Casanare',                '85'),
(11, 1, 'Cauca',                   '19'),
(12, 1, 'Cesar',                   '20'),
(13, 1, 'Chocó',                   '27'),
(14, 1, 'Córdoba',                 '23'),
(15, 1, 'Cundinamarca',            '25'),
(16, 1, 'Guainía',                 '94'),
(17, 1, 'Guaviare',                '95'),
(18, 1, 'Huila',                   '41'),
(19, 1, 'La Guajira',              '44'),
(20, 1, 'Magdalena',               '47'),
(21, 1, 'Meta',                    '50'),
(22, 1, 'Nariño',                  '52'),
(23, 1, 'Norte de Santander',      '54'),
(24, 1, 'Putumayo',                '86'),
(25, 1, 'Quindío',                 '63'),
(26, 1, 'Risaralda',               '66'),
(27, 1, 'San Andrés y Providencia','88'),
(28, 1, 'Santander',               '68'),
(29, 1, 'Sucre',                   '70'),
(30, 1, 'Tolima',                  '73'),
(31, 1, 'Valle del Cauca',         '76'),
(32, 1, 'Vaupés',                  '97'),
(33, 1, 'Vichada',                 '99');

-- -------------------------------------------------
-- 8.3 Ciudades: Capitales departamentales (33)
--     + Atlántico completo (4 municipios adicionales)
-- -------------------------------------------------
INSERT INTO `ciudades` (`departamento_id`, `nombre`) VALUES
-- Capitales departamentales
( 1, 'Leticia'),
( 2, 'Medellín'),
( 3, 'Arauca'),
( 4, 'Barranquilla'),
( 5, 'Bogotá'),
( 6, 'Cartagena de Indias'),
( 7, 'Tunja'),
( 8, 'Manizales'),
( 9, 'Florencia'),
(10, 'Yopal'),
(11, 'Popayán'),
(12, 'Valledupar'),
(13, 'Quibdó'),
(14, 'Montería'),
(15, 'Fusagasugá'),
(16, 'Inírida'),
(17, 'San José del Guaviare'),
(18, 'Neiva'),
(19, 'Riohacha'),
(20, 'Santa Marta'),
(21, 'Villavicencio'),
(22, 'Pasto'),
(23, 'Cúcuta'),
(24, 'Mocoa'),
(25, 'Armenia'),
(26, 'Pereira'),
(27, 'San Andrés'),
(28, 'Bucaramanga'),
(29, 'Sincelejo'),
(30, 'Ibagué'),
(31, 'Cali'),
(32, 'Mitú'),
(33, 'Puerto Carreño'),

-- Atlántico completo (municipios adicionales)
( 4, 'Soledad'),
( 4, 'Malambo'),
( 4, 'Galapa'),
( 4, 'Puerto Colombia');


-- ============================================================
-- 9. ESPECIALIDADES MÉDICAS (Lista ampliada: 28)
-- ============================================================

INSERT INTO `especialidades` (`nombre`, `descripcion`, `icono`, `activo`) VALUES
-- Atención domiciliaria primaria
('Medicina General',            'Consulta médica general y diagnóstico primario',                          '🩺', 1),
('Enfermería',                  'Cuidados de enfermería, curaciones y procedimientos domiciliarios',       '💉', 1),
('Fisioterapia',                'Rehabilitación física y terapia de movimiento',                           '🏃', 1),
('Fonoaudiología',              'Rehabilitación de lenguaje, habla, voz y deglución',                     '🗣️', 1),
('Terapia Ocupacional',         'Rehabilitación funcional para actividades de la vida diaria',             '🤲', 1),
('Terapia Respiratoria',        'Terapia y soporte respiratorio domiciliario',                            '🫁', 1),
('Nutrición y Dietética',       'Valoración nutricional y planes alimentarios personalizados',             '🥗', 1),

-- Salud mental
('Psicología',                  'Atención en salud mental, terapia individual y familiar',                 '🧠', 1),
('Psiquiatría',                 'Diagnóstico y tratamiento de trastornos mentales',                        '💊', 1),

-- Atención social
('Trabajo Social',              'Evaluación sociofamiliar y gestión de redes de apoyo',                   '👥', 1),

-- Especialidades clínicas generales
('Medicina Familiar',           'Atención integral del individuo y su familia',                            '👨‍👩‍👧‍👦', 1),
('Medicina Interna',            'Diagnóstico y tratamiento de enfermedades del adulto',                   '🫀', 1),
('Pediatría',                   'Atención médica integral para niños y adolescentes',                     '👶', 1),
('Geriatría',                   'Atención especializada para adultos mayores',                            '🧓', 1),
('Cuidados Paliativos',         'Atención integral a pacientes con enfermedades terminales',              '🕊️', 1),

-- Especialidades clínicas específicas
('Cardiología',                 'Diagnóstico y tratamiento de enfermedades del corazón',                  '❤️', 1),
('Neurología',                  'Diagnóstico y tratamiento de enfermedades del sistema nervioso',         '🧬', 1),
('Dermatología',                'Diagnóstico y tratamiento de enfermedades de la piel',                   '🔬', 1),
('Endocrinología',              'Trastornos hormonales, diabetes y tiroides',                              '⚗️', 1),
('Neumología',                  'Diagnóstico y tratamiento de enfermedades respiratorias',                '🌬️', 1),
('Nefrología',                  'Diagnóstico y tratamiento de enfermedades renales',                      '🫘', 1),
('Urología',                    'Enfermedades del sistema urinario y reproductor masculino',              '🏥', 1),
('Ginecología y Obstetricia',   'Salud femenina, embarazo y parto',                                       '🤰', 1),

-- Quirúrgicas / Procedimentales (consulta, no cirugía domiciliaria)
('Ortopedia y Traumatología',   'Evaluación y seguimiento de lesiones musculoesqueléticas',               '🦴', 1),
('Oftalmología',                'Diagnóstico y tratamiento de enfermedades de los ojos',                  '👁️', 1),
('Otorrinolaringología',        'Enfermedades de oído, nariz y garganta',                                  '👂', 1),

-- Servicios de apoyo diagnóstico
('Laboratorio Clínico',         'Toma de muestras de laboratorio a domicilio',                            '🧪', 1),
('Odontología',                 'Atención dental básica y preventiva',                                     '🦷', 1);


-- ============================================================
-- REGISTRO EN MIGRACIONES
-- ============================================================

INSERT INTO `migraciones` (`archivo`, `checksum`) VALUES
('schema.sql',  NULL),
('seeds.sql',   NULL);


-- ============================================================
-- FIN DE SEEDS — VitaHome MVP 1.0
-- ============================================================
-- Resumen de datos insertados:
--   Roles:                   4
--   Modalidades:             3
--   Métodos de pago:         5
--   Estados:                20 (9 solicitud + 3 pago + 2 atención + 4 ticket + 2 email)
--   Motivos cancelación:    12
--   Configuraciones:        22
--   Usuario admin:           1
--   País:                    1
--   Departamentos:          33
--   Ciudades:               37 (33 capitales + 4 Atlántico)
--   Especialidades:         28
--   Migraciones:             2
-- ============================================================
-- TOTAL REGISTROS:         168
-- ============================================================
