# 📥 Core Request

## Objetivo
Encapsular, unificar y sanitizar los datos de entrada que el cliente envía al servidor a lo largo de cualquier verbo HTTP.

## Responsabilidades
- Extraer de forma limpia parámetros GET, variables POST, y variables dinámicas capturadas en la ruta.
- Sanitizar los inputs por defecto para evitar Inyecciones XSS en el flujo.
- Leer cabeceras HTTP de la petición entrante.

## APIs públicas
- Instancia del objeto `Request` inyectada en los métodos del Controlador y Middleware.

## Métodos oficiales
- `Request::get(string $key, $default = null)`
- `Request::post(string $key, $default = null)`
- `Request::input(string $key, $default = null)` (Resuelve GET o POST).
- `Request::all(): array`
- `Request::header(string $name)`

## Ejemplos de uso
```php
public function procesar(Request $request) {
    $email = $request->post('email');
    $pagina = $request->get('page', 1);
}
```

## Casos prohibidos
- Consumir directamente las superglobales `$_GET`, `$_POST`, `$_REQUEST` o `$_SERVER` en los Controladores o Servicios.
- Desactivar la sanitización global (uso de `htmlspecialchars` implícito) sin advertirlo documentadamente para campos HTML válidos.

## Errores comunes
- Asumir que un campo del Request viene casteado (En HTTP puro todo es texto inicialmente, debe castearse `(int)` o `(bool)` manual si no hay validadores previos).

## Buenas prácticas
- Validar formalmente la existencia e integridad estructural de los datos extraídos del `Request` antes de pasarlos a la capa de Negocio/Service.

## Compatibilidad
- Analiza transparentemente payloads de tipo `application/x-www-form-urlencoded` y `application/json` unificando la lectura de entrada.

## Roadmap futuro
- Integración de una capa formal de Validación declarativa y Casteo Automático (Ej: FormRequests).
