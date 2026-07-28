# Security Review (OWASP Top 10)

**Aplicación:** VitaHome MVP 1.0  
**Fecha de Auditoría:** 2026-07-04  
**Clasificación de Riesgos:** P0 (Crítico), P1 (Alto), P2 (Medio), P3 (Bajo)

---

## 1. Hallazgos Identificados

### 🔴 P0 - Hardcoded Secrets & Credentials
- **Ubicación:** `config/database.php`
- **Evidencia:** Las credenciales de la base de datos (host, username, password) están codificadas en texto plano dentro del código fuente en lugar de ser extraídas desde variables de entorno (`.env`).
```php
'host'      => 'localhost',
'username'  => 'root',
'password'  => '',
```

### 🟠 P1 - Cross-Site Scripting (XSS)
- **Ubicación:** `views/admin/dashboard.php` (Líneas 13, 18)
- **Evidencia:** Aunque el sistema estandariza la sanitización a través de `\Core\View::e()`, se encontraron múltiples inyecciones de salida sin sanitizar (`Raw Echo`), dejando vectores de XSS abiertos si estas variables son controladas por usuarios.
```php
<div class="<?= $cardClass ?>" id="<?= htmlspecialchars($kpiData['id']) ?>">
<div class="kpi-value"><?= $value ?></div>
```

### 🟠 P1 - Ausencia de Security Headers (CSP, HSTS)
- **Ubicación:** `Core\App.php`, `public\index.php`
- **Evidencia:** Las respuestas HTTP no configuran encabezados de seguridad modernos. No existen políticas `Content-Security-Policy` (CSP), `X-Frame-Options`, `X-Content-Type-Options`, ni `Strict-Transport-Security` (HSTS). Solo se define `Content-Type`.

---

## 2. Controles de Seguridad Exitosos (Mitigados)

A continuación, se listan las vulnerabilidades evaluadas que pasaron la auditoría (Protegidas).

### ✅ Cross-Site Request Forgery (CSRF)
- **Estado:** Seguro.
- **Evidencia:** Implementado transversalmente en `Core\Csrf.php`. Los tokens se generan usando bytes criptográficos seguros (`random_bytes`), se evalúan con `hash_equals()` (Timing-safe) y se regeneran correctamente en validaciones de formulario.

### ✅ SQL Injection (SQLi)
- **Estado:** Seguro.
- **Evidencia:** Uso absoluto de declaraciones preparadas (`PDO::prepare`) para parámetros dinámicos a través de los Modelos (ej. `Database.php`). Se tiene deshabilitada la emulación nativa de PDO (`PDO::ATTR_EMULATE_PREPARES => false`).

### ✅ Insecure Direct Object References (IDOR) & Broken Access Control
- **Estado:** Seguro.
- **Evidencia:** Las rutas críticas (como `SolicitudController`, `PatientDashboardController`) no extraen el ID de usuario de la URL o payload POST; lo extraen criptográficamente de la sesión del servidor:
```php
$usuario = \Core\Session::getUser();
$pacienteData = $pacienteModel->findByUsuarioId((int)$usuario['id']);
```
Los roles están validados a nivel de enrutamiento a través de su cadena de `Middleware` (`AdminMiddleware`, `PacienteMiddleware`).

### ✅ Session Fixation & Hijacking
- **Estado:** Seguro.
- **Evidencia:** El `Core\Session::setUser()` ejecuta `session_regenerate_id()` inmediatamente después de autenticar al usuario (Evitando Fixation). Además, crea un Fingerprint mezclando la IP y el User-Agent. Las cookies son configuradas fuertemente (`HttpOnly => true`, `SameSite => Strict`).

### ✅ Autenticación (Fuerza Bruta & Timing Attacks)
- **Estado:** Seguro.
- **Evidencia:** `AuthService.php` contiene Rate Limiting local (Bloqueo tras múltiples intentos). Adicionalmente, verifica un dummy hash si el usuario no existe para prevenir enumeración de usuarios vía Time-Based Attacks (`$dummyHash = '$2y$12$...'`).

### ✅ File Upload
- **Estado:** Informativo / Seguro.
- **Evidencia:** El sistema de carga de archivos define un peso límite en `config/app.php`, y el endpoint de `ProfesionalController` lee los arrays dinámicos de `$_FILES`, pero no ejecuta `move_uploaded_file()` con variables de cliente inyectables de forma local para este alcance del MVP, bloqueando Remote Code Execution (RCE).

### ✅ Audit & Logs
- **Estado:** Seguro.
- **Evidencia:** Registro exitoso de trazas forenses. Cualquier actividad guarda un rastro detallado usando `logAuditoria` y el log estático local (`storage/logs/app.log`).
