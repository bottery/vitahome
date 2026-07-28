# 💰 Dominio 06 — Ecosistema Financiero (Payment · Financial · Insurance · Billing)

> **Documento de diseño — no contiene código.**
> Todo el flujo monetario de VitaHome: del pago del paciente a la liquidación
> del profesional y la información financiera de la empresa. Tres servicios con
> fronteras estrictas: **Payment procesa, Financial administra, Insurance
> conviene** — ninguno invade al otro.
>
> Formato canónico de la serie ([01-identidad.md](01-identidad.md)): permisos
> `dominio.accion`, eventos con contrato, fases sin ruptura.

**Estado:** Diseño aprobado para implementación por fases (§13).
**Futuros microservicios:** `payment-service`, `financial-service`, `insurance-service`.

---

## 1. Principios rectores

1. **Nada financiero se elimina**: pagos, liquidaciones y asientos son
   inmutables; los errores se corrigen con movimientos de reversa (nota,
   reembolso, anulación), nunca editando historia.
2. **Doble verdad prohibida**: el valor del servicio se congela como snapshot al
   crear la solicitud (vigente); todo cálculo posterior parte de ese snapshot.
3. **Pagos ≠ contabilidad**: Payment registra el dinero que entra; Financial lo
   transforma en información (liquidaciones, cierres, indicadores). Desacoplados
   por eventos.
4. **El humano aprueba** (modelo vigente): mientras el método sea transferencia,
   la aprobación es manual del coordinador con evidencia visible; el diseño
   multi-pasarela no cambia esta regla — la automatiza solo donde el proveedor
   dé confirmación verificable (webhook), y siempre con reversa administrativa.
5. **Cierres que cierran**: un período contable cerrado bloquea modificaciones
   retroactivas; los ajustes posteriores entran al período siguiente con
   referencia cruzada.
6. **Multi-pagador desde el diseño**: una cita puede financiarse por N fuentes
   (particular hoy; copago + aseguradora + convenio empresarial mañana) sin
   rediseñar el núcleo.

---

## 2. Punto de partida — qué existe hoy

| Capacidad | Estado | Hoy vive en |
|---|---|---|
| Intención de pago por solicitud, con snapshot 80/20 | ✅ | `pagos` + `solicitudes` (tarifa, honorario, margen — inmutables) |
| Transferencia + comprobante + aprobación manual con evidencia | ✅ v2.0 | `CheckoutService`, bandeja coordinador, `storage/comprobantes/` |
| Idempotencia de la decisión + notificaciones | ✅ v2.0/2.1 | `CoordinadorService::validarPago` |
| Liquidación automática al cierre clínico (BIFM) | ✅ | `LiquidationService`, `liquidaciones` |
| Ledger append-only (CREDITO honorarios) | ✅ | `ledger` |
| Dispersión de honorarios con referencia | ✅ v2.0 | `admin/finanzas/liquidacion/pagar` |
| Panel financiero (recaudo, margen, por cobrar/pagar) | ✅ | `AdminFinanzasService` |
| Catálogo de métodos de pago | ✅ tabla | `metodos_pago` (flujo activo: transferencia) |
| **Dominio `payment_*` huérfano** | 🟡 | `payment_intents`, `payment_methods`, `payment_transactions`, `payments` + `PaymentGatewayInterface`/`MockPaymentGateway` — **este diseño le da destino (§5)** |
| Reembolsos, anulación, expiración, recibos, descuentos/impuestos | ⬜ | Este diseño |
| Nómina consolidada, notas, conciliación, cierres, rol Contabilidad | ⬜ | Este diseño |
| Aseguramiento declarado del paciente | 📐 | Diseñado en 02 P-2 — Insurance construye encima |

---

## 3. Payment Service

### 3.1 Estados del pago — reconciliación

| Estado del enunciado | Resolución | id actual / nuevo |
|---|---|---|
| Pendiente | ✅ existente | 10 |
| Comprobante cargado / En revisión | **Un solo estado derivado** (pendiente + comprobante presente) — en nuestro flujo cargar el comprobante ES entrar en revisión; persistirlos por separado duplicaría verdad (vigente desde v2.0, se ratifica) | derivado |
| Aprobado | ✅ existente ("Verificado") | 11 |
| Rechazado | ✅ existente | 12 |
| **Reembolsado** | Nuevo estado persistido (§3.3) | nuevo (25) |
| **Anulado** | Nuevo: pago que nunca debió existir (error operativo), distinto del rechazo (comprobante inválido) y del reembolso (dinero devuelto) | nuevo (26) |
| **Expirado** | Nuevo: pendiente sin comprobante tras N días (§3.4) | nuevo (27) |

Mismo criterio del dominio 05: ids nuevos, **jamás renumerar** los existentes.

### 3.2 Información del pago — campos que se agregan

Sobre la tabla `pagos` vigente: `codigo` único de pago (PAY-… ya se genera como
referencia; se formaliza), `descuento`, `impuestos` (0 por defecto; el snapshot
pasa a ser `valor_base − descuento + impuestos = total`), `dispositivo_aprobacion`
(junto al user-agent de quien aprueba). El historial de cambios ya existe vía
auditoría + `solicitud_estados`.

### 3.3 Reembolsos — circuito manual trazable

La Ola 1 ya alerta "devolución por gestionar" al cancelar con pago verificado.
Se completa el circuito:

**`reembolsos`** *(nueva)*
| Campo | Notas |
|---|---|
| pago_id, solicitud_id, monto | Total o parcial (política de no-show 05 §7) |
| motivo, origen | `cancelacion` · `no_show` · `error_operativo` · `garantia` |
| solicitado_por, autorizado_por | **Doble control**: lo pide coordinador/paciente, lo autoriza Admin (`payments.refund`) |
| evidencia_transferencia | Comprobante de la devolución (File Storage) |
| estado | `solicitado` → `autorizado` → `ejecutado` · `negado` (con motivo) |

Al ejecutar: pago → estado 25, asiento de reversa en el ledger si había
liquidación (DEBITO con referencia cruzada), notificación al paciente.

### 3.4 Expiración

Tarea programada (cron, Ola 2): pagos Pendientes **sin comprobante** tras N días
(default 5, configurable) → estado 27 + solicitud cancelada por sistema con el
motivo del catálogo existente "Incumplimiento de pago" + notificación previa al
paciente a N-1 días ("tu solicitud expira mañana"). Con comprobante cargado
nunca expira: espera decisión humana.

### 3.5 Recibos

Todo pago Aprobado genera **recibo descargable** (PDF): código de pago,
solicitud, valores (base/descuento/impuestos/total), método, fecha de
aprobación. Es constancia de pago — la factura formal es de Billing (§6).

### 3.6 Reversa administrativa

`payments.revert` (solo Admin): deshace una aprobación errónea **solo si** la
cita no ha iniciado atención y no hay liquidación generada; devuelve el pago a
"en revisión" con motivo auditado. Si ya hay ejecución, el camino correcto es
reembolso — nunca reescribir historia.

---

## 4. Financial Service

### 4.1 Lo nuevo sobre lo existente

| Capacidad | Diseño |
|---|---|
| **Nómina consolidada por período** | Corte (semanal/quincenal configurable) que agrupa liquidaciones pendientes por profesional → **lote de dispersión** con total, detalle y estado (borrador → aprobado → dispersado). La dispersión individual vigente se mantiene para casos sueltos |
| **Notas crédito/débito** | Ajustes financieros con motivo, autor y doble control (crea Contabilidad, aprueba Admin); siempre como movimiento nuevo referenciando al original |
| **Conciliación** | Pantalla de cruce: pagos aprobados vs. extracto bancario (carga manual CSV en MVP); diferencias quedan como "partidas en investigación" con responsable |
| **Cierres contables** | Cierre mensual: congela el período (ningún movimiento retroactivo), genera resumen (ingresos, comisiones, honorarios, reembolsos, saldos) y lo firma quien cierra. Reapertura solo Superadmin, auditada, excepcional |
| **Cuentas por cobrar/pagar** | Vistas derivadas: por cobrar (pagos pendientes/en revisión + futuro aseguradoras §5), por pagar (liquidaciones pendientes de dispersión) |
| **Certificados del profesional** | Certificado de ingresos por período descargable (insumo declaración de renta) |
| **Indicadores** | Flujo de caja, ingreso por especialidad/ciudad/modalidad, ticket promedio, % comisión efectiva — alimentan Analytics (15) |

### 4.2 Rol nuevo: Contabilidad

Se agrega como **rol semilla** del RBAC (dominio 01 §6.3):
`finance.view`, `ledger.view`, `reconciliation.manage`, `closings.manage`,
`settlements.view`, `adjustment_notes.create`, `reports.export`,
`insurance_receivables.view`. **Sin** permisos de aprobación de pagos ni de
dispersión (segregación de funciones: quien registra no aprueba, quien aprueba
no concilia), y sin ningún acceso clínico.

---

## 5. Destino del dominio `payment_*` huérfano — decisión

Las tablas `payment_intents/methods/transactions/payments` y
`PaymentGatewayInterface` (hoy sin uso) quedan **oficialmente designadas como el
sustrato multi-pasarela**:

- **Hoy**: permanecen dormidas. El flujo de transferencia manual NO se migra a
  ellas (funciona, es auditable y es el modelo de negocio).
- **Cuando entre la primera pasarela** (PayU/Wompi/Mercado Pago/PSE…): cada
  proveedor se implementa contra `PaymentGatewayInterface` dentro de
  `app/integrations/` (Integration Gateway 18); `payment_intents` registra la
  intención con el proveedor, `payment_transactions` los webhooks/confirmaciones,
  y el resultado final **converge al mismo registro `pagos`** con su estado —
  una sola verdad de cara a Appointment y Financial, múltiples orígenes.
- La transferencia manual pasa a ser "un método más" sin cambiar su circuito.
- Wallet VitaHome (futuro) se construye como método de pago interno sobre este
  mismo sustrato (saldo = ledger propio del paciente).

Esto cierra el pendiente histórico del README ("dominio payment_* por decidir").

---

## 6. Billing Service (interno)

- **MVP**: emisor de recibos (§3.5) y numeración consecutiva de constancias.
- **Futuro**: facturación electrónica DIAN vía proveedor tecnológico
  (Integration Gateway), notas crédito/débito formales ligadas a las de §4.1, y
  facturación a aseguradoras/empresas (radicación de cuentas §7).
- Regla: Billing emite documentos a partir de hechos de Payment/Financial;
  jamás altera valores.

---

## 7. Insurance Service — diseñado hoy, dormido hasta que el negocio lo active

Construye sobre el aseguramiento declarativo del paciente (02 P-2:
`aseguradoras`, `paciente_aseguramiento`).

### 7.1 Modelo

**`convenios`** *(nueva)*: aseguradora_id o empresa (convenio empresarial),
tipo, contrato (vigencias, documento en File Storage), estado, condiciones de
radicación y pago (días de cartera).

**`convenio_tarifarios`** *(nueva)*: convenio_id, especialidad/servicio,
modalidad, tarifa pactada, copago fijo o %, vigencia — **el tarifario del
convenio reemplaza al particular** cuando la cita entra por convenio.

**`autorizaciones`** *(nueva)*
| Campo | Notas |
|---|---|
| solicitud_id, convenio_id, numero_autorizacion | |
| estado | `pendiente` → `en_validacion` → `aprobada` · `parcial` (monto autorizado < tarifa) · `rechazada` · `expirada` |
| monto_autorizado, copago_paciente, vigencia | |
| gestionado_por, respuesta_registrada_en | En MVP la gestión es manual (coordinador llama/registra); las APIs de aseguradoras llegan por Integration Gateway |

**`glosas`** *(nueva)*: objeciones de la aseguradora a cuentas radicadas —
factura/ítem, monto glosado, motivo, respuesta, estado (aceptada/levantada/en
disputa). Alimenta cuentas por cobrar.

### 7.2 Multi-pagador — extensión del pago

Cuando Insurance se active, una cita podrá tener **composición de pago**:
`total = copago del paciente (circuito Payment vigente) + monto autorizado
aseguradora (cuenta por cobrar → radicación → pago del asegurador)`. El snapshot
financiero de la solicitud registra la composición desde la creación. La cita
puede asignarse cuando el copago está aprobado **y** la autorización está
aprobada/parcial — regla configurable por convenio.

### 7.3 Activación

El servicio nace **inactivo tras feature flag** (`insurance.enabled`). Sin
activar: cero fricción sobre el flujo particular. Al activar: el checkout
pregunta "¿particular o por tu seguro?" solo a pacientes con aseguramiento
verificado y convenio vigente.

---

## 8. Permisos del dominio (notación del dominio 01)

| Permiso | Descripción |
|---|---|
| `payments.report_transfer` / `view_own` / `view_receipt` / `view_all` / `approve` / `reject` | (ya definidos en 01/vigentes) |
| `payments.request_voucher` | Pedir nuevo comprobante sin rechazar (mensaje al paciente) |
| `payments.revert` | Reversa administrativa (§3.6) — solo Admin |
| `payments.void` | Anular pago erróneo — solo Admin |
| `refunds.request` / `refunds.authorize` / `refunds.execute` / `refunds.view` | Circuito de reembolso con doble control (§3.3) |
| `receipts.download_own` | Recibos del paciente |
| `finance.view` / `ledger.view` / `settlements.pay` | (vigentes) |
| `settlements.batch` | Nómina consolidada por período (§4.1) |
| `adjustment_notes.create` / `adjustment_notes.approve` | Notas crédito/débito |
| `reconciliation.manage` / `closings.manage` / `closings.reopen` | Conciliación y cierres (reopen = crítico, solo Superadmin) |
| `financial_certificates.download_own` | Certificados del profesional |
| `insurance.declare_own` / `insurance.validate` / `insurance.manage_agreements` / `insurance.request_authorization` / `insurance.register_response` / `claims.manage` | Insurance (§7) |
| `finance.configure` | Parámetros (expiración, % split, períodos, umbrales) — crítico |

**Roles:** Paciente → report_transfer, view_own, receipts, refunds.request (de
sus pagos), insurance.declare_own; Profesional → view_own (liquidaciones),
financial_certificates.download_own; Coordinador → view_all, approve, reject,
request_voucher, refunds.request, insurance.validate/request_authorization/register_response;
**Contabilidad** → §4.2; Administrador → todo lo anterior + revert, void,
refunds.authorize/execute, settlements.batch/pay, adjustment_notes.approve,
finance.configure, export; Auditor → todas las vistas, nada de escritura.

---

## 9. Eventos del dominio

### Emite

| Evento | Payload mínimo | Consumidores |
|---|---|---|
| `PaymentCreated` | pago_uuid, solicitud_uuid, total | Notification, Analytics |
| `VoucherUploaded` | pago_uuid | Ya operativo (comprobante_recibido → coordinadores) |
| `PaymentApproved` / `PaymentRejected` | pago_uuid, actor | Ya operativos: Appointment continúa, Notification avisa |
| `PaymentExpired` / `PaymentVoided` | pago_uuid, origen | Appointment (cancela/libera), Notification |
| `RefundRequested` / `RefundAuthorized` / `RefundExecuted` / `RefundDenied` | reembolso_uuid, monto, motivo | Notification, Financial (reversa ledger), Analytics |
| `SettlementCreated` | liquidacion_uuid | Ya operativo (BIFM) |
| `SettlementBatchDispersed` | lote_uuid, total, #profesionales | Notification → profesionales, Contabilidad |
| `PaymentSettled` | liquidacion_uuid, referencia | Ya operativo (dispersión v2.0) |
| `AdjustmentNoteCreated` | nota_uuid, tipo, monto | Auditoría, cierres |
| `ReconciliationCompleted` / `PeriodClosed` / `PeriodReopened` | período, firmante | Analytics, Compliance |
| `InvoiceGenerated` (futuro Billing) | factura_uuid | Paciente/asegurador |
| `CoverageValidated` / `AuthorizationApproved` / `AuthorizationRejected` / `ClaimCreated` | autorizacion/glosa_uuid, estado, montos | Appointment (regla §7.2), Contabilidad |

### Consume

| Evento | Reacción |
|---|---|
| `AppointmentCreated` | Crea la intención de pago con snapshot (vigente) |
| `AppointmentCancelled` | Ya operativo: dispara alerta de devolución si había pago aprobado → ahora abre `RefundRequested` formal |
| `AppointmentNoShow` + resolución (05 §7) | Aplica política de retención/devolución parcial |
| `ClinicalRecordSigned` | Genera liquidación (vigente BIFM) |
| `InsuranceCoverageApproved` | Ajusta composición de pago de la cita (§7.2) |
| `PatientUpdated` (aseguramiento) | Refresca elegibilidad de convenio |

---

## 10. Reglas de negocio

1. Ninguna transacción se elimina físicamente; correcciones = movimientos de
   reversa referenciados (vigente en ledger, se generaliza a pagos y notas).
2. Toda aprobación registra usuario, fecha, IP y dispositivo (se añade
   dispositivo al patrón vigente).
3. Todo comprobante se conserva — incluso de pagos rechazados/anulados
   (evidencia), con la retención del dominio Compliance (17).
4. Sin pago aprobado no hay asignación (vigente); la excepción es
   `appointments.force_assign` + política configurada (convenios §7.2) y queda
   doblemente auditada.
5. Todo reembolso exige motivo + autorización de segundo actor (doble control).
6. Pagos y liquidaciones desacoplados: el pago habilita el servicio; la
   liquidación nace del cierre clínico — nunca del pago (vigente, se ratifica).
7. Payment no hace contabilidad; Financial no procesa pagos; Insurance es
   independiente de ambos para soportar modelos híbridos.
8. Un período cerrado es inmutable; reapertura = permiso crítico + auditoría.
9. Segregación de funciones: registrar, aprobar y conciliar son permisos
   separados que ningún rol semilla acumula completo salvo Admin (y su uso queda
   auditado ítem a ítem).
10. Los montos siempre en COP con 2 decimales; multi-moneda queda explícitamente
    fuera del alcance actual (campo `moneda` ya existe como previsión).

---

## 11. Relaciones con otros dominios

- **Appointment (05)**: el pago habilita la asignación; cancelaciones y no-show
  disparan reembolsos/retenciones según política.
- **Clinical (04)**: la firma clínica dispara la liquidación (BIFM vigente) —
  Financial jamás lee contenido clínico, solo el hecho del cierre.
- **Professional (03)**: recibe liquidaciones, lotes y certificados.
- **Patient (02)**: aseguramiento declarado como base de Insurance.
- **Notification**: todos los hitos financieros notifican (base v2.1 operativa).
- **Compliance/Audit**: retención de comprobantes y trazabilidad de cierres.
- **Integration Gateway (18)**: pasarelas, facturación electrónica y APIs de
  aseguradoras entran exclusivamente por ahí (§5, §6, §7).

---

## 12. Evolución futura — cómo entra sin tocar el núcleo

| Capacidad | Punto de enchufe |
|---|---|
| Pasarelas (PayU, Mercado Pago, Stripe, Wompi, PSE, tarjetas, Apple/Google Pay) | `PaymentGatewayInterface` + sustrato `payment_*` (§5); convergen a `pagos` |
| Wallet VitaHome / créditos / suscripciones / débito automático | Método de pago interno sobre el mismo sustrato + ledger de saldo del paciente |
| Facturación electrónica / ERP / software contable | Billing (§6) + exportes de cierres vía Integration Gateway |
| Programas corporativos / marketplace | Convenios empresariales (§7) + composición multi-pagador (§7.2) |

---

## 13. Plan de implementación por fases

| Fase | Contenido | Depende de |
|---|---|---|
| **F-1 · Ciclo de pago completo** | Estados 25/26/27, expiración por cron con aviso previo, recibos PDF descargables, reversa administrativa, campo dispositivo en aprobaciones | Cron (Ola 2) |
| **F-2 · Reembolsos** | Tabla `reembolsos` + circuito doble control + evidencia + reversa en ledger + notificaciones (conecta con la alerta de devolución de Ola 1) | F-1 |
| **F-3 · Contabilidad** | Rol Contabilidad (RBAC I-1), nómina consolidada por período, notas crédito/débito, certificados del profesional | 01 I-1 |
| **F-4 · Conciliación y cierres** | Conciliación con carga de extracto, partidas en investigación, cierre mensual con congelamiento, indicadores de caja | F-3 |
| **F-5 · Insurance latente** | Convenios + tarifarios + autorizaciones manuales + composición multi-pagador tras feature flag `insurance.enabled` | 02 P-2; flag (Ola 2) |
| **F-6 · Futuro** | Primera pasarela sobre `payment_*`, Billing electrónico, Wallet | Integration Gateway |

**Criterio de cierre por fase:** E2E financiero (pago→aprobación→liquidación→
dispersión→reembolso de prueba), verificación de inmutabilidad (intentar editar
historia debe fallar), cuadre ledger vs. panel, y prueba de segregación de
funciones por rol.

---

*Documento vivo del dominio 06. Resuelve el pendiente histórico del dominio
`payment_*` (§5). Analytics (15) consume los indicadores §4.1; Compliance (17)
define la retención de comprobantes y evidencias.*
