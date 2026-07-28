# 🏗️ ARQUITECTURA.md — Mapa de Servicios VitaHome

> **Visión:** VitaHome evolucionará hacia una plataforma digital de salud completa.
> Durante el MVP y la versión 1.x el sistema es un **Monolito Modular** (PHP 8.x, MySQL,
> compatible con hosting compartido) con separación estricta de dominios. Cada servicio
> se diseña para poder extraerse después como microservicio **sin reescribir la lógica
> de negocio**.
>
> Este documento mapea las 20 plataformas objetivo contra el código actual:
> qué ya existe, dónde vive, qué es parcial y qué falta. Es el tablero de control
> de la evolución del producto.

**Convención de estado:**
✅ Implementado · 🟡 Parcial · ⬜ No iniciado · 📐 Diseñado · 🚫 Fuera de alcance del monolito (requiere proveedor externo)

> 🏛️ **La serie de diseño de dominios está COMPLETA** (10 documentos en
> [docs/dominios/](docs/dominios/)). El índice del corpus, la matriz de
> dependencias, los contratos de eventos y el gobierno arquitectónico viven en
> [docs/dominios/10-integracion-y-gobierno.md](docs/dominios/10-integracion-y-gobierno.md) —
> **toda funcionalidad nueva debe pasar su cuestionario de admisión (§7.1)**.

---

## 1. Core Platform Services → `identity-service`

> 📐 **Diseño detallado del dominio:** [docs/dominios/01-identidad.md](docs/dominios/01-identidad.md)
> (Identity, Authentication, Authorization RBAC y User Profile — con plan de implementación por fases I-1 a I-5).

| Servicio | Estado | Dónde vive hoy |
|---|---|---|
| Identity & Authentication | ✅ | `AuthService`, `AuthController`, rate limiting de login |
| Authorization (RBAC) | ✅ **configurable (Fase I-1)** | Catálogo de 51 permisos + 6 roles (`permisos`, `rol_permisos`, `usuario_roles`, `usuario_permisos`, migración 008), `AuthorizationService` (deny>grant>rol>default-deny), middleware `can:permiso` conviviendo con los de rol; módulo piloto: admin/usuarios |
| User Profile | ✅ | `usuarios` + `PerfilController` (paciente); admin `usuarios/ver` |
| Session Manager | ✅ | `core/Session.php` (cookies seguras, SameSite Strict) |
| Recovery Service | ✅ | `RecoveryService`, `PasswordResetService`, `password_reset_tokens` |
| Audit Service | ✅ | tabla `auditoria` + `Auditoria` model (usado en todos los dominios) |
| Notification Center | ✅ | **Ola 1:** `NotificationService` + tabla `notificaciones` + campana del navbar |
| File Storage | ✅ | `storage/` fuera del docroot (comprobantes, adjuntos) con rutas autenticadas |
| Configuration Service | 🟡 | `config/app.php` + tabla `configuracion` (sin servicio unificado de lectura) |
| Feature Flags | ⬜ | — |

## 2. Patient Platform → `patient-service`

> 📐 **Diseño detallado del dominio:** [docs/dominios/02-paciente.md](docs/dominios/02-paciente.md)
> (información no clínica del paciente, aseguramiento, fusión de duplicados — fases P-1 a P-5).

| Servicio | Estado | Dónde vive hoy |
|---|---|---|
| Patient Registration | ✅ | `AuthController::register` (solo pacientes) |
| Medical Profile | 🟡 | `pacientes` (tipo sangre, alergias, condiciones) — sin historial estructurado |
| Personal Information | ✅ | `PerfilPacienteService` |
| Family Members / Beneficiaries | ✅ | `beneficiarios` + gestión en perfil |
| Medical History Summary | 🟡 | Historial reciente en dashboard; sin vista consolidada de historias clínicas |
| Addresses | ✅ | `direcciones` + ciudades/departamentos/países |
| Geolocation | ⬜ | Sin lat/lng; el MCAI no usa distancia real |
| Emergency Contacts | ✅ | Campo en perfil del paciente |
| Payment Methods / Wallet / Loyalty / Memberships | ⬜ | (dominio `payment_*` huérfano podría ser la base de Wallet) |
| Appointment Requests | ✅ | `SolicitudService` + selector de slots reales |
| Surveys | ✅ | CQTP: `CalidadService`, `encuestas`, `respuestas_encuesta` |
| Rescheduling | ✅ | **Ola 1:** reprogramación con slots (estados sin asignar) |
| Cancellations | ✅ | **Ola 1:** cancelación con motivo (`motivos_cancelacion`) |
| Notifications | ✅ | **Ola 1:** in-app + email registrado (`notificaciones_email`) |

## 3. Professional Platform → `professional-service`

> 📐 **Diseño detallado del dominio:** [docs/dominios/03-profesional.md](docs/dominios/03-profesional.md)
> (ciclo de documentos con compuerta de aptitud, estado contractual vs. operativo — fases PR-1 a PR-5).

| Servicio | Estado | Dónde vive hoy |
|---|---|---|
| Professional Profile | ✅ | `profesionales` + alta por admin con perfil operativo completo |
| Medical License | ✅ | `registro_medico`; `documentos_profesional` para soportes |
| Certifications | 🟡 | Tabla `documentos_profesional` existe, sin UI |
| Specialties | ✅ | `profesional_especialidad` (28 especialidades seed) |
| Calendar / Availability / Working Hours | ✅ | `AvailabilityService`, `profesional_disponibilidad`, UI de disponibilidad |
| Vacations / Medical Leave / Schedule Blocking | ✅ | `profesional_bloqueos` (Vacaciones, Incapacidad, Bloqueo) |
| GPS Position | ⬜ | — |
| Performance Metrics | ✅ | ICV (`IcvService`), ranking en dashboard admin |
| Payroll Information | 🟡 | Liquidaciones por atención; sin nómina consolidada por periodo |
| Digital Signature | 🟡 | Firma de cierre de historia clínica (sellado lógico, sin firma criptográfica) |

## 4. Clinical Platform → `clinical-service`

> 📐 **Diseño detallado del dominio:** [docs/dominios/04-clinico.md](docs/dominios/04-clinico.md)
> (HCE inmutable con adendas y hash de integridad, CIE-10, prescripciones, órdenes, consentimientos clínicos, registro de lecturas — fases C-1 a C-6).

| Servicio | Estado | Dónde vive hoy |
|---|---|---|
| EMR / Medical Evolutions | 🟡 | `atenciones` (anamnesis, examen, diagnóstico, tratamiento) — 1 evolución por atención |
| Diagnoses | 🟡 | Texto libre; **sin catálogo ICD-10** |
| ICD-10 Catalog | ⬜ | — |
| Allergies | 🟡 | Campo texto en perfil paciente |
| Vital Signs | 🟡 | Texto libre en historia clínica (sin campos estructurados) |
| Prescriptions / Medication Catalog | ⬜ | — |
| Laboratory / Imaging Orders | ⬜ | — |
| Medical Attachments | 🟡 | Tabla `adjuntos_clinicos` existe, sin UI |
| Clinical Timeline | 🟡 | Historial de estados de solicitud; sin línea de tiempo clínica |
| Consent Forms / Digital Signatures / Medical Documents | ⬜ | — |

## 5. Appointment Platform → `appointment-service`

> 📐 **Diseño detallado del dominio (incluye §6 Dispatch, No Show y SLA):** [docs/dominios/05-operaciones.md](docs/dominios/05-operaciones.md)
> (máquina de estados reconciliada con En Camino/Llegó/No Show, dispatch por score explicable D1→D3, actas de novedad, semáforos SLA — fases O-1 a O-6).

| Servicio | Estado | Dónde vive hoy |
|---|---|---|
| Appointment Requests | ✅ | `SolicitudService` (triaje de red flags incluido) |
| Appointment Calendar | ✅ | Agenda del profesional (hoy/próximos) |
| Availability Engine | ✅ | `AvailabilityService::getSlotsDisponibles` + `estaDisponible` |
| Smart Matching | ✅ | `McaiService` (especialidad + modalidad + disponibilidad + ICV) |
| Appointment Assignment / Manual Assignment | ✅ | `CoordinadorService::asignarProfesionalManual` (con candados) |
| Auto Dispatch | ⬜ | Hoy la asignación siempre pasa por el coordinador (decisión de negocio actual) |
| Rescheduling | ✅ | **Ola 1** |
| Cancellations | ✅ | **Ola 1** |
| No Show Management | ⬜ | — |
| SLA Monitoring | 🟡 | "Tiempo en Estado" en monitor admin; sin umbrales/alarmas |
| Waiting List | ⬜ | — |

## 6. Dispatch Engine → `dispatch-engine`

| Servicio | Estado | Dónde vive hoy |
|---|---|---|
| Professional Matching | ✅ | MCAI (sin distancia geográfica) |
| Distance / ETA / GPS Routing / Traffic | ⬜🚫 | Requiere Google Maps u OSRM (Integration Platform) |
| Priority Engine / Availability Ranking | 🟡 | Ranking por ICV; sin priorización de solicitudes |
| Dynamic Reassignment | ✅ | `CoordinadorService::reasignar` |
| Coverage Validation | 🟡 | `profesional_ciudad` existe; validación por modalidad sí, por zona no |

## 7. Payment Platform → `payment-service`

> 📐 **Diseño detallado del ecosistema financiero (incluye §8 Financial y §9 Insurance):** [docs/dominios/06-financiero.md](docs/dominios/06-financiero.md)
> (estados de pago ampliados, reembolsos con doble control, cierres contables, rol Contabilidad, Insurance latente, destino del dominio `payment_*` — fases F-1 a F-6).

| Servicio | Estado | Dónde vive hoy |
|---|---|---|
| Payment Intent / Transaction | ✅ | `pagos` (intención + comprobante + verificación) |
| Payment Gateway | 🚫 (por decisión) | **El modelo actual es transferencia bancaria con aprobación manual** — la interface `PaymentGatewayInterface` queda para el futuro |
| Payment Methods | 🟡 | `metodos_pago` catálogo; el flujo activo es transferencia |
| Wallet / Refunds / Webhooks | 📐 | Dominio `payment_*` **designado oficialmente como sustrato multi-pasarela y Wallet** (decisión: 06-financiero.md §5); dormido hasta contratar la primera pasarela |
| Invoice Generation | ⬜ | — |
| Payment Reconciliation | 🟡 | Verificación manual del coordinador = conciliación 1 a 1 |
| Financial Ledger | ✅ | `ledger` append-only |

## 8. Financial Platform → `financial-service`

| Servicio | Estado | Dónde vive hoy |
|---|---|---|
| Medical Payroll / Settlements | ✅ | BIFM: `LiquidationService`, `liquidaciones` + **dispersión con referencia** |
| Commissions | ✅ | Split 80/20 (`BusinessConstants`), snapshot inmutable por solicitud |
| Taxes / Accounting | ⬜ | — |
| Financial Reports / Cash Flow / Revenue | 🟡 | Panel financiero admin (recaudo, margen, honorarios) |

## 9-12. Insurance / Pharmacy / Laboratory / Telemedicine

> 📐 **Diseños detallados:** Insurance en [docs/dominios/06-financiero.md](docs/dominios/06-financiero.md) §7;
> Pharmacy, Laboratory y Telemedicine en [docs/dominios/07-farmacia-laboratorio-telemedicina.md](docs/dominios/07-farmacia-laboratorio-telemedicina.md)
> (dominios de proceso aguas abajo del Clinical Service, feature flags independientes; orden recomendado TM-1 → LB-1 → PH-1).

⬜ **No implementadas.** Requieren terceros (aseguradoras, farmacias,
laboratorios, WebRTC). Decisiones clave ya tomadas: la toma de muestras
domiciliaria se programa como cita con la especialidad "Laboratorio Clínico"
existente (reutiliza todo el motor operativo), y la telemedicina TM-1 reemplaza
el enlace estático del profesional por salas por sesión con compuerta de
consentimiento.

## 13. Artificial Intelligence Platform

> 📐 **Diseño detallado del dominio:** [docs/dominios/08-inteligencia-artificial.md](docs/dominios/08-inteligencia-artificial.md)
> (AI Core como sustrato común multi-proveedor, la propuesta como ciudadano de primera clase con validación humana,
> triaje de dos capas — reglas deterministas + IA, Policy Guard de privacidad — fases IA-0 a IA-5).

⬜ **No implementada.** El triaje actual es por reglas (red flags) y se conserva
como capa de seguridad determinista permanente. Todo el dominio requiere
proveedor de modelos contratado (API keys vía Integration Gateway).

## 14. Notification Platform → `notification-service`

> 📐 **Diseño detallado (incluye §15 Analytics, §16 Operations y §17 Compliance):** [docs/dominios/09-transversales.md](docs/dominios/09-transversales.md)
> (multicanal sobre la base v2.1 con plantillas y preferencias, analítica orientada a eventos, centro de incidentes sobre `tickets_soporte`, compliance como gobierno de políticas y retención — fases N/A/OP/CO).

| Servicio | Estado | Dónde vive hoy |
|---|---|---|
| Email | 🟡 | `MailService` (registra en `notificaciones_email` + `mail.log`; falta SMTP real) |
| In-App Notifications | ✅ | **Ola 1:** `NotificationService` + campana del navbar |
| SMS / WhatsApp / Push | ⬜🚫 | Requieren proveedor (Twilio/Meta) |
| Appointment Reminders | ⬜ | Necesita cron (soportado en hosting compartido) |
| Marketing Campaigns | ⬜ | — |

## 15. Analytics Platform → `analytics-service`

🟡 Dashboards por rol + KPIs + ICV existen. Falta: constructor de reportes, exportes, warehouse.

## 16. Operations Platform → `operations-service`

🟡 Dashboard del coordinador + bandeja + alertas ✅. Tickets (`tickets_soporte` existe sin UI), incidentes, SLA con umbrales y workforce ⬜.

## 17. Compliance Platform → `compliance-service`

🟡 Auditoría global ✅, trazabilidad de estados ✅, sellado de historia clínica ✅.
Falta: consentimientos informados, retención legal, políticas Habeas Data/GDPR documentadas.

## 18. Integration Platform → `integration-gateway`

> 📐 **Diseño detallado:** [docs/dominios/10-integracion-y-gobierno.md](docs/dominios/10-integracion-y-gobierno.md) §1
> (interfaces por dominio + adapters intercambiables, vault de credenciales, webhook receiver, catálogo de integraciones).

⬜ Por diseño el monolito no depende de terceros. Cuando se contraten proveedores
(pasarela, mapas, WhatsApp, SMS) todos entran por un único módulo `app/integrations/`.

## 19. API Platform → `api-gateway`

> 📐 **Diseño detallado:** [docs/dominios/10-integracion-y-gobierno.md](docs/dominios/10-integracion-y-gobierno.md) §2-§4
> (API versionada /api/v1, tokens por Identity, scopes RBAC, rate limiting generalizado, health checks, feature flags).

🟡 Existen endpoints JSON internos (`api/paciente/slots`, `api/paciente/dashboard/status`).
Falta: API pública versionada, OAuth/API keys, rate limiting general, webhooks salientes.

## 20. Administration Platform → `admin-service`

| Servicio | Estado | Dónde vive hoy |
|---|---|---|
| User Management | ✅ | Listado, detalle, activar/desactivar, reset password, **alta de internos** |
| Role Management / Permission Management | 🟡 | Roles fijos en BD/config; sin UI de permisos granulares |
| Catalog Management | ⬜ | Especialidades/modalidades/tarifas solo por BD |
| System Parameters | 🟡 | `config/app.php` + tabla `configuracion` sin UI |
| Audit Viewer / Logs | 🟡 | Auditoría se escribe; falta visor UI |
| Feature Management | ⬜ | — |

---

# 📐 Reglas del Monolito Modular

Estas reglas mantienen los límites listos para la extracción futura:

1. **Toda lógica de negocio vive en `app/services/`** — los controladores solo orquestan
   HTTP y las vistas solo presentan. (Regla vigente, se respeta.)
2. **Un servicio no toca las tablas de otro dominio directamente**: cruza por el
   servicio dueño o por eventos. Excepciones actuales documentadas (consultas de
   lectura para dashboards).
3. **Comunicación entre dominios por `Core\EventBus`** cuando la operación es
   reacción (BIFM, CQTP, ACE, ICV ya funcionan así). Un evento = un contrato.
4. **Ids de negocio estables** (`codigo` de solicitud, referencias de pago) en todos
   los mensajes/notificaciones — nunca ids internos autoincrementales de cara al usuario.
5. **Nada de estado en memoria**: sesión en `core/Session`, todo lo demás en MySQL —
   así cualquier dominio puede moverse de servidor sin fricción.
6. **Nuevas integraciones externas** entran por `app/integrations/<proveedor>/` con
   una interface del dominio (ej. `PaymentGatewayInterface`) para poder cambiarlas.

### Nota sobre el stack

El documento de visión menciona *PHP 8.2, MySQL 8+, Bootstrap 5, jQuery*. El código
actual corre en PHP 8.0+ (XAMPP) con un **design system CSS propio + Vanilla JS** ya
consolidado (tokens, componentes, iconos SVG). Recomendación registrada: **no migrar
la UI a Bootstrap/jQuery** — sería reescribir la capa visual recién pulida sin ganancia
funcional; el stack propio ya cumple el requisito de hosting compartido. PHP 8.2 es
compatible con el código actual (subir la versión del runtime cuando el hosting lo dé).

---

# 🗺️ Roadmap por Olas

| Ola | Contenido | Plataformas | Estado |
|---|---|---|---|
| **1** | Notification Center in-app · Cancelación con motivos · Reprogramación con slots | 1, 2, 5, 14 | ✅ Implementada |
| **2** | Recordatorios de cita por cron · Configuration Service unificado + Feature Flags · Visor de auditoría admin | 1, 14, 20 | Pendiente |
| **3** | Adjuntos clínicos (UI) · Signos vitales estructurados · Catálogo ICD-10 · Línea de tiempo clínica | 4 | Pendiente |
| **4** | No-show + SLA con umbrales · Lista de espera · Priorización de solicitudes | 5, 6, 16 | Pendiente |
| **5** | Telemedicina MVP (enlaces virtuales + consentimiento) · Consentimientos informados | 12, 17 | Pendiente |
| **6** | SMTP real · Nómina consolidada por periodo · Exportes/reportes | 8, 14, 15 | Pendiente |
| **7+** | Wallet/reembolsos · Integraciones externas (pasarela, mapas, WhatsApp) · API pública | 7, 9-11, 13, 18, 19 | Requiere proveedores |

---

*Documento vivo: actualizar la columna de estado al cerrar cada ola.*
