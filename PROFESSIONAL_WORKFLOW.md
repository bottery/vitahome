# 🩺 ÉPICA 05: Flujo Operativo del Profesional

> **Documento de Especificación Funcional**  
> **Audiencia:** PMO, Backend, Frontend, QA, CTO  
> **Estado:** Aprobado para Diseño - Pendiente Autorización CTO para Desarrollo

Este documento define la totalidad del flujo operativo de cara al usuario Profesional (Médico/Especialista), acatando estrictamente el modelo de negocio, las reglas del MCAI y el flujo financiero BIFM, sin incorporar funciones extrañas al MVP.

---

## 1. Objetivo del Rol "Profesional"
El Profesional es el prestador directo de los servicios de salud y bienestar en VitaHome. Su objetivo dentro del sistema es recibir las asignaciones filtradas por el MCAI, gestionar la entrega puntual del servicio (sea presencial o virtual), reportar la conclusión del mismo para detonar los procesos de liquidación, y mantener un comportamiento óptimo que garantice un Índice de Confianza (ICV) alto.

## 2. Responsabilidades
- Mantener estrictamente actualizada su matriz de disponibilidad y bloqueos horarios.
- Atender de forma diligente a las notificaciones de asignación del MCAI.
- Documentar el inicio y fin de la atención (marcaje de tiempo).
- Realizar obligatoriamente la evaluación (encuesta) de la contraparte una vez finalizado el servicio.

## 3. Restricciones Operativas
- **Alta Restringida:** Un profesional no puede crear su propia cuenta. Es dado de alta exclusivamente por el Coordinador.
- **Invisibilidad Financiera Directa:** El profesional no manipula pasarelas de pago ni recibe dinero directamente del paciente mediante la plataforma; su flujo de caja depende del BIFM (Liquidaciones).
- **Límite de Inactividad:** Si acumula 3 servicios pendientes de calificación, la plataforma bloqueará automáticamente la recepción de nuevas notificaciones del MCAI hasta que responda las encuestas.

---

## 4. Flujo Completo de Operación
1. **Asignación (Notificación):** El sistema notifica al profesional seleccionado por el MCAI (o por Override del Coordinador) sobre una nueva solicitud.
2. **Aceptación / Rechazo:** El profesional visualiza los datos primarios y acepta la solicitud. Si la rechaza, el sistema avanza al siguiente candidato.
3. **En Camino (Solo Presencial):** El profesional notifica al sistema/paciente que se dirige al domicilio.
4. **Inicio de Atención:** Se marca el comienzo efectivo del evento en sistema ("En Curso").
5. **Historia Clínica/Notas (Básica):** Toma de notas esenciales o reporte del evento, sin configurar una historia clínica electrónica de alta complejidad para el MVP.
6. **Finalización:** El profesional cierra explícitamente el servicio.
7. **Calificación:** Ejecución de la evaluación obligatoria sobre el paciente y entorno.

---

## 5. Estados Permitidos (Visibles para el Profesional)
- `Notificada`: Pendiente de respuesta.
- `Programada`: Aceptada, esperando a que llegue la fecha de ejecución.
- `En_Camino`: Exclusivo para modalidad presencial.
- `En_Curso`: El servicio se está brindando.
- `Finalizada`: Servicio cerrado, pendiente evaluación del profesional.
- `Completada`: Flujo 100% terminado; lista para ser enviada a liquidación (BIFM).
- `Cancelada`: Solicitud anulada.

---

## 6. Acciones Permitidas por Estado
| Estado Actual | Acciones Permitidas (Botones Habilitados) |
|---|---|
| `Notificada` | `Aceptar`, `Rechazar` |
| `Programada` | `Marcar_En_Camino` (Presencial), `Iniciar_Atencion`, `Cancelar_Cita` (Penalidad severa) |
| `En_Camino` | `Iniciar_Atencion`, `Cancelar_Cita` (Penalidad gravísima) |
| `En_Curso` | `Cerrar_Servicio`, `Reportar_Paciente_Ausente` |
| `Finalizada` | `Evaluar_Paciente` |

---

## 7. Información Visible para el Profesional
- **Antes de aceptar:** Especialidad, fecha, franja horaria, Modalidad, Comuna/Barrio (si es presencial), Descripción básica del síntoma/solicitud, ICV del paciente.
- **Después de aceptar:** Dirección completa o enlace externo para la consulta virtual, Nombre completo del paciente titular y del beneficiario (si aplica), contacto.
- **Dashboard Personal:** Historial de atenciones, valor acumulado de liquidaciones adeudadas, métrica actual de su ICV.

## 8. Información Restringida
- El comprobante original de pago que el paciente subió (uso exclusivo del Coordinador).
- El listado de otros profesionales de la plataforma.
- El algoritmo exacto o desglose matemático con el que el MCAI calcula las prioridades de asignación de sus competidores.

---

## 9. Reglas de Negocio Estrictas
- **El médico debe cerrar el servicio:** Ni el Coordinador ni el Paciente pueden oprimir el botón de "Finalizar/Cerrar" un evento en curso. Es potestad y obligación del Profesional (Auditoría médico-legal).
- **Time-Out de Aceptación:** Si recibe una notificación y no responde en el tiempo estipulado en parámetros, se considera un "Rechazo Tácito" y cuenta para disminución de su ICV.
- **Virtualidad Descentralizada:** Para las consultas virtuales, el profesional debe proveer en su perfil o en el chat/notas de la solicitud el enlace externo de su sala (Zoom, Meet, etc.).

---

## 10. Casos Excepcionales
- **Cancelación Tardía (por el profesional):** Accionar el botón de cancelar cuando el servicio ya está `Programado` dispara alertas críticas. El ICV sufre un daño inmenso y el BIFM emite VitaCredits al paciente por la molestia.
- **Paciente Ausente (No-Show):** El profesional llega a domicilio (o abre la sala virtual) y el paciente no aparece. El profesional usa el botón `Paciente_Ausente`. Esto cierra el servicio, asegura el pago al profesional (entra a liquidación) y penaliza el ICV del paciente duramente.
- **Fuerza Mayor:** Accidentes u hospitalización del profesional impiden dar de baja la cita. El Coordinador efectúa la reasignación manual eximiendo de penalización sistémica, documentando el evento en la Auditoría.

---

## 11. Integración del Flujo
- **Con MCAI:** El comportamiento íntegro del flujo (rechazos, cancelaciones, calificaciones) retroalimenta dinámicamente su índice (ICV). Si los pacientes lo califican excelente y lo marcan como "Profesional Preferente", el sistema enviará futuras notificaciones a él saltando la cola de prioridad general.
- **Con BIFM:** Una vez la solicitud pasa a estado `Completada` (Cerrada y calificada), el objeto completo viaja a la bandeja financiera para sumarse a la "Liquidación Pendiente".
- **Con BUSINESS_DOMAIN_MODEL:** Reafirma que la entidad *Profesional* tiene una relación obligatoria de N a 1 con la entidad *Atención*, y una relación de 1 a 1 con la *Calificación (hacia el paciente)*.

---

## 12. Diagramas Mermaid (Ciclo Operativo del Profesional)

```mermaid
stateDiagram-v2
    [*] --> Notificada: MCAI lanza alerta
    
    Notificada --> Rechazada: Clic Rechazar (Salta a otro)
    Notificada --> Programada: Clic Aceptar (Solicitud suya)
    
    Programada --> Cancelada: Profesional Cancela (Gran Penalidad ICV)
    Programada --> En_Camino: Inicia trayecto (Opcional Presencial)
    
    En_Camino --> En_Curso: Inicia Servicio
    Programada --> En_Curso: Inicia Servicio Virtual
    
    En_Curso --> Paciente_Ausente: Reporta abandono del paciente
    En_Curso --> Finalizada: Clic en CERRAR SERVICIO (Regla #8)
    
    Finalizada --> Completada: Profesional emite Encuesta (Obligatoria)
    Paciente_Ausente --> [*]
    Completada --> [*]: Listo para Liquidación (BIFM)
```

---

## 13. Reglas Congeladas del Producto (Scope MVP 1.0)
La operación del profesional obedece estos 10 mandamientos:
1. Los pagos serán validados manualmente por Coordinación.
2. La consulta virtual utilizará enlaces externos.
3. Los profesionales son creados por el coordinador.
4. Los pacientes pueden registrar beneficiarios.
5. Los pacientes pueden registrar múltiples direcciones.
6. Los horarios son semanales con bloqueos.
7. Los slots se generan dinámicamente.
8. **El médico debe cerrar el servicio.**
9. **La calificación es obligatoria.**
10. **Máximo 3 servicios pendientes de calificación.**
