# BACKEND REVIEW — SPRINT R2.4 (BIFM Clinical Event Integration)

**Dictamen:** 🟢 R2.4 APROBADO

He auditado exclusivamente la integración entre el Motor Clínico (MCAI) y el Motor Financiero (BIFM) a través del evento `ClinicalClosed`. A continuación, las respuestas a los criterios de validación:

## 1. ClinicalClosed se consume exactamente una vez
**Estado: 🟢 APROBADO**
El `EventBus::dispatch('ClinicalClosed', ...)` se invoca únicamente en `ProfesionalService::finalizarAtencion()` (línea 542), después del `COMMIT` del cierre clínico. Existe un único listener registrado en `app/events.php` (línea 13). El `EventBus::dispatch` itera el array de listeners una sola vez (`foreach`). No existe posibilidad de doble despacho dentro de la misma petición HTTP.

## 2. Idempotencia del listener
**Estado: 🟢 APROBADO**
La tabla `liquidaciones` posee un constraint `UNIQUE(atencion_id)` a nivel de esquema (documentado en el comentario de `insertLiquidacion`, línea 19 del modelo). Si el evento se recibiera dos veces (por ejemplo, por un reintento manual), el segundo `INSERT` dispararía una `PDOException` con código `23000`/`1062`, que `LiquidationService` absorbe controladamente (línea 64-66) sin propagar la excepción ni duplicar la liquidación.

## 3. Uso exclusivo del Snapshot Financiero
**Estado: 🟢 APROBADO**
El listener en `events.php` extrae los valores financieros directamente de la solicitud inmutable:
- `$solicitud['tarifa_publica']`
- `$solicitud['honorario_profesional']`
- `$solicitud['margen_vitahome']`

Estos valores fueron congelados al momento de la creación de la solicitud (Regla FI-007). No existe ninguna consulta a catálogos dinámicos de tarifas, tablas de precios ni configuraciones externas durante la liquidación.

## 4. Aislamiento: excepción BIFM no afecta cierre clínico
**Estado: 🟢 APROBADO**
El `dispatch` ocurre **después del `COMMIT`** del cierre clínico (línea 542, posterior al `commit` de línea 539). El listener envuelve la invocación a `generarLiquidacion()` en su propio `try-catch` (línea 54-58 de `events.php`), registrando el error en `error_log` sin propagarlo. El cierre clínico es un hecho consumado e irreversible cuando el BIFM ejecuta. Si BIFM falla, la Historia Clínica permanece sellada.

## 5. Financial Invariants en el Ledger
**Estado: 🟢 APROBADO**
- **Append-only:** `LedgerModel` expone únicamente `insertMovimiento()`. No existen métodos `UPDATE` ni `DELETE` (verificado en el modelo, 35 líneas totales).
- **Integridad referencial:** El movimiento se asocia al `liquidacion_id` generado atómicamente.
- **Tipo:** Se registra como `CREDITO` por el valor del `honorarioProfesional`.
- **Inmutabilidad de montos:** `actualizarEstado()` en `LiquidacionModel` solo modifica el campo `estado`, no los campos financieros (`tarifa_publica`, `honorario_profesional`, `margen_vitahome`).

## 6. Auditoría financiera transaccional
**Estado: 🟢 APROBADO**
`LiquidationService::generarLiquidacion()` implementa detección de transacción anidada (`$db->inTransaction()`). Cuando se ejecuta desde el listener (fuera de transacción clínica), abre su propia transacción. Las tres operaciones (INSERT liquidación → INSERT ledger → UPDATE estado) se ejecutan atómicamente. Si alguna falla, el `ROLLBACK` revierte las tres.

## 7. Cero callbacks de retorno BIFM → MCAI
**Estado: 🟢 APROBADO**
Verificado. `LiquidationService` no importa, instancia ni invoca ningún servicio, modelo o controlador del dominio clínico. No existe acoplamiento inverso. El flujo es estrictamente unidireccional: MCAI → EventBus → BIFM.

## 8. Cero dependencias hacia CQTP
**Estado: 🟢 APROBADO**
Verificado. Ni `LiquidationService`, ni `LiquidacionModel`, ni `LedgerModel`, ni el listener de `events.php` contienen referencias a `CalidadService` o cualquier componente CQTP.

## 9. EventBus previene publicación múltiple
**Estado: 🟢 APROBADO**
El `dispatch` se ejecuta una única vez tras el `COMMIT` exitoso. Si la transacción falla (`catch`), nunca se alcanza la línea 542, por lo que el evento no se emite. Si la respuesta HTTP se envía correctamente, PHP finaliza el ciclo de vida del request y no hay posibilidad de re-ejecución del `dispatch` dentro del mismo proceso.

## 10. Sin regresiones
**Estado: 🟢 APROBADO**
- **Motor Clínico:** `finalizarAtencion()` ejecuta su `COMMIT` antes de despachar el evento. El cierre clínico es independiente del resultado de BIFM.
- **PAM:** Sin acoplamiento. `CoordinadorService` no participa en el flujo de cierre.
- **Journey Profesional:** `procesarDecision()`, `iniciarAtencion()`, `guardarBorradorHistoriaClinica()` — ninguno toca el EventBus ni BIFM.
- **Journey Paciente:** Sin impacto. Los contratos JSON permanecen inalterados.

---

### Acción Ejecutiva
La integración MCAI → BIFM mediante el evento `ClinicalClosed` cumple con todos los principios arquitectónicos: desacoplamiento unidireccional, idempotencia por constraint de base de datos, snapshot financiero inmutable, ledger append-only y aislamiento total de fallos.

**Detengo toda actividad. A la espera de la decisión del CTO.**
