# Go-Live Final Backlog

**War Room 001**  
**Documento:** GO_LIVE_FINAL_BACKLOG.md  
**Rol Responsable:** PMO Master  
**Estado:** 🟢 Oficial (CTO Approved)  

El siguiente Backlog define el orden estricto de ejecución para los equipos de Arquitectura, Backend y Frontend. Ningún ticket puede ser iniciado sin haber cerrado (QA Approved) el ticket predecesor.

---

## TICKET 001 (URGENTE) - Infraestructura y Entorno
- **Tipo:** Go Live Blocker (Hotfix requerido)
- **Descripción:** Estandarizar configuración del entorno local y purgar bloqueos/deadlocks de BD para asegurar persistencia.
- **Impacto:** Desbloquea la viabilidad de programar sin falsos positivos.

## TICKET 002 - CQTP Fase 1 (Encuestas e ICV)
- **Tipo:** MVP Pending Implementation
- **Descripción:** Implementar CQTP-01 y CQTP-02. Backend expone APIs, Frontend integra formulario de paciente al cierre de atención.
- **Dependencia:** Ticket 001.

## TICKET 003 - BIFM Fase 1 (Liquidaciones y Ledger)
- **Tipo:** MVP Pending Implementation
- **Descripción:** Implementar BIFM-02 (Cálculo financiero). Backend consolida cron para liquidar y actualizar el Ledger interno de los profesionales.
- **Dependencia:** Ticket 002.

## TICKET 004 - Patient Dashboard
- **Tipo:** MVP Pending Implementation
- **Descripción:** Integración UI/UX del paciente. Visualizar historial, estados del médico en camino y acceso al pago/facturación.
- **Dependencia:** Backend Clínico (Ya existente).

## TICKET 005 - BIFM Fase 2 (UI Billetera)
- **Tipo:** MVP Pending Implementation
- **Descripción:** Implementar BIFM-03. Interfaz del médico para ver sus ganancias calculadas por el Ticket 003.
- **Dependencia:** Ticket 003.

## TICKET 006 - Administrative Closure (El Archivo Final)
- **Tipo:** MVP Pending Implementation
- **Descripción:** Frontend/Backend del Coordinador. Archivar solicitudes validando que Ticket 002 y Ticket 003 estén cerrados y liquidando.
- **Dependencia:** Todos los anteriores.

## TICKET 007 - Operación Cero (Ejecución E2E)
- **Tipo:** Certificación Final
- **Descripción:** Ejecución manual paso a paso del `OPERACION_CERO_MASTER_PLAN.md`.
- **Condición de Inicio:** Todos los tickets del 001 al 006 deben estar 100% integrados y testeados individualmente.
