# Implementación NCR0001 (Deadlock Fix)

**Ingeniero:** Principal Concurrency Engineer  
**Fecha:** 2026-07-04  

## 1. Alcance Técnico
Se aplicó una refactorización de precisión quirúrgica (Minimal Refactor) sobre los servicios de negocio `CoordinadorService` y `ProfesionalService` para alinearlos con la recién creada `NCR0001_LOCK_ORDER_POLICY.md` (Jerarquía: Profesional -> Solicitud -> Atención).

## 2. Modificaciones Realizadas

### 2.1. `CoordinadorService::asignarProfesionalManual`
- **Problema Anterior:** Efectuaba el bloqueo de `solicitudes` y luego de `profesionales`. (Inversión Causal)
- **Solución Aplicada:** Se inyectó una operación de bloqueo (Lock) sobre la tabla `profesionales` por ID explícito en la línea anterior al bloqueo de la `solicitud`.
- **Impacto Nulo Funcional:** La lógica de validación se mantuvo inalterada; la segunda consulta sobre `profesionales` ahora simplemente re-valida un candado que ya pertenece a la misma transacción (operación atómica sin latencia o condición de carrera).

### 2.2. `ProfesionalService::finalizarAtencion`
- **Problema Anterior:** Adquiría el candado sobre `atenciones` (hijo) antes que `solicitudes` (padre).
- **Solución Aplicada:**
  1. Se implementó una "Lectura Sucia" (Sin Lock) `getDetalle($atencionId)` fuera de la transacción para conocer la relación de la solicitud.
  2. Se inició la transacción.
  3. Se adquirió primero el candado sobre `solicitudes` (Nivel 2).
  4. Se adquirió posteriormente el candado sobre `atenciones` (Nivel 3).
  5. Se eliminó la llamada duplicada y redundante a `findSolicitudForUpdate` que existía en el flujo inferior del código original.
- **Impacto Nulo Funcional:** Las validaciones de estado se continúan efectuando estrictamente *dentro del candado*, asegurando consistencia MVCC y protegiendo contra "Ghost Reads".

## 3. Estado de la Operación
Cero (0) cambios de Base de Datos.
Cero (0) cambios de Frontend o Payloads.
El sistema operativo ahora descansa bajo una topología concurrente ordenada y libre de Deadlocks Estructurales.
