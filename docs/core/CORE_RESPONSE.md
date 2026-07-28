# 📤 Core Response

## Objetivo
Unificar la salida de datos del servidor hacia los clientes (Navegadores de escritorio o PWA) garantizando cabeceras HTTP correctas.

## Responsabilidades
- Renderizar vistas EJS/HTML estructuradas.
- Devolver cargas útiles JSON estandarizadas para las APIs.
- Manejar redirecciones seguras y limpieza de búferes.

## APIs públicas
- Llamadas estáticas de la clase `Response`.

## Métodos oficiales
- `Response::json(array $data, int $statusCode = 200)`
- `Response::view(string $template, array $data = [])`
- `Response::redirect(string $url)`

## Ejemplos de uso
```php
return Response::json(['success' => true, 'data' => $user], 200);
```

## Casos prohibidos
- Hacer `echo`, `print_r`, o `var_dump` manualmente en los controladores de producción.
- Terminar la ejecución abruptamente con `die()` o `exit()` saltándose la respuesta formal y dejando estados inconsistentes.

## Errores comunes
- Devolver HTML genérico desde un endpoint que la PWA espera que responda estrictamente JSON.
- Enviar encabezados HTTP extra tras haber emitido la respuesta (Error de *headers already sent*).

## Buenas prácticas
- Utilizar siempre códigos HTTP estandarizados (`200 OK`, `401 Unauthorized`, `403 Forbidden`, `409 Conflict`).

## Compatibilidad
- Todas las respuestas JSON configuran automáticamente `Content-Type: application/json; charset=utf-8`.

## Roadmap futuro
- Soporte nativo para Server-Sent Events (SSE) y descargas eficientes (Streaming chunked).
