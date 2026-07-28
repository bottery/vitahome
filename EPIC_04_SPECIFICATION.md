# 📋 ÉPICA 04: Gestión Operativa del Coordinador

> **Documento de Especificación Funcional**  
> **Audiencia:** PMO, Backend, Frontend, QA, CTO  
> **Estado:** Listo para Implementación (MVP 1.0)  

---

## 1. Objetivo de la Épica
Proveer al rol de Coordinador de las herramientas operativas críticas para gestionar el flujo de trabajo diario de VitaHome. Esto incluye validar manualmente los pagos (cuello de botella de seguridad del MVP), auditar las decisiones del Motor de Confianza y Asignación Inteligente (MCAI), e intervenir manualmente (override) para resolver contingencias, garantizando la continuidad del servicio sin alterar las reglas de negocio congeladas.

## 2. Dashboard del Coordinador
Vista táctica de control diario (alineada a las especificaciones del BIFM.md).
**Componentes de atención inmediata (Alertas):**
- 🔴 **Prioridad Alta (Rojo):** Solicitudes en `Pago_En_Revision` (El sistema está detenido esperando acción humana).
- 🟠 **Prioridad Media (Naranja):** Solicitudes en contingencia ("Fallo de Asignación MCAI" o "Profesional canceló").
- 🟡 **Prioridad Baja (Amarillo):** Usuarios en riesgo de bloqueo (acumulan 2-3 encuestas pendientes).

**Métricas Operativas de la Sesión:**
- Solicitudes completadas hoy.
- Liquidaciones pendientes de confirmación.

## 3. Bandeja de Solicitudes
Interfaz principal de trabajo (formato Listado o Kanban).
- **Filtros rápidos:** Estado, Rango de fechas, Modalidad (Virtual/Presencial), Especialidad.
- **Pre-visualización:** Acceso al comprobante de pago mediante un modal (lightbox) sin necesidad de descargar el archivo o cambiar de pantalla.
- **Indicador de urgencia:** "Tiempo de espera desde la última acción" para garantizar SLAs operativos.
- **Acciones directas:** Botonera contextual (Validar, Rechazar, Reasignar) según el estado de la fila.

## 4. Flujo de Validación de Pagos
Implementación estricta de la **Regla Congelada #1**.
1. La solicitud ingresa a la bandeja en estado `Pago_En_Revision`.
2. El Coordinador hace clic para pre-visualizar el comprobante (foto/pdf del depósito).
3. El Coordinador verifica el ingreso de fondos en el portal bancario (externo).
4. **Decisión:**
   - **Validar:** Un clic confirma el pago. El dinero se asienta en la Caja (BIFM) y la solicitud se transfiere instantáneamente al MCAI para su procesamiento.
   - **Rechazar:** El comprobante no es válido. El sistema exige un motivo escrito (auditoría). La solicitud se devuelve al paciente para que corrija la información.

## 5. Flujo de Asignación e Intervención
En el 90% de los casos, la asignación la realiza de forma transparente el MCAI.
**Override Manual (Intervención del Coordinador):**
- Si el coordinador detecta un problema operativo grave, posee un botón de **"Asignación Manual"**.
- Esta acción anula el proceso del MCAI.
- Despliega una lista de profesionales filtrada por especialidad.
- El Coordinador fuerza la asignación, asumiendo la responsabilidad del evento. Dicha acción genera un registro inmutable de auditoría.

## 6. Flujo de Rechazo y Reasignación (Gestión de Crisis)
Cuando el MCAI agota los candidatos o un Profesional cancela repentinamente.
1. La solicitud cambia a estado `Fallo_Asignacion` (Alerta Naranja en el Dashboard).
2. El coordinador analiza el caso.
3. Se comunica externamente si es necesario (teléfono/WhatsApp) con un profesional disponible.
4. El coordinador fuerza la **"Reasignación Manual"**.
5. El sistema, en background, dispara los **VitaCredits** compensatorios al paciente y la penalización en el **ICV** del profesional que falló.

## 7. Integración con MCAI
El Coordinador es el supervisor del MCAI, nunca está subordinado a él.
- **Trazabilidad:** En los detalles de una solicitud, el Coordinador puede ver el "Audit Trail" del MCAI (qué candidatos evaluó, quiénes rechazaron y por qué el ICV los descartó).
- **Control:** El Coordinador puede cancelar el ciclo de búsqueda del MCAI en curso para tomar control manual de la solicitud.

## 8. Estados Permitidos (Entidad Solicitud)
Estos estados definen la máquina de estados de la operativa diaria:
- `Creada` (Pendiente de que el paciente suba comprobante).
- `Pago_En_Revision` (Coordinador debe accionar).
- `Pendiente_Asignacion` (Control del MCAI o esperando Asignación Manual).
- `Asignada` (El Profesional aceptó el servicio).
- `En_Curso` (La hora de inicio llegó).
- `Pendiente_Calificacion` (El Profesional cerró el servicio).
- `Completada` (Ambas partes emitieron su encuesta).
- `Cancelada` (Abortada por Paciente, Coordinador o Timeout).

## 9. Acciones Permitidas por Estado (Permisos Coordinador)
| Estado Actual de la Solicitud | Botones/Acciones Habilitados para Coordinador |
|---|---|
| `Pago_En_Revision` | Validar Pago, Rechazar Pago, Cancelar Solicitud |
| `Pendiente_Asignacion` | Asignar Manualmente, Cancelar Solicitud |
| `Asignada` | Forzar Reasignación (Crisis), Cancelar Solicitud |
| `En_Curso` | Visualizar Detalles (No puede cerrar, Regla #8) |
| `Completada` | Visualizar Trazabilidad, Generar Liquidación (BIFM) |

## 10. Criterios de Aceptación (QA)
- [ ] **CA01:** El modal de comprobantes soporta JPG, PNG y PDF, optimizado para rápida lectura.
- [ ] **CA02:** Al pulsar "Validar Pago", el backend cambia el estado de la solicitud y dispara la tarea asíncrona del MCAI en < 200ms.
- [ ] **CA03:** Rechazar un pago requiere obligatoriamente una nota que se adjuntará al correo de notificación enviado al paciente.
- [ ] **CA04:** La "Asignación Manual" ignora el ICV y la agenda, asumiendo que el coordinador validó la disponibilidad por otra vía. Registra un log de "Override" con el ID del Coordinador.
- [ ] **CA05:** La interfaz no debe tener ningún botón para "Cerrar Servicio", respetando rígidamente la decisión congelada "El médico debe cerrar el servicio".

## 11. Dependencias (Equipos)
- **Backend:** Desarrollar los endpoints de la máquina de estados; exponer el Audit Log del MCAI al frontend; crear la transacción ACID para la validación de pagos (escribe en Solicitud y Caja BIFM simultáneamente).
- **Frontend:** Componentes Kanban, visualizadores ligeros de imágenes/PDF, modales de justificación obligatoria.
- **QA:** Probar condición de carrera (Race Condition): ¿Qué ocurre si el MCAI logra asignar a un médico en el mismo milisegundo en que el Coordinador presiona "Asignación Manual"? El Backend debe proteger la transacción mediante bloqueos optimistas.

## 12. Casos Especiales
- **Abandono por Comprobante Falso:** El Coordinador rechaza el comprobante y la solicitud pasa a estado `Esperando_Paciente`. Si pasan 24 horas y no sube uno nuevo, un CRON del backend cambia el estado a `Cancelada`.
- **Anulación de Pago Validado (Ajuste BIFM):** Si el coordinador validó por error, no puede retroceder el estado. Debe anular la solicitud completa, lo cual generará un registro inverso (Nota de Crédito) en el BIFM automáticamente por seguridad contable.

---

## 13. Diagrama Mermaid del Flujo Operativo del Coordinador

```mermaid
stateDiagram-v2
    state "Operación de Caja (Cuello de Botella MVP)" as OC {
        Pago_En_Revision --> Validar_Pago: Clic en OK
        Pago_En_Revision --> Rechazar_Pago: Clic en Rechazar (Motivo)
        Validar_Pago --> MCAI: Activa Búsqueda
    }
    
    [*] --> Pago_En_Revision: Paciente reporta depósito
    
    Rechazar_Pago --> Esperando_Paciente: Notifica al usuario
    Esperando_Paciente --> Pago_En_Revision: Sube nuevo comprobante
    Esperando_Paciente --> Cancelada: Auto-Timeout (24h)
    
    state "Gestión de Crisis (Asignación Manual)" as GC {
        MCAI --> Fallo_Asignacion: Ningún candidato acepta
        Fallo_Asignacion --> Intervencion_Coordinador: Alerta en Dashboard
        Intervencion_Coordinador --> Asignacion_Fuerza_Bruta
        Asignacion_Fuerza_Bruta --> Asignada: Override exitoso
    }
    
    MCAI --> Asignada: Éxito Automático
    Asignada --> [*]
```
