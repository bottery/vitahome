# 🔴 BUG_REPORT — Addendum Auditoría de Autenticación

> **Proyecto:** VitaHome — Plataforma de Servicios Médicos Domiciliarios  
> **Versión:** MVP 1.0.0  
> **Fecha:** 2026-06-23  
> **Auditor:** Auditor Full Stack de Autenticación  
> **Método de detección:** Auditoría completa del flujo de autenticación (12 capas)

---

## Nuevos Defectos Detectados

---

### BUG-032 — 🔴 Bloqueante — Discrepancia de Contraseña del Administrador

| Campo | Detalle |
|---|---|
| **ID** | BUG-032 |
| **Severidad** | 🔴 Bloqueante |
| **Componente** | Datos / Documentación |
| **Archivo responsable** | `PROJECT_CREDENTIALS.md` (línea 13) / `database/seeds.sql` (línea 164-167) |
| **Fecha de detección** | 2026-06-23 |
| **Estado** | 🔓 Abierto |
| **Reportado por** | Auditor Full Stack de Autenticación |

#### Descripción

El usuario `admin@vitahome.com` no puede acceder al sistema porque la contraseña documentada en `PROJECT_CREDENTIALS.md` (`Admin2026!`) **NO coincide** con el hash almacenado en la base de datos.

#### Evidencia

```
Contraseña en PROJECT_CREDENTIALS.md:  Admin2026!
Contraseña en seeds.sql (línea 164):   VitaHome2026!
Hash en BD:                             $2y$12$gJCHnVdv7F6ECKgD0uGEXepMg31TGDCYsWYD.7dzsO615VskLOUxG

password_verify('Admin2026!', hash)    → FALSE ❌
password_verify('VitaHome2026!', hash) → TRUE  ✅

Hash en seeds.sql == Hash en BD actual → IDÉNTICOS (nunca se actualizó)
```

#### Causa Raíz

El documento `PROJECT_CREDENTIALS.md` fue creado/actualizado con la contraseña `Admin2026!`, pero el hash en `seeds.sql` (y por tanto en la BD) corresponde a la contraseña temporal original `VitaHome2026!`. **Nunca se ejecutó un UPDATE para cambiar el password_hash** después de modificar la documentación de credenciales.

#### Flujo del Fallo

```
1. Usuario ingresa admin@vitahome.com + Admin2026! (documentada)
2. AuthController::login() → AuthService::login()
3. Usuario::findByEmail() → encuentra usuario (ID=1, activo=1, email_verificado=1)
4. password_verify('Admin2026!', '$2y$12$gJCH...') → FALSE
5. AuthService retorna: ['success' => false, 'message' => 'Credenciales inválidas.']
6. AuthController hace flash('error') + redirect('auth/login')
7. Usuario ve: "Credenciales inválidas"
```

#### Propuesta de Corrección

**Opción A (Recomendada):** Actualizar el hash en la BD para que coincida con la contraseña documentada:
```sql
-- Generar nuevo hash en PHP: password_hash('Admin2026!', PASSWORD_BCRYPT, ['cost' => 12])
UPDATE usuarios SET password_hash = '[nuevo_hash]' WHERE email = 'admin@vitahome.com';
```

**Opción B:** Actualizar `PROJECT_CREDENTIALS.md` con la contraseña real (`VitaHome2026!`).

---

### BUG-033 — 🔴 Bloqueante — Ruta admin/dashboard No Existe

| Campo | Detalle |
|---|---|
| **ID** | BUG-033 |
| **Severidad** | 🔴 Bloqueante |
| **Componente** | Routing / Configuración |
| **Archivo responsable** | `config/routes.php` |
| **Archivo secundario** | `config/roles.php` (línea 55, 81) |
| **Fecha de detección** | 2026-06-23 |
| **Estado** | 🔓 Abierto |
| **Reportado por** | Auditor Full Stack de Autenticación |

#### Descripción

Incluso si el login del administrador fuera exitoso (con la contraseña correcta `VitaHome2026!`), la redirección post-login envía al usuario a la ruta `admin/dashboard`, la cual **NO está registrada** en `config/routes.php`. Esto produce un error **404 Not Found** inmediatamente después del login.

#### Evidencia

```php
// config/roles.php línea 81
'map_id_to_dashboard' => [
    1 => 'paciente/dashboard',
    2 => 'profesional/dashboard',
    3 => 'coordinador/dashboard',
    4 => 'admin/dashboard',       // ← Esta ruta no existe en routes.php
],

// config/routes.php — NO contiene:
// 'get:admin/dashboard' => [...]  ← AUSENTE
// No existe AdminController.php en app/controllers/
```

#### Flujo del Fallo

```
1. Login exitoso → SessionHelper::login() → getDashboardRoute()
2. getDashboardRoute() lee config/roles.php: rol_id 4 → 'admin/dashboard'
3. AuthController::login() ejecuta: $this->redirect('admin/dashboard')
4. Router::dispatch() busca 'get:admin/dashboard' → NO ENCONTRADA
5. Router busca 'admin/dashboard' → NO ENCONTRADA
6. Router::sendError(404, 'Ruta no encontrada: admin/dashboard')
7. Usuario ve: Error 404
```

#### Propuesta de Corrección

**Opción A:** Crear la ruta y controlador:
```php
// config/routes.php
'get:admin/dashboard' => ['AdminController', 'dashboard', 'GET', ['auth', 'admin']],

// Crear: app/controllers/AdminController.php
```

**Opción B (Temporal):** Redirigir al dashboard del coordinador:
```php
// config/roles.php línea 81
4 => 'coordinador/dashboard',  // El admin hereda acceso de coordinador
```

---

## Resumen de Impacto

| BUG | Severidad | Impacto |
|---|---|---|
| BUG-032 | 🔴 Bloqueante | Administrador no puede autenticarse con las credenciales documentadas |
| BUG-033 | 🔴 Bloqueante | Administrador recibiría 404 incluso con login exitoso |

> [!CAUTION]
> Ambos defectos son **mutuamente excluyentes** en manifestación: BUG-032 impide que se alcance BUG-033. Sin embargo, **ambos deben corregirse** para que el administrador pueda acceder al sistema.

---

## Verificaciones Exitosas (Sin Problemas)

| Capa | Veredicto | Notas |
|---|---|---|
| Frontend (login.php) | ✅ OK | Formulario correcto, CSRF incluido |
| AuthController | ✅ OK | Lógica de login correcta |
| AuthService | ✅ OK | Seguridad robusta, anti timing attacks |
| Usuario Model | ✅ OK | SQL correcto, columnas coinciden con schema |
| Session (Core) | ✅ OK | Regeneración, fingerprint, destrucción |
| SessionHelper | ✅ OK | Preparación de datos correcta |
| AuthMiddleware | ✅ OK | Verificación de sesión + BD |
| RoleMiddleware | ✅ OK | Verificación de roles correcta |
| AdminMiddleware | ✅ OK | allowedRoles() = [4] |
| CoordinadorMiddleware | ✅ OK | allowedRoles() = [3, 4] |
| Config (app.php) | ✅ OK | bcrypt_cost=12, session correcta |
| Config (database.php) | ✅ OK | Conexión correcta a vitahome_db |
| Schema (usuarios) | ✅ OK | Tabla correcta, columnas coinciden |
| Migraciones | ✅ OK | No alteran contraseña del admin |
