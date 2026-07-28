# CAPABILITY DEPENDENCY MAP - VitaHome

Este documento mapea la jerarquía y dependencia de las capacidades de negocio. Ninguna capacidad "hija" puede ejecutarse exitosamente sin que su capacidad "padre" o "antecesora" haya culminado.

## Árbol de Dependencias Core (Flujo de Atención)

**Autenticación** (Base Transversal)
`C-AUTH-001`
  ↓
**Generación de Demanda**
`C-PAC-001` (Solicitud de Servicio)
  ↓
**Asignación de Recursos**
`C-COO-002` (Asignación Manual MCAI)
  ↓
**Aceptación de Carga**
`C-PRO-001` (Aceptación/Rechazo de Asignación)
  ↓
**Ejecución de Servicio**
`C-PRO-003` (Iniciar Atención)
  ↓
**Documentación Médica**
`C-CLI-001` (Borrador Historia Clínica)
  ↓
**Certificación Médica**
`C-CLI-002` (Cierre Clínico Oficial)
  ↙       ↘
**Liquidación**     **Calidad**
`C-FIN-001`         `C-CAL-001`
(BIFM)              (CQTP)
  ↘       ↙
**Cierre de Expediente**
`C-OPE-001` (Motor de Cierre Administrativo ACE)

---

## Dependencias Aisladas / Huérfanas (Identificadas)
- `C-PAC-002` (Beneficiarios Familiares) -> Depende de C-PAC-001.
- `C-PRO-002` (Agenda Profesional) -> Actualmente huérfana de lógica dura, planificada para la Versión 1.1, pero no bloquea el flujo principal.
- `C-COO-003` (Validación de Pagos) -> Actualmente bloqueada por la falta de integración con pasarelas de pago (Stripe/Wompi).
- `C-ADM-002` (Reportes) -> Depende de C-OPE-001 para recolectar métricas consolidadas.
