# R2.3 — Backend Review

**Documento:** R23_BACKEND_REVIEW.md  
**Estado:** 🔴 REQUIERE HOTFIX

Auditoría exhaustiva sobre la implementación del Cierre Clínico (Sprint R2.3).

## Validación de Criterios

1. **¿Solo el profesional propietario puede cerrar la atención?**
   ✅ **Sí.** Existe la validación `(int)$atencion['profesional_id'] !== $profesionalId` al inicio del flujo.

2. **¿La operación es completamente ACID?**
   ✅ **Sí.** El flujo está encapsulado en una transacción (`beginTransaction()` y `commit()`).

3. **¿Existe SELECT ... FOR UPDATE sobre la atención?**
   ❌ **NO.** La atención es recuperada mediante `getDetalle($atencionId)` por fuera de la transacción y sin candados pesimistas (`FOR UPDATE`). El candado actual recae únicamente sobre la tabla `solicitudes`.

4. **¿Puede ejecutarse el cierre una única vez?**
   ✅ **Sí.** Gracias al candado sobre la solicitud (que valida el estado 7), la operación es idempotente en la práctica, pero arrastra el defecto arquitectónico del punto 3.

5. **¿La Historia cambia correctamente: BORRADOR ↓ CERRADA?**
   ✅ **Sí.** Se invoca `cerrarAtencion()` mutando el estado a 14 (Completada).

6. **¿Después del cierre es imposible modificar la Historia Clínica?**
   ✅ **Sí.** `guardarBorradorHistoriaClinica` bloquea la edición si el estado es 14.

7. **¿El evento ClinicalClosed se emite una sola vez?**
   ✅ **Sí.**

8. **¿El evento es emitido únicamente después del COMMIT exitoso?**
   ❌ **NO.** El evento está siendo despachado **antes** de la invocación de `commit()`. Si la base de datos falla al asentar los cambios (falla en el I/O del disco durante el commit, por ejemplo), el evento ya habrá sido emitido a los listeners, lo que constituye un grave riesgo de inconsistencia para BIFM.

9. **¿No existen llamadas directas hacia BIFM?**
   ✅ **Sí.** BIFM ha sido desacoplado del flujo.

10. **¿No existen llamadas directas hacia CQTP?**
    ✅ **Sí.** CQTP ha sido desacoplado del flujo.

11. **¿Existe auditoría clínica completa?**
    ✅ **Sí.** Se registra el evento `cierre_clinico` en los logs.

12. **¿No existen riesgos de doble cierre bajo concurrencia?**
    ⚠️ **Parcialmente seguro.** La solicitud protege el flujo, pero la entidad principal (`atenciones`) queda desprovista de candado a nivel base de datos en este bloque específico.

## DICTAMEN

🔴 **REQUIERE HOTFIX**

**Motivos de rechazo:**
1. El evento `ClinicalClosed` se emite dentro de la transacción, antes del `commit()`. Debe emitirse **estrictamente** después de un commit exitoso.
2. Ausencia de bloqueo pesimista (`FOR UPDATE`) sobre la lectura de la entidad `atenciones`, lo que contraviene los estándares corporativos para transacciones críticas.
