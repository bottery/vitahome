# ADR-007: Business Constants

**Contexto:** Valores constantes en la lógica del negocio (ej. rol de Admin = 4).
**Problema:** Los "Magic Numbers" harcodeados en los controladores y vistas hacen que el código sea frágil.
**Alternativas:** Tablas de BD para todo, Constantes globales.
**Decisión:** Agrupar todos los identificadores fijos en una clase de `BusinessConstants`.
**Consecuencias:** Facilita la refactorización, aumenta legibilidad (`Role::ADMIN` en vez de `4`).
**Estado:** Vigente.
