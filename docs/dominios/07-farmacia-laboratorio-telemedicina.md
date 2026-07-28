# 💊🔬📹 Dominio 07 — Extensión Clínica (Pharmacy · Laboratory · Telemedicine)

> **Documento de diseño — no contiene código.**
> Tres servicios que extienden la atención más allá de la consulta. Los tres
> comparten una regla fundacional: **son dominios de PROCESO, no de contenido
> clínico**. La fórmula, la orden y la evolución pertenecen al Clinical Service
> (04); aquí vive la logística que las convierte en medicamentos entregados,
> resultados disponibles y consultas virtuales realizadas.
>
> Formato canónico de la serie ([01-identidad.md](01-identidad.md)): permisos
> `dominio.accion`, eventos con contrato, fases sin ruptura.

**Estado:** Diseño aprobado; los tres nacen **tras feature flag** y se activan
cuando el negocio contrate a los terceros correspondientes.
**Futuros microservicios:** `pharmacy-service`, `laboratory-service`, `telemedicine-service`.

---

## 0. Principio compartido — la frontera con lo clínico

| El Clinical Service (04) es dueño de… | Estos dominios son dueños de… |
|---|---|
| La prescripción (qué medicamento, dosis, vía) | El pedido, la preparación y la entrega del medicamento |
| La orden médica (qué examen y por qué) | La programación de la muestra, su trazabilidad y la recepción del resultado |
| La evolución de la teleconsulta | La sala, la sesión, la conexión y su calidad |
| Los adjuntos clínicos (resultados como documentos) | El proceso que hace llegar ese documento |
| El consentimiento de telemedicina | La verificación de que existe antes de abrir la sala |

Referencias siempre por **UUID clínico**; ninguno de los tres almacena textos
clínicos, diagnósticos ni contenido médico como fuente. Todos los archivos van
por File Storage; toda integración con terceros entra por Integration Gateway (18).

---

## 1. Punto de partida — qué existe hoy

| Capacidad | Estado | Hoy vive en |
|---|---|---|
| Prescripciones estructuradas + fórmula PDF | 📐 diseñado | 04 C-3 |
| Órdenes médicas con estados | 📐 diseñado | 04 C-4 (`ordenes_medicas`: pendiente/programada/ejecutada/cancelada) |
| Consentimientos clínicos (incl. telemedicina) | 📐 diseñado | 04 C-5 |
| Modalidad Virtual en catálogo + tarifas | ✅ | `modalidades`, flujo completo de solicitud virtual |
| Enlace de consulta virtual por profesional | ✅ campo | `profesionales.enlace_consulta_virtual` (sin flujo) |
| Especialidad "Laboratorio Clínico" | ✅ | Catálogo de especialidades — **habilita la toma de muestras domiciliaria como cita (§3.2)** |
| Motor operativo completo (citas, dispatch, no-show, SLA) | ✅/📐 | Dominio 05 — reutilizado por §3.2 |
| Farmacias, inventarios, laboratorios externos, WebRTC | ⬜ | Requieren terceros |

---

# 2. PHARMACY SERVICE

## 2.1 Alcance por niveles

| Nivel | Qué hace | Requiere |
|---|---|---|
| **PH-0 (con 04 C-3)** | La fórmula PDF descargable + "historial farmacológico" como **vista del Clinical Service** (antecedente farmacológico + prescripciones) — no es Pharmacy todavía | Nada externo |
| **PH-1 · Pedido y entrega** | El paciente convierte su fórmula en pedido a domicilio; VitaHome coordina con farmacia aliada; trazabilidad de estados hasta la entrega confirmada | ≥1 farmacia aliada (convenio) |
| **PH-2 · Integración** | Catálogo de medicamentos sincronizado, disponibilidad/precio en línea, dispensación parcial | API de la farmacia (Gateway 18) |
| **PH-futuro** | Inventario en tiempo real, trazabilidad por lote, control de vencimientos, dispensación automática | Terceros maduros |

## 2.2 Modelo (PH-1)

**`farmacias`** *(nueva — catálogo administrable)*: nombre, ciudad(es) de
cobertura, contacto, convenio (documento en File Storage), activa.

**`pedidos_farmacia`** *(nueva)*
| Campo | Notas |
|---|---|
| codigo, prescripcion_uuid (referencia a 04) | Un pedido nace SIEMPRE de una prescripción firmada; nunca ítems sueltos |
| paciente_id, direccion_entrega_id | Reutiliza `direcciones` del dominio 02 |
| farmacia_id, responsable_entrega | |
| items (referencia a `prescripcion_items`) + cantidad_dispensada | La dispensación parcial registra qué faltó y por qué |
| estado, historial | §2.3 |
| costo_medicamentos, costo_domicilio | El cobro reutiliza el circuito de pago vigente (transferencia/pasarela futura) como **pago de tipo `farmacia`**, separado del pago del servicio médico |

## 2.3 Estados del pedido

```
[Pendiente]──validación farmacia──►[Validada]──►[En preparación]──►[En despacho]──►[Entregada]
     │                                  │                                              (confirmación
     ▼                                  ▼                                               del paciente
[Cancelada] (paciente/coordinador)  [Rechazada] (sin stock / fórmula vencida /          o del repartidor)
                                     requiere aclaración → notifica y orienta)
```

- "Validada" = la farmacia confirmó stock y validez de la fórmula (vigencia
  configurable, default 30 días desde emisión).
- La **confirmación de recepción** del paciente cierra el ciclo; sin confirmación
  en 24 h, se cierra automático con nota y derecho a reclamo (soporte).

## 2.4 Permisos y matriz

| Permiso | Quién |
|---|---|
| `pharmacy.order_own` / `pharmacy.track_own` / `pharmacy.confirm_delivery_own` | Paciente |
| `pharmacy.view_status` | Profesional (pedidos derivados de SUS prescripciones) y Coordinador |
| `pharmacy.manage_orders` / `pharmacy.resolve_incidents` | Coordinador |
| `pharmacy.manage_catalog` / `pharmacy.configure` | Administrador (farmacias, convenios, vigencias, flag `pharmacy.enabled`) |

El profesional **no** modifica pedidos: si el medicamento requiere cambio, el
camino es clínico (adenda/nueva prescripción en 04), nunca editar el pedido.

## 2.5 Eventos

**Emite:** `PrescriptionReceived` (pedido creado desde fórmula),
`MedicationValidated`, `MedicationPrepared`, `MedicationDispatched`,
`MedicationDelivered`, `PharmacyOrderCancelled/Rejected` — payloads con UUIDs y
estados, sin nombres de medicamentos (mínimo necesario; el detalle se consulta
con permiso).
**Consume:** `PrescriptionCreated` (04 — habilita "pedir a domicilio"),
`ClinicalRecordSigned` (solo fórmulas de evoluciones firmadas son pedibles),
`PaymentApproved` (tipo farmacia — libera preparación).

---

# 3. LABORATORY SERVICE

## 3.1 Alcance por niveles

| Nivel | Qué hace | Requiere |
|---|---|---|
| **LB-1 · Ciclo manual** | Orden (04) → programación de toma → muestra tomada → resultado cargado como adjunto → notificación y revisión del profesional | Laboratorio aliado (convenio), sin API |
| **LB-2 · Comparativos** | Vista de resultados históricos del paciente por tipo de examen (metadatos: fechas y documentos; la interpretación es clínica) | LB-1 |
| **LB-futuro** | HL7/FHIR, resultados estructurados con valores numéricos, alertas automáticas por valores críticos, equipos biomédicos | Integration Gateway + laboratorios con API |

## 3.2 Decisión clave — la toma de muestra ES una cita

La toma domiciliaria de muestras **reutiliza íntegro el motor operativo (05)**:
se programa como solicitud con especialidad **"Laboratorio Clínico"** (ya existe
en el catálogo), con slots reales, asignación de profesional (bacterióloga/
auxiliar), estados de despacho (en camino/llegó), no-show y SLA. Laboratory
Service no reinventa agenda: **orquesta** — liga la orden clínica con la cita de
toma y con el laboratorio procesador.

## 3.3 Modelo (LB-1)

**`laboratorios`** *(nueva — catálogo)*: nombre, convenio, exámenes que procesa,
tiempos de entrega comprometidos, activo.

**`ordenes_laboratorio_proceso`** *(nueva — extiende operativamente la orden clínica)*
| Campo | Notas |
|---|---|
| orden_medica_uuid (04) | 1:1 con la orden clínica tipo laboratorio |
| solicitud_toma_id (nullable) | La cita de toma (§3.2) si es domiciliaria; null si el paciente va al laboratorio |
| laboratorio_id | Quién procesa |
| codigo_muestra | Trazabilidad de la muestra (etiqueta) |
| estado, historial | §3.4 |
| resultado_documento_uuid | El resultado ENTRA como adjunto clínico tipado (04) — este dominio guarda la referencia y el proceso, jamás el contenido |
| resultado_revisado_por, revisado_en | La revisión del profesional cierra el ciclo |

## 3.4 Estados del proceso

```
[Orden creada] (04) ──► [Programada] ──► [Muestra tomada] ──► [En procesamiento]
                             │                                       │
                             ▼                                       ▼
                        [Cancelada]                        [Resultado disponible]
                                                                     │ notifica paciente + profesional
                                                                     ▼
                                                          [Entregado/Revisado]
                                                          (profesional revisa; puede
                                                           generar adenda en 04)
```

Sincronización con 04: `Programada` ↔ orden clínica `programada`;
`Resultado disponible` ↔ orden clínica `ejecutada` + adjunto. Una sola verdad
de estado clínico (04); este dominio detalla las etapas intermedias del proceso.

## 3.5 Permisos y matriz

| Permiso | Quién |
|---|---|
| `lab.view_own` / `lab.download_results_own` | Paciente (sus órdenes y resultados) |
| `lab.view_results` / `lab.compare_history` / `lab.annotate` | Profesional (pacientes con servicio activo, política 04 §7; anotación = adenda en 04) |
| `lab.schedule_sample` / `lab.track` / `lab.resolve_incidents` | Coordinador |
| `lab.upload_result` | Coordinador (LB-1 manual) / integración (LB-futuro) — siempre como adjunto clínico 04 |
| `lab.manage_catalog` / `lab.configure` | Administrador (laboratorios, convenios, flag `laboratory.enabled`) |

## 3.6 Eventos

**Emite:** `LabOrderScheduled`, `SampleCollected`, `SampleInProcessing`,
`ResultUploaded`, `ResultReviewed`, `LabProcessCancelled`.
**Consume:** `MedicalOrderCreated` tipo laboratorio (04 — abre el proceso),
`AppointmentCompleted` de la cita de toma (§3.2 — marca muestra tomada),
`FileUploaded` (resultado adjunto).

---

# 4. TELEMEDICINE SERVICE

## 4.1 Alcance por niveles

| Nivel | Qué hace | Requiere |
|---|---|---|
| **TM-1 · Sala gestionada** | Sala por sesión con enlace único, verificación de consentimiento previo, registro de entrada/salida de cada parte, estados de sesión, incidencias | Proveedor de video simple (incl. Jitsi autohospedado o enlaces gestionados) — reemplaza el campo estático `enlace_consulta_virtual` |
| **TM-2 · Sala integrada** | Video embebido en VitaHome, chat de sesión, compartir pantalla/documentos, métricas de calidad automáticas | Proveedor WebRTC vía Gateway (Twilio/Daily/Jitsi API) |
| **TM-3 · Grabación** | Grabación configurable con doble consentimiento y retención de Compliance | TM-2 + política de privacidad aprobada |
| **TM-futuro** | Traducción en tiempo real, resumen IA, dictado, wearables, monitoreo remoto, asistente virtual | Plataformas 13/18; entran por los enchufes de 04 §12 (propuestas a validar), nunca directo a la HCE |

## 4.2 Modelo

**`sesiones_telemedicina`** *(nueva)*
| Campo | Notas |
|---|---|
| solicitud_id, atencion_id (nullable hasta iniciar) | 1:1 con la cita virtual |
| sala_id, enlace_unico, proveedor | Enlace por sesión con token de un solo uso — nunca el enlace personal fijo del profesional |
| consentimiento_uuid | **Compuerta**: sin `ConsentSigned` tipo telemedicina (04 C-5) la sala no se crea |
| estado | §4.3 |
| grabacion_habilitada, grabacion_documento_uuid | Off por defecto; si se habilita: aviso visible + consentimiento específico de AMBAS partes; el archivo va a File Storage con retención de Compliance |
| calidad (latencia, cortes, puntuación), motivo_fallo | Métricas de la sesión |

**`sesion_conexiones`** *(nueva)*: sesion_id, usuario_id, rol, entró/salió,
ip, dispositivo, navegador — el "quién estuvo y cuándo" auditable.

## 4.3 Estados de la sesión

```
[Programada]──(T-15 min: sala creada, enlaces enviados)──►[Sala creada]
      │                                                        │
      ▼                                              ┌─────────┴─────────┐
 [Cancelada]                     [Esperando paciente]│                   │[Esperando profesional]
 (reglas del                              └──────────┤ ambos presentes  ├──────────┘
  dominio 05)                                        ▼
                                                [En curso]──────────►[Finalizada]
                                                     │                (sincroniza con
                                                     ▼                 En Curso→Completada de 05)
                                                 [Fallida]
                                          (nadie conecta / caída técnica →
                                           acta de novedad No Show (05 §7)
                                           con motivo técnico o ausencia)
```

**Sincronía con la máquina operativa (05):** iniciar sesión efectiva =
`AppointmentStarted` (abre la atención y el borrador clínico en 04); finalizar
NO cierra la cita — el cierre sigue siendo **la firma de la evolución** (04).
Una sesión Fallida se resuelve por el circuito de no-show con motivos técnicos.

## 4.4 Permisos y matriz

| Permiso | Quién |
|---|---|
| `telemedicine.join_own` / `telemedicine.rate_own` | Paciente (entrar a SU sesión, calificar — la encuesta CQTP vigente) |
| `telemedicine.host` | Profesional (iniciar/finalizar su sesión, compartir pantalla/documentos) |
| `telemedicine.monitor` / `telemedicine.resolve_incidents` | Coordinador (tablero de sesiones del día: estados y calidad — **jamás el contenido de la consulta**) |
| `telemedicine.configure` / `telemedicine.manage_recording_policy` | Administrador (proveedor, calidad, flag `telemedicine.enabled`; política de grabación = permiso crítico) |

## 4.5 Reglas del servicio

1. Ninguna sesión sin cita válida asignada y pagada (hereda las compuertas de 05/06).
2. Sin consentimiento de telemedicina firmado, la sala no se crea; se solicita
   al agendar y puede firmarse hasta antes de entrar.
3. Toda consulta virtual genera evolución clínica — garantizado porque el cierre
   operativo ES la firma (04); una sesión sin evolución no puede cerrarse.
4. Grabación: off por defecto; habilitarla exige consentimiento específico de
   ambas partes por sesión, aviso permanente en pantalla, almacenamiento en File
   Storage y retención/acceso según Compliance (17). El coordinador nunca accede
   a grabaciones; solo Auditor/Compliance bajo permiso y registro de lectura.
5. El monitoreo del coordinador ve metadatos (estados, calidad, participantes),
   nunca audio/video/chat.
6. Chat de sesión: efímero por defecto (se destruye al cerrar); si la política lo
   persiste, se adjunta como documento clínico (04) visible para las partes.

## 4.6 Eventos

**Emite:** `TelemedicineSessionCreated`, `PatientJoined`, `ProfessionalJoined`,
`SessionStarted`, `SessionEnded`, `RecordingCreated`, `ConnectionFailed`,
`SessionQualityDegraded`.
**Consume:** `AppointmentAssigned` (cita virtual → programa la sala),
`ConsentSigned` (compuerta), `AppointmentCancelled/Rescheduled` (destruye/
reprograma sala), `AppointmentStarted` (sincronía §4.3).

---

## 5. Reglas generales del dominio 07

1. Ninguno de los tres almacena información clínica como fuente — referencias
   UUID al Clinical Service, siempre.
2. Todos los documentos (fórmulas, resultados, grabaciones, convenios) van por
   File Storage con rutas autenticadas (patrón vigente).
3. Toda integración con terceros (farmacias, laboratorios, WebRTC) entra
   exclusivamente por Integration Gateway (18) contra interfaces del dominio.
4. Todo cambio de estado emite evento interno y queda auditado con actor.
5. Los tres nacen tras **feature flags** independientes (`pharmacy.enabled`,
   `laboratory.enabled`, `telemedicine.enabled`) — pueden activarse por separado
   y por ciudad, sin fricción entre sí ni con el flujo actual.
6. Las capacidades futuras (§ por servicio) entran por los enchufes definidos —
   en particular, toda IA produce **propuestas pendientes de validación humana**
   (regla 04 §9.5), nunca registros directos.

---

## 6. Plan de implementación por fases

| Fase | Contenido | Depende de |
|---|---|---|
| **TM-1 · Telemedicina sala gestionada** | Primera en valor: la modalidad Virtual ya se vende. Sesiones con enlace único + compuerta de consentimiento + registro de conexiones + tablero del coordinador | 04 C-5 (consentimientos); proveedor simple |
| **LB-1 · Laboratorio ciclo manual** | Proceso completo con toma domiciliaria como cita (§3.2) y resultados como adjuntos | 04 C-4 (órdenes); convenio con laboratorio |
| **PH-1 · Farmacia pedido y entrega** | Pedido desde fórmula + estados + confirmación de entrega + cobro tipo farmacia | 04 C-3 (prescripciones); farmacia aliada |
| **TM-2/3 · Telemedicina integrada + grabación** | Video embebido, chat, métricas automáticas; grabación con doble consentimiento | Gateway 18 + Compliance 17 |
| **LB-2 / PH-2** | Comparativos de resultados; integración de catálogo/stock de farmacia | Niveles 1 respectivos |
| **Futuro** | HL7/FHIR, valores críticos, lotes/vencimientos, IA en consulta | Plataformas 13/18 |

**Orden recomendado:** TM-1 → LB-1 → PH-1 (la telemedicina monetiza una
modalidad ya existente; laboratorio reutiliza el motor operativo; farmacia exige
el convenio comercial más complejo).

---

*Documento vivo del dominio 07. Depende de los contratos de 04 (prescripciones,
órdenes, consentimientos, adjuntos), del motor operativo de 05 (§3.2, §4.3) y
del circuito de pago de 06 (cobros de farmacia y domicilios).*
