# BACKEND REVIEW — SPRINT R2.5 (CQTP Clinical Event Integration)

**Dictamen:** 🔴 REQUIERE HOTFIX

He auditado exclusivamente la integración entre el Motor Clínico (MCAI) y el Motor de Calidad (CQTP) a través del evento `ClinicalClosed`. A continuación, las respuestas a los criterios de validación:

## 1. ClinicalClosed se consume exactamente una vez por CQTP
**Estado: 🟢 APROBADO**
Existe un único listener CQTP registrado en `app/events.php` (línea 65). El `EventBus::dispatch` itera los listeners una sola vez. No existe posibilidad de doble consumo dentro de la misma petición HTTP.

## 2. Idempotencia del listener
**Estado: 🔴 REQUIERE HOTFIX (CRÍTICO)**
La función `Encuesta::crearEncuestasBidireccionales()` ejecuta dos `INSERT INTO encuestas` sin ninguna protección de idempotencia. No existe un constraint `UNIQUE(atencion_id, direccion)` documentado ni verificado en el código del modelo. Si el evento se procesa dos veces (reintento manual, bug en el caller, o deploy mal gestionado), se crearán **encuestas duplicadas** para la misma atención, corrompiendo las métricas de calidad y confundiendo al paciente con formularios repetidos.

Comparativa con BIFM: `LiquidationService` absorbe el duplicado mediante `UNIQUE(atencion_id)` + catch de `PDOException 23000`. CQTP carece de este mecanismo.

## 3. Asociación a la atención correspondiente
**Estado: 🟢 APROBADO**
Las encuestas se crean con el `atencion_id` recibido en el payload. La cadena de resolución es: `payload['atencion_id']` → `getDetalle()` → `solicitud_id` → `paciente_id` + `profesional_id` → `crearEncuestasBidireccionales()`.

## 4. Caso CQTP nace abierto
**Estado: 🟢 APROBADO**
Ambas encuestas se crean con `'estado' => 'pendiente'` (líneas 76 y 85 del modelo `Encuesta`). El caso nace correctamente abierto y disponible para evaluación.

## 5. Aislamiento: excepción CQTP no afecta cierre clínico
**Estado: 🟢 APROBADO**
El `dispatch` de `ClinicalClosed` ocurre después del `COMMIT` clínico (línea 542 de `ProfesionalService`). El listener CQTP envuelve la invocación en `try-catch` (líneas 92-96 de `events.php`), registrando el error en `error_log` sin propagarlo. El cierre clínico es un hecho consumado cuando CQTP ejecuta.

## 6. Aislamiento: excepción CQTP no afecta BIFM
**Estado: 🟢 APROBADO**
Los listeners BIFM y CQTP son funciones independientes registradas secuencialmente en el `EventBus`. BIFM se ejecuta primero (línea 14), y CQTP después (línea 65). CQTP tiene su propio `try-catch`. Si CQTP falla, BIFM ya habrá completado su ejecución. Si BIFM falla, CQTP se ejecutará igualmente porque cada listener tiene su propio `try-catch` aislado.

## 7. Cero callbacks hacia MCAI
**Estado: 🟢 APROBADO**
Verificado. `CalidadService` no importa, instancia ni invoca ningún componente del dominio clínico (`ProfesionalService`, `Solicitud::updateEstado`, etc.). El flujo es estrictamente unidireccional: MCAI → EventBus → CQTP.

## 8. Auditoría CQTP transaccional
**Estado: 🔴 REQUIERE HOTFIX (MEDIO)**
La función `crearEncuestasBidireccionales()` utiliza `beginTransaction()` / `commit()` para las dos inserciones, garantizando atomicidad entre ambas encuestas. Sin embargo, **no existe invocación a `logAuditoria()`** dentro de este flujo. La creación automática de encuestas no deja rastro en la tabla de auditoría del sistema, a diferencia de BIFM donde la liquidación genera un registro trazable. Esto incumple la política global de auditoría.

## 9. Publicación múltiple del evento
**Estado: 🟢 APROBADO**
El `dispatch` se ejecuta una única vez tras el `COMMIT` exitoso del cierre clínico. Si la transacción clínica falla, no se alcanza la línea del `dispatch`.

## 10. Sin regresiones
**Estado: 🟢 APROBADO**
- **Motor Clínico:** Sin impacto. El cierre clínico es independiente.
- **BIFM:** Sin impacto. Listener aislado con su propio `try-catch`.
- **PAM:** Sin acoplamiento.
- **Journey Profesional / Paciente:** Sin alteraciones en contratos JSON.

---

### Hallazgos Consolidados

| # | Hallazgo | Severidad |
|---|----------|-----------|
| H-001 | Falta de idempotencia: `crearEncuestasBidireccionales` no previene duplicados | 🔴 CRÍTICO |
| H-002 | Ausencia de `logAuditoria` en la generación automática de encuestas | 🟡 MEDIO |

### Acción Ejecutiva
Se requiere un Hotfix para:
1. Implementar una guarda de idempotencia en `crearEncuestasBidireccionales()` (verificar existencia previa por `atencion_id` + `direccion` antes de insertar, o añadir constraint `UNIQUE` y absorber la excepción como lo hace BIFM).
2. Añadir `logAuditoria()` para registrar la creación automática de encuestas.

**Detengo toda actividad. A la espera de la decisión del CTO.**
