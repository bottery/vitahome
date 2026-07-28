# 🔐 AUTH_FLOW_DIAGRAM — VitaHome MVP

> **Versión:** 1.0  
> **Fecha:** 2026-06-23  
> **Autor:** Auditor Full Stack de Autenticación  
> **Propósito:** Documentar el flujo completo de autenticación desde el frontend hasta el dashboard, incluyendo puntos críticos detectados durante la auditoría.

---

## 1. Diagrama Principal — Flujo de Login Completo

El siguiente diagrama de secuencia muestra **cada paso** del proceso de autenticación, desde que el usuario envía sus credenciales en el formulario hasta que llega al dashboard correspondiente a su rol.

```mermaid
sequenceDiagram
    autonumber
    participant Browser as 🌐 Browser (login.php)
    participant Router as 🔀 Router
    participant Guest as 🚪 GuestMiddleware
    participant AuthCtrl as 🎮 AuthController
    participant CSRF as 🛡️ Csrf
    participant AuthSvc as ⚙️ AuthService
    participant Usuario as 👤 Usuario Model
    participant DB as 🗄️ MySQL (vitahome_db)
    participant Session as 🔑 SessionHelper / Session
    participant RolesConfig as 📋 config/roles.php
    participant AuthMw as 🔒 AuthMiddleware
    participant RoleMw as 👑 RoleMiddleware / AdminMiddleware
    participant Dashboard as 📊 Dashboard

    Browser->>Router: POST /auth/login (email + password + csrf_token)
    Note over Router: Resuelve ruta via clave<br/>'post:auth/login'

    Router->>Guest: Ejecuta middleware de la ruta
    Note over Guest: Verifica que el usuario<br/>NO esté autenticado (sesión vacía)
    alt Usuario YA autenticado
        Guest-->>Browser: Redirect → dashboard (ya tiene sesión)
    end
    Guest->>AuthCtrl: Pasa al controlador

    AuthCtrl->>AuthCtrl: login() recibe email + password desde $_POST

    AuthCtrl->>CSRF: Csrf::isValid($_POST['csrf_token'])
    Note over CSRF: Compara token enviado<br/>contra token almacenado en $_SESSION
    alt Token CSRF inválido
        CSRF-->>Browser: Error 403 — Token CSRF inválido
    end

    AuthCtrl->>AuthSvc: AuthService->login(email, password, ip)

    Note over AuthSvc: ── RATE LIMITING ──
    AuthSvc->>AuthSvc: isRateLimited(email, ip)
    alt Límite de intentos excedido
        AuthSvc-->>AuthCtrl: throw AuthException (rate limited)
        AuthCtrl-->>Browser: Error — Demasiados intentos, intente más tarde
    end

    Note over AuthSvc: ── VALIDACIÓN DE INPUTS ──
    AuthSvc->>AuthSvc: validateLoginInput(email, password)
    alt Inputs inválidos (email vacío, formato incorrecto, etc.)
        AuthSvc-->>AuthCtrl: throw ValidationException
        AuthCtrl-->>Browser: Error — Datos de entrada inválidos
    end

    Note over AuthSvc: ── BÚSQUEDA DE USUARIO ──
    AuthSvc->>Usuario: findByEmail(email)
    Usuario->>DB: SELECT * FROM usuarios WHERE email = :value
    DB-->>Usuario: Row resultado (o null)
    Usuario-->>AuthSvc: Objeto Usuario (o null)

    alt Usuario NO encontrado
        AuthSvc->>AuthSvc: Registrar intento fallido
        AuthSvc-->>AuthCtrl: throw AuthException (credenciales inválidas)
        AuthCtrl-->>Browser: Error — Credenciales incorrectas
    end

    Note over AuthSvc: ── VERIFICACIÓN DE CONTRASEÑA ──
    AuthSvc->>AuthSvc: password_verify(password, usuario->password)
    alt Contraseña NO coincide
        AuthSvc->>AuthSvc: Registrar intento fallido
        AuthSvc-->>AuthCtrl: throw AuthException (credenciales inválidas)
        AuthCtrl-->>Browser: Error — Credenciales incorrectas
    end

    Note over AuthSvc: ── VERIFICACIÓN DE ESTADO ──
    AuthSvc->>AuthSvc: Verificar activo == 1
    alt Cuenta desactivada (activo != 1)
        AuthSvc-->>AuthCtrl: throw AuthException (cuenta desactivada)
        AuthCtrl-->>Browser: Error — Su cuenta está desactivada
    end

    AuthSvc->>AuthSvc: Verificar email_verificado == 1
    alt Email NO verificado
        AuthSvc-->>AuthCtrl: throw AuthException (email no verificado)
        AuthCtrl-->>Browser: Error — Debe verificar su email
    end

    Note over AuthSvc: ══ LOGIN EXITOSO ══

    AuthSvc->>Session: SessionHelper::login(usuario)
    Session->>Session: prepareSessionData(usuario)
    Session->>Session: Session::setUser(data)
    Session->>Session: session_regenerate_id(true)
    Session->>Session: setFingerprint(User-Agent + IP hash)
    Note over Session: $_SESSION contiene:<br/>user_id, nombre, email,<br/>rol_id, fingerprint

    AuthSvc-->>AuthCtrl: Login exitoso → retorna usuario

    AuthCtrl->>RolesConfig: Consulta map_id_to_dashboard[rol_id]
    Note over RolesConfig: rol_id 1 → 'user/dashboard'<br/>rol_id 2 → 'employee/dashboard'<br/>rol_id 3 → 'manager/dashboard'<br/>rol_id 4 → 'admin/dashboard'
    RolesConfig-->>AuthCtrl: Ruta dashboard = 'admin/dashboard'

    AuthCtrl-->>Browser: Redirect → /admin/dashboard

    Note over Browser: ── NUEVA PETICIÓN AL DASHBOARD ──
    Browser->>Router: GET /admin/dashboard
    Router->>AuthMw: Ejecuta AuthMiddleware

    AuthMw->>Session: Verifica sesión activa
    AuthMw->>AuthMw: Valida fingerprint (User-Agent + IP)
    AuthMw->>DB: Verifica usuario activo en BD
    alt Sesión inválida o fingerprint no coincide
        AuthMw-->>Browser: Redirect → /auth/login
    end
    AuthMw->>RoleMw: Pasa al siguiente middleware

    RoleMw->>Session: Obtiene rol_id de la sesión
    Note over RoleMw: AdminMiddleware verifica<br/>rol_id == 4
    alt Rol insuficiente
        RoleMw-->>Browser: Error 403 — Acceso denegado
    end

    RoleMw->>Dashboard: Acceso concedido ✅
    Dashboard-->>Browser: Renderiza vista del dashboard
```

---

## 2. Diagrama de Arquitectura de Componentes

Este diagrama muestra la **relación entre las capas** del sistema de autenticación y cómo fluyen las dependencias.

```mermaid
flowchart TB
    subgraph FRONTEND["🌐 Frontend"]
        LoginView["views/auth/login.php<br/>Formulario HTML + CSRF token"]
    end

    subgraph ROUTING["🔀 Routing & Middleware"]
        Router["Router<br/>config/routes.php"]
        GuestMw["GuestMiddleware"]
        AuthMw["AuthMiddleware"]
        RoleMw["RoleMiddleware /<br/>AdminMiddleware"]
    end

    subgraph CONTROLLER["🎮 Controller"]
        AuthCtrl["AuthController<br/>→ login()"]
    end

    subgraph SERVICE["⚙️ Service Layer"]
        AuthSvc["AuthService<br/>→ login(email, password, ip)<br/>→ isRateLimited()<br/>→ validateLoginInput()"]
    end

    subgraph MODEL["👤 Model Layer"]
        UsuarioModel["Usuario Model<br/>→ findByEmail()<br/>extends BaseModel<br/>→ Core\\Model::findBy()"]
    end

    subgraph SESSION["🔑 Session Management"]
        SessionHelper["app/helpers/SessionHelper<br/>→ login()<br/>→ prepareSessionData()<br/>→ setFingerprint()"]
        SessionCore["core/Session<br/>→ setUser()<br/>→ regenerate()<br/>→ get() / set()"]
        PHPSession["PHP \$_SESSION"]
    end

    subgraph DATABASE["🗄️ Database"]
        MySQL["MySQL — vitahome_db"]
        TableUsuarios["tabla: usuarios<br/>id, nombre, email, password,<br/>rol_id, activo, email_verificado"]
    end

    subgraph CONFIG["📋 Configuration"]
        AppConfig["config/app.php"]
        DBConfig["config/database.php"]
        RolesConfig["config/roles.php<br/>→ map_id_to_dashboard"]
    end

    %% Flujo principal
    LoginView -->|"POST email + password"| Router
    Router -->|"'post:auth/login'"| GuestMw
    GuestMw --> AuthCtrl
    AuthCtrl --> AuthSvc
    AuthSvc --> UsuarioModel
    UsuarioModel -->|"SELECT * FROM usuarios<br/>WHERE email = :value"| MySQL
    MySQL --> TableUsuarios

    %% Flujo de sesión
    AuthSvc --> SessionHelper
    SessionHelper --> SessionCore
    SessionCore --> PHPSession

    %% Flujo post-login
    AuthCtrl -->|"Consulta dashboard por rol"| RolesConfig
    Router -->|"GET /admin/dashboard"| AuthMw
    AuthMw --> SessionCore
    AuthMw -->|"Verifica activo en BD"| MySQL
    AuthMw --> RoleMw
    RoleMw --> SessionCore

    %% Configuración
    AuthSvc -.->|"usa"| AppConfig
    UsuarioModel -.->|"conexión"| DBConfig

    %% Estilos
    style FRONTEND fill:#e1f5fe,stroke:#0288d1,stroke-width:2px
    style ROUTING fill:#fff3e0,stroke:#f57c00,stroke-width:2px
    style CONTROLLER fill:#e8f5e9,stroke:#388e3c,stroke-width:2px
    style SERVICE fill:#f3e5f5,stroke:#7b1fa2,stroke-width:2px
    style MODEL fill:#fce4ec,stroke:#c62828,stroke-width:2px
    style SESSION fill:#fff8e1,stroke:#f9a825,stroke-width:2px
    style DATABASE fill:#efebe9,stroke:#4e342e,stroke-width:2px
    style CONFIG fill:#e0f2f1,stroke:#00695c,stroke-width:2px
```

---

## 3. 🚨 Puntos Críticos Detectados

> [!CAUTION]
> Los siguientes puntos críticos fueron identificados durante la auditoría del flujo de autenticación. Ambos **impiden el funcionamiento correcto del login** en el MVP actual.

### PUNTO 1: Discrepancia de Contraseña en Seeds

| Aspecto | Detalle |
|---|---|
| **Severidad** | 🔴 **CRÍTICA** |
| **Archivo afectado** | `database/seeds.sql` vs `PROJECT_CREDENTIALS.md` |
| **Descripción** | El archivo `seeds.sql` inserta el usuario administrador con la contraseña hasheada de **`VitaHome2026!`**, pero el archivo `PROJECT_CREDENTIALS.md` documenta que la contraseña del admin es **`Admin2026!`**. |
| **Impacto** | Al intentar hacer login con las credenciales documentadas (`Admin2026!`), `password_verify()` fallará porque el hash almacenado en la base de datos corresponde a `VitaHome2026!`. El administrador **no podrá iniciar sesión** usando la contraseña documentada. |
| **Solución** | Alinear `seeds.sql` para que el hash corresponda a `Admin2026!`, o actualizar `PROJECT_CREDENTIALS.md` para documentar `VitaHome2026!` como la contraseña correcta. |

```diff
-- En database/seeds.sql (opción: actualizar el hash)
- INSERT INTO usuarios (..., password, ...) VALUES (..., '$2y$12$[hash_de_VitaHome2026!]', ...);
+ INSERT INTO usuarios (..., password, ...) VALUES (..., '$2y$12$[hash_de_Admin2026!]', ...);
```

---

### PUNTO 2: Ruta `admin/dashboard` NO Existe en Routes

| Aspecto | Detalle |
|---|---|
| **Severidad** | 🔴 **CRÍTICA** |
| **Archivo afectado** | `config/routes.php` + `config/roles.php` |
| **Descripción** | Tras un login exitoso, `config/roles.php` mapea `rol_id 4` (admin) a la ruta `'admin/dashboard'`. Sin embargo, esta ruta **NO está definida** en `config/routes.php`. |
| **Impacto** | Después de autenticarse correctamente, el admin será redirigido a `/admin/dashboard`, pero el Router no encontrará la ruta y devolverá un **error 404**. El login funciona internamente pero el usuario nunca llega al dashboard. |
| **Solución** | Agregar la ruta `'get:admin/dashboard'` en `config/routes.php` apuntando al controlador y vista correspondientes, con los middlewares `AuthMiddleware` y `AdminMiddleware`. |

```diff
-- En config/routes.php
+ 'get:admin/dashboard' => [
+     'controller' => 'AdminController',
+     'action'     => 'dashboard',
+     'middleware'  => ['AuthMiddleware', 'AdminMiddleware'],
+ ],
```

---

## 4. 📁 Inventario de Archivos del Flujo de Autenticación

La siguiente tabla enumera **todos los archivos** involucrados en el flujo de autenticación, organizados por capa arquitectónica.

| Capa | Archivo | Función |
|---|---|---|
| **Frontend** | `views/auth/login.php` | Formulario HTML de login con campo email, password y token CSRF oculto |
| **Routes** | `config/routes.php` | Define la ruta `'post:auth/login'` → `AuthController@login` con `GuestMiddleware` |
| **Middleware** | `app/middleware/GuestMiddleware.php` | Verifica que el usuario **NO** tenga sesión activa (redirige si ya está autenticado) |
| **Middleware** | `app/middleware/AuthMiddleware.php` | Verifica sesión activa + fingerprint válido + usuario activo en BD |
| **Middleware** | `app/middleware/AdminMiddleware.php` | Verifica que `rol_id` del usuario en sesión corresponda al rol de administrador |
| **Controller** | `app/controllers/AuthController.php` | Método `login()`: recibe POST, valida CSRF, delega a AuthService, redirige al dashboard |
| **Service** | `app/services/AuthService.php` | Método `login(email, password, ip)`: rate limiting, validación, búsqueda de usuario, verificación de contraseña y estado, creación de sesión |
| **Model** | `app/models/Usuario.php` | Método `findByEmail()`: delega a `BaseModel` → `Core\Model::findBy()` para ejecutar query |
| **Session** | `core/Session.php` | Clase core para gestión de `$_SESSION`: `setUser()`, `get()`, `set()`, `regenerate()`, `destroy()` |
| **Session** | `app/helpers/SessionHelper.php` | Helper de alto nivel: `login()`, `prepareSessionData()`, `setFingerprint()`, `isLoggedIn()` |
| **Config** | `config/app.php` | Configuración general de la aplicación (nombre, entorno, debug, URL base) |
| **Config** | `config/database.php` | Credenciales y parámetros de conexión MySQL (host, dbname, user, password) |
| **Config** | `config/roles.php` | Mapeo `rol_id → nombre` y `map_id_to_dashboard` (ej: `4 → 'admin/dashboard'`) |
| **Database** | `database/seeds.sql` | Datos iniciales: usuario admin con hash de contraseña y rol_id = 4 |
| **Database** | `database/test_seeds.sql` | Datos de prueba para entorno de testing |
| **Schema** | `database/schema.sql` | DDL de tabla `usuarios`: `id`, `nombre`, `email`, `password`, `rol_id`, `activo`, `email_verificado`, timestamps |

---

## 5. 📊 Resumen del Flujo

```mermaid
flowchart LR
    A["👤 Usuario"] -->|"email + password"| B["📄 login.php"]
    B -->|"POST"| C["🔀 Router"]
    C -->|"GuestMiddleware ✅"| D["🎮 AuthController"]
    D -->|"CSRF ✅"| E["⚙️ AuthService"]
    E -->|"Rate Limit ✅<br/>Validación ✅"| F["👤 Usuario Model"]
    F -->|"SQL Query"| G["🗄️ MySQL"]
    G -->|"password_verify ✅<br/>activo ✅<br/>email_verificado ✅"| H["🔑 SessionHelper"]
    H -->|"Sesión creada"| I["↩️ Redirect"]
    I -->|"admin/dashboard"| J["🔒 AuthMiddleware"]
    J -->|"Sesión ✅<br/>Fingerprint ✅"| K["👑 AdminMiddleware"]
    K -->|"rol_id ✅"| L["📊 Dashboard"]

    style A fill:#e3f2fd,stroke:#1565c0
    style L fill:#e8f5e9,stroke:#2e7d32
    style I fill:#fff3e0,stroke:#ef6c00
```

---

> [!IMPORTANT]
> Este documento fue generado como parte de la auditoría de autenticación del proyecto VitaHome MVP. Los **dos puntos críticos** identificados (discrepancia de contraseña y ruta inexistente) deben resolverse **antes de considerar el flujo de login como funcional**.

---

*Documento generado el 2026-06-23 por el Auditor Full Stack de Autenticación.*
