# INVENTARIO DE PROCESOS MANUALES - VitaHome

Este documento consolida todos los procesos operativos que actualmente exigen intervención humana y trabajo fuera del sistema (Excel, WhatsApp, Portales Bancarios, Llamadas).

| Proceso | Responsable | Acción Manual (Herramientas Externas) | Tiempo por evento | Frecuencia | Impacto Operativo | Riesgo | Capability Requerida |
|---------|-------------|---------------------------------------|-------------------|------------|-------------------|--------|----------------------|
| **Validación de Pagos** | Tesorería / Coordinador | Recibir comprobante por WhatsApp, revisar app bancaria, registrar en sistema. | 5 min | 100% de servicios | CRÍTICO | Fraude, demoras de atención | `C-COO-003` (Integración Pasarela) |
| **Asignación de Citas** | Coordinador | Filtrar, llamar al profesional (a veces) y asignarlo en plataforma. | 3 min | 100% de servicios | CRÍTICO | Cuello de botella humano | `C-COO-xxx` (Asignación Automática) |
| **Gestión de Ausencias Médicas** | Coordinador | Profesional avisa por WhatsApp que está enfermo. Coordinador lo anota en Excel o memoria para no asignarlo. | 2 min | Ocasional | ALTO | Asignar a médicos no disponibles | `C-PRO-002` (Agenda Autónoma) |
| **Reporte de No-Shows** | Profesional | Llama al coordinador al llegar a una casa vacía. Coordinador cancela manualmente. | 10 min | Frecuente | ALTO | Bloqueo de agenda y pérdida de dinero | `C-PRO-xxx` (Flujo Visita Fallida) |
| **Soporte y PQRS** | Soporte / Admin | Contestar dudas, quejas y reagendamientos por WhatsApp Business o teléfono. | 15 min | Frecuente | ALTO | Colapso de líneas de atención | `C-ADM-004` (Tickets In-App) |
| **Dispersión de Nómina** | Tesorería | Exportar liquidaciones (BIFM), armar archivo plano Excel, subir a portal bancario y pagar. | 2 horas | Quincenal / Mensual | MEDIO | Errores de digitación, demoras | `C-FIN-xxx` (Dispersión Automática) |
| **Consolidación de Métricas** | Administración | Descargar bases de datos, unificar en Excel y armar gráficas gerenciales a mano. | 4 horas | Semanal | BAJO | Ceguera operativa temporal | `C-ADM-002` (Dashboard BI) |
