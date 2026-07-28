# Patient Experience Architecture
## Producto: VitaHome Patient 1.0

### Estado: 🟢 AUTORIZADO POR CTO

---

## 1. Filosofía de Diseño
El paciente nunca debe sentirse perdido.
En cualquier momento debe responderse visualmente:
- ¿Qué está pasando?
- ¿Quién me atenderá?
- ¿Dónde viene?
- ¿Cuánto falta?
- ¿Qué debo hacer ahora?
- ¿Qué ocurrirá después?

La aplicación debe transmitir tranquilidad. Nunca incertidumbre.

---

## 2. Dashboard del Paciente
El Dashboard es el punto de control central para el paciente.
**Información visible mínima:**
- Estado actual de la atención.
- Profesional asignado (nombre, especialidad, foto).
- Tiempo estimado de llegada / atención.
- Mapa de seguimiento (cuando aplique, por ejemplo, servicio a domicilio).
- Próximo paso a realizar.
- Acciones rápidas (Solicitar servicio, Soporte, etc.).
- Historial reciente de atenciones.
- Documentos disponibles (fórmulas, órdenes).
- Alertas importantes y notificaciones.
- Centro de ayuda y Contacto del Coordinador.

---

## 3. Journey Completo del Paciente

### 3.1. Inicio de Sesión
- **Objetivo emocional:** Seguro, rápido, confiable.
- **Objetivo funcional:** Autenticar al paciente sin fricciones.
- **Información visible:** Formulario simple, recuperación de contraseña, logo institucional.
- **Acciones principales:** Iniciar sesión.
- **Acciones secundarias:** Registrarse, recuperar contraseña.
- **Alertas / Notificaciones:** Credenciales incorrectas.
- **Estados vacíos:** N/A.
- **Estados de carga:** Spinner/indicador de "Verificando...".
- **Estados de error:** "No pudimos validar tus datos. Por favor, intenta de nuevo." (evitar lenguaje técnico).
- **Escenarios excepcionales:** Cuenta bloqueada temporalmente.

### 3.2. Dashboard
- **Objetivo emocional:** Tranquilo, en control, informado.
- **Objetivo funcional:** Proveer resumen de estado y acceso rápido a funciones.
- **Información visible:** Ver sección "Dashboard del Paciente".
- **Acciones principales:** Solicitar nuevo servicio.
- **Acciones secundarias:** Ver perfil, soporte, historial.
- **Alertas / Notificaciones:** "Tienes una atención programada en 30 minutos".
- **Estados vacíos:** "Aún no has solicitado servicios con nosotros." con botón de llamada a la acción grande.
- **Estados de carga:** Skeleton loading de tarjetas de estado.
- **Estados de error:** "No pudimos cargar tu información reciente. Reintentar."
- **Escenarios excepcionales:** Interrupción de servicio de red.

### 3.3. Solicitud
- **Objetivo emocional:** Acompañado, comprendido, sin presión.
- **Objetivo funcional:** Recopilar necesidad médica y ubicación.
- **Información visible:** Pasos de solicitud, formulario de síntomas, selección de dirección/paciente.
- **Acciones principales:** Confirmar solicitud.
- **Acciones secundarias:** Cancelar, regresar.
- **Alertas / Notificaciones:** Validación de cobertura en la zona.
- **Estados vacíos:** N/A.
- **Estados de carga:** Buscando disponibilidad en tu zona...
- **Estados de error:** Faltan datos requeridos.
- **Escenarios excepcionales:** Alta demanda (tiempo de espera prolongado advertido).

### 3.4. Confirmación
- **Objetivo emocional:** Aliviado, seguro de que su problema está siendo atendido.
- **Objetivo funcional:** Proveer certeza de que la solicitud fue recibida y está en proceso.
- **Información visible:** Número de solicitud, resumen, mensaje de confirmación.
- **Acciones principales:** Ir al seguimiento.
- **Acciones secundarias:** Cancelar solicitud (ventana de tiempo corta).
- **Alertas / Notificaciones:** SMS/Push de confirmación.
- **Estados vacíos:** N/A.
- **Estados de carga:** N/A.
- **Estados de error:** N/A.
- **Escenarios excepcionales:** Rechazo automático por falta de cobertura.

### 3.5. Espera (Buscando Profesional)
- **Objetivo emocional:** Paciente, informado.
- **Objetivo funcional:** Mostrar que el sistema está trabajando para él.
- **Información visible:** Animación de búsqueda, tiempo promedio de asignación.
- **Acciones principales:** Mantener en pantalla (no requiere acción).
- **Acciones secundarias:** Contactar soporte.
- **Alertas / Notificaciones:** N/A.
- **Estados vacíos:** N/A.
- **Estados de carga:** Estado continuo de carga "Buscando al mejor profesional para ti...".
- **Estados de error:** "Estamos tardando más de lo normal."
- **Escenarios excepcionales:** No hay profesionales disponibles (ofrecer reprogramar o teleconsulta).

### 3.6. Profesional Asignado
- **Objetivo emocional:** Confiado, en buenas manos.
- **Objetivo funcional:** Presentar al profesional.
- **Información visible:** Foto profesional, nombre, especialidad, calificación, tiempo estimado inicial.
- **Acciones principales:** Ver detalle del profesional.
- **Acciones secundarias:** Prepararse para la visita (instrucciones).
- **Alertas / Notificaciones:** "Tu profesional ha sido asignado." (Push/SMS).
- **Estados vacíos:** N/A.
- **Estados de carga:** N/A.
- **Estados de error:** N/A.
- **Escenarios excepcionales:** Reasignación de profesional por fuerza mayor.

### 3.7. Profesional en Camino
- **Objetivo emocional:** Expectante, preparado.
- **Objetivo funcional:** Mostrar progreso y reducir ansiedad de llegada.
- **Información visible:** Mapa en tiempo real, ETA (tiempo estimado de llegada), vehículo/placas (si aplica).
- **Acciones principales:** N/A.
- **Acciones secundarias:** Contactar coordinador si hay problemas.
- **Alertas / Notificaciones:** "Tu profesional está a 5 minutos."
- **Estados vacíos:** N/A.
- **Estados de carga:** Conectando con GPS...
- **Estados de error:** Señal de GPS perdida temporalmente.
- **Escenarios excepcionales:** Tráfico pesado reportado (ETA actualizado).

### 3.8. Llegada
- **Objetivo emocional:** Listo, hospitalario.
- **Objetivo funcional:** Notificar presencia del profesional en el lugar.
- **Información visible:** Botón/Estado "El profesional ha llegado".
- **Acciones principales:** Abrir puerta / Recibir.
- **Acciones secundarias:** N/A.
- **Alertas / Notificaciones:** "El profesional está en la puerta."
- **Estados vacíos:** N/A.
- **Estados de carga:** N/A.
- **Estados de error:** N/A.
- **Escenarios excepcionales:** Paciente no responde en domicilio.

### 3.9. Atención
- **Objetivo emocional:** Cuidado, respetado.
- **Objetivo funcional:** Indicar que la consulta está en curso y registrar duración.
- **Información visible:** Estado "Consulta en curso", cronómetro suave (no intrusivo).
- **Acciones principales:** N/A.
- **Acciones secundarias:** N/A.
- **Alertas / Notificaciones:** N/A.
- **Estados vacíos:** N/A.
- **Estados de carga:** N/A.
- **Estados de error:** N/A.
- **Escenarios excepcionales:** Emergencia mayor detectada (requiere traslado).

### 3.10. Historia Clínica (Finalización por Médico)
- **Objetivo emocional:** Satisfecho, bien atendido.
- **Objetivo funcional:** Proveer resumen médico al paciente una vez termine el profesional.
- **Información visible:** Resumen del diagnóstico, recomendaciones generales.
- **Acciones principales:** Descargar PDF.
- **Acciones secundarias:** Compartir.
- **Alertas / Notificaciones:** "Tu resumen clínico ya está disponible."
- **Estados vacíos:** "El profesional está terminando de redactar tus notas."
- **Estados de carga:** Generando documento...
- **Estados de error:** "No pudimos generar el PDF, inténtalo en un momento."
- **Escenarios excepcionales:** Modificación de historia por adenda posterior.

### 3.11. Fórmulas Médicas
- **Objetivo emocional:** Claro, orientado.
- **Objetivo funcional:** Entregar receta clara y fácil de leer.
- **Información visible:** Medicamentos, dosis, frecuencia, duración.
- **Acciones principales:** Descargar receta oficial (PDF).
- **Acciones secundarias:** Enviar a farmacia aliada (si aplica).
- **Alertas / Notificaciones:** N/A.
- **Estados vacíos:** "No se recetaron medicamentos en esta consulta."
- **Estados de carga:** N/A.
- **Estados de error:** N/A.
- **Escenarios excepcionales:** Medicamento requiere autorización especial.

### 3.12. Órdenes
- **Objetivo emocional:** Guiado hacia su recuperación.
- **Objetivo funcional:** Entregar órdenes de exámenes o procedimientos.
- **Información visible:** Tipo de examen, indicaciones de preparación.
- **Acciones principales:** Descargar orden.
- **Acciones secundarias:** Agendar examen (si el sistema lo permite).
- **Alertas / Notificaciones:** N/A.
- **Estados vacíos:** "No se generaron órdenes adicionales."
- **Estados de carga:** N/A.
- **Estados de error:** N/A.
- **Escenarios excepcionales:** N/A.

### 3.13. Encuesta
- **Objetivo emocional:** Escuchado, valorado.
- **Objetivo funcional:** Recolectar feedback de la experiencia.
- **Información visible:** Sistema de 1 a 5 estrellas, caja de comentarios breve.
- **Acciones principales:** Enviar calificación.
- **Acciones secundarias:** Omitir (saltar).
- **Alertas / Notificaciones:** "Por favor, cuéntanos cómo te fue."
- **Estados vacíos:** N/A.
- **Estados de carga:** Enviando...
- **Estados de error:** "Hubo un problema al guardar tu respuesta."
- **Escenarios excepcionales:** Calificación de 1 o 2 estrellas despliega opción de contacto urgente con coordinación.

### 3.14. Seguimiento
- **Objetivo emocional:** Acompañado a largo plazo.
- **Objetivo funcional:** Validar adherencia al tratamiento y mejora de salud.
- **Información visible:** Preguntas automáticas ("¿Cómo te sientes hoy?").
- **Acciones principales:** Responder rápido (Mejor, Igual, Peor).
- **Acciones secundarias:** Solicitar llamada médica.
- **Alertas / Notificaciones:** Push al día siguiente de la atención.
- **Estados vacíos:** N/A.
- **Estados de carga:** N/A.
- **Estados de error:** N/A.
- **Escenarios excepcionales:** Paciente reporta empeoramiento (alerta a central).

### 3.15. Cierre
- **Objetivo emocional:** Sano, cerrado, tranquilo.
- **Objetivo funcional:** Dar por terminado el episodio clínico actual.
- **Información visible:** Estado "Completado" en historial.
- **Acciones principales:** Volver al inicio.
- **Acciones secundarias:** Revisar historial.
- **Alertas / Notificaciones:** N/A.
- **Estados vacíos:** N/A.
- **Estados de carga:** N/A.
- **Estados de error:** N/A.
- **Escenarios excepcionales:** N/A.

---

## 4. Arquitectura Visual
- **Jerarquía visual:** 
  1. Estado Actual (Lo más grande y destacado).
  2. Próxima Acción o Profesional Asignado.
  3. Historial o Documentos.
- **Niveles de información:** Solo mostrar lo necesario para el momento. Ocultar detalles secundarios tras clics ("Saber más").
- **Prioridad de lectura:** De arriba hacia abajo (Z-pattern), destacando alertas en la parte superior.
- **Componentes principales:** 
  - **Tarjetas:** Para separar atenciones.
  - **Timeline:** Para el estado operativo paso a paso.
  - **Indicadores:** Semáforos sutiles (verde, ámbar).
  - **Badges:** Para "Nuevo documento", "Urgente".
- **Alertas y Mensajes:** Suaves, bordes redondeados, íconos claros.
- **Vacíos y Errores:** Ilustraciones amigables, nunca pantallas en blanco técnico.

---

## 5. Arquitectura Emocional
Queremos que el paciente se sienta:
- **Tranquilo:** Colores calmantes (azules, verdes, blancos), tipografía legible.
- **Acompañado:** El sistema "le habla" en primera persona ("Estamos buscando tu profesional").
- **Seguro:** Perfiles verificados, datos médicos protegidos.
- **Informado:** Siempre sabe qué paso sigue.

**Nunca:**
- Confundido (botones ambiguos).
- Ansioso (falta de actualizaciones).
- Abandonado (pantallas de error genéricas sin salida).

---

## 6. Accesibilidad
- **Adultos mayores y baja visión:**
  - Botones grandes (Touch targets mínimos de 48x48px).
  - Contraste alto (ratio mínimo WCAG AA).
  - Textos simples (evitar jerga).
  - Tipografía escalable según ajustes del SO.
  - Lenguaje humano, cercano y claro.

---

## 7. Comunicación
- **Tono Oficial:** Empático, profesional pero cálido, afirmativo y humano.
- **Evitar lenguaje técnico / Ejemplos:**
  - *Correcto:* "No hemos encontrado un profesional en este momento."
  - *Incorrecto:* "Error de asignación 404."
  - *Correcto:* "Tus datos médicos han sido guardados."
  - *Incorrecto:* "Database commit successful."

---

## 8. Notificaciones
- **Push:** Para eventos en tiempo real críticos (Llegada, Asignación, ETA).
- **SMS:** Respaldo para llegada o si el paciente está offline.
- **Correo:** Para envíos formales (Facturas, Historia Clínica, Fórmulas PDF).
- **WhatsApp (Futuro):** Seguimiento interactivo, recordatorios, soporte directo.

---

## 9. Estados del Servicio (Operativo)
- **Pendiente:** "Estamos procesando tu solicitud." (Animación de progreso).
- **Asignada:** "Ya tienes un profesional para tu atención." (Muestra ficha).
- **Profesional en camino:** "Tu profesional está en camino." (Muestra ETA/Mapa).
- **Llegó:** "El profesional ha llegado a tu domicilio." (Alerta destacada).
- **Atención iniciada:** "Tu consulta ha comenzado." (Estado calmado).
- **Historia completada:** "Tus documentos están listos." (Muestra botones de descarga).
- **Encuesta pendiente:** "¿Cómo estuvo tu atención?" (Formulario rápido).
- **Finalizada:** "Atención completada con éxito." (Pasa al historial).
