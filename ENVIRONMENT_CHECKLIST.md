# ✅ ENVIRONMENT_CHECKLIST — VitaHome MVP 1.0

**Proyecto:** VitaHome MVP 1.0  
**Código:** PR-000  
**Rol:** Platform Engineer Master  
**Estado:** 🟡 PENDIENTE APROBACIÓN CTO  
**Fecha:** 2026-07-02  
**Versión:** 1.0  

---

> [!IMPORTANT]
> Este checklist debe completarse **íntegramente** cada vez que se certifique
> un nuevo entorno de desarrollo. Todo ítem debe estar marcado como ✅ para
> considerar el entorno certificado.

---

## Instrucciones de Uso

- Copiar este checklist para cada nueva certificación
- Marcar cada ítem con ✅ (aprobado) o ❌ (fallido)
- Anotar observaciones en la columna correspondiente
- Firmar al final con nombre del responsable y fecha

---

## SECCIÓN 1: Prerrequisitos de Software

| # | Verificación | Comando de Test | Resultado Esperado | Estado | Observaciones |
|---|---|---|---|---|---|
| 1.1 | XAMPP instalado | Abrir XAMPP Control Panel | Panel visible | ☐ | |
| 1.2 | PHP 8.0+ | `php -v` | Version 8.x.x | ☐ | |
| 1.3 | MySQL 8.0+ | `mysql --version` | Ver. 8.x.x | ☐ | |
| 1.4 | Apache funcionando | `http://localhost/` | Dashboard XAMPP | ☐ | |
| 1.5 | MySQL funcionando | `http://localhost/phpmyadmin/` | phpMyAdmin visible | ☐ | |
| 1.6 | Git instalado | `git --version` | 2.30+ | ☐ | |

---

## SECCIÓN 2: Extensiones PHP

| # | Extensión | Comando | Resultado Esperado | Estado | Observaciones |
|---|---|---|---|---|---|
| 2.1 | pdo | `php -m \| findstr pdo` | `pdo` listado | ☐ | |
| 2.2 | pdo_mysql | `php -m \| findstr pdo_mysql` | `pdo_mysql` listado | ☐ | |
| 2.3 | mbstring | `php -m \| findstr mbstring` | `mbstring` listado | ☐ | |
| 2.4 | openssl | `php -m \| findstr openssl` | `openssl` listado | ☐ | |
| 2.5 | json | `php -m \| findstr json` | `json` listado | ☐ | |
| 2.6 | session | `php -m \| findstr session` | `session` listado | ☐ | |
| 2.7 | fileinfo | `php -m \| findstr fileinfo` | `fileinfo` listado | ☐ | |

---

## SECCIÓN 3: Módulos Apache

| # | Módulo | Verificación | Estado | Observaciones |
|---|---|---|---|---|
| 3.1 | mod_rewrite | `LoadModule rewrite_module` descomentado en httpd.conf | ☐ | |
| 3.2 | mod_headers | `LoadModule headers_module` descomentado en httpd.conf | ☐ | |
| 3.3 | mod_deflate | `LoadModule deflate_module` descomentado en httpd.conf | ☐ | |
| 3.4 | mod_expires | `LoadModule expires_module` descomentado en httpd.conf | ☐ | |
| 3.5 | AllowOverride | `AllowOverride All` en sección htdocs | ☐ | |

---

## SECCIÓN 4: Estructura del Proyecto

| # | Verificación | Ruta | Estado | Observaciones |
|---|---|---|---|---|
| 4.1 | Directorio raíz existe | `C:\xampp\htdocs\VitaHome\` | ☐ | |
| 4.2 | .htaccess raíz | `VitaHome\.htaccess` (4,006 bytes aprox.) | ☐ | |
| 4.3 | Directorio app/ | `VitaHome\app\` con 5 subdirectorios | ☐ | |
| 4.4 | Directorio config/ | `VitaHome\config\` con 5 archivos PHP | ☐ | |
| 4.5 | Directorio core/ | `VitaHome\core\` con 11 archivos PHP | ☐ | |
| 4.6 | Directorio database/ | `VitaHome\database\` con schema, seeds, migrations | ☐ | |
| 4.7 | Directorio public/ | `VitaHome\public\` con index.php y .htaccess | ☐ | |
| 4.8 | Directorio storage/ | `VitaHome\storage\` con 3 subdirectorios | ☐ | |
| 4.9 | Directorio views/ | `VitaHome\views\` con 8 subdirectorios | ☐ | |
| 4.10 | public/index.php | Existe y contiene `Core\App::run()` | ☐ | |
| 4.11 | public/.htaccess | Existe y contiene reglas de rewriting | ☐ | |

---

## SECCIÓN 5: Archivos de Configuración

| # | Archivo | Verificación | Estado | Observaciones |
|---|---|---|---|---|
| 5.1 | config/app.php | Existe, retorna array, `url` apunta a localhost | ☐ | |
| 5.2 | config/database.php | Existe, host=localhost, db=vitahome_db | ☐ | |
| 5.3 | config/mail.php | Existe, driver=mail | ☐ | |
| 5.4 | config/roles.php | Existe, 4 roles definidos (IDs 1-4) | ☐ | |
| 5.5 | config/routes.php | Existe, contiene ~38+ rutas registradas | ☐ | |

---

## SECCIÓN 6: Base de Datos

| # | Verificación | Comando / Método | Resultado Esperado | Estado | Observaciones |
|---|---|---|---|---|---|
| 6.1 | BD existe | `SHOW DATABASES LIKE 'vitahome_db';` | 1 fila | ☐ | |
| 6.2 | Charset correcto | `SELECT DEFAULT_CHARACTER_SET_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='vitahome_db';` | `utf8mb4` | ☐ | |
| 6.3 | Total tablas | `SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='vitahome_db';` | 38 | ☐ | |
| 6.4 | Tabla roles | `SELECT COUNT(*) FROM roles;` | 4 | ☐ | |
| 6.5 | Tabla usuarios | `SELECT COUNT(*) FROM usuarios;` | 4 (admin + 3 test) | ☐ | |
| 6.6 | Tabla tabla_estados | `SELECT COUNT(*) FROM tabla_estados;` | 20 | ☐ | |
| 6.7 | Tabla configuracion | `SELECT COUNT(*) FROM configuracion;` | 22 | ☐ | |
| 6.8 | Tabla especialidades | `SELECT COUNT(*) FROM especialidades;` | 28 | ☐ | |
| 6.9 | Tabla ciudades | `SELECT COUNT(*) FROM ciudades;` | 37 | ☐ | |
| 6.10 | Tabla departamentos | `SELECT COUNT(*) FROM departamentos;` | 33 | ☐ | |
| 6.11 | Tabla migraciones | `SELECT COUNT(*) FROM migraciones;` | ≥ 4 | ☐ | |
| 6.12 | Tabla preguntas_encuesta | `SELECT COUNT(*) FROM preguntas_encuesta;` | 10 | ☐ | |
| 6.13 | Tabla encuestas existe | `SHOW TABLES LIKE 'encuestas';` | 1 fila | ☐ | |
| 6.14 | Tabla respuestas_encuesta | `SHOW TABLES LIKE 'respuestas_encuesta';` | 1 fila | ☐ | |
| 6.15 | FK profesional_id nullable | `SELECT IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='vitahome_db' AND TABLE_NAME='solicitudes' AND COLUMN_NAME='profesional_id';` | `YES` | ☐ | |

---

## SECCIÓN 7: Usuarios de Prueba

| # | Rol | Login Email | Contraseña | Test Login | Dashboard Correcto | Estado |
|---|---|---|---|---|---|---|
| 7.1 | SuperAdmin | `admin@vitahome.com` | `Admin2026!` | ☐ | `admin/dashboard` ☐ | ☐ |
| 7.2 | Paciente | `paciente@vitahome.com` | `Paciente2026!` | ☐ | `paciente/dashboard` ☐ | ☐ |
| 7.3 | Profesional | `profesional@vitahome.com` | `Profesional2026!` | ☐ | `profesional/agenda` ☐ | ☐ |
| 7.4 | Coordinador | `coordinador@vitahome.com` | `Coordinador2026!` | ☐ | `coordinador/dashboard` ☐ | ☐ |

---

## SECCIÓN 8: Seguridad Perimetral

| # | Test | URL / Acción | Resultado Esperado | Estado | Observaciones |
|---|---|---|---|---|---|
| 8.1 | Bloqueo config/ | `http://localhost/VitaHome/config/database.php` | HTTP 403 | ☐ | |
| 8.2 | Bloqueo core/ | `http://localhost/VitaHome/core/App.php` | HTTP 403 | ☐ | |
| 8.3 | Bloqueo app/ | `http://localhost/VitaHome/app/controllers/AuthController.php` | HTTP 403 | ☐ | |
| 8.4 | Bloqueo database/ | `http://localhost/VitaHome/database/schema.sql` | HTTP 403 | ☐ | |
| 8.5 | Bloqueo storage/ | `http://localhost/VitaHome/storage/logs/app.log` | HTTP 403 | ☐ | |
| 8.6 | Bloqueo views/ | `http://localhost/VitaHome/views/auth/login.php` | HTTP 403 | ☐ | |
| 8.7 | Bloqueo .env | `http://localhost/VitaHome/.env` | HTTP 403 | ☐ | |
| 8.8 | Bloqueo .git | `http://localhost/VitaHome/.git/config` | HTTP 403 | ☐ | |
| 8.9 | Index deshabilitado | `http://localhost/VitaHome/app/` | HTTP 403 (no listado) | ☐ | |
| 8.10 | Front Controller funciona | `http://localhost/VitaHome/public/index.php?route=auth/login` | Página de login | ☐ | |

---

## SECCIÓN 9: Directorios de Storage

| # | Directorio | Existe | Escribible | Contenido Mínimo | Estado |
|---|---|---|---|---|---|
| 9.1 | `storage/` | ☐ | ☐ | 3 subdirectorios | ☐ |
| 9.2 | `storage/adjuntos/` | ☐ | ☐ | `.htaccess` de protección | ☐ |
| 9.3 | `storage/logs/` | ☐ | ☐ | `.gitkeep` | ☐ |
| 9.4 | `storage/rate_limits/` | ☐ | ☐ | Vacío (OK) | ☐ |

---

## SECCIÓN 10: Archivos CSS (Design System)

| # | Archivo | Ruta | Existe | Estado |
|---|---|---|---|---|
| 10.1 | variables.css | `public/assets/css/variables.css` | ☐ | ☐ |
| 10.2 | reset.css | `public/assets/css/reset.css` | ☐ | ☐ |
| 10.3 | layout.css | `public/assets/css/layout.css` | ☐ | ☐ |
| 10.4 | components.css | `public/assets/css/components.css` | ☐ | ☐ |
| 10.5 | forms.css | `public/assets/css/forms.css` | ☐ | ☐ |
| 10.6 | utilities.css | `public/assets/css/utilities.css` | ☐ | ☐ |
| 10.7 | responsive.css | `public/assets/css/responsive.css` | ☐ | ☐ |

---

## SECCIÓN 11: Controladores Operativos

| # | Controlador | Archivo | Existe | Estado |
|---|---|---|---|---|
| 11.1 | AuthController | `app/controllers/AuthController.php` | ☐ | ☐ |
| 11.2 | SolicitudController | `app/controllers/SolicitudController.php` | ☐ | ☐ |
| 11.3 | ProfesionalController | `app/controllers/ProfesionalController.php` | ☐ | ☐ |
| 11.4 | CoordinadorController | `app/controllers/CoordinadorController.php` | ☐ | ☐ |
| 11.5 | CalidadController | `app/controllers/CalidadController.php` | ☐ | ☐ |
| 11.6 | AdminController | `app/controllers/AdminController.php` | ☐ | ☐ |
| 11.7 | AdminUsuariosController | `app/controllers/AdminUsuariosController.php` | ☐ | ☐ |
| 11.8 | AdminSolicitudesController | `app/controllers/AdminSolicitudesController.php` | ☐ | ☐ |
| 11.9 | PatientDashboardController | `app/controllers/PatientDashboardController.php` | ☐ | ☐ |
| 11.10 | TestController | `app/controllers/TestController.php` | ☐ | ☐ |

---

## SECCIÓN 12: Core Framework

| # | Componente | Archivo | Existe | Estado |
|---|---|---|---|---|
| 12.1 | App Bootstrap | `core/App.php` | ☐ | ☐ |
| 12.2 | Autoloader | `core/Autoloader.php` | ☐ | ☐ |
| 12.3 | Router | `core/Router.php` | ☐ | ☐ |
| 12.4 | Controller Base | `core/Controller.php` | ☐ | ☐ |
| 12.5 | Model Base | `core/Model.php` | ☐ | ☐ |
| 12.6 | View Engine | `core/View.php` | ☐ | ☐ |
| 12.7 | Database | `core/Database.php` | ☐ | ☐ |
| 12.8 | Session | `core/Session.php` | ☐ | ☐ |
| 12.9 | Request | `core/Request.php` | ☐ | ☐ |
| 12.10 | Response | `core/Response.php` | ☐ | ☐ |
| 12.11 | CSRF | `core/Csrf.php` | ☐ | ☐ |

---

## SECCIÓN 13: Logs y Observabilidad

| # | Verificación | Método | Estado | Observaciones |
|---|---|---|---|---|
| 13.1 | Log file path configurado | Verificar `config/app.php` → `log_file` | ☐ | |
| 13.2 | Directorio de logs escribible | Crear archivo de prueba en `storage/logs/` | ☐ | |
| 13.3 | Tabla auditoria existe | `SHOW TABLES LIKE 'auditoria';` | ☐ | |
| 13.4 | Tabla errores_sistema existe | `SHOW TABLES LIKE 'errores_sistema';` | ☐ | |
| 13.5 | Tabla notificaciones_email existe | `SHOW TABLES LIKE 'notificaciones_email';` | ☐ | |

---

## SECCIÓN 14: Páginas de Error

| # | Página | URL Test | Resultado Esperado | Estado |
|---|---|---|---|---|
| 14.1 | 404 Not Found | `http://localhost/VitaHome/public/index.php?route=ruta/inexistente` | Página 404 styled | ☐ |
| 14.2 | 403 Forbidden | Acceder a ruta protegida sin sesión | Redirección a login o 403 | ☐ |
| 14.3 | 405 Method Not Allowed | POST a ruta GET-only | Página 405 | ☐ |

---

## Firma de Certificación

| Campo | Valor |
|---|---|
| **Entorno certificado:** | ☐ SÍ / ☐ NO |
| **Total ítems aprobados:** | ___ / 90 |
| **Total ítems fallidos:** | ___ |
| **Responsable:** | |
| **Fecha de certificación:** | |
| **Observaciones generales:** | |

---

> [!NOTE]
> Un entorno se considera **CERTIFICADO** cuando el 100% de los ítems de las
> secciones 1-9 están aprobados. Las secciones 10-14 son complementarias
> pero recomendadas.

---

**Documento generado por:** Platform Engineer Master  
**Fecha:** 2026-07-02 19:30 COT  
**Próximo paso:** Aprobación del CTO  
