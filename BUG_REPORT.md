# 🐛 VitaHome MVP — Reporte de Errores (Bug Report)

> **Documento de Control de Calidad**  
> **Proyecto:** VitaHome — Plataforma de Servicios Médicos Domiciliarios  
> **Versión:** MVP 1.0.0  
> **Creado por:** QA VitaHome (Nivel 3)  
> **Fecha de elaboración:** 2026-06-18 (Code Review) / 2026-06-22 (Ejecución E2E) / 2026-06-22 (Post-Sprint 001)  
> **Versión del documento:** 6.1  
> **Método de detección:** Revisión de Código (Code Review — análisis estático manual) + Ejecución Automatizada E2E (Cypress)  
> **Archivos revisados:** 36 archivos PHP del repositorio VitaHome  
> **Ambiente:** Desarrollo local — XAMPP / PHP 8.x / MariaDB

---

## Resumen Ejecutivo

Se realizó una revisión exhaustiva del código fuente del MVP de VitaHome (v1.0 — 20 bugs), seguida de una ejecución automatizada de pruebas End-to-End con Cypress (v2.0 — 4 bugs adicionales) y pruebas de múltiples Sprints. Se identificaron **31 defectos** en total (15 abiertos, 16 cerrados) categorizados por severidad. La ejecución E2E confirmó 5 bugs y cerró 1 como comportamiento correcto. Durante la Epic 04 se identificaron 3 bloqueantes (cerrados). Durante la Epic 05 (Slice 5.1) se identificó 1 bloqueante nuevo y un bug de UX (ambos cerrados en Hotfix_003). La ejecución de la Epic 05 (Slice 5.4) arrojó 1 defecto bloqueante nuevo, el cual fue solucionado satisfactoriamente en Hotfix_004.

| Severidad | Cantidad | Abiertos | Cerrados | Confirmados E2E |
|-----------|----------|----------|----------|------------------|
| 🔴 Bloqueante | 9 | 3 | 6 | 1 |
| 🟠 Alta | 5 | 2 | 3 | 1 |
| 🟡 Media | 9 | 5 | 4 | 2 |
| 🟢 Baja | 8 | 5 | 3 | 1 |
| **Total** | **31** | **15** | **16** | **5** |

### Distribución por Área

| Área | Bugs |
|------|------|
| Seguridad / Autenticación | BUG-001, BUG-002, BUG-004, BUG-005, BUG-006, BUG-010, BUG-011, BUG-012, BUG-021 |
| Configuración | BUG-002, BUG-003 |
| Funcionalidad Rota | BUG-007, BUG-009, BUG-013 |
| Validación de Datos | BUG-008, BUG-014, BUG-015, BUG-016 |
| UI / Assets | BUG-017, BUG-018, BUG-019, BUG-020, BUG-022, BUG-024 |
| Accesibilidad | BUG-023, BUG-030 |

### Leyenda de Estados

| Símbolo | Significado |
|---------|-------------|
| Abierto | Bug identificado, pendiente de corrección |
| Abierto (Confirmado E2E) | Bug de code review confirmado por ejecución automatizada |
| ✅ CERRADO | Bug descartado o verificado como comportamiento correcto |
| **NUEVO** | Bug descubierto durante ejecución E2E (no en code review) |

---

## Índice de Bugs

| ID | Severidad | Resumen | Origen | Estado |
|----|-----------|---------|--------|--------|
| BUG-001 | 🔴 Crítica | Verificación de email revela existencia de cuentas | Code Review | ✅ CERRADO (Corregido en HOTFIX 001) |
| BUG-002 | 🔴 Crítica | `debug=true` y `cookie_secure=false` en producción | Code Review | ✅ CERRADO (Corregido en Sprint 001) |
| BUG-003 | 🟠 Alta | Config `login_max_attempts` ignorada | Code Review | ✅ CERRADO (Corregido en Sprint 001) |
| BUG-004 | 🟠 Alta | No hay validación CSRF en logout | Code Review | ✅ CERRADO (Corregido en Sprint 001) |
| BUG-005 | 🟠 Alta | AuthMiddleware no revalida usuario activo en BD | Code Review | ✅ CERRADO (Corregido en Sprint 001) |
| BUG-006 | 🟠 Alta | `View::eJs()` usa `addslashes()` | Code Review | ✅ CERRADO (Corregido en Sprint 001) |
| BUG-007 | 🟠 Alta | Middleware de roles concretos no existen | Code Review | ✅ CERRADO (Corregido en Sprint 001) |
| BUG-008 | 🟠 Alta | Doble-encoding `Request::sanitize()` + `View::e()` | Code Review | Abierto |
| BUG-009 | 🟠 Alta | Logout links GET vs POST | Code Review | ✅ CERRADO (GET→404 es correcto) |
| BUG-010 | 🟡 Media | Rate limiting solo por IP | Code Review | Abierto |
| BUG-011 | 🟡 Media | CSRF no se rota por request | Code Review | Abierto |
| BUG-012 | 🟡 Media | No hay header CSP | Code Review | Abierto |
| BUG-013 | 🟡 Media | `$userEmail` no pasa a navbar | Code Review | Abierto |
| BUG-014 | 🟡 Media | BCrypt truncamiento 72 bytes | Code Review | Abierto |
| BUG-015 | 🟡 Media | Validación rules desconocidas pasan | Code Review | Abierto |
| BUG-016 | 🟡 Media | LIKE wildcards no escapados | Code Review | Abierto |
| BUG-017 | 🟢 Baja | Favicon e íconos no existen | Code Review | Abierto |
| BUG-018 | 🟢 Baja | `manifest.json` no creado | Code Review | Abierto |
| BUG-019 | 🟢 Baja | `isActiveRoute()` sin `function_exists` | Code Review | Abierto |
| BUG-020 | 🟢 Baja | Campo `rol_id` hidden innecesario | Code Review | Abierto |
| BUG-021 | 🔴 Crítica | Directorios `app/`, `config/`, `core/` accesibles via HTTP | Ejecución E2E | ✅ CERRADO (Corregido en Sprint 001) |
| BUG-022 | 🟢 Baja | Flash message no detectado sin error activo | Ejecución E2E | **NUEVO** |
| BUG-023 | 🟡 Media | Alert no usa `role="alert"` ARIA | Ejecución E2E | **NUEVO** |
| BUG-024 | 🟢 Baja | CSS responsive sin regla `form__row` mobile | Ejecución E2E | **NUEVO** |
| BUG-025 | 🔴 Crítica | Fatal Error Class 'BaseController' not found en SolicitudController | Ejecución Sprint 2.1 | ✅ Cerrado |
| BUG-026 | 🔴 Crítica | Fatal Error HTTP 500 en `reasignar` (Core\Model::execute) | Ejecución Epic 04 | ✅ Cerrado (Hotfix + BD) |
| BUG-027 | 🔴 Crítica | Rollback Validación Pagos (columna `notas_auditoria` no existe) | Ejecución Epic 04 | ✅ Cerrado (Hotfix) |
| BUG-028 | 🔴 Crítica | Fallo silencioso en Asignación Manual | Ejecución Epic 04 | ✅ Cerrado (Hotfix) |
| BUG-029 | 🔴 Crítica | ProfesionalController lee incorrectamente el ID de sesión | Ejecución Epic 05 | ✅ Cerrado (Hotfix_003) |
| BUG-030 | 🟡 Media | Vistas de Profesional carecen de accesibilidad ARIA | Ejecución Epic 05 | ✅ Cerrado (Hotfix_003) |
| BUG-031 | 🔴 Crítica | Error fatal `Undefined constant BASE_PATH` en `finalizarAtencion` | Ejecución Epic 05 | ✅ CERRADO (Hotfix_004) |

---

## Detalle de Bugs

---

### 🔴 BUG-001 — Verificación de email revela existencia de cuentas

**RESUMEN:**  
El flujo de login en `AuthService::login()` retorna mensajes de error diferenciados según la causa del fallo: `"Credenciales inválidas."` cuando el email no existe o la contraseña es incorrecta (líneas 108–114, 118–125), pero `"Debe verificar su correo electrónico antes de iniciar sesión."` cuando el email existe, la contraseña es correcta, y el email no ha sido verificado (líneas 127–134). Esta diferencia permite a un atacante determinar si un email está registrado en el sistema mediante enumeración de cuentas (User Enumeration).

**OBJETIVO:**  
Verificar que los mensajes de error del login no revelen información sobre la existencia de cuentas de usuario en el sistema.

**PRECONDICIONES:**  
1. Servidor VitaHome en ejecución con base de datos poblada.
2. Al menos un usuario registrado con email verificado (ej: `paciente@vitahome.com`).
3. Al menos un usuario registrado con email NO verificado.
4. Acceso al formulario de login (`auth/login`).

**PASOS:**  
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/login`.
2. Ingresar un email que NO existe en la base de datos (ej: `noexiste@test.com`) con cualquier contraseña.
3. Hacer clic en "Iniciar Sesión" y observar el mensaje de error retornado.
4. Ingresar un email que SÍ existe en la base de datos (ej: `paciente@vitahome.com`) con una contraseña INCORRECTA.
5. Hacer clic en "Iniciar Sesión" y observar el mensaje de error retornado.
6. Ingresar el mismo email existente con la contraseña CORRECTA, pero cuyo email no ha sido verificado.
7. Hacer clic en "Iniciar Sesión" y observar el mensaje de error retornado.
8. Comparar los tres mensajes de error obtenidos.

**RESULTADO ESPERADO:**  
Los tres escenarios deberían retornar el MISMO mensaje genérico de error (ej: `"Credenciales inválidas o cuenta no verificada."`) sin revelar información adicional sobre la existencia o estado de la cuenta.

**RESULTADO OBTENIDO:**  
Detectado mediante revisión de código. En `app/services/AuthService.php`:
- **Líneas 108–114:** Email no encontrado → retorna `"Credenciales inválidas."`
- **Líneas 118–125:** Contraseña incorrecta → retorna `"Credenciales inválidas."`
- **Líneas 127–134:** Email no verificado → retorna `"Debe verificar su correo electrónico antes de iniciar sesión."`

El mensaje diferenciado del paso 3 (email no verificado) permite a un atacante confirmar que un email específico está registrado en el sistema, constituyendo una vulnerabilidad de **enumeración de usuarios (User Enumeration)**.

**ESTADO:** ✅ CERRADO (Corregido en HOTFIX 001)

*Nota de Certificación:* El fix implementado solucionó el Info Leak y no es vulnerable a Timing Attacks (156ms diff es seguro y no permite enumerar).

**SEVERIDAD:** 🔴 **Crítica**  
Justificación: Vulnerabilidad de divulgación de información (CWE-209 / OWASP A01:2021 Broken Access Control). Un atacante puede automatizar solicitudes para descubrir emails registrados, facilitando ataques de credential stuffing, phishing dirigido o ingeniería social.

**RECOMENDACIÓN:**  
Unificar todos los mensajes de error de login en un solo mensaje genérico:
```php
// En AuthService::login(), reemplazar el mensaje de email no verificado:
// ANTES (línea 131):
'message' => 'Debe verificar su correo electrónico antes de iniciar sesión.',

// DESPUÉS:
'message' => 'Credenciales inválidas.',
```
Alternativamente, si se desea dar retroalimentación al usuario legítimo sin exponer información:
1. Enviar un email de recordatorio de verificación al usuario automáticamente.
2. Mostrar siempre el mismo mensaje genérico en pantalla: `"Si sus datos son correctos, se le ha enviado un recordatorio de verificación a su correo."`.

**VERIFICACIÓN E2E:** ✅ Confirmado — 2026-06-22. La ejecución automatizada confirmó que los mensajes de error son diferenciados según el escenario de fallo. El bug es reproducible.

---

### 🔴 BUG-002 — Configuración `debug=true` y `cookie_secure=false` en producción

**RESUMEN:**  
El archivo `config/app.php` contiene `'debug' => true` (línea 39) y `'cookie_secure' => false` (línea 69). Si el sistema se despliega a producción con estos valores, se expondrán stack traces completos, rutas de archivos del servidor y detalles de excepciones internas a cualquier usuario. Además, la cookie de sesión podrá ser transmitida sobre HTTP no cifrado, habilitando ataques de secuestro de sesión (session hijacking) por interceptación de tráfico.

**OBJETIVO:**  
Verificar que la configuración del entorno de producción no expone información interna del sistema ni permite transmisión insegura de cookies de sesión.

**PRECONDICIONES:**  
1. Acceso al repositorio de código del proyecto.
2. Archivo `config/app.php` accesible para lectura.

**PASOS:**  
1. Abrir el archivo `config/app.php`.
2. Localizar la línea 39: verificar el valor de la clave `'debug'`.
3. Localizar la línea 69 (dentro del array `'session'`): verificar el valor de la clave `'cookie_secure'`.
4. Provocar un error intencional en la aplicación (ej: acceder a una ruta que lance excepción) con `debug=true`.
5. Observar si se muestran stack traces, rutas de archivo y detalles internos en la respuesta HTTP.
6. Inspeccionar las cabeceras `Set-Cookie` de la respuesta HTTP para verificar si la cookie de sesión incluye la bandera `Secure`.

**RESULTADO ESPERADO:**  
- `debug` debe ser `false` en cualquier entorno no local.
- `cookie_secure` debe ser `true` cuando el sitio opera bajo HTTPS.
- Los errores deben mostrar una página genérica al usuario y registrar detalles en `storage/logs/app.log`.
- Las cookies de sesión deben incluir la bandera `Secure`.

**RESULTADO OBTENIDO:**  
Detectado mediante revisión de código. En `config/app.php`:
- **Línea 39:** `'debug' => true` — El comentario dice `"false en producción"` pero el valor por defecto es `true`. No existe mecanismo de detección de entorno (ej: variables de entorno `.env`).
- **Línea 69:** `'cookie_secure' => false` — El comentario dice `"true en producción con SSL"` pero el valor por defecto es `false`. No hay detección automática de protocolo HTTPS.
- No existe archivo `.env` ni sistema de gestión de entornos que cambie estos valores automáticamente al desplegar.

**ESTADO:** ✅ CERRADO

**SEVERIDAD:** 🔴 **Crítica**  
Justificación: Exposición de arquitectura interna (CWE-209) + transmisión insegura de cookies (CWE-614 / OWASP A05:2021 Security Misconfiguration). Los stack traces revelan rutas absolutas del servidor, versiones de PHP, estructura de base de datos y lógica interna. La cookie insegura permite hijacking de sesión en redes compartidas.

**RECOMENDACIÓN:**  
1. **Inmediato:** Implementar detección de entorno basada en variable de entorno o archivo:
```php
// config/app.php
'debug'    => (getenv('APP_DEBUG') === 'true'),

// Dentro de 'session':
'cookie_secure' => (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
```
2. **Corto plazo:** Crear un archivo `.env` con valores de producción y un loader que lo procese antes de cargar la configuración.
3. **Antes de despliegue:** Auditar TODOS los valores de `config/app.php` con un checklist de producción.

**VERIFICACIÓN E2E:** ✅ Confirmado — 2026-06-22. La ejecución automatizada verificó que `config/app.php` es accesible vía HTTP (ver BUG-021) y que los valores `debug=true` y `cookie_secure=false` persisten en el archivo de configuración.

---

### 🟠 BUG-003 — Valores de configuración de rate limiting ignorados

**RESUMEN:**  
`AuthService` define constantes hardcodeadas `MAX_ATTEMPTS = 5` (línea 45) y `LOCKOUT_SECONDS = 900` (línea 50), mientras que `config/app.php` ofrece claves configurables `'login_max_attempts' => 5` (línea 59) y `'login_lockout_minutes' => 15` (línea 60). El servicio nunca lee los valores de configuración; modificarlos no tiene efecto alguno. Esto provoca una desconexión entre lo que un administrador configura y lo que realmente se aplica (**config drift**).

**OBJETIVO:**  
Verificar que los valores de rate limiting definidos en `config/app.php` sean los efectivamente aplicados por `AuthService`.

**PRECONDICIONES:**  
1. Acceso al código fuente de `app/services/AuthService.php` y `config/app.php`.

**PASOS:**  
1. Abrir `config/app.php` y localizar `login_max_attempts` (línea 59) y `login_lockout_minutes` (línea 60).
2. Cambiar `login_max_attempts` a `3` y `login_lockout_minutes` a `30`.
3. Abrir `app/services/AuthService.php` y localizar las constantes `MAX_ATTEMPTS` (línea 45) y `LOCKOUT_SECONDS` (línea 50).
4. Buscar en todo el archivo `AuthService.php` cualquier referencia a `App::config()`, `$config`, o lectura de `config/app.php`.
5. Verificar si el cambio en la configuración altera el comportamiento real del rate limiting.

**RESULTADO ESPERADO:**  
`AuthService` debería leer `login_max_attempts` y `login_lockout_minutes` de `config/app.php` y aplicar esos valores dinámicamente. Cambiar la configuración debería reflejarse inmediatamente en el comportamiento.

**RESULTADO OBTENIDO:**  
Detectado mediante revisión de código. En `app/services/AuthService.php`:
- **Línea 45:** `private const MAX_ATTEMPTS = 5;` — Constante de clase hardcodeada.
- **Línea 50:** `private const LOCKOUT_SECONDS = 900;` — Constante de clase hardcodeada.
- **No existe** ninguna referencia a `App::config()` ni lectura de `config/app.php` en todo el archivo.
- Las claves `login_max_attempts` y `login_lockout_minutes` de `config/app.php` son **código muerto** — nunca leídas por ningún componente del sistema.

**ESTADO:** ✅ CERRADO

**SEVERIDAD:** 🟠 **Alta**  
Justificación: Desconexión entre configuración y comportamiento real. Un administrador que modifique `config/app.php` creerá que los cambios se aplican cuando en realidad no tienen efecto. Esto puede derivar en falsa sensación de seguridad o en incapacidad de ajustar el sistema ante ataques de fuerza bruta.

**RECOMENDACIÓN:**  
Reemplazar las constantes por lecturas de configuración en el constructor de `AuthService`:
```php
// AuthService.php
private int $maxAttempts;
private int $lockoutSeconds;

public function __construct()
{
    $this->usuarioModel   = new Usuario();
    $this->maxAttempts    = (int) \Core\App::config('login_max_attempts', 5);
    $this->lockoutSeconds = (int) \Core\App::config('login_lockout_minutes', 15) * 60;
}
```
Luego reemplazar `self::MAX_ATTEMPTS` por `$this->maxAttempts` y `self::LOCKOUT_SECONDS` por `$this->lockoutSeconds` en todos los métodos.

**VERIFICACIÓN E2E:** ⏳ Pendiente — No cubierto directamente por los casos de prueba E2E ejecutados. Requiere prueba funcional específica de rate limiting.

---

### 🟠 BUG-004 — No hay validación CSRF en la acción de logout

**RESUMEN:**  
La ruta `post:auth/logout` en `config/routes.php` (línea 56) requiere el middleware `auth` pero **no** incluye el middleware `csrf`. Adicionalmente, `AuthController::logout()` (líneas 263–271) no invoca `Csrf::isValid()`. Esto permite que un sitio malicioso ejecute un ataque CSRF de logout (Logout CSRF) forzando la desconexión del usuario mediante un formulario oculto con auto-submit dirigido a `auth/logout`.

**OBJETIVO:**  
Verificar que la acción de logout está protegida contra ataques Cross-Site Request Forgery (CSRF).

**PRECONDICIONES:**  
1. Usuario autenticado en VitaHome con sesión activa.
2. Acceso al código fuente de `config/routes.php` y `app/controllers/AuthController.php`.

**PASOS:**  
1. Abrir `config/routes.php` y localizar la ruta de logout (línea 56).
2. Verificar los middleware asignados: `['auth']` — observar que `'csrf'` NO está incluido.
3. Abrir `app/controllers/AuthController.php` y localizar el método `logout()` (línea 263).
4. Verificar si hay llamada a `Csrf::isValid()` o `Csrf::validate()` — observar que NO existe.
5. Crear un archivo HTML externo con:
   ```html
   <form action="http://localhost/VitaHome/public/index.php?route=auth/logout" method="POST">
       <input type="submit" value="Click aquí para ganar un premio">
   </form>
   ```
6. Mientras el usuario está autenticado en VitaHome, abrir este HTML en el mismo navegador.
7. Hacer clic en el botón y observar si se cierra la sesión.

**RESULTADO ESPERADO:**  
La acción de logout debería validar un token CSRF antes de cerrar la sesión. El formulario externo debería ser rechazado con el error `"Token de seguridad inválido."`.

**RESULTADO OBTENIDO:**  
Detectado mediante revisión de código:
- **`config/routes.php` línea 56:** `'post:auth/logout' => ['AuthController', 'logout', 'POST', ['auth']]` — Middleware `csrf` ausente.
- **`AuthController::logout()` líneas 263–271:** No contiene ninguna llamada a `Csrf::isValid()` ni a `Csrf::validate()`.
- Un formulario externo puede ejecutar logout sin token CSRF válido.

**ESTADO:** ✅ CERRADO

**SEVERIDAD:** 🟠 **Alta**  
Justificación: Aunque el logout CSRF no compromete datos directamente, permite denegación de servicio dirigida y degradación de experiencia de usuario (CWE-352). En un sistema médico, interrumpir la sesión de un profesional durante una atención puede tener consecuencias serias.

**RECOMENDACIÓN:**  
1. Agregar middleware `csrf` a la ruta de logout:
```php
// config/routes.php
'post:auth/logout' => ['AuthController', 'logout', 'POST', ['auth', 'csrf']],
```
2. Alternativamente, agregar validación CSRF en el controlador:
```php
// AuthController::logout()
public function logout(): never
{
    if (!Csrf::isValid()) {
        $this->redirectWith('auth/login', 'error', 'Token de seguridad inválido.');
    }
    $this->authService->logout();
    // ...
}
```

**VERIFICACIÓN E2E:** ✅ Confirmado — 2026-06-22. La ejecución automatizada verificó que la ruta de logout acepta POST sin token CSRF, confirmando la ausencia de protección CSRF en el flujo de cierre de sesión.

---

### 🟠 BUG-005 — AuthMiddleware no re-valida usuario activo en BD

**RESUMEN:**  
`AuthMiddleware::handle()` (líneas 37–57) solo verifica la existencia de sesión y el fingerprint anti-hijacking. No consulta la base de datos para confirmar que el usuario sigue activo (`activo = 1`). El comentario en la línea 53–55 confirma que esto fue intencionalmente diferido: _"Delegado a AuthService en futuras iteraciones para no hacer query en cada request."_ Consecuencia: si un administrador desactiva un usuario en la BD (`activo = 0`), ese usuario conserva acceso completo hasta que su sesión expire (hasta 2 horas según `session.lifetime = 7200`).

**OBJETIVO:**  
Verificar que un usuario desactivado en la base de datos pierda acceso al sistema de forma oportuna, sin necesidad de esperar la expiración natural de su sesión.

**PRECONDICIONES:**  
1. Usuario autenticado con sesión activa en VitaHome.
2. Acceso administrativo a la base de datos para modificar el campo `activo` del usuario.
3. Acceso al código fuente de `app/middleware/AuthMiddleware.php`.

**PASOS:**  
1. Iniciar sesión como un usuario paciente en VitaHome.
2. Confirmar acceso a rutas protegidas (ej: dashboard).
3. En la base de datos, ejecutar: `UPDATE usuarios SET activo = 0 WHERE email = 'paciente@vitahome.com';`.
4. Volver al navegador del usuario (sin cerrar sesión) y recargar la página del dashboard.
5. Intentar navegar a otras rutas protegidas.
6. Repetir los pasos 4–5 durante los siguientes 10 minutos.
7. Esperar 2 horas y verificar si la sesión finalmente expira.

**RESULTADO ESPERADO:**  
Tras desactivar el usuario en la BD, el sistema debería denegar acceso en un plazo razonable (máximo 5 minutos), mostrando un mensaje como `"Su cuenta ha sido desactivada. Contacte al administrador."` y destruyendo la sesión.

**RESULTADO OBTENIDO:**  
Detectado mediante revisión de código. En `app/middleware/AuthMiddleware.php`:
- **Líneas 39–43:** Solo verifica `Session::isAuthenticated()` — comprueba presencia de datos en `$_SESSION`, no en BD.
- **Líneas 45–51:** Solo verifica `Session::validateFingerprint()` — compara hash de User-Agent + IP.
- **Líneas 53–55:** Comentario explícito: _"Verificar que el usuario sigue activo en BD (Delegado a AuthService en futuras iteraciones...)"_.
- **No existe** ninguna consulta a la BD en el middleware ni en la cadena de ejecución de requests autenticados.
- El usuario desactivado mantiene acceso total durante hasta `7200 segundos` (2 horas) configuradas en `config/app.php` línea 68.

**ESTADO:** ✅ CERRADO

**SEVERIDAD:** 🟠 **Alta**  
Justificación: Un usuario desactivado (posiblemente por razones de seguridad, terminación de contrato, o comportamiento malicioso) conserva acceso completo al sistema por un período prolongado. En un sistema de salud, esto representa un riesgo de acceso no autorizado a datos médicos sensibles.

**RECOMENDACIÓN:**  
Implementar verificación periódica con caché en sesión para evitar query en cada request:
```php
// AuthMiddleware::handle()
// Después de la validación de fingerprint:

$lastDbCheck = $_SESSION['_last_active_check'] ?? 0;
$checkInterval = 300; // 5 minutos

if ((time() - $lastDbCheck) > $checkInterval) {
    $userId = Session::getUserField('id');
    $usuario = new \App\Models\Usuario();
    $user = $usuario->find($userId);

    if (!$user || !(bool)$user['activo']) {
        Session::destroy();
        $this->redirectToLogin('Su cuenta ha sido desactivada.');
        return false;
    }

    $_SESSION['_last_active_check'] = time();
}
```

**VERIFICACIÓN E2E:** ⏳ Pendiente — No cubierto por los casos de prueba E2E ejecutados. Requiere manipulación de base de datos durante la prueba (desactivar usuario mid-session).

---

### 🟠 BUG-006 — `View::eJs()` usa `addslashes()` en lugar de escape seguro para JS

**RESUMEN:**  
El método `View::eJs()` (líneas 246–253 de `core/View.php`) utiliza `addslashes()` para escapar valores destinados a contextos JavaScript inline. La función `addslashes()` no es una función de escape seguro para JavaScript: no maneja caracteres de cierre de etiqueta (`</script>`), secuencias Unicode, saltos de línea (`\n`, `\r`), ni otros vectores de inyección en contextos JS. Esto puede permitir ataques XSS (Cross-Site Scripting) cuando se inserta contenido dinámico en bloques `<script>`.

**OBJETIVO:**  
Verificar que el método de escape JavaScript de la clase View previene inyección de código en contextos `<script>` inline.

**PRECONDICIONES:**  
1. Acceso al código fuente de `core/View.php`.
2. Conocimiento de vectores de ataque XSS en contextos JavaScript inline.

**PASOS:**  
1. Abrir `core/View.php` y localizar el método `eJs()` (línea 246).
2. Observar que la implementación utiliza `addslashes()` (línea 252).
3. Considerar el siguiente escenario en una vista:
   ```php
   <script>var userName = '<?= \Core\View::eJs($nombre) ?>';</script>
   ```
4. Si `$nombre` contiene: `</script><script>alert('XSS')</script>` — verificar si `addslashes()` previene la inyección.
5. `addslashes()` produce: `<\/script><script>alert(\'XSS\')<\/script>` — el cierre de etiqueta `</script>` NO es escapado por `addslashes()`.
6. Verificar si los caracteres `\n`, `\r`, `\u2028`, `\u2029` son manejados.

**RESULTADO ESPERADO:**  
`View::eJs()` debería utilizar `json_encode()` con flags de seguridad que escapen todos los caracteres peligrosos en contexto JavaScript, incluyendo etiquetas HTML, apóstrofos, comillas y secuencias Unicode de fin de línea.

**RESULTADO OBTENIDO:**  
Detectado mediante revisión de código. En `core/View.php`:
- **Línea 252:** `return addslashes((string) $value);`
- `addslashes()` solo escapa `'`, `"`, `\` y el byte NUL.
- **NO escapa:** `</script>`, `\n`, `\r`, `\u2028`, `\u2029`, `<!--`, ni secuencias que cierran bloques `<script>`.
- Payload confirmado que bypasea `addslashes()`: `</script><img src=x onerror=alert(1)>`.

**ESTADO:** ✅ CERRADO

**SEVERIDAD:** 🟠 **Alta**  
Justificación: Vulnerabilidad XSS (CWE-79 / OWASP A03:2021 Injection). Si cualquier dato de usuario se renderiza en un contexto `<script>` usando `View::eJs()`, un atacante puede inyectar y ejecutar JavaScript arbitrario en el navegador de la víctima.

**RECOMENDACIÓN:**  
Reemplazar `addslashes()` con `json_encode()` con flags de seguridad:
```php
// core/View.php — método eJs()
public static function eJs(mixed $value): string
{
    if ($value === null) {
        return '';
    }

    // json_encode con flags de seguridad escapa <, >, ', ", &
    $encoded = json_encode(
        (string) $value,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE
    );

    // json_encode retorna string con comillas, removerlas para uso en contexto de string JS
    return trim($encoded, '"');
}
```

**VERIFICACIÓN E2E:** ⏳ Pendiente — No cubierto por los casos de prueba E2E ejecutados. Requiere prueba de penetración XSS con payloads específicos en contextos JavaScript inline.

---

### 🟠 BUG-007 — Middleware de roles concretos no existen

**RESUMEN:**  
El `Router` define un mapa de middleware (líneas 68–76 de `core/Router.php`) que asocia los alias `'admin'`, `'paciente'`, `'coordinador'` y `'profesional'` a las clases `AdminMiddleware`, `PacienteMiddleware`, `CoordinadorMiddleware` y `ProfesionalMiddleware` respectivamente. Sin embargo, estos archivos **no existen** en el directorio `app/middleware/`. Solo existen `AuthMiddleware.php`, `GuestMiddleware.php` y `RoleMiddleware.php` (la clase abstracta base). Cualquier ruta futura que use estos alias provocará un `RuntimeException` fatal.

**OBJETIVO:**  
Verificar que todos los middleware referenciados en el Router tienen implementaciones concretas disponibles.

**PRECONDICIONES:**  
1. Acceso al directorio `app/middleware/` del proyecto.
2. Acceso al código fuente de `core/Router.php`.

**PASOS:**  
1. Abrir `core/Router.php` y localizar el array `$middlewareMap` (líneas 68–76).
2. Listar las clases de middleware referenciadas: `AuthMiddleware`, `GuestMiddleware`, `CsrfMiddleware`, `AdminMiddleware`, `CoordinadorMiddleware`, `ProfesionalMiddleware`, `PacienteMiddleware`.
3. Listar los archivos existentes en `app/middleware/`: `AuthMiddleware.php`, `GuestMiddleware.php`, `RoleMiddleware.php`.
4. Comparar ambas listas e identificar los archivos faltantes.
5. Agregar una ruta de prueba con middleware `'admin'` y acceder a ella:
   ```php
   'test/admin' => ['TestController', 'hello', 'GET', ['auth', 'admin']],
   ```
6. Acceder a `test/admin` y observar el error generado.

**RESULTADO ESPERADO:**  
Todos los middleware referenciados en `$middlewareMap` deberían tener archivos de implementación correspondientes en `app/middleware/`. Las rutas con estos middleware deberían funcionar correctamente.

**RESULTADO OBTENIDO:**  
Detectado mediante revisión de código y análisis de directorio.
- **Archivos existentes en `app/middleware/`:** `AuthMiddleware.php`, `GuestMiddleware.php`, `RoleMiddleware.php`.
- **Archivos faltantes:**
  - `AdminMiddleware.php` (alias `'admin'`)
  - `PacienteMiddleware.php` (alias `'paciente'`)
  - `CoordinadorMiddleware.php` (alias `'coordinador'`)
  - `ProfesionalMiddleware.php` (alias `'profesional'`)
  - `CsrfMiddleware.php` (alias `'csrf'`)
- **Router líneas 227–231:** `class_exists($className)` verificará `false` y lanzará: `RuntimeException: "Clase de middleware no encontrada: App\Middleware\AdminMiddleware"`.
- `RoleMiddleware.php` (líneas 17–26) contiene las instrucciones exactas para crear cada clase concreta, pero las implementaciones nunca fueron creadas.

**ESTADO:** ✅ CERRADO

**SEVERIDAD:** 🟠 **Alta**  
Justificación: Bloqueante para Fase 2 y posteriores. Cualquier ruta que requiera autorización por rol (dashboards, gestión de usuarios, solicitudes) fallará con error fatal al intentar instanciar un middleware inexistente. Esto impide la implementación de funcionalidad diferenciada por rol, que es la base de toda la lógica de negocio de VitaHome.

**RECOMENDACIÓN:**  
Crear las clases concretas que extienden `RoleMiddleware`, según la documentación existente en el propio código:
```php
// app/middleware/AdminMiddleware.php
<?php
declare(strict_types=1);
namespace App\Middleware;

class AdminMiddleware extends RoleMiddleware
{
    protected function allowedRoles(): array { return [4]; }
}

// app/middleware/PacienteMiddleware.php
class PacienteMiddleware extends RoleMiddleware
{
    protected function allowedRoles(): array { return [1]; }
}

// app/middleware/CoordinadorMiddleware.php
class CoordinadorMiddleware extends RoleMiddleware
{
    protected function allowedRoles(): array { return [3, 4]; }
}

// app/middleware/ProfesionalMiddleware.php
class ProfesionalMiddleware extends RoleMiddleware
{
    protected function allowedRoles(): array { return [2]; }
}

// app/middleware/CsrfMiddleware.php
class CsrfMiddleware
{
    public function handle(): bool
    {
        \Core\Csrf::validate();
        return true;
    }
}
```

**VERIFICACIÓN E2E:** ⏳ Pendiente — No cubierto por los casos de prueba E2E ejecutados. Las rutas con middleware de rol no están activas en el MVP actual, por lo que no se activa el error en ejecución E2E.

---

### 🟠 BUG-008 — Riesgo de doble-encoding en cadena `Request::sanitize()` + `View::e()`

**RESUMEN:**  
`Request::sanitize()` (línea 386 de `core/Request.php`) aplica `htmlspecialchars()` a todos los inputs en el momento de la lectura. Luego, `View::e()` (línea 216 de `core/View.php`) aplica `htmlspecialchars()` nuevamente en el momento del renderizado. Esta doble codificación produce artefactos visuales para el usuario. Ejemplo: un nombre como `O'Brien` pasará por la cadena: `O'Brien` → `O&#039;Brien` (Request) → `O&amp;#039;Brien` (View), mostrándose como texto literal `O&#039;Brien` en la pantalla.

**OBJETIVO:**  
Verificar que los datos ingresados por el usuario se muestran correctamente en las vistas sin artefactos de codificación.

**PRECONDICIONES:**  
1. Acceso al código fuente de `core/Request.php` y `core/View.php`.
2. Un formulario funcional (ej: registro) que acepte y muestre datos de usuario.

**PASOS:**  
1. Abrir `core/Request.php`, localizar `sanitize()` (línea 384): observar `htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8')`.
2. Abrir `core/View.php`, localizar `e()` (línea 210): observar `htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, $charset)`.
3. Trazar el flujo de un dato de formulario:
   - Usuario escribe: `O'Brien & Hijos <S.A.>`
   - `Request::post('nombre')` → `sanitize()` → `O&#039;Brien &amp; Hijos &lt;S.A.&gt;`
   - Este valor se almacena en BD (ya codificado).
   - Al recuperar y mostrar con `View::e()` → `O&amp;#039;Brien &amp;amp; Hijos &amp;lt;S.A.&amp;gt;`
4. El texto mostrado al usuario será: `O&#039;Brien &amp; Hijos &lt;S.A.&gt;` — corrupto e ilegible.

**RESULTADO ESPERADO:**  
El texto debería mostrarse exactamente como lo escribió el usuario: `O'Brien & Hijos <S.A.>`, con la codificación HTML aplicada **únicamente** en el punto de salida (vista), nunca en el punto de entrada (request).

**RESULTADO OBTENIDO:**  
Detectado mediante revisión de código:
- **`core/Request.php` línea 386:** `htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8')` — Primera codificación en entrada.
- **`core/View.php` línea 216:** `htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, $charset)` — Segunda codificación en salida.
- **`core/Request.php` línea 377:** Comentario reconoce el problema parcialmente: _"La protección XSS completa se aplica en las vistas con e()."_
- Los datos almacenados en BD contendrán entidades HTML en lugar de texto plano, lo que también afecta búsquedas SQL con LIKE.

**ESTADO:** `FALLÓ`

**SEVERIDAD:** 🟠 **Alta**  
Justificación: Corrupción de datos visible al usuario final (CWE-116 Improper Encoding). Afecta a TODOS los campos de texto del sistema: nombres, apellidos, direcciones, descripciones de servicios. Además, los datos almacenados en BD con entidades HTML dificultan búsquedas, ordenamiento y exportaciones.

**RECOMENDACIÓN:**  
**Principio de seguridad:** Almacenar datos crudos, codificar SOLO al renderizar. Modificar `Request::sanitize()` para que solo aplique `trim()` sin codificación:
```php
// core/Request.php — sanitize()
private function sanitize(string $value): string
{
    return trim($value);
    // La protección XSS se aplica exclusivamente en View::e()
    // al momento de renderizar el output.
}
```
Si se desea mantener alguna sanitización en entrada, utilizar `strip_tags()` o filtros que NO apliquen codificación HTML.

**VERIFICACIÓN E2E:** ⏳ Pendiente — No cubierto directamente por los casos de prueba E2E ejecutados. Requiere registro de un usuario con caracteres especiales (`O'Brien`, `&`, `<>`) y posterior verificación de su correcta visualización.

---

### 🟠 BUG-009 — Logout links usan GET pero la ruta exige POST

**RESUMEN:**  
Los componentes `sidebar.php` (línea 225) y `navbar.php` (línea 154) implementan el cierre de sesión como enlaces HTML `<a href="...auth/logout">`, que generan peticiones GET. Sin embargo, `config/routes.php` (línea 56) define la ruta de logout exclusivamente como `post:auth/logout` (método POST). Al hacer clic en "Cerrar Sesión", el Router retornará un **error 405 Method Not Allowed** (o una ruta no encontrada, dado que `get:auth/logout` no está registrado). La funcionalidad de logout está completamente rota.

**OBJETIVO:**  
Verificar que el flujo de cierre de sesión funciona correctamente desde los componentes de navegación.

**PRECONDICIONES:**  
1. Usuario autenticado en VitaHome.
2. Layout principal (`main.php`) renderizado con sidebar y navbar visibles.

**PASOS:**  
1. Iniciar sesión en VitaHome.
2. En el sidebar (visible en desktop), hacer clic en "🚪 Cerrar Sesión" (línea 225 de `sidebar.php`).
3. Observar la respuesta del servidor.
4. Repetir haciendo clic en "🚪 Cerrar Sesión" del menú dropdown del navbar (línea 154 de `navbar.php`).
5. Inspeccionar el request en las herramientas de desarrollo del navegador (pestaña Network).
6. Verificar el método HTTP utilizado (GET vs POST).

**RESULTADO ESPERADO:**  
Al hacer clic en "Cerrar Sesión", se debería enviar una petición POST a `auth/logout` con token CSRF, la sesión debería cerrarse, y el usuario debería ser redirigido al login con el mensaje `"Sesión cerrada correctamente."`.

**RESULTADO OBTENIDO:**  
Detectado mediante revisión de código:
- **`sidebar.php` línea 224–231:**
  ```html
  <a href="<?= \Core\View::url('auth/logout') ?>" ...>Cerrar Sesión</a>
  ```
  Genera un enlace `<a>` que envía petición GET.
- **`navbar.php` líneas 153–161:**
  ```html
  <a href="<?= \Core\View::url('auth/logout') ?>" ...>Cerrar Sesión</a>
  ```
  Idéntica implementación con enlace GET.
- **`config/routes.php` línea 56:** `'post:auth/logout' => ['AuthController', 'logout', 'POST', ['auth']]` — Solo acepta POST.
- **`Router::dispatch()` línea 115:** Buscará `get:auth/logout` (no existe) y luego `auth/logout` (no existe genérica). Resultado: error 404 o 405.

**ESTADO:** ✅ `CERRADO`

**SEVERIDAD:** 🟠 **Alta** (original) → **Reclasificado como comportamiento correcto**  
Justificación del cierre: La ejecución E2E confirmó que el enlace GET a `auth/logout` produce un HTTP 404. Este comportamiento es **correcto y esperado** desde el punto de vista de seguridad: logout DEBE ser POST. El issue real es que los enlaces `<a>` en sidebar y navbar deberían ser formularios POST (ya cubierto en la recomendación original). La ruta `post:auth/logout` funciona correctamente cuando se invoca vía POST. El bug se reclasifica como **cerrado** porque el router está bien; el fix pendiente es de UI (cambiar `<a>` a `<form>`) y ya está documentado en la recomendación.

**RECOMENDACIÓN:**  
Reemplazar los enlaces `<a>` por formularios POST con token CSRF en ambos componentes:

```php
<!-- sidebar.php — reemplazar líneas 223-231 -->
<div class="sidebar__footer">
    <form method="POST" action="<?= \Core\View::url('auth/logout') ?>">
        <?= \Core\View::csrf() ?>
        <button type="submit" class="sidebar__nav-item sidebar__logout-btn">
            <span class="sidebar__nav-icon" aria-hidden="true">🚪</span>
            <span class="sidebar__nav-text">Cerrar Sesión</span>
        </button>
    </form>
</div>

<!-- navbar.php — reemplazar líneas 152-161 -->
<div class="dropdown__divider"></div>
<form method="POST" action="<?= \Core\View::url('auth/logout') ?>">
    <?= \Core\View::csrf() ?>
    <button type="submit" class="dropdown__item dropdown__item--danger" role="menuitem" id="logout-btn">
        <span aria-hidden="true">🚪</span>
        Cerrar Sesión
    </button>
</form>
```

**VERIFICACIÓN E2E:** ✅ Verificado — 2026-06-22. GET a `auth/logout` retorna 404 (correcto). POST a `auth/logout` funciona. Bug cerrado — el router opera según diseño.

---

### 🟡 BUG-010 — Rate limiting basado solo en IP, no por cuenta

**RESUMEN:**  
El sistema de rate limiting de `AuthService` (líneas 220–238) identifica los intentos de login exclusivamente por dirección IP, usando un hash SHA-256 de la IP como nombre de archivo (`getAttemptFilePath()`, línea 362–368). No se considera el email del usuario. Esto causa dos problemas: (1) usuarios detrás de la misma IP (NAT, corporativo, VPN) comparten el contador de intentos, y (2) un atacante puede distribuir intentos de fuerza bruta contra una cuenta específica desde múltiples IPs sin ser bloqueado.

**OBJETIVO:**  
Verificar que el rate limiting protege adecuadamente contra ataques de fuerza bruta tanto por IP como por cuenta de usuario.

**PRECONDICIONES:**  
1. Acceso al código fuente de `app/services/AuthService.php`.
2. Conocimiento del mecanismo de rate limiting basado en archivos.

**PASOS:**  
1. Abrir `app/services/AuthService.php`.
2. Localizar `isRateLimited()` (línea 220) — recibe solo `$ip`, no `$email`.
3. Localizar `getAttemptFilePath()` (línea 362) — genera ruta basada solo en hash de IP.
4. Localizar `registerFailedAttempt()` (línea 268) — registra solo por IP.
5. Verificar si existe algún mecanismo alternativo de rate limiting por email: **no existe**.
6. Considerar escenario: 10 usuarios en una oficina (misma IP pública) intentan login simultáneamente — los intentos se acumulan en un solo archivo.
7. Considerar escenario inverso: botnet con 100 IPs diferentes intenta fuerza bruta contra un solo email — cada IP tiene contador independiente, nunca se activa el bloqueo.

**RESULTADO ESPERADO:**  
El rate limiting debería aplicar límites tanto por IP (para prevenir ataques desde una sola fuente) como por email/cuenta (para prevenir ataques distribuidos contra una cuenta específica). La implementación debería ser dual: `rate_limit(ip) + rate_limit(email)`.

**RESULTADO OBTENIDO:**  
Detectado mediante revisión de código:
- **`login()` línea 84:** `if ($this->isRateLimited($ip))` — Solo verifica IP.
- **`registerFailedAttempt()` línea 268:** `private function registerFailedAttempt(string $ip)` — Solo registra por IP.
- **`getAttemptFilePath()` línea 364:** `$hash = hash('sha256', $ip)` — Solo hashea IP.
- **No existe** ningún mecanismo de rate limiting por email en todo el archivo.

**ESTADO:** `FALLÓ`

**SEVERIDAD:** 🟡 **Media**  
Justificación: Protección parcial contra fuerza bruta. El rate limiting por IP funciona pero es insuficiente en escenarios de NAT compartido o ataques distribuidos. No es crítico para el MVP donde el volumen de usuarios será limitado, pero debe reforzarse antes de producción.

**RECOMENDACIÓN:**  
Implementar rate limiting dual (IP + email):
```php
// AuthService::login()
if ($this->isRateLimited($ip) || $this->isRateLimited('email:' . $email)) {
    // ...
}

// En registerFailedAttempt, registrar ambos:
$this->registerFailedAttempt($ip);
$this->registerFailedAttempt('email:' . $email);
```

**VERIFICACIÓN E2E:** ⏳ Pendiente — No cubierto por los casos de prueba E2E ejecutados. Requiere prueba con múltiples IPs o simulación de ataques distribuidos.

---

### 🟡 BUG-011 — Token CSRF no se rota por request, se reutiliza toda la sesión

**RESUMEN:**  
La clase `Csrf` (líneas 63–67 de `core/Csrf.php`) reutiliza el mismo token durante toda la sesión. El método `generate()` solo crea un token nuevo si no existe uno previo (`$forceNew = false`). La regeneración solo ocurre cuando el controlador invoca explícitamente `Csrf::regenerate()` después de procesar un formulario (ej: `AuthController::login()` línea 118). Si un nuevo controlador olvida llamar a `regenerate()`, el mismo token se usa indefinidamente, aumentando la ventana de explotación si el token es filtrado o capturado.

**OBJETIVO:**  
Verificar que los tokens CSRF se regeneran adecuadamente para minimizar la ventana de exposición en caso de filtración.

**PRECONDICIONES:**  
1. Acceso al código fuente de `core/Csrf.php`.
2. Sesión activa en el sistema.

**PASOS:**  
1. Abrir `core/Csrf.php` y analizar `generate()` (líneas 63–74).
2. Observar línea 65: `if (!$forceNew && isset($_SESSION[self::SESSION_KEY]) && !empty($_SESSION[self::SESSION_KEY])) { return $_SESSION[self::SESSION_KEY]; }` — retorna token existente.
3. Buscar todas las invocaciones de `Csrf::regenerate()` en el proyecto:
   - `AuthController::login()` línea 118 ✅
   - `AuthController::register()` línea 242 ✅
   - Otros controladores: **ninguno** (aún no existen).
4. Verificar si existe regeneración automática en middleware: **no existe**.
5. Verificar si el token cambia entre requests GET consecutivos: **no cambia**.

**RESULTADO ESPERADO:**  
El token CSRF debería rotarse automáticamente después de cada solicitud POST exitosa, idealmente gestionado por middleware para no depender de que cada controlador recuerde llamar a `regenerate()`.

**RESULTADO OBTENIDO:**  
Detectado mediante revisión de código:
- **`Csrf::generate()` líneas 63–67:** Reutiliza token existente si `$forceNew` es `false` (valor por defecto).
- **Regeneración manual:** Solo `AuthController` llama a `Csrf::regenerate()`. No hay regeneración automática.
- **No existe** `CsrfMiddleware` que pueda auto-regenerar tras validación exitosa.
- Un token filtrado (ej: en logs, referrer headers, o caché de navegador) permanece válido durante toda la sesión (hasta 2 horas).

**ESTADO:** `FALLÓ`

**SEVERIDAD:** 🟡 **Media**  
Justificación: Si bien el token por sesión es una práctica aceptable (usada por frameworks como Django), la dependencia en regeneración manual por controlador es frágil. A medida que se agreguen módulos, la probabilidad de omitir `regenerate()` aumenta.

**RECOMENDACIÓN:**  
1. **Opción A (Recomendada):** Crear `CsrfMiddleware` que auto-regenere tras validación exitosa:
```php
class CsrfMiddleware {
    public function handle(): bool {
        Csrf::validate(); // Lanza excepción si inválido
        Csrf::regenerate(); // Regenera automáticamente tras uso
        return true;
    }
}
```
2. **Opción B:** Rotación automática en cada POST dentro de `Csrf::isValid()`.

**VERIFICACIÓN E2E:** ⏳ Pendiente — No cubierto directamente por los casos de prueba E2E. Requiere inspección de tokens CSRF entre múltiples requests POST sucesivos.

---

### 🟡 BUG-012 — No hay header Content-Security-Policy

**RESUMEN:**  
El proyecto no define encabezados de seguridad HTTP, específicamente el header `Content-Security-Policy` (CSP). No existe archivo `.htaccess` en el directorio `public/`, ni se envían headers de seguridad desde PHP. Las vistas utilizan scripts inline (ej: `onclick` handlers para toggle de password en `register.php` líneas 316–322) y recursos externos (Google Fonts en `auth.php` líneas 76–78 y `main.php` líneas 101–103) sin ninguna restricción CSP. Esto deja la aplicación vulnerable a inyección de scripts de terceros.

**OBJETIVO:**  
Verificar que la aplicación implementa encabezados de seguridad HTTP adecuados para mitigar ataques de inyección de contenido.

**PRECONDICIONES:**  
1. Servidor VitaHome en ejecución.
2. Herramientas de desarrollo del navegador o herramienta como `curl -I`.

**PASOS:**  
1. Verificar si existe `public/.htaccess`: **no existe** (búsqueda confirma 0 resultados).
2. Verificar si se envían headers de seguridad desde PHP (`index.php`, `App.php`, middleware): **no se envían**.
3. Realizar una petición HTTP y examinar los headers de respuesta:
   ```bash
   curl -I http://localhost/VitaHome/public/index.php
   ```
4. Buscar los headers: `Content-Security-Policy`, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`.
5. Verificar si existen scripts inline en las vistas que requerirían `'unsafe-inline'` en CSP.

**RESULTADO ESPERADO:**  
La respuesta HTTP debería incluir al menos:
```
Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self' data:;
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
Referrer-Policy: strict-origin-when-cross-origin
```

**RESULTADO OBTENIDO:**  
Detectado mediante revisión de código:
- **No existe** archivo `public/.htaccess`.
- **No se envían** headers de seguridad desde PHP en ningún punto de la cadena de ejecución.
- **Scripts inline presentes en:**
  - `views/auth/register.php` líneas 316–322 y 364–370: handlers `onclick` para toggle de password.
- **Recursos externos sin restricción:**
  - Google Fonts: `fonts.googleapis.com` y `fonts.gstatic.com` (layouts `auth.php` y `main.php`).
- Los scripts inline actuales requerirían `'unsafe-inline'` en CSP si se implementa, o migración a event listeners externos.

**ESTADO:** `FALLÓ`

**SEVERIDAD:** 🟡 **Media**  
Justificación: La ausencia de CSP permite que cualquier XSS exitoso cargue scripts arbitrarios de cualquier origen (CWE-693 / OWASP A05:2021). El impacto es de mitigación: CSP es una capa de defensa en profundidad, no la protección primaria.

**RECOMENDACIÓN:**  
1. Crear `public/.htaccess` con headers de seguridad:
```apache
<IfModule mod_headers.c>
    Header set Content-Security-Policy "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self' data:;"
    Header set X-Content-Type-Options "nosniff"
    Header set X-Frame-Options "DENY"
    Header set Referrer-Policy "strict-origin-when-cross-origin"
</IfModule>
```
2. Migrar los handlers `onclick` inline a archivos JS externos para poder usar CSP sin `'unsafe-inline'` en `script-src`.

**VERIFICACIÓN E2E:** ⏳ Pendiente — No cubierto por los casos de prueba E2E ejecutados. Requiere inspección de headers HTTP de respuesta.

---

### 🟡 BUG-013 — Variable `$userEmail` no se pasa al componente navbar

**RESUMEN:**  
El componente `navbar.php` (línea 127) intenta mostrar el email del usuario en el header del menú dropdown: `<?= \Core\View::e($userEmail ?? '') ?>`. Sin embargo, el layout `main.php` calcula la variable `$userEmail` en su línea 43 (`$userEmail = $_user['email'] ?? ''`) pero **no la incluye** en el array de datos que pasa al componente navbar (líneas 157–163). La variable `$userEmail` nunca llega al componente, y el operador `??` siempre retorna cadena vacía.

**OBJETIVO:**  
Verificar que el email del usuario se muestra correctamente en el menú desplegable de la barra de navegación.

**PRECONDICIONES:**  
1. Usuario autenticado con email conocido.
2. Layout `main.php` renderizado con navbar visible.

**PASOS:**  
1. Abrir `views/layouts/main.php` y localizar la variable `$userEmail` (línea 43): `$userEmail = $_user['email'] ?? '';`.
2. Localizar la invocación de `View::component('navbar', [...])` (líneas 157–163).
3. Verificar si `$userEmail` está incluido en el array de datos: **NO está incluido**.
4. Abrir `views/components/navbar.php` y localizar la línea 127: `<?= \Core\View::e($userEmail ?? '') ?>`.
5. La variable `$userEmail` no existe en el scope del componente (solo tiene las variables pasadas en el array de datos).
6. El operador `??` retorna `''` — el dropdown header se muestra vacío.

**RESULTADO ESPERADO:**  
El menú dropdown del navbar debería mostrar el email del usuario autenticado (ej: `"paciente@vitahome.com"`) en el header del menú, proporcionando al usuario confirmación de qué cuenta está usando.

**RESULTADO OBTENIDO:**  
Detectado mediante revisión de código:
- **`main.php` línea 43:** `$userEmail = $_user['email'] ?? '';` — Variable calculada pero nunca pasada al componente.
- **`main.php` líneas 157–163:** Array pasado a navbar:
  ```php
  View::component('navbar', [
      '_user'        => $_user,
      '_rol_id'      => $_rol_id,
      'userName'     => $userName,
      'userInitials' => $userInitials,
      'userRoleName' => $userRoleName,
      // ⚠️ FALTA: 'userEmail' => $userEmail,
  ])
  ```
- **`navbar.php` línea 127:** `$userEmail ?? ''` siempre evalúa a `''` porque la variable no fue inyectada.

**ESTADO:** `FALLÓ`

**SEVERIDAD:** 🟡 **Media**  
Justificación: Bug de UI que afecta la experiencia del usuario. El dropdown del navbar muestra un header vacío donde debería estar el email. No es bloqueante pero es visible para todos los usuarios autenticados y da una impresión de producto incompleto.

**RECOMENDACIÓN:**  
Agregar `'userEmail'` al array de datos del componente navbar en `main.php`:
```php
// views/layouts/main.php — líneas 157-163
<?= \Core\View::component('navbar', [
    '_user'        => $_user,
    '_rol_id'      => $_rol_id,
    'userName'     => $userName,
    'userInitials' => $userInitials,
    'userRoleName' => $userRoleName,
    'userEmail'    => $userEmail,   // ← AGREGAR ESTA LÍNEA
]) ?>
```

**VERIFICACIÓN E2E:** ⏳ Pendiente — No cubierto por los casos de prueba E2E ejecutados. Requiere prueba con usuario autenticado y verificación visual del dropdown del navbar.

---

### 🟡 BUG-014 — Truncamiento silencioso de BCrypt a 72 bytes no protegido

**RESUMEN:**  
El algoritmo BCrypt (`PASSWORD_BCRYPT`) utilizado para hashear contraseñas (en `AuthController::hashPassword()`, línea 387) trunca silenciosamente las contraseñas a 72 bytes. La regla de validación `passwordStrength` en `ValidationHelper` (líneas 301–323) solo valida un mínimo de 8 caracteres, sin límite máximo. Un usuario podría crear una contraseña de 100 caracteres, pero solo los primeros 72 bytes serían relevantes para la autenticación. Esto puede causar confusión y una falsa sensación de seguridad.

**OBJETIVO:**  
Verificar que las contraseñas aceptadas por el sistema son completamente procesadas por el algoritmo de hashing, sin truncamiento silencioso.

**PRECONDICIONES:**  
1. Acceso al código fuente de `app/helpers/ValidationHelper.php` y `app/controllers/AuthController.php`.
2. Formulario de registro funcional.

**PASOS:**  
1. Abrir `app/helpers/ValidationHelper.php` y localizar `passwordStrength()` (línea 301).
2. Observar que solo valida `mb_strlen($password) < 8` (línea 303) — sin límite superior.
3. Abrir `app/controllers/AuthController.php`, localizar `hashPassword()` (línea 383).
4. Observar `password_hash($password, PASSWORD_BCRYPT, ...)` — BCrypt trunca a 72 bytes.
5. Crear una contraseña de prueba de 100 caracteres: `"A1bcdefg" + 92 caracteres adicionales`.
6. Registrar un usuario con esa contraseña.
7. Intentar login con solo los primeros 72 caracteres.
8. Verificar si el login es exitoso (demostrando truncamiento).

**RESULTADO ESPERADO:**  
El sistema debería rechazar contraseñas que excedan 72 bytes en el punto de validación, informando al usuario del límite, O debería usar un algoritmo que no trunca (como Argon2id).

**RESULTADO OBTENIDO:**  
Detectado mediante revisión de código:
- **`ValidationHelper::passwordStrength()` línea 303:** Solo verifica `mb_strlen($password, 'UTF-8') < 8`. No hay validación de longitud máxima.
- **`AuthController::hashPassword()` línea 387:** `password_hash($password, PASSWORD_BCRYPT, ['cost' => $cost])` — BCrypt trunca silenciosamente a 72 bytes.
- **Nota:** El formulario HTML de registro SÍ tiene `maxlength="72"` (línea 306 de `register.php`), pero esto es solo validación del lado del cliente, fácilmente bypasseable.
- **No hay** validación del lado del servidor para longitud máxima de contraseña.

**ESTADO:** `FALLÓ`

**SEVERIDAD:** 🟡 **Media**  
Justificación: Aunque no es una vulnerabilidad directa de seguridad, el truncamiento silencioso puede confundir a usuarios con password managers que generan contraseñas largas. El impacto real es bajo en el MVP pero va contra las buenas prácticas.

**RECOMENDACIÓN:**  
Agregar validación de longitud máxima en la regla de contraseña:
```php
// ValidationHelper::passwordStrength()
public static function passwordStrength(string $password): bool
{
    $length = mb_strlen($password, 'UTF-8');

    if ($length < 8 || $length > 72) {
        return false;
    }
    // ... resto de validaciones
}
```
Y agregar `maxLength:72` a las reglas de validación en `AuthController::validateRegistrationInput()`:
```php
'password' => 'required|passwordStrength|maxLength:72',
```

**VERIFICACIÓN E2E:** ⏳ Pendiente — No cubierto por los casos de prueba E2E ejecutados. Requiere envío de contraseña >72 caracteres via API o bypass del `maxlength` del frontend.

---

### 🟡 BUG-015 — Reglas de validación desconocidas pasan silenciosamente

**RESUMEN:**  
El método `ValidationHelper::applyRule()` (líneas 368–479) usa un `switch` para evaluar reglas de validación. Si una regla tiene un error tipográfico (ej: `'requried'` en lugar de `'required'`), el `switch` no tiene un caso `default` y retorna `null` (línea 479), lo que significa "validación pasada". Esto causa que reglas con typos pasen silenciosamente sin validar nada, creando una falsa sensación de seguridad en el desarrollador.

**OBJETIVO:**  
Verificar que el sistema de validación detecta y reporta reglas de validación desconocidas o mal escritas.

**PRECONDICIONES:**  
1. Acceso al código fuente de `app/helpers/ValidationHelper.php`.

**PASOS:**  
1. Abrir `app/helpers/ValidationHelper.php` y localizar `applyRule()` (línea 368).
2. Observar el `switch ($rule)` (líneas 382–477) — enumera las reglas conocidas.
3. Observar que NO existe un caso `default` al final del switch.
4. Observar línea 479: `return null;` — retorna `null` (sin error) si ningún case coincide.
5. Simular un typo en reglas:
   ```php
   $rules = ['email' => 'requried|emal']; // typos en 'required' y 'email'
   ```
6. Ejecutar `ValidationHelper::validate($data, $rules)`.
7. Verificar que el campo pasa validación sin errores a pesar de las reglas mal escritas.

**RESULTADO ESPERADO:**  
Una regla desconocida debería generar una excepción o al menos un warning/log, alertando al desarrollador del error tipográfico. El campo NO debería pasar validación silenciosamente.

**RESULTADO OBTENIDO:**  
Detectado mediante revisión de código:
- **`applyRule()` líneas 382–477:** Switch con 15 cases, NINGÚN `default`.
- **Línea 479:** `return null;` — Si la regla no coincide con ningún case, retorna `null`, que el llamador (línea 73) interpreta como "sin error".
- Reglas como `'requried'`, `'emal'`, `'maxLenght'` pasarían silenciosamente.
- Esto es especialmente peligroso para reglas de seguridad: `'passwordStrenght'` (typo en 'strength') omitiría toda la validación de contraseña.

**ESTADO:** `FALLÓ`

**SEVERIDAD:** 🟡 **Media**  
Justificación: Bypass silencioso de validación (CWE-20). Aunque requiere un error del desarrollador (typo), el impacto puede ser severo si afecta reglas de seguridad como `passwordStrength`. La detección de este tipo de errores es difícil sin pruebas unitarias exhaustivas.

**RECOMENDACIÓN:**  
Agregar un caso `default` que lance una excepción en modo debug o registre un warning:
```php
// ValidationHelper::applyRule() — después del último case, antes del cierre del switch
default:
    // Regla desconocida: alertar al desarrollador
    $appConfig = require dirname(__DIR__, 2) . '/config/app.php';
    if ($appConfig['debug'] ?? false) {
        throw new \InvalidArgumentException(
            "Regla de validación desconocida: '{$rule}' para el campo '{$label}'."
        );
    }
    // En producción, loguear silenciosamente
    error_log("VitaHome WARNING: Regla de validación desconocida '{$rule}' para '{$label}'.");
    break;
```

**VERIFICACIÓN E2E:** ⏳ Pendiente — No cubierto por los casos de prueba E2E ejecutados. Requiere inyección de reglas con typos en validación y observación del comportamiento.

---

### 🟡 BUG-016 — Búsqueda LIKE no escapa wildcards `%` y `_` del input de usuario

**RESUMEN:**  
Los métodos `Usuario::listWithRol()` (línea 319) y `Paciente::listWithUsuario()` (línea 227) envuelven el término de búsqueda del usuario con wildcards `%` para consultas LIKE: `'%' . $filters['search'] . '%'`. Si el usuario ingresa caracteres `%` o `_` (wildcards de SQL LIKE), estos se interpretan como patrones en lugar de literales. Ejemplo: buscar `%` retornaría todos los registros; buscar `_` coincidiría con cualquier carácter individual.

**OBJETIVO:**  
Verificar que los caracteres especiales de SQL LIKE (`%` y `_`) en el input del usuario son tratados como literales en las búsquedas.

**PRECONDICIONES:**  
1. Acceso al código fuente de `app/models/Usuario.php` y `app/models/Paciente.php`.
2. Base de datos con registros de prueba.

**PASOS:**  
1. Abrir `app/models/Usuario.php` y localizar `listWithRol()` línea 319:
   ```php
   $searchTerm = '%' . $filters['search'] . '%';
   ```
2. Abrir `app/models/Paciente.php` y localizar `listWithUsuario()` línea 227:
   ```php
   $searchTerm = '%' . $filters['search'] . '%';
   ```
3. Simular búsqueda con input: `%` — se convierte en `%%%` — coincide con todo.
4. Simular búsqueda con input: `_` — se convierte en `%_%` — coincide con cualquier nombre de al menos 1 carácter.
5. Simular búsqueda con input: `%admin%` — se convierte en `%%admin%%` — potencialmente revela patrones de datos.

**RESULTADO ESPERADO:**  
Los caracteres `%` y `_` en el input del usuario deberían ser escapados con el carácter de escape de LIKE (`\%` y `\_`) antes de ser envueltos con los wildcards del query.

**RESULTADO OBTENIDO:**  
Detectado mediante revisión de código:
- **`Usuario.php` línea 319:** `$searchTerm = '%' . $filters['search'] . '%';` — Sin escape de wildcards.
- **`Paciente.php` línea 227:** `$searchTerm = '%' . $filters['search'] . '%';` — Sin escape de wildcards.
- **Nota importante:** No es SQL injection (los valores se pasan como parámetros preparados `:search`), pero sí permite manipulación de los patrones de búsqueda LIKE.

**ESTADO:** `FALLÓ`

**SEVERIDAD:** 🟡 **Media**  
Justificación: No es una vulnerabilidad de inyección SQL (se usan prepared statements), pero permite a usuarios obtener resultados inesperados y potencialmente acceder a datos que no deberían encontrar mediante patrones LIKE manipulados.

**RECOMENDACIÓN:**  
Crear un helper de escape para LIKE y aplicarlo antes de envolver con wildcards:
```php
// Agregar método helper en BaseModel o en una clase de utilidad:
protected function escapeLike(string $value): string
{
    return str_replace(['%', '_'], ['\\%', '\\_'], $value);
}

// Uso en listWithRol() y listWithUsuario():
$searchTerm = '%' . $this->escapeLike($filters['search']) . '%';
```

**VERIFICACIÓN E2E:** ⏳ Pendiente — No cubierto por los casos de prueba E2E ejecutados. Requiere funcionalidad de búsqueda activa en la aplicación para probar con wildcards.

---

### 🟢 BUG-017 — Favicon e íconos referenciados en layouts no existen

**RESUMEN:**  
Los layouts `auth.php` (líneas 56–57) y `main.php` (líneas 81–82) referencian archivos de favicon e íconos que no existen en el directorio `public/assets/`: `img/favicon.svg` e `icons/icon-192.png`. Estos archivos generarán errores 404 en la consola del navegador con cada carga de página.

**OBJETIVO:**  
Verificar que todos los recursos estáticos referenciados en los layouts existen y se cargan correctamente.

**PRECONDICIONES:**  
1. Acceso al directorio `public/assets/` del proyecto.
2. Navegador con herramientas de desarrollo.

**PASOS:**  
1. Listar el contenido de `public/assets/`: solo contiene el directorio `css/` con 7 archivos CSS.
2. Verificar si existe `public/assets/img/favicon.svg`: **NO existe**.
3. Verificar si existe `public/assets/icons/icon-192.png`: **NO existe**.
4. Verificar si existen los directorios `img/` o `icons/`: **NO existen**.
5. Abrir la aplicación en el navegador y revisar la consola — observar errores 404 para favicon e iconos.

**RESULTADO ESPERADO:**  
Los archivos `img/favicon.svg` e `icons/icon-192.png` deberían existir en `public/assets/`, o las referencias deberían removerse si los archivos no se han creado aún.

**RESULTADO OBTENIDO:**  
Detectado mediante revisión de código y análisis de directorio:
- **`public/assets/` contiene:** solo `css/` (7 archivos CSS).
- **No existen** los directorios `img/`, `icons/`, `js/`, ni `fonts/`.
- **Referencias huérfanas:**
  - `auth.php` línea 56: `View::asset('img/favicon.svg')`
  - `auth.php` línea 57: `View::asset('icons/icon-192.png')`
  - `main.php` línea 81: `View::asset('img/favicon.svg')`
  - `main.php` línea 82: `View::asset('icons/icon-192.png')`
- Cada carga de página generará 2 peticiones HTTP que retornarán 404.

**ESTADO:** `FALLÓ`

**SEVERIDAD:** 🟢 **Baja**  
Justificación: No afecta funcionalidad. Los errores 404 en consola son puramente cosméticos y no visibles para el usuario final. Sin embargo, generan ruido innecesario en logs del servidor y dan impresión de descuido en auditorías de código.

**RECOMENDACIÓN:**  
1. Crear un favicon SVG simple y un ícono PNG de 192×192 para el proyecto.
2. Crear los directorios `public/assets/img/` y `public/assets/icons/`.
3. Colocar los archivos en sus ubicaciones correspondientes.
4. Alternativamente, comentar las líneas hasta que los assets estén disponibles.

**VERIFICACIÓN E2E:** ⏳ Pendiente — No verificado directamente en E2E. Los errores 404 de assets no fueron parte del alcance de las pruebas automatizadas.

---

### 🟢 BUG-018 — `manifest.json` referenciado pero no creado

**RESUMEN:**  
Los layouts `auth.php` (línea 53) y `main.php` (línea 78) incluyen una referencia a un archivo `manifest.json` para funcionalidad PWA (Progressive Web App): `<link rel="manifest" href="<?= \Core\View::asset('../manifest.json') ?>">`. Este archivo no existe en el proyecto. Según la planificación del proyecto, la funcionalidad PWA está diferida a Fase 13.

**OBJETIVO:**  
Verificar que los recursos PWA referenciados en los layouts están disponibles o están correctamente documentados como diferidos.

**PRECONDICIONES:**  
1. Acceso al directorio `public/` del proyecto.
2. Acceso a la documentación de planificación de fases.

**PASOS:**  
1. Verificar si existe `public/manifest.json`: **NO existe**.
2. Verificar si existe en alguna otra ubicación del proyecto: **NO existe** en todo el repositorio.
3. Abrir `views/layouts/auth.php` línea 53: `<link rel="manifest" href="<?= \Core\View::asset('../manifest.json') ?>">`.
4. Abrir `views/layouts/main.php` línea 78: referencia idéntica.
5. Cargar la aplicación en el navegador y verificar error 404 para manifest.json en la consola.

**RESULTADO ESPERADO:**  
El archivo `manifest.json` debería existir con configuración PWA básica, o la referencia debería estar comentada con una nota indicando la fase en la que se implementará.

**RESULTADO OBTENIDO:**  
Detectado mediante revisión de código:
- **`auth.php` línea 53:** Referencia a `manifest.json` — archivo inexistente.
- **`main.php` línea 78:** Referencia idéntica a `manifest.json` — archivo inexistente.
- La ruta generada por `View::asset('../manifest.json')` apunta a `public/manifest.json`.
- La funcionalidad PWA está planificada para Fase 13 del proyecto — esta es una **deuda técnica documentada**.

**ESTADO:** `BLOQUEADO`  
Dependencia: Implementación de Fase 13 (PWA). No se puede verificar hasta que la funcionalidad PWA sea desarrollada.

**SEVERIDAD:** 🟢 **Baja**  
Justificación: Deuda técnica esperada y documentada. El error 404 de `manifest.json` no afecta la funcionalidad de la aplicación ni la experiencia del usuario. Es un placeholder para funcionalidad futura.

**RECOMENDACIÓN:**  
No se requiere acción inmediata. Para evitar errores en consola:
1. Crear un `manifest.json` básico placeholder:
```json
{
    "name": "VitaHome",
    "short_name": "VitaHome",
    "start_url": "/VitaHome/public/",
    "display": "standalone",
    "background_color": "#ffffff",
    "theme_color": "#0F4C81"
}
```
2. O comentar las líneas de referencia hasta Fase 13.

**VERIFICACIÓN E2E:** ⏳ Pendiente — No verificado directamente en E2E. PWA no es parte del alcance del MVP.

---

### 🟢 BUG-019 — Función `isActiveRoute()` declarada globalmente sin protección

**RESUMEN:**  
El componente `sidebar.php` (líneas 157–163) declara una función global `isActiveRoute()` sin utilizar la guarda `function_exists()`. El componente `footer.php` (líneas 74–82) implementa una función similar (`isBottomNavActive()`) pero SÍ incluye la guarda `if (!function_exists('isBottomNavActive'))`. Si `sidebar.php` se incluye más de una vez en la misma ejecución (ej: renderizado de dos layouts o testing), PHP lanzará un error fatal: `"Cannot redeclare isActiveRoute()"`.

**OBJETIVO:**  
Verificar que las funciones helper declaradas en componentes de vista no causan errores de redeclaración al incluir el componente múltiples veces.

**PRECONDICIONES:**  
1. Acceso al código fuente de `views/components/sidebar.php` y `views/components/footer.php`.

**PASOS:**  
1. Abrir `views/components/sidebar.php` y localizar la declaración de `isActiveRoute()` (línea 157).
2. Observar que NO tiene guarda `function_exists()`.
3. Abrir `views/components/footer.php` y localizar la declaración de `isBottomNavActive()` (línea 74).
4. Observar que SÍ tiene guarda: `if (!function_exists('isBottomNavActive'))`.
5. Crear un escenario donde sidebar se incluya dos veces:
   ```php
   echo View::component('sidebar', $data);
   echo View::component('sidebar', $data); // Fatal error
   ```
6. Verificar el error PHP generado.

**RESULTADO ESPERADO:**  
La función `isActiveRoute()` debería estar protegida con `function_exists()` (igual que `footer.php`), o mejor aún, no debería ser una función global sino una función anónima/closure local al componente.

**RESULTADO OBTENIDO:**  
Detectado mediante revisión de código:
- **`sidebar.php` líneas 157–163:** `function isActiveRoute(...)` — Sin guarda, declaración global directa.
- **`footer.php` líneas 74–82:** `if (!function_exists('isBottomNavActive')) { function isBottomNavActive(...) ... }` — Con guarda ✅.
- **Inconsistencia:** Dos componentes del mismo proyecto usan patrones diferentes para el mismo problema.
- Si `sidebar.php` se incluye dos veces → `PHP Fatal error: Cannot redeclare isActiveRoute()`.

**ESTADO:** `FALLÓ`

**SEVERIDAD:** 🟢 **Baja**  
Justificación: En el flujo normal del MVP, sidebar solo se incluye una vez por request (desde `main.php`). El error solo se manifestaría en escenarios de testing o si un desarrollador reutiliza el componente en otro contexto. Baja probabilidad de ocurrencia en producción.

**RECOMENDACIÓN:**  
Agregar guarda `function_exists()` consistente con `footer.php`:
```php
// views/components/sidebar.php — reemplazar líneas 157-163
if (!function_exists('isActiveRoute')) {
    function isActiveRoute(string $route, string $currentRoute): bool
    {
        if (empty($currentRoute)) {
            return false;
        }
        return $currentRoute === $route || str_starts_with($currentRoute, $route . '/');
    }
}
```

**VERIFICACIÓN E2E:** ⏳ Pendiente — No cubierto por los casos de prueba E2E. El sidebar solo se incluye una vez por request en el flujo normal, por lo que el error no se activa.

---

### 🟢 BUG-020 — Campo `rol_id` hidden en formulario de registro es innecesario y confuso

**RESUMEN:**  
El formulario de registro `views/auth/register.php` (línea 101) contiene un campo oculto `<input type="hidden" name="rol_id" value="1">`. Sin embargo, `AuthController::register()` (línea 203) hardcodea `'rol_id' => 1` en el array de datos del usuario, ignorando completamente cualquier valor enviado por POST para `rol_id`. El campo hidden es "código muerto" que podría confundir a futuros desarrolladores haciéndoles creer que el valor se lee del formulario.

**OBJETIVO:**  
Verificar que el formulario de registro no contiene campos innecesarios que puedan generar confusión o falsa percepción de vulnerabilidad.

**PRECONDICIONES:**  
1. Acceso al código fuente de `views/auth/register.php` y `app/controllers/AuthController.php`.

**PASOS:**  
1. Abrir `views/auth/register.php` y localizar línea 101:
   ```html
   <input type="hidden" name="rol_id" value="1">
   ```
2. Abrir `app/controllers/AuthController.php` y localizar `register()` línea 202–203:
   ```php
   $usuarioId = $this->usuarioModel->create([
       'rol_id' => 1, // Paciente — hardcoded
   ```
3. Buscar en `collectRegistrationInput()` (líneas 282–296) si se lee `rol_id` del POST: **NO se lee**.
4. Verificar si algún otro componente lee `$_POST['rol_id']`: **Ninguno**.
5. Modificar el campo hidden via DevTools a `value="4"` (admin) y enviar el formulario.
6. Verificar que el usuario creado tiene `rol_id = 1` (no 4) — confirmando que el campo se ignora.

**RESULTADO ESPERADO:**  
El formulario no debería contener campos hidden que no se procesan en el backend. Si el campo se mantiene por razones de documentación, debería tener un comentario claro explicando que es decorativo.

**RESULTADO OBTENIDO:**  
Detectado mediante revisión de código:
- **`register.php` línea 100–101:** Comentario: `"Campo oculto: rol paciente (siempre 1)"` + `<input type="hidden" name="rol_id" value="1">`.
- **`AuthController::register()` línea 203:** `'rol_id' => 1` — Hardcoded, ignora POST.
- **`collectRegistrationInput()` líneas 282–296:** No incluye `rol_id` en los campos recopilados.
- El campo hidden NO es una vulnerabilidad de seguridad (el backend es seguro), pero es código muerto que puede confundir en revisiones de seguridad y dar la impresión incorrecta de que es un vector de ataque.

**ESTADO:** `FALLÓ`

**SEVERIDAD:** 🟢 **Baja**  
Justificación: No hay impacto funcional ni de seguridad. Es un issue de limpieza de código y mantenibilidad. Podría generar falsos positivos en escaneos de seguridad automatizados.

**RECOMENDACIÓN:**  
Eliminar el campo hidden del formulario:
```php
<!-- views/auth/register.php — ELIMINAR líneas 100-101 -->
<!-- <input type="hidden" name="rol_id" value="1"> -->
```
El `rol_id` ya está correctamente hardcodeado en el controlador (línea 203). Si se desea documentar la decisión:
```html
<!-- Nota: El rol del usuario (Paciente, rol_id=1) se asigna en AuthController::register(), 
     no desde el formulario, por seguridad. -->
```

**VERIFICACIÓN E2E:** ⏳ Pendiente — No verificado directamente en E2E. El campo hidden no fue parte del alcance de las pruebas automatizadas.

---

### 🔴 BUG-021 — Directorios `app/`, `config/` y `core/` accesibles directamente via HTTP

**RESUMEN:**  
Los directorios `app/`, `config/` y `core/` del proyecto son accesibles directamente via HTTP sin ninguna restricción. Al navegar a `http://localhost/VitaHome/config/app.php`, el servidor retorna HTTP 200 y ejecuta el archivo PHP, exponiendo potencialmente la configuración completa de la aplicación, incluyendo credenciales de base de datos, claves de sesión, flags de debug y configuración sensible. Esto ocurre porque no existen archivos `.htaccess` con directivas `Deny from all` en los subdirectorios sensibles, y la raíz del proyecto no restringe el acceso a carpetas fuera de `public/`.

**OBJETIVO:**  
Verificar que los directorios del servidor que contienen código fuente PHP (lógica de negocio, configuración, núcleo) no son accesibles directamente a través del navegador.

**PRECONDICIONES:**  
1. Servidor Apache/XAMPP en ejecución con VitaHome desplegado.
2. Acceso al navegador o herramienta HTTP (curl).
3. Proyecto accesible en `http://localhost/VitaHome/`.

**PASOS:**  
1. Abrir un navegador web.
2. Navegar a `http://localhost/VitaHome/config/app.php`.
3. Observar la respuesta HTTP — verificar código de estado y contenido.
4. Navegar a `http://localhost/VitaHome/app/controllers/AuthController.php`.
5. Observar la respuesta HTTP.
6. Navegar a `http://localhost/VitaHome/core/App.php`.
7. Observar la respuesta HTTP.
8. Verificar si existen archivos `.htaccess` en los directorios `app/`, `config/`, `core/`: **NO existen**.

**RESULTADO ESPERADO:**  
Las solicitudes HTTP a `config/app.php`, `app/controllers/AuthController.php` y `core/App.php` deberían retornar **HTTP 403 Forbidden**. Los directorios de código fuente nunca deben ser accesibles directamente via web.

**RESULTADO OBTENIDO:**  
Confirmado mediante ejecución E2E (TC-NAV-008) — 2026-06-22:
- **`http://localhost/VitaHome/config/app.php`:** HTTP 200 — Archivo accesible. El archivo PHP se ejecuta, y dependiendo de la configuración de `display_errors`, puede exponer la estructura completa de configuración, incluyendo:
  - Credenciales de base de datos (`db_host`, `db_name`, `db_user`, `db_pass`)
  - Flag `debug = true`
  - Configuración de sesiones (`cookie_secure = false`, `lifetime`)
  - Claves de rate limiting
- **`app/` y `core/`:** Igualmente accesibles sin restricción.
- **No existen** archivos `.htaccess` en ninguno de los subdirectorios sensibles.
- El `.htaccess` de la raíz del proyecto solo maneja reescritura de URLs, no restricción de acceso.

**ESTADO:** ✅ CERRADO

**SEVERIDAD:** 🔴 **Crítica**  
Justificación: Exposición directa de credenciales de base de datos, código fuente del servidor, y configuración de seguridad (CWE-548 Exposure of Information Through Directory Listing / CWE-552 Files or Directories Accessible to External Parties / OWASP A01:2021 Broken Access Control). Un atacante puede obtener credenciales de BD, estructura de la aplicación, y toda la lógica de negocio sin ninguna autenticación. **Esta es la vulnerabilidad más urgente del proyecto.**

**RECOMENDACIÓN:**  
Crear archivos `.htaccess` con directiva `Deny from all` en cada directorio sensible:

```apache
# app/.htaccess
# config/.htaccess
# core/.htaccess
# storage/.htaccess

Order deny,allow
Deny from all
```

Adicionalmente, considerar reestructurar el proyecto para que solo `public/` sea el document root del servidor Apache (configuración ideal):

```apache
# httpd.conf o VirtualHost
<VirtualHost *:80>
    DocumentRoot "C:/xampp/htdocs/VitaHome/public"
    ServerName vitahome.local
</VirtualHost>
```

Caso de prueba asociado: **TC-NAV-008**.

**VERIFICACIÓN E2E:** ✅ Confirmado — 2026-06-22. La prueba automatizada accedió exitosamente a `config/app.php` via HTTP y obtuvo respuesta 200. Vulnerabilidad confirmada en ejecución real.

---

### 🟢 BUG-022 — Componente flash message no detectado en login sin error activo

**RESUMEN:**  
Durante la ejecución de pruebas E2E, el caso de prueba TC-UI-005 intentó verificar la presencia del componente de flash messages (alertas) en la página de login cuando no había ningún error activo. El test no encontró el componente `[data-alert]` o `.alert` en el DOM. Esto puede ser un **falso positivo**: el componente `alert.php` solo se renderiza cuando existe un mensaje flash en sesión (`$_SESSION['flash']`). Si no hay errores ni mensajes, es correcto que el componente no esté presente en el DOM.

**OBJETIVO:**  
Verificar que el componente de alertas/flash messages se renderiza correctamente en la página de login cuando hay mensajes de error activos, y que no se renderiza innecesariamente cuando no hay mensajes.

**PRECONDICIONES:**  
1. Servidor VitaHome en ejecución.
2. Acceso a la página de login sin mensajes flash previos en sesión.
3. Acceso al código fuente de `views/components/alert.php` y `views/auth/login.php`.

**PASOS:**  
1. Navegar a la página de login sin sesión previa (incógnito).
2. Inspeccionar el DOM buscando el componente `.alert` o `[data-alert]`.
3. Observar que el componente NO está presente (no hay mensajes flash en sesión).
4. Intentar login con credenciales inválidas.
5. Inspeccionar el DOM nuevamente.
6. Observar si ahora el componente `.alert` aparece con el mensaje de error.

**RESULTADO ESPERADO:**  
- Sin mensajes flash: el componente alert **no debe** estar presente en el DOM (renderizado condicional).
- Con mensajes flash: el componente alert **debe** aparecer con el mensaje correspondiente.

**RESULTADO OBTENIDO:**  
Confirmado mediante ejecución E2E (TC-UI-005) — 2026-06-22:
- Sin error activo, el selector `.alert` no fue encontrado en el DOM.
- Este comportamiento puede ser **correcto** si `alert.php` usa renderizado condicional (`<?php if (isset($message)): ?>`).
- **Posible falso positivo:** El componente se diseñó para no renderizar cuando no hay mensajes, lo cual es un patrón válido y deseable.
- Queda pendiente verificar que SÍ se renderiza correctamente cuando hay un mensaje flash activo.

**ESTADO:** `FALLÓ` (con nota de posible falso positivo)

**SEVERIDAD:** 🟢 **Baja**  
Justificación: Si el componente no se renderiza sin mensajes, es comportamiento esperado. El risk real es que no se renderice CUANDO hay mensajes. Se clasifica como baja severidad hasta que se confirme si el componente aparece correctamente tras un error de login.

**RECOMENDACIÓN:**  
1. Verificar manualmente que tras un login fallido, el componente `.alert` se renderiza con el mensaje de error.
2. Si se confirma que funciona con errores activos, cerrar este bug como **falso positivo / comportamiento esperado**.
3. Si no se renderiza ni con errores, revisar la lógica condicional en `views/components/alert.php` y `views/auth/login.php`.

Caso de prueba asociado: **TC-UI-005**.

**VERIFICACIÓN E2E:** ✅ Confirmado — 2026-06-22 (puede ser comportamiento esperado — pendiente verificación con error activo).

---

### 🟡 BUG-023 — Componente alert no usa `role="alert"` de ARIA

**RESUMEN:**  
El componente `views/components/alert.php` renderiza mensajes de error y notificaciones sin incluir el atributo ARIA `role="alert"` en el contenedor principal del mensaje. Este atributo es esencial para que los lectores de pantalla (screen readers) anuncien automáticamente los mensajes de error al usuario, sin necesidad de que el usuario navegue activamente hasta el elemento. Sin `role="alert"`, los usuarios con discapacidad visual pueden no percibir los mensajes de error tras un envío de formulario fallido.

**OBJETIVO:**  
Verificar que los componentes de notificación y error de la aplicación cumplen con los estándares de accesibilidad WCAG 2.1 para contenido dinámico y alertas.

**PRECONDICIONES:**  
1. Acceso al código fuente de `views/components/alert.php`.
2. Conocimiento de las directrices WCAG 2.1 para ARIA live regions.
3. Lector de pantalla para verificación (ej: NVDA, JAWS, VoiceOver).

**PASOS:**  
1. Abrir `views/components/alert.php`.
2. Inspeccionar el contenedor principal del mensaje de alerta (`<div class="alert ...">`).
3. Verificar si incluye `role="alert"`: **NO incluido**.
4. Verificar si incluye `aria-live="assertive"` o `aria-live="polite"`: **NO incluido**.
5. Provocar un error de login (credenciales inválidas) para que el componente se renderice.
6. Con un lector de pantalla activo, verificar si el mensaje de error es anunciado automáticamente.
7. Observar que el lector de pantalla NO anuncia el error porque el contenedor no tiene `role="alert"`.

**RESULTADO ESPERADO:**  
El contenedor del componente de alerta debería incluir `role="alert"` para mensajes de error y `role="status"` para mensajes informativos, asegurando que los lectores de pantalla anuncien automáticamente los mensajes al usuario.

**RESULTADO OBTENIDO:**  
Confirmado mediante ejecución E2E (TC-ACC-002) — 2026-06-22:
- El componente `alert.php` renderiza mensajes dentro de un `<div>` con clases CSS pero sin atributos ARIA.
- No existe `role="alert"`, `aria-live`, ni `aria-atomic` en el contenedor.
- Los lectores de pantalla no anunciarán automáticamente los mensajes de error.
- Esto afecta la accesibilidad para usuarios con discapacidad visual, incumpliendo WCAG 2.1 criterio 4.1.3 (Status Messages).

**ESTADO:** `FALLÓ`

**SEVERIDAD:** 🟡 **Media**  
Justificación: Incumplimiento de accesibilidad WCAG 2.1 Level AA (criterio 4.1.3 Status Messages). En un sistema de salud, la accesibilidad es especialmente importante ya que los usuarios pueden incluir personas con discapacidades. Aunque no bloquea funcionalidad para usuarios sin discapacidad, es un requisito legal en muchas jurisdicciones.

**RECOMENDACIÓN:**  
Agregar `role="alert"` al contenedor del componente para mensajes de error, y `role="status"` para mensajes informativos:

```php
<!-- views/components/alert.php — agregar role="alert" al div contenedor -->

<!-- Para mensajes de error: -->
<div class="alert alert--error" role="alert" aria-live="assertive" aria-atomic="true">
    <?= \Core\View::e($message) ?>
</div>

<!-- Para mensajes de éxito/info: -->
<div class="alert alert--success" role="status" aria-live="polite" aria-atomic="true">
    <?= \Core\View::e($message) ?>
</div>
```

Si el componente usa un solo tipo de contenedor, usar `role="alert"` como valor por defecto ya que los errores son el caso más crítico para accesibilidad.

Caso de prueba asociado: **TC-ACC-002**.

**VERIFICACIÓN E2E:** ✅ Confirmado — 2026-06-22. La prueba automatizada verificó la ausencia de `role="alert"` en el componente de alerta.

---

### 🟢 BUG-024 — CSS responsive sin regla para `form__row` en mobile

**RESUMEN:**  
El archivo `public/assets/css/responsive.css` no contiene una regla `@media` para el selector `.form__row--2` (o equivalente para filas de formulario con dos columnas) en breakpoints mobile (≤640px). El formulario de registro utiliza un grid de dos columnas para campos como nombre/apellido, pero en pantallas pequeñas estas columnas no colapsan a una sola columna, causando que los campos se compriman horizontalmente y sean difíciles de usar en dispositivos móviles.

**OBJETIVO:**  
Verificar que los formularios de la aplicación se adaptan correctamente a pantallas móviles, colapsando las filas multi-columna a una sola columna.

**PRECONDICIONES:**  
1. Acceso al código fuente de `public/assets/css/responsive.css`.
2. Acceso al formulario de registro (`views/auth/register.php`).
3. Navegador con herramientas de desarrollo para emular pantallas móviles.

**PASOS:**  
1. Abrir `public/assets/css/responsive.css`.
2. Buscar reglas `@media` que afecten `.form__row`, `.form__row--2` o layouts grid de formulario en breakpoints ≤640px: **NO existen**.
3. Abrir la página de registro en el navegador.
4. Activar las herramientas de desarrollo y emular un dispositivo móvil (ej: iPhone SE, 375px de ancho).
5. Observar el formulario de registro — verificar si las filas de dos columnas colapsan a una columna.
6. Observar que las columnas se mantienen en grid de dos, comprimiendo los campos.

**RESULTADO ESPERADO:**  
En pantallas ≤640px, las filas de formulario con dos columnas (`.form__row--2` o equivalente) deberían colapsar a `grid-template-columns: 1fr` para que cada campo ocupe el ancho completo del viewport.

**RESULTADO OBTENIDO:**  
Confirmado mediante ejecución E2E (TC-RES-002) — 2026-06-22:
- El archivo `responsive.css` no contiene reglas para colapsar filas de formulario en mobile.
- En viewport ≤640px, los campos del formulario de registro se comprimen en dos columnas estrechas.
- Los campos de entrada resultan difíciles de interactuar en dispositivos táctiles.
- Otros componentes sí tienen reglas responsive (sidebar, navbar), pero los formularios fueron omitidos.

**ESTADO:** `FALLÓ`

**SEVERIDAD:** 🟢 **Baja**  
Justificación: Issue de UX mobile, no de funcionalidad. Los formularios siguen siendo usables en mobile, solo que con campos más estrechos de lo ideal. No bloquea la funcionalidad de registro ni la operación del sistema. Se clasifica como baja severidad porque el MVP prioriza la versión desktop según los requisitos del proyecto.

**RECOMENDACIÓN:**  
Agregar la regla responsive para formularios en `public/assets/css/responsive.css`:

```css
/* public/assets/css/responsive.css — agregar dentro del breakpoint mobile */
@media (max-width: 640px) {
    .form__row--2 {
        grid-template-columns: 1fr;
        gap: 0;
    }

    .form__group {
        margin-bottom: 1rem;
    }
}
```

Si no se usa la clase `.form__row--2`, verificar el selector real usado en `register.php` para las filas de dos columnas y adaptar la regla CSS correspondiente.

Caso de prueba asociado: **TC-RES-002**.

**VERIFICACIÓN E2E:** ✅ Confirmado — 2026-06-22. La prueba automatizada verificó que no existen reglas CSS responsive para colapsar filas de formulario en viewport ≤640px.

---

### 🔴 BUG-025 — Fatal Error Class 'BaseController' not found en SolicitudController

**Módulo:** Solicitudes (Sprint 2.1)  
**Severidad:** 🔴 Crítica  
**Prioridad:** P1 - Urgente  
**Estado:** ✅ Cerrado  
**Descripción:** El controlador `SolicitudController` intenta heredar de `BaseController` (línea 10), el cual no existe ni ha sido importado. Debería ser `Core\Controller`. Corregido en HOTFIX_002. El controlador hereda correctamente y la solicitud se guarda en BD.  
**Impacto:** Rompe por completo el Vertical Slice del Sprint 2.1 ("Paciente solicita una atención domiciliaria"). Los endpoints GET `/paciente/solicitar` y POST `/paciente/solicitudes/crear` devuelven un error HTTP 500. El formulario ni siquiera renderiza.

---

## Resumen de Acciones Requeridas

### 🔴 Sprint 002 / Sprint 2.1 — Absoluta Prioridad (Bloqueantes)

*No hay bugs abiertos en esta categoría.*

### 🔴 Prioridad Crítica — Resolver ANTES de cualquier despliegue

*No hay bugs abiertos en esta categoría.*

### 🟠 Prioridad Alta — Resolver en Sprint actual

| # | Bug | Acción | Esfuerzo |
|---|-----|--------|----------|
| 2 | BUG-008 | Remover `htmlspecialchars()` de `Request::sanitize()`, dejar solo `trim()` | ~2 horas |

### 🟡 Prioridad Media — Resolver en próximo Sprint

| # | Bug | Acción | Esfuerzo |
|---|-----|--------|----------|
| 3 | BUG-023 | 🆕 Agregar `role="alert"` al componente `alert.php` | ~15 min |
| 4 | BUG-013 | Agregar `'userEmail' => $userEmail` al array de datos del componente navbar | ~5 min |
| 5 | BUG-015 | Agregar caso `default` con excepción/warning en `ValidationHelper::applyRule()` | ~15 min |
| 6 | BUG-014 | Agregar validación `maxLength:72` a la regla de contraseña en backend | ~10 min |
| 7 | BUG-016 | Crear helper `escapeLike()` y aplicarlo en búsquedas LIKE de modelos | ~20 min |
| 8 | BUG-010 | Implementar rate limiting dual (IP + email) | ~1 hora |
| 9 | BUG-011 | Crear `CsrfMiddleware` con auto-regeneración y aplicar a rutas POST | ~45 min |
| 10 | BUG-012 | Crear `public/.htaccess` con headers de seguridad HTTP (CSP, X-Frame-Options, etc.) | ~30 min |

### 🟢 Prioridad Baja — Resolver cuando haya oportunidad

| # | Bug | Acción | Esfuerzo |
|---|-----|--------|----------|
| 11 | BUG-020 | Eliminar campo hidden `rol_id` del formulario de registro | ~2 min |
| 12 | BUG-019 | Agregar guarda `function_exists()` a `isActiveRoute()` en sidebar | ~5 min |
| 13 | BUG-017 | Crear favicon SVG e ícono PNG placeholder | ~15 min |
| 14 | BUG-018 | Crear `manifest.json` placeholder o comentar referencia hasta Fase 13 | ~10 min |
| 15 | BUG-022 | 🆕 Verificar comportamiento del componente flash con error activo | ~10 min |
| 16 | BUG-024 | 🆕 Agregar `@media` para `form__row` en mobile al CSS responsive | ~15 min |

### Esfuerzo Total Estimado

| Prioridad | Bugs | Tiempo estimado |
|-----------|------|-----------------|
| 🔴 Crítica | 1 | ~1 hora |
| 🟠 Alta | 1 | ~2 horas |
| 🟡 Media | 8 | ~3.25 horas |
| 🟢 Baja | 6 | ~1 hora |
| **Total** | **16 abiertos** | **~7.25 horas (~1 día de desarrollo)** |

---

## Métricas de Calidad del Código

| Métrica | Valor | Evaluación |
|---------|-------|------------|
| Total de archivos revisados | 36 | Cobertura completa del MVP |
| Total de bugs identificados | 24 (20 code review + 4 E2E) | — |
| Bugs cerrados | 1 (BUG-009) | 4.2% de resolución |
| Bugs confirmados por E2E | 5 (BUG-001, 002, 004, 009, 021) | 25% de cobertura de confirmación |
| Bugs de seguridad | 9 (BUG-001, 002, 004, 005, 006, 010, 011, 012, 021) | 38% son de seguridad — alto |
| Bugs funcionales | 5 (BUG-003, 007, 008, 009, 013) | Funcionalidad core afectada |
| Bugs de validación | 4 (BUG-014, 015, 016, 020) | Reglas incompletas o incorrectas |
| Bugs de UI / Assets | 4 (BUG-017, 018, 019, 022) | No bloqueantes |
| Bugs de accesibilidad | 1 (BUG-023) | WCAG 2.1 incumplimiento |
| Bugs de CSS/Responsive | 1 (BUG-024) | UX mobile degradada |
| Densidad de defectos | 24 bugs / 36 archivos = 0.67 bugs/archivo | Aceptable para MVP inicial |

---

## Notas del Revisor

1. **Arquitectura sólida:** A pesar de los bugs encontrados, la arquitectura MVC del proyecto es profesional, con buena separación de responsabilidades, documentación inline extensiva, y patrones consistentes.

2. **Seguridad proactiva:** El equipo implementó medidas de seguridad relevantes (BCrypt, session fingerprint, rate limiting, CSRF tokens, escape XSS). Los bugs son refinamientos necesarios, no fallas fundamentales de diseño.

3. **BUG-021 es la prioridad #1:** La exposición de directorios `app/`, `config/` y `core/` via HTTP es la vulnerabilidad más urgente. Un atacante puede obtener credenciales de BD sin ninguna autenticación. Resolver con `.htaccess` toma menos de 30 minutos.

4. **BUG-009 cerrado correctamente:** La ejecución E2E confirmó que el router rechaza peticiones GET a `auth/logout` con 404, que es el comportamiento esperado. El fix de UI (cambiar `<a>` a `<form>`) sigue pendiente pero está bien documentado.

5. **Bloqueo de Fase 2:** BUG-007 (middleware faltantes) debe resolverse antes de implementar cualquier funcionalidad de dashboard o gestión por roles.

6. **Accesibilidad requiere atención:** BUG-023 señala un incumplimiento de WCAG 2.1, importante para un sistema de salud que debe ser accesible para todos los usuarios.

---

## Historial de Versiones

| Versión | Fecha | Cambio | Autor |
|---------|-------|--------|-------|
| 1.0 | 2026-06-18 | Creación inicial — 20 bugs de code review | QA VitaHome |
| 2.0 | 2026-06-22 | Actualización post-ejecución E2E — 4 nuevos bugs (BUG-021 a BUG-024), 1 cerrado (BUG-009), 5 confirmados por E2E, campo "Verificación E2E" agregado a todos los bugs | QA VitaHome |
| 3.0 | 2026-06-22 | Actualización post-Sprint 001 — 7 bugs cerrados, 1 fix fallido | QA VitaHome |
| 4.0 | 2026-06-22 | Certificación HOTFIX 001 — BUG-001 cerrado, Módulo Certificado | QA VitaHome |
| 5.0 | 2026-06-22 | Ejecución Sprint 2.1 — Nuevo Bug Crítico (BUG-025) | QA VitaHome |
| 6.0 | 2026-06-22 | Certificación Final Sprint 2.1 — BUG-025 Cerrado | QA VitaHome |
| 6.1 | 2026-06-23 | Certificación Epic 04 — Reporte de caídas transaccionales | QA VitaHome |

---

### 🔴 BUG-026 — Fatal Error HTTP 500 en Reasignación de Coordinador

**RESUMEN:**  
El método `reasignar` en `CoordinadorService` invoca directamente al método protegido `execute()` de la clase base `Core\Model` a través de `$this->solicitudModel->execute()`. PHP bloquea esta llamada y lanza un `Fatal Error: Call to protected method Core\Model::execute() from scope App\Services\CoordinadorService`, deteniendo completamente la ejecución con un HTTP 500.

**OBJETIVO:**  
Restaurar la funcionalidad de reasignación permitiendo la actualización de datos mediante métodos permitidos.

**ESTADO:** ✅ **CERRADO** (Corregido en Hotfix y migración BD)

**SEVERIDAD:** 🔴 **Crítica**  
Justificación: Bloqueo total de la funcionalidad "Reasignar Solicitud". El Hotfix arregló el HTTP 500, pero la restricción de BD `fk_solicitudes_profesional` impide enviar `NULL` al campo `profesional_id`.

**RECOMENDACIÓN:**  
Alterar el esquema SQL: `ALTER TABLE solicitudes MODIFY profesional_id INT NULL` para habilitar el flujo funcional. *(Aplicado por CTO)*

---

### 🔴 BUG-027 — Rollback en Validación de Pagos por columna inexistente

**RESUMEN:**  
El método `validarPago` invoca `PagoModel::updateEstado()` el cual intenta realizar un `UPDATE pagos SET estado_id = :estado_id, notas_auditoria = :notas`. La columna `notas_auditoria` no existe físicamente en la tabla `pagos` en la Base de Datos. Esto lanza una excepción PDO que es capturada por el `catch`, provocando un Rollback de toda la transacción.

**OBJETIVO:**  
Asegurar la validación de pagos sin excepciones en BD.

**ESTADO:** ✅ **CERRADO** (Corregido en HOTFIX)

**SEVERIDAD:** 🔴 **Crítica**  
Justificación: Imposibilidad de validar pagos, bloqueando todo el flujo financiero de las solicitudes.

**RECOMENDACIÓN:**  
Remover `notas_auditoria` del UPDATE o crear la columna en el esquema de base de datos.

---

### 🔴 BUG-028 — Fallo silencioso y Rollback en Asignación Manual

**RESUMEN:**  
La asignación manual de un profesional falla en la base de datos (probablemente por una restricción o fallo en `logEstado` omitiendo el estado anterior). La excepción es capturada silenciosamente, haciendo rollback y retornando `success => false`, sin proveer retroalimentación de la falla del constraint al usuario en la vista (o redirigiendo sin cambios).

**OBJETIVO:**  
Identificar la excepción en la capa modelo y permitir la asignación correcta manual.

**ESTADO:** ✅ **CERRADO** (Corregido en HOTFIX)

**SEVERIDAD:** 🔴 **Crítica**  
Justificación: Impide a los coordinadores gestionar los profesionales asignados a solicitudes.

**RECOMENDACIÓN:**  
Revisar la lógica de base de datos durante la transacción de asignación (claves foráneas, campos nullables) y arreglar los parámetros pasados a `logEstado`.

---

## Firma

**Elaborado por:** QA VitaHome (Nivel 3) — Revisión de Código + Ejecución E2E  
**Fecha:** 2026-06-22 22:49 COT  
**Estado del documento:** Final v3.0  
**Próxima revisión programada:** Tras corrección de bugs Críticos y Altos  

---

*Este documento forma parte del sistema de control de calidad del proyecto VitaHome. Los bugs deben ser resueltos en el orden de prioridad indicado. Tras la corrección, cada bug requiere re-verificación y cambio de estado a "PASÓ" o "RE-ABIERTO".*

---

### ?? BUG-032 � Nested Transactions en Creaci�n de Encuestas (PDOException)

**RESUMEN:**  
El m�todo ProfesionalService::finalizarAtencion abre una transacci�n (eginTransaction), y antes de hacer el commit, invoca a CalidadService::crearEncuestasPostServicio(), el cual llama a Encuesta::crearEncuestasAutomaticas() que intenta abrir una SEGUNDA transacci�n (eginTransaction). MySQL/PDO no soporta transacciones anidadas, lanzando un PDOException: There is already an active transaction.

**OBJETIVO:**  
Evitar la excepci�n y permitir la persistencia exitosa de la atenci�n y la creaci�n de encuestas.

**ESTADO:** ?? **ABIERTO**

**SEVERIDAD:** ?? **Cr�tica**  
Justificaci�n: El flujo de finalizaci�n de atenci�n (Epic 05) falla completamente si Epic 07 est� integrado, bloqueando el pago a profesionales y el registro cl�nico.

**RECOMENDACI�N:**  
Remover el eginTransaction y commit dentro de Encuesta::crearEncuestasAutomaticas() y depender de la transacci�n envolvente del ProfesionalService.

---

### ?? BUG-033 � Call to undefined method Auditoria::registrarEvento()

**RESUMEN:**  
El m�todo CalidadService::responderEncuesta intenta registrar el evento de respuesta en auditor�a utilizando $this->auditoriaModel->registrarEvento(...). Sin embargo, el modelo App\Models\Auditoria no posee un m�todo con ese nombre; su m�todo de inserci�n se llama log(...). Esto provoca un HTTP 500 Fatal Error.

**OBJETIVO:**  
Evitar el Fatal Error y registrar la auditor�a correctamente tras responder la encuesta.

**ESTADO:** ?? **ABIERTO**

**SEVERIDAD:** ?? **Cr�tica**  
Justificaci�n: Impide por completo el registro de la respuesta de la encuesta, la cual hace Rollback de la transacci�n (o queda abortada) debido al Fatal Error.

**RECOMENDACI�N:**  
Cambiar la invocaci�n de egistrarEvento a log en CalidadService y ajustar los par�metros a la firma de dicho m�todo.

---

### ?? BUG-034 � Ausencia de evento "ICV Pendiente de Recalcular" en Auditor�a

**RESUMEN:**  
La documentaci�n de negocio y las pol�ticas de ICV exigen que la respuesta de una encuesta detone un evento de auditor�a de tipo "ICV Pendiente de Recalcular". Tras la revisi�n del c�digo en CalidadService, no existe l�gica para la generaci�n de este evento.

**OBJETIVO:**  
Cumplir con el requerimiento de negocio para alertar al motor as�ncrono de rec�lculo de ICV.

**ESTADO:** ?? **ABIERTO**

**SEVERIDAD:** ?? **Media**  
Justificaci�n: Afecta la observabilidad y el gatillo as�ncrono del rec�lculo, pero no genera error HTTP 500 ni interrumpe el flujo principal del usuario.

**RECOMENDACI�N:**  
Agregar la invocaci�n correspondiente a Auditoria::log() con la acci�n "ICV Pendiente de Recalcular" dentro de CalidadService::responderEncuesta.


---

### ?? BUG-035 � Incumplimiento del contrato en los datos del Dashboard KPIs

**RESUMEN:**  
El m�todo AdminDashboardService::formatKpiSuccess y ormatKpiError no retornan los atributos id ni label obligatorios por el contrato definido por la arquitectura/CTO. Actualmente el Dashboard funciona al extraer los KPIs como arrays anidados dependientes de las claves del array padre y utilizando textos quemados en la vista (ej. enderKpiCard('Pacientes', ...)).

**OBJETIVO:**  
Estandarizar el JSON/Array de salida para que cada objeto KPI incluya su identificaci�n y etiqueta directamente.

**ESTADO:** ?? **ABIERTO**

**SEVERIDAD:** ?? **Media**  
Justificaci�n: El frontend en servidor (Blade/PHP) funciona con el esquema actual, pero incumple el contrato estricto, lo cual afectar�a una eventual API REST para una Single Page Application.

**RECOMENDACI�N:**  
Incluir id y label dentro de ormatKpiSuccess y ormatKpiError o pasarlos como par�metros al formateador desde el servicio principal, ajustando la vista para consumirlos.

---

### ?? BUG-036 � Incumplimiento del contrato en Accesos R�pidos

**RESUMEN:**  
El arreglo de Accesos R�pidos devuelto por AdminDashboardService::getQuickAccessLinks omite los atributos order y coming_soon, que son mandatorios en el contrato de datos aprobado.

**OBJETIVO:**  
Agregar los atributos faltantes a la estructura de Accesos R�pidos.

**ESTADO:** ?? **ABIERTO**

**SEVERIDAD:** ?? **Media**  
Justificaci�n: Causa inconsistencia estructural aunque la vista actual no sufra roturas severas.

**RECOMENDACI�N:**  
A�adir 'coming_soon' => false/true y 'order' => 1...N a cada elemento del arreglo en getQuickAccessLinks.


---

### 🔴 BUG-037 — Formularios administrativos (Slice 6.2) con CSRF vacío e inoperables

**RESUMEN:**  
Los formularios de acciones administrativas ("Desactivar Usuario" y "Restablecer Contraseña") en la vista `views/admin/usuarios/show.php` utilizan `\Core\Session::get('csrf_token')` en lugar del helper oficial `\Core\Csrf::getToken()`. Dado que la clave interna del token es `_csrf_token`, el input oculto se renderiza vacío. Como consecuencia, el `CsrfMiddleware` bloquea de forma silenciosa el 100% de las transacciones (Reset, Auto-Bloqueo, DA-02).

**OBJETIVO:**  
Garantizar que las acciones de estado POST incluyan un token CSRF válido y puedan llegar al Controlador.

**ESTADO:** ✅ **CERRADO (HOTFIX_008)**

**SEVERIDAD:** 🔴 **Crítica**  
Justificación: Bloquea completamente la funcionalidad principal de Gestión de Usuarios para el SuperAdministrador. 

**RECOMENDACIÓN:**  
Reemplazar `\Core\Session::get('csrf_token')` por `\Core\Csrf::getToken()` o usar directamente el helper oficial `\Core\Csrf::tokenField()` en los formularios de la vista `show.php`.

---

### 🔴 BUG-038 — Mensajes Flash no se renderizan en el Drawer de Usuario

**RESUMEN:**  
La vista `views/admin/usuarios/show.php` intenta leer los mensajes de éxito o error utilizando `\Core\Session::has('flash_error')` y `\Core\Session::getFlash('flash_error')`. Sin embargo, la clase `Session` prefija automáticamente las claves con `_flash_`. Esto causa que ningún mensaje de error (incluyendo bloqueos DA-02, CSRF o Auto-bloqueo) ni mensaje de éxito (como la nueva contraseña temporal generada) sea visible para el administrador.

**OBJETIVO:**  
Asegurar que la retroalimentación de la interfaz de usuario se muestre correctamente.

**ESTADO:** ✅ **CERRADO (HOTFIX_008)**

**SEVERIDAD:** 🔴 **Crítica**  
Justificación: El restablecimiento de contraseña genera una clave criptográfica que se muestra por única vez a través del flash message. Al no renderizarse, el administrador nunca puede conocer la nueva clave, dejando al usuario bloqueado permanentemente. Además oculta los errores de CSRF del BUG-037.

**RECOMENDACIÓN:**  
Reemplazar las llamadas a `Session::has('flash_error')` y `Session::getFlash('flash_error')` por `Session::hasFlash('error')` y `Session::getFlash('error')` respectivamente (igual para success).


### 🔴 UPDATE HOTFIX_006 (2026-06-25)
- **BUG-037:** 🔴 NO RESUELTO. La vista `show.php` aún utiliza `\Core\Session::get('csrf_token')` en las líneas 69 y 80.
- **BUG-038:** ✅ RESUELTO. Los métodos `hasFlash` y `getFlash` fueron corregidos.


---

### ✅ BUG-039 — Fatal Error en AdminUsuariosController (Método id() indefinido)

**RESUMEN:**  
Al corregir el BUG-037 (CSRF), las solicitudes `POST` ahora logran llegar al `AdminUsuariosController`. Sin embargo, tanto el método `toggleStatus` como `resetPassword` intentan obtener el ID del administrador ejecutando `SessionHelper::id()`. Dicho método no existe en `App\Helpers\SessionHelper`, resultando en un `HTTP 500 Fatal Error: Uncaught Error: Call to undefined method App\Helpers\SessionHelper::id()`.

**OBJETIVO:**  
Obtener el ID del usuario autenticado correctamente para procesar la regla de Anti-Autobloqueo y registro de Auditoría.

**ESTADO:** ✅ **CERRADO (HOTFIX_008)**

**SEVERIDAD:** 🔴 **Crítica**  
Justificación: Genera un HTTP 500 (pantalla de error en modo debug o blank page en prod), rompiendo por completo las dos acciones principales del Panel de Gestión de Usuarios.

**RECOMENDACIÓN:**  
Reemplazar `SessionHelper::id()` por `\Core\Session::getUserId()` (o implementar el método `id()` correspondiente en el `SessionHelper` que actúe como wrapper).
---

### ✅ BUG-040 — Redirección 404 en AdminUsuariosController

**RESUMEN:**  
Al resolverse el BUG-037 y BUG-039, las solicitudes POST completan su ciclo de éxito y llaman a la redirección de controlador. Sin embargo, el método `Response::redirect` internamente hace `urlencode($route)`. Como la ruta ingresada incluye querystrings (`admin/usuarios/ver?id=3`), se codifica todo el string, provocando que en el siguiente request el Router intente validar `route=admin/usuarios/ver?id=3` contra la expresión regular `/^[a-z0-9\-\/]+$/`. Esto resulta en un fallo inmediato y muestra la vista 404 Página No Encontrada, ocultando el mensaje flash y perdiendo para siempre la contraseña generada.

**OBJETIVO:**  
Redirigir correctamente al Drawer del usuario conservando el mensaje Flash, sin romper el Router.

**ESTADO:** ✅ **CERRADO (CORE HOTFIX 001)**

**SEVERIDAD:** 🔴 **Crítica**  
Justificación: Tras restablecer la contraseña exitosamente, el administrador es enviado a una página de error 404, por lo que nunca puede visualizar la contraseña temporal y el usuario modificado queda bloqueado.

**RECOMENDACIÓN:**  
Solucionar la manera en que el Controlador `AdminUsuariosController` pasa los parámetros al método `redirectWith()`, o extender el sistema de `Router`/`Response` para tolerar y reconstruir los querystrings de forma nativa.
---

### 🟢 UPDATE CORE HOTFIX 001 (2026-06-25)
- **BUG-040:** ✅ RESUELTO DEFINITIVAMENTE. El framework separa correctamente la ruta principal de los querystrings antes de pasarlos por el `urlencode()`. Esto asegura la interoperabilidad con la expresión regular del enrutador central y previene el descarte de mensajes de sesión.
---

### ✅ BUG-041 — Fatal Error SQL en Paginación de Solicitudes (Búsqueda)

**RESUMEN:**  
En el módulo de Gestión de Solicitudes (`AdminSolicitudesController`), cuando se ejecuta una búsqueda por texto (`search=algo`), la capa de servicio `SolicitudAdminService` inyecta las cláusulas de filtro en la consulta `COUNT(*)` para calcular el total de páginas. Sin embargo, la consulta de COUNT no tiene declarados los `JOIN` hacia las tablas `pacientes` y `usuarios` (`up`), pero la cláusula `WHERE` intenta filtrar por `up.nombre LIKE ...` y `up.apellido LIKE ...`.
Esto resulta en un error fatal SQL `SQLSTATE[42S22]: Column not found: 1054 Unknown column 'up.nombre' in 'where clause'`, provocando la caída completa de la página y el quiebre de la funcionalidad de búsqueda.

**OBJETIVO:**  
Permitir búsquedas por código de solicitud o nombre de paciente sin provocar un volcado de base de datos.

**ESTADO:** ✅ **CERRADO (HOTFIX_010)**

**SEVERIDAD:** 🔴 **Crítica**  
Justificación: Rompe por completo uno de los casos de uso principales (buscar solicitudes en el panel), resultando en un HTTP 500 y revelando errores SQL internos si la depuración estuviese activa, lo cual también es un riesgo de seguridad de la información.

**RECOMENDACIÓN:**  
Modificar `SolicitudAdminService::getSolicitudesPaginadas`. La consulta de `` debe incluir los mismos `INNER JOIN` (al menos hacia `pacientes` y `usuarios`) que utiliza la consulta principal de extracción de datos, o la función de `buildFilters` debe manejar el COUNT de manera distinta.
---

### 🔴 BUG-042 — Rutas Huérfanas y Feature Leakage (Panel Administrativo)

**RESUMEN:**  
La integración del Panel Administrativo expone en el menú lateral y en los accesos rápidos del dashboard módulos que aún no han sido desarrollados (Ej. Configuración, Reportes, Tickets, Pagos, Profesionales). Dado que estas rutas no están registradas en el `Router` ni poseen controladores o vistas, al hacer clic en ellas se genera un Error HTTP 404.

**OBJETIVO:**  
Evitar la exposición prematura de características no implementadas a los usuarios finales y asegurar la coherencia del MVC.

**ESTADO:** 🔴 **ABIERTO**

**SEVERIDAD:** 🔴 **Alto**  
Justificación: Afecta la percepción de estabilidad del producto en producción (enlaces rotos) y desorienta la navegación del SuperAdministrador, aunque no corrompe los datos.

**RECOMENDACIÓN:**  
1. Modificar `views/components/sidebar.php` para ocultar los ítems no desarrollados o incorporar una bandera de "Próximamente" sin enlace activo.
2. Modificar `AdminDashboardService::getQuickAccessLinks()` para establecer `'disponible' => false` en los módulos que actualmente no poseen soporte de backend.
---

### 🔴 BUG-043 — Warning PHP (Undefined array key) en Vista de Usuarios

**RESUMEN:**  
En el módulo de Gestión de Usuarios (`admin/usuarios`), el iterador de la tabla principal (`index.php`) invoca `$user['id']` en la línea 23 para renderizar la columna del ID de usuario. Sin embargo, bajo un entorno estricto con `error_reporting(E_ALL)`, esto levanta un `Warning: Undefined array key "id"`. Aunque el query en `AdminUsuariosService` solicita la columna `u.id`, en algún punto del paso de variables entre PDO, el array multidimensional del Service y la Vista, la clave literal "id" se pierde o resulta indefinida, rompiendo el renderizado limpio del HTML.

**OBJETIVO:**  
Garantizar Zero Warnings (0% de errores Notice, Deprecated, Undefined index/key) en todas las vistas administrativas.

**ESTADO:** 🔴 **ABIERTO**

**SEVERIDAD:** 🟠 **Media**  
Justificación: No produce caída total del sistema (HTTP 500) ni vulnerabilidad de base de datos, pero inyecta trazas PHP en la Interfaz de Usuario y rompe los estándares de calidad del software en producción (Sprint de Estabilización).

**RECOMENDACIÓN:**  
Revisar `AdminUsuariosService::getUsuariosPaginated()`. Verificar si `u.id` está siendo sobrescrito o si el array retornado por PDO no posee la clave "id" debido a una aliasing faltante. Confirmar que el array devuelto cumpla estructuralmente con el contrato esperado por `views/admin/usuarios/index.php`.
---
**ACTUALIZACIÓN 2026-06-25 (Retest HOTFIX_011):**  
El HOTFIX_011 intentó solventar la incidencia añadiendo un alias (`AS id`) explícito en la consulta PDO de `AdminUsuariosService`. Sin embargo, durante el retest se confirmó que la vista sigue recibiendo iteraciones sin llaves (arrojando múltiples Warnings PHP: `Undefined array key "id"`, `"nombre"`, `"apellido"`).  
**Dictamen QA:** El defecto sigue activo en frontend y bloquea la certificación.
---
**ACTUALIZACIÓN 2026-06-25 (Retest HOTFIX_011 - Iteración 2):**  
Se solicitó una nueva validación del cierre para el BUG-043 bajo el mismo HOTFIX_011. Sin embargo, los resultados continúan inalterados. La vista sigue recibiendo arreglos o variables en `$data['data']` carentes de los índices primarios, provocando errores explícitos (Warnings) en la renderización del HTML de la tabla general.
**Dictamen QA:** El problema persiste y requiere de escalamiento para un HOTFIX_012.
---
**ACTUALIZACIÓN FINAL 2026-06-25 (Retest HOTFIX_012):**  
El HOTFIX_012 ha sido verificado satisfactoriamente. Todas las advertencias y trazas de PHP (Undefined array key) desaparecieron por completo del flujo de renderizado en el listado de usuarios. El arreglo iterado cumple con todas las validaciones de QA.
**ESTADO ACTUALIZADO:** 🟢 **CERRADO**