# 🔑 Core Auth

## Objetivo
Proporcionar una fachada para la autenticación y validación de usuarios dentro del ciclo HTTP de la plataforma.

## Responsabilidades
- Verificar y contrastar credenciales (Email y Password) contra los hashes oficiales.
- Autenticar y cerrar sesión de usuarios inyectando marcadores seguros en `Session`.
- Recuperar la entidad o ID del usuario autenticado actualmente.

## APIs públicas
- Acceso global a través de la clase estática `Auth`.

## Métodos oficiales
- `Auth::attempt(string $email, string $password): bool`
- `Auth::login(int $userId)`
- `Auth::logout()`
- `Auth::user(): ?object`
- `Auth::id(): ?int`
- `Auth::check(): bool`

## Ejemplos de uso
```php
if (!Auth::check()) { 
    return Response::redirect('/login'); 
}
$actividadUsuario = ActivityModel::getByUserId(Auth::id());
```

## Casos prohibidos
- Implementar lógicas propias de hashing de passwords (`md5`, `sha1`) fuera de la clase `Auth` o del modelo `Usuario`. Debe usarse estricto `password_hash/password_verify`.
- Almacenar el token en localStorage sin encriptación.

## Errores comunes
- Confundir autenticación (Auth - ¿Quién eres?) con autorización (Middleware/Roles - ¿Qué puedes hacer?).
- Cargar innecesariamente toda la entidad del usuario si solo se requiere su ID relacional.

## Buenas prácticas
- Utilizar consistentemente `Auth::id()` para blindar todas las consultas SQL en el Backend, previniendo fuga de datos de otros inquilinos (IDOR).

## Compatibilidad
- Fuerte acoplamiento con la estructura de la tabla de MySQL `usuarios` y con `Core Session`.

## Roadmap futuro
- Extracción a Provider Pattern para permitir autenticación híbrida (Tokens JWT en APIs puras + Sesiones en admin web).
