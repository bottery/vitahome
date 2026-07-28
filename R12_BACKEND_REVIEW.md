# BACKEND REVIEW — SPRINT R1.2 (PROFESSIONAL JOURNEY)

**Dictamen:** 🔴 REQUIERE HOTFIX

He auditado exclusivamente el flujo de aceptación y rechazo de asignaciones (`ProfesionalService::procesarDecision()`). A continuación, las respuestas a los criterios de validación:

## 1. Transaccionalidad de la Aceptación
**Estado: 🟢 APROBADO**
La función emplea adecuadamente los bloques `beginTransaction()` y `commit()`, asegurando que las escrituras a la solicitud y a las tablas de log se realicen de manera atómica.

## 2. ROLLBACK Lógico en Rechazo
**Estado: 🔴 REQUIERE HOTFIX (CRÍTICO)**
Cuando el profesional toma la decisión `RECHAZAR`, el sistema anula correctamente la asignación (`updateProfesional(..., null)`), pero **modifica el estado general de la solicitud a `3` (Rechazada)**. Esto destruye la solicitud del paciente. El comportamiento correcto frente al rechazo de un candidato es devolver la solicitud al pool de MCAI para el siguiente candidato, retornando la solicitud al estado `1` (Pendiente de Asignación).

## 3. Registro de Auditoría
**Estado: 🟢 APROBADO**
Se registran exitosamente tanto los cambios de estado en `solicitud_estados` (historial) como en el log forense global (`logAuditoria`) pasando explícitamente el `accionAudit` correcto (`aceptar_solicitud` o `rechazar_solicitud`).

## 4. Validación de Propiedad
**Estado: 🟢 APROBADO**
El acceso a la solicitud está protegido inyectando el `$profesionalId` dentro de `findSolicitudForUpdate($solicitudId, $profesionalId)`. Un profesional no puede afectar o visualizar solicitudes ofertadas a terceros.

## 5. Protección contra doble aceptación (Misma Solicitud)
**Estado: 🟢 APROBADO**
El candado pesimista (`FOR UPDATE`) sobre la solicitud asegura que si el mismo profesional envía la petición dos veces (ej. doble clic), la segunda transacción leerá `estado_id = 2` (no igual a `1`) y será rechazada, garantizando la idempotencia del endpoint.

## 6. Integridad de la FSM
**Estado: 🔴 REQUIERE HOTFIX (CRÍTICO)**
Derivado del punto 2, la Máquina de Estados (FSM) sufre una ruptura grave. Un rechazo operativo (el médico no puede ir) se está interpretando como un rechazo administrativo definitivo (estado 3). Esto impedirá que el orquestador asigne un suplente.

## 7. Observabilidad del Coordinador
**Estado: 🔴 AFECTADO**
Puesto que la solicitud asume un estado terminal de cancelación (3), el Coordinador no la verá en su bandeja de "Pendientes de Asignación", lo que causará quejas del paciente por abandono de servicio.

## 8. Riesgos de Race Conditions (Double Booking)
**Estado: 🔴 REQUIERE HOTFIX (CRÍTICO)**
Existe una condición de carrera crítica si el profesional acepta **dos solicitudes diferentes** al mismo milisegundo. 
Dado que `findSolicitudForUpdate` solo bloquea la solicitud que se está procesando (no la agenda global del profesional), la TX-A y la TX-B pasarán simultáneamente por `findConflictosAgenda` sin verse la una a la otra. Ambas calcularán que no hay conflictos y procederán a actualizar el estado a `2`, resultando en un Doble Agendamiento (Double Booking).
*Solución:* Se debe replicar el patrón aplicado en el `CoordinadorService`: adquirir un candado pesimista (`FOR UPDATE`) sobre la fila del `profesional` antes de evaluar los conflictos de agenda.

---

### Acción Ejecutiva
La implementación rompe la lógica de negocio del rechazo y es vulnerable a condiciones de carrera por concurrencia multi-solicitud.

Se requiere la generación inmediata de un **Hotfix** para corregir `ProfesionalService::procesarDecision`.

**Detengo toda actividad. A la espera de la decisión del CTO.**
