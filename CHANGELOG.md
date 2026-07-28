# Changelog

Todos los cambios notables en el proyecto VitaHome MVP serán documentados en este archivo.

## [Unreleased]

### Productos (Fase II: MVP Execution)
- **VitaHome Patient 1.0 (Discovery)** (Iniciado 2026-06-25): Inicio oficial del desarrollo de producto. Generación del documento funcional E2E que traza los 15 pasos críticos de la experiencia del paciente desde el registro hasta el cierre del caso y seguimiento posterior.
- **Patient Experience Architecture 1.0** (Completado 2026-06-25): Diseño completo de la arquitectura emocional y del journey del paciente (Inicio a Cierre), documentado en `docs/ux/PATIENT_EXPERIENCE_ARCHITECTURE.md`.
- **Product Design System 1.0** (Completado 2026-06-25): Definición del Lenguaje Oficial de Diseño para VitaHome, unificando la filosofía visual, comportamiento de componentes, jerarquía, accesibilidad y adaptación responsive entre roles, sin acoplamiento a implementaciones de código (documentado en `docs/design/PRODUCT_DESIGN_SYSTEM.md`).

### Operaciones y Estrategia
- **Sprint Business Architecture 1.0** (Completado 2026-06-25): Definición de la Arquitectura Empresarial mediante el Business Capability Map (`BUSINESS_CAPABILITIES.md`). Estructuración de los dominios Atención, Operación, Calidad, Profesionales, Pacientes, Ecosistema, Comercial y Plataforma, con su respectiva matriz de madurez para gobernar el crecimiento funcional sin afectar el MVP.
- **Operational Goal 001** (Iniciado 2026-06-25): Auditoría Funcional E2E generada (`PRODUCTION_READINESS.md`). Evaluación del flujo real del primer paciente para determinar bloqueos antes de salir a producción.

### Documentación (Estrategia)
- **VitaHome Operating System (VOS)** (Completado 2026-06-25): Creación del documento fundacional `docs/operations/VOS-001_CLINICAL_OPERATIONS.md` que rige el funcionamiento empresarial, clínico y operativo de VitaHome. Establece matrices RACI, SLAs, catálogos de estados e incidentes, y protocolos obligatorios para más de 30 escenarios de excepción.
- **Documento Maestro PRODUCT BIBLE 1.0** (Completado 2026-06-25): Creación del índice maestro de conocimiento. Establecimiento de la jerarquía documental, rutas de lectura obligatorias por rol, resumen del estado de madurez, mapas de agentes de la AI Factory y flujo oficial de desarrollo (`docs/PRODUCT_BIBLE.md`).
- **Documento Institucional MANIFESTO 1.0** (Completado 2026-06-25): Promulgación del manifiesto oficial de la organización. Definición del ADN, historia, visión a 2027, el modelo innegociable centrado en el humano, los principios de cultura y la promesa institucional a las familias (`docs/product/MANIFESTO.md`).
- **Product Strategy 1.0** (Completado 2026-06-25): Creación del área estratégica de producto (`docs/business/`) con la generación de los documentos core comerciales: *Pitch Deck, Propuesta de Valor, Análisis Competitivo, Modelo de Negocio, Posicionamiento de Producto* y *Elevator Pitch*.
- **Documento Estratégico VISION 2.0** (Completado 2026-06-25): Creación de la brújula inmutable del proyecto, definiendo propósito, visión, misión, principios innegociables, propuesta de valor y restricciones explícitas de evolución (`docs/product/VISION_2.0.md`).
- **Sprint Core 2.0** (Completado 2026-06-25): *Engineering Quality Platform*. Creación de ADR-011 (Reserved View Variables), políticas de validación de contratos entre capas (Service -> Controller -> View), Integration Gate, y nuevos checklists de QA y Controladores.
- **Sprint Core 1.4** (Completado 2026-06-25): Institucionalización del *AI Memory & Knowledge System*. Creación de la memoria organizacional, registros de decisiones (ADRs) y políticas de carga de contexto IA para optimizar consumo de tokens.
- **Sprint Core 1.2** (Completado 2026-06-25): Construcción oficial del sistema de Gobierno de Agentes e Ingeniería del Proyecto. Creación del *Handbook* de Ingeniería, Políticas de Versionamiento, Master Prompts y estandarización del rol funcional de 7 agentes sintéticos/humanos de desarrollo.
- **Sprint Core 1.1**: Sistematización del Gobierno del Proyecto mediante *Quality Gates* y formalización documental de los ciclos de desarrollo (`PROJECT_GOVERNANCE.md`, `QUALITY_GATES.md`, `ARCHITECTURE_REVIEW_PROCESS.md`, `QA_REVIEW_PROCESS.md`, `PMO_RELEASE_PROCESS.md`).
- **Sprint Core 1.0**: Creación oficial de la documentación del Framework Core para separar formalmente las reglas de infraestructura de las de negocio (`CORE_FRAMEWORK_POLICY.md`, `CORE_ROUTER.md`, `CORE_RESPONSE.md`, `CORE_SESSION.md`, `CORE_CSRF.md`, `CORE_AUTH.md`, `CORE_REQUEST.md`, `CORE_MIDDLEWARE.md`).

## [0.5.2] - 2026-06-25

### Estabilización
- **Sprint Estabilización 2.0**: ✅ Completado. 
- **Deuda Técnica (Post-MVP)**: Se registró el ADR-011 para impedir futuras colisiones con variables reservadas (`data`, `view`, `request`, `response`, `session`, `layout`).

### Corregido
- **HOTFIX_011**: Intento inicial de mitigación de colisión de variables (Estado: Superado por HOTFIX_012).
- **HOTFIX_012**: ✅ Certificado. Resolución definitiva para la colisión entre variables reservadas del Framework y claves enviadas por los Controllers, preservando el contrato del Service y sin modificar el Core.
- **BUG-043**: ✅ CERRADO. Corrección del error provocado por la inyección de la variable reservada que violaba el contrato entre Controller y View.

## [0.5.1] - 2026-06-25

### Agregado
- **Vertical Slice 6.3: Operación General**: Nuevo visor del Panel SuperAdmin para monitoreo de estado de todas las solicitudes en curso (solo lectura).
- Implementación de visor paginado Server-Side para el log global de Seguridad (Tabla `auditoria`).

### Corregido
- **BUG-041**: Resuelto problema de renderizado y desbordamiento en columnas de *User Agent* en tablas de auditoría.
- **HOTFIX_010**: Certificación de estabilización en los filtros de fecha (`timezone mismatch`) del Panel de Operación General, asegurando la consistencia transaccional con la zona horaria UTC-5.

## [0.5.0] - 2026-06-24

### Agregado
- **Épica 06 (Slice 6.1): Dashboard Ejecutivo**: Módulo "Centro de Control Administrativo" con KPIs de Usuarios, Operación, Finanzas y Actividad.
- Panel de Accesos Rápidos con estado de disponibilidad de módulos futuros.
- Lógica de resiliencia (`try/catch` por bloque) en `AdminDashboardService`.
- **HOTFIX_005**: Corrección de contratos de datos para asegurar el formato estricto de los APIs JSON-Like de KPIs y Accesos Rápidos (BUG-035, BUG-036).

## [0.4.4] - 2026-06-23

### Agregado
- **Vertical Slice 5.4: Historia Clínica**: Flujo End-to-End para el registro de diagnóstico, tratamiento y cierre de atención médica, incluyendo subida de adjuntos (imágenes, PDFs).
- Control de concurrencia (`FOR UPDATE`) para evitar duplicidad de historias clínicas en solicitudes paralelas.
- Integridad transaccional y Rollback ante fallos de I/O en sistema de archivos.

### Corregido
- **HOTFIX_004 (BUG-031)**: Se corrigió error fatal 500 en `ProfesionalService::finalizarAtencion` sustituyendo la constante indefinida `BASE_PATH` por `ROOT_PATH`.

## [0.4.3] - 2026-06-23

### Agregado (Vertical Slice 5.3)
- Inicio de atención.
- Regla Single Encounter (imposibilidad de iniciar dos atenciones a la vez).
- Control de concurrencia.
- Timestamps del servidor asegurados en base de datos.
- Auditoría inmutable de inicio.
- Certificación oficial QA.

## [0.4.2] - 2026-06-23

### Agregado (Vertical Slice 5.2)
- Aceptación de servicios.
- Rechazo de servicios.
- Concurrencia controlada (`FOR UPDATE`).
- Prevención de overlap en franjas horarias.
- Auditoría de máquina de estados.
- Historial de cambios de estado.
- Certificación oficial QA.

## [0.4.1] - 2026-06-23

### Agregado (Vertical Slice 5.1)
- Agenda del Profesional.
- Centro de Trabajo.
- Agenda Hoy.
- Próximos Servicios.
- Detalle Clínico.
- Seguridad Profesional.
- Accesibilidad.
- Certificación oficial QA.

## [0.4.0] - 2026-06-23

### Agregado (ÉPICA 04: Gestión Operativa del Coordinador)
- Centro Operativo del Coordinador.
- Dashboard Operativo.
- Bandeja de Trabajo.
- Validación Manual de Pagos.
- Asignación Manual.
- Reasignación.
- Centro de Alertas.

### Seguridad y Fixes (Sprint 4)
- Corrección del modelo de datos (`profesional_id` nullable).
- Certificación oficial QA.

### Agregado (Fase 2: Dashboards y Vertical Slices)
- **Sprint 2.1 (Vertical Slice: Paciente solicita una atención domiciliaria):** Completado y certificado por QA.

## [0.3.0] - 2026-06-22

### Agregado (Fase 1: Autenticación y Seguridad)
- Modelo `Usuario` con métodos de validación y consultas.
- Modelo `Paciente` relacionado al usuario.
- Servicio `AuthService` para la gestión de login, registro, sesiones y rate limiting.
- Controlador `AuthController` con endpoints GET y POST para login y registro.
- Middlewares `AuthMiddleware` y `GuestMiddleware` para control de acceso.
- Middlewares concretos de roles (`AdminMiddleware`, `PacienteMiddleware`, `CoordinadorMiddleware`, `ProfesionalMiddleware`).
- Helpers `SessionHelper` y `ValidationHelper` para manejo seguro de sesiones y validación de datos de entrada.
- Vistas de login (`views/auth/login.php`) y registro (`views/auth/register.php`).
- Rutas de autenticación en `routes.php`.
- Test seeds (`test_seeds.sql`) para creación de usuarios de prueba iniciales con contraseñas encriptadas con BCrypt.

### Seguridad (Sprint 1 Bugfixes)
- Restringido el acceso HTTP directo a los directorios `app/`, `config/` y `core/` usando archivos `.htaccess` (BUG-021).
- Unificados los mensajes de error de login para prevenir enumeración de usuarios (BUG-001).
- Actualizada la configuración en `app.php` para derivar automáticamente `debug` y `cookie_secure` según el entorno de ejecución (BUG-002).
- Validado el token CSRF en el proceso de logout (BUG-004).
- Modificado el helper `View::eJs()` para utilizar `json_encode()` en lugar de `addslashes()`, mitigando vulnerabilidades de inyección de scripts en contextos JavaScript (BUG-006).
- Implementada la validación de cuenta activa en BD para `AuthMiddleware` para desconectar cuentas inactivadas (BUG-005).

## [0.2.0] - 2026-06-16

### Agregado (Fase 0: Frontend Design System)
- Sistema de diseño CSS completo y funcional basado en BEM.
- Archivos core CSS: `variables.css`, `reset.css`, `layout.css`, `components.css`, `forms.css`, `utilities.css`, `responsive.css`.
- Layout principal del sitio web (`views/layouts/main.php`).
- Layout específico de pantallas de autenticación (`views/layouts/auth.php`).
- Componentes UI básicos: Navbar, Sidebar, Footer, Alert (flash messages) y Breadcrumb.

## [0.1.0] - 2026-06-16

### Agregado (Fase 0: Core MVC Backend & DB)
- Esquema de Base de Datos completo (`schema.sql`) con 35 tablas y soporte para integridad referencial y soft deletes.
- Datos base de la aplicación (`seeds.sql`) con 168 registros fundacionales (Roles, Paises, Departamentos, Ciudades, Especialidades, etc.).
- Núcleo MVC en PHP nativo (App, Router, Controller, Model, View).
- Manejadores HTTP para Request y Response.
- Wrapper PDO Singleton para conexión a MySQL.
- Autoloader PSR-4 simple.
- Archivos de configuración general (app, database, mail, roles, routes).
- Controladores y redirección Front Controller (index.php + .htaccess).
