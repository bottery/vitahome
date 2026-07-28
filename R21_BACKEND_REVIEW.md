# BACKEND REVIEW — SPRINT R2.1 (MCAI: Inicio de Atención)

**Dictamen:** 🔴 REQUIERE HOTFIX

He auditado exclusivamente el flujo clínico inicial (`ProfesionalService::iniciarAtencion()`). A continuación, las respuestas a los criterios de validación:

## 1. Autorización del Profesional
**Estado: 🟢 APROBADO**
El servicio inyecta el `$profesionalId` en la consulta `findSolicitudForUpdate`, asegurando que solo el dueño de la asignación pueda iniciar la atención.

## 2. Transacción ACID
**Estado: 🟢 APROBADO**
La operación está encapsulada en `beginTransaction()` y `commit()`.

## 3. SELECT ... FOR UPDATE sobre la atención
**Estado: 🟢 APROBADO**
La consulta base (`findSolicitudForUpdate`) aplica un bloqueo pesimista sobre el registro de la `solicitud` origen, serializando el acceso.

## 4. Iniciación única
**Estado: 🟢 APROBADO**
Se valida explícitamente `(int)$solicitud['estado_id'] !== 2` dentro del candado. Una vez que cambia a 7, cualquier intento paralelo abortará.

## 5. Único contexto clínico
**Estado: 🟢 APROBADO (En el flujo inicial)**
El llamado a `AtencionModel::iniciarContexto` inserta el registro semilla en `atenciones` exitosamente. *(Nota fuera de alcance: `finalizarAtencion` deberá ajustarse a futuro para hacer UPDATE sobre este contexto y no un INSERT duplicado).*

## 6. Prevención de doble contexto para la *misma* atención
**Estado: 🟢 APROBADO**
Al estar protegida por `FOR UPDATE` y depender del estado `2`, es imposible que dos transacciones concurrentes inicien dos contextos clínicos para el *mismo* `solicitud_id`.

## 7. Cambio a EN_ATENCION atómico
**Estado: 🟢 APROBADO**
El `updateEstado` ocurre dentro de la misma transacción antes del `commit`.

## 8. Auditoría Clínica
**Estado: 🟢 APROBADO**
Se dispara correctamente `logAuditoria` registrando la acción `iniciar_atencion`.

## 9. Cero dependencias BIFM
**Estado: 🟢 APROBADO**
Verificado. No hay acoplamiento al motor financiero en este punto del ciclo.

## 10. Cero dependencias CQTP
**Estado: 🟢 APROBADO**
Verificado. No hay acoplamiento a métricas de calidad.

---

### HALLAZGO CRÍTICO (Vulnerabilidad de Concurrencia - Write Skew)
Aunque los 10 puntos funcionales cumplen la base, **la validación concurrente del profesional es vulnerable**.

La función incluye una validación de seguridad extrema:
```php
if ($this->solicitudModel->hasAtencionEnCurso($profesionalId)) { ... }
```
Sin embargo, `hasAtencionEnCurso` utiliza una lectura sin bloqueo (`SELECT 1 FROM solicitudes...`). En el nivel de aislamiento por defecto (REPEATABLE READ), si un profesional malicioso o por error envía dos peticiones simultáneas para iniciar **dos solicitudes distintas**, ambas transacciones adquirirán sus respectivos candados (`FOR UPDATE` en Solicitud A y Solicitud B). Al ejecutar `hasAtencionEnCurso`, ambas leerán su snapshot aislado, devolverán `false` y procederán al `commit`. El resultado es un profesional con dos atenciones clínicas en curso simultáneamente.

### Acción Ejecutiva
Se requiere un Hotfix para asegurar la exclusividad del profesional:
1. Reemplazar la validación `hasAtencionEnCurso` inyectando un candado sobre el profesional (`SELECT id FROM profesionales WHERE id = :id FOR UPDATE`) al inicio de la transacción, o forzar una lectura con candado (`FOR SHARE` / `FOR UPDATE`) dentro del validador de atenciones en curso.

**Se detiene toda actividad. A la espera de la decisión del CTO.**
