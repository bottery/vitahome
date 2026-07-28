# Registro Cronológico de Decisiones (Decision Log)

Registro histórico de las decisiones clave de la arquitectura y gobierno del proyecto.

| ID | Fecha | Responsable | Motivo | Impacto | Estado | ADR Ref |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| DL-001 | 2026-06-15 | CTO | Evitar dependencias pesadas y bloatware. | Alto: Desarrollo desde cero en PHP. | Vigente | [ADR-001](#) / [ADR-004](#) |
| DL-002 | 2026-06-15 | Arquitectura | Mantener compatibilidad universal en hosting cPanel. | Medio: Se descarta Node/Docker para despliegues. | Vigente | [ADR-002](#) |
| DL-003 | 2026-06-15 | CTO | Celeridad en desarrollo de UI de paneles. | Medio: CSS puro pero basado en grilla moderna. | Vigente | [ADR-003](#) |
| DL-004 | 2026-06-15 | PMO | Separación de UI por actor. | Alto: PWA para pacientes/profesionales, Desktop para Admin. | Vigente | [ADR-005](#) / [ADR-006](#) |
| DL-005 | 2026-06-16 | Arquitectura | Estandarización de IDs en código. | Bajo: Uso de `BusinessConstants.php` obligatorio. | Vigente | [ADR-007](#) |
| DL-006 | 2026-06-18 | CTO | Detener acumulación de deuda técnica. | Alto: Institucionalización de Quality Gates. | Vigente | [ADR-008](#) |
| DL-007 | 2026-06-25 | CAIA | Control sobre ecosistema de agentes IA. | Alto: Creación de Master Prompts y flujos. | Vigente | [ADR-009](#) |
| DL-008 | 2026-06-25 | CAIA | Eficiencia de ventanas de contexto en LLMs. | Alto: Sistema de Memoria IA (Context Loading). | Vigente | [ADR-010](#) |
