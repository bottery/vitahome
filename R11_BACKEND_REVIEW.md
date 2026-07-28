# BACKEND REVIEW — SPRINT R1.1 (PAM MVP)

**Dictamen:** 🔴 REQUIERE HOTFIX

He auditado exclusivamente la operación de asignación (`CoordinadorService::asignarProfesionalManual`) implementada en el MVP del Professional Assignment Manager. A continuación, las respuestas a los criterios de validación:

## 1. Transaccionalidad
**Estado: 🟢 APROBADO (Parcialmente)**
El método invoca `beginTransaction()` y `commit()`, asegurando que la actualización de la solicitud y el registro del log de estado (teóricamente) se ejecuten en bloque.

## 2. Protección contra doble asignación concurrente
**Estado: 🔴 REQUIERE HOTFIX (CRÍTICO)**
No existe ninguna protección de concurrencia. El método omite bloquear la fila mediante un candado pesimista (`FOR UPDATE`) y ni siquiera verifica el estado previo de la solicitud (e.g. `WHERE estado_id = 1`). Si dos coordinadores pulsan "Asignar" en la misma fracción de segundo, la base de datos aplicará ambos cambios secuencialmente, sobreescribiendo el registro (Last Write Wins) sin alertar del conflicto.

## 3. Validación de disponibilidad dentro de la transacción
**Estado: 🔴 REQUIERE HOTFIX (CRÍTICO)**
El método asigna al profesional a ciegas (`$this->solicitudModel->updateProfesional`). En el lapso entre que el coordinador visualiza los candidatos y presiona el botón, el profesional podría haber tomado otra cita o desactivado su disponibilidad. El servicio no re-valida solapamientos (`findConflictosAgenda`) ni su bandera de disponibilidad.

## 4. Auditoría en la misma transacción
**Estado: 🟡 ADVERTENCIA**
Si bien se ejecuta `$this->solicitudModel->logEstado()` dentro de la transacción (para alimentar el `solicitud_estados`), se omitió por completo el llamado a `$this->solicitudModel->logAuditoria()`, rompiendo el estándar de trazabilidad global del sistema para acciones sensibles.

## 5. Riesgo de Solicitudes Huérfanas / Corrupción de Estado
**Estado: 🔴 REQUIERE HOTFIX**
Al no comprobar el `estado_id` actual de la solicitud antes de inyectar el cambio, un coordinador puede forzar la asignación sobre una solicitud que el paciente ya canceló, resucitándola forzosamente al estado `2 (Asignada/Aceptada)` y rompiendo el ciclo de vida (FSM).

## 6. Filtrado por especialidad
**Estado: 🟢 APROBADO**
La consulta en `McaiService::getRecommendedCandidates()` cruza correctamente tanto `especialidad_id` como `modalidad_id` apoyándose en `profesional_especialidad` y `profesional_modalidad`. 

## 7. Condiciones de Carrera (Race Conditions)
**Estado: 🔴 ALTO RIESGO**
Derivado de los puntos 2 y 3, el servicio es altamente vulnerable a condiciones de carrera. Operativamente, provocará *Double Bookings* (profesionales citados a dos domicilios a la misma hora) y *Lost Updates* (una asignación sobreescrita por otra en milisegundos sin dejar rastro de error).

## 8. Cumplimiento del Modelo Operativo
**Estado: 🔴 RECHAZADO**
La función actual actúa como un "forzado absoluto" (God Mode) en lugar de un proceso orquestado seguro.

---

### Acción Ejecutiva
Se requiere un Hotfix inmediato sobre `CoordinadorService::asignarProfesionalManual()` para:
1. Implementar `findSolicitudForUpdate` bloqueando la fila.
2. Validar que la solicitud siga estando en estado válido para asignación (`estado_id = 1`).
3. Re-validar `findConflictosAgenda` dentro de la transacción antes del UPDATE.
4. Implementar `logAuditoria`.

**Se detiene toda actividad. A la espera de la decisión del CTO.**
