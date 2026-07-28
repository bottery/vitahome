# 🔐 Core Session

## Objetivo
Gestionar el ciclo de vida de la sesión del usuario de forma segura, estructurada y centralizada, previniendo vulnerabilidades nativas de PHP.

## Responsabilidades
- Iniciar la sesión de PHP de forma segura (`session_start` con parámetros de cookie estrictos: `HttpOnly`, `Secure`, `SameSite`).
- Prevenir ataques de Session Fixation y Session Hijacking.
- Almacenar variables temporales estandarizadas (Flash messages).

## APIs públicas
- Acceso estático mediante la clase `Session`.

## Métodos oficiales
- `Session::init()`
- `Session::get(string $key, $default = null)`
- `Session::set(string $key, $value)`
- `Session::destroy()`
- `Session::flash(string $key, $value)`

## Ejemplos de uso
```php
Session::set('user_id', $usuario->id);
$mensaje = Session::get('flash_success');
```

## Casos prohibidos
- Leer o escribir directamente en la superglobal `$_SESSION`.
- Almacenar objetos pesados (instancias de DB) o datos sensibles en claro (ej. contraseñas) dentro de la sesión.

## Errores comunes
- Olvidar llamar a `Session::init()` al arranque, provocando la pérdida del contexto.
- Sobreescribir claves del sistema reservadas accidentalmente.

## Buenas prácticas
- Rotar el ID de sesión con `session_regenerate_id(true)` inmediatamente después de cada evento de escalada de privilegios (Login exitoso).

## Compatibilidad
- Basado en el motor nativo de sesiones de PHP (`ext/session`).

## Roadmap futuro
- Extracción del almacenamiento en disco (archivos locales) a un handler de base de datos o almacenamiento en memoria (Redis/Memcached).
