# 🏥 VitaHome

**Plataforma de atención médica domiciliaria** — conecta pacientes con profesionales de la salud para servicios a domicilio, consultorio o virtuales, con operación coordinada y trazabilidad completa.

> PHP 8 · MVC propio (sin framework) · MySQL/MariaDB · Vanilla JS · Diseñado para XAMPP y hosting compartido

**Estado actual — v2.34 (01/08/2026):** 42 fases del corpus de arquitectura
implementadas · 40 migraciones · 7 roles operativos · E2E con **292 checks**
en verde · **PWA instalable** (service worker + offline) · dominios
**Compliance y Paciente COMPLETOS** · Identidad I-1…I-3 · Analytics +
Centro de incidentes operando. Los servicios complementarios (telemedicina,
laboratorio, farmacia) están construidos y **apagados por feature flag** —
lanzamiento por etapas: primero lo médico. Backlog en [TAREAS.md](TAREAS.md).

> 💻 **¿Vas a montar el proyecto en otro computador?** Sigue
> [docs/GUIA_MIGRACION_EQUIPO.md](docs/GUIA_MIGRACION_EQUIPO.md) — incluye
> el dump completo de la BD (`database/vitahome_dump.sql`) con datos y
> usuarios de prueba listos.

---

## ✨ ¿Qué hace?

El ciclo de vida completo de un servicio médico, de punta a punta:

```
Paciente elige un horario disponible real → Transfiere y sube comprobante
    → Coordinador verifica el pago y AUTORIZA el servicio (aprobación manual)
        → Coordinador asigna profesional (MCAI)
            → Profesional atiende y firma la Historia Clínica
                → Automáticamente: Liquidación (BIFM) + Encuesta (CQTP) + Cierre (ACE)
                    → Admin dispersa los honorarios al profesional
```

### 💸 Modelo de pago: transferencia bancaria con verificación manual

No hay pasarela de pago. El flujo real de dinero es:

1. **Paciente**: al confirmar la solicitud ve los datos bancarios de VitaHome
   (configurables en `config/app.php`, clave `banco`), transfiere el valor exacto
   usando el código de la solicitud como referencia y **sube el comprobante**
   (imagen o PDF, máx. 5 MB). Puede reemplazarlo si se equivocó.
2. **Coordinador**: en su Bandeja ve el monto esperado, la referencia y el
   comprobante (clic para ampliar). Con **un solo clic aprueba el pago y
   autoriza el servicio** (o lo rechaza indicando el motivo). El paciente es
   notificado por correo en ambos casos.
3. **Regla dura**: sin pago verificado no se puede asignar profesional
   (bloqueado en la interfaz y en el servidor).
4. Los comprobantes se guardan **fuera del docroot** (`storage/comprobantes/`)
   y solo se sirven por una ruta autenticada (dueño, coordinador o admin).

### Por rol

| Rol | Capacidades |
|---|---|
| 🧑 **Paciente** | Dashboard con estado en vivo, solicitar servicio eligiendo **solo horarios con disponibilidad real** y viendo el **precio antes de confirmar**, checkout por transferencia con comprobante, **reprogramar y cancelar con motivo**, historial, encuestas de calidad, perfil con dependientes y direcciones |
| 🩺 **Profesional** | Agenda (hoy/próximos), despacho **"Voy en camino"/"Llegué"** con aviso al paciente, reporte de **no-show con evidencia**, gestión de disponibilidad y bloqueos, **subida de certificaciones** (ciclo de verificación), historia clínica estructurada (signos vitales con IMC, **diagnósticos CIE-10**, firma con hash de integridad, **adendas** post-firma) |
| 🗂️ **Coordinador** | Centro operativo con KPIs, **Bandeja de Trabajo** (verificar transferencias con evidencia, autorizar servicios, asignar/reasignar con recomendador MCAI), **Novedades** (resolver actas de no-show con responsable y desenlace), **cola de verificación de documentos**, Centro de Alertas priorizado |
| 👑 **Admin** | Dashboard ejecutivo con jerarquía "Requiere Atención", **alta de profesionales y coordinadores** (con contraseña temporal y perfil operativo completo), panel financiero con **dispersión de honorarios** (marcar liquidaciones pagadas con referencia), monitor de solicitudes, gestión de usuarios, ranking ICV, auditoría |

### 🏛️ Arquitectura de dominios (serie de diseño completa)

VitaHome es un **Monolito Modular** con separación estricta de dominios,
diseñado para evolucionar a microservicios cuando el negocio lo justifique.
La arquitectura completa está documentada en un corpus normativo de 11 documentos:

| Documento | Contenido |
|---|---|
| [ARQUITECTURA.md](ARQUITECTURA.md) | Mapa maestro de las 20 plataformas y gap analysis contra el código |
| [docs/dominios/01-identidad.md](docs/dominios/01-identidad.md) | Identity, Authentication, **RBAC configurable**, perfil (fases I-1…I-5) |
| [docs/dominios/02-paciente.md](docs/dominios/02-paciente.md) | Patient Service: aseguramiento, fusión de duplicados (P-1…P-5) |
| [docs/dominios/03-profesional.md](docs/dominios/03-profesional.md) | Professional Service: compuerta de aptitud documental (PR-1…PR-5) |
| [docs/dominios/04-clinico.md](docs/dominios/04-clinico.md) | HCE inmutable con adendas, CIE-10, prescripciones, órdenes (C-1…C-6) |
| [docs/dominios/05-operaciones.md](docs/dominios/05-operaciones.md) | Citas, disponibilidad, dispatch por score, no-show, SLA (O-1…O-6) |
| [docs/dominios/06-financiero.md](docs/dominios/06-financiero.md) | Pagos, reembolsos, cierres contables, Insurance latente (F-1…F-6) |
| [docs/dominios/07-farmacia-laboratorio-telemedicina.md](docs/dominios/07-farmacia-laboratorio-telemedicina.md) | Extensión clínica tras feature flags (TM/LB/PH) |
| [docs/dominios/08-inteligencia-artificial.md](docs/dominios/08-inteligencia-artificial.md) | AI Core, propuestas con validación humana, triaje 2 capas (IA-0…IA-5) |
| [docs/dominios/09-transversales.md](docs/dominios/09-transversales.md) | Notificaciones multicanal, analítica, incidentes, compliance (N/A/OP/CO) |
| [docs/dominios/10-integracion-y-gobierno.md](docs/dominios/10-integracion-y-gobierno.md) | Gateways, contrato de eventos, roadmap de migración, **gobierno** |

> ⚖️ **Gobierno arquitectónico:** toda funcionalidad nueva debe pasar el
> cuestionario de admisión del documento 10 (§7.1) antes de implementarse.
> Regla de oro: si cabe en un dominio existente, no se crea un servicio nuevo.

**Ruta crítica de implementación:** `I-1 (RBAC)` ✅ → `Config + Feature Flags + cron` ✅
→ `O-1 / C-1 / N-1` ✅ → `O-2 / C-2 / P-1 / PR-2` ✅ → `PR-3 / O-3` ✅ → `F-1 / F-2` ✅
→ `C-3` ✅ → `PR-1 / N-2` ✅ → `C-4` ✅ → `O-4` ✅ → `C-5` ✅ → `N-3` ✅
→ `F-3` ✅ → `F-4` ✅ → `O-5` ✅ → `CO-1` ✅ → `CO-2` ✅ → `P-2` ✅ → `TM-1` ✅
→ `LB-1` ✅ → `PH-1` ✅ → `P-3` ✅ (detalle en el registro de cambios
v2.2–v2.24 más abajo). Los dominios clínico (C-1…C-5), financiero (F-1…F-4) y
de operaciones (O-1…O-5) están completos en su tramo implementable; Compliance
tiene retención e integridad operando y el **dominio 07 está completo en nivel
1** (telemedicina + laboratorio + farmacia). **Lanzamiento por etapas**: el
trío complementario está construido pero APAGADO por defecto — se enciende por
servicio desde Admin → Feature Flags cuando el negocio lo lance (primero lo
médico, luego lo complementario). Siguientes fases candidatas: P-4 (familiares
autorizados + fusión de duplicados), CO-3 (riesgos + políticas versionadas),
I-2 (estados de cuenta + sesiones).

### Motores automáticos (bus de eventos)

- **BIFM** — al cerrar una atención genera la liquidación con snapshot financiero inmutable (80% profesional / 20% plataforma) y asiento en ledger append-only.
- **CQTP** — genera encuestas de calidad bidireccionales (paciente ↔ profesional) con expiración de 72h.
- **ICV** — índice de calidad 0-100 por profesional; se recalcula al responder cada encuesta y alimenta al recomendador MCAI.
- **ACE** — cierre administrativo automático cuando los ciclos clínico, financiero y de calidad concluyen.

---

## 🚀 Instalación (desarrollo local)

Requisitos: [XAMPP](https://www.apachefriends.org/) con PHP 8.0+ y MySQL/MariaDB.

1. **Clonar en el docroot:**
   ```bash
   cd C:\xampp\htdocs
   git clone <url-del-repo> VitaHome
   ```

2. **Crear la base de datos y cargar el esquema:**
   ```bash
   mysql -u root -e "CREATE DATABASE vitahome_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -u root vitahome_db < database/schema.sql
   mysql -u root vitahome_db < database/seeds.sql
   mysql -u root vitahome_db < database/test_seeds.sql
   ```

3. **Aplicar las migraciones** (en orden):
   ```bash
   mysql -u root vitahome_db < database/migrations/002_payment_domain.sql
   mysql -u root vitahome_db < database/migrations/003_agenda_domain.sql
   mysql -u root vitahome_db < database/migrations/003_solicitudes_profesional_nullable.sql
   mysql -u root vitahome_db < database/migrations/004_epic07_calidad_icv.sql
   mysql -u root vitahome_db < database/migrations/005_ledger_foundation.sql
   mysql -u root vitahome_db < database/migrations/006_financial_alignment.sql
   mysql -u root vitahome_db < database/migrations/007_notificaciones_inapp.sql
   mysql -u root vitahome_db < database/migrations/008_rbac_base.sql
   mysql -u root vitahome_db < database/migrations/009_config_flags_cron.sql
   mysql -u root vitahome_db < database/migrations/010_estados_despacho.sql
   mysql -u root vitahome_db < database/migrations/011_clinico_estructurado.sql
   mysql -u root vitahome_db < database/migrations/012_no_show.sql
   mysql -u root vitahome_db < database/migrations/013_adendas_accesos.sql
   mysql -u root vitahome_db < database/migrations/014_paciente_contactos.sql
   mysql -u root vitahome_db < database/migrations/015_documentos_profesional.sql
   mysql -u root vitahome_db < database/migrations/016_aptitud_sla.sql
   mysql -u root vitahome_db < database/migrations/017_pagos_reembolsos.sql
   mysql -u root vitahome_db < database/migrations/018_antecedentes_prescripciones.sql
   mysql -u root vitahome_db < database/migrations/019_perfil_profesional_preferencias.sql
   mysql -u root vitahome_db < database/migrations/020_ordenes_incapacidades.sql
   mysql -u root vitahome_db < database/migrations/021_reprogramacion_completa.sql
   mysql -u root vitahome_db < database/migrations/022_consentimientos_clinicos.sql
   mysql -u root vitahome_db < database/migrations/023_campanias_notificacion.sql
   mysql -u root vitahome_db < database/migrations/024_contabilidad_f3.sql
   mysql -u root vitahome_db < database/migrations/025_conciliacion_cierres.sql
   mysql -u root vitahome_db < database/migrations/026_dispatch_d2.sql
   mysql -u root vitahome_db < database/migrations/027_compliance_co1.sql
   mysql -u root vitahome_db < database/migrations/028_compliance_co2.sql
   mysql -u root vitahome_db < database/migrations/029_aseguramiento_p2.sql
   mysql -u root vitahome_db < database/migrations/030_telemedicina_tm1.sql
   mysql -u root vitahome_db < database/migrations/031_laboratorio_lb1.sql
   mysql -u root vitahome_db < database/migrations/032_farmacia_ph1.sql
   mysql -u root vitahome_db < database/migrations/033_paciente_p3.sql
   mysql -u root vitahome_db < database/migrations/034_compliance_co3.sql
   mysql -u root vitahome_db < database/migrations/035_paciente_p4.sql
   mysql -u root vitahome_db < database/migrations/036_coordinador_crea_profesionales.sql
   mysql -u root vitahome_db < database/migrations/037_identidad_i2.sql
   mysql -u root vitahome_db < database/migrations/038_identidad_i3.sql
   mysql -u root vitahome_db < database/migrations/039_analytics_incidentes.sql
   mysql -u root vitahome_db < database/migrations/040_paciente_p5.sql
   ```

   > 🚀 **Atajo**: en lugar del schema + 40 migraciones, restaura
   > `database/vitahome_dump.sql` (todo aplicado + datos de prueba) —
   > ver [docs/GUIA_MIGRACION_EQUIPO.md](docs/GUIA_MIGRACION_EQUIPO.md).

   > ⚠️ En Windows/PowerShell ejecuta siempre `mysql` con
   > `--default-character-set=utf8mb4` al cargar archivos SQL: sin ese flag
   > los acentos de los seeds quedan doble-codificados (mojibake).

4b. **Programar el cron** (expiración de pagos, recordatorios de cita, futuros radares):

   ```bash
   C:\xampp\php\php.exe C:\xampp\htdocs\VitaHome\scripts\cron.php
   ```

   En hosting compartido: programarlo cada 15 minutos (cPanel → Cron Jobs).
   En Windows local: Programador de tareas, o ejecutarlo manualmente.
   El estado de cada job se consulta en **Admin → Feature Flags** (heartbeat).

4. **Configurar la cuenta bancaria** que verán los pacientes en el checkout:
   editar la clave `banco` en `config/app.php` (entidad, tipo y número de cuenta,
   titular y NIT).

5. **Abrir la app:** http://localhost/VitaHome/public/index.php?route=auth/login

   La conexión a BD se configura en `config/database.php` (por defecto: `root` sin contraseña, BD `vitahome_db`; soporta variables de entorno `DB_*`).

### Credenciales de prueba (seeds)

| Rol | Email | Contraseña |
|---|---|---|
| Paciente | `paciente@vitahome.com` | `Paciente2026!` |
| Profesional | `profesional@vitahome.com` | `Profesional2026!` |
| Coordinador | `coordinador@vitahome.com` | `Coordinador2026!` |
| Admin | `admin@vitahome.com` | `VitaHome2026!` |
| Contabilidad | `contabilidad@vitahome.com` | `Contabilidad2026!` |
| Auditor | `auditor@vitahome.com` | `Auditor2026!` |

> ℹ️ El profesional de prueba solo tiene disponibilidad los **martes de 08:00 a 18:00** — el selector de horarios del formulario "Solicitar Servicio" solo ofrecerá esos slots.

---

## 🧪 Pruebas

Test E2E del journey completo (28 verificaciones a nivel de servicios):

```bash
C:\xampp\php\php.exe scripts\test_journey_e2e.php
```

Cubre: creación de solicitud → subida de comprobante de transferencia →
aprobación manual del coordinador (con idempotencia) → asignación →
validación de fecha de inicio → historia clínica → cierre clínico →
liquidación + ledger → encuesta → cierre administrativo (ACE).

---

## 📁 Estructura

```
VitaHome/
├── public/            # Docroot: index.php (front controller), assets, JS
├── core/              # Micro-framework: Router, View, Database, Session, Csrf, EventBus...
├── app/
│   ├── controllers/   # Controladores por dominio
│   ├── services/      # Lógica de negocio (Solicitud, Checkout, Availability, Liquidación, ICV...)
│   ├── models/        # Acceso a datos (PDO prepared statements)
│   ├── middleware/    # auth, csrf, roles, safe navigation
│   └── events.php     # Listeners del bus de eventos (BIFM, CQTP, ACE, ICV)
├── views/             # Vistas PHP + layouts + componentes (icon, sidebar, badges...)
├── config/            # app (incluye datos bancarios), database, routes, roles, mail
├── database/          # schema.sql, seeds, migraciones
├── docs/dominios/     # Corpus de arquitectura (diseños de los 10 dominios)
├── storage/           # comprobantes/ (fuera del docroot), logs, adjuntos
└── scripts/           # Test E2E, utilidades, QA histórico
```

### Decisiones de arquitectura

- **Routing por query string** (`?route=modulo/accion`) para máxima compatibilidad con hosting compartido.
- **Pagos por transferencia con verificación humana**: sin dependencia de pasarelas; el comprobante es evidencia auditable y la aprobación del coordinador es la autorización del servicio.
- **Slots de disponibilidad reales**: el paciente no digita horas; la API `api/paciente/slots` cruza rutina semanal, bloqueos y agenda asignada de todos los profesionales aptos.
- **Máquina de estados centralizada** en `tabla_estados` con historial de transiciones (`solicitud_estados`) y auditoría global (`auditoria`).
- **Concurrencia**: candados pesimistas (`SELECT ... FOR UPDATE`) con política de orden global de locks para eliminar write skew y lost updates.
- **Seguridad**: CSRF en todo POST, prepared statements, escape XSS por helper de vistas, rate limiting de login, middleware por rol, ledger financiero inmutable, comprobantes servidos solo por ruta autenticada con validación de path.
- **Navegación autovalidada**: sidebar y bottom-nav se filtran contra `config/routes.php` — es imposible renderizar un enlace a una ruta inexistente.

---

## 📜 Registro de cambios — Versión 2.0 (28/07/2026)

Resultado de una auditoría de experiencia navegada con los 4 roles ([MEJORAS.md](MEJORAS.md)),
implementada en 5 fases y verificada con el test E2E (28 checks) más un recorrido
completo por rol en el navegador.

### Fase 1 — Reparación de bugs críticos (P0)
- **Navegación autovalidada**: el sidebar y la barra inferior móvil se filtran contra
  `config/routes.php`; se eliminaron 12+ enlaces muertos en los menús de profesional,
  coordinador y admin, y se enlazaron páginas que existían pero no aparecían
  (Disponibilidad del profesional, Bandeja del coordinador).
- **"Ver Detalle" del profesional reparado**: el `&id=` iba URL-encodeado dentro del
  parámetro `route` y todos los botones daban 404 (`views/profesional/agenda.php`,
  también en Mis Solicitudes del paciente).
- **Centro de Alertas del coordinador reescrito**: antes renderizaba tarjetas vacías;
  ahora genera alertas reales priorizadas (pagos por verificar, servicios sin asignar
  con urgencia por fecha) con enlace a la solicitud.
- Textos con encoding roto corregidos (confirmaciones de historia clínica),
  "Edad: No especificada años" → "No registrada", modalidades capitalizadas
  (Domicilio/Consultorio/Virtual) en BD y seeds.
- Alertas de pago duplicadas del dashboard paciente agrupadas en un solo banner con total.
- La agenda del profesional ya no muestra servicios completados en "Próximos Servicios".
- Datos de seeds incoherentes saneados (solicitudes pendientes con profesional
  pre-asignado, solicitud sin código de ticket).

### Fase 2 — Pago por transferencia bancaria con aprobación manual
- Eliminada la pasarela simulada (Stripe mock, `procesarPagoInApp`).
- Nuevo checkout: datos bancarios copiables (desde `config/app.php` clave `banco`),
  monto, referencia = código de solicitud, y **subida de comprobante** (JPG/PNG/WEBP/PDF,
  máx. 5 MB, reemplazable mientras esté pendiente).
- Comprobantes en `storage/comprobantes/` (fuera del docroot, ignorados por git)
  servidos solo por la ruta autenticada `pagos/comprobante` (dueño/coordinador/admin,
  con validación de path).
- Bandeja del coordinador con **evidencia visible antes de decidir**: monto esperado,
  referencia, comprobante ampliable y fecha de subida. Rechazo con motivo obligatorio.
- `validarPago` endurecido: idempotente (no se puede decidir dos veces), el rechazo
  mantiene la solicitud en Pago Pendiente para que el paciente corrija, y **notifica
  al paciente por correo** en ambos casos (vía `MailService`).
- Dashboard del paciente distingue "sube tu comprobante" (acción) de
  "pago en verificación" (informativo).

### Fase 3 — Autorización unificada + slots de disponibilidad
- **Aprobar pago = autorizar servicio**: un solo clic del coordinador hace ambas
  transiciones; la misma tarjeta pasa inmediatamente a "Asignar Profesional".
- **Regla dura**: no se puede asignar profesional sin pago verificado
  (oculto en la interfaz y validado en `CoordinadorService::asignarProfesionalManual`).
- **Selector de slots reales** en Solicitar Servicio: nueva API `api/paciente/slots`
  (`AvailabilityService::getSlotsDisponibles`) cruza rutina semanal, bloqueos y agenda
  asignada de todos los profesionales aptos; el paciente elige un chip de horario en
  lugar de digitar hora inicio/fin. Fin de las solicitudes imposibles de asignar.
- **Precio visible** en el formulario apenas se eligen especialidad y modalidad.
- La atención solo puede iniciarse desde el día programado del servicio
  (`SERVICE_DATE_NOT_REACHED`).

### Fase 4 — Pulido visual
- Set de **iconos SVG** de línea (`views/components/icon.php`, estilo Lucide) en
  sidebar, barra inferior y navbar — cero emojis en el chrome de la app.
- Favicon SVG creado (antes se referenciaba un archivo inexistente).
- `manifest.json` de la PWA desbloqueado en `.htaccess` (daba 403 en cada página).
- Clase `.table-responsive` implementada (las vistas admin la usaban sin existir);
  tablas del admin desplazables en móvil.
- Dashboard admin reorganizado con jerarquía: sección **"Requiere Atención"**
  (pagos por verificar, sin asignar, servicios de hoy) primero.

### Fase 5 — Operación completa
- **Alta de usuarios internos** (`admin/usuarios/crear`): profesionales y coordinadores
  con contraseña temporal de un solo uso; para profesionales crea el perfil operativo
  completo (registro médico, especialidad, modalidades y tarifa) listo para el MCAI.
- **Dispersión de honorarios** (`admin/finanzas/liquidacion/pagar`): el panel financiero
  dejó de ser solo lectura; cada liquidación pendiente tiene "Marcar pagada" con
  referencia de transferencia obligatoria, fecha de pago y auditoría; los KPIs de
  honorarios se actualizan.
- Botón "Crear usuario" en Gestión de Usuarios y accesos rápidos del dashboard
  corregidos (apuntaban a rutas inexistentes).

### Test E2E actualizado
`scripts/test_journey_e2e.php` pasó de 21 a **28 verificaciones** y ahora prueba el
flujo real: comprobante de transferencia → aprobación manual (con idempotencia) →
rechazo de inicio anticipado de atención → journey clínico completo hasta ACE.

---

## 📜 Registro de cambios — Versión 2.1 (28/07/2026) · Ola 1 de la Arquitectura de Servicios

Primera ola del plan de evolución hacia la plataforma completa
(ver mapa de servicios y roadmap en [ARQUITECTURA.md](ARQUITECTURA.md)).

### 🔔 Notification Center in-app (Notification Platform)
- Nueva tabla `notificaciones` (migración `007_notificaciones_inapp.sql`) +
  `NotificationService` — todo evento de negocio relevante genera notificación.
- **La campana del navbar ahora es real**: badge de no leídas, dropdown con las
  últimas notificaciones, clic = marcar leída + ir al destino, "marcar todas leídas".
- Eventos conectados: pago aprobado/rechazado (paciente), comprobante recibido
  (coordinadores), profesional asignado (paciente y profesional), encuesta
  disponible (paciente), liquidación generada y honorarios pagados (profesional),
  servicio cancelado (profesional), devolución por gestionar (coordinadores),
  solicitud reprogramada (coordinadores).

### ❌ Cancelación real de solicitudes (Appointment Platform)
- El botón placeholder fue reemplazado por un modal con **motivo obligatorio**
  (catálogo `motivos_cancelacion`) y comentario opcional.
- Reglas: cancelable en Pago Pendiente, Pendiente y Aceptada; con profesional
  confirmado exige la antelación mínima configurada (24h).
- Registra motivo y autor (`motivo_cancelacion_id`, `cancelada_por_usuario_id`),
  historial de transición y auditoría. Si el pago estaba verificado, los
  coordinadores reciben alerta de **devolución por gestionar**.

### 📅 Reprogramación de solicitudes (Appointment Platform)
- Nueva pantalla "Reprogramar" para solicitudes aún sin profesional asignado:
  el paciente elige un nuevo slot **validado contra la disponibilidad real**
  (misma API `api/paciente/slots`, doble validación en servidor).
- El cambio queda en el historial de estados y notifica a los coordinadores
  cuando la solicitud ya estaba autorizada.

---

## 📜 Registro de cambios — Versiones 2.2 a 2.5 (28/07/2026) · Implementación del corpus de arquitectura

Con la serie de diseño completa (`docs/dominios/01-10`), estas versiones ejecutan
la **ruta crítica** definida en el documento 10 §8 y la primera tanda de fases de
dominio. Todo verificado con el E2E (hoy **200 checks**) más suites de servicio
por fase.

### 🔐 v2.2 — Fase I-1: RBAC configurable (dominio 01)
- **Migración 008**: catálogo de **51 permisos** en notación `dominio.accion`
  (con flag de crítico), composición de **6 roles** — los 4 existentes conservan
  sus ids y nacen `superadministrador` (5) y `auditor` (6) —, `usuario_roles`
  (multi-rol real) y `usuario_permisos` (conceder/denegar con expiración).
- `AuthorizationService` con resolución estricta **denegar > conceder > rol >
  default-deny** y caché por petición (nunca en sesión: una revocación aplica
  de inmediato).
- Middleware **`can:permiso`** en el Router, conviviendo con los middleware de
  rol; módulo piloto migrado: `admin/usuarios` (por diseño, el coordinador ahora
  consulta usuarios, activa/suspende y restablece contraseñas; crear sigue
  siendo de admin).
- Prueba reina verificada: un *deny* individual bloquea aunque el rol conceda.

### ⚙️ v2.3 — Configuration Service, Feature Flags y Cron (dominio 10 §4)
- **Migración 009**: `feature_flags` con los 8 flags comprometidos por la serie
  (telemedicina, laboratorio, farmacia, insurance, IA, dispatch D2 — apagados al
  nacer), estados de pago **25 Reembolsado / 26 Anulado / 27 Expirado**, tabla
  `cron_jobs` (heartbeat) y la cuenta admin como **multi-rol** (admin +
  superadministrador) para gestionar flags críticos.
- `ConfigService` (precedencia BD > `config/app.php` > default) y
  `FeatureFlagService` (default-deny, ventana de vigencia, evento
  `FeatureFlagChanged`; **un flag jamás salta el RBAC**).
- **`scripts/cron.php`** idempotente con dos jobs: `pagos.expiracion`
  (aviso previo + expiración de pagos sin comprobante → cancela con motivo de
  sistema; con comprobante nunca expira) y `citas.recordatorios` (paciente y
  profesional, con deduplicación). Pantalla **Admin → Feature Flags** con toggle
  auditado y estado del cron.

### 🚗🏥📧 v2.4 — Fases O-1, C-1 y N-1
- **O-1 · Estados de despacho** (migración 010): nacen **22 En Camino / 23
  Profesional en Sitio / 24 No Show**; botones "Voy en camino"/"Llegué" del
  profesional (solo domicilio, solo el día del servicio) con notificación al
  paciente; **saneado el bug del timeline** (el estado 5 —Pago Verificado— se
  trataba como "en camino"); timeline del paciente ahora de 6 pasos.
- **C-1 · Evolución clínica estructurada** (migración 011): tabla `evoluciones`
  (muere el hack JSON en `atenciones.observaciones`; 12 registros legados
  migrados y sellados), **signos vitales estructurados con IMC calculado**,
  catálogo **CIE-10** (80 códigos curados; el oficial completo se importa sin
  cambio de esquema) con buscador type-ahead, y las reglas del diseño 04:
  la firma exige análisis + plan + **exactamente un diagnóstico principal**,
  sella con **hash SHA-256** y una evolución firmada es **inmutable**.
- **N-1 · Correo real**: `SmtpClient` nativo sin Composer (SSL/STARTTLS/AUTH),
  `MailService` con drivers `smtp`/`mail`/`log` y **plantillas editables** en
  `email_templates` con variables `{{...}}`; correos de pago migrados a
  plantilla. El E2E ahora elige su franja con los **slots reales** (fin de las
  colisiones aleatorias).

### ⚠️📝🆘📄 v2.5 — Fases O-2, C-2, P-1 y PR-2
- **O-2 · Actas de No Show** (migración 012): el profesional reporta la novedad
  desde el detalle (motivo + evidencia opcional); nueva bandeja **Novedades**
  del coordinador que resuelve con **responsable** y **desenlace** (reagendar
  libera al profesional; cerrar con devolución dispara la alerta del circuito
  de devoluciones). Sin acta resuelta, la cita no se cierra.
- **C-2 · Adendas y lecturas clínicas** (migración 013): la HC firmada se abre
  en **solo lectura** con su cadena de **adendas** (solo el firmante, firma en
  un acto, hash propio) y **toda apertura de expediente queda registrada** en
  `accesos_clinicos` con motivo.
- **P-1 · Contactos de emergencia** (migración 014): tabla normalizada (hasta 5
  contactos, principal exclusivo, CRUD en el perfil; datos planos migrados);
  el profesional ve **indicaciones de acceso** y el **contacto de emergencia**
  en su detalle de cita.
- **PR-2 · Ciclo de documentos del profesional** (migración 015): página
  **Mis Documentos** (subida de tarjeta profesional, RETHUS, certificaciones con
  vencimiento) y **cola de verificación** del coordinador (aprobar/rechazar con
  motivo obligatorio); "vencido" se deriva de la fecha; archivos fuera del
  docroot por ruta autenticada. Base directa de la compuerta de aptitud (PR-3).

### 🛡️🚦 v2.6 — Fases PR-3 y O-3
- **PR-3 · Compuerta de aptitud** (migración 016): **sin licencia vigente
  aprobada (tarjeta profesional o RETHUS) no hay asignación** — el filtro aplica
  en el MCAI y en la asignación manual (validación de servidor), gobernado por el
  flag `professionals.aptitude_gate`. Nace el **estado contractual** del
  profesional (pendiente/activo/suspendido/inactivo) y el **radar de
  vencimientos** por cron: avisos a 30/15/5 días, **suspensión automática** al
  vencer la última licencia y **reactivación automática** al re-aprobar el
  documento renovado — con notificaciones al profesional y a coordinación.
- **O-3 · Semáforos SLA + prioridades** (migración 016): umbrales configurables
  (verificación de pago 4h, asignación 8h), `SlaService` calcula el % consumido
  sobre el historial real de estados, y la **Bandeja del coordinador se ordena
  por urgencia** con semáforo 🟢🟡🔴 y "vence en X" por tarjeta. Las citas ganan
  **prioridad** (programada/prioritaria/urgente, editable en la bandeja) que
  **reduce el SLA** (50%/25% del estándar). Job de cron `sla.alertas`: aviso a
  coordinadores al 80% y alerta de incumplimiento al 100%, deduplicados.

### 🧾💸 v2.7 — Fases F-1 y F-2
- **F-1 · Ciclo de pago completo** (migración 017): todo pago recibe un
  **código formal `PAY-XXXXXXXX`** (independiente de la referencia bancaria del
  paciente), snapshot con `descuento`/`impuestos` y registro del **dispositivo
  de aprobación**. Todo pago Verificado tiene **recibo PDF descargable**
  (constancia de pago, no factura) generado por un **`PdfWriter` propio** —
  PDF 1.4 nativo sin Composer, apto para hosting compartido, con acentos
  (WinAnsi) — que también servirá para las fórmulas médicas de C-3.
  **Reversa administrativa** (`payments.revert`, crítico): deshace una
  aprobación errónea (pago→revisión, solicitud→Pago Pendiente) solo si no hay
  profesional asignado ni liquidación; si ya avanzó, el camino es el reembolso —
  la historia nunca se reescribe. **Anulación** (`payments.void`): sella como
  Anulado (26) un pago que nunca debió existir y cancela la solicitud. Ambas
  desde el detalle admin, con motivo auditado y notificación al paciente.
- **F-2 · Reembolsos con doble control** (migración 017): tabla `reembolsos`
  con circuito **solicitado → autorizado → ejecutado | negado**. El coordinador
  **solicita** (desde su nueva página *Reembolsos*, que lista los casos
  cancelados/no-show con pago verificado); el administrador **autoriza o niega**
  (con motivo) y **ejecuta** adjuntando la **evidencia de la transferencia**
  (storage git-ignorado) y su referencia. Regla de servidor: **quien solicita
  jamás autoriza**. Al ejecutar: pago → **Reembolsado (25)**, **DEBITO de
  reversa en el ledger** si había liquidación, correo por plantilla
  `reembolso_ejecutado` + notificación in-app. El paciente ve el estado de su
  devolución y descarga su recibo desde el detalle de la solicitud. Las alertas
  "devolución por gestionar" (cancelación y no-show) ahora enlazan directo al
  circuito. RBAC: 7 permisos nuevos compuestos en los 6 roles.

### 🎨 v2.8 — Refresh visual con reglas estrictas
- Nueva capa `public/assets/css/modern.css` (siempre de última) con **7 reglas
  estrictas de visualización**: R1 cero emojis en el cromo de la UI (solo SVG
  de `components/icon.php` vía `currentColor` — se ven idénticos en todos los
  sistemas operativos); R2 icono+texto siempre `inline-flex` con gap; R3
  colores de icono solo con tokens (`.icon--success/danger/…`); R4 cifras de
  dinero con `tabular-nums`; R5 `:focus-visible` en todo elemento interactivo;
  R6 elevación contenida (reposo→hover máx. 1px); R7 respeto a
  `prefers-reduced-motion`.
- Set de iconos ampliado de 13 a 45+ (finanzas, estados, clínicos, despacho,
  archivos, auth) con clases de color semántico e `icon-chip` circular para
  encabezados y estados vacíos.
- **Barrido de 70+ emojis de UI en 27 vistas**: KPIs, botones de acción,
  badges de estado (los semáforos SLA/prioridad ahora usan `badge__dot` con
  el color del token), inputs de autenticación (mail/lock/eye SVG con toggle
  accesible), alertas flash con icono SVG semántico. Los títulos de
  notificación se limpiaron en 10 servicios y en los 99 registros históricos.
- Verificado con navegación real por los 4 roles (200 en todas las páginas,
  0 emojis) y E2E de 40 checks en verde.

### 🩺 v2.9 — Fase C-3: antecedentes y prescripciones
- **Antecedentes longitudinales** (migración 018): viven en el expediente del
  paciente (9 tipos: patológico, quirúrgico, alérgico, farmacológico, familiar,
  traumático, gineco-obstétrico, hábito, personal), **nacen siempre dentro de
  un encuentro** y se resuelven/descartan con rastro. Los alérgicos activos se
  sincronizan como cortesía hacia `pacientes.alergias` (dominio 02). Cada
  encuentro deja **constancia médico-legal de "antecedentes interrogados"**
  (sin cambios / actualizados) — y es una **nueva compuerta de firma**: sin
  constancia, la evolución no se puede firmar.
- **Prescripciones estructuradas**: fórmulas `RX-XXXXXXXX` con ítems
  (medicamento, concentración, forma, dosis, 9 vías, frecuencia, duración,
  indicaciones al paciente). La prescripción emitida es **inmutable** — un
  error se anula con motivo y se emite otra. Cada emisión notifica al paciente
  y genera la **fórmula médica en PDF** (con registro médico del profesional,
  diagnóstico CIE-10 principal y sello de integridad de la HC), descargable
  desde el detalle de la solicitud (`clinica/formula`, con pertenencia).
- **Saneamiento de datos**: reparada la doble codificación UTF-8 de 157
  valores sembrados por consola (catálogo CIE-10 completo, permisos, flags,
  plantillas); las 12 evoluciones legadas se re-sellaron con constancia en
  auditoría. Fix del botón de recibo del paciente (comparaba un estado
  inexistente). E2E ampliado a **46 checks**.

### 👤 v2.10 — Fases PR-1 y N-2: portal del profesional y preferencias
- **Mi Perfil del profesional** (migración 019): pantalla de autogestión con
  biografía, foto de perfil, idiomas (`profesional_idiomas`), medio de
  transporte (`profesional_vehiculo` con placa y vencimiento del SOAT) y
  datos de contacto. Los **datos verificados** (registro médico,
  especialidades, tarifas) se muestran en solo lectura: cambiarlos exige
  verificación documental. Incluye indicadores propios (ICV, calificación,
  atenciones, encuestas) y el semáforo de aptitud documental. La foto vive en
  `storage/avatares/` (fuera del webroot) y se sirve autenticada
  (`perfil/foto`). RBAC: `professionals.view_own` / `professionals.edit_own`.
- **Preferencias de notificación por categoría** (`notificacion_preferencias`):
  cada usuario activa/desactiva el canal **email** por categoría (citas,
  pagos, clínico, documentos, operativo, seguridad) desde el menú de usuario.
  In-app siempre activo (es el registro); **seguridad, citas y clínico no son
  silenciables**. Los envíos de negocio consultan `emailPermitido()` antes de
  `MailService`. Notificaciones con **prioridad** automática
  (crítica/alta/normal/baja) y nuevo cron `notificaciones.resumen`: un
  resumen diario por email de las de baja prioridad no leídas.
- **Fix de zona horaria en CLI**: `cron.php` y la suite E2E no pasan por
  `Core\App` y usaban la zona del `php.ini` (Europe/Berlin) frente a MySQL en
  America/Bogota — cerca de medianoche `date()` y `CURDATE()` caían en días
  distintos y las guardas "solo el día programado" fallaban. Ambos scripts
  fijan ahora la zona horaria de la app. E2E ampliado a **55 checks**.

### 📋 v2.11 — Fase C-4: órdenes médicas e incapacidades
- **Órdenes médicas** (migración 020): `OM-XXXXXXXX`, nacen dentro del
  encuentro (6 tipos: laboratorio, imagen diagnóstica, procedimiento, terapia,
  remisión, interconsulta). Lo clínico es inmutable; lo que evoluciona es el
  **ciclo operativo** — pendiente → programada → ejecutada, o cancelada con
  motivo y actor (transiciones validadas en servidor). Al ejecutar puede
  adjuntarse el **resultado** (entra a `adjuntos_clinicos` tipo 'examen',
  servido autenticado con pertenencia). **Bandeja operativa del coordinador**
  (`coordinador/ordenes`): gestiona estados viendo solo metadatos, sin
  contenido clínico (04 §5).
- **Incapacidades**: certificado `INC-XXXXXXXX` **inmutable** (anular +
  re-emitir), sustentado obligatoriamente en el diagnóstico principal CIE-10
  del encuentro, 1-180 días, ambulatoria/hospitalaria. **Certificado PDF**
  con rango de fechas inclusive, registro médico y sello de integridad,
  descargable por el paciente desde el detalle de su solicitud.
- Notificaciones nuevas (orden emitida/ejecutada/cancelada, incapacidad
  lista) integradas a las categorías de N-2 y a prioridades; eventos
  `MedicalOrderCreated` / `MedicalOrderStatusChanged` / `DisabilityIssued`.
  RBAC 04 §5: el admin no recibe escritura clínica. E2E ampliado a
  **63 checks**.

### 🔁 v2.12 — Fase O-4: reprogramación completa
- **Citas asignadas** (migración 021): el paciente ya no reprograma directo —
  **solicita**. Si el mismo profesional tiene el nuevo horario, el cambio es
  **automático e inmediato** (se notifica a profesional y coordinación); si
  no, la petición queda en la nueva **bandeja del coordinador**
  (`coordinador/reprogramaciones`) con tres salidas: aprobar (conserva el
  profesional), **reasignar** (aplica el horario y libera al profesional —
  vuelve a la cola de asignación) o rechazar con motivo (la cita queda
  intacta). Una sola petición pendiente por solicitud.
- **Tope antiabuso**: nueva columna `veces_reprogramada` (con backfill desde
  el historial de Ola 1) contra `reprogramacion_tope` configurable (default
  3), aplicado a ambas vías; al exceder, solo la coordinación. Antelación
  mínima reutiliza `horas_minimas_cancelacion` (24 h). "Reagendada" sigue
  siendo un hecho, no un estado (05 §6).
- El detalle del paciente muestra la petición en revisión; el profesional
  nunca reprograma unilateralmente (reporta novedad, O-2). E2E ampliado a
  **70 checks** con mini-journey completo de reprogramación.

### 🖋️ v2.13 — Fase C-5: consentimientos clínicos
- **Plantillas versionadas** (migración 022): 5 tipos (procedimiento,
  tratamiento, telemedicina, uso de imágenes, especial) con semillas v1;
  editar una plantilla jamás reescribe lo emitido — el texto que el paciente
  vio queda **congelado** en el consentimiento con las variables
  interpoladas.
- **Flujo de firma**: el profesional solicita desde la historia clínica
  (`CON-XXXXXXXX`, sin duplicados vivos del mismo tipo); el paciente recibe la
  notificación, revisa el texto íntegro y firma con **trazo en pantalla**
  (canvas táctil/mouse, PNG servido autenticado) o **clic autenticado** —
  siempre con IP, momento y **sello SHA-256**. Lo firmado es **inmutable**
  (solo lo pendiente se anula, con motivo). Evento `ConsentSigned` sin
  contenido clínico en el payload.
- **Documento PDF** con el texto congelado y el bloque de firma (método,
  fecha, IP, sello), descargable por el paciente desde el detalle de su
  solicitud. RBAC: request (profesional), sign_own (paciente), view
  (admin/auditor). E2E ampliado a **76 checks**.

### 📣 v2.14 — Fase N-3: envíos manuales y campañas
- **Comunicaciones** (migración 023): coordinador y admin envían avisos
  `CAM-XXXXXXXX` a **4 segmentos** — un usuario (por id o email), un rol
  completo, pacientes con cita mañana o todos los activos — con
  **previsualización en vivo** del alcance (conteo + muestra de nombres)
  antes de enviar.
- **In-app siempre** (es el registro, prioridad normal/alta); **email
  opcional** que respeta las preferencias N-2 de cada destinatario (categoría
  'operativo' silenciable — el consentimiento del 09 §1.2 se respeta para lo
  no operativo). El enlace del aviso solo admite rutas internas.
- Cada campaña queda registrada **antes del despacho** con quién la envió y a
  cuántos llegó (in-app y emails tras preferencias), con historial en la
  misma pantalla. RBAC: `notifications.send_manual` (coordinador/admin) y
  `notifications.manage_campaigns` (admin, crítico). E2E ampliado a
  **83 checks**.

### 💼 v2.15 — Fase F-3: rol Contabilidad y nómina consolidada
- **Rol semilla Contabilidad** (id 7, migración 024) con **segregación de
  funciones** en servidor: registra y consulta, nunca aprueba pagos ni
  dispersa, y sin ningún acceso clínico. Usuario de prueba:
  `contabilidad@vitahome.com` / `Contabilidad2026!`.
- **Nómina consolidada** (`lotes_dispersion`): Contabilidad arma el lote del
  período (`LOT-XXXXXXXX`, agrupa liquidaciones pendientes con desglose por
  profesional); el admin lo **aprueba** (doble control: aprobador ≠ creador)
  y lo **dispersa** con referencia bancaria — todas las liquidaciones pasan a
  pagadas y cada profesional recibe la notificación de su giro. La dispersión
  individual se mantiene para casos sueltos.
- **Notas crédito/débito** (`NA-XXXXXXXX`): crea Contabilidad, decide el
  admin (doble control); al aprobar, el ajuste entra al **ledger como
  movimiento nuevo** referenciando al original — el asiento previo jamás se
  toca.
- **Certificado de ingresos** del profesional en PDF (honorarios girados por
  período), descargable desde Mi Perfil. E2E ampliado a **91 checks**.

### 🔒 v2.16 — Fase F-4: conciliación y cierres contables
- **Conciliación bancaria** (migración 025): carga del extracto CSV
  (`referencia,monto[,fecha]`) y cruce contra los pagos aprobados por código
  `PAY-` o referencia del paciente + monto exacto. Corridas `CNC-XXXXXXXX`;
  lo que no cruza (referencia desconocida o **monto distinto**, con la
  diferencia calculada) queda como **partida en investigación** hasta
  resolverse con responsable y constancia.
- **Cierres mensuales con congelamiento**: solo meses terminados; el resumen
  (ingresos, comisiones, honorarios, reembolsos, saldo por pagar al corte)
  queda **sellado con firma SHA-256**. El congelamiento es efectivo: revertir
  o anular un pago cuyo hecho contable cae en un mes cerrado se **bloquea en
  servidor** (`PERIODO_CERRADO`) — se corrige hacia adelante con reembolso o
  nota. Los movimientos nuevos nunca se bloquean.
- **Reapertura excepcional**: exclusiva del Superadmin (`closings.reopen`,
  crítico — ningún otro rol lo recibe), con motivo auditado; validada en la
  ruta **y** en el servicio. El re-cierre genera nuevo resumen y nueva firma.
  E2E ampliado a **101 checks**.

### 🎯 v2.17 — Fase O-5: Dispatch D2 con score explicable
- El MCAI evoluciona de D1 (ranking asistido) a **D2 (propuesta automática)**:
  el motor pre-selecciona al mejor candidato y el coordinador **confirma con
  un clic** o elige a otro — el humano sigue en el circuito (D3 queda tras
  feature flag futuro).
- **Filtros duros excluyentes** (no puntúan): aptitud documental PR-3,
  especialidad, modalidad, **disponibilidad real del slot** y **cobertura de
  ciudad** (`profesional_ciudad` entra por fin al matching). **Score = Σ peso
  × factor** con pesos configurables en `configuracion` (ICV 40 / carga del
  día 25 / equidad semanal 20 / experiencia 15) y factores normalizados.
- **Explicabilidad obligatoria** (migración 026): cada propuesta
  `DSP-XXXXXXXX` guarda su desglose completo; confirmar → `DispatchConfirmed`;
  elegir a otro exige **motivo** → `DispatchRejected` (insumo para
  re-entrenar pesos); `estadisticas()` expone la tasa de acierto del motor.
  Gate por flag `dispatch.d2_propuesta` (sin flag, se conserva D1). E2E
  ampliado a **107 checks**.

### 🛡️ v2.18 — Fase CO-1: Compliance — visores de auditoría
- **Visor de auditoría** (migración 027, deuda de la Ola 2 original): el
  audit trail central gana pantalla con filtros por usuario, entidad, acción
  y rango de fechas, paginado, con detalle expandible de cambios
  (antes/después) y dispositivo. Rutas `auditoria`, `auditoria/accesos`
  (lecturas clínicas con motivo) y `auditoria/consentimientos` (inventario
  con versión de plantilla, método de firma y resumen por estado).
- **"¿Quién ha visto mi historia?"** (04 §1.3): el paciente ve cada apertura
  de su expediente — lector, rol y motivo en lenguaje claro — **sin exponer
  IPs de terceros**. Entrada propia en su menú.
- **Rol Auditor operativo**: usuario semilla `auditor@vitahome.com` /
  `Auditor2026!` con dashboard y sidebar propios. **Garantía estructural
  verificada en la suite**: el auditor no tiene ningún permiso de escritura
  (01 §6.3) — chequeado contra la matriz RBAC real. E2E ampliado a
  **114 checks**.

### 🔐 v2.19 — Fase CO-2: motor de retención + verificador de integridad
- **Políticas de retención** (migración 028) con presets legales Colombia:
  historia clínica y consentimientos **retener_siempre** (mín. 15 años, Res.
  1995/1999 y 839/2017 — nunca se eliminan), financieros y auditoría 10 años
  (archivar), logs técnicos 1 año (eliminación lógica). Protección dura en el
  servicio: lo clínico y el rastro de auditoría **jamás se tocan**, sin
  importar la configuración; las editables respetan su **piso legal**
  (`minimo_anios`) y toda edición dispara `PolicyChanged` auditado.
- **Motor de retención** (job `compliance.retencion`, 1×/día): la única
  acción destructiva permitida es la eliminación lógica de logs vencidos —
  notificaciones leídas ganan `eliminada_en` (dejan de listarse) y los
  correos viejos **purgan el cuerpo pero conservan el rastro** (fecha, tipo,
  destinatario). Cada corrida queda en `compliance_corridas` con detalle por
  política.
- **Verificador de integridad** (job `compliance.integridad`, 1×/día o bajo
  demanda): recalcula los 4 sellos del sistema — hash de evoluciones
  firmadas (04 §3), sello de consentimientos aceptados, firma de cierres
  contables y **cadena de auditoría** (huecos de id con auto-baseline: una
  fila borrada del rastro dispara alerta). Anomalías **nuevas** → notificación
  crítica a Admin y Auditor (`ComplianceAlertCreated`, sin re-alertar cada
  corrida) + `IntegrityCheckCompleted`.
- **Hallazgo del propio verificador en su primera corrida**: 9 firmas de la
  era dev sellaron el momento con el reloj CLI de Berlín (+7h) en vez del de
  la app — `Evolucion::firmar` ahora guarda **el mismo momento que hashea**
  (sello recomputable), el verificador tolera offsets de horas enteras en
  firmas antiguas, y `scripts/resellar_firmas.php` reselló las irreparables
  dejando rastro en auditoría.
- Pantallas `auditoria/retencion` (tarjetas por política con candado
  "protegida por ley", edición inline para Admin) y `auditoria/integridad`
  (historial de corridas con detalle por sección). Auditor: solo lectura
  (nuevos permisos `view_retention`/`view_integrity`; `manage_retention` y
  `run_checks` solo Admin). E2E ampliado a **130 checks** — incluye alterar
  una historia firmada y ver al verificador detectarla, y borrar una fila de
  auditoría y ver el hueco.

### 🏥 v2.20 — Fase P-2: aseguramiento declarativo
- **Catálogo `aseguradoras`** (migración 029) con el mercado colombiano
  sembrado: 9 EPS, 4 prepagadas y 4 seguros particulares, administrable con
  `catalogs.manage`.
- **`paciente_aseguramiento`**: el paciente **declara** sus afiliaciones
  desde "Mi Aseguramiento" en su perfil — una vigente por tipo (declarar
  otra del mismo tipo cierra la anterior **al historial**, nunca se borra),
  y EPS + prepagada + seguro pueden convivir. Retirar también es histórico.
- **Declarativo por diseño (02 §9.6)**: registrar NO implica cobertura — la
  validación real es del futuro Insurance Platform. El coordinador ve el
  aseguramiento vigente en la pantalla de asignación y puede **marcarlo
  verificado** (`insurances.verify`, vio el soporte), con actor y fecha.
- **Mínimo privilegio**: el profesional no recibe ningún permiso de
  aseguramiento (02 §5 — vista restringida solo con lo necesario para
  atender). Permisos nuevos: `insurances.manage_own` (paciente) e
  `insurances.verify` (coordinador/admin). Toda acción queda auditada.
  E2E ampliado a **141 checks**.

### 📹 v2.21 — Fase TM-1: telemedicina, sala gestionada
- **El dominio 07 abre tras su feature flag**: `telemedicine.enabled`
  encendido (migración 030) — apagarlo apaga el dominio entero (cron, salas,
  todo), y los permisos `telemedicine.*` rigen además del flag.
- **Sala por sesión con enlace único** (`sesiones_telemedicina`, 1:1 con la
  cita virtual): nombre de sala y token generados por sesión — **nunca el
  enlace personal fijo del profesional** (`enlace_consulta_virtual` queda
  obsoleto). Compuertas: cita virtual asignada y pagada (05/06) **y
  consentimiento de telemedicina aceptado (C-5)** — sin firma la sala no se
  crea, y puede firmarse hasta antes de entrar.
- **Estados y presencia**: sala_creada → esperando_paciente/profesional →
  en_curso (ambas partes presentes; sincroniza con la máquina operativa
  iniciando la atención si la fecha lo permite) → finalizada | fallida.
  **Finalizar NO cierra la cita** — el cierre operativo sigue siendo la firma
  de la evolución (04). Fallida se resuelve por el circuito de no-show.
- **`sesion_conexiones`**: el "quién estuvo y cuándo" auditable (entradas y
  salidas con IP y dispositivo). El enlace de video solo se muestra tras
  registrar la entrada.
- **Tablero del coordinador** (`coordinador/telemedicina`): sesiones del día
  con estados, presencia, conexiones y calidad — **jamás el contenido de la
  consulta**; radar de citas virtuales sin sala (con semáforo de
  consentimiento) y creación de sala bajo demanda; el cron
  `telemedicina.salas` las crea automáticamente el día de la cita y cancela
  las de citas caídas. Grabación OFF por defecto (TM-3). E2E ampliado a
  **156 checks**.

### 🧪 v2.22 — Fase LB-1: laboratorio, ciclo manual
- **Segundo dominio del 07 tras su flag** (`laboratory.enabled`, migración
  031): catálogo `laboratorios` (aliados con convenio y tiempos de entrega)
  y `ordenes_laboratorio_proceso` — la extensión **operativa** 1:1 de la
  orden clínica tipo laboratorio (C-4).
- **Una sola verdad clínica (04)**: abrir el proceso sincroniza la orden a
  `programada`; cargar el resultado la ejecuta **con el adjunto clínico**
  (reutiliza el flujo de C-4 — el proceso guarda referencias, jamás
  contenido). Etapas obligatorias: programada → muestra tomada (código de
  trazabilidad `MU-`) → en procesamiento → resultado disponible → revisado.
- **La revisión del profesional emisor cierra el ciclo** — si hay que anotar
  algo clínico el camino es la adenda (04), nunca editar el resultado. El
  resultado notifica a paciente y profesional (`resultado_laboratorio`,
  categoría clínica no silenciable).
- **Tablero del coordinador** (`coordinador/laboratorio`): radar de órdenes
  pendientes sin proceso (abrir con selector de laboratorio) + tabla de
  procesos con acciones por etapa (muestra, procesamiento, carga de
  resultado, cancelar con motivo — solo antes de la toma). La toma
  domiciliaria sigue siendo una cita del motor 05 (especialidad "Laboratorio
  Clínico") ligable por `solicitud_toma_id`. Permisos `lab.*` por rol (el
  coordinador nunca "revisa" clínicamente). E2E ampliado a **171 checks**.

### 💊 v2.23 — Fase PH-1: farmacia + lanzamiento por etapas del trío
- **El dominio 07 se completa en nivel 1** (migración 032): catálogo
  `farmacias` (aliadas con convenio y cobertura) y `pedidos_farmacia` +
  `pedido_farmacia_items` — el paciente convierte su **fórmula firmada y
  vigente** (C-3, vigencia configurable de 30 días) en pedido a domicilio
  desde el detalle de su solicitud. Un pedido nace SIEMPRE de una
  prescripción (nunca ítems sueltos) y solo hay uno vivo por fórmula.
- **Ciclo completo**: pendiente → validada (la farmacia confirma stock y
  fija costos — cobro **contra entrega**, separado del pago del servicio
  médico) → en preparación → en despacho (con responsable) → **entregada
  con confirmación del paciente**; sin confirmación en 24 h, el cron
  `farmacia.entregas` cierra automático con nota y derecho a reclamo.
  Rechazo con motivo que orienta al paciente. El profesional **no** gestiona
  pedidos (solo ve estado): si el medicamento cambia, el camino es clínico.
- **🎛️ Lanzamiento por etapas (decisión de negocio)**: el trío complementario
  (telemedicina, laboratorio, farmacia) queda **construido pero APAGADO por
  defecto** — primero lo médico, luego lo complementario. El interruptor por
  servicio vive en **Admin → Feature Flags** (activar/desactivar con un
  clic); apagado el flag: el sidebar oculta la entrada, los tableros avisan,
  los cron se omiten y toda creación se rechaza. Verificado en navegador:
  encender farmacia la hace aparecer para el coordinador, apagarla la
  desaparece. Tablero `coordinador/farmacia` con acciones por etapa.
  E2E ampliado a **185 checks**.

### 🧾 v2.24 — Fase P-3: estados del paciente + consentimientos generales
- **Estado ADMINISTRATIVO del paciente** (migración 033, 02 §6) —
  independiente del estado de la cuenta: `pacientes.estado`
  (activo/suspendido/eliminado) con motivo, actor y fecha. **Suspendido no
  crea solicitudes nuevas** (compuerta `PATIENT_SUSPENDED` en el servicio)
  pero sigue viendo su historial; la **eliminación es lógica y exclusiva del
  admin** (`patients.delete`, crítico) — historia clínica y trazas
  intocables. Gestión desde el detalle de usuario del admin, siempre con
  motivo y auditada.
- **Consentimientos generales versionados** (02 §3): términos, tratamiento
  de datos (obligatorios) y comunicaciones (opcional, retirable) en
  `plantillas_consentimiento_general` + `consentimientos_generales` —
  **inmutables**: aceptar es un INSERT con versión, IP y canal; nueva
  versión = nuevo registro. El checkbox histórico del registro **se
  formaliza** (backfill v1 + registro real en el alta) y publicar una nueva
  versión (`consents.manage_versions`, crítico) exige **re-aceptación en el
  siguiente ingreso**: compuerta al login que lleva a la pantalla
  "Actualizamos nuestros términos" antes de continuar.
- El **inventario de Compliance (CO-1) ahora incluye los generales** —
  la deuda anotada en v2.18 queda saldada: versiones, aceptaciones y
  vigencia por tipo junto a los clínicos C-5. E2E ampliado a **200 checks**.

### 📱 v2.25 — UI con alma de app móvil + menú hamburguesa funcional
- **El hamburguesa por fin funciona**: el botón `#sidebar-toggle`, los
  estados CSS (`.app__sidebar--open`, overlay, `.app--sidebar-collapsed`) y
  el markup existían desde el MVP — pero los 9 `<script>` del plan original
  (`js/config.js`, `js/api.js`…) **nunca se crearon** y daban 404 silencioso.
  Nuevo `assets/js/app.js` real: en móvil abre el sidebar como overlay
  (cierre por overlay, Escape o navegación, con `aria-expanded` y bloqueo de
  scroll); en desktop colapsa/expande a 72px **con persistencia** en
  localStorage. Los scripts fantasma se retiraron del layout.
- **App Skin** (`assets/css/appskin.css`, capa final sobre el design
  system): paleta energizada pensando en la futura app — primario
  `#1268B3`, acento teal salud `#10B5A5`, fondo `#EEF3FA`; **sidebar oscuro
  con degradado de marca** e items tipo píldora (activo con barra teal);
  header translúcido con blur; tarjetas redondeadas (18px) con sombras
  suaves; botones primarios con degradado; **bottom nav flotante estilo
  app** (bordes 18px, elevación, indicador superior en el item activo);
  pantalla de login con fondos radiales de marca. Sin tocar una sola vista:
  todo por tokens y componentes del shell. Siguen vigentes las reglas v2.8
  (cero emojis, SVG, hover sobrio).
- Nota: `public/js/` es una carpeta legada nunca cableada (los scripts por
  vista siguen apuntando a archivos inexistentes — la app funciona con JS
  inline); queda anotada para limpieza futura.

### 🧯 v2.26 — Fase CO-3: registro de riesgos + políticas versionadas
- **El dominio Compliance queda COMPLETO** (CO-1 visores + CO-2 retención e
  integridad + CO-3 gobierno). Migración 034.
- **Registro de riesgos** (`auditoria/riesgos`): cada riesgo con dueño
  interno, probabilidad×impacto (**severidad calculada en BD**), controles,
  estado (abierto/mitigado/aceptado/cerrado — mitigar exige controles
  descritos y toda transición una nota) y **revisión periódica** con alerta
  de vencimiento. Matriz por bandas (críticos ≥15 / altos / medios / bajos).
  Semillas: los 3 riesgos reales del proyecto hoy (verificación manual de
  pagos, datos sensibles de salud, infraestructura de un solo nodo).
- **Políticas versionadas** (`auditoria/politicas`): toda política vive con
  clave estable + versión + vigencia + aprobador. **Doble control real**:
  quien crea el borrador no puede aprobarlo (validado por instancia — frena
  incluso al superadmin); aprobar vuelve histórica la vigente anterior y las
  versiones aprobadas son inmutables. `PolicyChanged` siempre auditado.
  Semillas v1 que formalizan reglas ya operantes: retención de datos,
  grabación de telemedicina (OFF), acceso a la historia clínica.
- **La UI de publicación de versiones de consentimientos generales (P-3)
  vive aquí**: misma pantalla de políticas, con la advertencia de que
  publicar exige re-aceptación de todos los pacientes al ingreso.
- Auditor: nuevas entradas Riesgos y Políticas en **solo lectura**
  (`view_risks`/`view_policies`); gestión con `manage_risks` y
  `manage_policies` (crítico). E2E ampliado a **216 checks** — incluye el
  ciclo de doble control con un aprobador delegado vía override puntual de
  permisos (I-1).

### 👥 v2.27 — Fase P-4: familiares autorizados + fusión de duplicados
- **Familiares autorizados** (migración 035): persona autorizada a recibir
  información administrativa, gestionar citas o acompañar servicios —
  distinta del beneficiario (que recibe servicios). Autorizaciones
  **combinables, revocables y temporales** (vigencias); revocar cierra la
  vigencia al historial, nunca borra. Autogestión desde "Mi Perfil".
- **Fusión de duplicados** (`coordinador/fusion`, permiso sensible
  `patients.merge`): buscar el par → **expedientes lado a lado** con
  conteos y el superviviente **propuesto por mayor actividad** → fusionar
  con motivo. Reasignación **en bloque y atómica** (solicitudes — pagos y
  encuestas viajan con ellas —, calificaciones, beneficiarios, direcciones,
  contactos, aseguramiento, familiares, consentimientos clínicos y pedidos
  de farmacia); el absorbido pasa a **Eliminado con
  `fusionado_en_paciente_id`** — nunca se borra. Auditada con el detalle de
  todo lo reasignado; emite `PatientMerged`.
- **La historia clínica JAMÁS se mezcla** (02 §7.6): evoluciones,
  antecedentes y accesos conservan su paciente de origen — sus sellos de
  integridad incluyen el `paciente_id`, y la suite lo demuestra con el
  check más elegante de la fase: **el verificador de integridad (CO-2)
  corre en verde inmediatamente después de una fusión**. E2E ampliado a
  **229 checks**.

### 🧰 v2.28 — Roles completos en el alta de usuarios + saneo visual
- **Alta de usuarios internos con los 7 roles**: el formulario de
  `admin/usuarios/crear` ofrecía solo Profesional y Coordinador; ahora
  incluye **Administrador, Contabilidad y Auditor** (con descripción por
  rol), y **Superadministrador visible solo para superadministradores** —
  la regla se valida también en el servicio (un no-superadmin recibe 403).
  Los pacientes siguen registrándose solos desde la página pública.
- **Hamburguesa fuera de zona (bug real)**: un nodo de texto en blanco del
  template generaba una **línea fantasma de 21px** dentro del header fijo —
  toda la barra (hamburguesa incluida) colgaba por debajo. El header ahora
  es contenedor flex y la barra queda perfectamente centrada.
- **Contraste WCAG**: `--text-muted` pasaba de gray-400 (2.6:1 sobre
  blanco) a **gray-500 (4.8:1)**; etiquetas y items del sidebar oscuro
  suben de opacidad (0.45→0.62, 0.78→0.85); bottom nav móvil a gray-500.
- **Dashboard del coordinador ordenado**: la "Actividad Reciente" usaba un
  stepper horizontal hackeado que centraba cada fila con anchos distintos
  (zigzag) — reemplazado por el componente nuevo **`activity-feed`**
  (filas alineadas, icono, hora a la derecha). Mismo cambio en el
  "Historial de Estados" del detalle de solicitud del paciente. Los KPIs
  accionables del coordinador ahora enlazan a la bandeja/asignación.
- **Filtros reales en la bandeja**: los chips "Todas / Pendientes de Pago /
  Sin Asignar" eran decorativos; ahora filtran las tarjetas al instante
  (client-side) con estado vacío propio.
- **Saneo de 404 silenciosos**: retirados los 6 `addScript()` a
  `public/js/` (carpeta legada nunca cableada, eliminada del repo),
  creado el **`manifest.json` real** (instalable, íconos SVG) y retirada
  la referencia a un `icon-192.png` inexistente. E2E ampliado a
  **233 checks** (sección 21: alta con roles completos).

### 🩺 v2.29 — Coordinador registra profesionales + oferta real de especialidades
- **El coordinador crea usuarios, pero SOLO profesionales** (migración
  036: `users.create` al rol 3; la regla de qué roles otorga cada actor
  vive en el servicio — coordinador solo rol 2, admin todos salvo
  superadmin, superadmin todos). Su formulario se presenta como
  "Registrar Profesional" con el rol fijo y el perfil operativo visible
  de entrada; sidebar del coordinador con sección **Equipo**.
- **Oferta real de especialidades**: el paciente al solicitar ya no ve el
  catálogo completo (28) sino **solo las especialidades con al menos un
  profesional operativo y apto** (activo + disponible + acepta nuevas +
  compuerta documental PR-3), sin cotejar horarios en ese paso. Los
  horarios se cotejan al elegir **fecha/hora**: el generador de slots
  ahora también exige aptitud — solo ofertan agenda los mismos
  profesionales que el motor puede asignar (coherencia del embudo).
- **Prioridad a quien puede atender**: el ranking manual del coordinador
  (MCAI/D1) ahora coteja la agenda real del horario de la solicitud y
  ordena primero a los que pueden atenderlo, con badge "Disponible en el
  horario" / "Sin agenda en el horario" (la propuesta D2 ya filtraba por
  agenda — sus candidatos siempre pueden atender). E2E ampliado a
  **240 checks** (sección 22).

### 🔐 v2.30 — Fase I-2: estados de cuenta + sesiones revocables + historial de accesos
- **Máquina de estados de la CUENTA** (migración 037, 01 §7):
  `usuarios.estado` (activo · suspendido · bloqueado · eliminado — con
  motivo, actor y fecha; la columna `activo` queda como espejo legada).
  Permiso POR estado validado en el servicio (`users.suspend/activate`
  coordinador+admin; `users.block/unlock/delete` admin); nadie se
  suspende/bloquea a sí mismo; eliminado es terminal. En el login,
  suspendido y bloqueado reciben **mensajes específicos** sin entrar;
  toda salida de "activo" **tumba las sesiones vivas al instante**.
- **Sesiones activas visibles y revocables** (01 §5.2): una fila por
  sesión PHP (huella SHA-256, jamás el ID en claro) con dispositivo,
  navegador y SO parseados localmente. Pantalla **"Mis Sesiones"**
  (todos los roles, menú de usuario → Seguridad y sesiones): cerrar un
  dispositivo remoto, "cerrar todas las demás", y la actividad reciente
  de la cuenta. El AuthMiddleware verifica la vigencia en cada request —
  una sesión revocada muere en la siguiente acción (verificado en
  navegador). El admin puede revocar todas las sesiones de un usuario
  desde su ficha (permiso crítico `sessions.revoke_any`).
- **Historial de accesos + reglas de anomalía** (01 §9): todo login
  (exitoso, fallido e incluso contra emails inexistentes), logout, reset
  y cambio de contraseña queda en `historial_accesos`. Reglas activas:
  **dispositivo nuevo** (notifica al usuario), **intentos fallidos**
  (aviso por ventana), **bloqueo automático** de la cuenta a los 15
  fallos en 24h (alerta a administradores), **sesiones simultáneas**
  sobre umbral y **resets repetidos**. Cada disparo queda en
  `eventos_seguridad`, visible en **Auditoría → Accesos y seguridad**
  (admin y auditor, `access_log.view`).
- **Cambiar contraseña desde el perfil** (todas las cuentas): exige la
  actual e **invalida todas las demás sesiones** (01 §5.1); el reset por
  correo también invalida todo. Cron `sesiones.expiradas` como higiene.
  La verificación de email real se difiere a I-3 (`tokens_identidad`).
  E2E ampliado a **255 checks** (sección 23).

### ✉️ v2.31 — Fase I-3: tokens de identidad + verificación de email real + foto universal
- **Bug histórico cerrado**: `email_verificado` bloqueaba el login pero el
  flujo de verificación NUNCA existió — un paciente auto-registrado jamás
  podía entrar. Ahora el registro envía un **correo de verificación real**
  (enlace de 72 h, un solo uso) y `auth/verificar` habilita la cuenta.
  Ciclo completo verificado en navegador: registro → correo → login
  bloqueado con mensaje específico → verificar → dashboard.
- **`tokens_identidad`** (migración 038, 01 §4): un solo mecanismo para
  reset, verificación, OTP e invitaciones — se almacena el **SHA-256**
  (el claro solo viaja en el correo), un solo uso, emitir invalida los
  previos del mismo tipo, expiración por tipo (reset 60 min ·
  verificación 72 h · OTP 10 min · invitación 7 días) y **5 intentos
  fallidos queman un OTP**. La recuperación de contraseña **migró** a
  este mecanismo (`password_reset_tokens` queda como tabla histórica).
- **Reenviar verificación** (`auth/reenviar-verificacion`, enlace en el
  login): respuesta uniforme que no revela si el correo existe. Tras una
  contraseña VÁLIDA, el login sí dice "correo no verificado" (sin filtrar
  a terceros).
- **Foto de perfil para TODOS los roles**: tarjeta en **Mi Cuenta**
  (antes solo el profesional PR-1); mismo almacenamiento autenticado
  `storage/avatares/`. `Session::updateUser` nuevo: refresca datos de
  sesión SIN regenerar el ID (la huella I-2 se conserva). E2E ampliado a
  **266 checks** (sección 24).

### 📱 v2.32 — PWA instalable: service worker + offline + íconos
- **Service worker** (`public/sw.js`, caché versionado): el shell
  (CSS/JS/íconos/manifest, 16 recursos) se precachea y sirve con
  *stale-while-revalidate* — la app abre al instante y se actualiza en
  segundo plano. **Las páginas autenticadas JAMÁS se cachean** (datos de
  salud): navegaciones van red-primero y sin conexión caen a una página
  **offline** de marca con reintento. POST/APIs van directo a la red.
- **Instalable de verdad**: íconos PNG 192/512 + **maskable** generados
  con un encoder PNG puro en PHP (`scripts/generar_iconos.php`, sin GD),
  manifest completo (standalone, portrait, theme color) y
  `apple-touch-icon` restaurado. Tarjeta **"Instalar app"** en Mi Cuenta
  que aparece cuando el navegador ofrece la instalación
  (`beforeinstallprompt`).
- Verificado en navegador: SW registrado y activo con scope correcto y
  el shell completo en Cache Storage. **Web Push queda para su propia
  fase** (requiere claves VAPID/proveedor — la campana in-app y las
  preferencias N-2 ya son la base). E2E ampliado a **272 checks**
  (sección 25).

### 📊 v2.33 — A-1 Analytics por eventos + OP-1/OP-2 Centro de incidentes
- **Pipeline analítico** (migración 039, 09 §2): un **listener comodín
  del EventBus** registra TODO evento de dominio como hecho crudo en
  `eventos_analiticos` (append-only, filtra texto libre — motivos y
  contenido clínico jamás se persisten). El cron calcula
  `agregados_diarios` (14 métricas: operativas, financieras, calidad,
  identidad) con UPSERT idempotente — hoy siempre fresco, ayer congelado.
- **Panel Analítica** (`analitica`): tarjetas del día + serie de 14 días,
  leyendo **exclusivamente de agregados** (regla A-1: los KPIs nuevos
  jamás consultan tablas funcionales). Operativas/calidad para
  coordinador, admin, auditor y contabilidad; las **financieras solo**
  con `analytics.view_financial` (admin, contabilidad, auditor).
  Recalcular bajo demanda con `analytics.refresh`.
- **Centro de incidentes** (`coordinador/incidentes`, 09 §3): la unidad
  de trabajo operativo con código `OPS-`, ciclo
  abierto→en_gestión→(escalado)→resuelto→**cerrado con evidencia
  obligatoria**, bitácora cronológica inmutable y prioridades. Escalar
  exige motivo y notifica a administradores.
- **Incidentes automáticos** (09 §3.3): `SlaBreached` (el cron de SLA
  ahora lo emite al 100%) e `IntegrityAlert` (`ComplianceAlertCreated`,
  prioridad crítica) abren incidente **sin intervención humana, con
  dedupe** — un solo incidente vivo por tipo y entidad; los detonantes
  repetidos se anotan en su bitácora. E2E ampliado a **283 checks**
  (sección 26).

### 🧾 v2.34 — Fase P-5: perfil ampliado + export auditado (dominio Paciente COMPLETO)
- **Perfil ampliado** (migración 040): `uuid_publico` (identificador para
  contratos nuevos — un trigger lo asigna a todo paciente nuevo), estado
  civil, nacionalidad y **sexo biológico separado de la identidad de
  género**; autogestión en Mi Perfil. `observaciones_administrativas`
  internas (roles 3/4, jamás contenido clínico) editables en la ficha
  admin del usuario, auditadas.
- **Export auditado** (02 §8): el paciente descarga **sus propios datos**
  en JSON (habeas data — identidad, direcciones, contactos, familiares,
  aseguramiento, servicios, consentimientos) con `patients.export_own`;
  el admin exporta el expediente administrativo de cualquier paciente con
  `patients.export` (**crítico**). Ambos quedan auditados con alcance.
  **La historia clínica no viaja en el export**: solo el resumen de
  conteos — el contenido se consulta en pantalla con acceso registrado.
- Con P-5, el **dominio Paciente queda COMPLETO** (P-1…P-5). E2E ampliado
  a **292 checks** (sección 27). Se agrega
  `database/vitahome_dump.sql` (dump completo con datos de desarrollo) y
  [docs/GUIA_MIGRACION_EQUIPO.md](docs/GUIA_MIGRACION_EQUIPO.md) para
  montar el proyecto en otro computador.

---

## 🗺️ Pendientes conocidos

**El backlog completo y priorizado vive en [TAREAS.md](TAREAS.md)** — fases
del corpus restantes por dominio, el camino a app móvil (PWA → push →
empaquetado) y la deuda técnica. Resumen:

- **Corpus**: CO-3 (riesgos + políticas versionadas), P-4/P-5 (fusión de
  duplicados, export), I-2..I-5 (sesiones, estados de cuenta), C-6, O-6,
  D3 auto-dispatch, pasarela de pagos, TM-2/3 · LB-2 · PH-2 (nivel 2 del
  trío complementario), dominio 08 IA completo, N-4 canales externos,
  Analytics, Centro de incidentes, E-1 outbox + Integration Gateway.
- **App móvil**: service worker/PWA instalable, notificaciones push,
  empaquetado TWA/Capacitor — la UI ya adoptó estética de app (v2.25).
- **Deuda técnica**: SMTP de producción, saneo de datos E2E, edición de
  perfil profesional desde admin.

El historial de desarrollo por épicas está en [ROADMAP_V2.md](ROADMAP_V2.md).
El plan de mejoras que originó la versión 2.0 está en [MEJORAS.md](MEJORAS.md).
El **mapa de servicios y el roadmap de evolución de la plataforma** están en [ARQUITECTURA.md](ARQUITECTURA.md).
