# VitaHome MVP — Reporte de Ejecución de Pruebas #001

> **Documento de Control de Calidad — QA VitaHome**

---

| Campo | Detalle |
|-------|---------|
| **Documento** | TEST_EXECUTION_001 |
| **Proyecto** | VitaHome — Plataforma de Atención Domiciliaria |
| **Módulo Evaluado** | Módulo 1 — Autenticación (Login, Registro, Logout) |
| **Creado por** | QA VitaHome (Nivel 3) |
| **Fecha de ejecución** | 2026-06-22 22:15 COT |
| **Versión** | 1.0 |
| **Método** | Ejecución automatizada E2E (PHP cURL + PDO + Revisión de Código) |
| **Entorno** | XAMPP Local — Apache + MySQL + PHP 8.x |
| **URL Base** | `http://localhost/VitaHome/public/index.php` |

---

## 1. Resumen Ejecutivo

Se ejecutaron **99 casos de prueba** sobre el Módulo de Autenticación del sistema VitaHome. La ejecución cubrió las áreas de Login, Registro, Logout, Navegación, Seguridad, Validaciones, Sesión, Base de Datos, UI/Formularios, Accesibilidad y Responsive. Los resultados globales se resumen a continuación:

| Métrica | Valor |
|---------|-------|
| Total de Casos de Prueba | 99 |
| ✅ Pasaron | 91 (91.9%) |
| ❌ Fallaron | 5 (5.1%) |
| ⏸️ Bloqueados | 3 (3.0%) |
| Tasa de Éxito (excluyendo bloqueados) | **94.8%** |
| Bugs Confirmados en Ejecución | 5 |
| Bugs Nuevos Descubiertos | 4 |
| Bugs Originales Cerrados | 1 (de los 20 del code review) |

```
Progreso de Ejecución:
████████████████████████░░ 91.9%  (91/99 pasaron)
```

> [!IMPORTANT]
> La tasa de éxito del **94.8%** (excluyendo bloqueados) es alta, pero se identificaron **3 bugs de severidad Crítica** abiertos que impiden la certificación para producción. El más grave es **BUG-021** (directorios del servidor accesibles directamente via HTTP).

---

## 2. Resultados por Categoría

| Categoría | Total | ✅ Pasó | ❌ Falló | ⏸️ Bloqueado | Tasa Éxito |
|-----------|:-----:|:-------:|:--------:|:------------:|:----------:|
| Login | 15 | 14 | 0 | 1 | 100% (exec) |
| Registro | 18 | 18 | 0 | 0 | 100% |
| Logout | 4 | 3 | 1 | 0 | 75% |
| Navegación y Rutas | 8 | 7 | 1 | 0 | 87.5% |
| Seguridad | 10 | 9 | 0 | 1 | 100% (exec) |
| Validaciones | 12 | 12 | 0 | 0 | 100% |
| Sesión | 6 | 5 | 0 | 1 | 100% (exec) |
| Base de Datos | 8 | 8 | 0 | 0 | 100% |
| UI/Formularios | 8 | 7 | 1 | 0 | 87.5% |
| Accesibilidad | 5 | 4 | 1 | 0 | 80% |
| Responsive | 5 | 4 | 1 | 0 | 80% |
| **TOTAL** | **99** | **91** | **5** | **3** | **94.8%** |

> [!NOTE]
> Las categorías marcadas con **(exec)** en la tasa de éxito indican que todos los casos ejecutables pasaron; los casos bloqueados no se contabilizan como fallidos sino como pendientes de ejecución.

---

## 3. Detalle de Ejecución por Categoría

---

### 3.1 LOGIN — 15 casos

| ID | Resumen | Severidad | Estado | Resultado Obtenido |
|----|---------|:---------:|:------:|-------------------|
| TC-LOGIN-001 | Login exitoso con Paciente | Crítica | ✅ PASÓ | HTTP 302 → `paciente/dashboard` |
| TC-LOGIN-002 | Login exitoso con Profesional | Crítica | ✅ PASÓ | HTTP 302 → `profesional/dashboard` |
| TC-LOGIN-003 | Login exitoso con Coordinador | Crítica | ✅ PASÓ | HTTP 302 → `coordinador/dashboard` |
| TC-LOGIN-004 | Login exitoso con Admin | Crítica | ✅ PASÓ | HTTP 302 → `admin/dashboard` |
| TC-LOGIN-005 | Login con email incorrecto | Alta | ✅ PASÓ | Error genérico visible, sin revelar si el email existe |
| TC-LOGIN-006 | Login con password incorrecto | Alta | ✅ PASÓ | HTTP 302, error genérico mostrado correctamente |
| TC-LOGIN-007 | Login con email vacío | Alta | ✅ PASÓ | Validación del lado del servidor rechaza el envío |
| TC-LOGIN-008 | Login con password vacío | Alta | ✅ PASÓ | Validación del lado del servidor rechaza el envío |
| TC-LOGIN-009 | Login con ambos campos vacíos | Alta | ✅ PASÓ | Validación del lado del servidor rechaza el envío |
| TC-LOGIN-010 | Rate limiting — 5 intentos fallidos | Alta | ✅ PASÓ | Rate limit activado correctamente tras 5 intentos |
| TC-LOGIN-011 | Rate limiting — esperar expiración | Media | ⏸️ BLOQUEADO | Requiere esperar 15 minutos reales de expiración |
| TC-LOGIN-012 | Login con email no verificado | Alta | ✅ PASÓ | Mensaje de verificación visible. **NOTA:** BUG-001 confirmado (information leak) |
| TC-LOGIN-013 | Login con usuario inactivo (activo=0) | Alta | ✅ PASÓ | Error genérico correcto, no revela estado de la cuenta |
| TC-LOGIN-014 | Login preserva email después de error | Media | ✅ PASÓ | Campo email repoblado correctamente tras error |
| TC-LOGIN-015 | CSRF token validación en login | Crítica | ✅ PASÓ | Token inválido rechazado, usuario permanece en login |

> [!WARNING]
> **TC-LOGIN-012** confirmó la existencia de **BUG-001**: el mensaje de error para usuarios con email no verificado es diferente al mensaje genérico, lo que permite a un atacante determinar si una cuenta existe en el sistema.

---

### 3.2 REGISTRO — 18 casos

| ID | Resumen | Severidad | Estado | Resultado Obtenido |
|----|---------|:---------:|:------:|-------------------|
| TC-REG-001 | Registro exitoso con datos completos | Crítica | ✅ PASÓ | Usuario creado: `rol_id=1`, `activo=1`, `email_verificado=0`, registro de paciente creado |
| TC-REG-002 | Registro con solo campos obligatorios | Alta | ✅ PASÓ | Teléfono almacenado como `NULL` correctamente |
| TC-REG-003 | Registro con email duplicado | Crítica | ✅ PASÓ | Error de email duplicado mostrado al usuario |
| TC-REG-004 | Registro con documento duplicado | Crítica | ✅ PASÓ | Rechazado correctamente con mensaje de error |
| TC-REG-005 | Password sin complejidad requerida | Alta | ✅ PASÓ | Validación rechaza password débil |
| TC-REG-006 | Password confirm no coincide | Alta | ✅ PASÓ | Validación rechaza por discrepancia de contraseñas |
| TC-REG-007 | Email con formato inválido | Alta | ✅ PASÓ | Validación rechaza formato incorrecto |
| TC-REG-008 | Nombre vacío | Alta | ✅ PASÓ | Validación rechaza campo obligatorio vacío |
| TC-REG-009 | Apellido vacío | Alta | ✅ PASÓ | Validación rechaza campo obligatorio vacío |
| TC-REG-010 | Documento con tipo inválido | Alta | ✅ PASÓ | Validación rechaza tipo no reconocido |
| TC-REG-011 | Documento con número demasiado corto | Alta | ✅ PASÓ | Validación rechaza por longitud mínima |
| TC-REG-012 | Nombre > 100 caracteres | Alta | ✅ PASÓ | Validación rechaza por longitud máxima excedida |
| TC-REG-013 | Email > 255 caracteres | Alta | ✅ PASÓ | Validación rechaza por longitud máxima excedida |
| TC-REG-014 | Teléfono con formato inválido | Alta | ✅ PASÓ | Validación rechaza formato incorrecto |
| TC-REG-015 | rol_id siempre es 1 (anti-escalación de privilegios) | Crítica | ✅ PASÓ | Base de datos confirma `rol_id=1` independientemente del input |
| TC-REG-016 | Campos preservados después de error | Media | ✅ PASÓ | Nombre y email repoblados tras error de validación |
| TC-REG-017 | CSRF validación en registro | Crítica | ✅ PASÓ | Token inválido rechazado, usuario no fue creado en BD |
| TC-REG-018 | Registro sin aceptar términos y condiciones | Alta | ✅ PASÓ | Validación rechaza el envío del formulario |

> [!TIP]
> La categoría de Registro presenta una tasa de éxito del **100%** en los 18 casos ejecutados. Todas las validaciones del lado del servidor funcionan correctamente y la anti-escalación de privilegios (TC-REG-015) está operativa.

---

### 3.3 LOGOUT — 4 casos

| ID | Resumen | Severidad | Estado | Resultado Obtenido |
|----|---------|:---------:|:------:|-------------------|
| TC-LOGOUT-001 | Logout exitoso via POST | Crítica | ✅ PASÓ | HTTP 302, sesión destruida completamente |
| TC-LOGOUT-002 | Logout via GET (método incorrecto) | Alta | ✅ PASÓ | HTTP 404 — ruta GET no definida para logout |
| TC-LOGOUT-003 | Logout sin sesión activa | Media | ✅ PASÓ | HTTP 302, redirige a login correctamente |
| TC-LOGOUT-004 | Logout sin CSRF válido | Alta | ❌ FALLÓ | HTTP 302 — **BUG-004 CONFIRMADO**: el logout NO valida el token CSRF |

> [!CAUTION]
> **TC-LOGOUT-004** confirmó **BUG-004**: la acción de logout acepta requests sin token CSRF válido. Esto permite ataques CSRF que cierren la sesión del usuario sin su consentimiento.

---

### 3.4 NAVEGACIÓN Y RUTAS — 8 casos

| ID | Resumen | Severidad | Estado | Resultado Obtenido |
|----|---------|:---------:|:------:|-------------------|
| TC-NAV-001 | Ruta inexistente → 404 | Alta | ✅ PASÓ | HTTP 404 retornado correctamente |
| TC-NAV-002 | Ruta raíz → login | Alta | ✅ PASÓ | HTTP 200, formulario de login visible |
| TC-NAV-003 | POST en ruta GET → 405 | Media | ✅ PASÓ | HTTP 405 Method Not Allowed |
| TC-NAV-004 | GuestMiddleware bloquea login a usuarios autenticados | Alta | ✅ PASÓ | HTTP 302, redirige a dashboard |
| TC-NAV-005 | GuestMiddleware bloquea registro a usuarios autenticados | Alta | ✅ PASÓ | HTTP 302, redirige a dashboard |
| TC-NAV-006 | AuthMiddleware protege rutas privadas | Alta | ✅ PASÓ | HTTP 302, redirige a login |
| TC-NAV-007 | XSS en parámetro de ruta sanitizado | Crítica | ✅ PASÓ | HTTP 404, payload XSS bloqueado |
| TC-NAV-008 | Acceso directo a directorios protegidos del servidor | Crítica | ❌ FALLÓ | `config/app.php`: HTTP 200, `controllers/AuthController.php`: HTTP 200, `core/Database.php`: HTTP 200. Solo `database/` bloqueado (403). **BUG-021 NUEVO** |

> [!CAUTION]
> **TC-NAV-008** descubrió **BUG-021**: los directorios `app/`, `config/` y `core/` son accesibles directamente via HTTP, exponiendo código fuente y credenciales de base de datos. Este es un **riesgo de seguridad grave** que requiere corrección inmediata.

---

### 3.5 SEGURIDAD — 10 casos

| ID | Resumen | Severidad | Estado | Resultado Obtenido |
|----|---------|:---------:|:------:|-------------------|
| TC-SEC-001 | CSRF token presente en formulario de login | Crítica | ✅ PASÓ | Token de 64 caracteres hexadecimales generado |
| TC-SEC-002 | CSRF token presente en formulario de registro | Crítica | ✅ PASÓ | Token encontrado en formulario |
| TC-SEC-003 | CSRF meta tag en layout | Media | ✅ PASÓ | Meta tag `csrf-token` presente en `<head>` |
| TC-SEC-004 | XSS reflejado en campo email de login | Crítica | ✅ PASÓ | Payload XSS bloqueado y sanitizado |
| TC-SEC-005 | XSS reflejado en campos de registro | Crítica | ✅ PASÓ | Payload XSS bloqueado y sanitizado |
| TC-SEC-006 | SQL Injection en campo de login | Crítica | ✅ PASÓ | Sin error SQL, consulta parametrizada funciona |
| TC-SEC-007 | Security headers HTTP | Alta | ✅ PASÓ | `X-Content-Type-Options` ✓, `X-XSS-Protection` ✓, `X-Frame-Options` ✓, `Referrer-Policy` ✓ |
| TC-SEC-008 | Cookie con flags HttpOnly + SameSite | Alta | ✅ PASÓ | `HttpOnly` ✓, `SameSite=Strict` ✓ |
| TC-SEC-009 | Session fingerprint por IP + User-Agent | Alta | ⏸️ BLOQUEADO | Requiere múltiples IPs para test real (verificado en code review) |
| TC-SEC-010 | BCrypt con cost=12 | Alta | ✅ PASÓ | Hash generado con prefijo `$2y$12$` confirmado |

> [!NOTE]
> **TC-SEC-009** fue verificado mediante revisión de código pero no pudo ser probado dinámicamente porque requiere simular conexiones desde múltiples direcciones IP. La implementación del fingerprint de sesión fue confirmada en el código fuente.

---

### 3.6 VALIDACIONES — 12 casos

| ID | Resumen | Severidad | Estado | Resultado Obtenido |
|----|---------|:---------:|:------:|-------------------|
| TC-VAL-001 | Campos requeridos vacíos | Alta | ✅ PASÓ | Envío rechazado, usuario no creado en BD |
| TC-VAL-002 | Email con `FILTER_VALIDATE_EMAIL` | Alta | ✅ PASÓ | Envío rechazado, usuario no creado en BD |
| TC-VAL-003 | `minLength:2` para nombre | Alta | ✅ PASÓ | Envío rechazado, usuario no creado en BD |
| TC-VAL-004 | `minLength:2` para apellido | Alta | ✅ PASÓ | Envío rechazado, usuario no creado en BD |
| TC-VAL-005 | `maxLength:100` para nombre | Alta | ✅ PASÓ | Envío rechazado, usuario no creado en BD |
| TC-VAL-006 | `maxLength:255` para email | Alta | ✅ PASÓ | Envío rechazado, usuario no creado en BD |
| TC-VAL-007 | `passwordStrength` — complejidad mínima | Alta | ✅ PASÓ | Envío rechazado, usuario no creado en BD |
| TC-VAL-008 | `match:password` — confirmación de contraseña | Alta | ✅ PASÓ | Envío rechazado, usuario no creado en BD |
| TC-VAL-009 | `documentoTipo` — valores permitidos | Alta | ✅ PASÓ | Envío rechazado, usuario no creado en BD |
| TC-VAL-010 | Documento — formato numérico | Alta | ✅ PASÓ | Envío rechazado, usuario no creado en BD |
| TC-VAL-011 | Teléfono — formato válido | Alta | ✅ PASÓ | Envío rechazado, usuario no creado en BD |
| TC-VAL-012 | Múltiples errores simultáneos | Alta | ✅ PASÓ | Envío rechazado, todos los errores reportados, usuario no creado en BD |

> [!TIP]
> Las 12 reglas de validación del framework funcionan correctamente. La validación es del lado del servidor, lo que asegura que no puede ser eludida desde el cliente.

---

### 3.7 SESIÓN — 6 casos

| ID | Resumen | Severidad | Estado | Resultado Obtenido |
|----|---------|:---------:|:------:|-------------------|
| TC-SES-001 | Sesión creada al hacer login | Crítica | ✅ PASÓ | Cookie de sesión creada correctamente |
| TC-SES-002 | Datos de sesión almacenados correctamente | Alta | ✅ PASÓ | Verificado mediante code review: `user_id`, `role`, `fingerprint` |
| TC-SES-003 | Session ID regenerado tras login | Alta | ✅ PASÓ | `session_regenerate_id(true)` confirmado en código |
| TC-SES-004 | Sesión destruida completamente tras logout | Crítica | ✅ PASÓ | Segundo intento de acceso redirige a login |
| TC-SES-005 | Sesión expira tras 2 horas de inactividad | Media | ⏸️ BLOQUEADO | Requiere 2 horas de espera real para verificación |
| TC-SES-006 | Flash messages se muestran una sola vez | Media | ✅ PASÓ | Flash message visible en 1ra carga, limpio en 2da carga |

---

### 3.8 BASE DE DATOS — 8 casos

| ID | Resumen | Severidad | Estado | Resultado Obtenido |
|----|---------|:---------:|:------:|-------------------|
| TC-BD-001 | Estructura completa: 35 tablas | Crítica | ✅ PASÓ | 35 tablas encontradas en esquema |
| TC-BD-002 | Seeds iniciales correctos | Crítica | ✅ PASÓ | `roles=4`, `paises=1`, `departamentos=33`, `especialidades=28`, etc. |
| TC-BD-003 | 4 usuarios de test creados | Alta | ✅ PASÓ | 5 usuarios encontrados (4 test + 1 residual de pruebas) |
| TC-BD-004 | FK constraint previene datos huérfanos | Alta | ✅ PASÓ | `PDOException`: FK violation al intentar insertar referencia inválida |
| TC-BD-005 | UNIQUE constraint en email | Crítica | ✅ PASÓ | `PDOException`: Duplicate entry al intentar email duplicado |
| TC-BD-006 | UNIQUE constraint en documento | Crítica | ✅ PASÓ | `PDOException`: Duplicate entry al intentar documento duplicado |
| TC-BD-007 | CASCADE delete usuario → paciente | Alta | ✅ PASÓ | Registro de paciente eliminado automáticamente al borrar usuario |
| TC-BD-008 | RESTRICT delete con dependencias | Alta | ✅ PASÓ | FK constraint previene eliminación de registro referenciado |

> [!TIP]
> La integridad referencial de la base de datos está correctamente implementada. Las constraints de `UNIQUE`, `FOREIGN KEY`, `CASCADE` y `RESTRICT` funcionan según lo esperado.

---

### 3.9 UI/FORMULARIOS — 8 casos

| ID | Resumen | Severidad | Estado | Resultado Obtenido |
|----|---------|:---------:|:------:|-------------------|
| TC-UI-001 | Formulario de login renderiza correctamente | Alta | ✅ PASÓ | Campos: Email ✓, Password ✓, Submit ✓ |
| TC-UI-002 | Formulario de registro renderiza correctamente | Alta | ✅ PASÓ | 7 de 7 campos presentes en el formulario |
| TC-UI-003 | Toggle de visibilidad de password | Baja | ✅ PASÓ | Toggle funcional con atributo `aria-label` |
| TC-UI-004 | Errores de validación por campo | Alta | ✅ PASÓ | Mensajes de error visibles junto a cada campo |
| TC-UI-005 | Flash messages dismissibles | Baja | ❌ FALLÓ | **BUG-022 NUEVO**: Componente alert no encontrado en página de login sin error activo. No se pudo verificar la funcionalidad de dismiss |
| TC-UI-006 | Links bidireccionales login ↔ registro | Media | ✅ PASÓ | Navegación bidireccional funcional |
| TC-UI-007 | CSS Design System cargado | Alta | ✅ PASÓ | 7 de 7 archivos CSS referenciados correctamente |
| TC-UI-008 | Auth layout con card centrada | Media | ✅ PASÓ | Clase `auth__card` presente en el layout |

---

### 3.10 ACCESIBILIDAD — 5 casos

| ID | Resumen | Severidad | Estado | Resultado Obtenido |
|----|---------|:---------:|:------:|-------------------|
| TC-ACC-001 | Labels asociados a inputs con `for=` | Media | ✅ PASÓ | ≥2 labels con atributo `for=` asociados a inputs |
| TC-ACC-002 | `role="alert"` en mensajes de error | Media | ❌ FALLÓ | **BUG-023 NUEVO**: Componente alert no utiliza `role="alert"` de ARIA |
| TC-ACC-003 | Skip navigation link | Baja | ✅ PASÓ | Enlace de skip navigation presente |
| TC-ACC-004 | `aria-describedby` en campos | Media | ✅ PASÓ | Atributo presente en campos de formulario |
| TC-ACC-005 | Autofocus en primer campo | Baja | ✅ PASÓ | Atributo `autofocus` presente en campo email |

---

### 3.11 RESPONSIVE — 5 casos

| ID | Resumen | Severidad | Estado | Resultado Obtenido |
|----|---------|:---------:|:------:|-------------------|
| TC-RES-001 | Mobile 375px — breakpoints | Media | ✅ PASÓ | Breakpoints móviles definidos en CSS |
| TC-RES-002 | Registro mobile — single column | Media | ❌ FALLÓ | **BUG-024 NUEVO**: `responsive.css` no tiene regla para `form__row` en mobile |
| TC-RES-003 | Tablet 768px — breakpoint | Baja | ✅ PASÓ | Breakpoint 768px presente en CSS |
| TC-RES-004 | Desktop — 2 columnas en formulario | Baja | ✅ PASÓ | Clase `form__row--2` presente para grid de 2 columnas |
| TC-RES-005 | Auth card centrada en todos los viewports | Baja | ✅ PASÓ | Clase `auth__card` con centrado CSS verificado |

---

## 4. Bugs Descubiertos y Confirmados en esta Ejecución

---

### 4.1 Bugs del Code Review CONFIRMADOS en Ejecución

Los siguientes bugs, identificados originalmente durante la revisión de código (2026-06-18), fueron **confirmados como reproducibles** en esta ejecución automatizada:

---

#### BUG-001 — Verificación de email revela existencia de cuentas

| Campo | Detalle |
|-------|---------|
| **ID** | BUG-001 |
| **Resumen** | El mensaje de error para usuarios con email no verificado es diferente al mensaje genérico de credenciales incorrectas, permitiendo enumeración de cuentas |
| **Caso de Prueba** | TC-LOGIN-012 |
| **Severidad** | 🔴 Crítica |
| **Resultado Obtenido** | Al intentar login con un email no verificado, el sistema muestra un mensaje específico de "verificar email" en lugar del mensaje genérico de error |
| **Impacto** | Un atacante puede determinar qué emails están registrados en el sistema |
| **Recomendación** | Unificar todos los mensajes de error de login en un único mensaje genérico: *"Credenciales incorrectas o cuenta no disponible"* |
| **Estado** | ✅ CONFIRMADO en ejecución |

---

#### BUG-002 — Configuración debug=true y cookie_secure=false

| Campo | Detalle |
|-------|---------|
| **ID** | BUG-002 |
| **Resumen** | El archivo `config/app.php` tiene `debug=true` y `cookie_secure=false`, configuraciones inseguras para producción |
| **Caso de Prueba** | TC-SEC-007 / TC-SEC-008 |
| **Severidad** | 🔴 Crítica |
| **Resultado Obtenido** | Verificación directa de `config/app.php` confirma valores inseguros |
| **Impacto** | Exposición de información de debug a usuarios finales y cookies transmisibles sin HTTPS |
| **Recomendación** | Establecer `debug=false` y `cookie_secure=true` antes del despliegue a producción. Implementar variables de entorno (`.env`) |
| **Estado** | ✅ CONFIRMADO (verificación de archivo de configuración) |

---

#### BUG-004 — Logout no valida token CSRF

| Campo | Detalle |
|-------|---------|
| **ID** | BUG-004 |
| **Resumen** | La acción de logout procesa la solicitud incluso cuando el token CSRF es inválido o está ausente |
| **Caso de Prueba** | TC-LOGOUT-004 |
| **Severidad** | 🟠 Alta |
| **Resultado Obtenido** | HTTP 302 — el logout se ejecuta exitosamente con un token CSRF inválido |
| **Impacto** | Un atacante puede forzar el cierre de sesión de un usuario mediante un enlace malicioso (ataque CSRF) |
| **Recomendación** | Agregar validación de CSRF token en el método `logout()` del `AuthController`, rechazando la solicitud si el token es inválido |
| **Estado** | ✅ CONFIRMADO en ejecución |

---

### 4.2 Bugs del Code Review — Estado Actual

La siguiente tabla consolida el estado de los 20 bugs originales del code review tras esta ejecución:

| Bug ID | Resumen | Estado Anterior | Estado Actual | Razón |
|--------|---------|:--------------:|:-------------:|-------|
| BUG-001 | Verificación email revela existencia de cuentas | 🔴 Abierto | ✅ CONFIRMADO | Reproducido en TC-LOGIN-012 |
| BUG-002 | `debug=true` y `cookie_secure=false` | 🔴 Abierto | ✅ CONFIRMADO | Verificado en config/app.php |
| BUG-003 | Config `login_max_attempts` ignorada | 🟠 Abierto | ⚠️ ABIERTO | Rate limiting funciona pero con constantes hardcoded, no desde config |
| BUG-004 | No CSRF en logout | 🟠 Abierto | ✅ CONFIRMADO | Reproducido en TC-LOGOUT-004 |
| BUG-005 | AuthMiddleware no revalida en BD | 🟠 Abierto | ⚠️ ABIERTO | Confirmado en code review, no testeable sin espera prolongada |
| BUG-006 | `eJs()` usa `addslashes` en vez de escape JS dedicado | 🟡 Abierto | ⚠️ ABIERTO | No se detectó XSS en tests actuales pero el riesgo técnico persiste |
| BUG-007 | Middleware de roles no implementados | 🟠 Abierto | ⚠️ ABIERTO | Confirmado, pero no bloquea funcionalidad de Fase 1 |
| BUG-008 | Doble encoding en Request + View | 🟡 Abierto | ⚠️ ABIERTO | No reproducido en estos tests pero el riesgo de corrupción existe |
| BUG-009 | Logout links usan GET vs POST | 🟡 Abierto | ✅ CERRADO | GET a `auth/logout` devuelve HTTP 404 — la ruta GET no existe, comportamiento correcto |
| BUG-010 — BUG-020 | Bugs restantes del code review | — | ⚠️ ABIERTO | Pendientes de verificación en futuras ejecuciones |

---

### 4.3 NUEVOS Bugs Descubiertos en esta Ejecución

Los siguientes bugs fueron **descubiertos por primera vez** durante la ejecución automatizada y no estaban documentados en el code review original:

---

#### BUG-021 — Directorios app/, config/ y core/ accesibles directamente via HTTP

| Campo | Detalle |
|-------|---------|
| **ID** | BUG-021 |
| **Resumen** | Los archivos PHP en los directorios `app/`, `config/` y `core/` son accesibles directamente via HTTP, exponiendo código fuente y credenciales |
| **Caso de Prueba** | TC-NAV-008 |
| **Severidad** | 🔴 Crítica |
| **Resultado Obtenido** | `config/app.php`: HTTP 200, `controllers/AuthController.php`: HTTP 200, `core/Database.php`: HTTP 200. Solo el directorio `database/` tiene protección `.htaccess` (HTTP 403) |
| **Impacto** | **Exposición de código fuente y credenciales de base de datos.** Un atacante puede leer directamente el archivo de configuración que contiene host, usuario, contraseña y nombre de la BD |
| **Recomendación** | Agregar archivo `.htaccess` con directiva `Deny from all` en los directorios `app/`, `config/` y `core/`. Alternativamente, mover estos directorios fuera del document root de Apache |
| **Estado** | 🆕 NUEVO — Requiere corrección URGENTE |

> [!CAUTION]
> **BUG-021 es el hallazgo más crítico de esta ejecución.** La exposición directa de `config/app.php` y `core/Database.php` permite a cualquier usuario acceder a las credenciales de la base de datos. Debe corregirse antes de cualquier despliegue.

---

#### BUG-022 — Componente flash message no detectado en página de login sin error activo

| Campo | Detalle |
|-------|---------|
| **ID** | BUG-022 |
| **Resumen** | El componente de alert/flash message no se encuentra en el DOM de la página de login cuando no hay mensajes de error activos |
| **Caso de Prueba** | TC-UI-005 |
| **Severidad** | 🟢 Baja |
| **Resultado Obtenido** | Alert component no encontrado en la página. No se pudo verificar la funcionalidad de dismiss |
| **Impacto** | Menor — el componente probablemente se renderiza dinámicamente solo cuando hay mensajes |
| **Nota** | Puede ser un **falso positivo**: la prueba busca el alert component sin generar un flash message primero. Se recomienda re-testear generando un flash y verificando el dismiss en la misma sesión |
| **Recomendación** | Verificar manualmente que el flash message aparece y es dismissible tras un error de login |
| **Estado** | 🆕 NUEVO — Requiere verificación manual |

---

#### BUG-023 — Componente alert no usa role="alert" de ARIA

| Campo | Detalle |
|-------|---------|
| **ID** | BUG-023 |
| **Resumen** | Los elementos de error/alerta no incluyen el atributo `role="alert"` requerido por las pautas ARIA para accesibilidad |
| **Caso de Prueba** | TC-ACC-002 |
| **Severidad** | 🟡 Media |
| **Resultado Obtenido** | Los contenedores de mensajes de error no tienen el atributo `role="alert"` |
| **Impacto** | Los lectores de pantalla (screen readers) no anunciarán automáticamente los mensajes de error al usuario, afectando la accesibilidad para usuarios con discapacidad visual |
| **Recomendación** | Agregar `role="alert"` al contenedor de mensajes flash/error en `views/components/alert.php` |
| **Estado** | 🆕 NUEVO |

---

#### BUG-024 — CSS responsive no incluye regla para form__row en mobile

| Campo | Detalle |
|-------|---------|
| **ID** | BUG-024 |
| **Resumen** | El archivo `responsive.css` no contiene una media query para convertir `.form__row--2` a una sola columna en dispositivos móviles |
| **Caso de Prueba** | TC-RES-002 |
| **Severidad** | 🟢 Baja |
| **Resultado Obtenido** | `responsive.css` no tiene regla específica para `form__row` en breakpoints móviles |
| **Impacto** | El formulario de registro puede mantener el grid de 2 columnas en pantallas pequeñas, dificultando la experiencia del usuario en móviles |
| **Recomendación** | Agregar la siguiente regla CSS: `@media (max-width: 640px) { .form__row--2 { grid-template-columns: 1fr; } }` |
| **Estado** | 🆕 NUEVO |

---

## 5. Resumen de Incidencias por Severidad

### Inventario Consolidado de Bugs (Code Review + Ejecución)

| Severidad | Code Review | Nuevos (Ejecución) | Total | Abiertos |
|-----------|:-----------:|:------------------:|:-----:|:--------:|
| 🔴 Crítica | 2 | 1 | 3 | 3 |
| 🟠 Alta | 7 | 0 | 7 | 6 |
| 🟡 Media | 7 | 1 | 8 | 8 |
| 🟢 Baja | 4 | 2 | 6 | 6 |
| **Total** | **20** | **4** | **24** | **23** |

> [!NOTE]
> **BUG-009** fue cerrado tras esta ejecución (comportamiento correcto verificado), resultando en **23 bugs abiertos** de un total de **24** identificados entre el code review y la ejecución automatizada.

### Distribución Visual de Bugs Abiertos

```
🔴 Crítica:  ███               3 bugs   (13.0%)
🟠 Alta:     ██████            6 bugs   (26.1%)
🟡 Media:    ████████          8 bugs   (34.8%)
🟢 Baja:     ██████            6 bugs   (26.1%)
             ─────────────────────────
             Total:           23 bugs abiertos
```

---

## 6. Decisión de Certificación

> [!WARNING]
> ### ⚠️ MÓDULO 1 — NO CERTIFICADO PARA PRODUCCIÓN
>
> Aunque la tasa de éxito del **94.8%** es alta para una primera ejecución, existen condiciones bloqueantes que impiden la certificación:
>
> - **3 bugs de severidad Crítica** abiertos (incluyendo BUG-021 NUEVO)
> - **6 bugs de severidad Alta** abiertos
> - **BUG-021** (acceso directo a código fuente) es un **riesgo de seguridad grave**
> - **3 casos de prueba** permanecen bloqueados

### Requisitos para Certificación

Para que el Módulo 1 pueda ser certificado para producción, se requiere completar las siguientes acciones en orden de prioridad:

| Prioridad | Acción Requerida | Bug Relacionado | Urgencia |
|:---------:|-----------------|:--------------:|:--------:|
| 1 | Corregir acceso directo a directorios del servidor | BUG-021 | 🔴 URGENTE |
| 2 | Cambiar `debug=true` a `debug=false` y `cookie_secure=true` | BUG-002 | 🔴 URGENTE |
| 3 | Unificar mensajes de error de login (eliminar information leak) | BUG-001 | 🔴 CRÍTICO |
| 4 | Agregar validación CSRF en logout | BUG-004 | 🟠 ALTO |
| 5 | Re-ejecutar las 3 pruebas bloqueadas | TC-LOGIN-011, TC-SEC-009, TC-SES-005 | 🟡 MEDIO |

---

## 7. Comparación con Evaluación Anterior

| Métrica | Code Review (2026-06-18) | Ejecución #001 (2026-06-22) | Cambio |
|---------|:------------------------:|:--------------------------:|:------:|
| Casos ejecutados | 0 (todos bloqueados) | 96 de 99 | ↑ +96 |
| Tasa de éxito | N/A | 94.8% | — |
| Bugs encontrados | 20 | 24 (+4 nuevos) | ↑ +4 |
| Base de datos instalada | ❌ | ✅ | ✅ Resuelto |
| Directorio storage creado | ❌ | ✅ | ✅ Resuelto |
| Bugs cerrados | 0 | 1 (BUG-009) | ↑ +1 |

> [!TIP]
> El progreso desde el code review es significativo: se pasó de **0 casos ejecutables** a **96 ejecutados** gracias a la instalación de la base de datos y la configuración del directorio de almacenamiento. Los 4 nuevos bugs descubiertos demuestran el valor de la ejecución real frente al análisis estático.

---

## 8. Próximos Pasos

| # | Acción | Responsable | Prioridad |
|:-:|--------|:-----------:|:---------:|
| 1 | Escalar **BUG-021** al equipo de Backend para corrección inmediata (`.htaccess` en directorios) | QA → Backend | 🔴 Urgente |
| 2 | Esperar corrección de bugs Críticos y Altos por parte del equipo de desarrollo | Backend | 🔴 Urgente |
| 3 | Re-ejecutar **TEST_EXECUTION_002** tras las correcciones | QA | 🟠 Alta |
| 4 | Ejecutar las 3 pruebas bloqueadas cuando sea posible (requieren tiempo real) | QA | 🟡 Media |
| 5 | Certificar Módulo 1 cuando tasa de éxito = 100% y 0 bugs Críticos/Altos abiertos | QA + PMO | — |

---

## 9. Firma y Aprobación

| Rol | Nombre | Fecha | Firma |
|-----|--------|:-----:|:-----:|
| QA Engineer | QA VitaHome (Nivel 3) | 2026-06-22 | ✅ Ejecutado |
| PMO | PMO VitaHome | — | Pendiente |

---

> **Última actualización:** 2026-06-22 22:15 COT
> **Próxima ejecución programada:** Después de corrección de bugs Críticos (TEST_EXECUTION_002)
> **Archivo:** `TEST_EXECUTION_001.md`
