# 🚑 Dominio 05 — Núcleo Operativo (Appointment · Availability · Dispatch · No Show · SLA)

> **Documento de diseño — no contiene código.**
> El sistema nervioso de la operación diaria: cómo se solicita, agenda, asigna,
> despacha, ejecuta y cierra una atención domiciliaria. Agrupa siete servicios
> con fronteras claras y un destino de extracción propio cada uno.
>
> Formato canónico de la serie ([01-identidad.md](01-identidad.md)): permisos
> `dominio.accion`, eventos con contrato, fases sin ruptura.

**Estado:** Diseño aprobado para implementación por fases (§12).
**Futuros microservicios:** `appointment-service`, `availability-service`, `dispatch-engine`.

---

## 0. El ciclo operativo completo

```
Solicitud → Validación (triaje) → Pago (transferencia + comprobante)
   → Aprobación manual (coordinador = autorización del servicio)
      → Asignación (Dispatch propone / coordinador confirma)
         → Despacho (en camino → llegó)
            → Atención (Clinical Service)
               → Cierre (firma clínica → BIFM → CQTP → ACE)
                  → Encuesta
```

Los tramos en **negrita operativa** que ya funcionan hoy: solicitud con triaje y
slots reales, pago por transferencia con aprobación manual, asignación manual
con MCAI, inicio/fin de atención, cierre automático ACE, encuesta CQTP,
cancelación y reprogramación (Ola 1). Este diseño completa el despacho físico
(en camino/llegó), el no-show, el SLA y la evolución del motor de asignación.

---

## 1. Punto de partida — qué existe hoy

| Servicio | Estado | Hoy vive en |
|---|---|---|
| Appointment (ciclo de la solicitud) | ✅ núcleo | `SolicitudService`, `solicitudes`, `tabla_estados`, historial `solicitud_estados` |
| Availability | ✅ | `AvailabilityService` (rutina semanal, bloqueos, slots, conflictos) |
| Dispatch (matching) | 🟡 | `McaiService`: especialidad + modalidad + disponibilidad + ranking ICV; siempre con confirmación del coordinador |
| Rescheduling | 🟡 | Ola 1: reprogramación de solicitudes sin asignar; falta con profesional asignado |
| Cancelaciones con motivo | ✅ | Ola 1 (`motivos_cancelacion`, antelación 24h, devoluciones) |
| No Show | ⬜ | Este diseño |
| SLA Monitoring | 🟡 | "Tiempo en estado" en monitor admin; sin umbrales, semáforos ni alertas |
| Route Management | ⬜ | Futuro (requiere proveedor de mapas) |
| Estados de despacho físico (en camino / llegó) | ⬜ | **Bug latente detectado**: el timeline del paciente trata el estado 5 como "en camino", pero en `tabla_estados` el 5 es "Pago Verificado" (sin uso real). Se sanea en §2 |

---

## 2. Máquina de estados canónica — reconciliación

**Decisión central del diseño.** Los 14 estados del enunciado se reconcilian con
los existentes en una sola máquina, distinguiendo **estados persistidos** de
**hechos registrados** (que no ameritan estado propio):

| Estado del enunciado | Resolución | id actual / nuevo |
|---|---|---|
| Solicitada | = momento de creación; persiste directamente como Pago Pendiente | (transición, no estado) |
| Pendiente de pago | ✅ existente | 4 |
| Pago en validación | **Derivado** (pago pendiente + comprobante subido) — vigente desde v2.0; no se persiste para no duplicar verdad | derivado |
| Pago aprobado | = instante de aprobación; la solicitud pasa directo a Pendiente de asignación | (transición) |
| Pendiente de asignación | ✅ existente ("Pendiente") | 1 |
| Profesional asignado | ✅ existente ("Aceptada") | 2 |
| **Profesional en camino** | **Nuevo estado persistido** | nuevo (22) |
| **Profesional llegó** | **Nuevo estado persistido** | nuevo (23) |
| Atención iniciada | ✅ existente ("En Curso") | 7 |
| Atención finalizada | ✅ existente ("Completada") | 8 |
| Cancelada | ✅ existente | 9 |
| Reagendada | **Hecho, no estado**: la solicitud conserva su estado y cambia fecha/hora; queda en historial + flag `veces_reprogramada` (así se implementó Ola 1 — se ratifica) | historial |
| **No Show** | **Nuevo estado persistido** + acta (§7) | nuevo (24) |
| Cerrada (ACE) | ✅ existente | 21 |

```
[4 Pago Pendiente]──comprobante──►(en validación)──aprueba──►[1 Pendiente asignación]
      │                                 │ rechaza (permanece en 4)
      │                                 ▼
      │                        [1]──asignar──►[2 Asignada]──en camino──►[22 En Camino]
      │                                 │                                   │
      ▼                                 ▼                                   ▼
  [9 Cancelada]◄───(políticas de cancelación §6)                    [23 Llegó]──iniciar──►[7 En Curso]
      ▲                                                                    │                  │
      └────────────[24 No Show]◄──acta de novedad (§7)◄────────────────────┘           firma clínica
                        │ resolución: reagendar (vuelve a 1/2) o cerrar                       ▼
                        ▼                                                            [8 Completada]──►[21 Cerrada/ACE]
```

**Correcciones que impone esta reconciliación:**
- Sanear el bug del timeline (estado 5 ≠ "en camino") mapeándolo al nuevo 22.
- "En Camino" y "Llegó" son opcionales por modalidad: telemedicina y consultorio
  saltan de Asignada a En Curso.
- Los estados nuevos se agregan a `tabla_estados` con ids nuevos —
  **nunca se renumeran los existentes** (hay historial y snapshots financieros).

**Atributos nuevos de la cita:** `prioridad` (`programada` · `prioritaria` ·
`urgente` — cambia el orden de las bandejas y los SLA §8), `coordinador_responsable_id`
(quién autorizó/asignó, hoy solo en historial), `veces_reprogramada`,
`tipo_convenio` (particular · empresarial futuro).

---

## 3. Appointment Service — responsabilidades y matriz

Dueño del ciclo de vida de la cita. No calcula disponibilidad (Availability),
no elige profesional (Dispatch), no contiene contenido clínico (Clinical).

| Acción | Paciente | Profesional | Coordinador | Admin |
|---|---|---|---|---|
| Solicitar cita (slots reales + triaje) | ✅ | — | ✅ en nombre del paciente | ✅ |
| Consultar estado/historial | ✅ propias | ✅ asignadas | ✅ todas | ✅ |
| Cancelar (con política §6) | ✅ | solicita novedad | ✅ | ✅ |
| Reprogramar | ✅ sin asignar; solicita si asignada | — | ✅ cualquier caso | ✅ |
| Confirmar recepción / aceptar / rechazar servicio | — | ✅ (§3.1) | — | — |
| Marcar en camino / llegué | — | ✅ | ✅ en su nombre (novedad) | — |
| Iniciar / finalizar atención | — | ✅ | — | — |
| Reportar novedad (no-show, incidente) | — | ✅ | ✅ | ✅ |
| Asignar / reasignar / forzar | — | — | ✅ | ✅ |
| Gestionar prioridades | — | — | ✅ | ✅ |
| Revertir estados (excepción) | — | — | — | ✅ auditado con motivo |
| Exportar / configurar parámetros | — | — | — | ✅ |

### 3.1 Aceptación del profesional — política explícita

Hoy la asignación manual deja la cita directamente en Asignada (el coordinador
ya negoció). Se formaliza como **política configurable**:
- `asignacion_directa` (default actual): el coordinador confirma → Asignada; el
  profesional puede **rechazar con motivo** dentro de una ventana (default 2 h,
  configurable) → vuelve a Pendiente de asignación + alerta al coordinador.
- `requiere_aceptacion` (futuro auto-dispatch): la propuesta llega al
  profesional, que acepta/rechaza en X minutos; sin respuesta → siguiente
  candidato del ranking.

---

## 4. Availability Service — completar el existente

Ya administra: rutina semanal, bloqueos (vacaciones/incapacidad/otro), slots
reales, conflictos de agenda. Se añade:

| Capacidad | Diseño |
|---|---|
| **Festivos** | Calendario de festivos (Colombia) como catálogo anual administrable; los slots excluyen festivos salvo que el profesional marque "atiendo festivos" |
| **Horarios especiales** | Excepciones puntuales por fecha que amplían o reducen la rutina (ej. "este sábado sí atiendo 8-12") — hoy solo existen bloqueos que restan |
| **Aprobación de ausencias largas** | Bloqueos > N días (default 3) pasan por aprobación del coordinador; incapacidad exige documento adjunto (File Storage). Bloqueos cortos siguen siendo autoservicio inmediato |
| **Protección de agenda comprometida** | Vigente (no se puede bloquear sobre cita asignada) — se conserva |
| **Disponibilidad en tiempo real** | Derivada, nunca persistida (ratifica dominio 03 §6.2) |

**Regla de oro que se ratifica:** Availability **nunca almacena citas** — solo
rutinas, excepciones y bloqueos; los conflictos se consultan contra Appointment.

---

## 5. Dispatch Engine — del MCAI al motor de scoring

**Filosofía:** el "Uber de VitaHome" con una diferencia deliberada — mientras el
pago sea por transferencia con aprobación manual, el humano (coordinador)
permanece en el circuito. El motor evoluciona en 3 niveles:

| Nivel | Comportamiento | Estado |
|---|---|---|
| **D1 — Ranking asistido** (hoy) | MCAI filtra candidatos aptos y los ordena; el coordinador elige y confirma | ✅ vigente |
| **D2 — Propuesta automática** | El motor pre-selecciona al mejor candidato con score explicable; el coordinador confirma con un clic (o cambia) | Diseño de esta fase |
| **D3 — Auto-dispatch** | Asignación sin intervención humana para citas estándar (feature flag por ciudad/especialidad); excepciones siempre al coordinador | Futuro |

### Score de asignación (D2) — fórmula explicable

`score = Σ (peso_i × factor_i)` con pesos configurables por el Admin:

| Factor | Fuente | Disponible |
|---|---|---|
| Aptitud dura (especialidad + modalidad + estado contractual + licencia vigente) | Dominio 03 — **filtro excluyente, no puntúa** | ✅ (licencia: PR-3) |
| Disponibilidad del slot | Availability | ✅ |
| Cobertura de ciudad | `profesional_ciudad` | ✅ tabla (activar filtro) |
| Calificación / ICV | CQTP | ✅ |
| Carga del día (citas ya asignadas) | Appointment | ✅ calculable |
| Equidad de reparto (rotación semanal) | Appointment | ✅ calculable |
| Experiencia (años, atenciones totales) | Dominio 03 | ✅ |
| Distancia / ETA / tráfico | GPS + proveedor de mapas | ⬜ futuro (Route §9) — el score funciona sin ellos y los incorpora como factores adicionales cuando existan |

**Explicabilidad obligatoria:** toda propuesta guarda su desglose de score
(por qué este profesional) — insumo de auditoría y de mejora del algoritmo.
Rechazos de propuesta (`DispatchRejected`) registran motivo para re-entrenar pesos.

---

## 6. Rescheduling Service — completar la Ola 1

| Caso | Política |
|---|---|
| Sin profesional asignado (estados 4, 1) | ✅ Autoservicio del paciente con slots reales (vigente) |
| **Con profesional asignado (2)** | Nuevo: el paciente **solicita** reprogramación → el sistema verifica si el mismo profesional tiene el nuevo slot: sí → reprograma directo y notifica; no → pasa a bandeja del coordinador con opciones (otro slot del mismo profesional / reasignar / rechazar solicitud). Respeta antelación mínima (24 h configurable) |
| Cambio de profesional sin cambio de horario | Reasignación del coordinador (vigente) — se registra como reprogramación de profesional |
| Iniciada por el profesional | El profesional no reprograma unilateralmente: **reporta novedad** y el coordinador decide |
| Límite antiabuso | `veces_reprogramada` con tope configurable (default 3); al exceder, solo coordinador |

Toda reprogramación registra: quién, cuándo, motivo, valores anterior→nuevo
(vigente desde Ola 1; se amplía con el actor coordinador/profesional).

---

## 7. No Show Service — acta de novedad

Un no-show **no es una cancelación**: la cita llegó a su ventana de ejecución y
no pudo ejecutarse. Modelo:

**`actas_no_show`** *(nueva)*
| Campo | Notas |
|---|---|
| solicitud_id, reportado_por, rol_reportante | Profesional en sitio o coordinador |
| motivo | Catálogo: `paciente_ausente` · `profesional_ausente` · `direccion_incorrecta` · `cancelacion_tardia` · `emergencia` · `clima` · `incidente_operativo` |
| responsable | `paciente` · `profesional` · `plataforma` · `fuerza_mayor` — lo determina el coordinador al resolver |
| evidencia | Fotos/documentos vía File Storage (patrón comprobantes); geolocalización y hora del reporte si el dispositivo la aporta |
| observaciones, reportado_en | |
| resolucion | `reagendada` · `cerrada_con_devolucion` · `cerrada_sin_devolucion` · `en_disputa` |
| resuelto_por, resuelto_en | |

**Flujo:** profesional (o coordinador) reporta → cita pasa a estado **No Show
(24)** → bandeja del coordinador ("novedades por resolver") → el coordinador
determina responsable y resolución → consecuencias:
- Paciente ausente: política de cobro configurable (retener % / devolución
  parcial); devoluciones siempre por el circuito manual vigente.
- Profesional ausente: alerta a coordinación, impacta evaluación interna
  (dominio 03 §evaluaciones) y su elegibilidad si es reincidente.
- Todas: notificaciones a ambas partes + auditoría completa.

---

## 8. SLA Monitoring — del historial a los semáforos

La materia prima ya existe: `solicitud_estados` guarda cada transición con
timestamp. El servicio la convierte en indicadores:

| Métrica | Medida entre | SLA default (configurable) |
|---|---|---|
| Tiempo a verificación de pago | comprobante subido → aprobado/rechazado | 4 h hábiles |
| Tiempo a asignación | pago aprobado → profesional asignado | 8 h hábiles |
| Antelación de confirmación | asignación → inicio programado | ≥ 12 h |
| Puntualidad de llegada | hora programada → Llegó | +15 min tolerancia |
| Duración de atención | En Curso → Completada | según especialidad |
| Tiempo a cierre administrativo | Completada → Cerrada | 24 h |

- **Semáforos** en las bandejas (verde/ámbar/rojo por % del SLA consumido) y
  columna "vence en" ordenable — el coordinador trabaja por urgencia real.
- **Alertas**: al 80% del SLA → notificación al coordinador responsable; al
  100% → alerta a todos los coordinadores + registro de incumplimiento.
- Los incumplimientos alimentan Analytics (15) y Operations (16); las citas
  `prioritaria`/`urgente` usan SLA reducidos (ej. 50%).

---

## 9. Route Management — diseño mínimo diferido

Depende de proveedor de mapas (Integration Gateway 18). Se fija desde ya:
- Las **coordenadas** viven en `direcciones` (02 P-1) — el dato se captura antes
  de que exista el motor.
- Contrato futuro: `RouteEstimated` (solicitud, eta_minutos, distancia_km) como
  factor adicional del score D2 y del timeline del paciente ("llega en ~15 min").
- Optimización multi-visita (rutas del día del profesional) queda para cuando
  exista volumen que lo justifique.

---

## 10. Permisos del dominio (notación del dominio 01)

| Permiso | Descripción |
|---|---|
| `appointments.request` / `view_own` / `cancel_own` / `reschedule_own` | (ya definidos en 01) |
| `appointments.request_reschedule` | Solicitar reprogramación de cita asignada (§6) |
| `appointments.view_all` / `assign` / `reassign` | (ya definidos) |
| `appointments.force_assign` | Forzar asignación saltando advertencias del motor (no salta filtros duros de aptitud) |
| `appointments.set_priority` | Cambiar prioridad de una cita |
| `appointments.revert_state` | Revertir estados (solo Admin, siempre con motivo) |
| `appointments.report_progress` | Marcar en camino / llegué / novedades (profesional) |
| `appointments.accept` / `appointments.reject_assignment` | Aceptar/rechazar servicio asignado (§3.1) |
| `noshow.report` / `noshow.resolve` / `noshow.view` | Actas de novedad (§7) |
| `availability.manage_own` / `availability.view` | (ya definidos) |
| `availability.manage` / `availability.approve_leave` | Editar disponibilidad ajena / aprobar ausencias largas |
| `dispatch.configure` | Pesos del score, niveles D1-D3, ventanas de aceptación |
| `sla.view` / `sla.configure` | Tableros y umbrales |
| `appointments.export` | Exportación auditada |

**Roles semilla:** Paciente → own + request_reschedule; Profesional →
report_progress, accept/reject_assignment, noshow.report, availability.manage_own;
Coordinador → view_all, assign, reassign, force_assign, set_priority,
noshow.resolve/view, availability.manage/approve_leave, sla.view; Administrador
→ todo + revert_state, dispatch.configure, sla.configure, export; Auditor →
view_all, noshow.view, sla.view (lectura).

---

## 11. Eventos del dominio

### Emite

| Evento | Payload mínimo | Consumidores |
|---|---|---|
| `AppointmentCreated` | solicitud_uuid, especialidad, modalidad, prioridad | Dispatch (precalienta candidatos), Notification, Analytics |
| `AppointmentUpdated` / `AppointmentRescheduled` | solicitud_uuid, cambios, actor | Notification (ya operativa), Availability |
| `AppointmentCancelled` | solicitud_uuid, motivo, responsable | Ya operativa (Ola 1): libera agenda, devoluciones |
| `AppointmentAssigned` | solicitud_uuid, profesional_uuid, score_desglose | Notification (v2.1), Clinical (§04 autoriza acceso), Professional (carga) |
| `ProfessionalEnRoute` / `ProfessionalArrived` | solicitud_uuid, timestamp, geo? | Timeline del paciente, SLA |
| `AppointmentStarted` / `AppointmentCompleted` | solicitud_uuid, atencion_id | Clinical (abre/cierra encuentro — contrato vigente) |
| `AppointmentClosed` | solicitud_uuid | ACE vigente |
| `AppointmentNoShow` / `NoShowResolved` | solicitud_uuid, motivo, responsable, resolucion | Notification, Financial (devoluciones), Professional (evaluación) |
| `DispatchProposed` / `DispatchCompleted` / `DispatchRejected` | solicitud_uuid, profesional_uuid, score, motivo_rechazo | Coordinación, mejora del algoritmo |
| `SlaBreached` / `SlaWarning` | solicitud_uuid, métrica, umbral | Notification → coordinadores, Operations, Analytics |
| `AvailabilityUpdated` / `AvailabilityBlocked` / `VacationApproved` / `ScheduleChanged` | profesional_uuid, rango | Dispatch, slots del paciente |

### Consume

| Evento | Reacción |
|---|---|
| `PaymentApproved` (aprobación manual vigente) | Cita → Pendiente de asignación; arranca SLA de asignación |
| `PaymentRejected` | Permanece en Pago Pendiente; notifica (vigente) |
| `ProfessionalSuspended` / `Deactivated` (03) | Citas futuras del profesional → bandeja de reasignación urgente |
| `CertificationExpired` (03) | Sale del pool de Dispatch inmediatamente |
| `PatientSuspended` (02) | Bloquea nuevas solicitudes; las activas a decisión del coordinador |
| `ClinicalRecordSigned` (04) | Cierra atención (cadena vigente BIFM/CQTP/ACE) |
| `GPSUpdated` (futuro) | Actualiza ETA y factores del score |

---

## 12. Reglas de negocio

1. Ningún profesional recibe dos citas superpuestas (vigente:
   `findConflictosAgenda` + locks pesimistas — se ratifica como invariante).
2. Ninguna cita inicia sin profesional asignado, ni se asigna sin pago aprobado
   (vigente; las "políticas especiales" del enunciado = permiso
   `appointments.force_assign` con excepción auditada de pago para convenios
   empresariales futuros, tras configuración explícita del Admin).
3. Ninguna cita finaliza sin evolución clínica firmada (vigente: el cierre ES la
   firma — se ratifica).
4. Toda asignación es trazable con su desglose de score (§5).
5. Toda reprogramación/cancelación registra actor y motivo (vigente, se amplía §6).
6. Los estados nuevos (22, 23, 24) se agregan al catálogo sin renumerar los
   existentes; el historial es intocable.
7. El no-show siempre produce acta con responsable y resolución; sin acta
   resuelta la cita no puede cerrarse.
8. La lógica de asignación permanece en su servicio (hoy `McaiService`), separada
   del Appointment Service — condición para su evolución D2/D3 y extracción futura.
9. Availability nunca persiste citas ni estados operativos derivados.
10. Todo cambio operativo audita: actor, IP, antes/después (patrón vigente).

---

## 13. Plan de implementación por fases

| Fase | Contenido | Depende de |
|---|---|---|
| **O-1 · Estados de despacho + saneo** | Estados 22/23/24 en catálogo; botones "En camino"/"Llegué" del profesional (con timestamp); corrección del bug del timeline (estado 5); timeline del paciente con los nuevos pasos | — |
| **O-2 · No Show** | `actas_no_show` + catálogo de motivos + evidencia (File Storage) + bandeja "novedades por resolver" del coordinador + consecuencias y notificaciones | O-1 |
| **O-3 · SLA Monitoring** | Cálculo sobre `solicitud_estados`, umbrales configurables, semáforos en bandejas, alertas 80%/100%, prioridades de cita (`prioritaria`/`urgente`) con SLA reducido | Config Service (Ola 2) |
| **O-4 · Rescheduling completo + aceptación** | Solicitud de reprogramación con profesional asignado (§6), ventana de rechazo del profesional (§3.1), tope antiabuso | O-1 |
| **O-5 · Dispatch D2** | Score explicable con pesos configurables, propuesta automática 1-clic, registro de desglose y rechazos; festivos y horarios especiales en Availability; filtro de cobertura por ciudad | 03 PR-3/PR-4 |
| **O-6 · Futuro** | D3 auto-dispatch (feature flag), Route Management con proveedor de mapas, GPS del profesional | Integration Gateway |

**Criterio de cierre por fase:** E2E extendido con los nuevos estados, prueba
negativa de permisos, verificación de invariantes (§12.1-3) bajo concurrencia,
y semáforos SLA validados contra datos históricos reales.

---

*Documento vivo del dominio 05. El Dispatch D2/D3 consume la compuerta de
aptitud (03 §5) y la cobertura (03 PR-4); Route Management espera coordenadas
de (02 P-1) y proveedor del Integration Gateway (18).*
