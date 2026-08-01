# 🗒️ VitaHome — Tareas pendientes

> Estado al **01/08/2026 (v2.34)** — 42 fases del corpus implementadas,
> 40 migraciones, E2E con **292 checks** en verde, PWA instalable.
> Dominios Paciente e Identidad (I-1..I-3) cerrados. Dominio Compliance
> COMPLETO (CO-1 + CO-2 + CO-3); dominio Paciente con P-1…P-4. Este documento es el
> backlog vivo: lo que falta del corpus de arquitectura
> ([docs/dominios/](docs/dominios/)) más la deuda técnica conocida.
>
> **Decisión de negocio vigente:** lanzamiento por etapas — primero los
> servicios médicos; el trío complementario (telemedicina, laboratorio,
> farmacia) está construido pero APAGADO (interruptor por servicio en
> Admin → Feature Flags).

---

## 1. Fases del corpus por implementar

### Dominio 01 — Identidad
- [x] ~~**I-2 · Estados de cuenta + sesiones**~~ — **hecho en v2.30**:
  máquina de estados con motivo, "Mis Sesiones" revocables, historial de
  accesos y 5 reglas de anomalía activas (bloqueo automático incluido).
- [x] ~~**I-3 · Perfil + tokens**~~ — **hecho en v2.31**: `tokens_identidad`
  (verificación de email REAL — bug histórico cerrado —, reset migrado,
  OTP listo), foto de perfil para todos los roles en Mi Cuenta.
- [ ] **I-4 / I-5**: UI de administración RBAC, OTP email como segundo
  factor (el token ya existe), MFA/TOTP, `usuario_perfil` (idioma, zona
  horaria), UUIDs públicos, políticas de contraseña versionadas
  (ver [01-identidad.md](docs/dominios/01-identidad.md)).

### Dominio 02 — Paciente
- [x] ~~**P-4 · Familiares autorizados + fusión de duplicados**~~ — **hecho
  en v2.27**: autorizaciones combinables/revocables + fusión transaccional
  con clínico intacto (verificado por el verificador de integridad).
- [x] ~~**P-5 · Perfil ampliado + export**~~ — **hecho en v2.34**:
  uuid_publico con trigger, estado civil/nacionalidad/sexo biológico,
  observaciones administrativas, export habeas data + export admin
  crítico auditados. **Dominio Paciente COMPLETO (P-1…P-5).**

### Dominio 03 — Profesional
- [ ] **PR-4 / PR-5**: fases restantes del ciclo del profesional
  (ver [03-profesional.md](docs/dominios/03-profesional.md)) — evaluación de
  desempeño ligada a CQTP/ICV, gestión avanzada de tarifas y coberturas.
- [ ] Edición del perfil del profesional desde el admin (hoy: alta completa +
  autogestión del profesional).

### Dominio 04 — Clínico
- [ ] **C-6**: fase final del dominio (ver [04-clinico.md](docs/dominios/04-clinico.md)).
- [ ] Importar el **catálogo CIE-10 oficial completo** (hoy: subconjunto
  curado de 80 códigos de atención primaria).

### Dominio 05 — Operaciones
- [ ] **O-6**: fase final del dominio operativo.
- [ ] **Dispatch D3**: asignación automática total tras feature flag
  (D2 propuesta-con-confirmación ya operando; D3 requiere madurar la tasa de
  acierto del motor — `estadisticas()` ya la mide).

### Dominio 06 — Financiero
- [ ] **Pasarela de pagos en línea** sobre el sustrato `payment_*` reservado
  (hoy: transferencia con verificación manual). Incluye Wallet (futuro).
- [ ] **Pago tipo `farmacia`** integrado al circuito de pagos (hoy los
  pedidos PH-1 se cobran contra entrega; el esquema `pagos` está atado a
  solicitudes y necesita generalizarse).
- [ ] **Insurance Platform**: validación real de cobertura sobre el
  aseguramiento declarado (P-2), tras flag `insurance.enabled`.

### Dominio 07 — Farmacia · Laboratorio · Telemedicina (nivel 2+)
- [ ] **TM-2 · Sala integrada**: video embebido en VitaHome (WebRTC vía
  Gateway: Jitsi API/Daily/Twilio), chat de sesión, métricas de calidad
  automáticas. **TM-3 · Grabación** con doble consentimiento y retención.
- [ ] **LB-2 · Comparativos**: historial de resultados del paciente por tipo
  de examen (metadatos).
- [ ] **PH-2 · Integración**: catálogo de medicamentos sincronizado,
  disponibilidad/precio en línea, dispensación parcial formal.

### Dominio 08 — Plataforma de IA (completo por implementar)
- [ ] **IA-0 · AI Core**: Provider Gateway, Prompt Registry versionado,
  Policy Guard (lista dura de datos de identidad), presupuestos.
- [ ] **IA-1 · Patient Assistant** (primera por menor riesgo) → IA-2..IA-5
  (triaje de dos capas, copiloto clínico como PROPUESTA, resúmenes).

### Dominio 09 — Transversales
- [x] ~~**CO-3 · Riesgos + políticas versionadas**~~ — **hecho en v2.26**:
  registro de riesgos con severidad calculada y matriz, políticas con doble
  control creador≠aprobador, y la UI de versiones de consentimientos.
- [ ] **N-4 · Canales externos**: SMS/WhatsApp/push vía proveedores
  (requiere contratos; la infraestructura de preferencias N-2 ya existe).
- [x] ~~**Analytics (A-1)**~~ — **hecho en v2.33**: eventos_analiticos con
  listener comodín + agregados_diarios (cron) + panel por permisos. Falta
  A-2/A-3: dashboards configurables, exportes auditados, migrar los
  dashboards viejos a agregados.
- [x] ~~**Operations · Centro de incidentes (OP-1/OP-2)**~~ — **hecho en
  v2.33**: incidentes OPS- con bitácora y evidencia + automáticos desde
  SlaBreached/ComplianceAlertCreated con dedupe. Falta OP-3: tablero de
  supervisión + rol Supervisor componible.

### Dominio 10 — Integración y gobierno
- [ ] **E-1 · Outbox por cron**: el EventBus hoy es síncrono en proceso;
  migrar a outbox sin cambiar contratos (los eventos ya son estándar).
- [ ] **Integration Gateway**: puerta única para terceros (video, labs,
  farmacias, pasarelas, SMS).

---

## 2. Camino a APP MÓVIL (visión del producto)

> 📲 Guía de instalación para usuarios:
> [docs/GUIA_INSTALAR_APP.md](docs/GUIA_INSTALAR_APP.md)

- [x] ~~**PWA completa**~~ — **hecho en v2.32**: service worker versionado
  (shell precacheado, páginas autenticadas jamás cacheadas, fallback
  offline), íconos PNG 192/512 + maskable, tarjeta "Instalar app".
  Queda opcional: auditoría Lighthouse formal.
- [ ] **Notificaciones push** (Web Push para PWA; FCM cuando sea app) —
  requiere claves VAPID y librería de cifrado (RFC 8291) o proveedor; el
  service worker v2.32 ya es el receptor natural (`push`/`notificationclick`).
- [ ] **Empaquetado**: TWA (Android) o Capacitor cuando el negocio lo pida —
  la UI ya adoptó estética app (v2.25: skin, bottom nav flotante, sidebar
  overlay).
- [ ] Gestos móviles (pull-to-refresh, swipe en listas) — opcional.

---

## 3. Deuda técnica

- [x] ~~**`public/js/` legada**~~ — **hecho en v2.28**: carpeta eliminada
  del repo y retirados los 6 `addScript()` que 404eaban en silencio (la
  app funciona con JS inline + `assets/js/app.js`).
- [ ] **SMTP de producción**: configurar `SMTP_*` reales (el driver nativo
  está listo; en local registra en `notificaciones_email` + `mail.log`).
- [ ] **Datos E2E**: cada corrida del suite publica una versión nueva de
  términos y acumula datos de prueba — script de saneo de BD dev.
- [ ] **Firmas dev reselladas**: `scripts/resellar_firmas.php` fue una
  operación única (reloj CLI desalineado, era pre-v2.19); en producción ese
  procedimiento exige gobernanza (aprobación superadmin).
- [ ] **Git**: consolidar estrategia de ramas (main ← develop ← feature/*),
  abrir PR de `develop` hacia `main` cuando se decida publicar.

---

## 4. Orden sugerido (criterio del corpus)

1. ~~**CO-3**~~ ✅ hecho (v2.26) — Compliance completo.
2. ~~**P-4**~~ ✅ hecho (v2.27) — fusión de duplicados operando.
3. ~~**I-2**~~ ✅ hecho (v2.30) — cuenta y sesiones aseguradas.
4. ~~**I-3**~~ ✅ hecho (v2.31) — verificación de email + tokens.
5. ~~**PWA**~~ ✅ hecho (v2.32) — instalable con service worker.
6. ~~**Analytics + Centro de incidentes**~~ ✅ hecho (v2.33).
7. ~~**P-5**~~ ✅ hecho (v2.34) — dominio Paciente completo.
8. **Pasarela de pagos** o **Web Push** — según prioridad del negocio.
9. **IA-0/IA-1** — cuando haya presupuesto de proveedor de IA.

> 💻 Traslado de equipo: [docs/GUIA_MIGRACION_EQUIPO.md](docs/GUIA_MIGRACION_EQUIPO.md)
> (dump completo en `database/vitahome_dump.sql`).

---

*Documento vivo: actualizarlo al cerrar cada fase (junto al changelog del
README y la memoria del proyecto).*
