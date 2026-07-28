# 🏗️ ENVIRONMENT_CERTIFICATION — PR-000

**Proyecto:** VitaHome MVP 1.0  
**Código:** PR-000  
**Rol:** Platform Engineer Master  
**Estado:** 🟡 PENDIENTE APROBACIÓN CTO  
**Fecha de emisión:** 2026-07-02  
**Versión del documento:** 1.0  

---

> [!IMPORTANT]
> Este documento certifica el estado del entorno de desarrollo de VitaHome.
> No incluye desarrollo de funcionalidades, modificación de Product Slices,
> alteración de reglas de negocio ni implementación de Frontend.

---

## 1. Resumen Ejecutivo

Se ha realizado una auditoría completa del entorno de desarrollo de VitaHome MVP 1.0. El proyecto utiliza una arquitectura **MVC pura en PHP 8+** sobre **XAMPP (Apache + MySQL)**, sin dependencias de terceros (no Composer, no npm). El sistema es 100% autocontenido.

### Veredicto de Certificación

| Criterio | Estado | Observación |
|---|---|---|
| Stack tecnológico definido | ✅ CERTIFICADO | PHP 8+ / MySQL 8+ / Apache 2.4+ |
| Base de datos versionada | ✅ CERTIFICADO | schema.sql + seeds.sql + 2 migraciones |
| Usuarios de prueba documentados | ✅ CERTIFICADO | 4 roles con credenciales en test_seeds.sql |
| Permisos y roles mapeados | ✅ CERTIFICADO | 4 roles + 8 middleware + config/roles.php |
| Directorios protegidos | ✅ CERTIFICADO | .htaccess raíz + .htaccess public |
| Archivos temporales identificados | ✅ CERTIFICADO | storage/logs, storage/adjuntos, storage/rate_limits |
| Logs configurados | ✅ CERTIFICADO | storage/logs/app.log (file-based) |
| Rutas documentadas | ✅ CERTIFICADO | 38 rutas en config/routes.php |
| Seguridad perimetral | ✅ CERTIFICADO | CSRF, Rate Limiting, BCrypt cost=12 |
| Documentación de proyecto | ✅ CERTIFICADO | 100+ documentos de gobernanza |

---

## 2. Stack Tecnológico Certificado

### 2.1 Servidor de Aplicación

| Componente | Versión Requerida | Notas |
|---|---|---|
| **PHP** | 8.0+ (strict_types) | Todas las clases usan `declare(strict_types=1)` |
| **Apache** | 2.4+ | mod_rewrite, mod_headers, mod_deflate, mod_expires |
| **MySQL** | 8.0+ | InnoDB, utf8mb4_unicode_ci |
| **XAMPP** | Última estable | Paquete integrado para desarrollo local |

### 2.2 Extensiones PHP Requeridas

| Extensión | Uso en VitaHome |
|---|---|
| `pdo` | Conexión a base de datos (Singleton PDO) |
| `pdo_mysql` | Driver MySQL para PDO |
| `mbstring` | Manejo de strings UTF-8 |
| `openssl` | Generación de tokens CSRF y password reset |
| `json` | Codificación/decodificación JSON (APIs, auditoría) |
| `session` | Gestión de sesiones PHP nativas |
| `fileinfo` | Validación MIME de archivos subidos |

### 2.3 Módulos Apache Requeridos

| Módulo | Uso |
|---|---|
| `mod_rewrite` | Front Controller pattern + protección de directorios |
| `mod_headers` | Security headers (X-Content-Type-Options, X-Frame-Options) |
| `mod_deflate` | Compresión GZIP de respuestas |
| `mod_expires` | Cache de assets estáticos |
| `mod_authz_core` | Control de acceso a archivos sensibles |

### 2.4 Dependencias Externas

> **NINGUNA.** El proyecto no utiliza Composer, npm, ni ningún gestor de paquetes.
> Todo el código es propietario y autocontenido.

---

## 3. Arquitectura del Proyecto

### 3.1 Patrón Arquitectónico

**MVC Puro (Model-View-Controller)** con:
- Front Controller (`public/index.php`)
- Autoloader PSR-4 (`core/Autoloader.php`)
- Router con método-prefijo (`config/routes.php`)
- Middleware chain (autenticación, roles, CSRF, guest)
- Service Layer (lógica de negocio en `app/services/`)

### 3.2 Estructura de Directorios Certificada

```
VitaHome/
├── .htaccess                  # Protección raíz + redirección a /public/
├── app/                       # Capa de aplicación (PROTEGIDO)
│   ├── controllers/           # 10 controladores
│   ├── helpers/               # 3 helpers (Business, Session, Validation)
│   ├── middleware/             # 8 middleware de seguridad/rol
│   ├── models/                # 14 modelos de dominio
│   └── services/              # 11 servicios de negocio
├── config/                    # Configuración (PROTEGIDO)
│   ├── app.php                # Configuración general
│   ├── database.php           # Credenciales BD
│   ├── mail.php               # Configuración SMTP
│   ├── roles.php              # Definición de roles y permisos
│   └── routes.php             # Mapa de rutas (38 rutas)
├── core/                      # Framework MVC (PROTEGIDO)
│   ├── App.php                # Bootstrap de la aplicación
│   ├── Autoloader.php         # Autoloader PSR-4
│   ├── Controller.php         # Controlador base
│   ├── Csrf.php               # Protección CSRF
│   ├── Database.php           # Singleton PDO
│   ├── Model.php              # Modelo base
│   ├── Request.php            # Abstracción HTTP Request
│   ├── Response.php           # Abstracción HTTP Response
│   ├── Router.php             # Despacho de rutas
│   ├── Session.php            # Gestión de sesiones
│   └── View.php               # Motor de vistas
├── database/                  # Esquema y datos (PROTEGIDO)
│   ├── schema.sql             # 35 tablas, ~65 FK, ~45 índices
│   ├── seeds.sql              # 168 registros base
│   ├── test_seeds.sql         # 3 usuarios de prueba + datos relación
│   └── migrations/
│       ├── 003_solicitudes_profesional_nullable.sql
│       └── 004_epic07_calidad_icv.sql
├── docs/                      # Documentación oficial (PROTEGIDO)
│   ├── PRODUCT_BIBLE.md
│   ├── VITAHOME_OPERATING_MANUAL.md
│   └── [15 subdirectorios temáticos]
├── public/                    # Directorio web público
│   ├── .htaccess              # Front Controller + Security Headers
│   ├── index.php              # ÚNICO punto de entrada PHP
│   └── assets/
│       └── css/               # 7 archivos CSS (design system)
├── storage/                   # Almacenamiento persistente (PROTEGIDO)
│   ├── adjuntos/              # Archivos clínicos subidos
│   ├── logs/                  # Logs de la aplicación
│   └── rate_limits/           # Datos de rate limiting (login)
└── views/                     # Templates PHP (PROTEGIDO)
    ├── admin/                 # Panel de administración
    ├── auth/                  # Login y registro
    ├── components/            # Componentes reutilizables (navbar, sidebar, etc.)
    ├── coordinador/           # Vistas del coordinador
    ├── errors/                # Páginas de error (403, 404, 405, 500)
    ├── layouts/               # Layouts maestros (main.php, auth.php)
    ├── paciente/              # Vistas del paciente
    └── profesional/           # Vistas del profesional
```

### 3.3 Flujo de Request

```
HTTP Request
  → Apache (.htaccess raíz)
    → Bloqueo de directorios protegidos
    → Redirección a /public/
      → Apache (.htaccess public)
        → Assets estáticos (servidos directamente)
        → Todo lo demás → index.php
          → Core\Autoloader::register()
          → Core\App::run()
            → boot() [constantes, config, timezone, sesión, CSRF]
            → dispatch() [Router → Middleware Chain → Controller → View]
```

---

## 4. Base de Datos Certificada

### 4.1 Identificación

| Parámetro | Valor |
|---|---|
| **Motor** | MySQL 8.0+ |
| **Engine** | InnoDB (todas las tablas) |
| **Base de datos** | `vitahome_db` |
| **Charset** | `utf8mb4` |
| **Collation** | `utf8mb4_unicode_ci` |
| **Timezone** | `America/Bogota` (UTC-5) |
| **Host** | `localhost` / `127.0.0.1` |
| **Puerto** | `3306` |
| **Usuario** | `root` |
| **Contraseña** | *(vacía en desarrollo)* |

### 4.2 Inventario de Tablas (35 tablas)

| Módulo | Tablas | Descripción |
|---|---|---|
| **Catálogos Base** (9) | roles, paises, departamentos, ciudades, especialidades, modalidades, metodos_pago, motivos_cancelacion, tabla_estados | Datos maestros del sistema |
| **Identidad** (4) | usuarios, pacientes, beneficiarios, direcciones | Gestión de usuarios y perfiles |
| **Profesionales** (5) | profesionales, documentos_profesional, profesional_especialidad, profesional_ciudad, profesional_modalidad | Perfil profesional y relaciones N:M |
| **Tarifas** (1) | tarifas | Precios por profesional × modalidad |
| **Agenda** (2) | horarios, bloqueos_horario | Disponibilidad semanal y bloqueos |
| **Solicitudes** (2) | solicitudes, solicitud_estados | Gestión de servicios y transiciones |
| **Pagos** (1) | pagos | Registro y verificación de pagos |
| **Atención Médica** (2) | atenciones, adjuntos_clinicos | Historia clínica y archivos |
| **Calidad** (1) | calificaciones | Calificación post-servicio |
| **Configuración** (1) | configuracion | Parámetros clave-valor |
| **Comunicaciones** (2) | email_templates, notificaciones_email | Sistema de correo |
| **Seguridad** (3) | password_reset_tokens, auditoria, errores_sistema | Tokens, auditoría, logs de error |
| **Soporte** (1) | tickets_soporte | Sistema de tickets |
| **Control** (1) | migraciones | Versionamiento de esquema |
| **CQTP** (3) | preguntas_encuesta, encuestas, respuestas_encuesta | Calidad e ICV (migración 004) |

### 4.3 Orden de Ejecución SQL

```
1. schema.sql        → Crea 35 tablas (DROP IF EXISTS + CREATE)
2. seeds.sql         → Inserta 168 registros base (roles, estados, config, geografía, admin)
3. migrations/003_*  → ALTER profesional_id nullable en solicitudes
4. migrations/004_*  → CREATE 3 tablas CQTP + seeds de preguntas
5. test_seeds.sql    → 3 usuarios de prueba con datos relación
```

---

## 5. Variables de Entorno Identificadas

### 5.1 Variables de Entorno del Sistema

| Variable | Uso | Valor por Defecto |
|---|---|---|
| `VITAHOME_DEBUG` | Activar modo debug (si `= '1'`) | No definida (debug se activa en localhost) |

### 5.2 Variables Embebidas en Configuración

| Archivo | Clave | Valor Desarrollo | Notas |
|---|---|---|---|
| `config/database.php` | host | `localhost` | Cambiar en producción |
| `config/database.php` | database | `vitahome_db` | Nombre de la BD |
| `config/database.php` | username | `root` | Cambiar en producción |
| `config/database.php` | password | `''` (vacía) | Cambiar en producción |
| `config/app.php` | url | `http://localhost/VitaHome/public` | Cambiar en producción |
| `config/app.php` | timezone | `America/Bogota` | UTC-5 |
| `config/app.php` | bcrypt_cost | `12` | No cambiar |
| `config/app.php` | log_file | `storage/logs/app.log` | Ruta relativa |
| `config/mail.php` | driver | `mail` | Cambiar a `smtp` en producción |
| `config/mail.php` | smtp.host | `''` (vacío) | Configurar en producción |

> [!WARNING]
> El proyecto **NO utiliza archivo `.env`**. Todas las variables están embebidas
> directamente en archivos PHP de configuración (`config/*.php`).
> Esto es intencional para compatibilidad con hosting compartido.

---

## 6. Sistema de Seguridad Certificado

### 6.1 Autenticación

| Mecanismo | Implementación |
|---|---|
| **Hash de contraseñas** | BCrypt cost=12 (`password_hash()`) |
| **Sesión** | PHP nativa, nombre `VITAHOME_SESSION`, lifetime 2h |
| **Cookie flags** | httponly=true, samesite=Strict, secure=auto |
| **Rate Limiting** | 5 intentos / 15 min bloqueo (file-based en `storage/rate_limits/`) |
| **CSRF** | Token por sesión, validado en todas las rutas POST |

### 6.2 Autorización (Middleware Chain)

| Middleware | Archivo | Función |
|---|---|---|
| `AuthMiddleware` | `app/middleware/AuthMiddleware.php` | Sesión activa requerida |
| `GuestMiddleware` | `app/middleware/GuestMiddleware.php` | Solo visitantes no autenticados |
| `CsrfMiddleware` | `app/middleware/CsrfMiddleware.php` | Token CSRF válido en POST |
| `AdminMiddleware` | `app/middleware/AdminMiddleware.php` | rol_id = 4 |
| `CoordinadorMiddleware` | `app/middleware/CoordinadorMiddleware.php` | rol_id = 3 |
| `ProfesionalMiddleware` | `app/middleware/ProfesionalMiddleware.php` | rol_id = 2 |
| `PacienteMiddleware` | `app/middleware/PacienteMiddleware.php` | rol_id = 1 |
| `RoleMiddleware` | `app/middleware/RoleMiddleware.php` | Validación genérica de rol |

### 6.3 Protección de Directorios

| Protección | Mecanismo |
|---|---|
| Directorios `app/`, `core/`, `config/`, `database/`, `storage/`, `views/`, `vendor/` | Bloqueado por `.htaccess` raíz (HTTP 403) |
| Archivos `.php` fuera de `/public/` | Bloqueado por RewriteRule |
| Archivos `.env`, `.sql`, `.log`, `.md`, `.yml`, `.json`, `.bak`, `.sh`, `.ini` | Bloqueado por `<FilesMatch>` |
| Archivos ocultos (`.htaccess`, `.htpasswd`, `.git`) | Bloqueado por `<FilesMatch>` |
| Listado de directorios | Deshabilitado (`Options -Indexes`) |
| PHP expose_php, allow_url_fopen, allow_url_include | Deshabilitados vía `.htaccess` |

---

## 7. Usuarios de Prueba Certificados

### 7.1 Usuarios del Sistema (Ambiente Desarrollo/QA)

| # | Rol | Email | Contraseña | ID Usuario | Estado |
|---|---|---|---|---|---|
| 1 | **SuperAdministrador** | `admin@vitahome.com` | `Admin2026!`* | 1 | Activo |
| 2 | **Paciente** | `paciente@vitahome.com` | `Paciente2026!` | 2 | Activo |
| 3 | **Profesional** | `profesional@vitahome.com` | `Profesional2026!` | 3 | Activo |
| 4 | **Coordinador** | `coordinador@vitahome.com` | `Coordinador2026!` | 4 | Activo |

> *Nota: El admin en seeds.sql tiene contraseña `VitaHome2026!`; el test_seeds.sql usa `Admin2026!` en PROJECT_CREDENTIALS.md.

### 7.2 Datos Relacionados (test_seeds.sql)

| Entidad | Cantidad | Asociación |
|---|---|---|
| Pacientes | 1 | usuario_id = 2 |
| Beneficiarios | 1 | paciente_id = 1 (hija Sofía) |
| Direcciones | 1 | Barranquilla, Alto Prado |
| Profesionales | 1 | usuario_id = 3, coordinador = 4 |
| Especialidades asignadas | 2 | Med. General + Med. Familiar |
| Ciudades cobertura | 2 | Barranquilla + Soledad |
| Modalidades | 2 | domicilio + virtual |
| Tarifas | 2 | COP 120,000 (domicilio) / COP 80,000 (virtual) |
| Horarios | 6 | L-V 8:00-16:00 domicilio + S 8:00-12:00 virtual |

---

## 8. Sistema de Logs y Observabilidad

### 8.1 Logs de Aplicación

| Canal | Ubicación | Formato |
|---|---|---|
| Log principal | `storage/logs/app.log` | Texto plano (timestamp + nivel + mensaje) |
| Errores de sistema | Tabla `errores_sistema` | BD (nivel, mensaje, archivo, línea, traza, URL, IP) |
| Auditoría | Tabla `auditoria` | BD (usuario, acción, tabla, registro, datos antes/después, IP) |
| Emails enviados | Tabla `notificaciones_email` | BD (destinatario, asunto, estado, error) |

### 8.2 Archivos Temporales

| Tipo | Ubicación | Persistencia |
|---|---|---|
| Sesiones PHP | Directorio temp del OS (php.ini) | Lifetime 2h |
| Rate Limit data | `storage/rate_limits/` | Archivos por IP (expiran 15 min) |
| Adjuntos clínicos | `storage/adjuntos/` | Persistente (archivos de pacientes) |
| Cookie files (testing) | `public/cookie_*.txt` | Solo QA/testing, no productivos |

---

## 9. Integridad de Migraciones

### 9.1 Registro en tabla `migraciones`

| Orden | Archivo | Estado |
|---|---|---|
| 1 | `schema.sql` | Registrado vía seeds.sql |
| 2 | `seeds.sql` | Registrado vía seeds.sql |
| 3 | `003_solicitudes_profesional_nullable.sql` | Self-registering |
| 4 | `004_epic07_calidad_icv.sql` | Requiere registro manual |
| 5 | `test_seeds.sql` | Self-registering |

### 9.2 Convención de Migraciones

- Prefijo numérico secuencial: `NNN_descripcion.sql`
- Cada migración incluye `INSERT INTO migraciones` al final
- Las migraciones 001 y 002 están implícitas (schema.sql + seeds.sql)
- Las migraciones son **idempotentes** (usan DROP IF EXISTS o ALTER)

---

## 10. Archivos Residuales Identificados

> [!CAUTION]
> Los siguientes archivos en el directorio raíz y `public/` son residuos de testing
> y **NO deben desplegarse a producción**.

### 10.1 Raíz del Proyecto

| Archivo | Tipo | Riesgo |
|---|---|---|
| `test_*.php` (15 archivos) | Scripts de test manual | Exposición de lógica interna |
| `check_*.php` (2 archivos) | Verificadores de BD | Exposición de estructura BD |
| `cookie*.txt` (4 archivos) | Cookies de cURL testing | Datos de sesión |
| `output.html`, `error_output.html` | Salidas de debug | Información sensible |

### 10.2 Directorio `public/`

| Archivo | Tipo | Riesgo |
|---|---|---|
| `qa_*.php` (19 archivos) | Scripts de QA automatizado | Modifican datos de BD |
| `debug_*.php` (9 archivos) | Scripts de depuración | Exponen internos |
| `append_bug_*.php` (11 archivos) | Scripts de gestión de bugs | Modifican BUG_REPORT.md |
| `cookie_*.txt` (22 archivos) | Cookies de testing | Datos de sesión |
| `temp_*.html` (1 archivo) | HTML temporal | Residuo |
| `setup_*.php`, `test_*.php` | Scripts auxiliares | Misceláneo |

---

## 11. Certificación Final

### Plataforma: CERTIFICADA ✅

El entorno de desarrollo de VitaHome MVP 1.0 está **técnicamente completo y funcional**
para desarrollo local. Todos los componentes críticos están identificados, documentados
y verificados.

### Riesgos Identificados

| # | Riesgo | Severidad | Mitigación Recomendada |
|---|---|---|---|
| R-001 | No existe archivo `.env` — credenciales hardcodeadas | 🟡 Media | Aceptable para MVP en hosting compartido |
| R-002 | ~76 archivos residuales de testing en directorios expuestos | 🔴 Alta | Limpiar antes de producción |
| R-003 | Contraseña BD root vacía | 🟡 Media | Solo desarrollo local |
| R-004 | No existe `.gitignore` documentado | 🟡 Media | Crear antes de push a repositorio |
| R-005 | SMTP no configurado (driver=mail) | 🟡 Media | Configurar en producción |
| R-006 | Migración 004 no registra en tabla `migraciones` | 🟡 Media | Agregar INSERT al final |

---

**Documento generado por:** Platform Engineer Master  
**Fecha:** 2026-07-02 19:30 COT  
**Próximo paso:** Aprobación del CTO para proceder con implementación de scripts de automatización  
