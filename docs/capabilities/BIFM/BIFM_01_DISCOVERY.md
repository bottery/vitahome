# DISCOVERY — BIFM-01 (Liquidation Engine)

## 1. Visión General del Negocio
El Motor de Liquidación (BIFM-01) es el componente financiero y transaccional core de VitaHome, encargado de calcular, generar y rastrear las obligaciones de pago (honorarios) a favor de los profesionales por los servicios domiciliarios o virtuales prestados.
Garantiza que el profesional reciba la retribución económica correspondiente de forma predecible tras el fin del servicio, registrando la deuda para la posterior gestión de tesorería por parte de los Coordinadores.

## 2. Requerimientos Funcionales
- **Cálculo Automático:** Calcular los honorarios del profesional basados en la tarifa pactada del servicio sin intervención humana.
- **Trazabilidad:** Asociar unívocamente la liquidación a una atención específica (`atencion_id`) y a un profesional (`profesional_id`).
- **Estados Claros:** Controlar el ciclo de vida de la obligación (Pendiente -> Pagada -> Congelada -> Anulada).
- **Desacoplamiento:** El motor de liquidación NO debe bloquear ni depender de módulos clínicos ni de calidad.

## 3. Desacoplamiento de Dominios
Para prevenir el acoplamiento fuerte y mantener una arquitectura limpia, BIFM-01 se aísla de:
- **Historia Clínica:** La liquidación se basa en la *ejecución del servicio*, no en el llenado o auditoría de la historia clínica.
- **CQTP (Calidad):** La calificación otorgada por el paciente no interrumpe la generación de la deuda, salvo que se introduzcan reglas de penalización asíncronas en futuras versiones.
- **Administrative Closure:** El cierre final del caso por parte del Coordinador es independiente al cálculo matemático de la obligación de pago.

## 4. Disparador (Trigger Event)
- La liquidación se genera de forma síncrona o asíncrona **inmediatamente después del evento `AtencionFinalizada`**, es decir, cuando el Profesional pulsa "Finalizar Servicio" desde su interfaz.
