# 🤖 Dominio 08 — Plataforma de Inteligencia Artificial

> **Documento de diseño — no contiene código.**
> El ecosistema de asistentes de IA de VitaHome: diez servicios especializados
> sobre **un sustrato común** (AI Core). La IA asiste, propone y organiza —
> **jamás decide**: ni clínica, ni financiera, ni operativamente. El humano
> autorizado siempre acepta, edita o rechaza.
>
> Formato canónico de la serie ([01-identidad.md](01-identidad.md)): permisos
> `dominio.accion`, eventos con contrato, fases sin ruptura.

**Estado:** Diseño aprobado; todo el dominio nace tras feature flags y requiere
proveedor de modelos contratado (API keys vía Integration Gateway 18).
**Futuros microservicios:** `ai-clinical-service`, `ai-assistant-service`
(paciente/profesional/coordinador/admin), `ai-triage-service`, `ocr-service`,
`voice-processing-service`, `predictive-analytics-service`.

---

## 1. Principios rectores

1. **Asistente, nunca sustituto**: la IA no diagnostica, no firma, no aprueba
   pagos, no asigna profesionales, no cambia estados. Produce **propuestas**.
2. **La propuesta es ciudadano de primera clase** (§3): todo output de IA se
   registra como propuesta trazable con su ciclo de aceptación humana. Nada de
   IA toca la base de datos de un dominio sin la confirmación del usuario
   autorizado — y esa confirmación se ejecuta con los permisos del humano, no
   con permisos de la IA.
3. **Un sustrato, muchos asistentes**: los diez servicios comparten AI Core
   (§2). Prohibido que cada asistente integre su proveedor por su cuenta —
   evita 10 silos, 10 facturas y 10 políticas de privacidad distintas.
4. **Multi-proveedor por diseño**: la plataforma habla con "el modelo" a través
   de una interfaz; Claude, GPT, modelos locales u otros se configuran por tarea
   sin tocar a los asistentes.
5. **Privacidad primero** (§4): dato clínico que no necesita salir, no sale;
   lo que sale, sale minimizado, con consentimiento, bajo acuerdo con el
   proveedor y con registro de qué se envió.
6. **La seguridad clínica no se delega a un LLM**: las señales de alarma vitales
   se evalúan SIEMPRE con reglas deterministas primero (§8). La IA enriquece;
   nunca es la única barrera.
7. **Transparencia**: toda respuesta de IA se presenta identificada como
   asistencia de IA, con su descargo correspondiente según el contexto.

---

## 2. AI Core — el sustrato común (la decisión estructural del dominio)

Capa interna que TODOS los asistentes consumen. Responsabilidades:

| Componente | Función |
|---|---|
| **Provider Gateway** | Interfaz única hacia los proveedores de modelos (vía Integration Gateway 18). Configuración por **tarea**: qué modelo, qué proveedor, qué parámetros. Failover entre proveedores |
| **Prompt Registry** | Plantillas de prompt versionadas y administrables (`ai.configure`): cambiar el comportamiento de un asistente = nueva versión de plantilla, auditada, con rollback |
| **Policy Guard** | Aplica las políticas de privacidad (§4) ANTES de cada llamada: minimización, seudonimización, listas de bloqueo (qué campos jamás salen), y política por proveedor |
| **Registro de interacciones** | Toda llamada queda registrada: quién, qué asistente, plantilla y versión, modelo, tokens/costo, resumen de entrada (según política), respuesta. Base de auditoría, métricas y mejora |
| **Presupuesto y límites** | Cuotas por asistente/rol/día; corte automático al agotar presupuesto; métricas de costo para el Admin |
| **Feedback loop** | Aceptada/editada/rechazada por propuesta (§3) — la materia prima para ajustar plantillas y elegir modelos |

**`ia_interacciones`** *(nueva)*: usuario, asistente, tarea, plantilla+versión,
proveedor+modelo, tokens, costo_estimado, duración, resultado (ok/error/cortado
por política), fecha. **`ia_propuestas`** *(nueva)*: ver §3.

---

## 3. El ciclo de la propuesta — patrón universal

```
Usuario autorizado solicita asistencia
   → AI Core aplica Policy Guard → llama al modelo → registra interacción
      → PROPUESTA (estado: generada) presentada al usuario, marcada como IA
         → el usuario: [Acepta] [Edita y acepta] [Rechaza]
            → si acepta: la acción se ejecuta COMO EL USUARIO, con SUS permisos,
              por el servicio del dominio dueño (04, 05, 06…) — auditada como
              "acción humana con origen propuesta_ia_id"
            → el estado final de la propuesta queda registrado (feedback loop)
```

- En lo clínico, esto materializa la regla ya fijada en 04 §9.5: la IA escribe
  en el **borrador** como texto propuesto pendiente de validación; la firma es
  humana, siempre.
- Una propuesta rechazada nunca se re-presenta idéntica de forma automática.
- Las propuestas caducan (default 24 h) si no se gestionan.

---

## 4. Política de privacidad de datos hacia proveedores

| Nivel de dato | Política |
|---|---|
| Contenido clínico (evoluciones, diagnósticos, resultados) | Solo sale si: (a) la función lo exige, (b) hay acuerdo de tratamiento con el proveedor, (c) el flag `ai.clinical_external` está activo, y (d) se aplicó **seudonimización** (sin nombre, documento, teléfono, dirección; el paciente es "paciente, 54 años, F") |
| Datos administrativos (estados, tiempos, cargas) | Salen agregados o seudonimizados; nunca listas nominales completas |
| Datos de identidad (nombres, documentos, contactos) | **Jamás** salen hacia proveedores externos — lista de bloqueo dura del Policy Guard |
| Conversaciones con asistentes | Registradas según política; el paciente es informado de que conversa con una IA y de la finalidad del registro |
| Analítica predictiva | Solo sobre datos agregados/anonimizados |

El Admin puede operar en modo `ai.local_only` (solo modelos autohospedados)
cuando la política institucional lo exija. Todo lo enviado queda referenciado en
`ia_interacciones` para responder "¿qué salió de aquí?" ante Compliance (17).

---

## 5. Los asistentes — diseño por servicio

### 5.1 AI Clinical Service (`ai-clinical-service`)

Asiste al profesional durante la consulta. **Funciones:** resumen del historial
del paciente antes de atender; organización del texto médico; estructura SOAP
propuesta; resumen de consulta; **sugerencia** de códigos CIE-10 a partir del
texto (el profesional elige del catálogo 04 — la IA nunca inserta el
diagnóstico); sugerencia de órdenes/procedimientos/medicamentos **solo según
protocolos configurados por VitaHome** (§10); detección de inconsistencias
(alergia registrada vs. medicamento propuesto — alerta, no bloqueo).
**Reglas propias:** nunca firma, nunca aprueba, todo va al borrador (04);
opera bajo `ai.clinical_external` o modo local (§4).

### 5.2 AI Patient Assistant (`ai-assistant-service`)

Chat de ayuda para el paciente: FAQ, guía de registro y solicitud, explicación
de estados de citas y pagos, explicación de sus documentos (qué es una orden,
cómo descargar su fórmula), educación en salud general, navegación.
**Barreras duras:** ante cualquier intento de obtener diagnóstico, dosis o
conducta clínica responde con el descargo y ofrece agendar cita; ante mención de
síntomas de alarma (§8 capa determinista sobre el texto) muestra el protocolo de
emergencia (línea 123) — igual que el triaje actual. No accede al contenido
clínico del paciente; sí a sus estados administrativos (citas, pagos) para
explicar "dónde va mi solicitud".

### 5.3 AI Professional Assistant

Productividad del profesional fuera de la consulta: búsqueda en SUS pacientes
activos ("¿qué pacientes tengo mañana?", "resúmeme el historial del paciente de
las 10"), preparación pre-consulta, organización de pendientes (borradores sin
firmar, órdenes sin revisar, encuestas). Opera con los permisos del profesional
(solo ve lo que él puede ver — política 04 §7); los resúmenes clínicos siguen
la política §4.

### 5.4 AI Coordinator Assistant

Copiloto operativo sobre datos del dominio 05: detecta retrasos (SLA en ámbar/
rojo), profesionales saturados vs. capacidad, cuellos de botella por franja/
ciudad, y **recomienda** reasignaciones y prioridades — cada recomendación es
una propuesta que el coordinador ejecuta con sus permisos (`appointments.assign`
etc.). Se integra con el score explicable del Dispatch D2 (05 §5): la IA explica
y sugiere; el motor calcula; el humano decide.

### 5.5 AI Administrative Assistant

Análisis para el Admin/Dirección en lenguaje natural sobre los indicadores de
15/06: tendencias, anomalías (caída de conversión de pago, pico de
cancelaciones), resúmenes ejecutivos, recomendaciones financieras marcadas como
**análisis asistido, no asesoría**. Solo datos agregados (§4).

### 5.6 AI Triage Service (`ai-triage-service`) — ver §8 (dos capas)

### 5.7 OCR Service (`ocr-service`)

Extrae texto/estructura de documentos subidos (resultados externos aportados por
el paciente, documentos profesionales, comprobantes ilegibles): clasificación
documental propuesta, extracción de campos (fechas, valores), indexación para
búsqueda. **Reglas:** el archivo original se conserva SIEMPRE (File Storage); el
texto extraído es metadato/propuesta validable, nunca reemplaza al documento;
en documentos clínicos, la clasificación la confirma un humano antes de tiparse
como adjunto clínico (04).

### 5.8 Voice Processing Service (`voice-processing-service`)

Dictado médico hacia el borrador clínico (transcripción como texto propuesto),
transcripción de teleconsultas (solo con la política de grabación de 07 §4.5 y
doble consentimiento), síntesis de voz para accesibilidad, comandos de
navegación. La transcripción hereda la política del contenido que transcribe.

### 5.9 Predictive Analytics Engine (`predictive-analytics-service`)

Modelos sobre histórico agregado: demanda por ciudad/especialidad/franja,
proyección de carga (¿cuántos profesionales necesito el martes?), riesgo de
cancelación/no-show por patrón, tendencias financieras y clínicas agregadas.
Alimenta dashboards de 15 y al Coordinator/Admin Assistant. **Nunca ejecuta
decisiones**: informa a quien decide.

### 5.10 Medical Recommendation Engine

Motor de reglas + protocolos institucionales (§10) que respalda las sugerencias
clínicas del 5.1. Separado a propósito: las recomendaciones nacen de protocolos
versionados de VitaHome, no del conocimiento libre del modelo.

---

## 6. Permisos del dominio (notación del dominio 01)

| Permiso | Descripción |
|---|---|
| `ai.use_patient_assistant` | Chat del paciente (implícito en rol Paciente con flag activo) |
| `ai.use_clinical` | Asistencia clínica en consulta (Profesional) |
| `ai.use_professional_assistant` | Copiloto del profesional |
| `ai.use_coordinator_assistant` | Copiloto operativo (Coordinador) |
| `ai.use_admin_assistant` | Análisis estratégico (Admin) |
| `ai.use_ocr` / `ai.use_voice` | Por rol según función |
| `ai.view_own_interactions` | Ver mis conversaciones/propuestas |
| `ai.view_metrics` | Métricas de uso/costo/aceptación (Admin) |
| `ai.configure` | Plantillas, tareas→modelos, presupuestos — **crítico** |
| `ai.configure_providers` | Proveedores y API keys — **crítico** (Superadmin) |
| `ai.manage_protocols` | Protocolos clínicos del Recommendation Engine (§10) — Admin con validación médica |
| `ai.audit_interactions` | Auditoría completa de interacciones (Auditor/Compliance) |

---

## 7. Eventos del dominio

### Emite

| Evento | Payload mínimo | Consumidores |
|---|---|---|
| `AIProposalGenerated` | propuesta_uuid, asistente, tarea, destinatario | Notification (si es asincrónico) |
| `AIProposalResolved` | propuesta_uuid, resolución (aceptada/editada/rechazada) | Feedback loop, métricas |
| `ClinicalSummaryGenerated` / `SOAPGenerated` / `DiagnosisSuggested` / `RecommendationGenerated` | propuesta_uuid, evolucion_uuid | 04 (borrador), auditoría |
| `TriageCompleted` / `PrioritySuggested` / `ConsultationTypeSuggested` | solicitud_uuid, prioridad_sugerida, resumen_uuid | 05 (prioridad como sugerencia al coordinador) |
| `PatientQuestionAnswered` / `AIConversationStarted` | conversacion_uuid, tema | Métricas, mejora de FAQ |
| `OCRCompleted` / `TextExtracted` / `DocumentClassified` | documento_uuid, confianza | 04 (adjunto propuesto), quien subió |
| `TranscriptionCompleted` | origen_uuid, destino (borrador) | 04 |
| `PredictionGenerated` / `AnomalyDetected` | métrica, horizonte, confianza | 15, asistentes 5.4/5.5 |
| `AIBudgetExhausted` / `AIProviderFailed` | asistente/proveedor | Admin, failover |

### Consume

| Evento | Reacción |
|---|---|
| `AppointmentRequested` | Ofrece triaje enriquecido (§8) |
| `ConsultationStarted` (`AppointmentStarted`) | Prepara resumen pre-consulta al profesional |
| `ClinicalRecordCreated` / `ConsultationFinished` | Ofrece organización/resumen del borrador |
| `FileUploaded` | Encola OCR si el tipo lo amerita |
| `SlaWarning` / `SlaBreached` (05) | Insumo del Coordinator Assistant |
| `PeriodClosed` (06) | Insumo del Admin Assistant |

---

## 8. Triage inteligente — arquitectura de dos capas

**Capa 1 — Reglas deterministas (existente, se conserva SIEMPRE):** el triaje de
señales de alarma vigente (dolor torácico, dificultad respiratoria, pérdida de
conciencia → protocolo 123) se ejecuta con lógica determinista ANTES y DESPUÉS
de cualquier IA. Es la barrera de seguridad: no depende de un modelo, no
alucina, no se apaga con el feature flag de IA.

**Capa 2 — Enriquecimiento IA (nuevo):** tras pasar la capa 1, el asistente
formula preguntas guiadas según el motivo (configurables por especialidad),
identifica síntomas reportados, y produce: **prioridad sugerida**
(programada/prioritaria/urgente → alimenta el atributo de 05 como sugerencia
que el coordinador confirma), **tipo de servicio sugerido** (domicilio vs.
telemedicina), y **resumen estructurado** que el profesional ve antes de
atender (motivo ampliado, síntomas, duración, automedicación).

**Reglas:** el triaje no es diagnóstico (descargo visible); la clasificación es
recomendación; las reglas clínicas de ambas capas son configurables
(`ai.manage_protocols` con validación médica); si la IA no está disponible, el
flujo de solicitud funciona exactamente como hoy.

---

## 9. Métricas del dominio (para `ai.view_metrics`)

Tasa de aceptación/edición/rechazo por asistente y plantilla · costo por
interacción y por dominio · tiempo ahorrado estimado (documentación clínica) ·
precisión del triaje (prioridad sugerida vs. confirmada) · precisión OCR
(campos corregidos) · disponibilidad por proveedor. Estas métricas gobiernan
qué plantillas y modelos sobreviven.

---

## 10. Protocolos institucionales (Recommendation Engine)

Las sugerencias clínicas (medicamentos, órdenes, procedimientos) solo nacen de
**protocolos versionados de VitaHome**: documentos estructurados (condición →
recomendaciones → contraindicaciones) cargados y validados por autoridad médica
designada, con vigencia y trazabilidad. El modelo LLM redacta y contextualiza;
el protocolo delimita el contenido permitido. Sin protocolo configurado para la
condición → no hay sugerencia de tratamiento (solo organización de texto).

---

## 11. Plan de implementación por fases

| Fase | Contenido | Depende de |
|---|---|---|
| **IA-0 · AI Core** | Provider Gateway multi-proveedor, Prompt Registry, Policy Guard, registro de interacciones, presupuestos, tabla de propuestas — sin ningún asistente aún | Integration Gateway (18) + proveedor contratado |
| **IA-1 · Patient Assistant** | El de menor riesgo: FAQ/navegación/estados administrativos, barreras duras clínicas, capa determinista sobre texto | IA-0 |
| **IA-2 · Triaje de dos capas** | Enriquecimiento del triaje vigente: preguntas guiadas, prioridad y tipo sugeridos, resumen para el profesional | IA-0; 05 O-3 (prioridades) |
| **IA-3 · Clinical scribe** | Resumen de historial, organización de texto, SOAP propuesto, sugerencia CIE-10 — todo al borrador de 04 | IA-0; 04 C-1/C-2; política §4 aprobada |
| **IA-4 · Copilotos operativos** | Coordinator + Admin Assistant sobre SLA/indicadores; primeras predicciones (demanda, no-show) | 05 O-3; 15 |
| **IA-5 · OCR + Voz** | OCR de documentos aportados; dictado al borrador clínico | IA-0; proveedores específicos |
| **IA-futuro** | Agentes por especialidad, multimodal, imágenes médicas, traducción, orquestación multi-modelo, personalización por institución | Todo lo anterior |

**Criterio de cierre por fase:** prueba de la barrera (intentar que la IA
ejecute una acción directa debe fallar), verificación del Policy Guard (datos
bloqueados no salen), descargos visibles, registro completo de interacciones y
propuestas, y métricas de aceptación activas.

---

*Documento vivo del dominio 08. Materializa a escala de plataforma la regla
04 §9.5 (la IA propone, el humano valida). Consume contratos de 04, 05, 06, 07
y 15; jamás es dueña de datos maestros.*
