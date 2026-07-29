# 🗒️ VitaHome — Tareas pendientes

> Estado al **29/07/2026 (v2.25)** — 35 fases del corpus implementadas,
> 33 migraciones, E2E con **200 checks** en verde. Este documento es el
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
- [ ] **I-2 · Estados de cuenta + sesiones**: máquina de estados de la cuenta
  (activa/suspendida/bloqueada) con motivo, `sesiones_activas` visibles y
  revocables por el usuario, `historial_accesos`.
- [ ] **I-3 · Perfil + tokens**: `tokens_identidad` (verificación de email
  real, recuperación unificada), foto de perfil para todos los roles.
- [ ] **I-4 / I-5**: MFA opcional, políticas de contraseña versionadas,
  auditoría de identidad avanzada (ver [01-identidad.md](docs/dominios/01-identidad.md)).

### Dominio 02 — Paciente
- [ ] **P-4 · Familiares autorizados + fusión de duplicados**:
  `familiares_autorizados` con vigencias; pantalla de fusión transaccional
  (registro superviviente, reasignación en bloque, absorbido → eliminado con
  `fusionado_en_paciente_id`, evento `PatientMerged`, permiso `patients.merge`).
- [ ] **P-5 · Perfil ampliado + export**: `uuid_publico`, estado civil,
  nacionalidad, separación sexo/género, `observaciones_administrativas`,
  fotografía, exportación auditada (`patients.export`).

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
- [ ] **CO-3 · Riesgos + políticas versionadas**: registro de riesgos
  (probabilidad×impacto, controles, dueño) + toda política versionada con
  aprobador — **absorbe la UI de publicación de versiones de consentimientos
  generales** (P-3 la dejó a nivel de servicio).
- [ ] **N-4 · Canales externos**: SMS/WhatsApp/push vía proveedores
  (requiere contratos; la infraestructura de preferencias N-2 ya existe).
- [ ] **Analytics**: `eventos_analiticos` + `agregados_diarios`; KPIs nuevos
  solo desde agregados.
- [ ] **Operations · Centro de incidentes**: evolución de `tickets_soporte`,
  incidentes automáticos desde `SlaBreached`/`ComplianceAlertCreated`,
  rol Supervisor componible.

### Dominio 10 — Integración y gobierno
- [ ] **E-1 · Outbox por cron**: el EventBus hoy es síncrono en proceso;
  migrar a outbox sin cambiar contratos (los eventos ya son estándar).
- [ ] **Integration Gateway**: puerta única para terceros (video, labs,
  farmacias, pasarelas, SMS).

---

## 2. Camino a APP MÓVIL (visión del producto)

- [ ] **PWA completa**: el `manifest.json` existe; falta service worker
  (offline básico, instalable con splash) y auditoría Lighthouse.
- [ ] **Notificaciones push** (Web Push para PWA; FCM cuando sea app) — la
  campana in-app y las preferencias N-2 ya son la base.
- [ ] **Empaquetado**: TWA (Android) o Capacitor cuando el negocio lo pida —
  la UI ya adoptó estética app (v2.25: skin, bottom nav flotante, sidebar
  overlay).
- [ ] Gestos móviles (pull-to-refresh, swipe en listas) — opcional.

---

## 3. Deuda técnica

- [ ] **`public/js/` legada**: carpeta nunca cableada (`View::asset` resuelve
  a `public/assets/`); los `View::addScript('js/...')` por vista siguen en
  404 silencioso — migrar lo útil a `public/assets/js/` o retirar las
  referencias (la app funciona con JS inline).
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

1. **CO-3** — cierra Compliance y da la UI de políticas/versiones.
2. **P-4** — fusión de duplicados (la pieza transaccional más valiosa del
   dominio paciente).
3. **I-2** — estados de cuenta + sesiones (seguridad de la app).
4. **Camino PWA/push** — cuando el negocio confirme el lanzamiento móvil.
5. **Analytics + Centro de incidentes** — visibilidad operativa.
6. **IA-0/IA-1** — cuando haya presupuesto de proveedor de IA.

---

*Documento vivo: actualizarlo al cerrar cada fase (junto al changelog del
README y la memoria del proyecto).*
