# DECISION RECORD — BIFM-01 REDESIGN (ADR-012)

**Título:** Re-Ingeniería del Motor de Liquidaciones Transaccional (BIFM-01 V2)
**Estado:** Propuesto (Pendiente de Aprobación por CTO)
**Contexto:** Tras el *Architecture Review*, se evidenció que la versión original del motor (V1) carecía de protecciones críticas contra la doble facturación, inmutabilidad y bloqueos por concurrencia. Un despliegue en Go Live bajo dichas condiciones presentaba un riesgo financiero crítico para VitaHome.

## Decisiones Arquitectónicas (Decisions)

### 1. Garantía de Única Liquidación (Idempotencia)
**Problema:** Una llamada asíncrona concurrente, latencia de red, o un fallo en la capa de red del cliente (doble clic) podría inyectar múltiples obligaciones de pago (deudas) para un único servicio médico prestado.
**Decisión:** Obligatoriedad de un constraint `UNIQUE(atencion_id)` directo en el motor relacional de Base de Datos.
**Consecuencia:** Bloqueo físico en el disco contra duplicaciones. El Backend debe absorber elegantemente la excepción `1062 Duplicate entry` y retornar una respuesta exitosa al cliente (ya que el objetivo final de liquidar el servicio ya se ha cumplido).

### 2. Inmutabilidad Financiera (Ledger Contract)
**Problema:** Los ORM o Modelos tradicionales exponen métodos de actualización general (`update()`), abriendo la vulnerabilidad de sobreescribir montos históricos de forma intencional o accidental.
**Decisión:** Arquitectura Inmutable por Diseño. El Modelo PHP se construirá para prohibir actualizaciones numéricas. Solo los campos `estado` y `transaccion_referencia` serán mutables mediante funciones setter específicas (`actualizarEstado`).
**Consecuencia:** Cumplimiento de estándares de auditoría contable irreprochable.

### 3. Máquina de Estados Blindada
**Problema:** Ausencia de un estado intermedio durante el procesamiento bancario asíncrono, lo que permitiría a un operador ejecutar un pago doble por error humano mientras el banco procesa un archivo plano.
**Decisión:** Inclusión del estado `EN_PROCESO`.
**Consecuencia:** Bloqueo de concurrencia humana. Ninguna liquidación en estado `EN_PROCESO` puede ser re-exportada a nómina.

### 4. Anclaje Transaccional para Pasarelas (Go Live + 1)
**Problema:** El MVP original enfocaba los pagos como manuales (transferencia bancaria off-system), requiriendo un parche profundo en la base de datos al momento de querer automatizarlos.
**Decisión:** Añadir pasivamente las columnas `metodo_pago`, `transaccion_referencia` y `gateway_response`.
**Consecuencia:** El sistema nace listo para integración FinTech. Durante el MVP, estos campos permanecerán nulos o se llenarán con el comprobante manual del operador, escalando a UUIDs de pasarela en fases posteriores.

## Riesgos Residuales Aceptados
- **Eventual Consistency:** La atención médica y la liquidación financiera son operaciones distintas. Para mitigar fallos donde una inserción tiene éxito pero la otra falla, se recomienda envolver todo el flujo de cierre de la atención médica (Historia, Calidad y Liquidación) en un orquestador transaccional superior (Saga Pattern o Transactional Boundary en el Service de Cierre).
