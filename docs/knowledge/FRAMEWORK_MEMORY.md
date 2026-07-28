# Memoria del Framework Core

Este documento recopila exclusivamente el funcionamiento técnico y arquitectónico del Framework de VitaHome. **No contiene reglas de negocio**.

## 1. Framework Core
Núcleo del sistema construido en PHP 8.2+. Reside enteramente en la carpeta `/core/` y es agnóstico a la aplicación VitaHome. Está diseñado para ser mantenido únicamente por el rol de Backend PHP Senior.

## 2. MVC (Model-View-Controller)
El patrón estructural del framework.
- **Modelos (`/app/models/`)**: Extienden de `BaseModel`. Única capa autorizada para ejecutar sentencias SQL a través de la instancia PDO inyectada.
- **Vistas (`/views/`)**: Utilizan un motor propio (`View.php`). Las variables son pasadas a través del controlador. Escapan por defecto para evitar XSS (`e()`).
- **Controladores (`/app/controllers/`)**: Actúan como directores de tráfico. Reciben validaciones, invocan Servicios o Modelos, y retornan la Vista o JSON.

## 3. Router
Implementado en `core/Router.php`. Funciona mediante "Query String Routing" (ej. `index.php?route=auth/login`). Soporta resolución dinámica de Controladores y Acciones en base al namespace y verbos HTTP (GET, POST).

## 4. Request
Clase `core/Request.php`. Se encarga de sanitizar automáticamente los inputs globales (`$_GET`, `$_POST`, `$_SERVER`) evitando accesos directos inseguros a superglobales.

## 5. Response
Clase `core/Response.php`. Estandariza la salida de la aplicación, ya sea enviando cabeceras HTTP, redirigiendo o formateando salidas en formato JSON de manera consistente.

## 6. Session
Clase `core/Session.php`. Gestiona las sesiones PHP con seguridad mejorada (regeneración de IDs, protección contra Session Fixation, expiración por inactividad).

## 7. CSRF (Cross-Site Request Forgery)
Manejado nativamente mediante la clase `core/Csrf.php`. Genera tokens por sesión que obligatoriamente deben ser incluidos en todo formulario POST y son validados globalmente.

## 8. Middleware
El framework admite validaciones "antes" de llegar al controlador.
- `AuthMiddleware`: Impide acceso a no logueados.
- `GuestMiddleware`: Impide acceso a usuarios logueados (ej. login).
- `RoleMiddleware`: Control de autorización por perfiles numéricos (1=Paciente, 2=Profesional, 3=Coordinador, 4=Admin).

## 9. BusinessConstants
Archivo o clase centralizada donde se configuran de forma estática los identificadores maestros para el framework, evitando "Magic Numbers" en el código.
