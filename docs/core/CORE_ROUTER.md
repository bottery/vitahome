# 🛣️ Core Router

## Objetivo
Manejar el enrutamiento de peticiones HTTP hacia los controladores y métodos correspondientes en la arquitectura MVC de VitaHome.

## Responsabilidades
- Parsear URIs y métodos HTTP (GET, POST, PUT, DELETE).
- Ejecutar middlewares definidos por ruta antes del controlador.
- Capturar y aislar parámetros dinámicos de la URL.

## APIs públicas
- Métodos estáticos expuestos en la clase `Router`.

## Métodos oficiales
- `Router::get(string $path, array $handler, array $middlewares = [])`
- `Router::post(string $path, array $handler, array $middlewares = [])`
- `Router::put(string $path, array $handler, array $middlewares = [])`
- `Router::delete(string $path, array $handler, array $middlewares = [])`

## Ejemplos de uso
```php
Router::get('/api/admin/usuarios', [AdminUserController::class, 'index'], [RoleMiddleware::class]);
```

## Casos prohibidos
- Declarar lógica de negocio o acceso a base de datos dentro del archivo de rutas (`routes.php`).
- Llamar a vistas (`Response::view()`) directamente desde el Router saltándose los controladores.

## Errores comunes
- Olvidar la barra inicial `/` en la declaración de rutas.
- Solapamiento de rutas estáticas y dinámicas (ej. declarar `/:id` antes que `/profile`).

## Buenas prácticas
- Agrupar rutas semánticamente (Ej: `/api/admin/*`, `/api/profesional/*`).
- Mantener el archivo `routes.php` estrictamente declarativo.

## Compatibilidad
- Compatible con reescritura `.htaccess` estandarizada del servidor Apache.

## Roadmap futuro
- Soporte para grupos de rutas anidados y prefijos comunes para simplificar declaraciones de API.
