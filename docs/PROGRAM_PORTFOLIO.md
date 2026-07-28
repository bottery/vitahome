# PROGRAM PORTFOLIO - VitaHome

Consolidación estratégica de los portafolios de trabajo de VitaHome, agrupando las capacidades en Programas con objetivos claros de negocio, riesgo y tecnología.

## Programa A: Production Readiness & Core Stabilization
- **Objetivo:** Blindar la plataforma técnica y asegurar la continuidad operativa antes del lanzamiento. Mitiga los bloqueos del CTO.
- **Capabilities Incluidas:** 
  - Gestión de Secrets (`C-SEC-001`)
  - Backups y DRP (`C-DEV-001`)
  - Trazabilidad y APM (`C-DEV-002`)
  - Sincronización Segura HC Offline (`C-CLI-013`)
- **Dependencias:** Ninguna (Bloqueante transversal).
- **Riesgos Mitigados:** Pérdida de datos (P0), Exposición de PHI (P0), Ceguera Operativa (P1).

## Programa B: Patient Safety & Clinical Excellence
- **Objetivo:** Proteger la vida del paciente y evitar iatrogenia domiciliaria, respondiendo al mandato del CMO.
- **Capabilities Incluidas:**
  - Triage Clínico Automático (`C-CLI-010`)
  - Vademécum y Alertas Médicas (`C-CLI-011`)
  - Evolución Longitudinal (`C-CLI-012`)
- **Dependencias:** Programa A.
- **Riesgos Mitigados:** Mortalidad por retrasos de atención de urgencias, Omisión de Socorro, Daño por alergias.

## Programa C: Financial & Operational Autonomy
- **Objetivo:** Desvincular el crecimiento del OPEX, automatizar el recaudo y prevenir cuellos de botella humanos (COO/CFO).
- **Capabilities Incluidas:**
  - Integración Pasarela In-App (`C-COO-003`)
  - Protocolo No-Show SOS & Penalty (`C-PRO-010`)
  - Agenda Autónoma Profesional (`C-PRO-002`)
  - Auto-Dispatch Algorítmico (`C-COO-xxx`)
- **Dependencias:** Programa B (El Triage es necesario para saber si se puede despachar).
- **Riesgos Mitigados:** Fraude financiero, Saturación de Call Center, Pérdidas por tiempos muertos.

## Programa D: Business Growth & Intelligence
- **Objetivo:** Maximizar el LTV del paciente y habilitar precios dinámicos para rentabilidad.
- **Capabilities Incluidas:**
  - Beneficiarios Familiares (`C-PAC-002`)
  - BI y Reportes (`C-ADM-002`)
  - Dispersión Automática de Nómina (`C-FIN-xxx`)
- **Dependencias:** Programa C.
- **Riesgos Mitigados:** Estancamiento de ingresos, Churn de profesionales por demoras de pago.
