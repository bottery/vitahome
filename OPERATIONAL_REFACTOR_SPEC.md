# OPERATIONAL REFACTOR SPECIFICATION (WAR ROOM 002)

## Contexto Institucional
Basado en las decisiones de la Errata 001 (`BIFM_BUSINESS_DISCOVERY_ERRATA_001.md`), se documenta la especificación arquitectónica del nuevo modelo operativo, caracterizado por el desacoplamiento absoluto de los dominios Clínico, Financiero y de Calidad.

## Dominios y Cierres Independientes
El ciclo de vida del servicio se fractura en tres eventos ortogonales:
1. **Historia Clínica (Cierre Clínico):** Disparado cuando el profesional finaliza y firma la atención (Guarda HC). Su finalización *desencadena automáticamente* el Cierre Financiero Inicial.
2. **BIFM (Cierre Financiero):** El motor liquida *automáticamente* y de manera ciega la tarifa base parametrizada. La obligación nace en estado `PENDIENTE`.
3. **PAM / Operaciones (Cierre Administrativo):** Coordinación audita el caso. La aprobación de este evento es la llave que *desbloquea* el pago en BIFM (liberación de fondos).

## Especificaciones de Componentes

### 6. Dashboard Paciente
- **Impacto:** Las encuestas (CQTP) se desvinculan del estado transaccional de la atención.
- **Especificación:** El paciente recibirá la solicitud de encuesta de manera asíncrona; llenar o ignorar la encuesta no bloqueará de ninguna manera el pago al profesional.

### 7. Dashboard Coordinador
- **Impacto:** Nace el **Centro de Cierre Administrativo**.
- **Especificación:** Coordinación requiere un nuevo panel con las atenciones clínicamente finalizadas. Se introduce el botón/acción "Cierre Administrativo", cuyo contrato interno impacta a BIFM autorizando el pago.

### 8. PAM (Patient Allocation & Management)
- **Impacto:** Tolerancia a Abandonos.
- **Especificación:** Se especifica el flujo de *Reasignación Forzada*. Si un profesional abandona o cancela el servicio en ruta, el PAM no cancela la cita; retrocede el estado a `Creada/Buscando` e intenta reasignar automáticamente a otro profesional.

### 9. BIFM (Motor de Liquidaciones)
- **Especificación:** Se vuelve 100% ciego a variables de calidad. El motor solo multiplica `(Tarifa Parametrizada)` sin penalizaciones. Depende de Operaciones para transicionar de Deuda Generada a Deuda Pagable. Los ajustes (*VitaCredits*) son inyecciones externas hechas solo por el rol Propietario.

### 10. CQTP (Clinical Quality & Trust Platform)
- **Especificación:** Se convierte en un dominio puramente estadístico y de reputación (Data Warehouse). Cero impacto transaccional cruzado.

### 11. Historia Clínica
- **Especificación:** Es el *Trigger* maestro del sistema. Sin HC guardada, no hay liquidación, garantizando que el profesional cumpla con la normatividad legal de salud para poder cobrar.

## Contratos Arquitectónicos

### 16. Contratos que Cambian
- **Cálculo BIFM:** `LiquidationService->generarLiquidacion()` pierde parámetros relacionados con Calidad o `icv_score`. El cálculo se vuelve determinista (`Monto = Tarifa Base`).
- **Controlador de Cierre:** El `ProfesionalController` se desdobla, separando lógicamente la acción "Guardar Historia" de "Calificar al Paciente".

### 17. Contratos que Permanecen
- La API de `CalidadService` desarrollada en el *Recovery Sprint 03B* permanece intacta, dado que ya es agnóstica.
- El modelo `LiquidacionModel` propuesto en *BIFM-01 V2* conserva su inmutabilidad (Ledger) y su protección matemática `UNIQUE(atencion_id)`.
