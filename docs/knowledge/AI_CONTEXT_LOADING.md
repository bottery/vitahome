# Estrategia de Carga de Contexto IA

## Objetivo
Reducir el consumo ineficiente de tokens (ventana de memoria del LLM) asegurando que cada agente solo procese la información estrictamente necesaria.

## 1. Contexto Obligatorio
Documentos que TODO agente debe leer al iniciar una sesión:
1. `Master Prompt` correspondiente al agente.
2. `docs/knowledge/PROJECT_KNOWLEDGE.md` (Vista general rápida).
3. `PROJECT_STATUS.md` (Para saber en qué fase está el proyecto).

## 2. Contexto Opcional (Según Especialidad)
Documentos a cargar "bajo demanda":
- **Arquitectura / Backend Senior**: `FRAMEWORK_MEMORY.md`, `/docs/adr/`.
- **Backend App / DBA**: `BUSINESS_MEMORY.md`, schemas de BD.
- **Frontend**: Specs de diseño, Assets CSS.
- **PMO**: Logs de QA, Implementation Plans activos.

## 3. Contexto Prohibido
Para evitar alucinaciones y agotamiento de tokens, no se deben cargar:
- `CHANGELOG.md` completo (salvo el PMO en fase de Release).
- Archivos `.sql` pesados (solo DBA debe leer los Seeds).
- Documentación obsoleta o Walkthroughs viejos.

## 4. Orden Recomendado de Lectura
1. Leer estado actual (`PROJECT_STATUS.md`).
2. Leer conocimiento (`PROJECT_KNOWLEDGE.md`).
3. Ejecutar tarea solicitada usando el Master Prompt.
