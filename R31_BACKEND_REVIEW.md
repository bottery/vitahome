# BACKEND REVIEW — SPRINT R3.1 (ACE: Administrative Closure Engine)

**Dictamen:** 🔴 REQUIERE HOTFIX

He auditado exclusivamente el Motor de Cierre Administrativo (`AdministrativeClosureService::evaluateClosure()`) y su orquestación vía listeners en `events.php`. A continuación, las respuestas a los 12 criterios de validación:

## 1. ACE cierra únicamente cuando los tres Gates están cumplidos
**Estado: 🟢 APROBADO**
La función `evaluateClosure()` implementa tres compuertas secuenciales con retorno anticipado (`return`) si alguna falla:
- **GATE 1** (línea 52): `atencion_estado !== 14` → return. Valida cierre clínico.
- **GATE 2** (línea 57-62): `SELECT id FROM liquidaciones WHERE atencion_id` → Si no existe, return. Valida liquidación BIFM.
- **GATE 3** (línea 65-72): `SELECT COUNT(*) FROM encuestas WHERE atencion_id` → Si `=== 0`, return. Valida encuestas CQTP.

Solo si las tres compuertas pasan, se procede al cierre.

## 2. Evaluación transaccional
**Estado: 🟢 APROBADO**
Una vez superados los Gates, el cierre se ejecuta dentro de `beginTransaction()` / `commit()` (líneas 76-129). El bloque `catch` ejecuta `rollBack()`.

## 3. SELECT ... FOR UPDATE sobre el expediente
**Estado: 🟢 APROBADO**
`SELECT estado_id FROM solicitudes WHERE id = :id FOR UPDATE` (línea 80-83) adquiere candado pesimista sobre la solicitud antes de actualizar el estado.

## 4. Cierre administrativo ejecutable una única vez
**Estado: 🟢 APROBADO**
Dentro del candado, se valida `$estadoActual === 11` (línea 93). Si ya fue cerrada, ejecuta `rollBack()` y retorna sin operación. Cualquier invocación posterior será rechazada.

## 5. Idempotencia ante eventos repetidos
**Estado: 🟢 APROBADO**
ACE está registrado como listener de tres eventos (`ClinicalClosed`, `LiquidationCreated`, `SurveyCreated`). Si cualquiera de estos se reenvía, `evaluateClosure()` simplemente re-evalúa los Gates y, si el estado ya es `11`, aborta silenciosamente. El patrón es completamente idempotente.

## 6. ACE nunca modifica datos de MCAI
**Estado: 🟢 APROBADO**
Verificado. ACE no invoca `Atencion::cerrarAtencion()`, `Atencion::guardarBorrador()` ni ningún método de mutación del dominio clínico. Solo lee `atenciones.estado_id` para evaluar el Gate 1.

## 7. ACE nunca modifica datos de BIFM
**Estado: 🟢 APROBADO**
Verificado. ACE no invoca `LiquidationService`, `LiquidacionModel` ni `LedgerModel`. Solo lee `liquidaciones.id` para evaluar el Gate 2.

## 8. ACE nunca modifica datos de CQTP
**Estado: 🟢 APROBADO**
Verificado. ACE no invoca `CalidadService` ni `Encuesta`. Solo lee `COUNT(*)` de `encuestas` para evaluar el Gate 3.

## 9. Auditoría administrativa transaccional
**Estado: 🟢 APROBADO**
Tanto `logEstado()` (línea 112) como `logAuditoria()` (línea 123) se ejecutan dentro del bloque transaccional, entre `beginTransaction()` y `commit()`. El payload de auditoría incluye `solicitud_id`, `atencion_id` y el resultado de los tres Gates.

## 10. Race conditions entre los tres listeners
**Estado: 🔴 REQUIERE HOTFIX (CRÍTICO)**
El ACE listener está registrado para tres eventos: `ClinicalClosed`, `LiquidationCreated` y `SurveyCreated` (líneas 127-129). Los tres se ejecutan **dentro del mismo proceso PHP** (misma petición HTTP). El flujo secuencial en `events.php` es:

```
dispatch('ClinicalClosed')
  → Listener BIFM → generarLiquidacion → dispatch('LiquidationCreated')
    → ACE evalúa (FALLA: Gate 3 — encuestas aún no existen)
  → Listener CQTP → generarEncuestaPendiente → dispatch('SurveyCreated')
    → ACE evalúa (PASA todos los Gates → CIERRE)
  → Listener ACE (ClinicalClosed) → ACE evalúa (idempotente, ya estado 11)
```

Esto funciona correctamente en el flujo nominal **sincrónico**. Sin embargo, las lecturas de los Gates (líneas 37-72) se ejecutan **FUERA de la transacción** (antes del `beginTransaction()` de la línea 76). Existe una ventana de vulnerabilidad TOCTOU (Time-Of-Check-To-Time-Of-Use):

1. ACE lee los tres Gates → todos pasan.
2. Antes del `FOR UPDATE`, otro proceso modifica el estado de la solicitud.
3. ACE adquiere el lock y cierra basándose en lecturas obsoletas.

En el MVP sincrónico actual, este riesgo es extremadamente bajo (milisegundos entre lectura y lock). Sin embargo, si el sistema evoluciona hacia procesamiento asíncrono (colas, workers), esta ventana se amplifica.

**Recomendación:** Mover las lecturas de los Gates **dentro** de la transacción, después del `SELECT ... FOR UPDATE` sobre la solicitud.

## 11. Máquina de estados administrativa
**Estado: 🟡 OBSERVACIÓN**
El estado cambia directamente de `8` (Completada) a `11` (Cerrada Administrativamente) sin pasar por un estado intermedio `EN_VERIFICACION`. El código intenta establecer `estado_administrativo = 'CERRADO'` en una columna separada (línea 104), pero envuelve la operación en un `try-catch` que ignora la excepción si la columna no existe. La máquina de tres estados (ABIERTO → EN_VERIFICACION → CERRADO) no está implementada explícitamente como transiciones separadas.

Para el alcance MVP, la transición directa `8 → 11` es funcionalmente correcta. El estado intermedio `EN_VERIFICACION` podría documentarse como mejora futura.

## 12. Sin regresiones
**Estado: 🟢 APROBADO**
- **Motor Clínico:** ACE solo lee, no muta datos clínicos.
- **BIFM:** ACE solo lee, no muta datos financieros.
- **CQTP:** ACE solo lee, no muta datos de encuestas.
- **PAM:** Sin acoplamiento.
- **Journey Profesional / Paciente:** Sin impacto en contratos JSON.

---

### Hallazgos Consolidados

| # | Hallazgo | Severidad |
|---|----------|-----------|
| H-001 | TOCTOU: Gates evaluados fuera de la transacción | 🔴 CRÍTICO |
| H-002 | Estado intermedio `EN_VERIFICACION` no implementado | 🟡 OBSERVACIÓN (Aceptable MVP) |

### Acción Ejecutiva
Se requiere un Hotfix para mover las lecturas de los tres Gates **dentro** de la transacción, después del `SELECT ... FOR UPDATE` sobre la solicitud. Esto garantiza que la evaluación de los Gates y la escritura del cierre ocurran atómicamente bajo el mismo candado.

**Detengo toda actividad. A la espera de la decisión del CTO.**
