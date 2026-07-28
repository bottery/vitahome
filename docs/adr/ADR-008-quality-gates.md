# ADR-008: Quality Gates Estrictos

**Contexto:** Prevención de bugs y regresiones causadas por la IA.
**Problema:** Agentes autónomos de IA pueden inyectar código defectuoso, alucinar librerías y romper el repositorio de manera inadvertida.
**Alternativas:** Review humano 100%, Tests Unitarios Exhaustivos, Quality Gates por IA especializados.
**Decisión:** Institucionalizar *Quality Gates* (Revisiones Funcionales y Arquitectónicas obligatorias) donde Agentes de QA validan estrictamente el trabajo de los Agentes Dev antes de presentar al CTO.
**Consecuencias:** Incremento en el overhead documental y tiempo de Sprint, pero provee la garantía necesaria de mantener 0 deuda técnica antes de realizar integraciones (merges).
**Estado:** Vigente.
