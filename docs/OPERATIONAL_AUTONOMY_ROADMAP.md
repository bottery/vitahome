# OPERATIONAL AUTONOMY ROADMAP

Este Roadmap prioriza el desarrollo de las Capabilities **exclusivamente por su capacidad para eliminar trabajo humano manual y cuellos de botella**, ignorando la complejidad técnica del desarrollo.

## Fase 1: Eliminación de Riesgo Transaccional Inminente
*Si no hacemos esto, el modelo comercial colapsa financieramente.*

1. **`C-COO-003` - Conciliación de Pagos In-App**
   - **Por qué:** Un volumen alto de transferencias enviadas por WhatsApp destruirá al equipo de coordinación e invita al fraude (comprobantes falsos). Integrar Wompi o Stripe elimina el 100% de la carga de validación de tesorería y agiliza el despacho.

## Fase 2: Reducción de Carga de Agendamiento
*Si no hacemos esto, los coordinadores serán secretarias glorificadas.*

2. **`C-PRO-002` - Agenda Autónoma del Profesional**
   - **Por qué:** Si el médico no puede bloquear su horario (ej. almuerzo, enfermedad, tráfico), el sistema lo seguirá asignando erróneamente, causando rechazos en cascada y obligándolo a chatear con el Coordinador. Darle el control de su tiempo a través del sistema elimina miles de mensajes y llamadas.

3. **`C-PRO-xxx` - Flujo Oficial de Visita Fallida (No-Show)**
   - **Por qué:** Automatizar el proceso de abandono (cuando el paciente no abre la puerta) y el cobro del fee de transporte, sin intervención del coordinador, permite cerrar la historia clínica en estado de excepción y liberar al profesional rápidamente.

## Fase 3: Supervivencia a la Hiperescala
*Si no hacemos esto, no pasaremos de los 500 pacientes diarios.*

4. **`C-COO-xxx` - Auto-Dispatch Algorítmico (Uber-like)**
   - **Por qué:** La asignación manual de 1 por 1 por el coordinador es un cuello de botella logístico absoluto. Si la solicitud se transmite (broadcast) a los 10 profesionales más cercanos y el primero que acepta se la lleva, el Coordinador desaparece como cuello de botella.

5. **`C-ADM-004` - Sistema de Soporte y PQRS in-app**
   - **Por qué:** Redirigir el pánico del paciente (ej. "¿A qué hora llega el doctor?") de WhatsApp hacia tickets in-app con SLAs automatizados previene la saturación del Call Center.
