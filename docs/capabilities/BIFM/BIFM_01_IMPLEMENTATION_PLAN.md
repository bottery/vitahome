# IMPLEMENTATION PLAN — BIFM-01

> [!IMPORTANT]
> **User Review Required**
> Se requiere la aprobación explícita del CTO sobre este diseño arquitectónico (Top-Level Design) antes de que los Agentes Backend o DBA inicien la codificación real o toquen el código fuente.

## 1. Meta y Alcance
Implementar el Motor de Liquidación (BIFM-01) asegurando que ninguna otra capa dependa operativamente de la base de datos de tesorería, manteniendo el flujo de atención del profesional intacto e ininterrumpido.

## 2. Modificaciones Propuestas (Capa de Base de Datos)
### [NEW] `005_epic08_bifm_liquidation.sql`
- Creación de tabla maestra: `liquidaciones`.
  - `id` (INT PK AI)
  - `atencion_id` (INT FK)
  - `profesional_id` (INT FK)
  - `monto_total` (DECIMAL 10,2)
  - `estado` (ENUM: 'pendiente', 'pagada', 'congelada', 'anulada')
  - `fecha_generacion` (DATETIME CURRENT_TIMESTAMP)
  - `fecha_pago` (DATETIME NULL)

## 3. Modificaciones Propuestas (Capa de Modelos)
### [NEW] `app/models/LiquidacionModel.php`
- Responsabilidad exclusiva: Persistencia sobre la tabla `liquidaciones`.
- Métodos requeridos: `create()`, `updateEstado()`, `getPendientes()`.

## 4. Modificaciones Propuestas (Capa de Servicios)
### [NEW] `app/services/LiquidationService.php`
- Expone el contrato oficial: `generarLiquidacion(int $atencionId, int $profesionalId, float $tarifaBase)`.
- Contiene el cálculo rígido y la creación del DTO de salida.

## 5. Integración Transversal (El Trigger)
### [MODIFY] `app/services/AtencionService.php` (o equivalente a `ProfesionalController`)
- Inyección del llamado `LiquidationService->generarLiquidacion(...)` inmediatamente después del cierre exitoso de la atención médica.
- Manejo asíncrono-simulado (o envoltorio transaccional PDO) para evitar que un error de inserción financiera revierta el estado médico de la atención.

## 6. Orden de Ejecución Estricto (Pipeline)
Para evitar los bloqueos (Showstoppers) experimentados en CQTP-01, los Agentes seguirán el pipeline:
1. **DBA Agent:** Genera el archivo SQL puro de migración.
2. **Backend Agent (Data):** Crea `LiquidacionModel.php` anclado estrictamente a la tabla creada en el paso 1.
3. **Backend Agent (Logic):** Crea `LiquidationService.php` validando contratos.
4. **Backend Master (Integration):** Conecta el trigger en el fin de la cita y ejecuta los validadores de la *Engineering Quality Platform*.
