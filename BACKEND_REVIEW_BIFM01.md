# BACKEND REVIEW — BIFM-01 (Liquidation Engine)

**Dictamen:** 🔴 REQUIERE HOTFIX

A continuación el resultado de la auditoría técnica independiente sobre la implementación de BIFM-01.

## 1. Arquitectura y Modelos (MVC, Ledger, Inmutabilidad)
**Estado: 🟢 APROBADO**
- **Arquitectura:** Estricta separación. `LiquidationService` orquesta la lógica, mientras que los modelos se limitan a la persistencia.
- **Ledger:** El `LedgerModel` es inmutable y de formato *Append-Only*, sin exponer métodos de borrado o alteración.
- **Financial Invariants:** El `LiquidacionModel` carece de métodos para hacer UPDATE sobre los valores monetarios, protegiendo matemáticamente el snapshot original.
- **ADR-011:** Cumplido (No hay violaciones de variables en vistas).

## 2. Concurrencia e Idempotencia (Motor Financiero)
**Estado: 🟢 APROBADO (Nivel Unidad)**
- El `LiquidationService` implementa una tolerancia a fallos robusta y elegante ante escenarios de doble ejecución (*Race Conditions*).
- Verifica correctamente si existe una transacción padre (`$db->inTransaction()`) para evitar errores de anidamiento PDO (Nested Transactions).
- Captura de forma segura las excepciones `23000` y `1062` (Violación de unicidad en BD), absorbiendo el error sin romper el flujo de la aplicación.

## 3. Integración y Compatibilidad Go Live
**Estado: 🔴 REQUIERE HOTFIX (CRÍTICO)**
Existe una discrepancia crítica entre el documento `BIFM01_BACKEND_IMPLEMENTATION.md` y la realidad del código fuente.

**Hallazgos en `ProfesionalService.php`:**
1. **Trigger Inexistente:** El método `finalizarAtencion()` **NO** invoca a `LiquidationService->generarLiquidacion()`. El motor financiero está completamente aislado/desconectado del evento `ATENCION_FINALIZADA`.
2. **Deficiencia de Datos:** El método `finalizarAtencion()` actual no recupera ni procesa la `tarifa_publica` de la atención/solicitud, un parámetro obligatorio por contrato para instanciar el Financial Snapshot del BIFM.

**Impacto:**
Si el producto hace *Go Live* en este estado, ninguna atención médica generará liquidaciones financieras. El esfuerzo de los profesionales no será contabilizado en el Ledger ni se crearán cuentas por pagar, destruyendo el flujo de caja del negocio.

---

### Acción Ejecutiva Requerida
Se debe aplicar un Hotfix inmediato en `app/services/ProfesionalService.php` para:
1. Asegurar que `solicitudModel->findSolicitudForUpdate` (o una consulta complementaria) recupere la tarifa base/pública del servicio prestado.
2. Inyectar la llamada a `LiquidationService->generarLiquidacion($atencionId, $profesionalId, $tarifaPublica)` justo antes de confirmar el bloque transaccional (`commit()`).

**No se autoriza el pase a producción.** Se detiene toda actividad a la espera de la decisión del CTO.
