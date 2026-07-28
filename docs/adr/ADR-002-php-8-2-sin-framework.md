# ADR-002: PHP 8.2 Sin Framework

**Contexto:** Requerimientos de servidor e infraestructura.
**Problema:** El proyecto se alojará en un hosting compartido (cPanel) que suele tener restricciones con Composer, terminal y servicios de node/npm.
**Alternativas:** Node.js, Python/Django, PHP con Laravel.
**Decisión:** Utilizar PHP 8.2 sin dependencias externas (Sin Composer ni autoloading automático más allá de clases propias).
**Consecuencias:** Alta compatibilidad con el entorno destino. Menor tiempo de setup en producción. Dificultad para integrar librerías externas fácilmente.
**Estado:** Vigente.
