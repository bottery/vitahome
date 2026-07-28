# ARCHITECTURE — BIFM-01 (Liquidation Engine)

## 1. Contrato Oficial de Entrada (Input Contract)
El `LiquidationService` requiere parámetros primitivos estrictos, prohibiéndose la inyección de objetos pesados (Entities) para maximizar el desacoplamiento:
- `int $atencionId` (ID único del servicio finalizado).
- `int $profesionalId` (Prestador del servicio).
- `float $tarifaBase` (Valor económico acordado del servicio, extraído previamente del catálogo de servicios).

## 2. Contrato Oficial de Salida (Output Contract)
- Retorna un DTO (Data Transfer Object) o un Array asociativo estandarizado con la información de la obligación creada:
  - `int $liquidacionId`
  - `float $montoCalculado`
  - `string $estado` ('pendiente')
  - `string $fechaGeneracion`

## 3. Reglas de Cálculo
Para la iteración MVP 1.0, el motor utilizará una estrategia de precio plano estricto:
- `Monto a Pagar = Tarifa Base`
- *Anotación Arquitectónica:* Futuros recargos (nocturnos, festivos) o descuentos (penalizaciones de calidad) requerirán la implementación del patrón `Strategy` dentro del Servicio.

## 4. Estados de la Liquidación (State Machine)
El campo de estado es inmutable de forma arbitraria; solo puede transicionar linealmente:
- `PENDIENTE`: Generada y adeudada al profesional (Estado inicial).
- `PAGADA`: Dispersión de fondos confirmada (Estado terminal de éxito).
- `CONGELADA`: Obligación retenida por un Coordinador para auditoría (Estado transitorio).
- `ANULADA`: Reversión de la atención por error sistémico (Estado terminal de fracaso).

## 5. Evento Disparador (Trigger Event)
El desencadenante arquitectónico ocurrirá al finalizar el ciclo de vida de la cita. El controlador (o el servicio `AtencionService`) orquestará secuencialmente:
1. `AtencionService->marcarFinalizada(...)`
2. `CalidadService->generarEncuestaPendiente(...)`
3. `LiquidationService->generarLiquidacion(...)`

## 6. Eventos Posteriores (Subsequent Events)
- Tras persistir en estado `PENDIENTE`, la liquidación entra al *pool* de tesorería.
- El módulo de Coordinación consumirá este *pool* para procesar los pagos masivos (Payrolls) de forma desacoplada en el futuro.
