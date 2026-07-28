# Auditoría del Acceso al Dashboard del SuperAdministrador

> **Fecha:** 2026-06-23
> **Componente:** Autenticación / Routing / Panel Admin

---

## Revisión paso a paso

1. **config/routes.php**
   No existe la ruta `admin/dashboard` registrada. El archivo únicamente contiene rutas para los módulos de `auth`, `paciente`, `coordinador`, y `profesional`.

2. **AuthController**
   El método `login()` procesa las credenciales delegando en `AuthService` y, en caso de éxito, redirige correctamente a la ruta que le devuelve el servicio en la variable `$result['dashboard']`.

3. **AuthService & SessionHelper**
   `AuthService::login()` invoca a `SessionHelper::login()`, el cual resuelve la ruta destino consultando la configuración en `config/roles.php`. Para el rol de Administrador (`rol_id = 4`), el mapa de rutas `map_id_to_dashboard` devuelve explícitamente el valor `'admin/dashboard'`.

4. **Router**
   El Front Controller recibe la petición para `admin/dashboard` luego de la redirección. Como esta ruta no coincide con ninguna entrada registrada en `routes.php`, el `Router` arroja el error estándar HTTP 404 (Not Found).

5. **Middleware**
   Los comentarios de `routes.php` hacen mención a `'admin' → AdminMiddleware`. No obstante, debido a que el Router falla al intentar resolver la ruta, la petición nunca llega a la fase de validación de middlewares.

6. **Controllers**
   Se verificó el directorio `app/controllers/`. No existe ningún controlador llamado `AdminController.php` ni `SuperAdminController.php`.

7. **Views**
   Se verificó el directorio `views/`. No existen los subdirectorios `views/admin/` ni `views/superadmin/`. Por lo tanto, no hay vistas asociadas al dashboard.

8. **PROJECT_STATUS.md**
   Consultando el estado oficial del proyecto, en la sección de "Módulos", el Módulo 12 "Panel Admin" se encuentra listado con estado **🔴 Pendiente**, sin iniciar (0% de avance).

---

## Conclusión

**E) El Dashboard del SuperAdministrador nunca fue implementado.**

El error HTTP 404 es el comportamiento esperado del Router frente a una ruta inexistente. El flujo de autenticación, la configuración de roles y los helpers están operando correctamente al redirigir al Administrador a `admin/dashboard`, pero el módulo subyacente (Panel Admin) se encuentra en el backlog (Fase pendiente) y aún no cuenta con la infraestructura base (ruta, controlador, vistas) para operar.
