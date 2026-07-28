# 🧭 MEJORAS.md — Auditoría de Experiencia por Rol

> ✅ **ESTADO (28/07/2026): las 5 fases del plan fueron implementadas y verificadas**
> (test E2E de 28 checks en verde + recorrido navegado con los 4 roles).
> Este documento se conserva como registro de la auditoría original.
> Ver el estado actual del producto en [README.md](README.md).

> **Metodología:** recorrido real de la app (28/07/2026) tomando el rol de cada usuario:
> registro → paciente (solicitar + pagar) → coordinador (validar pago + asignar) → profesional
> (atención + historia clínica + firma) → admin (finanzas, usuarios, monitor).
> Cada hallazgo fue reproducido en el navegador contra la instalación local.
>
> **Principios de este documento (pedidos por el producto):**
> 1. **Sencillez ante todo** — ningún flujo debe tener más pasos de los estrictamente necesarios.
> 2. **Calidad gráfica alta** — la interfaz debe verse profesional y coherente.
> 3. **El coordinador autoriza servicios** y **aprueba pagos manualmente** (pagos por transferencia bancaria).

---

## 🔴 P0 — Bugs que rompen la experiencia (corregir primero)

Estos se encontraron navegando; varios dejan a un rol sin poder trabajar.

| # | Rol | Problema | Evidencia |
|---|-----|----------|-----------|
| 1 | Profesional | **"Ver Detalle" da 404.** El `&id=` va URL-encodeado dentro del parámetro `route` (`route=profesional%2Fcita%2Fdetalle%26id%3D19`). El profesional **no puede abrir sus citas** desde la agenda. | `views/profesional/agenda.php` (generación del href) |
| 2 | Profesional | **Sidebar con 4 enlaces muertos**: `profesional/dashboard`, `/solicitudes`, `/historial`, `/perfil` no existen como rutas. Y **Disponibilidad, que sí existe, no aparece en el menú**. | `config/routes.php:106-121` vs. layout del sidebar |
| 3 | Coordinador | **Sidebar con 3 enlaces muertos**: `coordinador/pagos`, `/solicitudes`, `/profesionales` → 404. La ruta real de trabajo es `coordinador/bandeja`. | `config/routes.php:94-100` |
| 4 | Admin | **5 enlaces muertos**: Accesos Rápidos a `admin/pacientes`, `/profesionales`, `/coordinadores` y nav móvil a `admin/reportes`, `/configuracion` → 404. | `config/routes.php:143-154` |
| 5 | Coordinador | **Centro de Alertas sin contenido**: las notificaciones se renderizan sin texto del mensaje (solo "Notificación / Prioridad: Baja"). | `?route=coordinador/alertas` |
| 6 | Profesional | **Diálogos `confirm()` con encoding roto**: "Est seguro de cerrar la historia clínica? … accin … sellar" (faltan tildes/¿). | `views/profesional/historia_clinica.php` |
| 7 | Paciente | **Alertas de pago duplicadas apiladas** (3 banners idénticos de $120.000 uno tras otro) + un reloj "00:48" flotante sin etiqueta ni contexto en el dashboard. | `views/paciente/dashboard/index.php` |
| 8 | Profesional | Una solicitud **"Completada" aparece bajo "Próximos Servicios"** en la agenda. | Filtro de la consulta de agenda |
| 9 | Datos | En admin aparece una **solicitud sin código de ticket y con tarifa $100** (fila anómala), y las solicitudes **"Pendiente" (sin asignar) muestran un profesional** en la tabla — confunde al operador. | `admin/solicitudes`, `admin/finanzas` |
| 10 | Negocio | **Se puede "Iniciar Atención" semanas antes de la fecha agendada** (se inició el 28/07 una cita del 11/08) — sin validación de fecha. | `ProfesionalController::postIniciar` |
| 11 | Negocio | **El coordinador puede asignar profesional a solicitudes "Sin pago"** — el botón "Asignar Prof." aparece igual. Con el nuevo modelo de aprobación manual esto debe bloquearse. | `views/coordinador/bandeja.php` |
| 12 | Copy | Historia clínica muestra **"Edad: No especificada años"**; modalidades en minúscula cruda ("domicilio", "consultorio") en toda la app. | Vistas varias |

**Criterio de cierre de P0:** cero enlaces 404 en los 4 roles, cero textos con encoding roto, y las listas muestran solo lo que corresponde a su título.

---

## 💸 Cambio de modelo de pago: transferencia bancaria con aprobación manual

**Hoy:** el checkout dice *"Stripe Secure Checkout"* y un botón "💳 Pagar con Stripe" que aprueba el pago al instante (mock). El coordinador tiene "Validar Pago" pero **valida a ciegas**: no ve monto, referencia ni comprobante, y el motivo va hardcodeado.

**Nuevo flujo propuesto (mínimo de pasos):**

### Lado paciente (2 pasos)
1. Al confirmar la solicitud, la pantalla de **Resumen Económico** muestra:
   - Monto total y código de referencia (= ticket, ej. `VH-20260728-1005`).
   - **Datos bancarios de VitaHome** en una tarjeta copiable (banco, tipo y número de cuenta, titular, NIT) con botón "Copiar".
   - Instrucción de una línea: *"Transfiere el monto exacto usando el código como referencia."*
2. Botón único **"Ya transferí — subir comprobante"** → sube foto/PDF (campo `file`, ya existe soporte en `core/Request.php`) → estado pasa a **"Pago en verificación"**.
   - El dashboard del paciente muestra ese estado con mensaje tranquilizador ("Un coordinador verificará tu pago, normalmente en menos de X horas").

### Lado coordinador (1 clic por decisión)
En la **Bandeja**, la tarjeta de pago pendiente debe mostrar **la evidencia antes de decidir**:
- Monto esperado vs. referencia reportada, fecha de envío del comprobante.
- **Miniatura del comprobante** con clic para ampliar (modal/lightbox).
- Botones: **✅ Aprobar pago** (1 clic) y **✖ Rechazar** (pide motivo corto, que hoy va fijo en el HTML: `bandeja.php:117`).
- Al aprobar/rechazar se notifica al paciente automáticamente (in-app + email vía `MailService`).

### Implementación técnica sugerida
- Nueva tabla o columnas en la intención de pago: `comprobante_path`, `comprobante_subido_en`, `verificado_por`, `verificado_en`, `motivo_rechazo`.
- Guardar comprobantes **fuera del docroot** (`storage/comprobantes/`) y servirlos por ruta autenticada (solo coordinador/admin/dueño).
- Renombrar/retirar toda referencia a Stripe del checkout (`views/paciente/checkout.php:58,70`). La abstracción `PaymentGatewayInterface` puede quedarse: la "pasarela" ahora es `TransferenciaManualGateway`.
- Estados: `Pago Pendiente → Pago en Verificación → Pago Verificado | Pago Rechazado` (los dos últimos ya existen en `tabla_estados`).
- Datos bancarios en `config/app.php` o tabla de configuración (no hardcodeados en la vista).

---

## ✅ Autorización de servicios por el coordinador

Requisito: **ningún servicio avanza sin el visto bueno del coordinador**. Para no agregar pasos, se propone **una sola pantalla de decisión** en la bandeja:

- La tarjeta de cada solicitud nueva concentra TODO lo que el coordinador necesita: paciente, especialidad, modalidad, fecha/hora pedida, triaje (si hubo síntomas de alarma), estado del pago **y el comprobante**.
- **Una decisión, dos efectos:** el botón "Aprobar" valida el pago **y autoriza el servicio** en el mismo acto (internamente son dos transiciones, para el coordinador es un clic). "Rechazar" pide motivo y notifica.
- Tras aprobar, la misma tarjeta cambia a modo "Asignar profesional" (el flujo MCAI actual de 2 clics ya funciona bien — conservarlo).
- **Regla dura:** el botón "Asignar Prof." no debe existir para solicitudes sin pago aprobado (hoy sí aparece).

Resultado: el ciclo del coordinador queda en **2 pantallas y 3 clics** por servicio: Bandeja → Aprobar (pago+servicio) → Asignar → confirmado.

---

## 🎨 Mejoras gráficas (la base es buena; falta ejecución consistente)

El sistema de tokens (`variables.css`) es sólido: paleta médica azul/teal, escala Slate, espaciado 4px, sombras y radios bien definidos. Los problemas están en la capa de aplicación:

1. **La fuente Inter nunca se carga.** Está primera en `--font-family` pero no hay `@font-face` ni link a Google Fonts → todo se ve en Segoe UI. Solución: self-host `Inter-Variable.woff2` en `public/assets/fonts/` + `@font-face` (compatible con hosting compartido, sin dependencia externa).
2. **Emojis como iconografía** (👁️ 🔒 ✉️ 💾 📍 ⏱️ ☕ 👔 ⚕️…). Se ven distintos en cada SO y restan seriedad a un producto de salud. Reemplazar por un set SVG inline consistente (Lucide/Heroicons, stroke 1.5, `currentColor`) — sin CDN, pegados como sprite o parcial PHP (`views/components/icon.php`).
3. **Sistema de notificaciones:** sustituir los banners apilados por **toasts** autodescartables + **agrupar duplicados** ("Tienes 3 pagos pendientes → Resolver" en un solo banner con contador).
4. **Badges de estado unificados:** los colores ya existen (`--status-*`); crear un único componente badge y usarlo igual en paciente, coordinador, admin y profesional (hoy cada vista lo resuelve distinto).
5. **Capitalización y copy:** "Domicilio / Consultorio / Virtual" (no minúscula cruda), eliminar "No especificada años", códigos de ticket siempre (nunca "Solicitud #19" interno — usar `VH-…`).
6. **Tablas → tarjetas en móvil:** las tablas de admin (finanzas, usuarios, solicitudes) desbordan en pantallas pequeñas; en `< 768px` renderizarlas como tarjetas apiladas (patrón ya usado en la bandeja del coordinador).
7. **Jerarquía de dashboards:** el dashboard admin es una parrilla plana de 12+ KPIs del mismo tamaño. Agrupar: 3-4 KPIs primarios grandes arriba (los accionables: pagos por verificar, sin asignar, programados hoy), lo secundario en tarjetas menores o colapsable.
8. **Identidad:** logo real + favicon + pantalla de login con imagen/ilustración de marca (hoy es solo el wordmark). Es lo primero que ve todo usuario.
9. **Estados vacíos:** el patrón "☕ Día libre" del profesional es bueno — replicarlo (con SVG, no emoji) en bandeja vacía, sin solicitudes, sin encuestas, etc.
10. **Microinteracciones baratas:** transición al pasar de estado (ya hay tokens de `--transition-*`), skeleton simple en dashboards, foco visible consistente (ya existe `--shadow-focus`, aplicarlo en todos los controles).

---

## 🪶 Simplicidad por rol (quitar pasos y fricción)

### Paciente
- **Solicitar servicio:** hoy el paciente elige fecha + hora inicio + **hora fin** a mano, sin ver disponibilidad → genera solicitudes imposibles de asignar (el seed del profesional solo atiende martes). Cambiar a: elegir especialidad → la app muestra **slots disponibles reales** (día/hora clicable, duración fija por especialidad). Se eliminan 2 campos y la principal fuente de error del sistema.
- **Precio visible antes de confirmar:** hoy el monto ($120.000) aparece recién en el checkout. Mostrarlo en el formulario apenas se elige especialidad/modalidad.
- **Un solo CTA en el dashboard:** el estado actual + siguiente acción ("Sube tu comprobante", "Tu profesional llega el martes 10:00") — ya existe la tarjeta "ESTADO ACTUAL / Paso X de 5", potenciarla y quitar el ruido alrededor.

### Profesional
- Arreglar Ver Detalle (P0-1) y enlazar Disponibilidad en el menú (P0-2).
- **Iniciar Atención → Historia Clínica → Firmar** ya es un buen flujo de 3 pasos; solo falta validar que la atención se inicie el día del servicio (P0-10) y autoguardado visible del borrador (ya existe guardado local offline — mostrar "Borrador guardado ✓" con timestamp).

### Coordinador
- Todo su trabajo debe vivir en **una sola pantalla (Bandeja)** con la pestaña activa por defecto en "requieren acción". Dashboard = solo lectura.
- Aprobar pago+servicio en 1 clic con evidencia visible (ver secciones anteriores).
- Alertas con mensaje real y clic → lleva a la solicitud correspondiente.

### Admin
- **Crear usuarios internos:** hoy no existe forma de dar de alta profesionales ni coordinadores (el registro público es solo pacientes). Es bloqueante para operar de verdad: botón "➕ Crear usuario" en Gestión de Usuarios (rol, datos básicos, contraseña temporal con cambio forzado al primer login).
- **Marcar liquidaciones como pagadas** (dispersión de honorarios): el panel financiero es de solo lectura y todo honorario queda "Pendiente" para siempre. Acción "Marcar pagada" (con fecha y referencia de transferencia al profesional) — cierra el ciclo financiero.
- Corregir datos engañosos del monitor (P0-9).

---

## 🗺️ Plan sugerido por fases

| Fase | Contenido | Impacto |
|------|-----------|---------|
| **1. Reparar** | Todos los P0 (enlaces muertos, encoding, alertas vacías, listas mal filtradas, validación de fechas) | La app deja de "sentirse rota"; cada rol puede completar su trabajo |
| **2. Pago por transferencia** | Checkout con datos bancarios + subida de comprobante + aprobación/rechazo con evidencia en bandeja + notificaciones + bloqueo de asignación sin pago aprobado | Cumple el modelo de negocio real |
| **3. Autorización + slots** | Aprobación unificada del coordinador; selector de slots reales en solicitar servicio; precio visible | Menos pasos, cero solicitudes imposibles |
| **4. Pulido visual** | Inter self-hosted, iconos SVG, badges unificados, toasts, tablas responsivas, jerarquía de dashboards, logo/favicon | Percepción de producto de alta calidad |
| **5. Operación completa** | Alta de usuarios internos, dispersión de liquidaciones, KPIs pendientes del AdminDashboardService | Producto operable de punta a punta sin tocar la BD |

---

*Generado a partir de una auditoría navegada real con los 4 roles seed. Los flujos de prueba crearon la solicitud `VH-20260728-1005` (ciclo completo hasta cierre ACE) y validaron el pago de `VH-20260703-1001`.*
