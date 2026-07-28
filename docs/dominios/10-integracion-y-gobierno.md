# 🌐 Dominio 10 — Integración, APIs, Eventos y Gobierno Arquitectónico

> **Documento de diseño — no contiene código. Cierra la serie de arquitectura
> funcional de VitaHome (dominios 01–09 + este).**
> Define cómo se comunican todos los servicios entre sí y con el mundo
> exterior, y cómo la plataforma evoluciona del Monolito Modular actual hacia
> microservicios **sin big bang y solo cuando el negocio lo justifique**.

**Estado:** Diseño aprobado. A partir de este documento, toda propuesta de
diseño o implementación en VitaHome debe respetar las reglas aquí consolidadas.
**Futuros microservicios:** `integration-gateway`, `api-gateway`.

---

## 1. Integration Gateway — la única puerta hacia terceros

### 1.1 Punto de partida

| Activo | Estado |
|---|---|
| `PaymentGatewayInterface` + sustrato `payment_*` | ✅ designados (06 §5) — el patrón a seguir |
| Regla "integraciones entran por `app/integrations/<proveedor>/`" | 📐 fijada en ARQUITECTURA.md desde el inicio |
| Proveedores contratados | ⬜ ninguno aún — el Gateway nace con su primer contrato |

### 1.2 Diseño

```
Dominio funcional ──(interface del dominio)──► Integration Gateway
                                                  ├─ Adapter del proveedor (intercambiable)
                                                  ├─ Credenciales (vault §1.3)
                                                  ├─ Registro de llamadas (auditoría §1.4)
                                                  ├─ Reintentos / circuit breaker
                                                  └─ Webhook Receiver (entrada de terceros)
```

- **Cada dominio define SU interface** (como `PaymentGatewayInterface`); el
  Gateway aporta el adapter del proveedor concreto. Cambiar de proveedor =
  nuevo adapter, cero cambios en el dominio. Interfaces previstas por la serie:
  pasarelas (06), mapas/rutas (05 §9), mensajería SMS/WhatsApp/Push (09 §1),
  laboratorios y farmacias (07), aseguradoras (06 §7), facturación electrónica
  (06 §6), modelos de IA (08 §2 — el Provider Gateway de IA ES un cliente de
  este Gateway), firma digital y biometría (futuro), HL7/FHIR/PACS/RIS/HIS (futuro).
- **Webhook Receiver**: único endpoint público de entrada para terceros, con
  verificación de firma por proveedor, registro crudo del payload
  (`webhooks_recibidos`: proveedor, evento, payload, firma_valida, procesado) y
  traducción a eventos internos (`WebhookReceived` → evento del dominio).
- **Catálogo de integraciones** (`integraciones`): proveedor, dominio que la
  usa, estado (activa/inactiva/error), salud, última sincronización — visible
  para el Admin.

### 1.3 Credenciales

API keys y secretos **nunca en el repositorio ni en tablas planas**: archivo de
configuración fuera del docroot con permisos restrictivos (patrón hosting
compartido) y soporte de variables de entorno; en BD solo referencias
(`credencial_ref`). Rotación con doble llave (activa + siguiente). Gestión:
`integrations.configure_credentials` — **crítico** (Superadmin, 01 §6.2).

### 1.4 Reglas

1. Ningún módulo consume APIs externas directamente — sin excepciones; una
   llamada HTTP externa fuera del Gateway es defecto de arquitectura.
2. Toda integración es intercambiable (interface + adapter).
3. Toda llamada queda registrada: proveedor, operación, éxito/fallo, duración,
   correlación con la entidad de negocio — sin volcar payloads sensibles
   (política 08 §4 aplica también aquí).
4. Todo error se registra y los reiterados abren incidente automático (09 §3.3).

**Eventos:** emite `IntegrationSucceeded` / `IntegrationFailed` /
`WebhookReceived` / `ExternalSyncCompleted`; consume las solicitudes de los
dominios vía sus interfaces.
**Permisos:** `integrations.view_status` (admin) · `integrations.manage`
(activar/desactivar — admin) · `integrations.configure_credentials` (crítico).

---

## 2. API Gateway — exposición controlada

### 2.1 Punto de partida y destino

Hoy: aplicación web servida por el propio monolito (sesión + CSRF) y endpoints
JSON internos (`api/paciente/slots`, polling del dashboard) bajo la misma
sesión. **Eso se conserva para la web.** El API Gateway nace cuando exista el
primer cliente externo (app móvil o integración de terceros).

### 2.2 Diseño

- **Ruta base versionada**: `/api/v1/...` — módulo API separado del routing web
  actual, montado en el mismo front controller (compatible con hosting
  compartido).
- **Autenticación por cliente**: apps propias → tokens emitidos por Identity
  (01), con expiración y revocación (patrón `sesiones_activas` reutilizado);
  integraciones de terceros → API keys con alcances (scopes = permisos RBAC de
  01 restringidos por llave); OAuth como evolución cuando haya ecosistema.
- **Autorización**: cada endpoint declara su permiso (mismo catálogo 01 §6.2) —
  la API no inventa un modelo de permisos paralelo.
- **Rate limiting**: generaliza el limitador vigente de login
  (`storage/rate_limits`) a políticas por llave/cliente/endpoint.
- **Contratos**: respuestas con envelope estándar (success/message/data/errors —
  ya es la convención interna de los servicios), errores tipados, paginación
  estándar; documentación OpenAPI generada del catálogo de endpoints.
- **Monitoreo**: registro por llamada (cliente, endpoint, latencia, código) →
  métricas en Analytics (09 §2).

### 2.3 Reglas

1. Ningún servicio expone endpoints por fuera del Gateway (web actual incluida:
   su "gateway" es el front controller + middleware vigente).
2. Autenticación solo por Identity; autorización solo por Authorization (01).
3. Todo acceso de API queda auditado.
4. **Versionamiento**: `v1` estable desde su publicación; cambios incompatibles
   = `v2` conviviendo con `v1` + política de deprecación anunciada (mínimo un
   ciclo con ambas). Nunca romper compatibilidad silenciosamente.

---

## 3. Internal Event Bus — formalización del existente

### 3.1 Punto de partida — ya funciona

`Core\EventBus` (síncrono, in-process) sostiene hoy la cadena
`ClinicalClosed → BIFM → CQTP → ACE → ICV` y las notificaciones v2.1. La serie
(01–09) declaró **el catálogo completo de eventos por dominio**. Este diseño
formaliza el contrato.

### 3.2 Contrato de evento (estándar de la plataforma)

| Regla | Detalle |
|---|---|
| **Inmutable** | Un evento publicado no se corrige; se publica otro |
| **Nombre estable** | `DominioSustantivoVerboPasado` (`PaymentApproved`); renombrar = alias temporal + deprecación (vigente: `ClinicalClosed` ↔ `ClinicalRecordSigned`, 04 §10) |
| **Payload mínimo** | UUIDs + datos imprescindibles; **jamás contenido clínico** (04 §9.10) ni datos de identidad completos; el consumidor consulta al dominio dueño con SUS permisos |
| **Versionable** | Campo `schema_version`; agregar campos no rompe, quitar/renombrar exige versión nueva |
| **Idempotente para el consumidor** | Todo listener debe tolerar re-entrega (los críticos ya lo hacen: BIFM valida contra ledger) |
| **Documentado** | Alta en el catálogo §3.4 antes de emitirse |
| **Sin lógica de negocio** | El evento informa QUÉ pasó; el CÓMO reaccionar vive en cada consumidor |

### 3.3 Evolución del transporte (sin cambiar el contrato)

| Etapa | Transporte |
|---|---|
| **Hoy** | Síncrono in-process (suficiente y correcto en el monolito) |
| **E-1 · Outbox** | Tabla `eventos_publicados` (evento, payload, publicado_en, procesado_por[]): los listeners costosos (analítica, notificaciones masivas, integraciones) pasan a procesarse por cron desde el outbox — asincronía real en hosting compartido, con reintentos y sin bloquear al usuario |
| **E-2 · Externo (futuro)** | El outbox se drena hacia un broker (Redis/RabbitMQ/SQS) cuando exista infraestructura; los dominios extraídos consumen del broker. **El contrato §3.2 no cambia en ninguna etapa** — esa es la garantía de migración |

### 3.4 Catálogo de eventos

El catálogo vive consolidado en los documentos de dominio (01 §10, 02 §8,
03 §8, 04 §10, 05 §11, 06 §9, 07 §2.5/3.6/4.6, 08 §7, 09 por servicio).
Regla de gobierno: **ningún evento se emite sin estar declarado en su documento
de dominio** — el documento es el registro.

---

## 4. Health Check · Feature Flags · Configuración

### 4.1 Health Check Service

- Endpoint interno `health` (autenticado para detalle; ping público mínimo):
  verifica BD, escritura en `storage/`, cron vivo (heartbeat de la última
  corrida), correo (modo), integraciones activas (§1.2 catálogo) y flags.
- Presentado como tablero para Admin (`system.health.view`) y consumido por el
  monitoreo de Operations (09 §3). En la fase distribuida, cada microservicio
  publica el suyo y el gateway los agrega — el formato nace estándar hoy.

### 4.2 Feature Flag Service (deuda que la serie convirtió en requisito)

La serie comprometió flags concretos: `insurance.enabled`, `telemedicine.enabled`,
`laboratory.enabled`, `pharmacy.enabled`, `ai.*`, dispatch D3, políticas de
asignación (05 §3.1). Diseño:

- **`feature_flags`**: clave, descripción, estado, **alcance** (global · por
  ciudad · por rol · por % de usuarios para A/B), vigencia, modificado_por.
- Servicio de consulta con caché por request; UI de gestión
  (`feature_flags.manage` — crítico, 01 §6.2: Admin propone, Superadmin activa
  los críticos).
- Todo cambio de flag: auditado + evento `FeatureFlagChanged`.
- Regla: los flags gobiernan **activación de capacidades**, no reemplazan
  permisos — un flag activo nunca salta el RBAC.

### 4.3 Configuration Service

Unifica la lectura de `config/*.php` + tabla `configuracion` (existente) bajo un
solo servicio con precedencia definida (BD > archivo > default), tipado y caché.
Los parámetros configurables comprometidos por la serie (SLA, antelaciones,
vigencias, presupuestos IA, retención) viven aquí.

---

## 5. Comunicación entre servicios — reglas y matriz

### 5.1 Síncrono vs. asíncrono

- **Síncrono** (llamada directa a servicio) solo cuando la respuesta es
  imprescindible para continuar: autenticación/autorización (01), consulta de
  slots (05→Availability), verificación de aptitud al asignar (05→03), Policy
  Guard de IA (08). En el monolito es una llamada de clase; en la fase
  distribuida será HTTP/gRPC — por eso **toda llamada síncrona entre dominios
  pasa por el servicio del dominio dueño, nunca por sus tablas** (regla vigente
  desde ARQUITECTURA.md, ratificada).
- **Asíncrono por defecto** para reacciones: la cadena post-cierre clínico,
  notificaciones, analítica, compliance — nada de eso bloquea el flujo del
  usuario (con E-1 outbox se vuelve literal).

### 5.2 Matriz de dependencias (dirección permitida →)

| Dominio | Depende de | **Prohibido depender de** |
|---|---|---|
| Core/Identity (01) | — | Cualquier dominio funcional |
| Patient (02) | 01 | Clinical (solo copias de cortesía por evento, 04 §6) |
| Professional (03) | 01 | Payment, Clinical |
| Clinical (04) | 01, 02, 03 | **Payment/Financial** (la firma emite evento; jamás consulta pagos) |
| Appointment/Operations (05) | 01, 02, 03; consume eventos de 06 | Contenido de Clinical (solo hechos: firmada sí/no) |
| Payment/Financial (06) | 01, 05 | **Clinical** (reacciona a `ClinicalRecordSigned`, nunca lee contenido) |
| Pharmacy/Lab/Telemedicine (07) | 01, 04 (contratos), 05, 06 | Contenido clínico como fuente |
| AI (08) | Consume de todos vía permisos del usuario | Ser dueña de datos maestros; escribir directo |
| Notification/Analytics/Compliance (09) | Consumen eventos de todos | Lógica de negocio; modificar procesos |
| Integration/API (10) | 01 (auth) | Lógica de dominio (solo transporte y traducción) |

Violaciones de esta matriz son defectos de arquitectura, no "atajos".

---

## 6. Roadmap de evolución — monolito → microservicios

| Fase | Contenido | Disparador |
|---|---|---|
| **1 · Monolito Modular** (actual) | Un proyecto PHP, dominios separados por servicios/eventos, hosting compartido. **Aquí se implementa toda la serie 01–09** | — |
| **2 · Extracción de alto tráfico** | Notification → AI → Analytics: los primeros candidatos porque son consumidores de eventos sin estado de negocio crítico; salen vía outbox (E-1→E-2) con el monolito como fuente de verdad | Volumen de mensajes/costo de IA que degrade al monolito |
| **3 · Extracción de dominios críticos** | Payments → Clinical → Appointments, con patrón **strangler fig**: el dominio nuevo atiende tras el API Gateway, el monolito delega gradualmente, los datos migran por corte controlado | Equipos dedicados + necesidad real de escala/aislamiento |
| **4 · Plataforma distribuida** | API Gateway al frente, mensajería (E-2), observabilidad, alta disponibilidad, cloud native | Escala empresarial multi-sede |

**Principios de migración (se adoptan como norma):** un dominio solo se extrae
con justificación medible (transacciones, escala independiente, equipo
dedicado, despliegue independiente, aislamiento de fallos, integraciones
complejas, rendimiento). **Nunca por moda ni anticipación.** La preparación no
es opcional: contratos de eventos (§3.2), fronteras de la matriz (§5.2) y
UUIDs públicos (01 §4) son lo que hace posible extraer sin reescribir.

---

## 7. Gobierno arquitectónico

### 7.1 El cuestionario de admisión (obligatorio para toda funcionalidad nueva)

Antes de diseñar o implementar cualquier funcionalidad, responder por escrito
(en el issue/documento de la funcionalidad):

1. ¿A qué dominio pertenece?
2. ¿Ya existe un servicio responsable?
3. ¿Genera eventos? ¿Cuáles? (declararlos en el doc del dominio)
4. ¿Consume eventos? ¿Cuáles?
5. ¿Quién es el dueño de los datos?
6. ¿Qué roles interactúan y con qué permisos (notación 01 §6.2)?
7. ¿Qué reglas de negocio aplica?
8. ¿Qué impacto tiene sobre la auditoría?
9. ¿Qué impacto tiene sobre seguridad/privacidad?
10. ¿Debe vivir en un dominio existente o justifica uno nuevo?

**Regla de oro:** si puede vivir en un dominio existente, NO se crea un
servicio nuevo.

### 7.2 Principios permanentes de la plataforma

Arquitectura modular · separación por dominios · alta cohesión y bajo
acoplamiento · SOLID · Clean Architecture · DDD · Event Driven · Repository +
Service Layer · auditoría obligatoria · seguridad por defecto (default-deny,
01) · trazabilidad completa · PHP 8.2 compatible · Shared Hosting durante la
fase monolito · preparación Cloud Native. *(Nota vigente de ARQUITECTURA.md: la
UI conserva el design system propio — Bootstrap/jQuery descartados con razón
registrada.)*

### 7.3 Visión de largo plazo

VitaHome evoluciona hacia una **Plataforma Integral de Salud Digital**:
domiciliaria (hoy), clínicas y centros médicos, redes de profesionales,
laboratorios y farmacias, programas empresariales, preventiva, telemedicina e
IA. Las semillas ya están plantadas en la serie: multi-empresa reservado en
Identity (01 §10 `CompanyCreated`), convenios empresariales (06 §7), flags por
ciudad (§4.2), personalización por institución (08). **Incorporar un dominio
nuevo jamás debe modificar los existentes** — esa es la prueba ácida de esta
arquitectura.

---

## 8. La serie completa — corpus de arquitectura de VitaHome

| Doc | Dominio | Fases de implementación |
|---|---|---|
| [ARQUITECTURA.md](../../ARQUITECTURA.md) | Mapa maestro y gap analysis | Olas |
| [01-identidad.md](01-identidad.md) | Identity · Auth · RBAC · Perfil | I-1…I-5 |
| [02-paciente.md](02-paciente.md) | Patient Service | P-1…P-5 |
| [03-profesional.md](03-profesional.md) | Professional Service | PR-1…PR-5 |
| [04-clinico.md](04-clinico.md) | Clinical Service (HCE) | C-1…C-6 |
| [05-operaciones.md](05-operaciones.md) | Appointment · Availability · Dispatch · No Show · SLA | O-1…O-6 |
| [06-financiero.md](06-financiero.md) | Payment · Financial · Insurance · Billing | F-1…F-6 |
| [07-farmacia-laboratorio-telemedicina.md](07-farmacia-laboratorio-telemedicina.md) | Extensión clínica | TM/LB/PH |
| [08-inteligencia-artificial.md](08-inteligencia-artificial.md) | Plataforma de IA | IA-0…IA-5 |
| [09-transversales.md](09-transversales.md) | Notification · Analytics · Operations · Compliance | N/A/OP/CO |
| **10 (este)** | Integración · APIs · Eventos · Gobierno | E-1…E-2 + roadmap |

**Ruta crítica de implementación recomendada** (dependencias entre fases):
`I-1 (RBAC)` → `Config+Flags (§4.2-4.3) + cron` → `O-1 (estados) / C-1 (evolución
estructurada) / N-1 (SMTP)` → y desde ahí, cada dominio avanza por sus fases en
paralelo según prioridad de negocio.

---

*Fin de la serie de arquitectura funcional. Este corpus es la referencia
normativa: toda propuesta futura de diseño, implementación o refactorización se
valida contra el cuestionario §7.1, la matriz §5.2 y los contratos de eventos
§3.2 antes de escribir la primera línea de código.*
