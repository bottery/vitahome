# ⭐️ Política de Calidad e Índice de Confianza VitaHome (ICV)

> **Documento Oficial de Referencia**  
> **Audiencia:** PMO, Backend, Frontend, QA, CTO, Arquitecto de Datos  
> **Estado:** Aprobado para Diseño - Pendiente Autorización CTO para Desarrollo (Vertical Slice 7.1)

---

## 1. Objetivo
Definir y estandarizar el motor cualitativo y cuantitativo que regula la reputación de los actores en VitaHome. El sistema de Calidad e ICV busca garantizar un ecosistema seguro, premiar el mérito y la excelencia, y penalizar comportamientos que degraden la experiencia del usuario o pongan en riesgo la continuidad asistencial.

## 2. Alcance
**Incluido en el MVP:**
- Encuestas obligatorias de 5 preguntas post-servicio (bidireccionales).
- Cálculo dinámico del ICV basado en encuestas, tiempos de respuesta y cancelaciones.
- Bloqueo operativo automático por encuestas pendientes.
- Integración pura con el motor de asignación (MCAI).

**Fuera del MVP (Post-MVP):**
- Apelaciones automáticas de calificaciones mediante inteligencia artificial.
- Lectura de sentimientos en comentarios abiertos.
- Reconocimiento facial o validación biométrica de la calidad del servicio.
- Medallas de gamificación visuales complejas en perfiles públicos.

## 3. Principios
- **Meritocracia:** A mayor calidad y puntualidad, mayor prioridad en las asignaciones lucrativas.
- **Objetividad:** El cálculo del ICV es algorítmico y matemático, sin sesgos humanos.
- **Transparencia:** Las reglas del juego son iguales para todos los profesionales y pacientes.
- **No manipulación:** Imposibilidad de alterar una calificación una vez enviada.
- **Trazabilidad:** Cada punto subido o bajado en el ICV cuenta con un registro en la auditoría explicando el motivo exacto.
- **Protección contra abuso:** Mecanismos para detectar y anular calificaciones de represalia (ej. paciente ausente que califica mal al médico).

## 4. Flujo Completo de Calidad
1. **Finalización de la atención:** El Profesional presiona "Cerrar Servicio".
2. **Encuestas:** El sistema habilita la encuesta en los portales de ambas partes.
3. **Procesamiento:** El usuario responde la encuesta y se envía al Backend.
4. **Actualización ICV:** El motor matemático procesa las respuestas y eventos asociados (puntualidad, rechazos).
5. **Actualización MCAI:** El nuevo valor del ICV se inyecta en el perfil del usuario, alterando su peso en la cola de prioridad.
6. **Dashboards:** La variación se refleja en las gráficas ejecutivas y operativas.

## 5. Encuesta del Paciente (Hacia el Profesional)
**Reglas:** Es obligatoria para poder solicitar futuros servicios.
**Escala:** 1 a 5 estrellas (donde 1 es Pésimo y 5 es Excelente).
**Las 5 Preguntas Oficiales:**
1. *Puntualidad:* ¿El profesional inició la atención a la hora acordada?
2. *Trato humano:* ¿El profesional fue respetuoso, empático y claro en su comunicación?
3. *Calidad clínica:* ¿Considera que el profesional resolvió o abordó adecuadamente su motivo de consulta?
4. *Higiene/Presentación:* ¿El profesional se presentó con la indumentaria y el aseo adecuados para el servicio?
5. *Recomendación:* ¿Recomendaría este profesional a sus familiares o conocidos?

## 6. Encuesta del Profesional (Hacia el Paciente/Entorno)
**Reglas:** Es obligatoria para poder seguir recibiendo notificaciones del MCAI o cobrar liquidaciones.
**Escala:** 1 a 5 estrellas.
**Las 5 Preguntas Oficiales:**
1. *Puntualidad/Presencia:* ¿El paciente estaba listo y disponible a la hora acordada?
2. *Veracidad:* ¿Los síntomas y condiciones descritas en la solicitud coincidían con la realidad clínica encontrada?
3. *Trato y Respeto:* ¿El comportamiento del paciente y sus familiares fue adecuado durante la atención?
4. *Entorno Seguro (Solo Domicilio):* ¿El lugar de atención contaba con condiciones mínimas de seguridad e higiene?
5. *Facilidad Operativa:* ¿El paciente facilitó el acceso o la conexión (si es virtual) sin causar demoras?

## 7. Reglas de Obligatoriedad
- **Aparición:** Inmediatamente después de que el Profesional cambia el estado a `Finalizada`.
- **Bloqueo:** Un usuario queda inhabilitado para operar (no recibe citas ni puede solicitarlas) al alcanzar el límite máximo de pendientes.
- **Límite:** Máximo 3 encuestas pendientes por usuario.
- **Falta de Respuesta:** El sistema detiene la operatividad del usuario; no hay "autocompletado", la respuesta es el único mecanismo de desbloqueo.

## 8. Índice de Confianza VitaHome (ICV)
- **Objetivo:** Cuantificar la fiabilidad histórica de un usuario para optimizar la toma de decisiones del MCAI.
- **Rango Oficial:** 0 a 100 puntos. (Todo usuario nuevo inicia en 85).
- **Interpretación (Límites de Negocio):**
  - **95–100:** *Excelente* (Prioridad máxima en MCAI, candidato a premios).
  - **85–94:** *Muy Bueno* (Zona de operación estándar saludable).
  - **70–84:** *Bueno* (Prioridad media baja, requiere mejorar).
  - **50–69:** *En Observación* (Se disparan alarmas amarillas al Coordinador).
  - **0–49:** *Riesgo / Suspensión* (El MCAI ignora a este profesional; requiere intervención manual del Coordinador para reactivación).

## 9. Variables que Afectan el ICV
- **Impactan Positivamente:** Calificaciones promedio de 4 a 5 estrellas; acumulación de N servicios exitosos consecutivos (racha); ser marcado como "Preferente".
- **Impactan Negativamente:** Calificaciones de 1 a 3 estrellas; rechazos injustificados o tácitos (Timeout 15m); cancelaciones de última hora; impuntualidad comprobada por timestamps; marca de "Paciente Ausente" o "Profesional Ausente".

## 10. Variables que NO Afectan el ICV
- Fallos técnicos del servidor o de la plataforma (ej. timeout por caída de BD).
- Errores administrativos o demoras del Coordinador al validar un pago.
- Cancelaciones de citas motivadas oficialmente por Fuerza Mayor (ej. desastre natural) dictaminadas por el Coordinador.
- Tiempos de inactividad (no conectarse a la plataforma por vacaciones no baja el ICV).

## 11. Penalizaciones
- **Cancelación Tardía (Profesional):** -10 puntos de impacto inmediato. Generada automáticamente por el backend al cambiar el estado de la cita.
- **Paciente Ausente:** -15 puntos al Paciente. Generada cuando el Profesional usa este botón y el Coordinador no lo revoca.
- **Rechazo Tácito/Injustificado:** -2 puntos por cada incidencia.
- **Calificación Pésima (1 estrella en promedio):** Reducción ponderada según fórmula matemática.

## 12. Bonificaciones
- **Atención de 5 Estrellas:** +1 punto (hasta un máximo acumulable asintótico cercano a 100).
- **Continuidad Asistencial:** +2 puntos si un paciente solicita explícitamente a un mismo profesional por segunda vez.
- **Cumplimiento Perfecto (Racha):** +5 puntos si el profesional completa 20 servicios sin ningún rechazo ni impuntualidad.

## 13. Momento de Actualización del ICV
- **Decisión Arquitectónica:** **Asíncrona (Mediante Job / Worker Background).**
- **Justificación:** Si el recálculo fuera inmediato (síncrono), la confirmación de la encuesta podría tardar varios segundos afectando la UX (especialmente si hay lógica pesada o alta concurrencia). El usuario envía su encuesta, recibe respuesta "OK" instantánea, y una cola de tareas actualiza el ICV matemático en los siguientes segundos. Excepción: Castigos severos como "Cancelación" se aplican de inmediato en la transacción ACID del cambio de estado.

## 14. Relación con MCAI
El ICV es la variable principal de ordenamiento ("ORDER BY icv DESC") en la consulta de profesionales viables del MCAI. A mayor ICV, el médico aparecerá de primero en la lista de notificación, acaparando los servicios más rentables. El sistema de calidad alimenta al MCAI, pero no lo altera lógicamente.

## 15. Relación con BIFM
El módulo de Business Intelligence absorbe el promedio mensual del ICV para graficarlo en los Dashboards Ejecutivos. Además, un ICV inferior a 50 puede configurar un bloqueo en el pago de liquidaciones hasta que exista una auditoría manual del Coordinador.

## 16. Casos Especiales
- **Empates en MCAI:** Si dos profesionales tienen el mismo ICV, desempata el que tenga mayor disponibilidad, seguido por la cercanía (si es presencial) y por último, orden aleatorio.
- **Calificaciones Extremas (Represalia):** Si un profesional califica a un paciente con "1", y el paciente en represalia califica con "1", ambas calificaciones se congelan y generan una alerta para el Coordinador antes de promediarse en el ICV.
- **Fraude/Manipulación:** Si un Coordinador detecta colusión (paciente y médico poniéndose de acuerdo para subir puntajes fantasma), puede resetear el ICV a 0 de forma manual.
- **Demasiados Rechazos:** Al superar 5 rechazos en 7 días, el ICV cae a zona de "Riesgo" automáticamente.

## 17. Dashboards
- **SuperAdministrador:** Ve el ICV Promedio Global y el histórico mes a mes.
- **Coordinador:** Ve los ICV individuales de todos los usuarios y las alarmas de riesgo.
- **Profesional:** Ve su propio número de ICV (0-100) en pantalla principal y un mensaje semaforizado (Ej. "Tu rendimiento es Excelente").
- **Paciente:** No ve el ICV numérico exacto del médico, ve su "Promedio de Estrellas" histórico (Ej. 4.8 / 5) al momento de confirmación de cita.

## 18. Alarmas Operativas (Calidad)
- **Alerta Roja:** Profesional con ICV < 50. (Sugiere suspensión inmediata).
- **Alerta Naranja:** Profesional rechazó 3 asignaciones en el mismo turno.
- **Alerta Amarilla:** Paciente conflictivo (Múltiples cancelaciones o siempre califica con 1 estrella).
- **Bloqueo Duro:** Un usuario llega a 3 encuestas sin responder (No es alarma, es restricción operativa).

---

## 19. Diagramas Mermaid

### 19.1 Flujo de Encuestas
```mermaid
stateDiagram-v2
    [*] --> Servicio_Cerrado: Médico Finaliza
    
    Servicio_Cerrado --> Esperando_Paciente
    Servicio_Cerrado --> Esperando_Medico
    
    Esperando_Paciente --> Paciente_Evalua
    Esperando_Medico --> Medico_Evalua
    
    Paciente_Evalua --> Job_Recalculo_ICV_Medico
    Medico_Evalua --> Job_Recalculo_ICV_Paciente
    
    Job_Recalculo_ICV_Medico --> Completado
    Job_Recalculo_ICV_Paciente --> Completado
```

### 19.2 Flujo de Cálculo ICV (Asíncrono)
```mermaid
sequenceDiagram
    participant U as Usuario
    participant API as Backend
    participant Q as Worker Queue (Asíncrono)
    participant BD as Base de Datos
    
    U->>API: Enviar Encuesta
    API->>Q: Publicar Evento 'Encuesta Recibida'
    API-->>U: HTTP 200 OK (Rápido)
    
    Q->>Q: Consumir Evento
    Q->>BD: Extraer Histórico de ICV
    Q->>Q: Aplicar Fórmula y Ponderadores
    Q->>BD: UPDATE Tabla Usuarios SET ICV = Nuevo Valor
    Q->>BD: INSERT Auditoría ICV
```

### 19.3 Integración Calidad -> MCAI
```mermaid
flowchart TD
    A[Nueva Solicitud Pagada] --> B[Filtro: Especialidad y Horario]
    B --> C[Obtener candidatos válidos]
    C --> D[Ordenar candidatos por ICV Descendente]
    D --> E{¿Candidato 1 en Zona de Riesgo?}
    E -- Sí --> F[Descartar candidato]
    E -- No --> G[Notificar al Candidato 1]
```

### 19.4 Ciclo de Mejora Continua
```mermaid
flowchart LR
    A[Atención Excelente] --> B[Alta Calificación]
    B --> C[Aumento de ICV]
    C --> D[Mayor Prioridad MCAI]
    D --> E[Más Servicios Lucrativos]
    E --> A
```

---

## 20. Reglas Congeladas del Producto (Scope MVP 1.0)
El sistema de Calidad e ICV está supeditado a estas 10 reglas fundamentales de arquitectura:
1. Los pagos serán validados manualmente.
2. La consulta virtual utilizará enlaces externos.
3. Los profesionales son creados por el coordinador.
4. Los pacientes pueden registrar beneficiarios.
5. Los pacientes pueden registrar múltiples direcciones.
6. Los horarios son semanales con bloqueos.
7. Los slots se generan dinámicamente.
8. El médico debe cerrar el servicio.
9. **La calificación es obligatoria.**
10. **Máximo 3 servicios pendientes de calificación.**
