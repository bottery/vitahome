# Registro de Riesgos (Risk Register)

Este documento clasifica rigurosamente los hallazgos técnicos encontrados durante la auditoría.

### P0 - Bloquea Producción (Resolución Obligatoria Inmediata)

| ID Riesgo | Componente | Descripción | Impacto |
|-----------|------------|-------------|---------|
| **RSK-001** | `CoordinadorService` y `ProfesionalService` | **Inversión de Orden de Bloqueo (Deadlock)**. Al asignar un profesional y al auto-asignarse un profesional concurrentemente, el orden de obtención de locks sobre las tablas `solicitudes` y `profesionales` está invertido. | Caída en cadena de las peticiones, colapso de la base de datos (Error 1213: Deadlock found). Sistema Inoperativo. |
| **RSK-002** | `LiquidationService` | **Dangling Transactions (Transacciones Abiertas)**. La excepción PDO por llave duplicada (Idempotencia) tiene un `return;` que evade el `$db->rollBack()`. | Se mantendrá un candado activo perpetuo a nivel de base de datos. Eventualmente el pool de conexiones se agotará o la base de datos bloqueará toda lectura/escritura a `liquidaciones`. |

### P1 - Debe resolverse antes de producción

| ID Riesgo | Componente | Descripción | Impacto |
|-----------|------------|-------------|---------|
| **RSK-003** | `EventBus` | **Eventos Síncronos y No Resilientes**. Si se despacha un evento dentro del ciclo de solicitud web y este falla (ej. proveedor de email caído), el usuario verá un Error 500 y/o el sistema dejará datos inconsistentes entre el evento y la BD. | Pérdida de correos electrónicos, errores fatales (White Screen of Death) ante problemas de red. |

### P2 - Puede planificarse (Primeros Sprints post-go-live)

| ID Riesgo | Componente | Descripción | Impacto |
|-----------|------------|-------------|---------|
| **RSK-004** | Frontend (`paciente/dashboard/index.php`) | **Polling Destructivo**. Refrescar todo el DOM (`window.location.reload()`) cada 15-60 segundos genera una experiencia terrible en navegadores móviles, cortando la navegación del usuario. | Fricción para el paciente. Consumo alto e injustificado de ancho de banda y carga de CPU del servidor. |

### P3 - Mejora futura (Deuda Técnica Tolerable)

| ID Riesgo | Componente | Descripción | Impacto |
|-----------|------------|-------------|---------|
| **RSK-005** | Base de datos | Ausencia de índices adicionales en tablas transaccionales masivas o para consultas complejas. | A largo plazo, el sistema perderá latencia a medida que las tablas acumulen millones de registros. |
