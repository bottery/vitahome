# INTEGRATION REVIEW — BIFM-01 (GO LIVE SPRINT 001)

**Dictamen:** 🔴 REQUIERE HOTFIX

A continuación, el resultado de la validación exclusiva de integración entre ProfesionalService, Historia Clínica, LiquidationService, Ledger y CQTP, de acuerdo a las directrices de la arquitectura y la acción ejecutiva requerida en `BACKEND_REVIEW_BIFM01.md`.

## 1. Validaciones Aprobadas (Integración y Atomicidad)
- **Disparo Único:** `finalizarAtencion()` dispara exactamente una generación de liquidación.
- **Atomicidad Transaccional:** La transacción permanece atómica (`beginTransaction` y `commit` / `rollBack`).
- **Rollback por Fallo en Liquidación:** Si `LiquidationService` falla, se ejecuta el rollback completo sin dejar historias clínicas parcialmente cerradas.
- **Tolerancia a Fallos CQTP:** Si `generarEncuestaPendiente` falla, se lanza una excepción y la transacción global aborta correctamente.
- **Idempotencia:** No existen riesgos de dos liquidaciones para la misma atención gracias al manejo de concurrencia y restricciones de unicidad en la BD.
- **Regresiones:** No se observan regresiones en Historia Clínica ni en CQTP.
- **Ledger:** `LiquidationService` orquesta de forma correcta la inserción `Append-Only` en el Ledger.

## 2. Validaciones Fallidas (Financial Invariants & Integridad de Datos)
- **Incumplimiento de Acción Ejecutiva:** La auditoría previa exigió explícitamente asegurar que la consulta de la solicitud recuperara la *tarifa base/pública* del servicio prestado para instanciar el Financial Snapshot. La implementación actual inyecta un valor estático duro (`$tarifaBase = 150000.00;`), evadiendo la lectura del valor exacto pactado al momento de la prestación de la cita.
- **Impacto Financiero:** Al no recuperar la tarifa real pactada, se viola la integridad del motor financiero y los *Financial Invariants* definidos en la arquitectura (el snapshot no refleja la realidad transaccional de cada servicio, pudiendo generar descuadres contables graves).

### Acción Requerida
Se requiere ajustar `ProfesionalService.php` para extraer la `tarifa_publica` de la atención/solicitud desde la base de datos (por ejemplo, a través de `findSolicitudForUpdate` o una consulta de apoyo al servicio) e inyectar ese valor dinámico y real en `generarLiquidacion()`, en lugar del valor quemado de 150000.00.

**Se detiene toda actividad. A la espera de la decisión del CTO.**
