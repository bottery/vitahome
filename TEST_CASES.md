# VitaHome MVP — Casos de Prueba (TEST_CASES.md)

> **Documento de Control de Calidad**
> Creado por: QA VitaHome (Nivel 3)
> Fecha: 2026-06-18
> Versión: 1.0
> Proyecto: VitaHome MVP 1.0 — Plataforma de Servicios Médicos Domiciliarios
> Alcance: Fase 0 (Core MVC) y Fase 1 (Autenticación Completa)

---

## Resumen Ejecutivo

| Categoría         | Cantidad | Ejecutados | Pasaron | Fallaron | Bloqueados |
|-------------------|----------|------------|---------|----------|------------|
| Login             | 15       | 0          | 0       | 0        | 15         |
| Registro          | 18       | 0          | 0       | 0        | 18         |
| Logout            | 4        | 0          | 0       | 0        | 4          |
| Navegación y Rutas| 8        | 0          | 0       | 0        | 8          |
| Seguridad         | 10       | 0          | 0       | 0        | 10         |
| Validaciones      | 12       | 0          | 0       | 0        | 12         |
| Sesión            | 6        | 0          | 0       | 0        | 6          |
| Base de Datos     | 8        | 0          | 0       | 0        | 8          |
| UI/Formularios    | 8        | 0          | 0       | 0        | 8          |
| Accesibilidad     | 5        | 0          | 0       | 0        | 5          |
| Responsive        | 5        | 0          | 0       | 0        | 5          |
| **TOTAL**         | **99**   | **0**      | **0**   | **0**    | **99**     |

> ⚠️ **TODOS los casos están BLOQUEADOS** pendiente de instalación de la base de datos en MySQL y despliegue del servidor de desarrollo Apache/XAMPP.

---

## Convenciones de Estado

| Estado      | Significado |
|-------------|-------------|
| PASÓ        | El caso de prueba se ejecutó y el resultado obtenido coincide con el esperado. |
| FALLÓ       | El caso de prueba se ejecutó y el resultado obtenido NO coincide con el esperado. |
| BLOQUEADO   | El caso de prueba no puede ejecutarse por una dependencia no resuelta. |

## Convenciones de Severidad

| Severidad | Significado |
|-----------|-------------|
| Crítica   | Bloquea funcionalidad esencial del sistema. Sin solución alternativa. |
| Alta      | Afecta funcionalidad importante. Existe solución alternativa limitada. |
| Media     | Afecta funcionalidad secundaria o experiencia del usuario. |
| Baja      | Problema cosmético o de mejora menor sin impacto funcional. |

---

## Entorno de Pruebas

| Parámetro              | Valor                                            |
|------------------------|--------------------------------------------------|
| Sistema Operativo      | Windows 10/11                                    |
| Servidor Web           | Apache 2.4+ (XAMPP)                              |
| PHP                    | 8.1+                                             |
| Base de Datos          | MySQL 8.0+ (pendiente de instalación)            |
| Navegador Principal    | Google Chrome 125+ / Edge 125+                   |
| URL Base               | http://localhost/VitaHome/public/                 |
| Ruta del Proyecto      | c:\xampp\htdocs\VitaHome\                        |

---

# 1. CATEGORÍA: LOGIN (15 Casos)

---

### TC-LOGIN-001: Login exitoso con usuario Paciente

**RESUMEN:**
Verificar que un usuario con rol Paciente (rol_id=1) puede iniciar sesión correctamente con credenciales válidas y es redirigido a su dashboard correspondiente.

**OBJETIVO:**
Validar el flujo completo de autenticación para el rol Paciente, incluyendo la creación de sesión, almacenamiento de datos de usuario y redirección al dashboard `paciente/dashboard`.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada en `config/database.php`.
2. Schema ejecutado (`database/schema.sql`).
3. Seeds de prueba ejecutados (`database/test_seeds.sql`).
4. Usuario paciente existente con:
   - Email: `paciente@vitahome.com`
   - Password: `Paciente2026!`
   - `email_verificado = 1`
   - `activo = 1`
   - `rol_id = 1`
5. Servidor Apache/XAMPP corriendo.
6. Sesión no iniciada (usuario no autenticado).

**PASOS:**
1. Abrir navegador y navegar a `http://localhost/VitaHome/public/index.php?route=auth/login`.
2. Verificar que el formulario de login se renderiza correctamente.
3. Ingresar en el campo "Correo electrónico": `paciente@vitahome.com`.
4. Ingresar en el campo "Contraseña": `Paciente2026!`.
5. Hacer clic en el botón "Iniciar Sesión".

**RESULTADO ESPERADO:**
1. El sistema valida las credenciales correctamente mediante `AuthService::login()`.
2. Se busca el usuario con `findActiveByEmail('paciente@vitahome.com')`.
3. `password_verify()` confirma la contraseña contra el hash BCrypt.
4. Se verifica `email_verificado = 1`.
5. Se crea la sesión con datos: `id`, `rol_id=1`, `email`, `nombre`, `apellido`, `avatar`, `email_verificado`, `rol_nombre`.
6. Se regenera el ID de sesión (`session_regenerate_id`).
7. Se establece fingerprint de seguridad (IP + User-Agent).
8. Se limpia el contador de rate limiting para la IP del cliente.
9. Se actualiza `ultimo_login` en la base de datos.
10. El usuario es redirigido a `paciente/dashboard`.
11. La cookie de sesión `VITAHOME_SESSION` está presente con atributos `httponly` y `samesite=Strict`.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada. Se requiere ejecutar `database/schema.sql` y `database/test_seeds.sql`.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
Priorizar la instalación de la base de datos MySQL y la ejecución de los scripts de schema y seeds para desbloquear este caso de prueba y todos los demás de la categoría Login.

---

### TC-LOGIN-002: Login exitoso con usuario Profesional

**RESUMEN:**
Verificar que un usuario con rol Profesional (rol_id=2) puede iniciar sesión correctamente y es redirigido a `profesional/dashboard`.

**OBJETIVO:**
Validar que el sistema resuelve correctamente el dashboard para el rol Profesional usando `config/roles.php['map_id_to_dashboard']` y que la sesión almacena `rol_id=2`.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Schema y seeds de prueba ejecutados.
3. Usuario profesional existente con:
   - Email: `profesional@vitahome.com`
   - Password: `Profesional2026!`
   - `email_verificado = 1`
   - `activo = 1`
   - `rol_id = 2`
4. Servidor Apache/XAMPP corriendo.
5. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/login`.
2. Ingresar email: `profesional@vitahome.com`.
3. Ingresar password: `Profesional2026!`.
4. Hacer clic en "Iniciar Sesión".

**RESULTADO ESPERADO:**
1. Login exitoso con los mismos pasos de validación que TC-LOGIN-001.
2. La sesión almacena `rol_id = 2`.
3. `SessionHelper::getDashboardRoute()` retorna `profesional/dashboard`.
4. El usuario es redirigido a `profesional/dashboard`.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada. Se requiere ejecutar `database/schema.sql` y `database/test_seeds.sql`.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
Ejecutar este caso inmediatamente después de TC-LOGIN-001 para validar la resolución de dashboard por rol.

---

### TC-LOGIN-003: Login exitoso con usuario Coordinador

**RESUMEN:**
Verificar que un usuario con rol Coordinador (rol_id=3) puede iniciar sesión correctamente y es redirigido a `coordinador/dashboard`.

**OBJETIVO:**
Validar la autenticación y redirección correcta para el rol Coordinador, el cual tiene permisos de administración.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Schema y seeds de prueba ejecutados.
3. Usuario coordinador existente con:
   - Email: `coordinador@vitahome.com`
   - Password: `Coordinador2026!`
   - `email_verificado = 1`
   - `activo = 1`
   - `rol_id = 3`
4. Servidor Apache/XAMPP corriendo.
5. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/login`.
2. Ingresar email: `coordinador@vitahome.com`.
3. Ingresar password: `Coordinador2026!`.
4. Hacer clic en "Iniciar Sesión".

**RESULTADO ESPERADO:**
1. Login exitoso.
2. La sesión almacena `rol_id = 3`.
3. `SessionHelper::getDashboardRoute()` retorna `coordinador/dashboard`.
4. El usuario es redirigido a `coordinador/dashboard`.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
Verificar que `config/roles.php` contiene el mapeo correcto para `rol_id=3 → coordinador/dashboard`.

---

### TC-LOGIN-004: Login exitoso con usuario Admin

**RESUMEN:**
Verificar que un usuario con rol Administrador (rol_id=4) puede iniciar sesión correctamente y es redirigido a `admin/dashboard`.

**OBJETIVO:**
Validar la autenticación y redirección para el rol de máximo privilegio del sistema.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Schema y seeds de prueba ejecutados.
3. Usuario admin existente con:
   - Email: `admin@vitahome.com`
   - Password: `VitaHome2026!`
   - `email_verificado = 1`
   - `activo = 1`
   - `rol_id = 4`
4. Servidor Apache/XAMPP corriendo.
5. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/login`.
2. Ingresar email: `admin@vitahome.com`.
3. Ingresar password: `VitaHome2026!`.
4. Hacer clic en "Iniciar Sesión".

**RESULTADO ESPERADO:**
1. Login exitoso.
2. La sesión almacena `rol_id = 4`.
3. `SessionHelper::getDashboardRoute()` retorna `admin/dashboard`.
4. El usuario es redirigido a `admin/dashboard`.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
Este caso es crítico para validar que el usuario con máximos privilegios puede acceder al sistema.

---

### TC-LOGIN-005: Login con email incorrecto (no registrado)

**RESUMEN:**
Verificar que el sistema rechaza un intento de login con un email que no existe en la base de datos, mostrando un mensaje de error genérico.

**OBJETIVO:**
Validar que el sistema no revela información sobre la existencia de cuentas (enumeración de usuarios) al usar un email no registrado, y que el contador de rate limiting se incrementa.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Schema y seeds ejecutados.
3. El email `noexiste@test.com` NO existe en la tabla `usuarios`.
4. Servidor Apache/XAMPP corriendo.
5. Sesión no iniciada.
6. No hay bloqueo por rate limiting activo para la IP del cliente.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/login`.
2. Ingresar email: `noexiste@test.com`.
3. Ingresar password: `CualquierPassword123`.
4. Hacer clic en "Iniciar Sesión".

**RESULTADO ESPERADO:**
1. `AuthService::login()` ejecuta `findActiveByEmail('noexiste@test.com')` que retorna `null`.
2. Se registra un intento fallido mediante `registerFailedAttempt($ip)`.
3. Se retorna `['success' => false, 'message' => 'Credenciales inválidas.']`.
4. El controlador ejecuta `$this->flash('error', 'Credenciales inválidas.')`.
5. El usuario es redirigido a `auth/login`.
6. Se muestra flash message de tipo error: "Credenciales inválidas."
7. **No se muestra** un mensaje específico como "El email no existe" (prevención de enumeración de usuarios).
8. No se crea ninguna sesión de usuario.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada. Se requiere que `findActiveByEmail()` pueda consultar la tabla `usuarios`.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Verificar que el mensaje de error es genérico y no revela si el email existe o no en el sistema.

---

### TC-LOGIN-006: Login con password incorrecto

**RESUMEN:**
Verificar que el sistema rechaza un intento de login con un email válido pero contraseña incorrecta, mostrando el mismo mensaje genérico que TC-LOGIN-005.

**OBJETIVO:**
Validar que `password_verify()` falla correctamente, que se incrementa el rate limiting, y que el mensaje de error es idéntico al de email incorrecto para prevenir enumeración.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Schema y seeds de prueba ejecutados.
3. Usuario `paciente@vitahome.com` existe con `activo=1`.
4. Servidor Apache/XAMPP corriendo.
5. Sesión no iniciada.
6. No hay bloqueo por rate limiting activo.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/login`.
2. Ingresar email: `paciente@vitahome.com`.
3. Ingresar password: `WrongPass123`.
4. Hacer clic en "Iniciar Sesión".

**RESULTADO ESPERADO:**
1. `findActiveByEmail('paciente@vitahome.com')` retorna el registro del usuario.
2. `password_verify('WrongPass123', $user['password_hash'])` retorna `false`.
3. Se registra un intento fallido via `registerFailedAttempt($ip)`.
4. Se retorna `['success' => false, 'message' => 'Credenciales inválidas.']`.
5. El usuario es redirigido a `auth/login` con flash message: "Credenciales inválidas."
6. El mensaje de error es **exactamente el mismo** que en TC-LOGIN-005.
7. No se crea sesión de usuario.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Comparar la respuesta exacta con TC-LOGIN-005 para confirmar que no hay fuga de información sobre la validez del email.

---

### TC-LOGIN-007: Login con campo email vacío

**RESUMEN:**
Verificar que el sistema valida que el campo email no esté vacío antes de intentar la autenticación.

**OBJETIVO:**
Validar la regla de validación `required` aplicada al campo email en `AuthService::validateLoginInput()`.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.
3. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/login`.
2. Dejar el campo "Correo electrónico" vacío.
3. Ingresar password: `CualquierPassword`.
4. Hacer clic en "Iniciar Sesión".

**RESULTADO ESPERADO:**
1. `ValidationHelper::validate()` detecta que el campo `email` está vacío.
2. Se aplica la regla `required` y se genera el error: "El campo correo electrónico es obligatorio."
3. `AuthService::login()` retorna `['success' => false, 'message' => 'El campo correo electrónico es obligatorio.']`.
4. El usuario es redirigido a `auth/login` con el mensaje de error.
5. **No se incrementa** el contador de rate limiting (la validación falla antes de buscar en BD).
6. No se crea sesión.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada. Aunque la validación es previa a la consulta BD, el flujo completo requiere que la aplicación arranque con la conexión configurada.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Verificar que el atributo `required` del HTML también está presente como validación del lado del cliente (`<input ... required>`), la cual está confirmada en el código fuente de la vista `views/auth/login.php` línea 96.

---

### TC-LOGIN-008: Login con campo password vacío

**RESUMEN:**
Verificar que el sistema valida que el campo password no esté vacío antes de intentar la autenticación.

**OBJETIVO:**
Validar la regla de validación `required` aplicada al campo password en `AuthService::validateLoginInput()`.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.
3. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/login`.
2. Ingresar email: `paciente@vitahome.com`.
3. Dejar el campo "Contraseña" vacío.
4. Hacer clic en "Iniciar Sesión".

**RESULTADO ESPERADO:**
1. `ValidationHelper::validate()` detecta que el campo `password` está vacío.
2. Se aplica la regla `required` y se genera el error: "El campo contraseña es obligatorio."
3. `AuthService::login()` retorna `['success' => false, 'message' => 'El campo contraseña es obligatorio.']`.
4. El usuario es redirigido a `auth/login` con el mensaje de error.
5. No se incrementa el contador de rate limiting.
6. No se crea sesión.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
El atributo HTML `required` en la vista debería prevenir el envío sin password en el lado del cliente (confirmado en `views/auth/login.php` línea 128), pero la validación server-side es igualmente necesaria.

---

### TC-LOGIN-009: Login con ambos campos vacíos

**RESUMEN:**
Verificar que el sistema muestra errores de validación para ambos campos cuando se envía el formulario completamente vacío.

**OBJETIVO:**
Validar que `ValidationHelper::validate()` genera errores para todos los campos obligatorios y que se muestra al menos el primer error al usuario.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.
3. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/login`.
2. Dejar el campo "Correo electrónico" vacío.
3. Dejar el campo "Contraseña" vacío.
4. Desactivar validación HTML del navegador (atributo `novalidate` ya está presente en el form según `views/auth/login.php` línea 72).
5. Hacer clic en "Iniciar Sesión".

**RESULTADO ESPERADO:**
1. `ValidationHelper::validate()` detecta ambos campos vacíos.
2. Se generan los errores:
   - "El campo correo electrónico es obligatorio."
   - "El campo contraseña es obligatorio."
3. `AuthService::login()` retorna el primer error de la lista: "El campo correo electrónico es obligatorio."
4. El usuario es redirigido a `auth/login` con el mensaje de error.
5. No se incrementa el contador de rate limiting.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Considerar mostrar **todos** los errores de validación simultáneamente en lugar de solo el primero, para mejorar la experiencia del usuario.

---

### TC-LOGIN-010: Rate limiting — 5 intentos fallidos consecutivos

**RESUMEN:**
Verificar que después de 5 intentos fallidos de login desde la misma IP, el sistema bloquea nuevos intentos durante 15 minutos.

**OBJETIVO:**
Validar el mecanismo de rate limiting basado en archivos (`storage/rate_limits/`) implementado en `AuthService`, con `MAX_ATTEMPTS=5` y `LOCKOUT_SECONDS=900`.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Schema y seeds ejecutados.
3. Usuario `paciente@vitahome.com` existe.
4. Servidor Apache/XAMPP corriendo.
5. No hay bloqueo previo de rate limiting (directorio `storage/rate_limits/` limpio).
6. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/login`.
2. **Intento 1:** Ingresar email `paciente@vitahome.com`, password `Wrong1!`, hacer clic en "Iniciar Sesión". Verificar mensaje "Credenciales inválidas."
3. **Intento 2:** Repetir con password `Wrong2!`. Verificar mensaje "Credenciales inválidas."
4. **Intento 3:** Repetir con password `Wrong3!`. Verificar mensaje "Credenciales inválidas."
5. **Intento 4:** Repetir con password `Wrong4!`. Verificar mensaje "Credenciales inválidas."
6. **Intento 5:** Repetir con password `Wrong5!`. Verificar mensaje "Credenciales inválidas."
7. **Intento 6:** Ingresar la contraseña **correcta** `Paciente2026!` y hacer clic en "Iniciar Sesión".

**RESULTADO ESPERADO:**
1. Los intentos 1-5 retornan "Credenciales inválidas." y se registran en un archivo JSON en `storage/rate_limits/`.
2. El archivo de rate limit contiene `{"count": 5, "first_attempt": <timestamp>, "last_attempt": <timestamp>}`.
3. En el intento 6, `isRateLimited($ip)` retorna `true` porque `count >= MAX_ATTEMPTS` y no han pasado 15 minutos.
4. El sistema retorna: "Demasiados intentos fallidos. Intente de nuevo en X minutos." donde X son los minutos restantes del bloqueo.
5. **Incluso con credenciales correctas**, el login es rechazado durante el período de bloqueo.
6. No se crea sesión.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada. Además, se requiere verificar la escritura en `storage/rate_limits/`.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
Verificar que el directorio `storage/rate_limits/` tiene permisos de escritura. El rate limiting es file-based, por lo que los permisos del sistema de archivos son críticos.

---

### TC-LOGIN-011: Rate limiting — esperar expiración del bloqueo

**RESUMEN:**
Verificar que después de que expira el período de bloqueo de 15 minutos, el usuario puede intentar iniciar sesión nuevamente.

**OBJETIVO:**
Validar que la ventana de tiempo (`LOCKOUT_SECONDS=900`) se evalúa correctamente y que los intentos expirados son limpiados.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Rate limiting activado previamente (TC-LOGIN-010 ejecutado).
3. Han transcurrido más de 15 minutos desde el primer intento fallido registrado en el archivo de rate limit.
4. Servidor Apache/XAMPP corriendo.
5. Sesión no iniciada.

**PASOS:**
1. Esperar 15 minutos después de la activación del bloqueo (o modificar manualmente el timestamp `first_attempt` en el archivo JSON de rate limit para simular la expiración).
2. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/login`.
3. Ingresar email: `paciente@vitahome.com`.
4. Ingresar password: `Paciente2026!`.
5. Hacer clic en "Iniciar Sesión".

**RESULTADO ESPERADO:**
1. `isRateLimited($ip)` evalúa `time() - data['first_attempt'] > 900` y retorna `true`, lo cual activa la limpieza via `clearAttempts($ip)`.
2. El archivo de rate limit es eliminado.
3. `isRateLimited($ip)` retorna `false`.
4. El login procede normalmente.
5. Con credenciales correctas, el login es exitoso.
6. El usuario es redirigido a `paciente/dashboard`.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada. Depende de TC-LOGIN-010.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Implementar un test automatizado que modifique el timestamp del archivo de rate limit para no tener que esperar 15 minutos reales.

---

### TC-LOGIN-012: Login con email no verificado (email_verificado=0)

**RESUMEN:**
Verificar que un usuario con email no verificado (`email_verificado=0`) no puede iniciar sesión y recibe un mensaje indicando que debe verificar su correo.

**OBJETIVO:**
Validar la verificación de `email_verificado` en `AuthService::login()` (líneas 127-134 de `AuthService.php`) y documentar el bug de fuga de información (BUG-001).

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Crear un usuario de prueba con:
   - Email: `noverificado@test.com`
   - Password hash válido para `Test2026!`
   - `email_verificado = 0`
   - `activo = 1`
3. Servidor Apache/XAMPP corriendo.
4. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/login`.
2. Ingresar email: `noverificado@test.com`.
3. Ingresar password: `Test2026!`.
4. Hacer clic en "Iniciar Sesión".

**RESULTADO ESPERADO:**
1. `findActiveByEmail()` retorna el usuario.
2. `password_verify()` retorna `true`.
3. La verificación `!(bool) $user['email_verificado']` detecta que el email no está verificado.
4. Se retorna: `['success' => false, 'message' => 'Debe verificar su correo electrónico antes de iniciar sesión.']`.
5. El usuario es redirigido a `auth/login` con el mensaje de verificación.
6. No se crea sesión.

> ⚠️ **NOTA (BUG-001):** Este mensaje revela que el email SÍ existe en el sistema y que la contraseña es correcta. Un atacante podría distinguir entre "email no existe", "password incorrecto" y "email no verificado". Se recomienda usar el mensaje genérico "Credenciales inválidas." y enviar un correo de recordatorio de verificación en segundo plano.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada. Se requiere crear usuario de prueba con `email_verificado=0`.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Reportar BUG-001: El mensaje diferenciado para email no verificado constituye una fuga de información. Cambiar a mensaje genérico y notificar por correo internamente.

---

### TC-LOGIN-013: Login con usuario inactivo (activo=0)

**RESUMEN:**
Verificar que un usuario desactivado (`activo=0`) no puede iniciar sesión y recibe un mensaje genérico.

**OBJETIVO:**
Validar que `findActiveByEmail()` solo retorna usuarios con `activo=1`, por lo que un usuario inactivo es tratado como si no existiera.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Crear un usuario de prueba con:
   - Email: `inactivo@test.com`
   - Password hash válido para `Test2026!`
   - `activo = 0`
   - `email_verificado = 1`
3. Servidor Apache/XAMPP corriendo.
4. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/login`.
2. Ingresar email: `inactivo@test.com`.
3. Ingresar password: `Test2026!`.
4. Hacer clic en "Iniciar Sesión".

**RESULTADO ESPERADO:**
1. `findActiveByEmail('inactivo@test.com')` retorna `null` porque el usuario tiene `activo=0`.
2. Se registra un intento fallido.
3. Se retorna: `['success' => false, 'message' => 'Credenciales inválidas.']`.
4. El usuario es redirigido a `auth/login` con mensaje genérico.
5. El mensaje es **idéntico** al de email no existente (TC-LOGIN-005), sin revelar que la cuenta está desactivada.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada. Se requiere crear usuario de prueba con `activo=0`.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Este comportamiento es correcto desde el punto de vista de seguridad: no revelar el estado de la cuenta.

---

### TC-LOGIN-014: Login preserva campo email después de error

**RESUMEN:**
Verificar que cuando el login falla, el campo email retiene su valor para que el usuario no tenga que volver a escribirlo.

**OBJETIVO:**
Validar el flujo de flash data: `AuthController::login()` almacena `old_email` en flash, y la vista `login.php` lo lee para repoblar el campo.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.
3. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/login`.
2. Ingresar email: `paciente@vitahome.com`.
3. Ingresar password: `PasswordIncorrecto123`.
4. Hacer clic en "Iniciar Sesión".
5. Verificar la página de login recargada.

**RESULTADO ESPERADO:**
1. El login falla con "Credenciales inválidas."
2. `AuthController::login()` ejecuta `$this->flash('old_email', $email)` (línea 127 de `AuthController.php`).
3. El usuario es redirigido a `auth/login`.
4. En la vista `login.php`, `$old['email']` contiene `paciente@vitahome.com`.
5. El campo email muestra el valor: `paciente@vitahome.com` (via `value="<?= \Core\View::eAttr($old['email'] ?? '') ?>"` en línea 94).
6. El campo password está **vacío** (no se almacenan contraseñas en flash data).

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada. Requiere flujo completo de login → redirect → re-render.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Verificar que `\Core\View::eAttr()` escapa correctamente el valor del email para prevenir XSS en el atributo `value`.

---

### TC-LOGIN-015: Validación de CSRF token en formulario de login

**RESUMEN:**
Verificar que el formulario de login es rechazado si no incluye un token CSRF válido o si el token ha sido manipulado.

**OBJETIVO:**
Validar la protección CSRF implementada en `AuthController::login()` mediante `Csrf::isValid()` (líneas 106-108 de `AuthController.php`).

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.
3. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/login`.
2. Abrir las DevTools del navegador (F12).
3. Localizar el campo hidden `<input type="hidden" name="csrf_token" value="...">`.
4. **Escenario A:** Eliminar el campo hidden `csrf_token` del DOM.
5. Ingresar email y password válidos.
6. Hacer clic en "Iniciar Sesión".
7. **Escenario B:** Restaurar el campo pero modificar su valor a `token_invalido_12345`.
8. Hacer clic en "Iniciar Sesión".

**RESULTADO ESPERADO:**
1. **Escenario A (sin token):**
   - `$_POST['csrf_token']` no está presente.
   - `Csrf::isValid()` retorna `false` (línea 119: `empty($submittedToken)`).
   - `AuthController::login()` ejecuta `$this->redirectWith('auth/login', 'error', 'Token de seguridad inválido. Intente de nuevo.')`.
   - El usuario ve: "Token de seguridad inválido. Intente de nuevo."
2. **Escenario B (token manipulado):**
   - `hash_equals($storedToken, $submittedToken)` retorna `false`.
   - Mismo comportamiento que Escenario A.
3. En ambos casos: no se intenta autenticación, no se crea sesión.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada. Se requiere que la aplicación arranque completamente para generar el token CSRF en la sesión.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
Este es un control de seguridad fundamental. La verificación CSRF debe funcionar correctamente antes del despliegue.

---

# 2. CATEGORÍA: REGISTRO (18 Casos)

---

### TC-REG-001: Registro exitoso con datos válidos completos

**RESUMEN:**
Verificar el flujo completo de registro de un nuevo paciente con todos los campos (obligatorios y opcionales) correctamente diligenciados.

**OBJETIVO:**
Validar que `AuthController::register()` crea un usuario con `rol_id=1`, `activo=1`, `email_verificado=0`, y un registro asociado en la tabla `pacientes`, todo dentro de una transacción de base de datos.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Schema ejecutado.
3. El email `nuevopaciente@test.com` NO existe en la tabla `usuarios`.
4. El documento `9876543210` NO existe en la tabla `usuarios`.
5. Servidor Apache/XAMPP corriendo.
6. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/registro`.
2. Completar los campos:
   - Nombre: `María`
   - Apellido: `García López`
   - Tipo de Documento: `CC - Cédula de Ciudadanía`
   - Número de Documento: `9876543210`
   - Teléfono: `3001234567`
   - Correo electrónico: `nuevopaciente@test.com`
   - Contraseña: `MiPassword2026!`
   - Confirmar Contraseña: `MiPassword2026!`
   - Aceptar Términos y Condiciones: ✔ (checked)
3. Hacer clic en "Crear Mi Cuenta".

**RESULTADO ESPERADO:**
1. `Csrf::isValid()` retorna `true`.
2. `collectRegistrationInput()` recopila todos los campos.
3. `validateRegistrationInput()` retorna array vacío (sin errores).
4. `checkUniqueness()` confirma que email y documento son únicos.
5. Se inicia transacción: `$this->usuarioModel->beginTransaction()`.
6. Se crea usuario con:
   - `rol_id = 1` (hardcoded en línea 203)
   - `email = nuevopaciente@test.com` (convertido a lowercase)
   - `password_hash` = BCrypt con cost=12
   - `activo = 1`
   - `email_verificado = 0`
   - `token_verificacion` = 64 chars hex
   - `telefono = 3001234567`
7. Se crea registro en `pacientes` con `usuario_id` del usuario recién creado.
8. Se ejecuta `commit()`.
9. Se regenera CSRF.
10. Se redirige a `auth/login` con flash success: "Cuenta creada exitosamente. Revise su correo electrónico para verificar su cuenta."
11. La página de login muestra el mensaje de éxito.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada. Se requiere schema con tablas `usuarios` y `pacientes`.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
Verificar en BD que el `password_hash` comienza con `$2y$12$` confirmando BCrypt con cost=12.

---

### TC-REG-002: Registro exitoso con solo campos obligatorios

**RESUMEN:**
Verificar que el registro funciona correctamente cuando solo se completan los campos obligatorios, dejando el campo teléfono vacío.

**OBJETIVO:**
Validar que los campos opcionales (teléfono) se almacenan como `NULL` en la base de datos y que la ausencia de datos opcionales no genera errores.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. El email `soloobligatorios@test.com` NO existe.
3. El documento `1112223334` NO existe.
4. Servidor Apache/XAMPP corriendo.
5. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/registro`.
2. Completar solo campos obligatorios:
   - Nombre: `Juan`
   - Apellido: `Pérez`
   - Tipo de Documento: `CC`
   - Número de Documento: `1112223334`
   - Correo electrónico: `soloobligatorios@test.com`
   - Contraseña: `Valida2026!`
   - Confirmar Contraseña: `Valida2026!`
   - Aceptar Términos: ✔
3. Dejar "Teléfono" vacío.
4. Hacer clic en "Crear Mi Cuenta".

**RESULTADO ESPERADO:**
1. Validación pasa correctamente (teléfono vacío no genera error porque no tiene regla `required`).
2. Se crea usuario con `telefono = NULL` (línea 208: `$data['telefono'] ?: null`).
3. Se crea registro en `pacientes`.
4. Redirect a `auth/login` con mensaje de éxito.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
Verificar en BD que el campo `telefono` es efectivamente `NULL` y no una cadena vacía `""`.

---

### TC-REG-003: Registro con email duplicado

**RESUMEN:**
Verificar que el sistema rechaza el registro cuando el email ya existe en la base de datos.

**OBJETIVO:**
Validar la verificación de unicidad de email implementada en `AuthController::checkUniqueness()` mediante `$this->usuarioModel->emailExists()`.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Seeds de prueba ejecutados.
3. Email `paciente@vitahome.com` ya existe en la tabla `usuarios`.
4. Servidor Apache/XAMPP corriendo.
5. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/registro`.
2. Completar todos los campos con datos válidos.
3. Usar email: `paciente@vitahome.com` (ya registrado).
4. Hacer clic en "Crear Mi Cuenta".

**RESULTADO ESPERADO:**
1. La validación de formato pasa (email tiene formato válido).
2. `checkUniqueness()` llama a `$this->usuarioModel->emailExists('paciente@vitahome.com')` que retorna `true`.
3. Se retorna el error: "Este correo electrónico ya está registrado."
4. Se ejecuta `flashOldInput($data)` para repoblar el formulario (excepto contraseñas).
5. Se redirige a `auth/registro` con flash error.
6. Los campos del formulario retienen sus valores previos.
7. Los campos password y password_confirm están vacíos.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada. Se requiere la función `emailExists()` del modelo `Usuario`.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Verificar que el constraint UNIQUE en la columna `email` de la tabla `usuarios` también previene duplicados a nivel de BD.

---

### TC-REG-004: Registro con documento duplicado

**RESUMEN:**
Verificar que el sistema rechaza el registro cuando el número de documento ya existe en la base de datos.

**OBJETIVO:**
Validar la verificación de unicidad de documento implementada en `AuthController::checkUniqueness()` mediante `$this->usuarioModel->documentoExists()`.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Seeds de prueba ejecutados.
3. Documento `1001234567` ya existe en la tabla `usuarios`.
4. Servidor Apache/XAMPP corriendo.
5. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/registro`.
2. Completar todos los campos con datos válidos y un email nuevo.
3. Usar documento_numero: `1001234567` (ya registrado).
4. Hacer clic en "Crear Mi Cuenta".

**RESULTADO ESPERADO:**
1. La validación de formato pasa.
2. `emailExists()` retorna `false` (email nuevo).
3. `documentoExists('1001234567')` retorna `true`.
4. Se retorna: "Este número de documento ya está registrado."
5. Se ejecuta `flashOldInput($data)`.
6. Se redirige a `auth/registro` con flash error.
7. Los campos retienen valores excepto contraseñas.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Verificar que el constraint UNIQUE en `documento_numero` de la tabla `usuarios` también previene duplicados a nivel de BD.

---

### TC-REG-005: Registro con password que no cumple complejidad

**RESUMEN:**
Verificar que el sistema rechaza contraseñas que no cumplen los requisitos mínimos de complejidad.

**OBJETIVO:**
Validar la regla `passwordStrength` de `ValidationHelper` que requiere mínimo 8 caracteres, 1 mayúscula, 1 minúscula y 1 dígito.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.
3. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/registro`.
2. Completar todos los campos válidos excepto:
   - Contraseña: `12345678` (sin mayúscula, sin minúscula).
   - Confirmar Contraseña: `12345678`.
3. Hacer clic en "Crear Mi Cuenta".

**RESULTADO ESPERADO:**
1. `ValidationHelper::passwordStrength('12345678')` retorna `false` (falla en `preg_match('/[A-Z]/', ...)` y `preg_match('/[a-z]/', ...)`).
2. Se genera el error: "La contraseña debe tener mínimo 8 caracteres, 1 mayúscula, 1 minúscula y 1 número."
3. Se redirige a `auth/registro` con flash error.
4. Los campos se repoblan excepto contraseñas.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Probar también variaciones: `abcdefgh` (sin mayúscula ni dígito), `ABCDEFGH` (sin minúscula ni dígito), `Abcdefg` (< 8 chars).

---

### TC-REG-006: Registro con confirmación de password que no coincide

**RESUMEN:**
Verificar que el sistema rechaza el registro cuando la confirmación de contraseña no coincide con la contraseña original.

**OBJETIVO:**
Validar la regla `match:password` aplicada al campo `password_confirm` en `ValidationHelper`.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.
3. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/registro`.
2. Completar todos los campos válidos.
3. Contraseña: `Valida2026!`.
4. Confirmar Contraseña: `Diferente2026!`.
5. Hacer clic en "Crear Mi Cuenta".

**RESULTADO ESPERADO:**
1. La regla `match:password` en `ValidationHelper::applyRule()` compara `$value` (`Diferente2026!`) con `$data['password']` (`Valida2026!`).
2. `$value !== $otherValue` es `true`.
3. Se genera el error: "El campo confirmación de contraseña no coincide."
4. Se redirige a `auth/registro` con flash error.
5. Los campos se repoblan excepto ambas contraseñas.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Verificar que tanto el campo `password` como `password_confirm` se limpian al repoblar (confirmado en `flashOldInput()` línea 430 de `AuthController.php`).

---

### TC-REG-007: Registro con email en formato inválido

**RESUMEN:**
Verificar que el sistema rechaza emails con formato inválido.

**OBJETIVO:**
Validar la regla `email` de `ValidationHelper` que usa `FILTER_VALIDATE_EMAIL`.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.
3. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/registro`.
2. Completar todos los campos válidos.
3. Correo electrónico: `noesunEmail` (sin @ ni dominio).
4. Hacer clic en "Crear Mi Cuenta".

**RESULTADO ESPERADO:**
1. `ValidationHelper::email('noesunEmail')` ejecuta `filter_var('noesunEmail', FILTER_VALIDATE_EMAIL)` que retorna `false`.
2. Se genera el error: "El campo correo electrónico debe ser un email válido."
3. Se redirige a `auth/registro` con flash error.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Probar también variaciones: `usuario@`, `@dominio.com`, `usuario@dominio`, `usuario @dominio.com`.

---

### TC-REG-008: Registro con nombre vacío

**RESUMEN:**
Verificar que el sistema rechaza el registro cuando el campo nombre está vacío.

**OBJETIVO:**
Validar la regla `required` aplicada al campo `nombre` en la validación de registro.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.
3. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/registro`.
2. Dejar el campo "Nombre" vacío.
3. Completar todos los demás campos correctamente.
4. Hacer clic en "Crear Mi Cuenta".

**RESULTADO ESPERADO:**
1. `ValidationHelper::required(null)` o `ValidationHelper::required('')` retorna `false`.
2. Se genera el error: "El campo nombre es obligatorio."
3. Se redirige a `auth/registro` con flash error.
4. Los demás campos se repoblan excepto contraseñas.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
El campo tiene `required` en HTML (línea 124 de `register.php`) y `autofocus`, por lo que el navegador debería prevenir el envío vacío. La validación server-side es el respaldo.

---

### TC-REG-009: Registro con apellido vacío

**RESUMEN:**
Verificar que el sistema rechaza el registro cuando el campo apellido está vacío.

**OBJETIVO:**
Validar la regla `required` aplicada al campo `apellido` en la validación de registro.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.
3. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/registro`.
2. Completar todos los campos correctamente.
3. Dejar el campo "Apellido" vacío.
4. Hacer clic en "Crear Mi Cuenta".

**RESULTADO ESPERADO:**
1. `ValidationHelper::required('')` retorna `false` para el campo `apellido`.
2. Se genera el error: "El campo apellido es obligatorio."
3. Se redirige a `auth/registro` con flash error.
4. Los demás campos se repoblan.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
El campo tiene `required` en HTML (línea 149 de `register.php`).

---

### TC-REG-010: Registro con tipo de documento inválido

**RESUMEN:**
Verificar que el sistema rechaza un tipo de documento que no está en la lista ENUM permitida.

**OBJETIVO:**
Validar la regla `documentoTipo` de `ValidationHelper` que verifica contra la lista `['CC', 'CE', 'TI', 'PP', 'RC', 'NIT', 'PA']`.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.
3. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/registro`.
2. Completar todos los campos correctamente.
3. Modificar el valor del `<select>` de tipo de documento via DevTools para enviar `INVALID`.
4. Hacer clic en "Crear Mi Cuenta".

**RESULTADO ESPERADO:**
1. `ValidationHelper::documentoTipo('INVALID')` ejecuta `in_array('INVALID', ['CC', 'CE', 'TI', 'PP', 'RC', 'NIT', 'PA'], true)` que retorna `false`.
2. Se genera el error: "El tipo de documento no es válido."
3. Se redirige a `auth/registro` con flash error.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Esta validación server-side es especialmente importante porque el campo es un `<select>` que podría ser manipulado via DevTools.

---

### TC-REG-011: Registro con número de documento corto (< 4 caracteres)

**RESUMEN:**
Verificar que el sistema rechaza un número de documento con menos de 4 caracteres.

**OBJETIVO:**
Validar la regla `documento` de `ValidationHelper` que requiere entre 4 y 20 caracteres alfanuméricos.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.
3. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/registro`.
2. Completar todos los campos correctamente.
3. Número de Documento: `12` (solo 2 caracteres).
4. Hacer clic en "Crear Mi Cuenta".

**RESULTADO ESPERADO:**
1. `ValidationHelper::documento('12')` ejecuta `preg_match('/^[a-zA-Z0-9\-]{4,20}$/', '12')` que retorna `false` (longitud < 4).
2. Se genera el error: "El campo número de documento debe ser un número de documento válido."
3. Se redirige a `auth/registro` con flash error.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Probar también con exactamente 4 caracteres (caso borde: debe pasar) y con 21 caracteres (debe fallar).

---

### TC-REG-012: Registro con nombre > 100 caracteres

**RESUMEN:**
Verificar que el sistema rechaza un nombre que excede la longitud máxima permitida de 100 caracteres.

**OBJETIVO:**
Validar la regla `maxLength:100` aplicada al campo `nombre` en la validación de registro.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.
3. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/registro`.
2. Completar todos los campos correctamente.
3. En "Nombre": ingresar una cadena de 101 caracteres (ej: `A` repetida 101 veces).
4. Hacer clic en "Crear Mi Cuenta".

**RESULTADO ESPERADO:**
1. `ValidationHelper::maxLength($nombre, 100)` ejecuta `mb_strlen($nombre, 'UTF-8') <= 100` que retorna `false` (101 > 100).
2. Se genera el error: "El campo nombre no puede exceder 100 caracteres."
3. Se redirige a `auth/registro` con flash error.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
El campo HTML tiene `maxlength="100"` (línea 125 de `register.php`) que limita la entrada del lado del cliente, pero la validación server-side es necesaria.

---

### TC-REG-013: Registro con email > 255 caracteres

**RESUMEN:**
Verificar que el sistema rechaza un email que excede la longitud máxima permitida de 255 caracteres.

**OBJETIVO:**
Validar la regla `maxLength:255` aplicada al campo `email` en la validación de registro.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.
3. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/registro`.
2. Completar todos los campos correctamente.
3. En "Correo electrónico": ingresar un email de 256 caracteres (ej: `aaaa...aaa@dominio.com` donde la parte local tiene 244+ caracteres).
4. Hacer clic en "Crear Mi Cuenta".

**RESULTADO ESPERADO:**
1. `ValidationHelper::maxLength($email, 255)` retorna `false`.
2. Se genera el error: "El campo correo electrónico no puede exceder 255 caracteres."
3. Se redirige a `auth/registro` con flash error.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
El campo HTML tiene `maxlength="255"` (línea 273 de `register.php`).

---

### TC-REG-014: Registro con teléfono en formato inválido

**RESUMEN:**
Verificar que el sistema rechaza un número de teléfono con formato inválido (letras, caracteres especiales).

**OBJETIVO:**
Validar la validación condicional de teléfono implementada en `validateRegistrationInput()`: solo se valida si no está vacío, y si tiene valor, debe cumplir el patrón `^\+?\d{7,15}$`.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.
3. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/registro`.
2. Completar todos los campos correctamente.
3. En "Teléfono": ingresar `abc123` (contiene letras).
4. Hacer clic en "Crear Mi Cuenta".

**RESULTADO ESPERADO:**
1. El campo teléfono no es `required`, pero tiene un valor no vacío.
2. `ValidationHelper::telefono('abc123')` se ejecuta porque `!empty($data['telefono'])`.
3. Después de limpiar, `preg_match('/^\+?\d{7,15}$/', 'abc123')` retorna `false`.
4. Se genera el error: "El teléfono no tiene un formato válido."
5. Se redirige a `auth/registro` con flash error.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Probar variaciones: `12345` (< 7 dígitos), `+5730012345678901` (> 15 dígitos), `+573001234567` (formato válido colombiano).

---

### TC-REG-015: Registro verifica que rol_id siempre es 1 (hardcoded)

**RESUMEN:**
Verificar que aunque se manipule el campo hidden `rol_id` del formulario, el usuario siempre se crea con `rol_id=1` (Paciente).

**OBJETIVO:**
Validar que el `rol_id` está hardcodeado en `AuthController::register()` línea 203 (`'rol_id' => 1`) y no se lee del POST data.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.
3. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/registro`.
2. Abrir DevTools (F12).
3. Localizar `<input type="hidden" name="rol_id" value="1">` (línea 101 de `register.php`).
4. Modificar el `value` a `4` (Admin).
5. Completar todos los campos del formulario correctamente.
6. Hacer clic en "Crear Mi Cuenta".
7. Verificar en la base de datos el `rol_id` del usuario creado.

**RESULTADO ESPERADO:**
1. El campo POST `rol_id=4` es enviado al servidor.
2. Sin embargo, `AuthController::register()` ignora el valor del POST para `rol_id`.
3. En `$this->usuarioModel->create(...)`, `rol_id` es hardcodeado como `1` (línea 203).
4. El usuario se crea con `rol_id = 1` (Paciente), **no** con `rol_id = 4` (Admin).
5. La escalación de privilegios via manipulación del formulario es imposible.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada. Se requiere verificar el valor en BD después del INSERT.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
Este es un control de seguridad crítico. Considerar eliminar el campo hidden `rol_id` del formulario ya que no se usa y podría confundir en auditorías de seguridad.

---

### TC-REG-016: Registro preserva campos después de error

**RESUMEN:**
Verificar que cuando el registro falla por validación, todos los campos excepto las contraseñas retienen sus valores previos.

**OBJETIVO:**
Validar la función `flashOldInput()` de `AuthController` que almacena los datos del formulario en flash data para repoblar en el siguiente request, excluyendo `password` y `password_confirm`.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.
3. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/registro`.
2. Completar los campos:
   - Nombre: `Ana María`
   - Apellido: `Rodríguez`
   - Tipo de Documento: `CC`
   - Número de Documento: `5554443332`
   - Teléfono: `3109876543`
   - Email: `anatest@test.com`
   - Contraseña: `12345` (inválida — muy corta)
   - Confirmar Contraseña: `12345`
3. Hacer clic en "Crear Mi Cuenta".
4. Verificar los campos del formulario en la página recargada.

**RESULTADO ESPERADO:**
1. La validación falla por contraseña insegura.
2. `flashOldInput($data)` almacena los datos con el prefijo `old_` para cada campo (líneas 432-434).
3. `unset($data['password'], $data['password_confirm'])` excluye las contraseñas (línea 430).
4. En el formulario recargado:
   - Nombre: `Ana María` ✔ (repoblado)
   - Apellido: `Rodríguez` ✔ (repoblado)
   - Tipo de Documento: `CC` ✔ (selected)
   - Número de Documento: `5554443332` ✔ (repoblado)
   - Teléfono: `3109876543` ✔ (repoblado)
   - Email: `anatest@test.com` ✔ (repoblado)
   - Contraseña: `` (vacío) ✔
   - Confirmar Contraseña: `` (vacío) ✔

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Verificar que `\Core\View::eAttr()` escapa correctamente todos los valores repoblados para prevenir XSS.

---

### TC-REG-017: Validación de CSRF token en formulario de registro

**RESUMEN:**
Verificar que el formulario de registro es rechazado si no incluye un token CSRF válido.

**OBJETIVO:**
Validar la protección CSRF en `AuthController::register()` líneas 172-174.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.
3. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/registro`.
2. Abrir DevTools (F12).
3. Eliminar el campo hidden `csrf_token` del DOM.
4. Completar todos los campos correctamente.
5. Hacer clic en "Crear Mi Cuenta".

**RESULTADO ESPERADO:**
1. `$_POST['csrf_token']` no está presente.
2. `Csrf::isValid()` retorna `false`.
3. `AuthController::register()` ejecuta `$this->redirectWith('auth/registro', 'error', 'Token de seguridad inválido. Intente de nuevo.')`.
4. El usuario ve el mensaje: "Token de seguridad inválido. Intente de nuevo."
5. No se crea ningún usuario en la BD.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
La protección CSRF en el registro es esencial para prevenir la creación de cuentas fraudulentas.

---

### TC-REG-018: Registro con checkbox de términos no aceptado

**RESUMEN:**
Verificar que el sistema rechaza el registro si el usuario no acepta los términos y condiciones.

**OBJETIVO:**
Validar que el checkbox de términos y condiciones es validado server-side antes de crear la cuenta.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.
3. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/registro`.
2. Completar todos los campos correctamente.
3. **NO** marcar el checkbox "Acepto los Términos y Condiciones".
4. Hacer clic en "Crear Mi Cuenta".

**RESULTADO ESPERADO:**
1. El campo `terms` no se envía en el POST (checkbox no marcado no envía valor).
2. La validación del lado del cliente debería bloquear el envío (el checkbox tiene `required` en línea 394 de `register.php`).
3. Si se bypasea la validación HTML (removeAttribute `required`), el server-side debería validar y rechazar.
4. Se muestra un error indicando que debe aceptar los términos.
5. No se crea usuario en BD.

> **NOTA:** Actualmente el controller `AuthController::register()` no incluye validación explícita del campo `terms` en `validateRegistrationInput()`. La protección actual es solo HTML `required`. Se recomienda agregar validación server-side.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada. Además, se necesita verificar si existe validación server-side para el campo `terms`.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Agregar validación server-side para el campo `terms` en `validateRegistrationInput()` con la regla `'terms' => 'required'` para prevenir bypass de la validación HTML.

---

# 3. CATEGORÍA: LOGOUT (4 Casos)

---

### TC-LOGOUT-001: Logout exitoso

**RESUMEN:**
Verificar que un usuario autenticado puede cerrar sesión correctamente mediante POST a `auth/logout`.

**OBJETIVO:**
Validar que `AuthService::logout()` llama a `SessionHelper::logout()` → `Session::destroy()`, destruyendo completamente la sesión, las cookies y redirigiendo al login.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Seeds de prueba ejecutados.
3. Usuario autenticado (login exitoso previo).
4. Sesión activa con datos del usuario almacenados.
5. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Iniciar sesión con `paciente@vitahome.com` / `Paciente2026!` (TC-LOGIN-001).
2. Verificar que la sesión está activa.
3. Enviar POST a `http://localhost/VitaHome/public/index.php?route=auth/logout`.
4. Verificar el estado de la sesión después del logout.

**RESULTADO ESPERADO:**
1. `AuthMiddleware::handle()` verifica la sesión activa y permite el acceso.
2. `AuthController::logout()` ejecuta `$this->authService->logout()`.
3. `AuthService::logout()` ejecuta `SessionHelper::logout()`.
4. `SessionHelper::logout()` ejecuta `Session::destroy()`.
5. `Session::destroy()`:
   - Limpia `$_SESSION = []`.
   - Destruye la cookie `VITAHOME_SESSION` (establece expiración en el pasado).
   - Ejecuta `session_destroy()`.
   - Establece `$started = false`.
6. Se inicia una nueva sesión (`Session::start()` en línea 268 de `AuthController.php`).
7. Se redirige a `auth/login` con flash success: "Sesión cerrada correctamente."
8. El usuario ve la página de login con el mensaje de éxito.
9. La cookie `VITAHOME_SESSION` anterior ya no es válida.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada. Se requiere login previo exitoso.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
Verificar que al acceder a una ruta protegida después del logout, el usuario es redirigido al login.

---

### TC-LOGOUT-002: Logout via GET (método incorrecto)

**RESUMEN:**
Verificar que el logout no funciona mediante GET, solo mediante POST, como está configurado en las rutas.

**OBJETIVO:**
Validar que la ruta `post:auth/logout` solo responde a POST y que un GET a `auth/logout` devuelve error 404 o 405.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Usuario autenticado.
3. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Iniciar sesión correctamente.
2. Intentar acceder via GET: `http://localhost/VitaHome/public/index.php?route=auth/logout`.

**RESULTADO ESPERADO:**
1. El router busca `get:auth/logout` que **no existe** en `config/routes.php`.
2. El router busca la ruta genérica `auth/logout` que **tampoco existe** (solo existe `post:auth/logout`).
3. `Router::sendError(404, 'Ruta no encontrada: auth/logout')`.
4. Se devuelve página 404.
5. La sesión **NO se destruye**.

> ⚠️ **NOTA (BUG-009):** Si la interfaz tiene enlaces `<a href="auth/logout">` (que son GET), estos no funcionarán. Los enlaces de logout deben ser formularios POST con CSRF token.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Verificar que todos los elementos de UI para logout usan formularios POST con CSRF, no enlaces `<a>` que envían GET.

---

### TC-LOGOUT-003: Logout sin sesión activa

**RESUMEN:**
Verificar el comportamiento cuando se intenta POST a `auth/logout` sin tener una sesión activa.

**OBJETIVO:**
Validar que `AuthMiddleware` protege la ruta de logout y redirige al login cuando no hay sesión.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. **NO** hay sesión activa (usuario no autenticado).
3. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Sin iniciar sesión, enviar POST a `http://localhost/VitaHome/public/index.php?route=auth/logout`.
2. Verificar la respuesta.

**RESULTADO ESPERADO:**
1. El router resuelve `post:auth/logout` → `['AuthController', 'logout', 'POST', ['auth']]`.
2. Se ejecuta `AuthMiddleware::handle()`.
3. `Session::isAuthenticated()` retorna `false` (no hay usuario en sesión).
4. `AuthMiddleware` ejecuta `redirectToLogin('Debe iniciar sesión para acceder a esta página.')`.
5. El usuario es redirigido a `auth/login` con flash error.
6. Se muestra: "Debe iniciar sesión para acceder a esta página."

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Este caso valida que el middleware `auth` protege correctamente la ruta de logout.

---

### TC-LOGOUT-004: Logout sin CSRF token

**RESUMEN:**
Verificar el comportamiento del logout cuando se envía POST sin token CSRF.

**OBJETIVO:**
Validar si la ruta de logout tiene protección CSRF. Documentar la ausencia de middleware `csrf` en la ruta `post:auth/logout`.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Usuario autenticado.
3. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Iniciar sesión correctamente.
2. Enviar POST a `auth/logout` **sin** incluir el campo `csrf_token` en el cuerpo.
3. Verificar si el logout se ejecuta.

**RESULTADO ESPERADO:**
1. La ruta `post:auth/logout` tiene middleware `['auth']` pero **NO incluye** middleware `csrf` (según `config/routes.php` línea 56).
2. `AuthMiddleware` verifica sesión activa → `true`.
3. `AuthController::logout()` se ejecuta **sin verificar CSRF**.
4. La sesión se destruye y el usuario es redirigido al login.

> ⚠️ **NOTA (BUG-004):** La ruta de logout no tiene validación CSRF. Esto podría permitir un ataque CSRF donde un sitio malicioso envía un POST a `auth/logout` forzando el cierre de sesión del usuario. Se recomienda agregar el middleware `csrf` a la ruta de logout.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Agregar middleware `csrf` a la ruta de logout: `'post:auth/logout' => ['AuthController', 'logout', 'POST', ['auth', 'csrf']]`. Además, agregar validación CSRF en el método `logout()` del controlador, similar a como se hace en `login()` y `register()`.

---

# 4. CATEGORÍA: NAVEGACIÓN Y RUTAS (8 Casos)

---

### TC-NAV-001: Ruta inexistente devuelve 404

**RESUMEN:**
Verificar que el sistema responde con código HTTP 404 y una página de error cuando se accede a una ruta que no existe en `config/routes.php`.

**OBJETIVO:**
Validar la lógica de `Router::dispatch()` cuando la ruta no se encuentra ni como ruta con prefijo de método ni como ruta genérica.

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.
2. La ruta `pagina/noexiste` NO está definida en `config/routes.php`.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=pagina/noexiste`.
2. Verificar el código de respuesta HTTP y la página mostrada.

**RESULTADO ESPERADO:**
1. `Router::resolveRoute()` retorna `pagina/noexiste`.
2. Se verifica si existe `get:pagina/noexiste` → NO.
3. Se verifica si existe `pagina/noexiste` → NO.
4. `Router::sendError(404, 'Ruta no encontrada: pagina/noexiste')`.
5. `http_response_code(404)` se establece.
6. Se renderiza `views/errors/404.php` (o fallback genérico).
7. El código HTTP de respuesta es 404.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado como operativo. Requiere que la aplicación arranque correctamente (lo cual depende de la configuración de BD).

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Crear la vista `views/errors/404.php` si no existe, con un diseño coherente con el resto de la aplicación.

---

### TC-NAV-002: Ruta raíz redirige a login

**RESUMEN:**
Verificar que acceder a la raíz del proyecto sin especificar ruta redirige al formulario de login.

**OBJETIVO:**
Validar que `Router::resolveRoute()` aplica la ruta por defecto `auth/login` cuando `$_GET['route']` está vacío o no existe.

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.
2. `config/app.php['default_route']` = `'auth/login'`.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/` (sin parámetro `route`).
2. Verificar la página mostrada.

**RESULTADO ESPERADO:**
1. `$this->request->get('route', '', true)` retorna cadena vacía.
2. `resolveRoute()` retorna `$this->defaultRoute` que es `'auth/login'`.
3. Se resuelve la ruta `get:auth/login` → `['AuthController', 'showLogin', 'GET', ['guest']]`.
4. Se ejecuta `GuestMiddleware` (pasa porque no hay sesión).
5. Se muestra el formulario de login.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado. La aplicación necesita arrancar correctamente.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Verificar también el .htaccess raíz que redirige todo al directorio `/public/`.

---

### TC-NAV-003: Método POST en ruta GET devuelve 405

**RESUMEN:**
Verificar que el sistema responde con 405 Method Not Allowed cuando se usa un método HTTP incorrecto en una ruta.

**OBJETIVO:**
Validar `Router::validateHttpMethod()` para rutas genéricas (sin prefijo de método).

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.
2. La ruta `test/hello` existe como ruta genérica con método `GET` (línea 41 de `routes.php`).

**PASOS:**
1. Enviar una petición POST a `http://localhost/VitaHome/public/index.php?route=test/hello`.
2. Verificar el código de respuesta HTTP.

**RESULTADO ESPERADO:**
1. `resolveRoute()` retorna `test/hello`.
2. Se busca `post:test/hello` → NO existe (es ruta genérica, no específica por método).
3. Se busca `test/hello` → SÍ existe con `$httpMethod = 'GET'`.
4. `validateHttpMethod('GET', 'test/hello')`: `$actualMethod ('POST') !== 'GET'`.
5. `sendError(405, 'Método POST no permitido. Se esperaba GET.')`.
6. `http_response_code(405)` se establece.
7. Se renderiza página de error 405.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Verificar que la página de error 405 existe en `views/errors/405.php`.

---

### TC-NAV-004: Usuario autenticado no puede acceder a login (GuestMiddleware)

**RESUMEN:**
Verificar que un usuario ya autenticado es redirigido a su dashboard cuando intenta acceder a la página de login.

**OBJETIVO:**
Validar `GuestMiddleware::handle()` que redirige usuarios autenticados a su dashboard correspondiente.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Seeds de prueba ejecutados.
3. Usuario autenticado (sesión activa).
4. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Iniciar sesión como `paciente@vitahome.com`.
2. Navegar manualmente a `http://localhost/VitaHome/public/index.php?route=auth/login`.
3. Verificar el resultado.

**RESULTADO ESPERADO:**
1. La ruta `get:auth/login` tiene middleware `['guest']`.
2. `GuestMiddleware::handle()` ejecuta `Session::isAuthenticated()` → `true`.
3. `SessionHelper::getDashboardRoute()` retorna `paciente/dashboard` (para rol_id=1).
4. `$response->redirect('paciente/dashboard')`.
5. El usuario **no ve** el formulario de login, sino que es redirigido a su dashboard.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada. Requiere login previo exitoso.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Probar con los 4 roles para verificar que cada uno es redirigido a su dashboard correcto.

---

### TC-NAV-005: Usuario autenticado no puede acceder a registro

**RESUMEN:**
Verificar que un usuario ya autenticado es redirigido a su dashboard cuando intenta acceder a la página de registro.

**OBJETIVO:**
Validar que `GuestMiddleware` protege la ruta `auth/registro` de la misma forma que `auth/login`.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Seeds de prueba ejecutados.
3. Usuario autenticado (sesión activa).
4. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Iniciar sesión como `paciente@vitahome.com`.
2. Navegar manualmente a `http://localhost/VitaHome/public/index.php?route=auth/registro`.
3. Verificar el resultado.

**RESULTADO ESPERADO:**
1. La ruta `get:auth/registro` tiene middleware `['guest']`.
2. `GuestMiddleware::handle()` ejecuta `Session::isAuthenticated()` → `true`.
3. El usuario es redirigido a su dashboard.
4. El usuario **no ve** el formulario de registro.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Verificar que también la ruta POST `post:auth/registro` tiene middleware `guest`.

---

### TC-NAV-006: Usuario no autenticado accediendo a ruta protegida

**RESUMEN:**
Verificar que un usuario no autenticado es redirigido al login cuando intenta acceder a una ruta protegida con middleware `auth`.

**OBJETIVO:**
Validar `AuthMiddleware::handle()` cuando no hay sesión activa.

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.
2. **NO** hay sesión activa.
3. Existe al menos una ruta protegida con middleware `auth` (actualmente solo `post:auth/logout`).

**PASOS:**
1. Sin iniciar sesión, enviar POST a `http://localhost/VitaHome/public/index.php?route=auth/logout`.
2. Verificar la respuesta.

**RESULTADO ESPERADO:**
1. `AuthMiddleware::handle()` ejecuta `Session::isAuthenticated()` → `false`.
2. Se ejecuta `redirectToLogin('Debe iniciar sesión para acceder a esta página.')`.
3. Se establece flash error con el mensaje.
4. Se redirige a `auth/login`.
5. El usuario ve el formulario de login con el mensaje de error.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Cuando se agreguen rutas de dashboard en futuras fases, este caso deberá expandirse para cubrir todas las rutas protegidas.

---

### TC-NAV-007: Ruta con caracteres especiales / inyección de script

**RESUMEN:**
Verificar que el sistema sanitiza correctamente los caracteres especiales en la URL y previene inyección de scripts.

**OBJETIVO:**
Validar el regex de sanitización de rutas en `Router::resolveRoute()` que solo permite caracteres `[a-z0-9\-\/]`.

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=<script>alert(1)</script>`.
2. Verificar la respuesta.

**RESULTADO ESPERADO:**
1. `resolveRoute()` recibe la cadena `<script>alert(1)</script>`.
2. Se aplica `strtolower()` y `trim($route, '/')`.
3. `preg_match('/^[a-z0-9\-\/]+$/', '<script>alert(1)</script>')` retorna `false` (contiene `<`, `>`, `(`, `)`, espacio).
4. `Router::sendError(404, 'Ruta inválida')`.
5. Se devuelve página 404.
6. **NO se ejecuta** ningún script en el navegador.
7. **NO se refleja** el input del usuario sin escapar en la respuesta.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
Verificar también que el mensaje de error en la página 404 escapa correctamente cualquier contenido reflejado.

---

### TC-NAV-008: Acceso directo a directorios protegidos (.htaccess)

**RESUMEN:**
Verificar que los directorios sensibles del proyecto están protegidos contra acceso directo via URL.

**OBJETIVO:**
Validar las reglas de `.htaccess` raíz que bloquean el acceso a `app/`, `core/`, `config/`, `database/`, `storage/` y `views/`.

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.
2. `mod_rewrite` habilitado.
3. Archivo `.htaccess` presente en la raíz del proyecto.

**PASOS:**
1. Intentar acceder a `http://localhost/VitaHome/config/app.php`.
2. Intentar acceder a `http://localhost/VitaHome/app/controllers/AuthController.php`.
3. Intentar acceder a `http://localhost/VitaHome/core/Database.php`.
4. Intentar acceder a `http://localhost/VitaHome/database/schema.sql`.
5. Intentar acceder a `http://localhost/VitaHome/storage/rate_limits/`.
6. Intentar acceder a `http://localhost/VitaHome/views/auth/login.php`.
7. Verificar la respuesta de cada intento.

**RESULTADO ESPERADO:**
1. `.htaccess` regla `RewriteRule ^config/ - [F,L]` → **403 Forbidden** para paso 1.
2. `.htaccess` regla `RewriteRule ^app/ - [F,L]` → **403 Forbidden** para paso 2.
3. `.htaccess` regla `RewriteRule ^core/ - [F,L]` → **403 Forbidden** para paso 3.
4. `.htaccess` regla `RewriteRule ^database/ - [F,L]` → **403 Forbidden** para paso 4.
5. `.htaccess` regla `RewriteRule ^storage/ - [F,L]` → **403 Forbidden** para paso 5.
6. `.htaccess` regla `RewriteRule ^views/ - [F,L]` → **403 Forbidden** para paso 6.
7. Ningún archivo PHP fuente o SQL es visible para el usuario.
8. `Options -Indexes` previene listado de directorios.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado. Se necesita confirmar que `mod_rewrite` y `AllowOverride All` están habilitados.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
Verificar también que archivos `.env`, `.sql`, `.log`, `.md` son bloqueados por la regla `<FilesMatch>` del `.htaccess`.

---

# 5. CATEGORÍA: SEGURIDAD (10 Casos)

---

### TC-SEC-001: CSRF token presente en formulario de login

**RESUMEN:**
Verificar que el formulario de login incluye un campo hidden con el token CSRF válido.

**OBJETIVO:**
Validar que `Csrf::tokenField()` genera correctamente el campo `<input type="hidden" name="csrf_token" value="...">` con un token de 64 caracteres hexadecimales.

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.
2. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/login`.
2. Abrir DevTools (F12) → Elements.
3. Buscar el campo hidden `csrf_token` en el formulario.
4. Inspeccionar el valor del token.

**RESULTADO ESPERADO:**
1. Existe un `<input type="hidden" name="csrf_token" value="XXXXXXX...">` dentro del `<form>`.
2. El valor tiene exactamente 64 caracteres (bin2hex(random_bytes(32)) = 64 hex chars).
3. El valor es único por sesión (cada sesión genera un token diferente).
4. El nombre del campo es `csrf_token` (definido en `Csrf::FIELD_NAME`).

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado. La generación del token requiere que la sesión se inicie correctamente.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
Verificar que cada recarga de página genera el mismo token (reutilización por sesión, no por request), salvo que se fuerce regeneración.

---

### TC-SEC-002: CSRF token presente en formulario de registro

**RESUMEN:**
Verificar que el formulario de registro incluye un campo hidden con el token CSRF válido.

**OBJETIVO:**
Validar la presencia del token CSRF en el formulario de registro de la misma forma que en el login.

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.
2. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/registro`.
2. Abrir DevTools (F12) → Elements.
3. Buscar el campo hidden `csrf_token` en el formulario.
4. Inspeccionar el valor.

**RESULTADO ESPERADO:**
1. Existe `<input type="hidden" name="csrf_token" value="XXXXXXX...">` dentro del form de registro.
2. El valor tiene 64 caracteres hexadecimales.
3. El token es el mismo que aparecería en el formulario de login si se navega en la misma sesión (un token por sesión).
4. El campo está presente en `views/auth/register.php` línea 98: `<?= $_csrf ?>`.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
Verificar que al enviar el formulario de registro, el token es validado antes de crear el usuario.

---

### TC-SEC-003: CSRF meta tag presente en layouts

**RESUMEN:**
Verificar que el layout de autenticación incluye un meta tag con el token CSRF para uso en peticiones AJAX/fetch.

**OBJETIVO:**
Validar que `Csrf::tokenMeta()` genera `<meta name="csrf-token" content="...">` en el `<head>` del layout.

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/login`.
2. Abrir DevTools (F12) → Elements.
3. Buscar en el `<head>` el meta tag `csrf-token`.

**RESULTADO ESPERADO:**
1. Existe `<meta name="csrf-token" content="XXXXXXX...">` en el `<head>`.
2. El content tiene 64 caracteres hexadecimales.
3. El valor coincide con el del campo hidden `csrf_token` del formulario.
4. Esto se genera en `views/layouts/auth.php` línea 62: `<?= $_csrf_meta ?>`.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Verificar que el token del meta es accesible via JavaScript: `document.querySelector('meta[name="csrf-token"]').content`.

---

### TC-SEC-004: XSS en campo email del login

**RESUMEN:**
Verificar que el campo email del login no es vulnerable a Cross-Site Scripting (XSS).

**OBJETIVO:**
Validar que `\Core\View::eAttr()` escapa correctamente los valores de entrada cuando se repoblan campos de formulario.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.
3. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/login`.
2. En el campo email, ingresar: `<script>alert('XSS')</script>`.
3. Ingresar cualquier password.
4. Hacer clic en "Iniciar Sesión".
5. Verificar la página recargada.

**RESULTADO ESPERADO:**
1. El login falla (email con formato inválido).
2. `$this->flash('old_email', '<script>alert(\'XSS\')</script>')`.
3. En la vista recargada, `\Core\View::eAttr($old['email'])` escapa los caracteres especiales.
4. El HTML resultante es: `value="&lt;script&gt;alert(&#039;XSS&#039;)&lt;/script&gt;"`.
5. **NO se ejecuta** ningún script en el navegador.
6. El texto `<script>alert('XSS')</script>` aparece como texto literal en el campo.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
Probar también XSS con payloads alternativos: `" onfocus="alert(1)`, `' onmouseover='alert(1)`, `<img src=x onerror=alert(1)>`.

---

### TC-SEC-005: XSS en campos de registro

**RESUMEN:**
Verificar que ningún campo del formulario de registro es vulnerable a XSS cuando se repoblan los valores.

**OBJETIVO:**
Validar que `\Core\View::eAttr()` y `\Core\View::e()` escapan correctamente en los campos nombre, apellido y documento_numero del registro.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.
3. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/registro`.
2. Completar los campos con payloads XSS:
   - Nombre: `<script>alert('nombre')</script>`
   - Apellido: `<img src=x onerror=alert('apellido')>`
   - Número de Documento: `" onfocus="alert('doc')`
3. Completar los demás campos correctamente.
4. Hacer clic en "Crear Mi Cuenta" (provocando un error de validación).
5. Verificar la página recargada con los campos repoblados.

**RESULTADO ESPERADO:**
1. La validación falla (nombre contiene caracteres especiales, etc.).
2. `flashOldInput()` almacena los valores con payloads XSS.
3. En la vista recargada:
   - `\Core\View::eAttr($old['nombre'])` escapa `<script>` como `&lt;script&gt;`.
   - `\Core\View::eAttr($old['apellido'])` escapa `<img>` como `&lt;img src=x...&gt;`.
   - `\Core\View::eAttr($old['documento_numero'])` escapa `"` como `&quot;`.
4. **NO se ejecuta** ningún script en el navegador.
5. Los valores se muestran como texto literal en los campos.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
Verificar que `\Core\View::e()` usa `htmlspecialchars()` con flags `ENT_QUOTES` y codificación `UTF-8`.

---

### TC-SEC-006: SQL Injection en email del login

**RESUMEN:**
Verificar que el campo email del login no es vulnerable a inyección SQL.

**OBJETIVO:**
Validar que el modelo `Usuario` usa prepared statements (PDO) para prevenir SQL injection.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.
3. Sesión no iniciada.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/login`.
2. En email, ingresar: `' OR 1=1 --`.
3. En password, ingresar: `cualquierpassword`.
4. Hacer clic en "Iniciar Sesión".

**RESULTADO ESPERADO:**
1. La validación de formato detecta que `' OR 1=1 --` no es un email válido (`FILTER_VALIDATE_EMAIL` retorna `false`).
2. Se retorna error de validación: "El campo correo electrónico debe ser un email válido."
3. Incluso si la validación de formato fuera bypasseada, el modelo `Usuario` usa prepared statements con PDO (`->prepare()` + `->execute([$email])`) que previenen SQL injection.
4. **NO se ejecuta** ningún SQL malicioso.
5. **NO se muestra** ningún error de SQL al usuario.
6. El login falla normalmente con un mensaje de error estándar.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
Probar también con payloads: `admin@test.com'; DROP TABLE usuarios; --`, `1' UNION SELECT * FROM usuarios --`.

---

### TC-SEC-007: Security headers presentes en las respuestas HTTP

**RESUMEN:**
Verificar que las respuestas HTTP del servidor incluyen los headers de seguridad necesarios.

**OBJETIVO:**
Validar la presencia de `X-Content-Type-Options`, `X-XSS-Protection`, `X-Frame-Options` y `Referrer-Policy` en las respuestas del servidor.

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/login`.
2. Abrir DevTools (F12) → Network.
3. Inspeccionar los headers de respuesta HTTP del documento principal.

**RESULTADO ESPERADO:**
1. `X-Content-Type-Options: nosniff` — Previene MIME type sniffing.
2. `X-XSS-Protection: 1; mode=block` — Activa filtro XSS del navegador.
3. `X-Frame-Options: DENY` o `SAMEORIGIN` — Previene clickjacking.
4. `Referrer-Policy: strict-origin-when-cross-origin` — Controla el referrer en peticiones cross-origin.
5. Todos los headers están presentes en la respuesta.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado. Los headers pueden ser configurados en `.htaccess`, `php.ini` o en la aplicación PHP.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Si los headers no están presentes, agregarlos en el archivo `public/.htaccess` o en `public/index.php` usando `header()`.

---

### TC-SEC-008: Cookie de sesión es HttpOnly y SameSite=Strict

**RESUMEN:**
Verificar que la cookie de sesión `VITAHOME_SESSION` tiene los atributos de seguridad correctos.

**OBJETIVO:**
Validar la configuración de cookie establecida en `Session::start()` mediante `session_set_cookie_params()` con los valores de `config/app.php['session']`.

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/login`.
2. Abrir DevTools (F12) → Application → Cookies.
3. Buscar la cookie `VITAHOME_SESSION`.
4. Inspeccionar sus atributos.

**RESULTADO ESPERADO:**
1. La cookie existe con nombre `VITAHOME_SESSION` (configurado en `config/app.php` línea 67).
2. Atributos verificados:
   - **HttpOnly**: `true` → La cookie no es accesible via JavaScript.
   - **SameSite**: `Strict` → La cookie no se envía en peticiones cross-origin.
   - **Path**: `/` → La cookie es válida en todo el dominio.
   - **Secure**: `false` → Correcto para desarrollo local sin SSL (debe ser `true` en producción).
3. El valor de la cookie es el ID de sesión PHP.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
En producción, cambiar `cookie_secure` a `true` en `config/app.php['session']` para que la cookie solo se envíe sobre HTTPS.

---

### TC-SEC-009: Validación de fingerprint de sesión (anti-hijacking)

**RESUMEN:**
Verificar que el sistema invalida la sesión cuando se detecta un cambio en el fingerprint (IP + User-Agent).

**OBJETIVO:**
Validar `Session::validateFingerprint()` y `AuthMiddleware::handle()` que verifica el fingerprint en cada request autenticado.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Seeds de prueba ejecutados.
3. Usuario autenticado (sesión activa).
4. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Iniciar sesión como `paciente@vitahome.com` desde Chrome.
2. Copiar el valor de la cookie `VITAHOME_SESSION`.
3. Abrir otro navegador (Firefox) con un User-Agent diferente.
4. Establecer la cookie `VITAHOME_SESSION` con el valor copiado.
5. Intentar acceder a una ruta protegida desde Firefox.

**RESULTADO ESPERADO:**
1. `AuthMiddleware::handle()` se ejecuta.
2. `Session::isAuthenticated()` retorna `true` (la sesión existe en el servidor).
3. `Session::validateFingerprint()` calcula `hash('sha256', $ip . '|' . $ua)` con el nuevo User-Agent.
4. `hash_equals($storedFingerprint, $currentFingerprint)` retorna `false` (User-Agent diferente).
5. `AuthMiddleware` ejecuta `Session::destroy()`.
6. Se redirige a `auth/login` con flash error: "Su sesión ha sido invalidada por seguridad."
7. La sesión es destruida, previniendo el secuestro de sesión.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada. Requiere login previo exitoso.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
Considerar que cambios de IP legítimos (ej: cambio de red WiFi → móvil) pueden invalidar la sesión del usuario. Evaluar si usar solo User-Agent para el fingerprint.

---

### TC-SEC-010: Password hash usa BCrypt con cost=12

**RESUMEN:**
Verificar que las contraseñas se almacenan en la base de datos como hashes BCrypt con cost factor 12.

**OBJETIVO:**
Validar que `AuthController::hashPassword()` usa `password_hash($password, PASSWORD_BCRYPT, ['cost' => 12])` con el cost configurado en `config/app.php['bcrypt_cost']`.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Registro exitoso previo (TC-REG-001).
3. Acceso a la base de datos para consultar la tabla `usuarios`.

**PASOS:**
1. Completar el registro exitoso de TC-REG-001 (crear usuario `nuevopaciente@test.com`).
2. Conectarse a MySQL.
3. Ejecutar: `SELECT password_hash FROM usuarios WHERE email = 'nuevopaciente@test.com';`
4. Inspeccionar el formato del hash.

**RESULTADO ESPERADO:**
1. El `password_hash` tiene el formato: `$2y$12$...` donde:
   - `$2y$` indica BCrypt (PHP implementation).
   - `12$` indica cost factor 12.
   - Seguido de 53 caracteres de salt + hash.
2. La longitud total es de 60 caracteres.
3. El hash es diferente cada vez que se registra la misma contraseña (salt aleatorio).
4. `password_verify('MiPassword2026!', $hash)` retorna `true`.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada. Requiere registro exitoso y acceso a BD.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Verificar que `config/app.php['bcrypt_cost']` es 12 (confirmado en línea 53 de `config/app.php`). El cost 12 es adecuado para 2026.

---

# 6. CATEGORÍA: VALIDACIONES (12 Casos)

---

### TC-VAL-001: Validación de regla required en campos obligatorios

**RESUMEN:**
Verificar que la regla `required` rechaza correctamente valores nulos, cadenas vacías y cadenas con solo espacios en blanco.

**OBJETIVO:**
Validar `ValidationHelper::required()` con los diferentes tipos de valores vacíos.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/registro`.
2. **Test A:** Dejar el campo "Nombre" como `null` (eliminar el campo via DevTools).
3. **Test B:** Dejar el campo "Nombre" vacío `""`.
4. **Test C:** Ingresar solo espacios: `"   "`.
5. Para cada test, enviar el formulario.

**RESULTADO ESPERADO:**
1. **Test A:** `required(null)` → retorna `false` → Error: "El campo nombre es obligatorio."
2. **Test B:** `required('')` → `trim('') === ''` → retorna `false` → Error generado.
3. **Test C:** `required('   ')` → `trim('   ') === ''` → retorna `false` → Error generado.
4. Todos los casos generan correctamente el mensaje de error.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
La validación `required` maneja correctamente valores null, vacíos y con espacios gracias al `trim()` en la implementación.

---

### TC-VAL-002: Validación de regla email con FILTER_VALIDATE_EMAIL

**RESUMEN:**
Verificar que la regla `email` valida correctamente formatos de email usando `FILTER_VALIDATE_EMAIL` de PHP.

**OBJETIVO:**
Validar `ValidationHelper::email()` con diferentes formatos de email válidos e inválidos.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Navegar al formulario de registro.
2. Probar los siguientes emails:
   - `usuario@dominio.com` → Debe ser válido.
   - `user.name+tag@example.org` → Debe ser válido.
   - `noesunEmail` → Debe ser inválido.
   - `usuario@` → Debe ser inválido.
   - `@dominio.com` → Debe ser inválido.
   - `usuario @dominio.com` → Debe ser inválido (espacio).

**RESULTADO ESPERADO:**
1. Emails válidos: `filter_var($email, FILTER_VALIDATE_EMAIL) !== false` → No genera error.
2. Emails inválidos: `filter_var()` retorna `false` → Genera error: "El campo correo electrónico debe ser un email válido."

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Documentar qué formatos de email acepta `FILTER_VALIDATE_EMAIL` para referencia del equipo.

---

### TC-VAL-003: Validación de regla minLength:2 en nombre y apellido

**RESUMEN:**
Verificar que los campos nombre y apellido requieren al menos 2 caracteres.

**OBJETIVO:**
Validar `ValidationHelper::minLength()` con la regla `minLength:2` aplicada a nombre y apellido.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Navegar al formulario de registro.
2. **Test A:** Nombre: `A` (1 carácter), Apellido: `B` (1 carácter).
3. Enviar formulario.
4. **Test B:** Nombre: `AB` (2 caracteres exactos), Apellido: `CD` (2 caracteres exactos).
5. Enviar formulario.

**RESULTADO ESPERADO:**
1. **Test A:** `mb_strlen('A', 'UTF-8') >= 2` es `false` → Error: "El campo nombre debe tener al menos 2 caracteres."
2. **Test A:** Lo mismo para apellido: "El campo apellido debe tener al menos 2 caracteres."
3. **Test B:** `mb_strlen('AB', 'UTF-8') >= 2` es `true` → No genera error (caso borde válido).

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Probar con caracteres Unicode (ej: `José`, `María`) para verificar que `mb_strlen` con codificación UTF-8 cuenta correctamente.

---

### TC-VAL-004: Validación de regla maxLength:100 en nombre y apellido

**RESUMEN:**
Verificar que los campos nombre y apellido no exceden 100 caracteres.

**OBJETIVO:**
Validar `ValidationHelper::maxLength()` con la regla `maxLength:100` para los campos nombre y apellido.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Navegar al formulario de registro.
2. **Test A:** Nombre: cadena de 100 caracteres exactos. Enviar formulario.
3. **Test B:** Nombre: cadena de 101 caracteres. Enviar formulario.

**RESULTADO ESPERADO:**
1. **Test A:** `mb_strlen($nombre, 'UTF-8') <= 100` es `true` (100 = 100) → No genera error.
2. **Test B:** `mb_strlen($nombre, 'UTF-8') <= 100` es `false` (101 > 100) → Error: "El campo nombre no puede exceder 100 caracteres."

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
El atributo `maxlength="100"` en HTML previene esto en el lado del cliente, pero la validación server-side es respaldo necesario.

---

### TC-VAL-005: Validación de regla maxLength:255 en email

**RESUMEN:**
Verificar que el campo email no excede 255 caracteres.

**OBJETIVO:**
Validar `ValidationHelper::maxLength()` con la regla `maxLength:255` para el campo email.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Navegar al formulario de registro.
2. Ingresar un email de 256 caracteres.
3. Enviar formulario.

**RESULTADO ESPERADO:**
1. `mb_strlen($email, 'UTF-8') <= 255` es `false` → Error: "El campo correo electrónico no puede exceder 255 caracteres."

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
255 caracteres es el estándar RFC 5321 para direcciones de email.

---

### TC-VAL-006: Validación de regla passwordStrength

**RESUMEN:**
Verificar que la regla de complejidad de contraseña requiere mínimo 8 caracteres, 1 mayúscula, 1 minúscula y 1 dígito.

**OBJETIVO:**
Validar `ValidationHelper::passwordStrength()` con múltiples variaciones de contraseña.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Navegar al formulario de registro.
2. Probar las siguientes contraseñas:
   - `1234567` → Inválida (< 8 chars, sin mayúscula, sin minúscula).
   - `abcdefgh` → Inválida (sin mayúscula, sin dígito).
   - `ABCDEFGH` → Inválida (sin minúscula, sin dígito).
   - `12345678` → Inválida (sin mayúscula, sin minúscula).
   - `Abcdefg1` → Válida (8 chars, 1 may, 1 min, 1 dígito).
   - `Valida2026!` → Válida.

**RESULTADO ESPERADO:**
1. Contraseñas inválidas generan: "La contraseña debe tener mínimo 8 caracteres, 1 mayúscula, 1 minúscula y 1 número."
2. Contraseñas válidas: no generan error de `passwordStrength`.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Considerar agregar requisito de caracteres especiales en futuras versiones para mayor seguridad.

---

### TC-VAL-007: Validación de regla match:password para confirmación

**RESUMEN:**
Verificar que la regla `match:password` valida que `password_confirm` sea idéntico a `password`.

**OBJETIVO:**
Validar `ValidationHelper::applyRule()` con la regla `match` que compara dos campos del formulario.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Navegar al formulario de registro.
2. **Test A:** password: `Valida2026!`, password_confirm: `Diferente2026!`.
3. **Test B:** password: `Valida2026!`, password_confirm: `Valida2026!`.
4. **Test C:** password: `Valida2026!`, password_confirm: `valida2026!` (diferente case).

**RESULTADO ESPERADO:**
1. **Test A:** `$value !== $otherValue` → `true` → Error: "El campo confirmación de contraseña no coincide."
2. **Test B:** `$value !== $otherValue` → `false` → No genera error.
3. **Test C:** `$value !== $otherValue` → `true` (PHP `!==` es case-sensitive) → Error generado.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
La comparación case-sensitive es correcta para contraseñas.

---

### TC-VAL-008: Validación de regla documentoTipo (valores ENUM)

**RESUMEN:**
Verificar que la regla `documentoTipo` solo acepta los valores ENUM permitidos: CC, CE, TI, PP, RC, NIT, PA.

**OBJETIVO:**
Validar `ValidationHelper::documentoTipo()` con valores válidos e inválidos.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Navegar al formulario de registro.
2. Probar los siguientes tipos de documento via DevTools (modificando el select):
   - `CC` → Debe ser válido.
   - `CE` → Debe ser válido.
   - `TI` → Debe ser válido.
   - `PP` → Debe ser válido.
   - `RC` → Debe ser válido.
   - `NIT` → Debe ser válido.
   - `PA` → Debe ser válido.
   - `INVALID` → Debe ser inválido.
   - `cc` → Debe ser inválido (case-sensitive por `strict: true`).
   - `` (vacío) → Debe ser inválido (regla `required`).

**RESULTADO ESPERADO:**
1. Valores de la lista: `in_array($tipo, [...], true)` retorna `true` → Sin error.
2. `INVALID`: retorna `false` → Error: "El tipo de documento no es válido."
3. `cc`: retorna `false` (comparación estricta) → Error generado.
4. Vacío: primero falla `required`, luego `documentoTipo` se saltaría (campo vacío skip rule).

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Verificar que la lista de tipos en `ValidationHelper` coincide con el ENUM de la columna `documento_tipo` en la BD.

---

### TC-VAL-009: Validación de regla documento (formato 4-20 chars alfanuméricos)

**RESUMEN:**
Verificar que la regla `documento` valida el formato del número de documento: 4-20 caracteres, solo alfanuméricos y guiones.

**OBJETIVO:**
Validar `ValidationHelper::documento()` con el patrón `/^[a-zA-Z0-9\-]{4,20}$/`.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Navegar al formulario de registro.
2. Probar:
   - `1234567890` → Válido (10 dígitos).
   - `AB-12-CD` → Válido (alfanumérico con guiones).
   - `12` → Inválido (< 4 chars).
   - `123456789012345678901` → Inválido (> 20 chars).
   - `123@456` → Inválido (contiene @).
   - `doc numero` → Inválido (contiene espacio).

**RESULTADO ESPERADO:**
1. `1234567890`: `preg_match('/^[a-zA-Z0-9\-]{4,20}$/', '1234567890')` → `true` → Sin error.
2. `AB-12-CD`: → `true` → Sin error.
3. `12`: → `false` (longitud < 4) → Error: "El campo número de documento debe ser un número de documento válido."
4. `123456789012345678901`: → `false` (longitud > 20) → Error generado.
5. `123@456`: → `false` (@ no permitido) → Error generado.
6. `doc numero`: → `false` (espacio no permitido) → Error generado.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Los guiones son aceptados para documentos como pasaportes internacionales.

---

### TC-VAL-010: Validación de regla telefono (formato 7-15 dígitos)

**RESUMEN:**
Verificar que la validación de teléfono acepta formatos colombianos válidos y rechaza formatos inválidos.

**OBJETIVO:**
Validar `ValidationHelper::telefono()` con el patrón `/^\+?\d{7,15}$/` después de limpiar espacios, guiones y paréntesis.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Navegar al formulario de registro.
2. Probar:
   - `3001234567` → Válido (10 dígitos colombiano).
   - `+573001234567` → Válido (formato internacional).
   - `300 123 4567` → Válido (espacios limpiados).
   - `(300) 123-4567` → Válido (paréntesis y guiones limpiados).
   - `12345` → Inválido (< 7 dígitos).
   - `abc123` → Inválido (contiene letras).
   - `+12345678901234567` → Inválido (> 15 dígitos después del +).

**RESULTADO ESPERADO:**
1. `3001234567`: limpiado → `3001234567`, `preg_match('/^\+?\d{7,15}$/', '3001234567')` → `true`.
2. `+573001234567`: limpiado → `+573001234567` → `true`.
3. `300 123 4567`: limpiado → `3001234567` → `true`.
4. `(300) 123-4567`: limpiado → `3001234567` → `true`.
5. `12345`: limpiado → `12345`, longitud < 7 → `false` → Error.
6. `abc123`: limpiado → `abc123`, contiene letras → `false` → Error.
7. Long number: > 15 dígitos → `false` → Error.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
La limpieza de espacios, guiones y paréntesis permite flexibilidad en el formato de entrada.

---

### TC-VAL-011: Múltiples errores de validación se muestran correctamente

**RESUMEN:**
Verificar que cuando hay múltiples errores de validación, al menos el primer error se muestra al usuario y los demás están disponibles.

**OBJETIVO:**
Validar el flujo de errores múltiples: `validateRegistrationInput()` → `flash('error', $errors[0])` → `flash('validation_errors', implode('|', $errors))`.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Navegar al formulario de registro.
2. Enviar el formulario completamente vacío (todos los campos obligatorios vacíos).
3. Verificar los mensajes de error mostrados.

**RESULTADO ESPERADO:**
1. `validateRegistrationInput()` genera errores para cada campo obligatorio:
   - "El campo nombre es obligatorio."
   - "El campo apellido es obligatorio."
   - "El campo correo electrónico es obligatorio."
   - "El campo contraseña es obligatorio."
   - "El campo confirmación de contraseña es obligatorio."
   - "El campo tipo de documento es obligatorio."
   - "El campo número de documento es obligatorio."
2. `$this->flash('error', $errors[0])` almacena el primer error para mostrar.
3. `$this->flash('validation_errors', implode('|', $errors))` almacena todos los errores separados por `|`.
4. Se muestra al menos el primer error en la página.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Considerar mostrar todos los errores de validación junto a cada campo correspondiente para mejor UX, en lugar de solo el primer error como flash message.

---

### TC-VAL-012: Etiquetas de campos en español en mensajes de error

**RESUMEN:**
Verificar que los mensajes de error usan las etiquetas en español definidas en el array `$labels` de la validación.

**OBJETIVO:**
Validar que los labels personalizados se aplican correctamente en los mensajes de error generados por `ValidationHelper`.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Navegar al formulario de registro.
2. Dejar el campo email vacío.
3. Enviar el formulario.
4. Verificar el texto exacto del mensaje de error.

**RESULTADO ESPERADO:**
1. En `AuthController::validateRegistrationInput()`, los labels son:
   - `'email' => 'correo electrónico'` (línea 325)
   - `'nombre' => 'nombre'` (línea 323)
   - `'apellido' => 'apellido'` (línea 324)
   - `'password' => 'contraseña'` (línea 326)
   - `'password_confirm' => 'confirmación de contraseña'` (línea 327)
   - `'documento_tipo' => 'tipo de documento'` (línea 328)
   - `'documento_numero' => 'número de documento'` (línea 329)
2. El mensaje dice: "El campo **correo electrónico** es obligatorio." (NO dice "El campo email es obligatorio.").
3. Todos los mensajes usan las etiquetas en español, no los nombres técnicos de los campos.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Baja

**RECOMENDACIÓN:**
Verificar que los labels del login también están en español (`'email' => 'correo electrónico'`, `'password' => 'contraseña'` en `AuthService` líneas 201-202).

---

# 7. CATEGORÍA: SESIÓN (6 Casos)

---

### TC-SES-001: Sesión se crea correctamente en login exitoso

**RESUMEN:**
Verificar que al realizar un login exitoso, se crea una sesión PHP con los datos correctos del usuario.

**OBJETIVO:**
Validar que `SessionHelper::login()` → `Session::setUser()` almacena los datos del usuario en `$_SESSION['_auth_user']`.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Seeds de prueba ejecutados.
3. Servidor Apache/XAMPP corriendo.
4. Sesión no iniciada.

**PASOS:**
1. Iniciar sesión con `paciente@vitahome.com` / `Paciente2026!`.
2. Verificar el contenido de la sesión (inspeccionar `$_SESSION` mediante un script de debug o via código).

**RESULTADO ESPERADO:**
1. `$_SESSION['_auth_user']` existe y contiene un array.
2. Los datos de la sesión fueron preparados por `SessionHelper::prepareSessionData()`.
3. Verificar presencia de los campos obligatorios en los datos de sesión.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
Crear un endpoint temporal de debug para inspeccionar los datos de sesión durante las pruebas.

---

### TC-SES-002: Datos de sesión contienen los campos requeridos

**RESUMEN:**
Verificar que la sesión del usuario autenticado contiene todos los campos necesarios para el funcionamiento del sistema.

**OBJETIVO:**
Validar `SessionHelper::prepareSessionData()` que filtra y normaliza los datos del usuario para la sesión.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Login exitoso previo.
3. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Iniciar sesión exitosamente.
2. Inspeccionar `$_SESSION['_auth_user']`.
3. Verificar cada campo.

**RESULTADO ESPERADO:**
Los datos de sesión (definidos en `SessionHelper::prepareSessionData()` líneas 237-246) contienen:
1. `id` → `int` — ID del usuario en BD.
2. `rol_id` → `int` — ID del rol (1=paciente, 2=profesional, 3=coordinador, 4=admin).
3. `email` → `string` — Email del usuario.
4. `nombre` → `string` — Nombre del usuario.
5. `apellido` → `string` — Apellido del usuario.
6. `avatar` → `string|null` — Ruta del avatar (null si no tiene).
7. `email_verificado` → `bool` — Estado de verificación del email.
8. `rol_nombre` → `string` — Nombre legible del rol.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Verificar que los tipos son correctos (int, string, bool) y no cadenas que deberían ser enteros.

---

### TC-SES-003: Sesión se regenera en login (anti session fixation)

**RESUMEN:**
Verificar que el ID de sesión se regenera al momento del login exitoso para prevenir ataques de session fixation.

**OBJETIVO:**
Validar que `Session::setUser()` llama a `Session::regenerate()` → `session_regenerate_id(true)`.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Navegar a la página de login.
2. Anotar el ID de sesión actual (cookie `VITAHOME_SESSION`).
3. Realizar login exitoso.
4. Verificar el nuevo ID de sesión.

**RESULTADO ESPERADO:**
1. Antes del login: cookie `VITAHOME_SESSION` = `session_id_antiguo`.
2. `Session::setUser()` ejecuta `self::regenerate()` (línea 337 de `Session.php`).
3. `session_regenerate_id(true)` genera nuevo ID y destruye la sesión anterior.
4. Después del login: cookie `VITAHOME_SESSION` = `session_id_nuevo`.
5. `session_id_antiguo !== session_id_nuevo`.
6. Un atacante que haya inyectado el `session_id_antiguo` no puede usar la sesión autenticada.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
Verificar que `session_regenerate_id(true)` se llama con `$deleteOldSession = true` para eliminar la sesión anterior del servidor.

---

### TC-SES-004: Sesión se destruye completamente en logout

**RESUMEN:**
Verificar que el logout destruye completamente la sesión: variables, cookie y archivo de sesión en el servidor.

**OBJETIVO:**
Validar `Session::destroy()` ejecuta los tres pasos: `$_SESSION = []`, destrucción de cookie, y `session_destroy()`.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Login exitoso previo (sesión activa).
3. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Iniciar sesión exitosamente.
2. Anotar el ID de sesión.
3. Realizar logout (POST a `auth/logout`).
4. Verificar:
   - ¿`$_SESSION` está vacío?
   - ¿La cookie `VITAHOME_SESSION` fue invalidada?
   - ¿El archivo de sesión fue eliminado del servidor?

**RESULTADO ESPERADO:**
1. `Session::destroy()` ejecuta (líneas 436-459 de `Session.php`):
   - `$_SESSION = []` → Limpia todas las variables.
   - `setcookie(session_name(), '', ['expires' => time() - 42000, ...])` → Destruye la cookie.
   - `session_destroy()` → Elimina el archivo de sesión del servidor.
   - `self::$started = false` → Reset del flag interno.
2. Después del logout:
   - `$_SESSION` es un array vacío.
   - La cookie `VITAHOME_SESSION` tiene fecha de expiración en el pasado.
   - Intentar usar el session ID antiguo no recupera datos.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
Verificar que después del logout, acceder a una ruta protegida redirige al login y no muestra datos del usuario anterior.

---

### TC-SES-005: Sesión expira después de 2 horas (7200 segundos)

**RESUMEN:**
Verificar que la sesión expira automáticamente después de 2 horas de inactividad según `config/app.php['session']['lifetime']`.

**OBJETIVO:**
Validar que `session_set_cookie_params(['lifetime' => 7200])` y `ini_set('session.gc_maxlifetime', '7200')` funcionan correctamente.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Login exitoso previo.
3. Servidor Apache/XAMPP corriendo.
4. `config/app.php['session']['lifetime']` = `7200`.

**PASOS:**
1. Iniciar sesión exitosamente.
2. Esperar 2 horas sin actividad (o modificar `gc_maxlifetime` a un valor menor para prueba).
3. Intentar acceder a una ruta protegida.

**RESULTADO ESPERADO:**
1. La cookie `VITAHOME_SESSION` tiene `lifetime = 7200` (2 horas).
2. `ini_set('session.gc_maxlifetime', '7200')` configura el garbage collector para limpiar sesiones inactivas después de 2 horas.
3. Después de 2 horas, el garbage collector de PHP elimina el archivo de sesión.
4. Al acceder a una ruta protegida, `Session::isAuthenticated()` retorna `false`.
5. `AuthMiddleware` redirige al login.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada. Difícil de probar en tiempo real (requiere esperar 2 horas).

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Para prueba real, temporalmente reducir `lifetime` a 60 segundos, probar, y luego restaurar. También depende de la probabilidad del garbage collector PHP (`session.gc_probability` / `session.gc_divisor`).

---

### TC-SES-006: Flash messages se muestran una sola vez y se eliminan

**RESUMEN:**
Verificar que los flash messages solo se muestran en el request inmediatamente siguiente y luego se eliminan automáticamente.

**OBJETIVO:**
Validar el mecanismo de flash messages de `Session`: `flash()` → `getFlash()` (marca como leído) → `clearExpiredFlash()` (limpia en siguiente request).

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Realizar login con credenciales incorrectas.
2. Verificar que el flash message "Credenciales inválidas." aparece en la página.
3. Recargar la página (F5) sin enviar formulario.
4. Verificar que el flash message ya NO aparece.

**RESULTADO ESPERADO:**
1. **Request 1 (POST login):**
   - `Session::flash('error', 'Credenciales inválidas.')` almacena `$_SESSION['_flash_error'] = ['message' => '...', 'read' => false]`.
   - Redirect a `auth/login`.
2. **Request 2 (GET login — recarga post-redirect):**
   - `Session::start()` → `clearExpiredFlash()` limpia flash messages marcados como `read`.
   - `Session::getFlash('error')` retorna "Credenciales inválidas." y marca `read = true`.
   - El message se muestra en la vista.
3. **Request 3 (GET login — recarga manual F5):**
   - `Session::start()` → `clearExpiredFlash()` encuentra `_flash_error` con `read = true` y lo elimina.
   - `Session::getFlash('error')` retorna `null`.
   - NO se muestra ningún flash message.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
El mecanismo de flash messages con flag `read` asegura que los mensajes se muestran exactamente una vez.

---

# 8. CATEGORÍA: BASE DE DATOS (8 Casos)

---

### TC-BD-001: Schema crea todas las tablas correctamente

**RESUMEN:**
Verificar que el script `database/schema.sql` crea todas las tablas necesarias para el sistema VitaHome.

**OBJETIVO:**
Validar que el schema define correctamente la estructura de la base de datos con todas las tablas, columnas, índices y restricciones.

**PRECONDICIONES:**
1. MySQL 8.0+ instalado y corriendo.
2. Acceso con usuario root o con permisos CREATE DATABASE.
3. La base de datos `vitahome_db` NO existe previamente (o se eliminará).

**PASOS:**
1. Conectarse a MySQL.
2. Ejecutar `database/schema.sql`.
3. Ejecutar: `SHOW TABLES;`
4. Contar las tablas creadas.

**RESULTADO ESPERADO:**
1. El script se ejecuta sin errores.
2. Se crean 35 tablas (según especificación del MVP).
3. Todas las tablas tienen el engine InnoDB y charset utf8mb4.
4. Las tablas principales incluyen: `usuarios`, `roles`, `pacientes`, `profesionales`, `servicios`, `citas`, `pagos`, `configuracion`, etc.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** MySQL no instalado.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
Ejecutar el schema en un entorno limpio para detectar errores de sintaxis SQL.

---

### TC-BD-002: Seeds insertan registros correctos (168 records)

**RESUMEN:**
Verificar que el script `database/seeds.sql` inserta los datos iniciales necesarios para el funcionamiento del sistema.

**OBJETIVO:**
Validar que los seeds insertan los registros de configuración, roles, y datos maestros necesarios.

**PRECONDICIONES:**
1. MySQL instalado y corriendo.
2. Schema ejecutado exitosamente (TC-BD-001).
3. Tablas vacías (solo estructura).

**PASOS:**
1. Ejecutar `database/seeds.sql`.
2. Verificar la cantidad de registros por tabla.
3. Ejecutar: `SELECT COUNT(*) FROM roles;` y similares para cada tabla con seeds.

**RESULTADO ESPERADO:**
1. El script se ejecuta sin errores.
2. Se insertan 168 registros totales distribuidos entre las tablas configuradas.
3. Cada tabla seed tiene la cantidad esperada de registros.
4. No hay violaciones de foreign key ni duplicados.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** MySQL no instalado. Depende de TC-BD-001.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
Crear un script de verificación de seeds que automatice el conteo de registros por tabla.

---

### TC-BD-003: Test seeds crean 4 usuarios con roles correctos

**RESUMEN:**
Verificar que `database/test_seeds.sql` crea los 4 usuarios de prueba, uno por cada rol del sistema.

**OBJETIVO:**
Validar que los usuarios de prueba tienen los datos correctos para ejecutar los casos de prueba de login.

**PRECONDICIONES:**
1. MySQL instalado y corriendo.
2. Schema y seeds ejecutados (TC-BD-001, TC-BD-002).

**PASOS:**
1. Ejecutar `database/test_seeds.sql`.
2. Ejecutar: `SELECT id, email, rol_id, activo, email_verificado FROM usuarios ORDER BY rol_id;`
3. Verificar los 4 registros.

**RESULTADO ESPERADO:**
1. Se crean 4 usuarios:
   - `paciente@vitahome.com` con `rol_id=1`, `activo=1`, `email_verificado=1`.
   - `profesional@vitahome.com` con `rol_id=2`, `activo=1`, `email_verificado=1`.
   - `coordinador@vitahome.com` con `rol_id=3`, `activo=1`, `email_verificado=1`.
   - `admin@vitahome.com` con `rol_id=4`, `activo=1`, `email_verificado=1`.
2. Los `password_hash` de todos comienzan con `$2y$12$`.
3. Los `token_verificacion` no son nulos.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** MySQL no instalado.

**SEVERIDAD:** Crítica

**RECOMENDACIÓN:**
Verificar que las contraseñas en los test seeds coinciden con las documentadas: `Paciente2026!`, `Profesional2026!`, `Coordinador2026!`, `VitaHome2026!`.

---

### TC-BD-004: Foreign key constraints funcionan correctamente

**RESUMEN:**
Verificar que las restricciones de clave foránea impiden la inserción de datos inconsistentes.

**OBJETIVO:**
Validar que no se puede insertar un usuario con un `rol_id` que no existe en la tabla `roles`.

**PRECONDICIONES:**
1. MySQL instalado y corriendo.
2. Schema ejecutado.
3. Seeds ejecutados.

**PASOS:**
1. Intentar ejecutar:
   ```sql
   INSERT INTO usuarios (rol_id, email, password_hash, nombre, apellido, documento_tipo, documento_numero)
   VALUES (999, 'fk_test@test.com', '$2y$12$hash', 'Test', 'FK', 'CC', '0001112223');
   ```
2. Verificar que la inserción falla.

**RESULTADO ESPERADO:**
1. MySQL lanza error: `Cannot add or update a child row: a foreign key constraint fails`.
2. El `rol_id=999` no existe en la tabla `roles`.
3. La inserción es rechazada, manteniendo la integridad referencial.
4. La tabla `usuarios` no tiene un registro con `rol_id=999`.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** MySQL no instalado.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Verificar FK constraints en todas las tablas que referencian a otras tablas.

---

### TC-BD-005: Constraint UNIQUE en email funciona

**RESUMEN:**
Verificar que la restricción UNIQUE en la columna `email` de la tabla `usuarios` impide emails duplicados a nivel de BD.

**OBJETIVO:**
Validar la integridad de datos a nivel de base de datos como segundo nivel de protección (después de la validación en PHP).

**PRECONDICIONES:**
1. MySQL instalado y corriendo.
2. Schema y test seeds ejecutados.
3. Existe usuario con email `paciente@vitahome.com`.

**PASOS:**
1. Intentar ejecutar:
   ```sql
   INSERT INTO usuarios (rol_id, email, password_hash, nombre, apellido, documento_tipo, documento_numero)
   VALUES (1, 'paciente@vitahome.com', '$2y$12$hash', 'Duplicado', 'Test', 'CC', '9999999999');
   ```
2. Verificar que la inserción falla.

**RESULTADO ESPERADO:**
1. MySQL lanza error: `Duplicate entry 'paciente@vitahome.com' for key 'usuarios.email'` (o similar).
2. La inserción es rechazada.
3. No se crea un segundo usuario con el mismo email.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** MySQL no instalado.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
El constraint UNIQUE es la defensa definitiva contra duplicados, complementando la validación en `AuthController::checkUniqueness()`.

---

### TC-BD-006: Constraint UNIQUE en documento_numero funciona

**RESUMEN:**
Verificar que la restricción UNIQUE en la columna `documento_numero` de la tabla `usuarios` impide documentos duplicados.

**OBJETIVO:**
Validar la integridad de datos para el número de documento a nivel de BD.

**PRECONDICIONES:**
1. MySQL instalado y corriendo.
2. Schema y test seeds ejecutados.
3. Existe usuario con documento `1001234567` (si los test seeds lo usan).

**PASOS:**
1. Obtener un `documento_numero` existente: `SELECT documento_numero FROM usuarios LIMIT 1;`
2. Intentar insertar otro usuario con el mismo `documento_numero`.
3. Verificar que la inserción falla.

**RESULTADO ESPERADO:**
1. MySQL lanza error de duplicado.
2. La inserción es rechazada.
3. No se crea un segundo usuario con el mismo documento.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** MySQL no instalado.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Verificar que el constraint existe en el schema: `UNIQUE INDEX idx_documento_numero (documento_numero)` o similar.

---

### TC-BD-007: CASCADE DELETE funciona (eliminar usuario → eliminar paciente)

**RESUMEN:**
Verificar que al eliminar un registro de `usuarios`, el registro asociado en `pacientes` se elimina automáticamente por la restricción ON DELETE CASCADE.

**OBJETIVO:**
Validar la integridad referencial con acción CASCADE entre `usuarios` y `pacientes`.

**PRECONDICIONES:**
1. MySQL instalado y corriendo.
2. Schema y test seeds ejecutados.
3. Existe un usuario con registro asociado en `pacientes`.

**PASOS:**
1. Crear un usuario de prueba y su registro de paciente.
2. Verificar que existe en ambas tablas: `SELECT * FROM usuarios WHERE id=X; SELECT * FROM pacientes WHERE usuario_id=X;`
3. Eliminar el usuario: `DELETE FROM usuarios WHERE id=X;`
4. Verificar la tabla `pacientes`.

**RESULTADO ESPERADO:**
1. Antes de DELETE: el usuario y su paciente existen.
2. `DELETE FROM usuarios WHERE id=X` se ejecuta exitosamente.
3. El registro en `pacientes` con `usuario_id=X` se elimina automáticamente (CASCADE).
4. `SELECT * FROM pacientes WHERE usuario_id=X` retorna 0 filas.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** MySQL no instalado.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Verificar que la FK en `pacientes` tiene `ON DELETE CASCADE` en el schema.

---

### TC-BD-008: RESTRICT funciona (no se puede eliminar rol con usuarios asignados)

**RESUMEN:**
Verificar que no se puede eliminar un rol que tiene usuarios asignados, gracias a la restricción ON DELETE RESTRICT.

**OBJETIVO:**
Validar la integridad referencial con acción RESTRICT entre `roles` y `usuarios`.

**PRECONDICIONES:**
1. MySQL instalado y corriendo.
2. Schema y test seeds ejecutados.
3. Existe al menos un usuario con `rol_id=1` (Paciente).

**PASOS:**
1. Verificar que existen usuarios con `rol_id=1`: `SELECT COUNT(*) FROM usuarios WHERE rol_id=1;`
2. Intentar eliminar el rol: `DELETE FROM roles WHERE id=1;`
3. Verificar que la eliminación falla.

**RESULTADO ESPERADO:**
1. Existen usuarios con `rol_id=1`.
2. MySQL lanza error: `Cannot delete or update a parent row: a foreign key constraint fails`.
3. El rol NO se elimina.
4. Los usuarios asignados a ese rol mantienen su `rol_id`.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** MySQL no instalado.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
RESTRICT es el comportamiento por defecto en InnoDB si no se especifica ON DELETE. Verificar que el schema no tiene ON DELETE CASCADE en la FK de `usuarios.rol_id`.

---

# 9. CATEGORÍA: UI / FORMULARIOS (8 Casos)

---

### TC-UI-001: Formulario de login renderiza todos los campos

**RESUMEN:**
Verificar que el formulario de login muestra correctamente todos los elementos requeridos.

**OBJETIVO:**
Validar la estructura completa del formulario de login según `views/auth/login.php`.

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/login`.
2. Verificar la presencia de cada elemento del formulario.

**RESULTADO ESPERADO:**
1. Título: `<h1>` con texto "Iniciar Sesión".
2. Subtítulo: `<p>` con texto "Ingresa tus credenciales para acceder a tu cuenta".
3. Campo Email:
   - `<label>` con texto "Correo electrónico".
   - `<input type="email" name="email">` con `required`, `autofocus`, `autocomplete="email"`.
   - Placeholder: "tu@correo.com".
   - Icono de email (✉️).
4. Campo Password:
   - `<label>` con texto "Contraseña".
   - `<input type="password" name="password">` con `required`, `minlength="8"`.
   - Placeholder: "Tu contraseña".
   - Botón toggle (👁️).
5. Checkbox "Recordarme".
6. Link "¿Olvidaste tu contraseña?".
7. Botón "Iniciar Sesión" (`type="submit"`, `class="btn btn--primary btn--block btn--lg"`).
8. Footer: "¿No tienes una cuenta? Regístrate aquí" con link a `auth/registro`.
9. Campo hidden CSRF token.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado. Requiere que la aplicación arranque para renderizar las vistas PHP.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Verificar que el formulario tiene `method="POST"` y `novalidate` (para que la validación sea server-side).

---

### TC-UI-002: Formulario de registro renderiza todos los campos

**RESUMEN:**
Verificar que el formulario de registro muestra correctamente todos los campos requeridos y opcionales.

**OBJETIVO:**
Validar la estructura completa del formulario de registro según `views/auth/register.php`.

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Navegar a `http://localhost/VitaHome/public/index.php?route=auth/registro`.
2. Verificar la presencia de cada elemento.

**RESULTADO ESPERADO:**
1. Título: "Crear Cuenta".
2. Subtítulo: "Regístrate como paciente para solicitar servicios médicos a domicilio".
3. Sección "Datos Personales":
   - Campo Nombre: `<input type="text" name="nombre">` con `required`, `maxlength="100"`, `autofocus`.
   - Campo Apellido: `<input type="text" name="apellido">` con `required`, `maxlength="100"`.
   - Select Tipo de Documento: opciones CC, CE, TI, PP, RC, PA.
   - Campo Número de Documento: `<input type="text" name="documento_numero">` con `required`, `maxlength="20"`.
   - Campo Teléfono (opcional): `<input type="tel" name="telefono">` con prefijo "+57".
4. Sección "Credenciales de Acceso":
   - Campo Email: `<input type="email" name="email">` con `required`, `maxlength="255"`.
   - Campo Contraseña: `<input type="password" name="password">` con `required`, `minlength="8"`, toggle.
   - Campo Confirmar Contraseña: `<input type="password" name="password_confirm">` con `required`, toggle.
5. Checkbox Términos y Condiciones con links.
6. Botón "Crear Mi Cuenta".
7. Footer: "¿Ya tienes una cuenta? Inicia sesión".
8. Campo hidden CSRF token.
9. Campo hidden `rol_id=1`.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Verificar que el select de tipo de documento no incluye `NIT` en la vista HTML (la vista local define CC, CE, TI, PP, RC, PA sin NIT), pero el controller envía una lista que incluye NIT. Verificar consistencia.

---

### TC-UI-003: Botón toggle de contraseña funciona

**RESUMEN:**
Verificar que los botones de toggle en los campos de contraseña alternan correctamente entre mostrar y ocultar el texto.

**OBJETIVO:**
Validar la funcionalidad JavaScript inline del botón toggle en los formularios de login y registro.

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.
2. JavaScript habilitado en el navegador.

**PASOS:**
1. Navegar al formulario de login.
2. Ingresar `MiPassword123` en el campo contraseña.
3. Verificar que el texto está oculto (type="password").
4. Hacer clic en el botón 👁️.
5. Verificar que el texto es visible (type="text").
6. Hacer clic de nuevo.
7. Verificar que el texto vuelve a estar oculto.

**RESULTADO ESPERADO:**
1. Estado inicial: `input.type = "password"`, botón muestra 👁️.
2. Primer clic: `input.type = "text"`, botón cambia a 🙈, `aria-label = "Ocultar contraseña"`.
3. Segundo clic: `input.type = "password"`, botón vuelve a 👁️, `aria-label = "Mostrar contraseña"`.
4. La funcionalidad está implementada via `onclick` inline en el template (líneas 138-144 de `login.php`).

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado.

**SEVERIDAD:** Baja

**RECOMENDACIÓN:**
Probar también en los 3 campos de contraseña del registro (password, password_confirm).

---

### TC-UI-004: Mensajes de error se muestran correctamente por campo

**RESUMEN:**
Verificar que los mensajes de error de validación se muestran junto a cada campo correspondiente.

**OBJETIVO:**
Validar que la vista renderiza los `<span class="form-error">` con `role="alert"` para cada campo con error.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Navegar al formulario de registro.
2. Enviar el formulario con errores en múltiples campos.
3. Verificar que cada campo con error muestra su mensaje correspondiente.

**RESULTADO ESPERADO:**
1. Cada campo con error tiene:
   - Un `<span class="form-error" id="reg-[campo]-error" role="alert">`.
   - El texto del error correspondiente.
   - La clase CSS `form-group--error` en el contenedor del campo.
2. La estructura HTML de error es consistente entre todos los campos.
3. Los errores se renderizan solo para los campos que tienen error, no para todos.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Verificar que los IDs de los `<span>` de error coinciden con los `aria-describedby` de los `<input>`.

---

### TC-UI-005: Flash messages se muestran y son dismissibles

**RESUMEN:**
Verificar que los flash messages se renderizan correctamente con el componente `alert` y que se pueden cerrar.

**OBJETIVO:**
Validar el componente `views/components/alert.php` con la opción `dismissible: true`.

**PRECONDICIONES:**
1. Base de datos MySQL instalada y configurada.
2. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Realizar un login fallido para generar un flash message de error.
2. Verificar que el flash message aparece en la página.
3. Verificar que el flash tiene un botón de cierre (X).
4. Hacer clic en el botón de cierre.
5. Verificar que el flash message desaparece.

**RESULTADO ESPERADO:**
1. El flash message se renderiza con el componente `alert` (llamado en líneas 43-47 de `login.php`).
2. El tipo es `error` con el estilo correspondiente.
3. `dismissible: true` genera un botón de cierre.
4. Al hacer clic en cerrar, el alert se oculta/elimina del DOM.
5. El flash message no reaparece al recargar (ya fue marcado como leído).

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Base de datos MySQL no instalada.

**SEVERIDAD:** Baja

**RECOMENDACIÓN:**
Verificar que el componente `alert.php` implementa la funcionalidad de dismiss.

---

### TC-UI-006: Links entre login y registro funcionan

**RESUMEN:**
Verificar que los links de navegación entre las páginas de login y registro funcionan correctamente.

**OBJETIVO:**
Validar los links internos de autenticación en ambas vistas.

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Navegar a la página de login.
2. Hacer clic en "Regístrate aquí" (línea 198 de `login.php`).
3. Verificar que se navega al formulario de registro.
4. Hacer clic en "Inicia sesión" (línea 434 de `register.php`).
5. Verificar que se navega al formulario de login.

**RESULTADO ESPERADO:**
1. Login → Registro: el link apunta a `\Core\View::url('auth/registro')`.
2. Registro → Login: el link apunta a `\Core\View::url('auth/login')`.
3. Ambos links generan URLs correctas y funcionan.
4. Las páginas se cargan sin errores.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Verificar que `\Core\View::url()` genera URLs absolutas correctas para el entorno local.

---

### TC-UI-007: CSS Design System carga correctamente (7 archivos)

**RESUMEN:**
Verificar que los 7 archivos CSS del Design System se cargan correctamente sin errores 404.

**OBJETIVO:**
Validar que todos los archivos CSS referenciados en `views/layouts/auth.php` existen y se cargan.

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.
2. Los archivos CSS existen en `public/css/` o la ruta configurada.

**PASOS:**
1. Navegar a la página de login.
2. Abrir DevTools (F12) → Network → Filter: CSS.
3. Verificar que se cargan los 7 archivos CSS sin errores.

**RESULTADO ESPERADO:**
Los siguientes 7 archivos CSS se cargan correctamente (status 200):
1. `css/variables.css` — Variables CSS custom properties.
2. `css/reset.css` — Reset/normalize de estilos.
3. `css/layout.css` — Estilos de layout.
4. `css/components.css` — Componentes UI.
5. `css/forms.css` — Estilos de formularios.
6. `css/utilities.css` — Clases utilitarias.
7. `css/responsive.css` — Media queries responsive.

Ninguno devuelve error 404 o 500.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado. Los archivos CSS deben existir en la ruta pública.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Verificar que la función `\Core\View::asset()` genera las rutas correctas para los archivos CSS.

---

### TC-UI-008: Layout auth renderiza correctamente (tarjeta centrada)

**RESUMEN:**
Verificar que el layout de autenticación muestra una tarjeta centrada vertical y horizontalmente con el logo de VitaHome.

**OBJETIVO:**
Validar la estructura del layout `views/layouts/auth.php` con su contenedor `.auth`, tarjeta `.auth__card` y logo.

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.
2. CSS cargado correctamente.

**PASOS:**
1. Navegar a la página de login.
2. Verificar visualmente el layout.
3. Inspeccionar la estructura HTML con DevTools.

**RESULTADO ESPERADO:**
1. La página usa la clase `auth-body` en el `<body>`.
2. `<main class="auth">` contiene la tarjeta.
3. `<div class="auth__card">` envuelve el contenido.
4. El logo VitaHome (SVG con casa + cruz médica) está visible arriba del formulario.
5. El texto "VitaHome" aparece junto al logo.
6. La tarjeta está centrada vertical y horizontalmente en la pantalla.
7. El skip link `<a href="#main-content">` existe para accesibilidad.
8. El contenido del formulario (login/register) se renderiza dentro de la tarjeta.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Verificar el centrado en diferentes resoluciones y asegurar que el layout no se rompe en pantallas pequeñas.

---

# 10. CATEGORÍA: ACCESIBILIDAD (5 Casos)

---

### TC-ACC-001: Todos los inputs del formulario tienen labels asociados

**RESUMEN:**
Verificar que cada campo de entrada (`input`, `select`) tiene un `<label>` asociado correctamente mediante el atributo `for` que coincide con el `id` del campo.

**OBJETIVO:**
Validar el cumplimiento de WCAG 2.1 criterio 1.3.1 (Info and Relationships) y 3.3.2 (Labels or Instructions).

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Navegar al formulario de login.
2. Verificar la asociación label-input para cada campo.
3. Navegar al formulario de registro.
4. Verificar la asociación para todos los campos.

**RESULTADO ESPERADO:**
**Login:**
1. `<label for="login-email">` → `<input id="login-email">` ✔
2. `<label for="login-password">` → `<input id="login-password">` ✔

**Registro:**
1. `<label for="reg-nombre">` → `<input id="reg-nombre">` ✔
2. `<label for="reg-apellido">` → `<input id="reg-apellido">` ✔
3. `<label for="reg-doc-tipo">` → `<select id="reg-doc-tipo">` ✔
4. `<label for="reg-doc-numero">` → `<input id="reg-doc-numero">` ✔
5. `<label for="reg-telefono">` → `<input id="reg-telefono">` ✔
6. `<label for="reg-email">` → `<input id="reg-email">` ✔
7. `<label for="reg-password">` → `<input id="reg-password">` ✔
8. `<label for="reg-password-confirm">` → `<input id="reg-password-confirm">` ✔
9. `<label>` checkbox términos → `<input id="reg-terms">` ✔

Cada `for` coincide exactamente con el `id` del campo.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Ejecutar un audit de accesibilidad con Lighthouse o axe DevTools.

---

### TC-ACC-002: Mensajes de error usan role="alert"

**RESUMEN:**
Verificar que los mensajes de error de validación tienen el atributo `role="alert"` para que los lectores de pantalla los anuncien automáticamente.

**OBJETIVO:**
Validar el cumplimiento de WCAG 2.1 criterio 4.1.3 (Status Messages).

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.
2. Generación de errores de validación.

**PASOS:**
1. Navegar al formulario de login o registro.
2. Provocar un error de validación.
3. Inspeccionar los `<span>` de error con DevTools.

**RESULTADO ESPERADO:**
1. Los mensajes de error usan `<span class="form-error" role="alert">`.
2. `role="alert"` hace que los lectores de pantalla (JAWS, NVDA, VoiceOver) anuncien el error automáticamente cuando aparece en el DOM.
3. Confirmado en las vistas:
   - `login.php` línea 104: `<span class="form-error" id="login-email-error" role="alert">`
   - `login.php` línea 150: `<span class="form-error" id="login-password-error" role="alert">`
   - `register.php`: todos los `<span class="form-error">` tienen `role="alert"`.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado.

**SEVERIDAD:** Alta

**RECOMENDACIÓN:**
Verificar también que el contenedor de flash messages tiene `aria-live="polite"` o similar.

---

### TC-ACC-003: Skip link presente y funcional

**RESUMEN:**
Verificar que existe un "skip link" para saltar directamente al contenido principal, beneficiando a usuarios de teclado y lectores de pantalla.

**OBJETIVO:**
Validar el cumplimiento de WCAG 2.1 criterio 2.4.1 (Bypass Blocks).

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Navegar a cualquier página del sistema.
2. Presionar Tab como primera acción.
3. Verificar que aparece un link "Ir al contenido principal".
4. Presionar Enter.
5. Verificar que el foco se mueve al contenido principal.

**RESULTADO ESPERADO:**
1. En `views/layouts/auth.php` línea 84: `<a href="#main-content" class="skip-link">Ir al contenido principal</a>`.
2. El skip link es el primer elemento focusable de la página.
3. Normalmente está oculto visualmente (CSS `skip-link` posiciona fuera de pantalla).
4. Al recibir foco (Tab), se hace visible.
5. Al activarlo (Enter), el foco se mueve a `<main id="main-content">` (línea 102).
6. Los usuarios de teclado pueden saltar la navegación/header.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Verificar que la clase CSS `skip-link` tiene estilos `:focus` que lo hacen visible.

---

### TC-ACC-004: aria-describedby en inputs con errores

**RESUMEN:**
Verificar que cuando un campo tiene error, el `aria-describedby` del input referencia al `id` del span de error.

**OBJETIVO:**
Validar que los lectores de pantalla pueden asociar el mensaje de error con el campo correspondiente.

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.
2. Errores de validación generados.

**PASOS:**
1. Provocar un error en el campo email del login.
2. Inspeccionar el `<input>` email y el `<span>` de error.
3. Verificar la relación `aria-describedby` → `id`.

**RESULTADO ESPERADO:**
1. Login email con error:
   - `<input aria-describedby="login-email-error">` (línea 99 de `login.php`).
   - `<span id="login-email-error" role="alert">` (línea 104 de `login.php`).
   - El `aria-describedby` solo se establece cuando hay error (condicional `!empty($errors['email'])`).
2. Cuando no hay error: `aria-describedby=""` (cadena vacía).
3. En registro: la misma lógica aplica para todos los campos (ej: `aria-describedby="reg-nombre-error"`).
4. Un lector de pantalla anuncia el contenido del span de error cuando el usuario enfoca el input.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Verificar que el `aria-describedby` vacío no causa problemas en lectores de pantalla. Considerar omitir el atributo completamente cuando no hay error.

---

### TC-ACC-005: Formulario tiene autofocus en el primer campo

**RESUMEN:**
Verificar que el primer campo del formulario recibe el foco automáticamente al cargar la página.

**OBJETIVO:**
Validar el atributo `autofocus` para mejorar la experiencia de los usuarios.

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.

**PASOS:**
1. Navegar a la página de login.
2. Sin hacer clic, verificar qué campo tiene el foco.
3. Navegar a la página de registro.
4. Sin hacer clic, verificar qué campo tiene el foco.

**RESULTADO ESPERADO:**
1. **Login:** El campo email (`id="login-email"`) tiene `autofocus` (línea 100 de `login.php`). El cursor está en el campo email al cargar.
2. **Registro:** El campo nombre (`id="reg-nombre"`) tiene `autofocus` (línea 127 de `register.php`). El cursor está en el campo nombre al cargar.
3. El usuario puede comenzar a escribir inmediatamente sin necesidad de hacer clic.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado.

**SEVERIDAD:** Baja

**RECOMENDACIÓN:**
Solo un elemento por página debería tener `autofocus`. Verificar que no hay conflictos.

---

# 11. CATEGORÍA: RESPONSIVE (5 Casos)

---

### TC-RES-001: Login en móvil (375px) se renderiza correctamente

**RESUMEN:**
Verificar que el formulario de login se visualiza correctamente en dispositivos móviles con ancho de 375px (iPhone SE/8).

**OBJETIVO:**
Validar que los estilos responsive del Design System (`css/responsive.css`) adaptan el formulario para pantallas pequeñas.

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.
2. CSS cargado correctamente (incluyendo `responsive.css`).

**PASOS:**
1. Navegar a la página de login.
2. Abrir DevTools (F12) → Toggle Device Toolbar.
3. Seleccionar dispositivo con ancho 375px (ej: iPhone SE).
4. Verificar la visualización del formulario.

**RESULTADO ESPERADO:**
1. La tarjeta `.auth__card` ocupa el ancho completo con padding lateral.
2. Los campos de email y password ocupan el 100% del ancho disponible.
3. El botón "Iniciar Sesión" ocupa el ancho completo (`btn--block`).
4. El texto es legible sin zoom.
5. No hay overflow horizontal (sin scroll horizontal).
6. El logo está centrado.
7. Los elementos del formulario no se solapan.
8. El viewport meta tag está presente: `<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">`.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado. CSS de responsive debe existir.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Probar también en 320px (ancho mínimo común) para detectar problemas de layout extremo.

---

### TC-RES-002: Registro en móvil se renderiza en una sola columna

**RESUMEN:**
Verificar que el formulario de registro en dispositivos móviles coloca todos los campos en una sola columna en lugar del grid de 2 columnas de desktop.

**OBJETIVO:**
Validar que las clases `form__row--2` se convierten a 1 columna en pantallas móviles.

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.
2. CSS responsive cargado.

**PASOS:**
1. Navegar al formulario de registro.
2. Activar vista móvil (375px) en DevTools.
3. Verificar la disposición de los campos.

**RESULTADO ESPERADO:**
1. Los campos Nombre y Apellido (que en desktop están lado a lado en `form__row--2`) se apilan verticalmente.
2. Los campos Tipo de Documento y Número de Documento se apilan verticalmente.
3. Cada campo ocupa el 100% del ancho.
4. El formulario es scrollable verticalmente sin problemas.
5. El botón "Crear Mi Cuenta" ocupa el ancho completo.
6. Los checkboxes de términos son legibles y clickeables.
7. No hay overflow horizontal.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado.

**SEVERIDAD:** Media

**RECOMENDACIÓN:**
Verificar que la media query en `responsive.css` maneja el breakpoint correctamente para `form__row--2`.

---

### TC-RES-003: Login en tablet (768px) se renderiza correctamente

**RESUMEN:**
Verificar que el formulario de login se visualiza correctamente en dispositivos tablet con ancho de 768px (iPad).

**OBJETIVO:**
Validar la adaptación del formulario para pantallas medianas.

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.
2. CSS responsive cargado.

**PASOS:**
1. Navegar a la página de login.
2. Activar vista tablet (768px) en DevTools.
3. Verificar la visualización.

**RESULTADO ESPERADO:**
1. La tarjeta `.auth__card` tiene un ancho máximo (no ocupa el 100% de la pantalla).
2. La tarjeta está centrada horizontalmente.
3. Los campos del formulario son de ancho adecuado.
4. El formulario es legible y usable sin zoom.
5. El logo y título están proporcionados.
6. No hay overflow horizontal.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado.

**SEVERIDAD:** Baja

**RECOMENDACIÓN:**
Probar también en orientación landscape (1024x768) para verificar que la tarjeta se centra correctamente.

---

### TC-RES-004: Registro en desktop usa grid de 2 columnas

**RESUMEN:**
Verificar que en pantallas de escritorio, el formulario de registro organiza ciertos campos en grid de 2 columnas.

**OBJETIVO:**
Validar que la clase `form__row--2` crea un layout de 2 columnas en pantallas anchas.

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.
2. CSS cargado.

**PASOS:**
1. Navegar al formulario de registro en una pantalla de escritorio (≥1024px).
2. Verificar la disposición de los campos.

**RESULTADO ESPERADO:**
1. Nombre y Apellido están **lado a lado** en la misma fila (`form__row--2`).
2. Tipo de Documento y Número de Documento están **lado a lado** en la misma fila.
3. Teléfono ocupa el ancho completo (no está en grid de 2).
4. Email ocupa el ancho completo.
5. Contraseña y Confirmar Contraseña ocupan el ancho completo cada una.
6. El layout es claro y profesional.

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado.

**SEVERIDAD:** Baja

**RECOMENDACIÓN:**
Verificar que la CSS Grid o Flexbox de `form__row--2` distribuye equitativamente el espacio con gap adecuado.

---

### TC-RES-005: Layout auth card centrada verticalmente en todas las resoluciones

**RESUMEN:**
Verificar que la tarjeta del layout de autenticación está centrada tanto vertical como horizontalmente en todas las resoluciones probadas.

**OBJETIVO:**
Validar que la clase `.auth` del layout de autenticación implementa centrado vertical completo (likely con flexbox o grid).

**PRECONDICIONES:**
1. Servidor Apache/XAMPP corriendo.
2. CSS cargado.

**PASOS:**
1. Navegar a la página de login.
2. Probar las siguientes resoluciones en DevTools:
   - **Móvil:** 375 × 667 (iPhone SE)
   - **Tablet:** 768 × 1024 (iPad)
   - **Desktop:** 1920 × 1080 (Full HD)
3. Para cada resolución, verificar el centrado de la tarjeta.

**RESULTADO ESPERADO:**
1. En todas las resoluciones, la tarjeta `.auth__card` está:
   - Centrada **horizontalmente** en la pantalla.
   - Centrada **verticalmente** o con margen superior proporcional.
2. En móvil (375px), la tarjeta puede ocupar casi todo el alto, pero el contenido sigue centrado.
3. En desktop (1920px), la tarjeta tiene un ancho máximo y está flotando en el centro.
4. No hay desplazamiento innecesario.
5. El `<main class="auth" role="main">` actúa como contenedor de centrado (línea 102 de `auth.php`).

**RESULTADO OBTENIDO:**
Pendiente de ejecución.

**ESTADO:** BLOQUEADO
**Dependencia:** Servidor Apache/XAMPP no verificado. CSS debe existir y cargar correctamente.

**SEVERIDAD:** Baja

**RECOMENDACIÓN:**
Verificar que el CSS usa `display: flex; align-items: center; justify-content: center; min-height: 100vh;` o equivalente para el centrado vertical.

---

# Resumen Final de Casos de Prueba

---

## Totales por Categoría

| #  | Categoría          | Total | PASÓ | FALLÓ | BLOQUEADO | Cobertura |
|----|-------------------|-------|------|-------|-----------|-----------|
| 1  | Login             | 15    | 0    | 0     | 15        | 0%        |
| 2  | Registro          | 18    | 0    | 0     | 18        | 0%        |
| 3  | Logout            | 4     | 0    | 0     | 4         | 0%        |
| 4  | Navegación/Rutas  | 8     | 0    | 0     | 8         | 0%        |
| 5  | Seguridad         | 10    | 0    | 0     | 10        | 0%        |
| 6  | Validaciones      | 12    | 0    | 0     | 12        | 0%        |
| 7  | Sesión            | 6     | 0    | 0     | 6         | 0%        |
| 8  | Base de Datos     | 8     | 0    | 0     | 8         | 0%        |
| 9  | UI/Formularios    | 8     | 0    | 0     | 8         | 0%        |
| 10 | Accesibilidad     | 5     | 0    | 0     | 5         | 0%        |
| 11 | Responsive        | 5     | 0    | 0     | 5         | 0%        |
|    | **TOTAL**         | **99**| **0**| **0** | **99**    | **0%**    |

## Dependencias que Bloquean la Ejecución

| Prioridad | Dependencia | Casos Bloqueados | Acción Requerida |
|-----------|-------------|------------------|------------------|
| 1 (Crítica) | MySQL no instalado | 99 | Instalar MySQL 8.0+, crear BD `vitahome_db`, ejecutar schema.sql y seeds.sql |
| 2 (Crítica) | Apache/XAMPP no verificado | 99 | Verificar que XAMPP está corriendo y la aplicación es accesible en localhost |
| 3 (Alta) | Test seeds no ejecutados | 60+ | Ejecutar database/test_seeds.sql para crear los 4 usuarios de prueba |

## Bugs Identificados en Revisión de Código (Pre-ejecución)

| Bug ID | Severidad | Descripción | Archivo | Línea |
|--------|-----------|-------------|---------|-------|
| BUG-001 | Alta | El login con email no verificado muestra un mensaje diferente que revela información: "Debe verificar su correo electrónico antes de iniciar sesión" en lugar de "Credenciales inválidas" | `app/services/AuthService.php` | 131 |
| BUG-004 | Media | La ruta `post:auth/logout` no tiene middleware CSRF, permitiendo CSRF logout attack | `config/routes.php` | 56 |
| BUG-009 | Alta | Si existen links `<a href="auth/logout">` en la interfaz, no funcionarán porque logout solo acepta POST | `config/routes.php` | 56 |

## Recomendaciones Generales

1. **PRIORIDAD MÁXIMA:** Instalar y configurar MySQL 8.0+ para desbloquear todos los casos de prueba.
2. **Seguridad:** Corregir BUG-001 (fuga de información en login con email no verificado).
3. **Seguridad:** Agregar middleware CSRF a la ruta de logout (BUG-004).
4. **Validación:** Agregar validación server-side para el checkbox de términos y condiciones.
5. **UI:** Verificar que los links de logout usan formularios POST, no enlaces GET.
6. **Testing:** Considerar implementar pruebas unitarias con PHPUnit para las clases de validación y servicios.
7. **Accesibilidad:** Ejecutar auditoría con Lighthouse o axe DevTools después del desbloqueo.
8. **Responsive:** Verificar breakpoints del Design System con dispositivos reales o emulación.

---

## Firmas

| Rol | Nombre | Fecha | Firma |
|-----|--------|-------|-------|
| QA Analyst (Nivel 3) | QA VitaHome | 2026-06-18 | ________________________ |
| Líder de Desarrollo | Pendiente | __________ | ________________________ |
| Project Manager | Pendiente | __________ | ________________________ |

---

> **Nota:** Este documento será actualizado cuando se resuelvan las dependencias bloqueantes. La próxima versión (v2.0) incluirá los resultados de ejecución de todos los casos de prueba.

---

*Documento generado para VitaHome MVP 1.0 — Control de Calidad*
*Versión del documento: 1.0*
*Fecha de creación: 2026-06-18*
*Última actualización: 2026-06-18*
