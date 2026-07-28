# STORYBOARD OPERATIVO PS-001: Dashboard del Paciente

## 1. Perfil del Paciente Ficticio

*   **Nombre:** Carlos Mendoza
*   **Edad:** 35 años
*   **Contexto:** Trabaja de forma remota, vive solo en un departamento en la ciudad.
*   **Necesidad médica:** Presenta fiebre alta (39°C), escalofríos y un dolor de garganta muy intenso que comenzó en la madrugada. Sospecha de faringitis aguda. Se siente físicamente exhausto, sin energía ni siquiera para vestirse y conducir a la clínica más cercana.
*   **Acompañante:** Ninguno. Está solo en casa, lo cual eleva su nivel de vulnerabilidad, ansiedad e incertidumbre ante la enfermedad.

---

## 2. Narrativa Cronológica (Flujo Ideal)

### Escena 1: Ingreso a VitaHome
*   **Objetivo del paciente:** Encontrar ayuda médica urgente y confiable sin tener que salir de su casa.
*   **Estado emocional:** Ansioso, con dolor físico, cansado.
*   **Qué espera encontrar:** Una plataforma intuitiva, rápida y que le ofrezca una solución inmediata sin burocracia.
*   **Qué visualiza:** El Dashboard en estado base ("Sin solicitudes"). Interfaz limpia, serena. Un botón principal muy claro: "Solicitar Médico a Domicilio".
*   **Qué acción realiza:** Abre la app y presiona el botón principal.
*   **Qué hace el sistema:** Carga instantáneamente el flujo de nueva solicitud.
*   **Qué hace el Coordinador:** (Pasivo, aún no interviene).
*   **Qué hace el Profesional:** (Pasivo, aún no interviene).
*   **Mensajes / Notificaciones:** Banner de bienvenida: "Hola Carlos, estamos aquí para cuidarte. ¿Qué servicio necesitas hoy?"
*   **Qué sucede si algo falla:** El internet del departamento de Carlos tiene una interrupción momentánea y la pantalla no carga.
*   **Cómo recuperamos la confianza:** La app detecta el corte, guarda los datos locales y muestra un estado offline amigable: "Parece que perdimos conexión, pero estamos guardando tu progreso. Reintentando..." Al volver, recobra la sesión sin pérdida de datos.

### Escena 2: Solicitud
*   **Objetivo del paciente:** Comunicar sus síntomas y dirección lo más rápido posible.
*   **Estado emocional:** Impaciente. El esfuerzo de usar el teléfono le resulta pesado.
*   **Qué espera encontrar:** Formularios cortos, datos autocompletados (dirección, tarjeta).
*   **Qué visualiza:** Selector de síntomas simplificado, su dirección (Depto 402) preseleccionada y el medio de pago por defecto.
*   **Qué acción realiza:** Elige "Fiebre y dolor de garganta", confirma los datos y toca "Confirmar Solicitud".
*   **Qué hace el sistema:** Cambia el estado del Dashboard. Se activa el Timeline en el primer paso: "Solicitud Creada".
*   **Qué hace el Coordinador:** Recibe la alerta de solicitud en la consola de Triage de Operations.
*   **Mensajes / Notificaciones:** Notificación push inmediata: "Hemos recibido tu solicitud. Nuestro equipo médico la está validando. Tiempo estimado de respuesta: 5 minutos."
*   **Qué sucede si algo falla:** La tarjeta de crédito de Carlos es rechazada por el banco.
*   **Cómo recuperamos la confianza:** Alerta clara, calmada y no bloqueante totalmente: "Hubo un pequeño problema con tu pago, pero no te preocupes, tu atención sigue en pie. Por favor, intenta con otra tarjeta mientras validamos tus síntomas."

### Escena 3: Validación
*   **Objetivo del paciente:** Saber con certeza si su caso fue aceptado y cuándo será atendido.
*   **Estado emocional:** A la expectativa. Se recuesta a esperar mirando el celular.
*   **Qué espera encontrar:** Transparencia de que del otro lado hay humanos gestionando su caso.
*   **Qué visualiza:** El Timeline en estado "En Validación", con una leve animación de "procesando".
*   **Qué acción realiza:** Observar el Dashboard.
*   **Qué hace el sistema:** Mantiene el socket en tiempo real esperando la asignación.
*   **Qué hace el Coordinador:** Analiza el triage, confirma que es una urgencia de baja complejidad (apta para domicilio) y emite la alerta a la red de profesionales cercanos.
*   **Mensajes / Notificaciones:** En el Dashboard: "Buscando al profesional ideal cerca de tu zona..."
*   **Qué sucede si algo falla:** La demanda está altísima y no hay médicos disponibles en el estándar de tiempo.
*   **Cómo recuperamos la confianza:** El Coordinador asume el control e inicia un Chat directo (o llamada): "Carlos, soy Ana, tu coordinadora. Tenemos alta demanda en tu zona. El médico tardará 2 horas. ¿Deseas esperarlo o prefieres que te conecte ahora mismo con un médico por videollamada para empezar el tratamiento?"

### Escena 4: Asignación
*   **Objetivo del paciente:** Saber quién es la persona que entrará a su casa.
*   **Estado emocional:** Aliviado. La incertidumbre desaparece; el servicio es real.
*   **Qué espera encontrar:** Credenciales, foto y nombre del médico, además de la hora estimada de llegada.
*   **Qué visualiza:** El Timeline avanza a "Profesional Asignado". Aparece una tarjeta con la foto del Dr. Roberto Gómez, Médico General, colegiatura, calificación (4.9 estrellas) y la hora confirmada.
*   **Qué acción realiza:** Lee el perfil del doctor.
*   **Qué hace el sistema:** Vincula la atención al Dr. Gómez y prepara el módulo de geolocalización.
*   **Qué hace el Profesional:** Acepta el servicio en su app, revisa los síntomas de Carlos y se dirige a su vehículo.
*   **Mensajes / Notificaciones:** Push: "¡Tu médico ha sido asignado! El Dr. Roberto Gómez te atenderá hoy a las 14:30 hrs."
*   **Qué sucede si algo falla:** Carlos se da cuenta de que puso la dirección de su oficina, no su departamento.
*   **Cómo recuperamos la confianza:** Usa el botón de "Contacto Rápido" en el Dashboard. El Coordinador atiende, actualiza la dirección sin penalización y ajusta la ruta del Dr. Gómez.

### Escena 5: Desplazamiento
*   **Objetivo del paciente:** Estar preparado para recibir al doctor sin largas esperas en la puerta.
*   **Estado emocional:** Tranquilo, enfocado en descansar hasta que toquen el timbre.
*   **Qué espera encontrar:** Seguimiento en tiempo real (tipo Uber) para no tener que adivinar si el doctor está cerca.
*   **Qué visualiza:** El Timeline pasa a "En camino". Se activa un mini-mapa en el Dashboard mostrando el avance del doctor y un ETA dinámico ("Llega en 12 minutos").
*   **Qué acción realiza:** Cuando el ETA marca 2 minutos, Carlos se levanta lentamente y destraba la puerta.
*   **Qué hace el sistema:** Consume la geolocalización del dispositivo del profesional y actualiza el Dashboard del paciente continuamente.
*   **Mensajes / Notificaciones:** Alerta cuando está cerca: "El Dr. Gómez está a 5 minutos. Por favor, prepárate para recibirlo."
*   **Qué sucede si algo falla:** El doctor se encuentra con un bloqueo vehicular imprevisto.
*   **Cómo recuperamos la confianza:** El sistema detecta que la velocidad bajó a cero por varios minutos. El Timeline se vuelve amarillo ("Retraso por tráfico"). Mensaje: "Tu médico encontró tráfico denso. El nuevo tiempo estimado es 14:50. Gracias por tu paciencia."

### Escena 6: Llegada
*   **Objetivo del paciente:** Dar acceso al médico de forma segura.
*   **Estado emocional:** Seguro de que la ayuda ha llegado.
*   **Qué visualiza:** La pantalla del Dashboard destaca el estado: "El profesional ha llegado a tu domicilio".
*   **Qué acción realiza:** Abre la puerta al doctor.
*   **Qué hace el Profesional:** Marca el botón "He llegado" en su aplicación de VitaHome Professional.
*   **Mensajes / Notificaciones:** Vibración y notificación sonora: "El Dr. Gómez está en tu puerta."
*   **Qué sucede si algo falla:** El doctor está en la torre equivocada del complejo de departamentos.
*   **Cómo recuperamos la confianza:** El doctor usa el chat seguro de la app. Carlos recibe el mensaje en su Dashboard: "Carlos, estoy en conserjería pero indican que tu torre es la B, ¿es correcto?".

### Escena 7: Atención
*   **Objetivo del paciente:** Ser revisado, recibir un diagnóstico y un plan de tratamiento.
*   **Estado emocional:** Vulnerable, pero contenido y cuidado.
*   **Qué visualiza:** El Timeline muestra "Atención iniciada". Carlos ya no mira el celular, su atención está en la consulta presencial.
*   **Qué hace el Profesional:** Inicia la consulta desde su app, examina a Carlos, diagnostica faringitis bacteriana y explica el tratamiento.
*   **Qué hace el sistema:** Registra la hora de inicio y fin, calculando la duración del servicio.
*   **Mensajes / Notificaciones:** La app entra en modo "silencioso" para no interrumpir el sagrado momento de la relación médico-paciente.
*   **Qué sucede si algo falla:** El doctor determina que debe inyectar a Carlos, pero Carlos es alérgico al medicamento base propuesto.
*   **Cómo recuperamos la confianza:** El doctor, mediante su app, consulta de inmediato el protocolo de alergias. Todo ocurre de forma transparente para Carlos, quien percibe profesionalismo y control.

### Escena 8: Historia Clínica y Documentos
*   **Objetivo del paciente:** Obtener la receta para iniciar su tratamiento cuanto antes.
*   **Estado emocional:** Optimista y empoderado, ya sabe qué hacer para curarse.
*   **Qué espera encontrar:** Los documentos digitales listos inmediatamente después de que el doctor se va.
*   **Qué visualiza:** El Timeline se completa ("Caso Cerrado"). En el menú inferior, la pestaña "Documentos" brilla con una notificación.
*   **Qué acción realiza:** Abre la pestaña, descarga su receta médica en PDF y se la envía a la farmacia de su barrio.
*   **Qué hace el Profesional:** Completa las notas clínicas (SOAP) y genera la receta electrónica desde su vehículo antes de partir a su siguiente paciente.
*   **Mensajes / Notificaciones:** Push: "Tu atención ha finalizado. Tu historia clínica y receta ya están en tu Dashboard."
*   **Qué sucede si algo falla:** La farmacia indica que el RUT/DNI en la receta está incompleto.
*   **Cómo recuperamos la confianza:** Carlos usa el botón "Ayuda con mi documento". El Coordinador lo atiende, contacta al doctor (quien lo corrige en 1 minuto) y la nueva receta reemplaza a la anterior en el Dashboard con la etiqueta "Versión Corregida".

### Escena 9: Encuesta
*   **Objetivo del paciente:** Dejar constancia del buen servicio recibido.
*   **Estado emocional:** Agradecido.
*   **Qué visualiza:** Una tarjeta flotante amigable en la parte superior del Dashboard: "¿Cómo calificarías la atención del Dr. Gómez?".
*   **Qué acción realiza:** Presiona 5 estrellas y escribe: "Muy amable, me hizo sentir muy tranquilo."
*   **Qué hace el sistema:** Guarda la calificación y actualiza los KPIs del doctor.
*   **Qué sucede si algo falla:** Carlos se siente tan mal que se queda dormido apenas se va el doctor, ignorando la app.
*   **Cómo recuperamos la confianza:** No hay presión. La tarjeta permanece allí discretamente para cuando Carlos vuelva a abrir la app horas o días después.

### Escena 10: Seguimiento
*   **Objetivo del paciente:** Sentir que la clínica sigue cuidándolo, incluso días después de la visita.
*   **Estado emocional:** En franca recuperación.
*   **Qué visualiza:** Al tercer día, el Dashboard (que estaba vacío) muestra una tarjeta de seguimiento: "Hola Carlos, ¿cómo sigue tu garganta hoy?".
*   **Qué acción realiza:** Toca "Me siento mucho mejor".
*   **Qué hace el sistema:** Registra el outcome positivo del paciente y da por finalizado el ciclo médico.
*   **Qué hace el Coordinador:** (Pasivo, supervisa métricas de éxito).
*   **Mensajes / Notificaciones:** "¡Qué buena noticia! Recuerda completar tus días de antibiótico."
*   **Qué sucede si algo falla:** Carlos reporta "Sigo con fiebre alta".
*   **Cómo recuperamos la confianza:** El sistema lanza alerta crítica en Operations. Un médico coordinador llama a Carlos inmediatamente para agendar una reevaluación prioritaria sin fricción. Carlos nunca se siente abandonado.

---

## 3. Escenarios Alternos (Casos de Borde)

### Profesional Canceló (Fuerza Mayor)
*   **Contexto:** El Dr. Gómez pincha un neumático a mitad de camino.
*   **Experiencia (Qué visualiza Carlos):** Una alerta prioritaria roja: "Tu médico tuvo un imprevisto en la ruta."
*   **Acompañamiento:** Carlos no tiene que hacer nada. La misma alerta dice: "Estamos reasignando automáticamente a otro profesional. En 2 minutos te confirmaremos sus datos." El Coordinador toma el volante del caso.

### Paciente No Está / No Responde
*   **Contexto:** Carlos tomó un analgésico y cayó en sueño profundo. El doctor toca la puerta 3 veces.
*   **Experiencia:** El doctor reporta a la central.
*   **Acompañamiento:** El Coordinador llama por teléfono a Carlos insistentemente. Si Carlos despierta, el Dashboard le alerta: "El profesional está afuera esperándote". Si no hay respuesta, la atención se cancela preventivamente, pero al despertar, Carlos ve un mensaje: "Intentamos atenderte a las 14:30 pero no hubo respuesta. Agenda nuevamente aquí cuando estés disponible."

### Emergencia Durante la Espera
*   **Contexto:** Carlos empieza a sentir que no puede respirar (shock anafiláctico o agravamiento extremo).
*   **Experiencia:** Carlos presiona el botón de pánico / "Mi estado empeoró" en el Dashboard.
*   **Acompañamiento:** El sistema evalúa la alerta. Pantalla roja: "Por tu seguridad, comunícate inmediatamente con emergencias (911)". Simultáneamente, el Coordinador recibe la alarma vital y llama a Carlos mientras despacha una ambulancia de la red.

### Hospitalización Requerida post-evaluación
*   **Contexto:** Durante la visita (Escena 7), el doctor determina que Carlos necesita suero intravenoso y hospitalización por deshidratación severa.
*   **Experiencia:** El doctor solicita la derivación a urgencias. El Dashboard cambia a "Traslado Médico Requerido".
*   **Acompañamiento:** La atención domiciliaria concluye, pero la responsabilidad no. El Dashboard muestra las instrucciones de traslado y facilita la información del seguro/centro asignado para ingresar a Carlos fluidamente a la clínica aliada.

### Nueva Visita Requerida (Recurrencia)
*   **Contexto:** El doctor pide revisar la garganta de Carlos en 48 horas por riesgo de absceso.
*   **Experiencia:** Al terminar la atención, el Dashboard no vuelve al estado vacío, sino que muestra en primer plano: "Cita de control solicitada por tu médico para este Jueves".
*   **Acompañamiento:** Con un solo clic en "Agendar", Carlos elige la hora y la solicitud queda confirmada sin pasar nuevamente por todo el flujo de triage. Continuidad total del cuidado.

---

**Principio Rector Cumplido:** En ningún momento Carlos tuvo que adivinar qué pasaba. Cada fase tuvo retroalimentación visual inmediata. Ante los problemas, el sistema o el Coordinador actuaron antes de que Carlos tuviera que quejarse.

---
*Fin del Storyboard PS-001*
