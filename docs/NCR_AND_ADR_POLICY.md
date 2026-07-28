# NCR AND ADR POLICY

Manual de gestión para los documentos de desviación y decisión arquitectónica de VitaHome. "Si no está documentado, no existe".

## 1. ADR (Architecture Decision Record)
**Objetivo:** Documentar un cambio estructural irreversible o de alto impacto técnico (Ej. Cambiar de MySQL a PostgreSQL, o definir una política de concurrencia).
- **Cuándo crear uno:** Siempre que se añada una librería core, se cambie el flujo de autenticación, se altere el diseño de Base de Datos o se adopte un nuevo patrón de diseño.
- **Formato Obligatorio:** Contexto, Opciones consideradas, Decisión tomada, Consecuencias (Buenas y Malas).
- **Aprobación:** Solo el Principal Architect y el CTO pueden firmar (Aprobar) un ADR.
- **Modificación:** Los ADRs son inmutables una vez aprobados. Si el negocio cambia de rumbo, se escribe un *nuevo* ADR que supercede al anterior.

## 2. NCR (Non-Conformance Report)
**Objetivo:** Documentar una desviación, error o hallazgo de auditoría donde el sistema no cumple con el estándar esperado, y trazar su corrección.
- **Cuándo crear uno:** Tras un War Room, tras una auditoría de Calidad/Seguridad fallida, o cuando un desarrollador identifica una deuda técnica crítica en producción (Ej. Deadlocks recurrentes).
- **Clasificación:** 
  - Crítico (P0): Detiene despliegues. Resolución obligatoria en el Sprint actual.
  - Mayor (P1): Obligatorio antes del siguiente Release Mayor.
  - Menor (P2): Agendado en Backlog.
- **Cómo se cierra:** Un NCR solo se cierra cuando el ingeniero emite un documento `[ID]_IMPLEMENTATION.md` y un `[ID]_SELF_AUDIT.md`, seguido de la aprobación final en un `QA_REPORT`. Jamás se cierra un NCR solo "modificando código en silencio".
