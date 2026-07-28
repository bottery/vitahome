# ❄️ AI Factory Versión 2.0 (Frozen)

**Estado:** 🟢 AUTORIZADO POR CTO  
**Fecha de Congelamiento:** 2026-06-25

Con este documento, la metodología de desarrollo de VitaHome (AI Factory) queda **congelada oficialmente** y rige para los próximos 18 meses. Ningún agente, desarrollador o coordinador tiene autoridad para saltarse este protocolo.

---

## 1. Mejoras Introducidas (Por qué pasamos a la v2.0)
La versión 1.0 (MVP incial) sufría de solapamiento de roles. Los desarrolladores tomaban decisiones arquitectónicas sobre la marcha, y el QA evaluaba código y funcionalidad al mismo tiempo, generando cuellos de botella. 
En la **v2.0**, separamos rígidamente la responsabilidad: el Arquitecto *diseña*, el Developer *escribe*, el QA Técnico *audita el código*, y el QA Funcional *prueba el producto*.

## 2. Lecciones Aprendidas de la v1.0
- **Lógica en las vistas:** Causó el `BUG-043` y colisión de variables. Resuelto con el `ADR-011` y estricto QA Architecture.
- **Pérdida de foco:** Los agentes a veces modificaban el Roadmap sin autorización. Resuelto limitando los roles (solo PMO / CTO tocan el Roadmap).
- **Consultas N+1:** Controladores lentos por consultas iterativas. Resuelto obligando al uso de Services y un diseño arquitectónico pre-aprobado (Gate 2).

## 3. Nuevos Gates Oficiales
La compuerta más importante añadida en la v2.0 es el **Integration Gate (Gate 3)**. Garantiza que QA Funcional jamás reciba software que internamente es "basura" (incluso si externamente parece funcionar). 

## 4. Nuevas Categorías de Incidencias
Se establecen tipologías oficiales para el reporte de fallas:
- **BUG:** Falla funcional estándar (ej. Un botón no envía el formulario).
- **BIFM (Bug in Framework Modification):** Falla crítica por alterar el Core sin permiso.
- **ECI (Error Crítico de Integración):** Falla donde Backend y Frontend no logran entenderse porque se rompió el contrato de datos JSON dictado por el Arquitecto. Provoca rechazo automático en el Gate 3.

## 5. Políticas Obligatorias Inquebrantables
1. **Ningún código a Producción sin pasar los 5 Gates.**
2. **Cero creación de agentes fantasma:** Si un rol no está en el `AI_FACTORY_AGENT_CATALOG.md`, no puede crearse ni participar.
3. **El CTO tiene Veto Supremo:** Cualquier Gate puede ser revertido por orden directa del CTO (Humano) para proteger el negocio.
