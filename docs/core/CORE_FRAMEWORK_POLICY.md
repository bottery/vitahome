# 🏛️ Política del Framework Core (VitaHome)

## Objetivo
Establecer las directrices universales para el uso del framework propietario de VitaHome, separando radicalmente el código de infraestructura del código de negocio.

## Responsabilidades
- Mantener el ciclo de vida de la petición HTTP.
- Aislar la complejidad del enrutamiento, seguridad y sesión.
- Prevenir vulnerabilidades estándar (XSS, CSRF, SQLi).

## APIs públicas
- Clases ubicadas bajo el namespace o directorio `core/`.

## Métodos oficiales
- `App::run()`
- `Config::get()`

## Ejemplos de uso
Los desarrolladores deben extender los `Controller` y usar `Service` para la lógica de negocio.

## Casos prohibidos
- Modificar el código fuente de las clases dentro de `core/` para arreglar un bug de negocio.
- Usar funciones nativas como `$_GET`, `$_POST`, `$_SESSION` directamente en los controladores.

## Errores comunes
- Violar el patrón MVC escribiendo código HTML en los modelos.
- No utilizar la clase `Request` para sanitizar inputs.

## Buenas prácticas
- Todo acceso a infraestructura debe pasar por las fachadas del Core.

## Compatibilidad
- PHP 8.0+.
- Arquitectura Vanilla MVC de VitaHome.

## Roadmap futuro
- Migración a un autoloader PSR-4 estandarizado.
- Contenedor de Inyección de Dependencias (DI Container).

## Checklists y Certificación de Calidad
Todos los desarrollos bajo este framework deben regirse por los estándares de calidad y revisión técnica documentados. El cumplimiento de los siguientes checklists es **obligatorio** antes de cualquier pase a certificación o integración:
- [Checklist de Arquitectura](../quality/ARCHITECTURE_CHECKLIST.md)
- [Checklist de Code Review](../quality/CODE_REVIEW_CHECKLIST.md)
- [Guía de QA Arquitectura](../quality/QA_ARCHITECTURE_CHECKLIST.md)
