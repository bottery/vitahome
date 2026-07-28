# 🩺 Dominio 03 — Professional Service

> **Documento de diseño — no contiene código.**
> Administra el ciclo de vida completo de los profesionales de la salud que
> prestan servicios en VitaHome: perfil, credenciales profesionales,
> certificaciones, cobertura, estado contractual e indicadores.
> La información clínica que el profesional PRODUCE pertenece al Clinical
> Service; la disponibilidad la administra el Availability Service (ya operativo)
> — este dominio es su dueño funcional, no reimplementa su lógica.
>
> Formato canónico de la serie (dominio 01): permisos `dominio.accion`,
> eventos con contrato, fases sin ruptura.

**Estado:** Diseño aprobado para implementación por fases (§10).
**Futuro microservicio:** `professional-service`.

---

## 1. Frontera del dominio

| Pertenece al Professional Service | NO pertenece (y a quién sí) |
|---|---|
| Perfil profesional: profesión, especialidades, registro, tarjeta, experiencia | Cuenta, credenciales de acceso, roles → **Identidad (01)** |
| Certificaciones y documentos legales con verificación y vencimiento | Historias clínicas que escribe → **Clinical Service (04)** |
| Cobertura geográfica, modalidades, vehículo | Lógica de matching/despacho → **Dispatch Engine (06)** — consume la cobertura |
| Estado contractual (§6) y aptitud para atender | Cálculo del slot/agenda → **Availability Service** (dueño funcional: este dominio) |
| Tarifas del profesional | Liquidaciones y pagos → **Financial Platform (08)** — aquí solo referencia |
| KPIs, evaluaciones, calificaciones (vista) | Cálculo del ICV → **Calidad/CQTP** — aquí se consulta |
| Firma (imagen/sello para documentos) | Validez criptográfica de firma → **Compliance (17)** futuro |

---

## 2. Punto de partida — qué existe hoy

| Capacidad | Estado | Hoy vive en |
|---|---|---|
| Perfil profesional (registro médico, título, universidad, experiencia, biografía) | ✅ | `profesionales` |
| Alta por admin con perfil operativo completo | ✅ v2.0 | `AdminUsuariosService::crearUsuario` |
| Especialidades múltiples | ✅ | `profesional_especialidad` (28 en catálogo) |
| Subespecialidades | ⬜ | Extensión del catálogo (jerarquía padre-hijo) |
| Modalidades de atención | ✅ | `profesional_modalidad` (Domicilio/Consultorio/Virtual) |
| Tarifas por modalidad | ✅ | `tarifas` |
| Documentos legales con tipo, vencimiento y verificación | ✅ (sin UI) | `documentos_profesional` — enum ya incluye diploma, tarjeta_profesional, RETHUS, RUT, certificación, póliza |
| Disponibilidad semanal + bloqueos (vacaciones/incapacidad) | ✅ | `profesional_disponibilidad`, `profesional_bloqueos`, `AvailabilityService` |
| Cobertura por ciudad | ✅ (sin UI, sin uso en matching) | `profesional_ciudad` |
| Flags operativos | ✅ | `disponible`, `acepta_nuevas_solicitudes`, `perfil_completo` |
| Calificación promedio + ICV + ranking | ✅ | `IcvService`, encuestas CQTP |
| Consulta virtual (enlace) | ✅ campo | `enlace_consulta_virtual` |
| Vehículo, idiomas, estado contractual formal, firma | ⬜ | Este diseño |
| Autogestión del perfil por el profesional | ⬜ | Hoy solo gestiona disponibilidad; el perfil lo carga el admin |

**Lectura clave:** el esqueleto del dominio ya existe y es bueno. Lo que falta es
(a) la **autogestión** del profesional, (b) el **ciclo de verificación de
documentos con vencimientos** operando como compuerta de aptitud, y (c) formalizar
el **estado contractual**.

---

## 3. Modelo de datos objetivo

**`profesionales`** *(existente — se extiende)*
| Campo nuevo | Notas |
|---|---|
| uuid_publico | Identificador entre dominios |
| profesion | Catálogo (Medicina, Enfermería, Fisioterapia…) — la especialidad cuelga de la profesión |
| tarjeta_profesional_numero | Complementa `registro_medico` (RETHUS) |
| estado_contractual | Ver §6 — reemplaza el booleano implícito |
| foto_path | File Storage, ruta autenticada |
| fecha_ingreso | Inicio de la relación con VitaHome |

**`especialidades`** *(existente — se extiende)*: `especialidad_padre_id`
(subespecialidades como jerarquía de un nivel: Medicina Interna → Cardiología).

**`profesional_idiomas`** *(nueva)*: profesional_id, idioma, nivel.

**`profesional_vehiculo`** *(nueva — aplica a domicilio)*
| Campo | Notas |
|---|---|
| tipo | `moto` · `carro` · `bicicleta` · `transporte_publico` · `a_pie` |
| placa, soat_vencimiento | Insumo del Dispatch para ETA futuro; el SOAT entra al radar de vencimientos §5 |

**`documentos_profesional`** *(existente — se completa el ciclo)*
| Campo nuevo | Notas |
|---|---|
| estado | `pendiente` · `aprobado` · `rechazado` · `vencido` (deriva de fecha_vencimiento) |
| rechazado_motivo | Al rechazar, siempre con motivo |

**`profesional_evaluaciones`** *(nueva — evaluaciones internas, distintas de encuestas de pacientes)*
| Campo | Notas |
|---|---|
| profesional_id, evaluador_id, periodo, dimensiones, nota, comentarios | Evaluación operativa del coordinador (puntualidad, presentación, adherencia a protocolos) |

**Firma:** `firma_path` (imagen sello/firma manuscrita digitalizada) en
`profesionales`, usada para el render de documentos clínicos. La firma
criptográficamente vinculante queda explícitamente fuera (Compliance futuro).

---

## 4. Permisos del dominio (notación del dominio 01)

| Permiso | Descripción |
|---|---|
| `professionals.view_own` / `professionals.edit_own` | Autogestión: biografía, foto, idiomas, vehículo, datos de contacto. **No** puede editar: registro médico, tarjeta, especialidades (eso exige verificación) |
| `professionals.view` | Consulta administrativa |
| `professionals.create` / `professionals.edit` | Gestión administrativa completa |
| `professionals.activate` / `professionals.suspend` | Estado contractual |
| `professionals.approve_documents` | Aprobar/rechazar certificaciones y documentos |
| `professionals.manage_coverage` | Asignar ciudades de cobertura |
| `professionals.manage_specialties` | Modificar especialidades del profesional (con soporte documental) |
| `professionals.view_kpis` | Indicadores y evaluaciones |
| `professionals.evaluate` | Registrar evaluaciones internas |
| `professionals.export` | Exportación auditada |
| `certifications.upload_own` | El profesional sube sus documentos |
| `availability.manage_own` / `availability.view` | (ya definidos en 01) |
| `catalogs.manage` | (01) administra profesiones/especialidades/subespecialidades |

**Asignación a roles semilla:** Profesional → `*_own` + `certifications.upload_own`
+ `availability.manage_own` + `professionals.view_kpis` (los propios); Coordinador
→ view, create, edit, activate, suspend, approve_documents, manage_coverage,
manage_specialties, view_kpis, evaluate; Administrador → todo + export +
catálogos; Auditor → `professionals.view`.

---

## 5. Ciclo de verificación de documentos (compuerta de aptitud)

El corazón regulatorio del dominio: **ningún profesional atiende sin licencia
vigente verificada**.

```
Profesional sube documento ──► [Pendiente] ──(coordinador aprueba)──► [Aprobado]
                                   │                                     │
                                   └──(rechaza con motivo)──► [Rechazado]│
                                                                         ▼
                                              (fecha_vencimiento pasa) [Vencido]
```

- **Documentos obligatorios para estar Activo**: tarjeta profesional o RETHUS
  vigente (según profesión). Configurable por profesión en catálogo.
- **Radar de vencimientos** (tarea programada — Ola 2 de cron): notifica al
  profesional a 30/15/5 días del vencimiento; al vencer un documento
  obligatorio, el profesional pasa automáticamente a **Suspendido (por
  documentación)** y deja de ser elegible por MCAI/Dispatch.
- Toda aprobación/rechazo queda auditada con actor y motivo; re-subir un
  documento rechazado reinicia el ciclo.
- El paciente ve una insignia "Verificado" derivada de este ciclo — nunca los
  documentos.

---

## 6. Estados del profesional — dos planos separados

**Decisión de arquitectura:** la lista del enunciado mezcla dos naturalezas.
Se separan explícitamente para evitar un enum contradictorio:

### 6.1 Estado contractual (persistido, lo administra este dominio)

```
[Pendiente]──(documentos obligatorios aprobados + perfil completo)──►[Activo]
    │                                                                  │ ▲
    ▼                                                                  ▼ │
[Inactivo]◄──(retiro/fin de contrato; admin)              [Suspendido]──┘
                                                     (manual con motivo, o
                                                      automático por documentación §5)
```

| Estado | Elegible para asignación | Notas |
|---|---|---|
| Pendiente | No | Recién creado; completando perfil y documentos |
| Activo | Sí | Estado normal |
| Suspendido | No | Temporal: sanción, documentación vencida, decisión operativa. Con motivo y reversible |
| Inactivo | No | Fin de la relación; lógico, preserva historial y liquidaciones |

### 6.2 Estado operativo (derivado en tiempo real, NO se persiste como estado)

| Estado del enunciado | Cómo se resuelve |
|---|---|
| Vacaciones / Incapacidad | Ya existen como **bloqueos** (`profesional_bloqueos`) — son ausencias con rango de fechas, no estados de la entidad |
| Disponible / Ocupado | Se **calcula** al momento de consultar (Availability Service: rutina + bloqueos + agenda). Persistirlo generaría estados obsoletos |

La UI muestra un solo "semáforo" al coordinador componiendo ambos planos:
`Activo + sin bloqueo hoy + slot libre = Disponible`. El flag manual
`acepta_nuevas_solicitudes` (existente) se conserva como "pausa voluntaria".

---

## 7. Interacciones por rol (matriz funcional)

| Acción | Profesional | Coordinador | Admin |
|---|---|---|---|
| Editar biografía, foto, idiomas, vehículo, contacto | ✅ propio | ✅ | ✅ |
| Editar registro médico / tarjeta / especialidades | — (solicita con soporte) | ✅ | ✅ |
| Subir certificaciones y documentos | ✅ | ✅ | ✅ |
| Aprobar/rechazar documentos | — | ✅ | ✅ |
| Disponibilidad, horarios, bloqueos | ✅ propio (vigente) | ✅ ver; editar en excepción auditada | ✅ |
| Cobertura geográfica | propone | ✅ asigna | ✅ |
| Ver agenda propia | ✅ (vigente) | ✅ todas | ✅ |
| Ver KPIs/ICV/evaluaciones propios | ✅ | ✅ de todos | ✅ |
| Registrar evaluación interna | — | ✅ | ✅ |
| Activar / suspender / inactivar | — | ✅ (con motivo) | ✅ |
| Exportar | — | — | ✅ |
| Gestionar catálogos (profesiones, especialidades) | — | — | ✅ |

---

## 8. Eventos del dominio

### Emite

| Evento | Payload mínimo | Consumidores previstos |
|---|---|---|
| `ProfessionalCreated` | profesional_uuid, profesion, especialidades | Identidad (rol), Notification, Analytics |
| `ProfessionalUpdated` | profesional_uuid, campos cambiados | Auditoría, Analytics |
| `ProfessionalActivated` | profesional_uuid | MCAI/Dispatch (entra al pool elegible), Notification |
| `ProfessionalSuspended` / `ProfessionalDeactivated` | profesional_uuid, motivo, origen (manual/automático) | MCAI/Dispatch (sale del pool), Appointment (reasignar servicios futuros), Notification |
| `CertificationUploaded` | profesional_uuid, tipo_documento | Notification → coordinadores (cola de verificación) |
| `CertificationApproved` / `CertificationRejected` | profesional_uuid, tipo, actor, motivo | Notification → profesional; compuerta §5 |
| `CertificationExpiring` / `CertificationExpired` | profesional_uuid, tipo, fecha | Radar §5, suspensión automática |
| `AvailabilityUpdated` | profesional_uuid | (ya implícito hoy) Appointment/slots |
| `CoverageChanged` | profesional_uuid, ciudades | Dispatch Engine |
| `ProfessionalRated` | profesional_uuid, nueva_calificacion, icv | Analytics; ya ocurre vía `SurveyResponded`→ICV — se formaliza el nombre |

### Consume

| Evento | Reacción |
|---|---|
| `UserCreated` (alta admin, rol profesional) | Vincula/crea el expediente profesional (hoy ocurre en la misma transacción; el contrato queda listo para la separación) |
| `IdentityVerified` | Insumo del checklist para pasar a Activo |
| `AppointmentAssigned` | Actualiza carga de trabajo (KPI); notificación ya operativa v2.1 |
| `AppointmentCompleted` | Incrementa `total_atenciones` (vigente vía cierre clínico) |
| `PaymentSettled` (dispersión) | Refleja en su panel de liquidaciones; notificación ya operativa v2.1 |
| `PatientSuspended` | Si tenía servicios futuros con ese paciente, Appointment decide; este dominio solo refleja agenda |

---

## 9. Reglas de negocio

1. **Sin licencia vigente verificada no hay atención**: la compuerta §5 excluye
   del matching y bloquea la asignación manual (validación en servidor, no solo UI).
2. Toda certificación es verificable: quién la aprobó, cuándo, y su vigencia.
3. Toda modificación del expediente queda auditada (actor, antes/después).
4. Un profesional puede tener múltiples especialidades y subespecialidades,
   siempre con soporte documental aprobado para cada una.
5. Un profesional puede cubrir múltiples ciudades; el matching respeta cobertura
   + modalidad (la validación por ciudad se activa cuando Dispatch la consuma).
6. La disponibilidad es del Availability Service; este dominio jamás duplica su
   lógica — solo publica el estado contractual que la condiciona.
7. Estados operativos (Disponible/Ocupado) se derivan, nunca se persisten (§6.2).
8. La inactivación es lógica; liquidaciones e historial clínico producido
   permanecen intactos.
9. El profesional no edita sus propias credenciales profesionales verificadas;
   los cambios entran como solicitud con soporte y verificación.
10. Suspensión automática por documentación siempre notifica al profesional y a
    los coordinadores, y queda auditada con origen "sistema".

---

## 10. Plan de implementación por fases

| Fase | Contenido | Depende de |
|---|---|---|
| **PR-1 · Portal del profesional** | Pantalla "Mi Perfil" del profesional (autogestión §4): biografía, foto, idiomas, contacto, vehículo; visualización de su ICV/KPIs | Identidad I-3 (foto/perfil) deseable, no bloqueante |
| **PR-2 · Ciclo de documentos** | UI de carga de certificaciones (profesional) + cola de verificación (coordinador) sobre `documentos_profesional`; estados y motivos de rechazo | File Storage (patrón comprobantes, vigente) |
| **PR-3 · Compuerta de aptitud** | `estado_contractual` (migrando flags), documentos obligatorios por profesión, exclusión del matching sin licencia vigente, radar de vencimientos con notificaciones | PR-2 + cron (Ola 2) |
| **PR-4 · Cobertura y catálogos** | UI de cobertura por ciudad (`profesional_ciudad`), subespecialidades jerárquicas, catálogo de profesiones; Dispatch empieza a filtrar por ciudad | Catálogos admin |
| **PR-5 · Evaluaciones y firma** | Evaluaciones internas del coordinador, firma digitalizada para render de documentos clínicos, exportación | Clinical Service para el render (04) |

---

*Documento vivo del dominio 03. El Dispatch Engine (06) y el Clinical Service (04)
deberán consumir `estado_contractual` y la compuerta de aptitud definidas aquí.*
