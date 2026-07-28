# CAPABILITY AUTONOMY MATRIX - VitaHome

Este documento mide el porcentaje de "Autonomía de Sistema" para cada actor operativo. Una autonomía del 100% significa que el actor puede realizar el 100% de su trabajo dentro de la plataforma sin requerir herramientas de terceros (WhatsApp, Bancos) ni asistencia humana.

| Actor | Nivel de Autonomía | Descripción del Déficit | Capability Gap (Carencia) |
|-------|--------------------|-------------------------|---------------------------|
| **Paciente** | **50 %** | Puede pedir citas y ver historial. NO puede gestionar a su familia, NO puede pagar in-app, NO puede auto-reagendar ni recibir soporte automatizado. | `C-PAC-002`, `C-PAC-003`, `C-COO-003` (Pagos In-App), `C-ADM-004` (Soporte) |
| **Profesional** | **75 %** | Altamente autónomo en la parte clínica (Historia, Aceptar/Rechazar, Cierre). Su autonomía falla en la gestión de su tiempo futuro (Vacaciones/Ausencias) y frente a imprevistos (Paciente ausente). | `C-PRO-002` (Agenda Autónoma), `C-PRO-xxx` (Flujo No-Show) |
| **Coordinador** | **25 %** | Extremadamente dependiente de WhatsApp, Excel y validaciones bancarias manuales. El sistema actúa más como un bloc de notas que como un motor de asignación real para él. | `C-COO-003` (Conciliación Automática), `C-COO-xxx` (Auto-Dispatch Algorítmico) |
| **Administración** | **0 %** | Ceguera total. No existen reportes in-app ni configuración. Todo debe extraerse mediante SQL a Excel. | `C-ADM-002` (Reportes), `C-ADM-003` (Config) |
| **Calidad** | **100 %** | El motor CQTP y ACE se encargan de automatizar la generación de encuestas. Su labor es solo analizar la data generada. | *N/A* (Autonomía Completa) |
| **Tesorería** | **50 %** | El cálculo (BIFM) es 100% automático, pero el pago final (Dispersión) es 100% manual vía banco externo. | `C-FIN-xxx` (Pasarela de Dispersión) |
