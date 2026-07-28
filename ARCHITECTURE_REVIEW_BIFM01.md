# ARCHITECTURE REVIEW — BIFM-01

## Rol: Architecture Review Master
**Módulo:** BIFM-01 (Liquidation Engine)
**Objetivo:** Búsqueda exhaustiva de riesgos de arquitectura financiera.

## Evaluación Arquitectónica

### 1. Idempotencia de Liquidaciones (Riesgo Crítico ⚠️)
- **Hallazgo:** El diseño propuesto en el *Implementation Plan* define `atencion_id` como un `INT FK`, pero omite estipular una restricción de unicidad (`UNIQUE KEY`).
- **Impacto:** Si un profesional sufre latencia de red y hace doble clic en "Finalizar Servicio", o si la API experimenta un reintento automático (Network Retry), el sistema creará liquidaciones duplicadas para una misma atención médica.
- **Veredicto:** Falla crítica de diseño financiero (Double-Billing).

### 2. Inmutabilidad de Registros (Riesgo Alto ⚠️)
- **Hallazgo:** El diseño no menciona mecanismos de inmutabilidad (Inmutable Data Pattern) para la columna `monto_total` una vez la liquidación ha sido creada.
- **Impacto:** Vulnerabilidad a sobreescrituras no intencionadas del monto histórico durante actualizaciones de estado.

### 3. Snapshot de Tarifas (Adecuado ✅)
- **Hallazgo:** El contrato de entrada (`LiquidationService->generarLiquidacion`) exige inyectar la `$tarifaBase`.
- **Impacto:** Excelente. Garantiza que la liquidación se congele con el precio exacto pactado al momento de la prestación, previniendo alteraciones si el catálogo de tarifas corporativas sube o baja en el futuro.

### 4. Integridad Financiera (Adecuado ✅)
- **Hallazgo:** La columna `monto_total` fue diseñada como `DECIMAL(10,2)`.
- **Impacto:** Correcto. Previene los errores de redondeo asociados a tipos de punto flotante (`FLOAT`).

### 5. Estados (Adecuado ✅)
- **Hallazgo:** La máquina de estados finita (`pendiente`, `pagada`, `congelada`, `anulada`) es sólida.
- **Impacto:** Permite resolución de conflictos (congelar pagos) y anulaciones limpias sin tener que ejecutar un `DELETE` físico del registro, respetando la auditoría contable.

### 6. Eventos y Transaccionalidad (Riesgo Moderado ⚠️)
- **Hallazgo:** El disparo ocurre tras finalizar la atención. El diseño propone manejo "asíncrono-simulado o envoltorio transaccional".
- **Impacto:** La ambigüedad aquí es peligrosa. Si el PDO transaction falla, la atención médica no debe quedar en un estado inconsistente (Clínicamente finalizada pero financieramente inexistente).

### 7. Riesgos de Concurrencia (Riesgo Crítico ⚠️)
- **Hallazgo:** Sin el candado de Base de Datos (`UNIQUE KEY`) y sin bloqueos de fila (`FOR UPDATE`), la concurrencia puede inyectar pagos paralelos.

### 8. Compatibilidad con Go Live (Bloqueado ❌)
- **Hallazgo:** Desplegar un sistema de nómina/liquidaciones sin garantías matemáticas de idempotencia representa un riesgo de desangre financiero para la compañía.

### 9. Escalabilidad (Adecuado ✅)
- **Hallazgo:** Tablas planas, relacionales y con delegación clara de responsabilidades en el Servicio. Excelente particionamiento de la lógica de negocio.

### 10. Compatibilidad Futura con Pasarelas de Pago (Riesgo Leve ⚠️)
- **Hallazgo:** La estructura `liquidaciones` carece de anclajes transaccionales externos (`reference_id`, `gateway_response`, `metodo_pago`).
- **Impacto:** Aunque el MVP asume pago por dispersión bancaria offline, el esquema requerirá un parche estructural (Migración extra) tan pronto se integre un sistema automatizado de transferencias.

---

## Dictamen Estratégico

El diseño arquitectónico carece de los mecanismos fundamentales para proteger la integridad del dinero. La omisión de la llave única por atención y los campos de trazabilidad transaccional hacen que el módulo sea inseguro para operación real.

# 🔴 REQUIERE REDISEÑO
