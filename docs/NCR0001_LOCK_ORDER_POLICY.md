# Global Lock Ordering Policy
**ID:** NCR0001
**Fecha:** 2026-07-04
**Estado:** Activa (Implementada)

## Objetivo
Erradicar el Deadlock (condición de espera circular) documentado en el War Room 00. Se define una jerarquía estricta y absoluta para la adquisición de candados pesimistas (`SELECT ... FOR UPDATE`) en todas las transacciones ACID de VitaHome.

## Regla de Oro
**Ningún servicio, controlador o modelo puede adquirir un lock sobre un recurso superior si ya posee un lock sobre un recurso inferior en la jerarquía.** Toda transacción que requiera bloquear múltiples registros debe hacerlo **estrictamente en el siguiente orden**:

1. **`profesionales`** (Nivel 1 - Mayor)
2. **`solicitudes`** (Nivel 2)
3. **`atenciones`** (Nivel 3)
4. **`liquidaciones`** (Nivel 4)
5. **`encuestas_calidad`** (Nivel 5 - Menor)

## Corolarios de la Política
- Si una operación requiere solo `solicitudes` y `atenciones`, adquirirá el candado de `solicitudes` primero, y luego el de `atenciones`.
- Si una operación (ej. Cierre Clínico) requiere conocer el `solicitud_id` a partir del `atencion_id` para cumplir el orden, debe emplear una **Lectura Sucia (Snapshot / Dirty Read)** inicial sin candado, capturar el ID del padre (Nivel 2), y posteriormente iniciar el bloque `BEGIN` adquiriendo el padre primero (Nivel 2) y el hijo después (Nivel 3), revalidando bajo candado cualquier condición.
- Si una operación ya ostenta un candado sobre `solicitudes`, tiene **estrictamente prohibido** intentar ejecutar un `SELECT FOR UPDATE` sobre `profesionales`.

## Sanción Técnica
Cualquier Pull Request que vulnere esta jerarquía, resultando en una inversión de orden (Lock Inversion), será rechazado automáticamente por la arquitectura técnica y QA.
