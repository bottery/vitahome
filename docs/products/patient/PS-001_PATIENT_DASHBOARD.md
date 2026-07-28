# PS-001: Patient Dashboard

## 1. Objetivo del Dashboard

**¿Qué problema resuelve?**
Centraliza y organiza la información de las atenciones de salud domiciliaria del paciente, eliminando la incertidumbre y la necesidad de consultar múltiples canales de comunicación (WhatsApp, llamadas) para conocer el estado de su servicio.

**¿Por qué existe?**
Para otorgar autonomía, transparencia y control al paciente (o a su familiar/cuidador) sobre los servicios de salud solicitados, desde la creación de la solicitud hasta el cierre del caso y el seguimiento posterior.

**¿Qué valor entrega al paciente?**
*   Visibilidad en tiempo real del estado de sus atenciones.
*   Acceso rápido a su historial y documentos médicos (historias clínicas, recetas, indicaciones).
*   Comunicación directa y estructurada con su equipo de cuidado.
*   Reducción de la ansiedad al conocer con certeza quién lo atenderá y cuándo llegará.

---

## 2. Usuarios

*   **Paciente nuevo:** Ingresa por primera vez, sin historial. Necesita orientación clara sobre cómo solicitar un servicio y generar confianza en la plataforma.
*   **Paciente recurrente:** Conoce la plataforma, busca agendar rápidamente un nuevo servicio o revisar información de su historial pasado.
*   **Paciente con atención activa:** Su principal interés es el estado actual de su servicio en curso (ETA del profesional, validaciones pendientes).
*   **Paciente sin atenciones:** No tiene servicios activos ni pasados. Requiere un Call to Action (CTA) prominente para iniciar su primera atención.
*   **Paciente con seguimiento:** Tiene un plan de cuidado continuo o agendamientos futuros ya establecidos.
*   **Paciente con varias solicitudes:** Maneja múltiples atenciones en paralelo (ej. laboratorio en la mañana y médico general en la tarde). Necesita diferenciar claramente los estados e indicaciones de cada una.

---

## 3. Casos de Uso

*   **Verificar estado de atención en curso:** El paciente entra para confirmar si su solicitud fue aprobada, si el profesional ya fue asignado, si está en camino o cuánto falta para que llegue.
*   **Revisar historial clínico:** El paciente busca indicaciones médicas, recetas, certificados o resultados de exámenes de una atención ya finalizada.
*   **Solicitar un nuevo servicio:** El paciente utiliza un acceso rápido para iniciar el flujo de solicitud de una nueva atención.
*   **Responder encuesta de satisfacción:** Tras finalizar una atención, el paciente evalúa el servicio recibido y al profesional.
*   **Contactar soporte/coordinador:** Ante una duda, emergencia o problema con el servicio, el paciente busca el canal de comunicación oficial.
*   **Gestionar pagos:** El paciente verifica si tiene saldos pendientes de pago, realiza abonos o confirma que su pago fue procesado correctamente para destrabar una atención.

---

## 4. Componentes

*   **Header:** Saludo personalizado, acceso al perfil de usuario, campanita de notificaciones y menú principal de navegación.
*   **Estado actual (Hero Section):** Tarjeta principal que destaca la atención activa más importante o inminente, mostrando su estado en tiempo real con gran claridad.
*   **Timeline:** Barra de progreso visual que indica en qué paso del proceso se encuentra la atención activa (Solicitud -> Validación -> Asignado -> En camino -> En atención -> Finalizado).
*   **Profesional asignado:** Tarjeta informativa con la foto, nombre, especialidad, número de colegiatura y calificación del profesional que realizará la atención activa.
*   **Próximo paso:** Indicación clara y accionable de la tarea requerida por parte del paciente (ej. "Realizar pago del copago", "Completar triage inicial").
*   **Acciones rápidas:** Botones de acceso directo a las funciones más usadas (ej. "Nueva Solicitud", "Agendar Cita").
*   **Historial:** Lista resumida de las atenciones pasadas más recientes, ordenadas cronológicamente, con enlaces a los detalles completos.
*   **Documentos:** Repositorio de fácil acceso organizado por categorías para recetas, historias clínicas, órdenes de laboratorio y certificados.
*   **Mensajes / Chat:** Módulo de comunicación asíncrona o en tiempo real con el profesional asignado o con el equipo de coordinación de VitaHome.
*   **Centro de ayuda:** Sección de preguntas frecuentes (FAQ), guías de uso de la plataforma e información sobre políticas.
*   **Contacto del coordinador:** Botón de emergencia o de asistencia directa para contactar a Operaciones y escalar problemas urgentes.
*   **Encuesta:** Módulo altamente visible que aparece cuando hay una evaluación pendiente de una atención recién finalizada.
*   **Alertas / Notificaciones (Banners):** Mensajes contextuales y priorizados para informar sobre cambios importantes (retrasos, cancelaciones, recordatorios de ayuno).

---

## 5. Prioridad Visual

La información debe estructurarse de arriba hacia abajo (o de mayor a menor peso visual) según su urgencia y relevancia para el paciente en el momento de abrir la aplicación:

1.  **Alertas críticas y Próximo Paso (Urgent):** Lo primero que debe ver es si hay una emergencia, un retraso significativo, o si se requiere una acción obligatoria suya (pago, encuesta bloqueante) para continuar.
2.  **Estado Actual y Timeline (High):** Si tiene una atención en curso, esta es la razón principal por la que abrió el Dashboard. Debe dominar la pantalla central.
3.  **Profesional Asignado (High):** Vinculado al estado actual, genera tranquilidad y confianza saber quién es la persona que se dirige a su domicilio.
4.  **Acciones Rápidas (Medium):** Facilitar la creación de nuevas solicitudes si no hay atenciones activas, o como acción secundaria si ya hay una en curso.
5.  **Historial y Documentos (Medium-Low):** Información de consulta, importante pero no urgente en la mayoría de los casos.
6.  **Mensajes, Centro de Ayuda y Contacto (Low):** Elementos de soporte y comunicación siempre disponibles (generalmente en la periferia o menú), secundarios al flujo operativo principal.

**Justificación:** El diseño debe enfocarse en la reducción de ansiedad operativa (saber qué está pasando *ahora*) y en destrabar cuellos de botella (acciones requeridas). La información administrativa e histórica pasa a un segundo plano.

---

## 6. Estados del Dashboard

El Dashboard muta y adapta sus componentes según la fase en la que se encuentre el paciente:

*   **Sin solicitudes:** Estado vacío (Empty state). El enfoque principal recae en las "Acciones rápidas" (ej. gran botón central de "Solicitar servicio").
*   **Solicitud creada:** Muestra la confirmación de recepción y un tiempo estimado en el que Operaciones validará la solicitud.
*   **Pendiente de pago:** Alerta prioritaria (bloqueante o advertencia grave) invitando a realizar el pago o cargar comprobante para continuar el flujo.
*   **En validación:** Mensaje de tranquilidad indicando que el equipo (Operations o Enterprise) está confirmando cobertura, disponibilidad o triage clínico.
*   **Profesional asignado:** El Timeline avanza. Se muestra la tarjeta del profesional y el horario/fecha confirmados.
*   **Profesional en camino:** Estado de máxima alerta positiva. Se activa el indicador de distancia, mapa (si aplica) o ETA (Estimated Time of Arrival).
*   **Profesional llegó:** Notificación prominente indicando que el profesional está en la puerta del domicilio.
*   **Atención iniciada:** El Timeline marca "En atención". Mensaje indicando que el servicio está en progreso.
*   **Historia clínica disponible:** Alerta post-atención (generalmente acompañada de notificación push/email) indicando que los documentos médicos están listos para revisión y descarga.
*   **Encuesta pendiente:** Módulo prioritario solicitando feedback del servicio reciente. Puede condicionar el agendamiento de nuevas solicitudes en algunos flujos.
*   **Caso cerrado:** La atención pasa al "Historial". El dashboard vuelve a su estado base ("Sin solicitudes") o muestra las siguientes atenciones si el paciente está "Con seguimiento".

---

## 7. Escenarios Excepcionales

*   **Profesional canceló:** Alerta de alta prioridad. Muestra mensaje de disculpas e informa que Operaciones está reasignando automáticamente, o presenta opciones inmediatas de reagendamiento.
*   **Paciente canceló:** Confirmación visual de la cancelación de la solicitud y, si corresponde, información sobre políticas de reembolso o penalidades.
*   **Cambio de profesional:** Alerta (banner informativo) notificando el cambio por fuerza mayor, mostrando inmediatamente los datos del nuevo profesional asignado.
*   **Retraso:** Notificación integrada en el Timeline o banner informando una demora. Debe incluir el nuevo tiempo estimado de llegada (ETA) y la opción rápida de contactar a coordinación.
*   **Emergencia:** Si el proceso de triage previo a la atención detecta urgencia vital que el servicio a domicilio de VitaHome no debe cubrir, se muestra una alerta roja crítica indicando llamar inmediatamente a los servicios de emergencia locales.
*   **Seguimiento requerido:** Recordatorios proactivos (banners o tareas en "Próximo paso") para agendar citas de control, repetición de exámenes o toma de medicamentos.
*   **Reagendamiento:** Interfaz específica activada desde una alerta para que el paciente proponga o acepte nuevas fechas/horarios para un servicio que tuvo que ser modificado por cualquiera de las partes.

---

## 8. Reglas de Negocio

**Qué puede hacer el paciente:**
*   Crear nuevas solicitudes de servicio.
*   Visualizar el estado en tiempo real y el Timeline de sus atenciones activas.
*   Cancelar solicitudes (sujeto a políticas de tiempo y cancelación).
*   Ver la ETA o estado de trayecto del profesional asignado.
*   Acceder, visualizar y descargar su historia clínica, recetas y resultados.
*   Calificar el servicio y al profesional (Encuesta).
*   Realizar pagos de atenciones o copagos.
*   Actualizar su perfil, datos de contacto y direcciones frecuentes.

**Qué NO puede hacer el paciente:**
*   Modificar una historia clínica, receta o certificado médico emitido.
*   Cambiar directamente al profesional asignado de manera unilateral desde la app (debe solicitarlo vía coordinación/soporte).
*   Eliminar registros del historial de atenciones pasadas (son registros legales y auditables).
*   Visualizar datos de contacto personales (teléfono, email privado) del profesional. Toda comunicación debe estar mediada por la plataforma (Chat/Mensajes).

**Cuándo interviene el coordinador (Operations):**
*   Cuando el sistema detecta retrasos significativos que superan el umbral de tolerancia.
*   Si el paciente rechaza a un profesional asignado o solicita un cambio expreso.
*   En casos de incidencias con pasarelas de pago, reembolsos o validaciones de seguro (Enterprise).
*   Ante cancelaciones de última hora (por parte del paciente o del profesional).
*   Cuando el paciente reporta una queja grave o calificación muy baja en la encuesta de satisfacción.
*   Cuando se activa un protocolo de "Emergencia" o triage de riesgo alto.

---

## 9. Integraciones Necesarias

*   **VitaHome Professional:** El dashboard depende de este módulo para obtener en tiempo real el estado del profesional, su ubicación/ETA, y las marcas de tiempo de "llegada", "inicio de atención" y "fin de atención".
*   **VitaHome Operations:** Esencial para alimentar el Dashboard con actualizaciones de estado durante el flujo de "validación", "triage", "asignación" y para habilitar el canal de comunicación (chat/soporte) entre paciente y coordinador.
*   **VitaHome Enterprise:** Requerido si el paciente pertenece a un plan corporativo o aseguradora. Se integra para validar coberturas en tiempo real, calcular copagos a mostrar al paciente y, eventualmente, aplicar branding/white-labeling en la interfaz.
*   **VitaHome Network:** Necesario a futuro para listar servicios de terceros disponibles, gestionar agendamientos en centros médicos aliados e integrar resultados externos al historial del paciente.

---

## 10. Criterios de Éxito

¿Cómo sabremos que este Dashboard cumple su objetivo?

**Métricas Funcionales:**
*   **Reducción de carga operativa:** Disminución en un X% de las llamadas o mensajes entrantes a WhatsApp/Atención al Cliente con consultas tipo "¿Estado de mi servicio?" o "¿A qué hora llega el profesional?".
*   **Tasa de autogestión:** >80% de las nuevas solicitudes y agendamientos se completan íntegramente vía Dashboard sin asistencia manual de un coordinador.
*   **Performance:** Tiempo de carga del Dashboard < 2 segundos (crucial dado que el usuario puede estar en situaciones de estrés, dolor o mala conexión).

**Métricas de Experiencia (UX):**
*   **Satisfacción del usuario:** System Usability Scale (SUS) superior a 85 en pruebas con usuarios.
*   **Tasa de respuesta (Feedback):** Tasa de completitud de encuestas de satisfacción > 60% impulsada por su alta prioridad visual en el Dashboard.
*   **Feedback Cualitativo:** Comentarios positivos recurrentes sobre la "tranquilidad", "transparencia" y "facilidad de uso" durante las entrevistas post-lanzamiento.

---

*Fin del documento PS-001*
