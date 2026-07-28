# 🧱 Core Middleware

## Objetivo
Actuar como barrera interceptora y de filtrado de las peticiones HTTP antes de que logren alcanzar al Controlador designado.

## Responsabilidades
- Controlar el acceso perimetral basado en el estado (Auth), verificación de permisos y restricciones de Roles.
- Añadir cabeceras globales a la respuesta (CORS, Políticas de Seguridad de Contenido).
- Ejecutar validaciones pre-procesamiento unificadas.

## APIs públicas
- Interfaz estandarizada `MiddlewareInterface` que todas las clases filtro deben implementar.

## Métodos oficiales
- `handle(Request $request, callable $next, ...$args)`

## Ejemplos de uso
```php
class RoleMiddleware implements MiddlewareInterface {
    public function handle(Request $request, callable $next, $role_id) {
        if (Auth::user()->rol_id !== (int)$role_id) {
            return Response::json(['error' => 'Forbidden'], 403);
        }
        return $next($request);
    }
}
```

## Casos prohibidos
- Colocar lógica de negocio puramente transaccional (mutaciones pesadas de BD, inserciones) dentro de un middleware.
- Retornar vistas completas desde el Middleware (el middleware solo debe bloquear redirigiendo, o devolver JSON de error explícito).

## Errores comunes
- Olvidar llamar a `$next($request)` en el flujo de éxito, provocando que la aplicación se "congele" retornando pantalla en blanco.

## Buenas prácticas
- Diseñar middlewares atómicos y apilables (Ej: `AuthMiddleware` seguido de `RoleMiddleware`) en lugar de crear un "middleware dios" monolítico y poco reutilizable.

## Compatibilidad
- Totalmente integrado en la fase de resolución del `Core Router` como paso previo a instanciar el controlador.

## Roadmap futuro
- Agrupación de middlewares por alias (`'web'`, `'api'`) para agilizar declaraciones repetitivas en el archivo de rutas.
