# 🏥 Dominio 04 — Clinical Service (Historia Clínica Electrónica)

> **Documento de diseño — no contiene código.**
> El dominio más crítico de VitaHome: repositorio oficial y único de toda la
> información clínica. Ningún otro servicio almacena datos clínicos; todo lo
> médico pasa obligatoriamente por aquí.
>
> Formato canónico de la serie ([01-identidad.md](01-identidad.md)): permisos
> `dominio.accion`, eventos con contrato, fases sin ruptura.

**Estado:** Diseño aprobado para implementación por fases (§13).
**Futuro microservicio:** `clinical-service`.

---

## 1. Principios rectores del dominio clínico

1. **Inmutabilidad**: un registro clínico firmado jamás se edita ni se elimina.
   Toda corrección es una **adenda** nueva, firmada, que referencia al original.
2. **Autoría total**: cada dato clínico tiene autor identificado, fecha, hora y
   contexto de atención. No existen registros anónimos ni "del sistema".
3. **Las lecturas también se auditan**: en una HCE, consultar es un acto tan
   sensible como escribir. Todo acceso de lectura al contenido clínico queda
   registrado (quién, cuándo, qué expediente, desde dónde).
4. **Separación administrativa/clínica**: el Patient Service (02) conoce QUE
   hubo una atención; solo este dominio conoce QUÉ pasó en ella.
5. **Estructura sobre texto libre, sin burocratizar**: lo que tiene valor
   computable (signos vitales, diagnósticos CIE-10, medicamentos) se estructura;
   lo narrativo (enfermedad actual, evolución) permanece texto libre. El
   formulario nunca debe ser tan largo que el profesional deje de usarlo.
6. **El expediente es del paciente**: la HCE le pertenece; el acceso de terceros
   se rige por políticas explícitas y mínimo privilegio.
7. **Núcleo cerrado, bordes abiertos**: las capacidades futuras (IA, OCR, PACS,
   dispositivos) se integran por eventos y adjuntos tipados — nunca modificando
   la estructura del registro clínico base.

---

## 2. Punto de partida — qué existe hoy

| Capacidad | Estado | Hoy vive en |
|---|---|---|
| Encuentro clínico ligado a solicitud/profesional | ✅ | `atenciones` (1:1 con solicitud, estados En Curso 13 / Completada 14) |
| Historia clínica con borrador incremental + autoguardado offline | ✅ | `ProfesionalService` + vista HC (localStorage) |
| Firma de cierre (sellado lógico irreversible) | ✅ | `finalizarAtencion` → estado 14; dispara BIFM/CQTP/ACE |
| Secciones anamnesis / signos vitales / examen físico | 🟡 **deuda técnica** | Guardadas como JSON dentro de `observaciones` (hack MVP documentado en `Atencion::guardarBorrador`) — se normalizan en C-1 |
| Diagnóstico y tratamiento | 🟡 | Texto libre, sin CIE-10 |
| Adjuntos clínicos | 🟡 | Tabla `adjuntos_clinicos` completa (tipos: orden_medica, formula, examen, imagen) — sin UI ni uso |
| Seguimiento | 🟡 | Campos `requiere_seguimiento`/`fecha_seguimiento` sin flujo |
| Antecedentes, prescripciones estructuradas, órdenes, incapacidades, consentimientos clínicos, CIE-10, registro de lecturas | ⬜ | Este diseño |

**Lectura clave:** el ciclo borrador→firma ya funciona y es correcto
conceptualmente. El diseño lo conserva como columna vertebral y construye
alrededor: estructura real de datos, catálogos, inmutabilidad formal y los
documentos derivados (fórmulas, órdenes, incapacidades, consentimientos).

---

## 3. Modelo documental — cómo se construye la HCE

```
Paciente (o beneficiario)
   └── EXPEDIENTE CLÍNICO (longitudinal, virtual: la suma de todo lo firmado)
         ├── Antecedentes (§6) — longitudinales, confirmados en cada encuentro
         └── ENCUENTROS (uno por atención/servicio)
               └── EVOLUCIÓN (documento clínico del encuentro)
                     ├── estados: [Borrador] ──firma──► [Firmada] (inmutable)
                     ├── Adendas [0..N] (firmadas, inmutables, referencian a la evolución)
                     ├── Signos vitales [0..N tomas]
                     ├── Diagnósticos CIE-10 [0..N]
                     ├── Prescripciones [0..N]
                     ├── Órdenes médicas [0..N]
                     ├── Incapacidades [0..1]
                     ├── Consentimientos clínicos [0..N]
                     └── Adjuntos [0..N] (File Storage)
```

- **Un encuentro = una evolución.** Los servicios domiciliarios/virtuales de
  VitaHome son atenciones puntuales; si un encuentro requiere más notas después
  de la firma, son adendas — no segundas evoluciones.
- **Firma = sellado con huella de integridad.** Al firmar se calcula y almacena
  un **hash del contenido completo** (evolución + hijos al momento de la firma).
  Cualquier verificación posterior recalcula y compara: si no coincide, hubo
  manipulación directa en BD y salta alerta de integridad. Esto da "firma
  trazable" real sin depender aún de PKI (la firma criptográfica vinculante es
  del dominio Compliance, futuro).
- **Versionado por adendas, no por ediciones**: `tipo` de adenda = `ampliacion` ·
  `correccion` (indica qué corrige) · `aclaracion` · `nota_seguimiento`. La UI
  siempre muestra la evolución original + adendas en orden cronológico,
  visualmente inseparables.

---

## 4. Modelo de datos objetivo

**`evoluciones`** *(nueva — absorbe el contenido clínico que hoy vive en `atenciones`)*
| Campo | Notas |
|---|---|
| id, uuid_publico, atencion_id | 1:1 con el encuentro |
| paciente_id, beneficiario_id, profesional_id, especialidad_id | Desnormalizados a propósito: el documento clínico debe ser autocontenido aunque la solicitud cambie |
| tipo_atencion, ubicacion | domicilio/consultorio/virtual + dirección o enlace del servicio |
| motivo_consulta, enfermedad_actual | Texto libre |
| examen_fisico | Texto libre por sistemas (plantilla guía en UI, un solo campo narrativo) |
| analisis_evolucion | Texto médico principal |
| plan_manejo, recomendaciones, observaciones | Texto libre |
| estado | `borrador` · `firmada` |
| firmada_en, firmada_por, hash_integridad | Sellado §3 |
| creada_en | |

*(La tabla `atenciones` conserva la operación del encuentro — inicio/fin,
estado, vínculo con liquidación — y deja de almacenar contenido clínico.
El JSON legado en `observaciones` se migra a `evoluciones` en C-1.)*

**`evolucion_adendas`** *(nueva)*: evolucion_id, tipo, contenido, autor,
firmada_en, hash_integridad. Sin estado borrador: la adenda se escribe y firma
en un solo acto.

**`signos_vitales`** *(nueva — tomas estructuradas)*
| Campo | Validación |
|---|---|
| evolucion_id, tomado_en, tomado_por | Varias tomas por encuentro |
| peso_kg, talla_cm, imc | IMC calculado, nunca digitado |
| ta_sistolica, ta_diastolica | mmHg, rangos plausibles con alerta de valor crítico |
| frecuencia_cardiaca, frecuencia_respiratoria | lpm / rpm |
| saturacion_o2 | % (50–100) |
| temperatura_c | °C (30–45) |
| glucemia_mg_dl | opcional |
| dolor_escala | 0–10 |

**`antecedentes`** *(nueva — longitudinales por paciente/beneficiario, §6)*
| Campo | Notas |
|---|---|
| paciente_id, beneficiario_id | El expediente puede ser de un dependiente |
| tipo | `personal` · `familiar` · `patologico` · `quirurgico` · `traumatico` · `farmacologico` · `alergico` · `gineco_obstetrico` · `habito` |
| descripcion, estado | `activo` · `resuelto` · `descartado` |
| registrado_por, registrado_en_evolucion_id | Siempre nace dentro de un encuentro |

**`evolucion_antecedentes_revision`** *(nueva)*: constancia por encuentro de que
el profesional revisó los antecedentes (`sin_cambios` / `actualizados`) — valor
médico-legal de "antecedentes interrogados".

**`catalogo_cie10`** *(nueva)*: codigo (ej. J00), descripcion, capitulo, activo.
Importación del catálogo oficial CIE-10 (~14.000 códigos) como semilla;
búsqueda por código o texto (type-ahead). Administrable solo en `activo`.

**`diagnosticos`** *(nueva)*
| Campo | Notas |
|---|---|
| evolucion_id, cie10_codigo | FK al catálogo — obligatorio |
| tipo | `principal` (exactamente 1 por evolución firmada) · `secundario` · `impresion_diagnostica` |
| observacion | Matiz clínico del profesional |

**`prescripciones`** + **`prescripcion_items`** *(nuevas)*
| prescripcion_items | Notas |
|---|---|
| medicamento_nombre, medicamento_catalogo_id (nullable) | Texto libre en C-3; el catálogo de medicamentos entra gradualmente sin bloquear |
| concentracion, forma_farmaceutica | |
| dosis, via | Vía: oral, IV, IM, SC, tópica, inhalada, oftálmica, ótica, rectal |
| frecuencia, duracion | |
| indicaciones | Instrucciones al paciente |

La prescripción firmada genera el **documento descargable** (fórmula médica en
PDF con datos del profesional, registro médico, firma digitalizada del dominio 03).

**`ordenes_medicas`** *(nueva)*
| Campo | Notas |
|---|---|
| evolucion_id, tipo | `laboratorio` · `imagen_diagnostica` · `procedimiento` · `terapia` · `remision` · `interconsulta` |
| detalle, justificacion | Qué se ordena y por qué (CIE-10 asociado) |
| estado | `pendiente` → `programada` → `ejecutada` · `cancelada` (con motivo y actor) |
| resultado_adjunto_id | Cuando el resultado llega, entra como adjunto tipado |

**`incapacidades`** *(nueva)*: evolucion_id, fecha_inicio, dias, motivo_cie10,
tipo (ambulatoria/hospitalaria), documento PDF generado. Certificado inmutable
una vez emitido; anulación = registro de anulación con motivo, nunca borrado.

**`consentimientos_clinicos`** *(nueva — distintos de los generales del dominio 02)*
| Campo | Notas |
|---|---|
| evolucion_id (nullable), paciente_id, profesional_id | Puede firmarse antes del encuentro (telemedicina) |
| tipo | `informado_procedimiento` · `tratamiento` · `telemedicina` · `uso_imagenes` · `especial` |
| plantilla_version, contenido_render | El texto exacto que el paciente vio, congelado |
| aceptado_en, ip, metodo_firma | `firma_en_pantalla` (trazo) · `aceptacion_registrada` (clic autenticado + OTP futuro) |
| documento_pdf | Generado y almacenado vía File Storage |

**`documentos_clinicos`** *(evolución de `adjuntos_clinicos`)*: se amplía el
enum de tipos (`fotografia_clinica`, `resultado_laboratorio`, `imagen_dx`,
`video`, `epicrisis_externa`, `otro`), y todo archivo va a File Storage
(`storage/adjuntos/`, ya protegido) servido por ruta autenticada con permiso
clínico — patrón idéntico a comprobantes, ya probado.

**`accesos_clinicos`** *(nueva — registro de lecturas, §1.3)*
| Campo | Notas |
|---|---|
| usuario_id, rol_en_el_acceso, paciente_id, evolucion_id (nullable) | Qué expediente se abrió |
| motivo_acceso | `atencion_activa` · `consulta_propia` · `auditoria` · `administrativo_autorizado` |
| ip, fecha | Consultable por Auditor y por el propio paciente ("quién ha visto mi historia") |

**Línea de tiempo clínica**: no es una tabla — es la vista cronológica que
compone evoluciones firmadas, adendas, órdenes, prescripciones, incapacidades,
consentimientos y documentos del expediente.

---

## 5. Permisos del dominio (notación del dominio 01)

| Permiso | Descripción |
|---|---|
| `clinical_records.create` | Iniciar evolución en atención propia activa |
| `clinical_records.edit_draft` | Editar SOLO borradores propios |
| `clinical_records.sign` | Firmar evolución/adenda propia |
| `clinical_records.addend` | Crear adendas sobre evoluciones propias firmadas |
| `clinical_records.view_own_patient` | Profesional: expediente del paciente **con servicio activo** (acceso longitudinal §7) |
| `clinical_records.view_self` | Paciente: su propio expediente y el de sus beneficiarios |
| `clinical_records.view` | Lectura administrativa/auditoría — **siempre con registro de acceso y motivo** |
| `vitals.record` | Registrar tomas de signos vitales |
| `diagnoses.manage_draft` | Diagnósticos en borrador propio |
| `prescriptions.create` / `prescriptions.download_own` | Formular / descargar (paciente) |
| `medical_orders.create` / `medical_orders.update_status` / `medical_orders.view_own` | Órdenes: crear (profesional), gestionar estado (coordinación operativa), consultar (paciente) |
| `disabilities.issue` / `disabilities.download_own` | Incapacidades |
| `clinical_consents.request` / `clinical_consents.sign_own` / `clinical_consents.view` | Consentimientos clínicos |
| `clinical_docs.upload` / `clinical_docs.view_own` / `clinical_docs.view` | Gestión documental |
| `clinical_catalogs.manage` | CIE-10 (activar/desactivar), plantillas de consentimiento, catálogo de medicamentos |
| `clinical_access_log.view` | Ver registro de lecturas |

**Asignación a roles semilla:**
- **Profesional** → create, edit_draft, sign, addend, view_own_patient, vitals.record, diagnoses.manage_draft, prescriptions.create, medical_orders.create, disabilities.issue, clinical_consents.request, clinical_docs.upload.
- **Paciente** → view_self, prescriptions/disabilities.download_own, medical_orders.view_own, clinical_consents.sign_own, clinical_docs.view_own, y ver `accesos_clinicos` de su propio expediente.
- **Coordinador** → medical_orders.update_status y **metadatos operativos únicamente** (existe evolución, está firmada, hay órdenes pendientes). **Sin acceso al contenido clínico** por defecto; la política puede otorgar `clinical_records.view` a coordinadores clínicos específicos vía permiso individual (dominio 01 §6.1).
- **Administrador** → clinical_catalogs.manage, clinical_access_log.view, `clinical_records.view` (lectura auditada con motivo). Jamás permisos de escritura clínica.
- **Auditor** → clinical_records.view, clinical_access_log.view, audit.view (solo lectura, auditada como todo acceso).

---

## 6. Antecedentes — decisión de diseño

Los antecedentes son **longitudinales del paciente**, no de la consulta: la
alergia a la penicilina no se re-digita en cada atención. Modelo:

- Viven en `antecedentes` a nivel expediente, con estado (activo/resuelto).
- En cada encuentro el profesional los **revisa y confirma** (constancia
  `evolucion_antecedentes_revision`); puede añadir o resolver — cada cambio
  registra en qué evolución nació.
- Los campos `alergias`/`condiciones` del Patient Service (02) pasan a ser la
  **copia de cortesía de solo lectura**, sincronizada por evento
  (`AntecedenteRegistrado` tipo alérgico → actualiza la referencia
  administrativa). Se cierra así la deuda de frontera anotada en 02 §1.

---

## 7. Política de acceso del profesional (mínimo privilegio clínico)

| Situación | Acceso |
|---|---|
| Servicio asignado y activo (Aceptada → En Curso) | Expediente longitudinal completo del paciente (evoluciones firmadas previas, antecedentes, alertas) — necesario para atender con seguridad. Cada apertura queda en `accesos_clinicos` con motivo `atencion_activa` |
| Servicio cerrado | Solo las evoluciones de SU autoría (para adendas §3) |
| Sin servicio con el paciente | Ningún acceso |

No se diseña "break-glass" (acceso de emergencia sin asignación) en esta fase:
en el modelo operativo de VitaHome el coordinador siempre puede asignar. Queda
registrado como decisión revisable si el negocio incorpora urgencias.

---

## 8. Matriz funcional por rol

| Acción | Profesional | Paciente | Coordinador | Admin | Auditor |
|---|---|---|---|---|---|
| Crear/editar borrador de evolución | ✅ propia | — | — | — | — |
| Firmar / adendar | ✅ propia | — | — | — | — |
| Signos vitales, diagnósticos CIE-10 | ✅ | — | — | — | — |
| Formular / ordenar / incapacidad | ✅ | — | — | — | — |
| Descargar fórmula / incapacidad / resultados | genera | ✅ propias | — | — | — |
| Cambiar estado de órdenes (programar/ejecutar) | ✅ | — | ✅ | — | — |
| Firmar consentimiento clínico | solicita | ✅ | — | — | — |
| Adjuntar documentos clínicos | ✅ | 🟡 (aportar resultados externos, marcados como "aportado por paciente") | — | — | — |
| Ver contenido clínico | ✅ según §7 | ✅ propio | — (metadatos) | ✅ lectura auditada | ✅ lectura auditada |
| Ver quién accedió a un expediente | — | ✅ el propio | — | ✅ | ✅ |
| Administrar catálogos clínicos | — | — | — | ✅ | — |
| Eliminar cualquier cosa clínica | ❌ nadie | ❌ | ❌ | ❌ | ❌ |

---

## 9. Reglas de negocio

1. Una historia clínica **nunca se elimina** — ni con la eliminación lógica del
   paciente, ni en fusiones (02 §7: se re-vincula, jamás se mezcla).
2. Una evolución firmada **no se edita**; toda modificación es adenda firmada.
3. La firma sella con hash de integridad; verificación disponible bajo demanda.
4. Toda evolución firmada exige: motivo de consulta, análisis/evolución y
   **exactamente un diagnóstico principal CIE-10**. (El borrador puede estar
   incompleto; la firma no.)
5. Todo dato clínico tiene autor humano identificado; los procesos automáticos
   futuros (IA, OCR) siempre quedan como **propuesta pendiente de validación**
   del profesional, nunca como registro clínico directo.
6. Las lecturas de contenido clínico se registran sin excepción (§1.3).
7. El cierre clínico (firma) sigue disparando la cadena BIFM → CQTP → ACE
   vigente; este dominio no altera esos contratos.
8. Los documentos clínicos viven en File Storage con rutas autenticadas; la BD
   solo guarda referencias.
9. Prescripciones e incapacidades emitidas son inmutables; los errores se
   corrigen anulando (con motivo, auditado) y emitiendo un documento nuevo.
10. La información clínica jamás cruza al Patient Service, Analytics ni
    Notification en contenido: los eventos llevan referencias (uuid), nunca
    diagnósticos ni textos clínicos en el payload.

---

## 10. Eventos del dominio

### Emite

| Evento | Payload mínimo (sin contenido clínico) | Consumidores previstos |
|---|---|---|
| `ClinicalRecordCreated` | evolucion_uuid, atencion_id, paciente_uuid | Patient (línea de tiempo, referencia), Analytics |
| `ClinicalRecordSigned` | evolucion_uuid, profesional_uuid, hash | Dispara BIFM/CQTP/ACE (hoy: `ClinicalClosed` — se mantiene como alias durante la transición) |
| `EvolutionAddended` | evolucion_uuid, tipo_adenda | Auditoría, Notification → paciente |
| `DiagnosisAdded` | evolucion_uuid, cie10 (código solo) | Analytics epidemiológico interno |
| `PrescriptionCreated` | prescripcion_uuid, paciente_uuid | Notification → paciente ("tu fórmula está lista"), Pharmacy futuro |
| `MedicalOrderCreated` / `MedicalOrderStatusChanged` | orden_uuid, tipo, estado | Coordinación, Laboratory futuro, Notification |
| `DisabilityIssued` | incapacidad_uuid, días | Notification → paciente |
| `ConsentSigned` | consentimiento_uuid, tipo, version | Compliance, Telemedicine |
| `MedicalDocumentUploaded` | documento_uuid, tipo, origen (profesional/paciente/sistema) | Notification, OCR futuro |
| `AntecedenteRegistrado` | paciente_uuid, tipo | Patient Service (actualiza referencia de cortesía §6) |
| `ClinicalIntegrityAlert` | evolucion_uuid | Admin/Auditor: hash no coincide |

### Consume

| Evento | Reacción |
|---|---|
| `AppointmentStarted` (hoy `iniciarAtencion`) | Abre el encuentro y habilita la evolución en borrador |
| `AppointmentCompleted` | Verifica cierre documental (evolución firmada) |
| `PatientCreated` / `PatientMerged` | Crea/re-vincula el expediente (sin mezclar §9.1) |
| `ProfessionalAssigned` | Autoriza el acceso §7 |
| `FileUploaded` (File Storage) | Registra el documento clínico tipado |
| `ProfessionalSuspended` | Sus borradores quedan bloqueados para firma hasta resolución (regla de licencia vigente, dominio 03 §5) |

---

## 11. Relaciones con otros dominios

- **Appointment/Atención**: el encuentro nace y se cierra ahí; este dominio es
  el contenido documental del encuentro.
- **Professional (03)**: aporta identidad profesional, registro médico y firma
  digitalizada para el render de documentos; la compuerta de aptitud condiciona
  la firma.
- **Patient (02)**: referencia administrativa; recibe copias de cortesía (§6).
- **File Storage**: único almacén físico de archivos clínicos.
- **Notification**: avisos de fórmula/orden/incapacidad/consentimiento — sin
  contenido clínico en el mensaje.
- **Futuros**: Laboratory/Pharmacy consumen órdenes y prescripciones por evento;
  Telemedicine exige `ConsentSigned` tipo telemedicina antes de iniciar; AI/OCR
  entran como generadores de **borradores y adjuntos propuestos** (§9.5).

---

## 12. Consideraciones futuras — cómo entran sin tocar el núcleo

| Capacidad futura | Punto de enchufe previsto |
|---|---|
| Dictado por voz / SOAP automático / resumen IA | Escriben en el **borrador** como texto propuesto marcado "generado por IA — pendiente de validación"; la firma sigue siendo humana |
| Interpretación asistida de imágenes | Adjunto tipado + adenda propuesta |
| OCR de documentos | Documento clínico + metadatos extraídos como propuesta |
| Dispositivos biomédicos | Tomas de `signos_vitales` con `tomado_por` = dispositivo registrado y flag de origen |
| Laboratorios externos / PACS-RIS / HIS | Órdenes y resultados vía Integration Gateway (18) contra los contratos de eventos §10 — el modelo de órdenes ya contempla resultado adjunto |

---

## 13. Plan de implementación por fases

| Fase | Contenido | Depende de |
|---|---|---|
| **C-1 · Estructura real de la evolución** | Tabla `evoluciones` (migrando el JSON legado de `atenciones.observaciones`), `signos_vitales` estructurados con validación de rangos, catálogo CIE-10 importado + `diagnosticos` con principal obligatorio al firmar, hash de integridad en la firma | — |
| **C-2 · Inmutabilidad formal + lecturas** | Adendas (§3), bloqueo total de edición post-firma a nivel servicio, `accesos_clinicos` con motivo, vista "quién vio mi historia" para el paciente, acceso longitudinal del profesional (§7) | C-1 |
| **C-3 · Antecedentes + prescripciones** | `antecedentes` longitudinales + revisión por encuentro + sincronización de cortesía hacia 02; prescripciones estructuradas con fórmula PDF descargable (firma digitalizada del 03 PR-5) | C-1; 03 PR-5 para el render |
| **C-4 · Órdenes + incapacidades** | `ordenes_medicas` con ciclo de estados, incapacidades con certificado PDF, gestión de resultados como adjuntos, notificaciones asociadas | C-2 |
| **C-5 · Consentimientos + gestión documental + línea de tiempo** | Consentimientos clínicos con plantillas versionadas y firma en pantalla, UI de adjuntos sobre `documentos_clinicos`, línea de tiempo clínica del expediente, aportes del paciente | C-2 |
| **C-6 · Futuro** | Enchufes §12 (IA, OCR, dispositivos, integraciones externas) | Integration Gateway |

**Criterio de cierre por fase:** E2E clínico (crear→firmar→adendar→verificar
hash), prueba negativa de cada permiso, verificación de que ningún payload de
evento transporta contenido clínico, y validación de que el flujo de firma no
rompe la cadena BIFM/CQTP/ACE existente.

---

*Documento vivo del dominio 04. Laboratory (11), Pharmacy (10), Telemedicine (12)
y las plataformas de IA (13) deberán integrarse contra los contratos §10 y los
enchufes §12 sin modificar el núcleo documental.*
