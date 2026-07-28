# 🧑‍⚕️ Dominio 02 — Patient Service

> **Documento de diseño — no contiene código.**
> Administra toda la información **no clínica** del paciente durante su ciclo de
> vida completo en VitaHome. Complementa a [01-identidad.md](01-identidad.md)
> (cuenta y acceso) y delimita frontera estricta con el futuro Clinical Service
> (dominio 04): **aquí no vive ni una línea de información clínica**.
>
> Formato canónico de la serie: permisos en notación §6.2 del dominio 01,
> eventos con contrato, fases de implementación sin ruptura.

**Estado:** Diseño aprobado para implementación por fases (§10).
**Futuro microservicio:** `patient-service`.

---

## 1. Frontera del dominio

| Pertenece al Patient Service | NO pertenece (y a quién sí) |
|---|---|
| Identidad administrativa del paciente, contacto, direcciones, GPS | Credenciales, sesiones, roles → **Identidad (01)** |
| Contactos de emergencia, familiares autorizados, beneficiarios | Historia clínica, diagnósticos, evoluciones → **Clinical Service (04)** |
| Aseguramiento (EPS, prepagada, seguro particular) | Agendamiento y asignación → **Appointment Platform (05)** |
| Consentimientos generales (términos, datos personales) | Consentimientos clínicos por procedimiento → **Clinical/Compliance** |
| Estado administrativo del paciente | Verificación de pagos → **Payment Platform (07)** |
| Preferencias y configuración personal | Cálculo de encuestas/ICV → **Calidad (CQTP)** — aquí solo se consultan |
| Vista consolidada de su actividad (solicitudes, pagos, encuestas) — **solo lectura por referencia** | Wallet y fidelización (futuro, diseñados aquí como extensión) |

**Nota de diseño:** `tipo_sangre`, `alergias` y `condiciones_preexistentes` viven
hoy en la tabla `pacientes`. Son **datos de referencia administrativa** (se
muestran al profesional como contexto). La fuente de verdad clínica será el
Clinical Service cuando exista; en ese momento estos campos pasan a ser una
copia de cortesía de solo lectura sincronizada por eventos, nunca editable aquí.

---

## 2. Punto de partida — qué existe hoy

| Capacidad | Estado | Hoy vive en |
|---|---|---|
| Registro público de pacientes | ✅ | `AuthController::register` (crea usuario + paciente) |
| Perfil: datos personales, género, tipo de sangre, alergias, condiciones | ✅ | `pacientes` + `PerfilPacienteService` |
| Contacto de emergencia | 🟡 | Dos campos planos en `pacientes` (nombre, teléfono) — se normaliza a tabla |
| Direcciones múltiples con principal, ciudad/barrio | ✅ | `direcciones` (+ ciudades/departamentos/países) |
| Geolocalización (lat/lng) | ⬜ | Columnas nuevas en `direcciones` |
| Beneficiarios (dependientes con parentesco) | ✅ | `beneficiarios` — modelo sólido, hasta datos clínicos de referencia |
| Familiares autorizados (autorización sin ser beneficiario) | ⬜ | Tabla nueva |
| EPS / Prepagada / Aseguradora | ⬜ | Tablas nuevas (catálogo + afiliaciones) |
| Historial de solicitudes/pagos/encuestas del paciente | ✅ | Vistas del paciente (solo lectura, por referencia) |
| Consentimiento de términos al registrarse | 🟡 | Checkbox sin versión ni registro — se formaliza |
| Estado del paciente | 🟡 | Hoy es el estado de la CUENTA (dominio 01); se añade la dimensión administrativa propia |
| Fusión de duplicados | ⬜ | Proceso nuevo (§7) |
| Exportación | ⬜ | Con permiso dedicado |

---

## 3. Modelo de datos objetivo

**`pacientes`** *(existente — se extiende)*
| Campo nuevo | Notas |
|---|---|
| uuid_publico | Identificador expuesto a otros dominios |
| estado_civil, nacionalidad | Datos civiles opcionales |
| sexo / genero | Se separan: sexo asignado (dato administrativo-sanitario) y género (identidad); el enum actual pasa a `genero` |
| observaciones_administrativas | Notas internas de coordinación (nunca visibles al paciente) |
| estado | Ver §6 — independiente del estado de la cuenta |
| fusionado_en_paciente_id | Traza de fusión de duplicados (§7) |

**`contactos_emergencia`** *(nueva — reemplaza los 2 campos planos)*
| Campo | Notas |
|---|---|
| paciente_id, nombre, parentesco, telefono, telefono_alt | Varios contactos, con orden de prioridad |
| es_principal | |

**`familiares_autorizados`** *(nueva)*
| Campo | Notas |
|---|---|
| paciente_id, nombre, documento, parentesco, telefono | Persona autorizada a recibir información administrativa y acompañar servicios |
| autorizado_para | `recibir_informacion` · `gestionar_citas` · `acompanar` (combinables) |
| vigente_desde/hasta | Autorizaciones revocables y temporales |

*(Diferencia con beneficiario: el beneficiario RECIBE servicios; el familiar
autorizado GESTIONA/ACOMPAÑA. Un registro puede ser ambas cosas.)*

**`aseguradoras`** *(nueva — catálogo administrable)*
| Campo | Notas |
|---|---|
| nombre, tipo | `eps` · `prepagada` · `seguro_particular` |
| activo | Catálogo gestionado con `catalogs.manage` |

**`paciente_aseguramiento`** *(nueva)*
| Campo | Notas |
|---|---|
| paciente_id, aseguradora_id, tipo | Un paciente puede tener EPS + prepagada + seguro simultáneos |
| numero_afiliacion, vigente_desde/hasta, verificado | La validación de cobertura real es del futuro Insurance Platform (§9) — aquí solo se registra la afiliación declarada |

**`consentimientos`** *(nueva — generales, no clínicos)*
| Campo | Notas |
|---|---|
| paciente_id (o usuario_id), tipo, version | `terminos` · `datos_personales` · `comunicaciones` |
| aceptado_en, ip, canal | Inmutable; nueva versión = nuevo registro |

**`direcciones`** *(existente — se extiende)*: `latitud`, `longitud`,
`indicaciones_acceso` (portería, torre, referencias para el profesional).

**Wallet y fidelización (futuro):** se diseñarán sobre el dominio `payment_*`
reservado; este documento solo fija que su dueño funcional es Patient Service y
su dueño transaccional es Payment Platform.

---

## 4. Permisos del dominio (notación del dominio 01)

| Permiso | Descripción |
|---|---|
| `patients.view_own` / `patients.edit_own` | Autogestión del paciente |
| `patients.view` | Consulta administrativa (coordinador, admin) |
| `patients.view_service_info` | **Vista restringida del profesional**: solo lo necesario para atender (nombre, edad, dirección del servicio + indicaciones, contacto, datos clínicos de referencia). Sin email, sin aseguramiento completo, sin observaciones administrativas |
| `patients.create` / `patients.edit` | Gestión administrativa |
| `patients.activate` / `patients.suspend` | Cambios de estado administrativo |
| `patients.merge` | Fusión de duplicados (§7) — permiso propio por su sensibilidad |
| `patients.export` | Exportación (siempre auditada con alcance del export) |
| `patients.manage_dependents_own` / `patients.manage_addresses_own` / `patients.manage_contacts_own` | Autogestión de beneficiarios, direcciones y contactos |
| `patients.manage_dependents` / `patients.manage_addresses` | Gestión administrativa de los mismos |
| `patients.validate_documents` | Marcar documento de identidad como validado |
| `insurances.manage_own` | El paciente declara su aseguramiento |
| `catalogs.manage` | (ya definido en 01) administra el catálogo de aseguradoras |

**Asignación a roles semilla:** Paciente → `*_own`; Profesional →
`patients.view_service_info` únicamente; Coordinador → view, create, edit,
activate, suspend, merge, manage_*, validate_documents; Administrador → todo lo
anterior + export; Auditor → `patients.view` (solo lectura estructural).

---

## 5. Interacciones por rol (matriz funcional)

| Acción | Paciente | Profesional | Coordinador | Admin |
|---|---|---|---|---|
| Registrarse | ✅ (público) | — | crea en su nombre | crea |
| Editar información personal propia | ✅ | — | ✅ | ✅ |
| Fotografía | ✅ (File Storage, ruta autenticada) | — | ✅ | ✅ |
| Direcciones / contactos / beneficiarios | ✅ propias | — | ✅ | ✅ |
| Ver dirección + indicaciones del servicio | — | ✅ solo de SUS servicios activos | ✅ | ✅ |
| Declarar EPS/prepagada/seguro | ✅ | — | ✅ + verificar | ✅ |
| Consultar solicitudes/pagos/historial propios | ✅ | — | ✅ | ✅ |
| Suspender / activar | — | — | ✅ con motivo | ✅ |
| Fusionar duplicados | — | — | ✅ | ✅ |
| Exportar | — | — | — | ✅ |
| Ver auditoría del paciente | — | — | ✅ | ✅ |

**Regla transversal:** el profesional accede a datos del paciente **solo mientras
tenga un servicio asignado activo con él** (la autorización se evalúa contra la
solicitud, no contra el rol a secas — ya funciona así en `getDetalleCita`).

---

## 6. Estados del paciente

Independientes del estado de la **cuenta** (dominio 01). Un paciente puede tener
cuenta activa y estado administrativo suspendido (ej. cartera), o no tener cuenta
(beneficiario que se vuelve titular después).

```
[Activo] ⇄ [Suspendido]      (coordinador/admin, con motivo del catálogo)
   │
   ▼
[Eliminado (lógico)]          (solo admin; historia clínica y trazas intocables)
```

| Estado | Efecto operativo |
|---|---|
| Activo | Puede solicitar servicios |
| Suspendido | No puede crear solicitudes nuevas; las activas se gestionan caso a caso por el coordinador; sigue viendo su historial |
| Eliminado | Invisible en operación; visible en auditoría y en registros clínicos/financieros históricos |

Toda transición: auditoría + evento + notificación al afectado (in-app y correo).

---

## 7. Fusión de duplicados (proceso de coordinación)

Aunque el documento es único por restricción, los duplicados reales llegan por:
error de digitación corregido, beneficiario que se registra como titular, o
migraciones futuras.

1. El coordinador detecta el par y abre la pantalla de fusión (requiere `patients.merge`).
2. El sistema muestra ambos expedientes lado a lado y propone el **registro
   superviviente** (el de mayor actividad).
3. Reasignación en bloque: solicitudes, pagos, encuestas, beneficiarios,
   direcciones y consentimientos apuntan al superviviente.
4. El registro absorbido pasa a Eliminado con `fusionado_en_paciente_id` — nunca
   se borra.
5. La operación es **una transacción atómica**, queda auditada con el detalle de
   todo lo reasignado y emite `PatientMerged`.
6. La historia clínica (cuando exista el dominio 04) se re-vincula pero **jamás
   se mezcla**: cada documento clínico conserva su autor, fecha y paciente de
   origen con nota de fusión.

---

## 8. Eventos del dominio

### Emite

| Evento | Payload mínimo | Consumidores previstos |
|---|---|---|
| `PatientCreated` | paciente_uuid, origen (registro/admin), ciudad | Identidad (vincula rol), Notification, Analytics |
| `PatientUpdated` | paciente_uuid, campos cambiados | Auditoría, Analytics |
| `PatientActivated` / `PatientSuspended` | paciente_uuid, actor, motivo | Notification, Appointment (bloquea nuevas solicitudes) |
| `PatientMerged` | superviviente_uuid, absorbido_uuid, actor | Todos los dominios con referencias |
| `AddressAdded` / `AddressUpdated` | paciente_uuid, direccion_id, ¿tiene GPS? | Dispatch Engine (cobertura), Appointment |
| `EmergencyContactAdded` | paciente_uuid | Clinical (contexto de atención) |
| `BeneficiaryCreated` / `BeneficiaryDeactivated` | paciente_uuid, beneficiario_id | Appointment (para quién se agenda) |
| `InsuranceDeclared` / `InsuranceVerified` | paciente_uuid, aseguradora, tipo | Insurance Platform (futuro), Billing |
| `ConsentAccepted` | usuario_uuid, tipo, version | Compliance |

### Consume

| Evento | Reacción |
|---|---|
| `UserCreated` (origen registro, rol paciente) | Crea el expediente de paciente vinculado |
| `PaymentApproved` | Actualiza la vista consolidada de actividad (referencia) |
| `AppointmentCompleted` | Suma al historial de servicios del paciente |
| `ClinicalRecordCreated` (futuro) | Enlaza la referencia en la línea de tiempo del paciente (sin contenido clínico) |
| `UserSuspended` / `UserBlocked` (dominio 01) | La UI del paciente queda inaccesible por la cuenta; el estado administrativo del paciente NO cambia automáticamente (decisión del coordinador) |

---

## 9. Reglas de negocio

1. **Unicidad**: no pueden existir dos pacientes con el mismo documento
   (restricción vigente en BD). Los duplicados reales se resuelven por fusión (§7), nunca borrando.
2. **Contactabilidad mínima**: todo paciente debe tener al menos un medio de
   contacto válido (email o teléfono). El sistema impide guardarlo sin ninguno.
3. **Auditoría total**: toda creación/edición/cambio de estado registra actor,
   IP, y antes/después de los campos modificados.
4. **Eliminación lógica siempre**; la historia clínica y las trazas financieras
   nunca se eliminan ni se reasignan fuera del proceso de fusión.
5. **Mínimo privilegio para el profesional**: solo `patients.view_service_info`
   y solo con servicio activo asignado.
6. **Aseguramiento declarativo**: registrar EPS/prepagada no implica cobertura;
   la validación es responsabilidad futura del Insurance Platform.
7. Domicilio exige dirección con ciudad; si existe GPS, Dispatch lo usa —
   si no, opera por ciudad/barrio (sin dependencia dura de mapas externos).
8. Los consentimientos son inmutables y versionados; un cambio de términos exige
   re-aceptación en el siguiente ingreso.

---

## 10. Plan de implementación por fases

| Fase | Contenido | Depende de |
|---|---|---|
| **P-1 · Normalización de contacto** | `contactos_emergencia` (migrando los 2 campos planos), validación de contactabilidad mínima, `indicaciones_acceso` + lat/lng opcionales en direcciones | — |
| **P-2 · Aseguramiento** | Catálogo `aseguradoras` + `paciente_aseguramiento` + UI en perfil ("Mi aseguramiento") + vista en bandeja del coordinador | Catálogos (admin) |
| **P-3 · Estados + consentimientos** | Columna `estado` del paciente, transiciones con motivo, `consentimientos` versionados con re-aceptación | Identidad I-2 (patrón de estados) |
| **P-4 · Familiares autorizados + fusión** | `familiares_autorizados` con vigencias; pantalla de fusión de duplicados transaccional | P-3 |
| **P-5 · Perfil ampliado + export** | Fotografía (File Storage), estado civil/nacionalidad/sexo-género, exportación auditada, observaciones administrativas | Identidad I-3 (perfil/foto) |

---

*Documento vivo del dominio 02. El Clinical Service (dominio 04) deberá declarar
la migración de los campos clínicos de referencia según la nota del §1.*
