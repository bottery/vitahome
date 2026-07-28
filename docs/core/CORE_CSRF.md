# 🛡️ Core CSRF

## Objetivo
Prevenir ataques de Cross-Site Request Forgery (CSRF) protegiendo todas las mutaciones de estado originadas desde formularios de la plataforma o llamadas AJAX stateful.

## Responsabilidades
- Generar tokens únicos, criptográficamente seguros y atados temporalmente a la sesión activa.
- Validar tokens entrantes en todas las peticiones `POST`, `PUT` y `DELETE`.

## APIs públicas
- Consumo a través de la fachada `CSRF`.

## Métodos oficiales
- `CSRF::generateToken(): string`
- `CSRF::verifyToken(string $token): bool`
- `CSRF::getTokenField(): string` (Genera el `<input type="hidden">` para formularios HTML).

## Ejemplos de uso
```php
// En Controlador:
if (!CSRF::verifyToken($request->post('csrf_token'))) { 
    return Response::json(['error' => 'CSRF Token Inválido'], 403);
}
```

## Casos prohibidos
- Desactivar la validación CSRF en endpoints de modificación de estado no documentados.
- Reutilizar tokens de forma indefinida omitiendo su renovación.

## Errores comunes
- Olvidar incluir el campo oculto `csrf_token` en vistas HTML.
- Olvidar inyectar el header `X-CSRF-TOKEN` en las llamadas `fetch()` originadas desde la PWA.

## Buenas prácticas
- Asegurarse de que el token rotativo se actualice si la sesión es destruida y reconstruida.

## Compatibilidad
- Depende estrechamente de `Core Session` operativo para su persistencia entre ciclos HTTP.

## Roadmap futuro
- Migración al patrón *Double Submit Cookie* para arquitecturas APIs puras desacopladas.
