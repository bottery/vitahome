# 🚦 Compuertas de Calidad (Gates) de la AI Factory

**Estado:** 🟢 AUTORIZADO POR CTO

Para evitar retrocesos, el desarrollo de cualquier Slice o Épica en VitaHome debe atravesar obligatoriamente estas compuertas (Gates). El paso a la siguiente fase queda estrictamente bloqueado sin la aprobación de la compuerta anterior.

---

## Gate 1: Discovery Review
- **Objetivo:** Asegurar que el requerimiento es claro, valioso y está documentado antes de gastar recursos técnicos.
- **Responsable (Ejecutor):** PMO Agent.
- **Criterio de Entrada:** Solicitud inicial del Negocio/CTO.
- **Criterio de Salida:** Documento del Product Slice (ej. `PS-001.md`) y Storyboard completos.
- **Aprobación Requerida:** CTO (Humano).

## Gate 2: Architecture Review
- **Objetivo:** Diseñar la solución técnica (Contratos, MVC, Consultas) para evitar refactorizaciones futuras.
- **Responsable (Ejecutor):** Software Architect Master.
- **Criterio de Entrada:** Documento del Product Slice aprobado (Gate 1).
- **Criterio de Salida:** `SLICE_ARCHITECTURE.md` definido (Rutas, Modelos, DB, Contratos).
- **Aprobación Requerida:** CTO (Humano).

## Gate 3: Integration Gate (Pre-QA)
- **Objetivo:** Confirmar que los Desarrolladores (Front/Back) cumplieron exactamente lo que el Arquitecto diseñó, sin fallas de contrato ni variables colisionadas (ADR-011).
- **Responsable (Ejecutor):** QA Architecture Agent.
- **Criterio de Entrada:** Código finalizado por los Developer Agents.
- **Criterio de Salida:** `CODE_REVIEW_CHECKLIST.md` aprobado (Cero deuda técnica introducida).
- **Aprobación Requerida:** Software Architect Master.

## Gate 4: Functional QA Review
- **Objetivo:** Validar que el software hace lo que el usuario necesita que haga, sin errores visuales o lógicos.
- **Responsable (Ejecutor):** QA Functional Agent.
- **Criterio de Entrada:** Código fusionado en Staging y Gate 3 aprobado.
- **Criterio de Salida:** `TEST_EXECUTION.md` o Certificado de Pruebas en verde.
- **Aprobación Requerida:** PMO Agent (Para dar por cerrado el Slice).

## Gate 5: Release Readiness (Go-Live)
- **Objetivo:** Autorizar el paso oficial del código al entorno de Producción.
- **Responsable (Ejecutor):** PMO Agent / Architect.
- **Criterio de Entrada:** Gate 4 aprobado y Changelog actualizado.
- **Criterio de Salida:** Código en Producción.
- **Aprobación Requerida:** CTO (Humano).
