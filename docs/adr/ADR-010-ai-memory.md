# ADR-010: AI Memory System

**Contexto:** Costo, lentitud de inferencia y límites de contexto de los LLMs (consumo de tokens).
**Problema:** Cargar toda la documentación histórica y técnica en cada tarea de un Sprint agota rápidamente la ventana de contexto del agente y encarece exponencialmente la operación, además de generar alucinaciones por "ruido" de contexto no relevante.
**Alternativas:** Almacenamiento vectorial (RAG), Carga de contexto modular estructurada (Manual/Prompts).
**Decisión:** Institucionalizar el *AI Memory System*. Creación del repositorio `/docs/knowledge/` y una estrategia de carga por especialidad definida en `AI_CONTEXT_LOADING.md`.
**Consecuencias:** Ahorro sustancial de tokens, respuestas más rápidas, menor riesgo de alucinación y una curva de "onboarding" óptima para nuevos agentes.
**Estado:** Vigente.
