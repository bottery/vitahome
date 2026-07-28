# 📣📊🧭🛡️ Dominio 09 — Servicios Transversales (Notification · Analytics · Operations · Compliance)

> **Documento de diseño — no contiene código.**
> La columna vertebral de comunicación, medición, supervisión y gobierno de
> VitaHome. Cuatro servicios que **todos** los demás dominios consumen y que
> ningún dominio reimplementa por su cuenta.
>
> Formato canónico de la serie ([01-identidad.md](01-identidad.md)): permisos
> `dominio.accion`, eventos con contrato, fases sin ruptura.

**Estado:** Diseño aprobado para implementación por fases (§6 de cada servicio).
**Futuros microservicios:** `notification-service`, `analytics-service`,
`operations-service`, `compliance-service`.

---

## 0. Reglas transversales del dominio

1. **Ningún servicio envía mensajes por su cuenta** — todo pasa por Notification.
2. **Ningún servicio implementa su propia auditoría** — todos escriben al Audit
   trail gobernado por Compliance (patrón ya vigente con la tabla `auditoria`).
3. **Todo evento relevante genera métrica** — Analytics escucha el EventBus;
   los dashboards se construyen desde eventos/agregados, no consultando en
   caliente a los módulos funcionales (§2.3 define la transición pragmática).
4. **Todo incidente es trazable y ningún registro de gobierno se elimina.**

---

# 1. NOTIFICATION SERVICE

## 1.1 Punto de partida — ventaja real

| Capacidad | Estado | Hoy vive en |
|---|---|---|
| Notificaciones in-app completas (campana, badge, leídas, 9+ eventos conectados) | ✅ v2.1 | `NotificationService`, `notificaciones` |
| Email con registro y plantillas | 🟡 | `MailService` + `notificaciones_email` + **`email_templates` (existe con variables, sin uso pleno)** — falta SMTP real |
| Preferencias por usuario | 📐 | Diseñadas en 01 §8 (`usuario_perfil.preferencias_notificacion`) |
| SMS / WhatsApp / Push / Web | ⬜ | Proveedores vía Integration Gateway (18) |
| Campañas y envíos manuales | ⬜ | Este diseño |

**Decisión:** el `NotificationService` v2.1 se eleva a plataforma multicanal —
no se reemplaza; se le añade la capa de despacho por canales.

## 1.2 Arquitectura de despacho

```
Dominio emisor ──► Notification Service
                     ├─ resuelve TIPO → plantilla (versionada) + prioridad
                     ├─ resuelve DESTINATARIO → preferencias + canales permitidos
                     ├─ crea el mensaje por canal:  [in-app] [email] [sms] [whatsapp] [push]
                     └─ despacha por Provider Adapters (Gateway 18)
                            └─ estados por mensaje: encolada → enviada → entregada → leída / fallida (reintentos)
```

- **Plantillas**: `email_templates` se generaliza a `plantillas_notificacion`
  (canal, código, asunto/título, cuerpo, variables, versión, activa). Editar una
  plantilla nunca reescribe mensajes ya enviados.
- **Preferencias**: el usuario activa/desactiva canales **por tipo** (ej. "citas
  por WhatsApp, pagos solo email"). Tipos **obligatorios** no silenciables:
  seguridad de cuenta (01 §9), cambios de cita inminentes, alertas clínicas.
  In-app siempre activo (es el registro).
- **Prioridades**: `critica` (todos los canales disponibles, inmediato) ·
  `alta` · `normal` · `baja` (agrupable en resumen diario).
- **Auditoría de entrega**: `notificaciones_envios` — mensaje, canal, proveedor,
  estados con timestamps, fallos y reintentos. Responde "¿le llegó?".
- **Envíos manuales y campañas** (coordinador/admin): mensaje a un usuario o a
  un segmento (rol, ciudad, pacientes con cita mañana…), con plantilla, registro
  de quién lo envió y a cuántos; consentimiento de comunicaciones (02) respetado
  para todo lo no operativo (marketing).

## 1.3 Permisos

`notifications.view_own` (implícito) · `notifications.configure_own`
(preferencias) · `notifications.send_manual` (coordinador) ·
`notifications.manage_campaigns` (admin) · `notifications.manage_templates`
(admin) · `notifications.configure_providers` (crítico, Superadmin) ·
`notifications.view_delivery` (coordinador/admin/auditor).

## 1.4 Eventos

**Emite:** `NotificationSent` / `NotificationDelivered` / `NotificationRead` /
`NotificationFailed` (mensaje_uuid, canal, tipo — nunca el contenido en el
payload). **Consume:** prácticamente todos los dominios (ya conectados in-app:
pagos, asignaciones, encuestas, liquidaciones, cancelaciones; se suman los de
04-08 según se activen).

## 1.5 Fases

| Fase | Contenido |
|---|---|
| **N-1** | SMTP real para `MailService` (cierra el pendiente histórico) + plantillas generalizadas sobre `email_templates` + estados de entrega |
| **N-2** | Preferencias por tipo/canal en el perfil (01 I-3) + prioridades + resumen diario de baja prioridad |
| **N-3** | Envíos manuales + campañas segmentadas con consentimiento |
| **N-4** | WhatsApp/SMS/Push vía Gateway (proveedores contratados); recordatorios de cita por cron |
| **Futuro** | Motor de campañas, segmentación avanzada, bots conversacionales (con IA 08) |

---

# 2. ANALYTICS SERVICE

## 2.1 Punto de partida

Dashboards por rol ✅ (admin ejecutivo + jerarquía v2.0, coordinador, ICV
ranking, panel financiero) — pero consultan **directo a las tablas**
funcionales. KPIs de IA, exportes, dashboards configurables y warehouse ⬜.

## 2.2 Modelo analítico

**`eventos_analiticos`** *(nueva — el hecho crudo)*: evento, dominio, entidad
uuid, dimensiones (ciudad, especialidad, modalidad, rol…), valor numérico
opcional, fecha. Poblada por un listener del EventBus — barata, append-only.

**`agregados_diarios`** *(nueva — la métrica servida)*: métrica, dimensiones,
fecha, valor. Calculada por cron nocturno (Ola 2) + refresco bajo demanda.
Los dashboards leen agregados; el detalle vive en los dominios dueños.

**Catálogo inicial de métricas** (del enunciado, todas calculables con eventos
ya existentes o diseñados): operativas (tiempos de asignación/llegada/atención/
cierre desde `solicitud_estados`, completadas, cancelaciones, no-show),
clínicas agregadas (consultas, especialidades top, fórmulas, órdenes — solo
conteos, jamás contenido), financieras (ingresos, reembolsos, aprobados/
rechazados, flujo de caja de 06), IA (uso, aceptación, ahorro — de 08 §9),
calidad (encuestas, NPS, ICV — ya calculado, se publica aquí).

## 2.3 Transición pragmática (regla "desde eventos, no consultas directas")

Los dashboards actuales que consultan directo **siguen funcionando** y migran
métrica a métrica hacia agregados: cada pantalla declara su fuente y la regla
aplica en serio para **métricas nuevas** — prohibido crear un KPI nuevo con
query directa a tablas funcionales. Así el principio se cumple sin congelar la
operación.

## 2.4 Consumo por rol

Coordinador → operativas y calidad; Contabilidad → financieras; Admin → todas;
**Dirección** (rol de lectura ejecutiva, variante del Auditor con
`analytics.view_executive`) → dashboards ejecutivos. Todo reporte exportable
(CSV/PDF) con permiso `analytics.export`, auditado con alcance.

**Permisos:** `analytics.view_operational` · `analytics.view_clinical_agg` ·
`analytics.view_financial` · `analytics.view_ai` · `analytics.view_quality` ·
`analytics.view_executive` · `analytics.configure_dashboards` ·
`analytics.export`.

## 2.5 Reglas y fases

Reglas: nunca dueño de datos maestros; solo información analítica; clínico
siempre agregado y sin contenido; dashboards configurables (layout por rol).

| Fase | Contenido |
|---|---|
| **A-1** | `eventos_analiticos` + listener del EventBus + `agregados_diarios` con cron |
| **A-2** | Dashboards configurables leyendo agregados + exportes auditados + rol Dirección |
| **A-3** | Migración de los dashboards existentes a agregados; métricas de IA y calidad |
| **Futuro** | Warehouse, BI, tiempo real, benchmark multi-sede, ML predictivo (con 08 §5.9) |

---

# 3. OPERATIONS SERVICE

## 3.1 Punto de partida

Bandeja del coordinador ✅, alertas ✅, actas de no-show 📐 (05 §7), SLA 📐
(05 §8), **`tickets_soporte` existe** (código, categoría, prioridad, respuesta)
sin UI. Incidentes formales, escalamiento, bitácora y supervisión ⬜.

## 3.2 El incidente — unidad de trabajo operativo

**`incidentes`** *(evolución de `tickets_soporte` hacia el centro operativo)*
| Campo | Notas |
|---|---|
| codigo, tipo | Catálogo: profesional_ausente, paciente_ausente, pago_inconsistente, direccion_erronea, falla_telemedicina, falla_laboratorio, falla_farmacia, falla_tecnica, queja_servicio, otro |
| origen | `manual` (coordinador/usuario) · `automatico` (§3.3) |
| entidad_relacionada | solicitud/pago/sesión/pedido (uuid) — el hilo con el caso real |
| responsable_id, estado | `abierto` → `en_gestion` → `escalado` → `resuelto` → `cerrado` (con evidencia) |
| prioridad, sla_respuesta | Semáforos del patrón 05 §8 aplicados al incidente |
| bitacora | Entradas cronológicas inmutables (quién, cuándo, qué hizo) — la historia del caso |
| evidencia_cierre | Obligatoria al cerrar (File Storage o referencia) |

**Relaciones definidas:** el **acta de no-show (05 §7) es un incidente
especializado** — comparte bitácora y escalamiento; los tickets de soporte del
usuario final entran como incidentes tipo `queja_servicio`/`falla_tecnica`
(reutiliza `tickets_soporte` como origen).

## 3.3 Incidentes automáticos

Eventos que abren incidente sin intervención humana: `SlaBreached` (05),
`ConnectionFailed` reiterado (07 TM), `PaymentRejected` ×N del mismo paciente,
`CertificationExpired` con citas futuras (03), `ClinicalIntegrityAlert` (04 —
prioridad crítica, escala directo a Admin + Compliance).

## 3.4 Escalamiento y supervisión

Cadena: Coordinador → Coordinador senior/otro → Admin; cada escalamiento
registra motivo y reinicia el SLA del nivel. **Rol Supervisor (futuro)**: se
define desde ya como rol RBAC componible (01 §6.3) con
`incidents.supervise`, `incidents.validate_closure`, `operations.audit` — sin
crear estructura nueva cuando llegue.

## 3.5 Permisos, eventos y fases

**Permisos:** `incidents.create` (todo rol interno; paciente crea vía soporte) ·
`incidents.manage` · `incidents.escalate` · `incidents.resolve` ·
`incidents.supervise` · `incidents.validate_closure` · `operations.view_metrics`
· `operations.configure` (procesos, SLA de incidentes, catálogos).

**Emite:** `IncidentCreated` / `IncidentEscalated` / `IncidentResolved` /
`IncidentClosed` / `SLAExceeded`. **Consume:** los detonantes §3.3 + eventos
operativos de 05/06/07.

| Fase | Contenido |
|---|---|
| **OP-1** | Centro de incidentes sobre `tickets_soporte` evolucionada: crear/gestionar/resolver con bitácora y evidencia; UI del coordinador |
| **OP-2** | Incidentes automáticos (§3.3) + escalamiento con SLA propio |
| **OP-3** | Tablero de supervisión + rol Supervisor + validación de cierres |
| **Futuro** | Monitoreo 24/7, gestión de crisis, optimización con IA (08 §5.4) |

---

# 4. COMPLIANCE SERVICE

## 4.1 Naturaleza — gobierna, no reimplementa

Compliance es **dueño de las políticas y verificador de su cumplimiento**; las
capacidades de registro ya viven distribuidas y correctas: `auditoria` (global,
usada por todos los dominios), `accesos_clinicos` (04), `historial_accesos`
(01), consentimientos (02 generales, 04 clínicos), inmutabilidad clínica y
financiera (04/06). Este servicio las consolida bajo un gobierno único.

## 4.2 Componentes

| Componente | Diseño |
|---|---|
| **Audit trail unificado** | La tabla `auditoria` se ratifica como registro central; se completa el estándar de campos del enunciado (dispositivo/navegador se añaden al patrón actor+IP+antes/después vigente). **Visor de auditoría** con filtros (usuario, entidad, rango, acción) para Admin/Auditor |
| **Inventario de consentimientos** | Vista consolidada de 02+04: qué aceptó cada usuario, qué versión, cuándo; re-aceptación al versionar (vigente por diseño 02 §9.8); tipos Habeas Data, tratamiento de datos, telemedicina, investigación, marketing |
| **Motor de retención** | `politicas_retencion`: tipo de artefacto → periodo → acción al vencer (`retener_siempre` · `archivar` · `eliminar_logico`). Presets legales Colombia: historia clínica **retener_siempre** (mín. 15 años, nunca se elimina — regla 04), financieros/auditoría 10 años, logs técnicos 1 año, comprobantes = periodo financiero. El motor **nunca elimina físicamente** artefactos clínicos ni de auditoría — solo archiva |
| **Verificador de integridad** | Tareas programadas que recalculan los hashes clínicos (04 §3), verifican que los periodos cerrados (06) sigan intactos y que la cadena de auditoría no tenga huecos → `ComplianceAlertCreated` ante anomalía |
| **Registro de riesgos** | `riesgos`: descripción, dominio, probabilidad×impacto, controles, dueño, revisión periódica — la base del gobierno de datos |
| **Políticas versionadas** | Toda política (seguridad 01 §9, privacidad IA 08 §4, grabación 07 §4.5, retención) vive versionada con vigencia y aprobador; `PolicyChanged` siempre auditado |

## 4.3 Permisos

`audit.view` / `access_log.view` / `clinical_access_log.view` (ya definidos) ·
`compliance.view_consents` · `compliance.manage_retention` (crítico) ·
`compliance.manage_policies` (crítico) · `compliance.manage_risks` ·
`compliance.run_integrity_check` · `compliance.export_evidence` (auditado con
alcance). **Auditor** ejerce aquí su rol pleno: todas las vistas, cero
escritura (garantía estructural 01 §6.3).

## 4.4 Eventos y fases

**Emite:** `AuditRegistered` (implícito en cada registro) · `ConsentSigned`
(consolidado de 02/04) · `PolicyChanged` · `RetentionApplied` ·
`ComplianceAlertCreated` · `IntegrityCheckCompleted`. **Consume:**
prácticamente todo el sistema (es el observador universal).

| Fase | Contenido |
|---|---|
| **CO-1** | Visor de auditoría con filtros (deuda de la Ola 2 original) + estándar de campos completado + inventario de consentimientos |
| **CO-2** | Motor de retención con presets legales + verificador de integridad programado |
| **CO-3** | Registro de riesgos + políticas versionadas con aprobación |
| **Futuro** | Normas internacionales, certificaciones, monitoreo continuo, gobierno integral del dato |

---

## 5. Relaciones y dependencias cruzadas

- **Notification** es consumido por todos; depende de Gateway (18) para canales
  externos y de Identity (01) para preferencias.
- **Analytics** escucha el EventBus completo; alimenta a los copilotos de IA
  (08 §5.4/5.5) y a Dirección.
- **Operations** orquesta las novedades de 05/06/07 y recibe alertas de
  integridad de Compliance.
- **Compliance** gobierna registros que viven en 01/02/04/06 y verifica su
  inmutabilidad; Auditor y Superadmin son sus actores principales.

---

*Documento vivo del dominio 09. Cierra la serie de servicios internos; los
dominios 18 (Integration Gateway), 19 (API Platform) y 20 (Administration)
completan el mapa en el siguiente diseño.*
