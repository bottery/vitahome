# 🔍 CQTP-01: Discovery Document

**Plataforma:** Clinical Quality & Trust Platform (CQTP)
**Slice:** 01 - Evaluación de Calidad Clínica Base
**Estado:** 🟢 AUTORIZADO POR CTO

---

## 1. Objetivo Funcional
Establecer el mecanismo primario de captura de feedback. Permitir que una atención médica finalizada genere automáticamente un proceso formal, auditable y seguro para evaluar la calidad del servicio clínico y la experiencia con el profesional.

## 2. Alcance
- Generación automática de una "Encuesta Pendiente" al finalizar una atención.
- Captura de calificación estructurada (escala 1 a 5) y comentario opcional cualitativo.
- Visibilidad de la encuesta pendiente en el `Patient Dashboard` (PS-001).
- Cambio de estados de la evaluación (Pendiente, Completada, Expirada).

## 3. Exclusiones (Out of Scope)
Acorde a las directrices de la PMO, en este Slice inicial **NO** se desarrollará:
- Índice de Calidad de Vida (ICV).
- Cálculo dinámico de reputación del profesional.
- Esquemas de bonificaciones o penalizaciones salariales.
- Rankings de profesionales.
- Dashboards analíticos o reportes para Coordinadores.

## 4. Validaciones Formales (Business Rules)
- **¿Cómo inicia una encuesta?** Automáticamente cuando el Profesional marca la atención como "Finalizada" en su PWA. El backend (AtencionService) dispara un evento/llamada al servicio de calidad.
- **¿Quién puede responderla?** Única y exclusivamente el Paciente autenticado (o titular de la cuenta familiar) asociado al `paciente_id` de la atención.
- **¿Cuántas veces?** Solo una (1) vez por atención. El estado de la encuesta es inmutable una vez completada.
- **¿Cuándo expira?** Exactamente 7 días calendario (168 horas) después de su creación.
- **¿Qué sucede si nunca responde?** Transcurridos los 7 días, el estado pasa automáticamente a "Expirada". Esto no bloquea atenciones de emergencia futuras, pero el área operativa registrará la pérdida del feedback.
- **¿Qué estados existen?** `pendiente`, `completada`, `expirada`.
- **¿Cómo afecta el ciclo operativo?** Mientras esté `pendiente`, se mostrará como una alerta de "Próximo Paso" (High Priority) en el Dashboard del Paciente.

## 5. Actores
- **Paciente:** Recibe la notificación, completa y envía la calificación.
- **Sistema:** Evalúa la expiración cronológica e inactiva la encuesta tras 7 días.

## 6. Riesgos (Discovery Phase)
- **Operativos:** Baja tasa de respuesta (los pacientes ignoran la alerta). *Mitigación:* Hacer que el banner en el Dashboard sea altamente visible y condicione (con advertencia leve) agendamientos electivos futuros.
- **Fraude:** Manipulación de calificaciones por parte de profesionales que usen el dispositivo del paciente. *Mitigación:* La IP, el User-Agent y el Timestamp quedan auditados; no se permite respuesta desde la sesión del Profesional.

## 7. Criterios de Aceptación
1. Dada una atención que pasa a estado "Finalizada", el sistema crea un registro en encuestas con estado `pendiente`.
2. El Dashboard del paciente renderiza un banner prioritario si existe una encuesta pendiente.
3. El paciente puede enviar un payload con `puntuacion` (1-5) y `comentario` (string).
4. El envío cambia el estado de la encuesta a `completada` de forma irreversible.
5. Los intentos de calificar dos veces retornan excepción de negocio limpia.
6. Encuestas con más de 7 días no aceptan submissions y son ignoradas en el banner.
