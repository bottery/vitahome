# ARCHITECTURE V2 — BIFM-01 (Liquidation Engine)

## 1. Contrato Oficial de Entrada (Input Contract)
El `LiquidationService` expone un único punto de entrada transaccional. Requiere parámetros primitivos estrictos y obliga al *Snapshot* en tiempo real, prohibiéndose la inyección de entidades externas complejas:
- `int $atencionId` (ID único del servicio finalizado).
- `int $profesionalId` (ID del prestador del servicio).
- `float $tarifaBase` (Valor exacto pactado y congelado al momento de la prestación).

## 2. Prevención de Concurrencia e Idempotencia Matemática
El rediseño delega la protección de concurrencia al motor ACID de la base de datos, implementando una restricción de unicidad estricta e inquebrantable:
- `UNIQUE KEY uq_atencion_liquidacion (atencion_id)`
**Garantía:** Previene matemáticamente el problema de *Double-Spending* (Liquidación Doble). En caso de reintentos de red o doble clic, la base de datos lanzará un `Duplicate Key Exception`, haciendo que el servicio capture el error silenciosamente sin generar deuda duplicada, y garantizando una única liquidación por atención.

## 3. Snapshot Financiero y Ledger Inmutable
- **Snapshot:** La `$tarifaBase` inyectada se congela permanentemente en la columna `monto_total`. Ninguna actualización futura del catálogo de servicios afectará esta liquidación.
- **Inmutabilidad (Ledger Pattern):** Una vez insertado el registro, la dupla `monto_total` y `atencion_id` es INMUTABLE. El `LiquidacionModel` no expondrá NINGÚN método `updateMonto()`. Las correcciones se realizarán únicamente mediante anulaciones y reliquidaciones (Audit Trail completo), nunca sobreescribiendo el registro contable originario.

## 4. Máquina Oficial de Estados Financieros (FSM)
Los estados transicionan en un grafo rígido para proteger el flujo de caja corporativo:
- `PENDIENTE`: Deuda generada y confirmada. Aprobada para pago. (Estado Inicial).
- `EN_PROCESO`: Exportada al banco o pasarela de pago. Bloqueada para prevenir doble dispersión manual de un coordinador.
- `PAGADA`: Transferencia bancaria exitosa y conciliada. (Estado Terminal de Éxito).
- `CONGELADA`: Detenida por auditoría interna de calidad o disputas operativas. (Estado Transitorio).
- `ANULADA`: Operación revertida con justificación de auditoría. (Estado Terminal de Fracaso).

## 5. Diseño Estructural para Pasarelas de Pago (Forward Compatibility)
Para asegurar que el MVP evolucione sin traumas hacia pagos B2B automatizados (Stripe, Wompi, ACH), la tabla maestra integrará desde su nacimiento los vectores de trazabilidad externa:
- `metodo_pago` (ENUM: 'manual', 'transferencia_bancaria', 'pasarela')
- `transaccion_referencia` (VARCHAR(100) NULL)
- `gateway_response` (TEXT NULL)

## 6. Integración y Tolerancia a Fallos
- **Evento Disparador:** Tras la finalización exitosa de la cita, se invoca `LiquidationService->generarLiquidacion(...)`.
- **Tolerancia a Fallos (Fail-Safe):** La lógica de generación se encuentra en un bloque transaccional autónomo. Si el motor financiero arroja una violación por duplicidad, la excepción es absorbida (Idempotencia), impidiendo un Error 500 y permitiendo que la interfaz del profesional complete el cierre del caso sin fricción.
