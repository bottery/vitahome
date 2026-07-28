# 🔴 AUTH_AUDIT_REPORT — VitaHome MVP

## Dictamen: 🔴 REQUIERE HOTFIX

| Metadato | Valor |
|---|---|
| **Fecha** | 2026-06-23 |
| **Auditor** | Auditor Full Stack de Autenticación |
| **Versión** | MVP 1.0.0 |

---

## Resumen Ejecutivo

Se auditó completamente el flujo de autenticación de VitaHome MVP desde el frontend hasta la base de datos. Se detectaron **2 defectos críticos** que impiden el acceso del usuario `admin@vitahome.com`:

1. **BUG CRÍTICO — Discrepancia de Contraseña**: La contraseña documentada en `PROJECT_CREDENTIALS.md` (`Admin2026!`) **NO** coincide con el hash almacenado en la base de datos. El hash corresponde a la contraseña `VitaHome2026!` (la contraseña temporal del seed original). Alguien actualizó `PROJECT_CREDENTIALS.md` con una contraseña nueva pero **NUNCA** actualizó el hash en la base de datos.

2. **BUG CRÍTICO — Ruta admin/dashboard inexistente**: Incluso si el login fuera exitoso con la contraseña correcta (`VitaHome2026!`), la redirección post-login envía al admin a `admin/dashboard`, pero esta ruta **NO** está registrada en `config/routes.php`, lo que produce un error 404.

---

## Auditoría por Capa

### 1. Frontend (`views/auth/login.php`)

- ✅ Formulario correcto: `method=POST`, `action=auth/login`
- ✅ Campos: `name='email'` (`type=email`), `name='password'` (`type=password`)
- ✅ Token CSRF incluido via variable `$_csrf`
- ✅ Validaciones HTML: `required`, `minlength=8`, `autocomplete`
- ✅ Sin JavaScript que altere los datos

> **VEREDICTO: SIN PROBLEMAS**

---

### 2. AuthController (`app/controllers/AuthController.php`)

- ✅ Método `login()` recibe POST correctamente
- ✅ Validación CSRF con `Csrf::isValid()`
- ✅ Lee email con `trim()` y password como string
- ✅ Delega a `AuthService::login(email, password, clientIp)`
- ✅ Regenera CSRF post-submit
- ✅ Maneja resultado success/failure correctamente
- ✅ Flash messages y redirect en caso de error

> **VEREDICTO: SIN PROBLEMAS**

---

### 3. AuthService (`app/services/AuthService.php`)

- ✅ Rate limiting funcional (5 intentos / 15 min por IP)
- ✅ Validación de inputs (email + password)
- ✅ Usa `findByEmail()` (no `findActiveByEmail`) — correcto para anti timing attack
- ✅ Dummy hash para timing-safe verification cuando usuario no existe
- ✅ `password_verify()` contra hash de BD
- ✅ Verificación de usuario activo: `(bool) $user['activo']`
- ✅ Verificación de email verificado: `(bool) $user['email_verificado']`
- ✅ Mensajes genéricos `'Credenciales inválidas.'` (no revela causa específica)
- ✅ Logging detallado via `error_log()`

> **VEREDICTO: SIN PROBLEMAS** — La lógica de autenticación es correcta y segura

---

### 4. Usuario Model (`app/models/Usuario.php`)

- ✅ `findByEmail()` delega a `findBy('email', $email)` del `Core\Model`
- ✅ `findBy()` ejecuta: `SELECT * FROM \`usuarios\` WHERE \`email\` = :value LIMIT 1`
- ✅ Columnas retornadas incluyen: `id`, `rol_id`, `email`, `password_hash`, `activo`, `email_verificado`
- ✅ Coincide exactamente con la estructura de la tabla en `schema.sql`

> **VEREDICTO: SIN PROBLEMAS**

---

### 5. Base de Datos

- ✅ Usuario `admin@vitahome.com` **EXISTE** en la tabla `usuarios` (ID=1)
- ✅ `rol_id = 4` (admin) — correcto
- ✅ `activo = 1` — correcto
- ✅ `email_verificado = 1` — correcto
- ⚠️ `password_hash` = `$2y$12$gJCHnVdv7F6ECKgD0uGEXepMg31TGDCYsWYD.7dzsO615VskLOUxG`
  - ❌ `password_verify('Admin2026!', hash)` = **FALSE**
  - ✅ `password_verify('VitaHome2026!', hash)` = **TRUE**
- 🔴 **CAUSA RAÍZ #1**: El hash corresponde a `'VitaHome2026!'` (`seeds.sql` línea 164), **NO** a `'Admin2026!'` (`PROJECT_CREDENTIALS.md` línea 13)
- Hash en `seeds.sql` y hash en BD son **IDÉNTICOS** — nunca fue actualizado

> **VEREDICTO: 🔴 DEFECTO CRÍTICO — Contraseña documentada incorrecta**

---

### 6. Session (`core/Session.php` + `app/helpers/SessionHelper.php`)

- ✅ `Session::setUser()` regenera ID + establece fingerprint
- ✅ `SessionHelper::login()` prepara datos de sesión y resuelve dashboard
- ✅ `SessionHelper::prepareSessionData()` filtra campos correctamente
- ✅ `getDashboardRoute()` lee `config/roles.php` → `map_id_to_dashboard`
- ⚠️ Para `rol_id=4` → retorna `'admin/dashboard'`

> **VEREDICTO: SIN PROBLEMAS** en sesión, pero la ruta destino no existe

---

### 7. Middleware

- ✅ **AuthMiddleware**: verifica sesión + fingerprint + usuario activo en BD
- ✅ **RoleMiddleware**: verifica `rol_id` contra lista de roles permitidos
- ✅ **AdminMiddleware**: `allowedRoles()` = `[4]` — correcto
- ✅ **CoordinadorMiddleware**: `allowedRoles()` = `[3, 4]` — admin hereda acceso
- ✅ **GuestMiddleware**: redirige a dashboard si ya está autenticado

> **VEREDICTO: SIN PROBLEMAS**

---

### 8. Dashboard

- `config/roles.php` define: `rol_id 4` → `'admin/dashboard'`
- `config/routes.php`: **NO** contiene ninguna ruta `'admin/dashboard'` ni `'*:admin/dashboard'`
- **No existe** `AdminController` ni `AdminDashboardController` en `app/controllers/`
- 🔴 **CAUSA RAÍZ #2**: Ruta `admin/dashboard` no implementada — producirá error 404 post-login

> **VEREDICTO: 🔴 DEFECTO CRÍTICO — Ruta de destino inexistente**

---

### 9. Configuración

- ✅ `config/database.php`: `localhost`, `root`, `''`, `vitahome_db` — correcto
- ✅ `config/app.php`: `bcrypt_cost=12`, `session name=VITAHOME_SESSION`, `lifetime=7200`
- ✅ `config/roles.php`: mapa correcto de IDs a dashboards
- ✅ No existe archivo `.env` (usa config PHP directo) — correcto para XAMPP

> **VEREDICTO: SIN PROBLEMAS**

---

### 10. Seeds y Migraciones

- `seeds.sql` (línea 164): Contraseña temporal documentada como `'VitaHome2026!'`
- `seeds.sql` (línea 167): Hash generado con `password_hash('VitaHome2026!', PASSWORD_BCRYPT, ['cost' => 12])`
- `test_seeds.sql`: **NO** modifica al usuario admin (solo crea paciente ID=2, profesional ID=3, coordinador ID=4)
- Migraciones (003, 004): **NO** alteran la tabla `usuarios` ni la contraseña del admin

> **VEREDICTO:** El seed original es correcto, pero `PROJECT_CREDENTIALS.md` tiene una contraseña diferente

---

### 11. Credenciales — Comparación

| Campo | `PROJECT_CREDENTIALS.md` | Base de Datos | `seeds.sql` | ¿Coincide? |
|---|---|---|---|---|
| **Email** | `admin@vitahome.com` | `admin@vitahome.com` | `admin@vitahome.com` | ✅ |
| **Contraseña** | `Admin2026!` | hash de `VitaHome2026!` | `VitaHome2026!` | ❌ **DISCREPANCIA** |
| **Estado** | Activo | `activo=1` | `activo=1` | ✅ |
| **Rol** | SuperAdministrador | `rol_id=4` (admin) | `rol_id=4` | ✅ |

---

## Causa Raíz

El problema tiene **DOS** causas:

### Causa Raíz #1 (Primaria) — Archivo: `PROJECT_CREDENTIALS.md`, Línea 13

El documento `PROJECT_CREDENTIALS.md` fue actualizado con la contraseña `'Admin2026!'` pero el hash en la base de datos (insertado por `seeds.sql`) corresponde a la contraseña original `'VitaHome2026!'`. En ningún momento se ejecutó un `UPDATE` del `password_hash` para reflejar la nueva contraseña.

### Causa Raíz #2 (Secundaria) — Archivo: `config/routes.php`

No existe la ruta `'admin/dashboard'` en el mapa de rutas. El sistema de roles (`config/roles.php`) mapea `rol_id=4` a `'admin/dashboard'`, pero esta ruta nunca fue registrada. Incluso con credenciales correctas, el admin recibiría un **404** después del login exitoso.

---

## Nivel de Criticidad

> [!CAUTION]
> 🔴 **BLOQUEANTE** — El SuperAdministrador no puede acceder al sistema bajo ninguna circunstancia con las credenciales documentadas, y aún con la contraseña correcta, el destino post-login no existe.

---

## Propuesta de Corrección (No ejecutada — solo recomendación)

### Hotfix Opción A — Actualizar el hash en BD (RECOMENDADA)

1. Generar nuevo hash: `password_hash('Admin2026!', PASSWORD_BCRYPT, ['cost' => 12])`
2. Ejecutar UPDATE en BD:
   ```sql
   UPDATE usuarios SET password_hash = '[nuevo_hash]' WHERE email = 'admin@vitahome.com';
   ```
3. Registrar ruta `admin/dashboard` en `config/routes.php`
4. Crear `AdminController` con método `dashboard()` o redirigir a `coordinador/dashboard`

### Hotfix Opción B — Actualizar PROJECT_CREDENTIALS.md

1. Corregir la contraseña documentada de `'Admin2026!'` a `'VitaHome2026!'`
2. Registrar ruta `admin/dashboard` o redirigir al dashboard del coordinador

---

## Evidencia

Resultados de la verificación directa contra la base de datos:

```
password_verify('Admin2026!', hash)    = FALSE  ❌
password_verify('VitaHome2026!', hash) = TRUE   ✅
```

Hash en `seeds.sql` línea 167:
```
$2y$12$gJCHnVdv7F6ECKgD0uGEXepMg31TGDCYsWYD.7dzsO615VskLOUxG
```

Hash en base de datos actual:
```
$2y$12$gJCHnVdv7F6ECKgD0uGEXepMg31TGDCYsWYD.7dzsO615VskLOUxG
```

> [!IMPORTANT]
> Son **idénticos** — el hash **NUNCA** fue actualizado después de la creación del seed.
