# Discovery Funcional: VitaHome Patient 1.0

**Estado:** 🟢 AUTORIZADO POR CTO  
**Fase:** II — MVP Execution  
**Producto:** VitaHome Patient  

---

## 1. Visión General
Este documento traza la experiencia de usuario integral (End-to-End) del paciente dentro del ecosistema VitaHome. Su objetivo es mapear con precisión cada interacción desde la concepción de una solicitud de servicio hasta el cierre del ciclo de atención. Es la fuente de verdad funcional para el desarrollo de la aplicación orientada al usuario final.

---

## 2. Dashboard del Paciente
El "Home" o Dashboard principal es el corazón de la experiencia del paciente. Debe irradiar confianza, tranquilidad y claridad operativa.

**Información que debe estar visible en todo momento:**
- **Estado de Salud Activo:** Si hay una solicitud en curso, debe ser el elemento heroico (banner principal) mostrando el estado exacto (Ej: *Tu médico está en camino*).
- **Acceso Rápido:** Botón primario y destacado para "Solicitar Médico a Domicilio".
- **Historial Reciente:** Las últimas atenciones médicas finalizadas.
- **Notificaciones/Alertas:** Pagos pendientes, encuestas por llenar o mensajes críticos.
- **Canal de Soporte:** Acceso a contacto de urgencia (123) o soporte de coordinación.

---

## 3. Recorrido Integral del Paciente (Patient Journey)

### 3.1. Registro
- **Objetivo:** Captar al usuario en el sistema de manera segura.
- **Información visible:** Formulario de datos básicos (Nombre, Cédula, Correo, Celular).
- **Acciones permitidas:** Llenar datos, aceptar términos y condiciones, y política de privacidad.
- **Notificaciones esperadas:** Email/SMS de bienvenida y validación de cuenta.
- **Escenarios excepcionales:** Cédula ya registrada, formato de teléfono inválido.
- **Dependencias:** Ninguna.

### 3.2. Inicio de Sesión
- **Objetivo:** Autenticación segura.
- **Información visible:** Campos de credenciales (Usuario/Password) y recuperación de clave.
- **Acciones permitidas:** Ingresar, recuperar contraseña.
- **Notificaciones esperadas:** Alerta de nuevo inicio de sesión (opcional/seguridad).
- **Escenarios excepcionales:** Credenciales inválidas, cuenta bloqueada por múltiples intentos.
- **Dependencias:** Ninguna.

### 3.3. Dashboard principal
- **Objetivo:** Proveer el centro de comando del paciente.
- **Información visible:** Banner de solicitud activa, historial, atajos.
- **Acciones permitidas:** Iniciar nueva solicitud, revisar historial, editar perfil, contactar soporte.
- **Notificaciones esperadas:** Badges visuales sobre nuevas encuestas o cambios de estado.
- **Escenarios excepcionales:** Caída del backend (mostrar modo offline PWA).
- **Dependencias:** *Operations* (para mostrar estado real del negocio).

### 3.4. Solicitud de atención
- **Objetivo:** Recolectar la necesidad clínica y logística.
- **Información visible:** Selector de especialidad, síntomas principales, confirmación de dirección GPS, selector de medio de pago.
- **Acciones permitidas:** Ingresar síntomas, buscar ubicación en mapa, solicitar el servicio.
- **Notificaciones esperadas:** Ninguna en esta etapa activa.
- **Escenarios excepcionales:** Fuera de zona de cobertura, síntomas de urgencia vital (código rojo).
- **Dependencias:** *Operations* (Cobertura de red geográfica).

### 3.5. Confirmación (Pago)
- **Objetivo:** Formalizar el contrato de servicio.
- **Información visible:** Resumen de costos, método de pago seleccionado, botón para adjuntar comprobante (MVP).
- **Acciones permitidas:** Subir comprobante, cancelar solicitud temprana.
- **Notificaciones esperadas:** Confirmación de "Pago en revisión".
- **Escenarios excepcionales:** Comprobante ilegible o pago rechazado.
- **Dependencias:** *Operations* (Coordinador debe validar).

### 3.6. Espera de asignación
- **Objetivo:** Manejar la ansiedad del paciente mientras el sistema opera.
- **Información visible:** Reloj de espera, mensaje de "Buscando al profesional ideal".
- **Acciones permitidas:** Cancelar solicitud, llamar a soporte.
- **Notificaciones esperadas:** Notificación push/email al encontrar profesional.
- **Escenarios excepcionales:** Superación del SLA de asignación (demora excesiva).
- **Dependencias:** *Operations* (Coordinación), *Professional* (Pool de médicos).

### 3.7. Profesional asignado
- **Objetivo:** Informar quién prestará el servicio.
- **Información visible:** Foto del profesional, nombre, especialidad, su ICV (Índice de Confianza) y ETA estimado.
- **Acciones permitidas:** Cancelar solicitud (puede incurrir en penalidad).
- **Notificaciones esperadas:** "Tu profesional ha sido asignado".
- **Escenarios excepcionales:** El profesional rechaza de último minuto.
- **Dependencias:** *Professional* (Aceptación del médico).

### 3.8. Profesional en camino
- **Objetivo:** Dar trazabilidad al desplazamiento.
- **Información visible:** Estado "En camino", ETA actualizado.
- **Acciones permitidas:** Llamar al profesional/soporte.
- **Notificaciones esperadas:** "Tu profesional está en camino hacia tu domicilio".
- **Escenarios excepcionales:** Retraso por tráfico severo.
- **Dependencias:** *Professional* (Activación de GPS).

### 3.9. Llegada del profesional
- **Objetivo:** Confirmar el encuentro físico.
- **Información visible:** Estado "En la puerta".
- **Acciones permitidas:** Abrir la puerta, recibir al profesional.
- **Notificaciones esperadas:** Push: "Tu médico ha llegado".
- **Escenarios excepcionales:** El paciente no escucha el timbre o no está.
- **Dependencias:** *Professional* (Confirmación de llegada en la app del médico).

### 3.10. Atención en curso
- **Objetivo:** Ejecutar el acto médico.
- **Información visible:** Estado "En Atención".
- **Acciones permitidas:** Ninguna digital (la interacción es puramente física/médica).
- **Notificaciones esperadas:** Silencio digital.
- **Escenarios excepcionales:** Emergencia vital durante la consulta (traslado a urgencias).
- **Dependencias:** *Professional*.

### 3.11. Atención finalizada
- **Objetivo:** Cerrar el encuentro presencial.
- **Información visible:** Estado "Servicio Finalizado".
- **Acciones permitidas:** Ninguna hasta que el médico guarde la HC.
- **Notificaciones esperadas:** "Tu atención ha finalizado".
- **Escenarios excepcionales:** El profesional olvida cerrar la atención en su app.
- **Dependencias:** *Professional* (Cierre clínico).

### 3.12. Historia clínica disponible
- **Objetivo:** Entregar el reporte médico y formulación.
- **Información visible:** Resumen de la consulta, diagnóstico, recomendaciones y recetas médicas.
- **Acciones permitidas:** Leer, descargar PDF.
- **Notificaciones esperadas:** "Tu historia clínica y receta ya están disponibles".
- **Escenarios excepcionales:** Caída del generador de PDF.
- **Dependencias:** *Professional* (Redacción de la HC).

### 3.13. Encuesta de satisfacción
- **Objetivo:** Recolectar feedback y medir el ICV.
- **Información visible:** Sistema de estrellas (1-5) y caja de comentarios sobre el profesional.
- **Acciones permitidas:** Calificar, enviar feedback.
- **Notificaciones esperadas:** Recordatorio si no se llena en 24h.
- **Escenarios excepcionales:** Calificación de 1 estrella detona alerta a QA/Coordinador.
- **Dependencias:** *Operations* (Motor ICV).

### 3.14. Seguimiento posterior
- **Objetivo:** Asegurar la recuperación del paciente.
- **Información visible:** Mensajes de control por parte de coordinación.
- **Acciones permitidas:** Responder sobre estado de salud actual.
- **Notificaciones esperadas:** "¿Cómo sigues hoy?".
- **Escenarios excepcionales:** Paciente reporta empeoramiento (detona nueva ruta crítica).
- **Dependencias:** *Operations* (Área de fidelización / calidad).

### 3.15. Cierre del caso
- **Objetivo:** Archivo definitivo del episodio clínico.
- **Información visible:** La solicitud pasa al tab de "Historial".
- **Acciones permitidas:** Consultar historial futuro.
- **Notificaciones esperadas:** Ninguna.
- **Escenarios excepcionales:** Solicitud de copia legal de HC años después.
- **Dependencias:** Ninguna (Almacenamiento pasivo).
