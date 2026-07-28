# ADR-003: Rechazo de Bootstrap 5 en favor de BEM Vanilla

**Contexto:** Necesidad de un framework CSS para acelerar el desarrollo del frontend.
**Problema:** Bootstrap 5 es estándar en la industria pero introduce mucho CSS no utilizado, forzando clases atadas al HTML ("utility classes").
**Alternativas:** Bootstrap 5, Tailwind CSS, Vanilla CSS (BEM).
**Decisión:** Rechazar Bootstrap 5. Construir un Sistema de Diseño CSS propio utilizando Vanilla CSS y la metodología BEM.
**Consecuencias:** Menor peso de descarga (aprox 130KB total), control total del diseño (Aesthetics), pero mayor tiempo inicial de escritura de los CSS base.
**Estado:** Vigente.
