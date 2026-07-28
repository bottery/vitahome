# SOFTWARE FACTORY OPERATING MODEL

Ciclo de vida estricto que toda Capability debe recorrer para pasar de Idea a Producción. Ningún paso puede saltarse.

## Ciclo de Vida de una Capability

1. **Discovery (PMO/PO):** Definición de requerimientos clínicos, operativos y financieros. Se emite el `CAPABILITY_CATALOG.md`.
2. **Architecture (Arquitecto):** Si impacta el core o la base de datos, se emite un `ADR` (Architecture Decision Record).
3. **Design (PMO/Ingeniería):** Creación del `IMPLEMENTATION_PLAN.md`.
4. **Implementation (Ingeniero):** Desarrollo del código. NO se autorizan ramas directas a main (Feature Branching).
5. **Self Audit (Ingeniero):** El desarrollador debe emitir un documento de `SELF_AUDIT.md` evidenciando que verificó su propio trabajo contra los criterios de aceptación.
6. **Code Review (Review Masters):** Revisión de Backend/Frontend para limpieza de código, patrones y estándares.
7. **DBA Review (Si aplica):** Revisión estricta de concurrencia, índices y bloqueos (`SELECT ... FOR UPDATE`) para evitar Inversión Causal/Deadlocks.
8. **Security Review (Sec Master):** Escaneo de OWASP Top 10 (CSRF, XSS, IDOR, Rate Limiting).
9. **QA (QA Master):** Ejecución de los Test Cases oficiales (`TC-001`, etc.).
10. **Certification:** Estado pasa a `CERTIFIED`. Queda en cola de despliegue.
11. **Release:** Agrupamiento de Capabilities certificadas en una versión candidata.
12. **Go Live:** Pase a producción con autorización del CTO.

## Política de Revisiones Simultáneas
Un PR (Pull Request) no puede ser fusionado hasta obtener la firma oficial de los "Gatekeepers" involucrados en ese cambio específico (Ej. Si el PR toca PDO, requiere DBA. Si toca sesiones, requiere Security).
