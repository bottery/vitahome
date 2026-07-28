# ADR-009: Agent Governance

**Contexto:** Desorden en las responsabilidades de los LLMs.
**Problema:** Los agentes de IA pueden salirse de su rol temporal y modificar archivos que no les corresponden (ej. Frontend modificando Base de Datos), dañando el trabajo concurrente de otros agentes.
**Alternativas:** Prompt único gigante para toda tarea, Prompts especializados inmutables (Master Prompts).
**Decisión:** *Agent Governance*. Establecer un sistema de 10 roles estrictos con *Master Prompts* inmutables que delimitan la autoridad de lectura/escritura de cada agente.
**Consecuencias:** Especialización eficiente, eliminación de colisiones de código y flujos de trabajo altamente predecibles.
**Estado:** Vigente.
