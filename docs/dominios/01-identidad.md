# 🔐 Dominio 01 — Identidad, Autenticación, Autorización y Perfil de Usuario

> **Documento de diseño — no contiene código.**
> Define el ecosistema completo de identidad de VitaHome: Identity Service,
> Authentication Service, Authorization Service y User Profile Service.
> Compatible con el Core Platform de [ARQUITECTURA.md](../../ARQUITECTURA.md) §1.
>
> **Regla suprema del dominio:** ningún módulo de VitaHome autentica ni autoriza
> por fuera de este dominio. Toda pantalla, endpoint y servicio consulta aquí
> "¿quién eres?" y "¿qué puedes hacer?".

**Estado:** Diseño aprobado para implementación por fases (ver §12).
**Futuros microservicios:** `identity-service`, `authentication-service`, `authorization-service`, `profile-service`.

---

## 1. Principios rectores

1. **Identidad única**: una persona física tiene UNA identidad en la plataforma,
   independientemente de cuántos roles acumule (un médico puede ser también paciente).
2. **Autenticación centralizada**: un solo punto de entrada/salida de sesión.
   Prohibido cualquier "login alterno" por módulo.
3. **Autorización explícita**: nadie ejecuta una acción sin un permiso concreto
   que lo respalde. La ausencia de permiso siempre deniega (default-deny).
4. **Permisos atómicos, roles compuestos**: el permiso es la unidad indivisible
   (`payments.approve`); el rol es solo un paquete de permisos con nombre.
5. **Todo auditable**: cada cambio de identidad, credencial, rol, permiso o estado
   deja rastro inmutable con actor, fecha, IP y contexto.
6. **Eliminación lógica**: nunca se borra físicamente una identidad; se transiciona
   a estado Eliminado preservando trazabilidad clínica y financiera.
7. **Evolución sin ruptura**: el diseño se implementa por fases sobre el monolito
   actual; en ningún momento el sistema queda sin protección ni exige migración
   "big bang".

---

## 2. Punto de partida — qué existe hoy en el monolito

| Capacidad | Estado actual | Destino en este diseño |
|---|---|---|
| Login/logout con rate limiting (5 intentos / 15 min) | ✅ `AuthService` + config | Se conserva; se convierte en el núcleo del **Authentication Service** |
| Sesión segura (cookie HttpOnly, SameSite Strict, 2h) | ✅ `core/Session` | Se conserva; se añade registro de sesiones activas |
| Recuperación por correo con token de un solo uso | ✅ `password_reset_tokens`, `RecoveryService` | Se generaliza a **tokens de propósito** (reset, verificación, invitación, OTP) |
| Roles fijos (paciente=1, profesional=2, coordinador=3, admin=4) | ✅ tabla `roles` + `rol_id` en `usuarios` | Se convierten en **roles semilla** del RBAC configurable |
| Middleware por rol (`RoleMiddleware`, `AdminMiddleware`…) | ✅ | Evolucionan a **middleware por permiso**, manteniendo compatibilidad |
| Datos de persona embebidos en `usuarios` | ✅ | Se separan gradualmente en **persona vs. cuenta** (Fase 3) |
| Auditoría global (`auditoria`) | ✅ | Es la columna vertebral del dominio; se estandarizan sus acciones |
| Alta de usuarios internos por admin con contraseña temporal | ✅ v2.0 | Se integra al ciclo de estados (nace en "Pendiente de verificación") |
| Notificaciones in-app + email registrado | ✅ v2.1 | Canal de las alertas de seguridad de este dominio |
| Verificación de email | 🟡 campo `email_verificado` + `token_verificacion` sin flujo | Se implementa el flujo completo |
| Historial de accesos, 2FA, OTP, multi-rol, permisos granulares | ⬜ | Diseñados en este documento |

**Lectura clave:** el dominio no parte de cero. El diseño formaliza y extiende lo
que ya opera en producción local, reutilizando sus tablas y servicios.

---

## 3. Modelo conceptual

```
 Persona (quién es en el mundo real)
    │ 1:1..N (hoy 1:1; multi-cuenta reservado para empresas futuras)
 Usuario / Cuenta (cómo entra al sistema)
    ├── Credenciales (cómo demuestra que es él)
    ├── Estado de cuenta (máquina de estados §7)
    ├── Roles [1..N]  ──► Permisos [N:M]
    ├── Permisos especiales (grant/deny individual)
    ├── Sesiones activas
    ├── Historial de acceso
    └── Perfil (preferencias, foto, idioma, zona horaria)
```

- **Persona** es la identidad civil: nombres, documento, nacimiento. Los dominios
  clínicos (paciente, profesional) referencian a la persona, no a la cuenta.
- **Usuario** es la cuenta de acceso: email, credenciales, estado, roles.
- La separación permite: pacientes atendidos sin cuenta (menores/beneficiarios ya
  funcionan así con `beneficiarios`), un humano con varios roles, y el futuro
  multi-empresa sin duplicar personas.

---

## 4. Identity Service — diseño

### 4.1 Entidades y atributos (modelo de datos objetivo)

**`personas`** *(nueva — Fase 3)*
| Campo | Notas |
|---|---|
| id, uuid_publico | El UUID es el identificador expuesto a otros dominios y APIs; nunca el autoincremental |
| nombres, apellidos | |
| documento_tipo, documento_numero | Únicos en conjunto |
| fecha_nacimiento, genero | |
| creado/actualizado | |

**`usuarios`** *(existente — se extiende)*
| Campo | Notas |
|---|---|
| id, uuid_publico *(nuevo)* | |
| persona_id *(nuevo, Fase 3)* | FK a personas; mientras tanto los datos civiles siguen embebidos |
| email (único), password_hash | bcrypt cost 12 (vigente) |
| estado *(nuevo)* | Reemplaza al booleano `activo` — ver §7 |
| email_verificado, verificado_en | |
| debe_cambiar_password *(nuevo)* | true en cuentas creadas por admin con contraseña temporal |
| password_actualizado_en *(nuevo)* | Para políticas de expiración futuras |
| ultimo_login, creado, actualizado | |

**`usuario_roles`** *(nueva — reemplaza el `rol_id` único)*
| Campo | Notas |
|---|---|
| usuario_id, rol_id | Multi-rol real: PK compuesta |
| asignado_por, asignado_en | Trazabilidad del otorgamiento |

**`tokens_identidad`** *(generaliza `password_reset_tokens`)*
| Campo | Notas |
|---|---|
| usuario_id, tipo | `password_reset` · `email_verification` · `otp_email` · `otp_sms` · `invitation` |
| token_hash | Se almacena el hash, nunca el token en claro |
| expira_en, usado_en, ip_solicitud | Un solo uso; expiración por tipo (reset 60 min, OTP 10 min, verificación 72 h, invitación 7 días) |
| intentos | Para OTP: máximo 5 validaciones fallidas → token quemado |

### 4.2 Responsabilidades

- Emitir y garantizar unicidad de identificadores (uuid público por persona y cuenta).
- Ciclo de vida de la cuenta (máquina de estados §7).
- Verificación de identidad: flujo de verificación de email al registrarse
  (bloquea funciones sensibles hasta verificar, no bloquea la exploración).
- Registro de métodos de autenticación habilitados por usuario
  (hoy: contraseña; diseño listo para OTP y 2FA).
- API interna que consumen los demás dominios: *"dame la identidad del usuario N"*,
  *"¿este documento ya existe?"*, *"crea una cuenta para esta persona"*.

---

## 5. Authentication Service — diseño

### 5.1 Flujos soportados

| Flujo | Estado | Diseño |
|---|---|---|
| **Login** | ✅ existente | Se añade: verificación de estado de cuenta (solo Activo entra; Pendiente/Suspendido/Bloqueado reciben mensajes específicos sin filtrar información), registro en historial de accesos, evaluación de reglas de anomalía (§9) |
| **Logout** | ✅ | Se añade: invalidación del registro de sesión activa |
| **Recuperación de contraseña** | ✅ | Se migra a `tokens_identidad`; cada intento (exitoso o no) queda en historial |
| **Cambio de contraseña** | 🟡 (solo vía reset) | Nueva pantalla "Cambiar contraseña" en perfil (todas las cuentas); exige contraseña actual; **invalida todas las demás sesiones activas** del usuario (regla de negocio) |
| **Contraseña temporal** | ✅ v2.0 | Al primer login con `debe_cambiar_password`, el sistema fuerza el cambio antes de permitir cualquier navegación |
| **Recordar sesión** | ⬜ | Cookie de larga duración con token rotativo almacenado hasheado; revocable desde "Mis sesiones" |
| **Expiración de sesión** | ✅ (2 h) | Configurable por política; aviso de expiración próxima en UI |
| **OTP por correo** | ⬜ Fase 4 | Código de 6 dígitos vía `tokens_identidad` tipo `otp_email` + MailService; usado para verificación reforzada y como segundo factor opcional |
| **OTP por SMS / 2FA TOTP** | ⬜ Futuro | Requiere proveedor SMS (Integration Platform); el modelo de tokens ya lo soporta sin cambios de esquema |
| **Bloqueo por intentos** | ✅ (rate limit 5/15min) | Se extiende: tras N ventanas consecutivas de bloqueo, la cuenta pasa a estado **Bloqueado** (requiere desbloqueo administrativo) y se emite alerta de seguridad |

### 5.2 Sesiones

**`sesiones_activas`** *(nueva)*
| Campo | Notas |
|---|---|
| id, usuario_id | |
| session_fingerprint | Hash del ID de sesión PHP — nunca el ID en claro |
| ip, user_agent, dispositivo, navegador, so | User-agent parseado al crear |
| creada_en, ultima_actividad, expira_en | |
| cerrada_en, motivo_cierre | logout · expiración · invalidada_por_cambio_password · revocada_por_admin |

Habilita: "Mis sesiones" en el perfil (ver y cerrar sesiones remotas), invalidación
masiva al cambiar contraseña, revocación administrativa, y la alerta de
"acceso simultáneo desde múltiples dispositivos".

---

## 6. Authorization Service — diseño (RBAC)

### 6.1 Modelo

**`permisos`** *(nueva)*
| Campo | Notas |
|---|---|
| id, codigo | Notación `dominio.accion` — único, inmutable una vez creado |
| descripcion | Frase legible para la UI de administración |
| modulo | Agrupador visual (Usuarios, Pagos, Agenda, Clínico…) |
| critico | Flag: los permisos críticos solo los gestiona el Superadministrador |

**`rol_permisos`** *(nueva)* — N:M entre roles y permisos, con `otorgado_por` y fecha.

**`usuario_permisos`** *(nueva — permisos especiales)*
| Campo | Notas |
|---|---|
| usuario_id, permiso_id, efecto | `conceder` o `denegar` |
| motivo, otorgado_por, expira_en | Permisos temporales posibles (ej. cubrir vacaciones) |

**Resolución de autorización (orden estricto):**
1. ¿`usuario_permisos` tiene `denegar` para este permiso? → **DENEGADO** (el deny individual siempre gana).
2. ¿`usuario_permisos` tiene `conceder` vigente? → PERMITIDO.
3. ¿Alguno de los roles del usuario incluye el permiso? → PERMITIDO.
4. En cualquier otro caso → **DENEGADO** (default-deny).

**Herencia:** los roles NO heredan entre sí (jerarquías implícitas generan
sorpresas de seguridad). La "herencia" se materializa componiendo: la UI de
administración permite "crear rol a partir de otro" (copia de permisos, luego
independientes).

### 6.2 Catálogo inicial de permisos

Derivado 1:1 de las rutas y servicios reales del monolito (nunca genéricos):

| Módulo | Permisos |
|---|---|
| Usuarios | `users.view` · `users.create` · `users.edit` · `users.activate` · `users.suspend` · `users.block` · `users.unlock` · `users.reset_password` · `users.export` · `users.assign_roles`\* |
| Roles y permisos | `roles.view` · `roles.create` · `roles.edit` · `roles.delete`\* · `permissions.grant`\* · `permissions.revoke`\* |
| Pacientes | `patients.view` · `patients.edit_own` · `patients.manage_dependents_own` · `patients.manage_addresses_own` |
| Solicitudes/Agenda | `appointments.request` · `appointments.view_own` · `appointments.cancel_own` · `appointments.reschedule_own` · `appointments.view_all` · `appointments.assign` · `appointments.reassign` |
| Pagos | `payments.report_transfer` · `payments.view_own` · `payments.approve` · `payments.reject` · `payments.view_all` · `payments.view_receipt` |
| Clínico | `clinical_records.create` · `clinical_records.edit_draft` · `clinical_records.sign` · `clinical_records.view_own_patient` |
| Disponibilidad | `availability.manage_own` · `availability.view` |
| Finanzas | `finance.view` · `settlements.pay` · `ledger.view` |
| Calidad | `surveys.respond_own` · `quality.view_metrics` |
| Notificaciones | `notifications.view_own` (implícito para todo autenticado) |
| Auditoría | `audit.view` · `access_log.view` |
| Sistema | `catalogs.manage` · `feature_flags.manage`\* · `security_policies.manage`\* · `system.configure`\* |

\* = permiso **crítico** (solo Superadministrador puede otorgarlo o quitarlo).

### 6.3 Roles semilla y su composición

| Rol | Composición (resumen) | Notas |
|---|---|---|
| **Paciente** | `patients.*_own`, `appointments.request/view_own/cancel_own/reschedule_own`, `payments.report_transfer/view_own`, `surveys.respond_own` | Registro público. Jamás incluye permisos de gestión |
| **Profesional** | `availability.manage_own`, `appointments.view_own`, `clinical_records.*`, `payments.view_own` (sus liquidaciones), edición de su perfil profesional | No crea usuarios ni toca roles |
| **Coordinador** | `users.view`, `users.activate/suspend/reset_password`, `access_log.view`, `appointments.view_all/assign/reassign`, `payments.approve/reject/view_all/view_receipt`, `quality.view_metrics` | Sin permisos de arquitectura ni roles |
| **Administrador** | Todo lo del coordinador + `users.create/edit/block/unlock/export/assign_roles`, `roles.view/create/edit`, `catalogs.manage`, `finance.view`, `settlements.pay`, `audit.view` | No recibe los permisos críticos\* |
| **Superadministrador** *(nuevo)* | Todos, incluidos los críticos: `roles.delete`, `permissions.grant/revoke`, `feature_flags.manage`, `security_policies.manage`, `system.configure` | Único que modifica la matriz de seguridad. Multi-empresa futuro cuelga de aquí |
| **Auditor** *(nuevo)* | Exclusivamente `*.view` + `audit.view` + `access_log.view` | Solo lectura estructural: el rol no puede recibir permisos de escritura (validación del sistema, no convención) |

**Roles personalizados:** el Administrador puede crear roles nuevos combinando
permisos no críticos (ej. "Coordinador financiero" = pagos + finanzas, sin agenda).

### 6.4 Aplicación en el monolito

- Nace `AuthorizationService` con una pregunta única: *¿puede el usuario X ejecutar
  el permiso Y?* — resolución §6.1, con caché por petición (los permisos del usuario
  se cargan una vez por request; se refrescan al reasignar roles).
- Las rutas declaran el permiso requerido (hoy declaran rol). El middleware por
  permiso reemplaza gradualmente a los middleware por rol; durante la transición
  ambos conviven y el de rol se traduce internamente a la pregunta de permiso.
- Las vistas consultan al mismo servicio para mostrar/ocultar acciones — pero la
  **frontera de seguridad es siempre el servidor**, nunca la vista.

---

## 7. Estados del usuario — máquina de estados

```
                        registro público
                              │
                    [Verificación pendiente]───(verifica email)──►[Activo]
                              │                                     │ ▲
      alta por admin ─────►[Pendiente]──(primer login + cambio      │ │ (reactivar: admin)
                              │          de contraseña)────────────►│ │
                              │                                     ▼ │
                              │                          [Suspendido]─┘   (suspensión temporal:
                              │                                            coordinador/admin)
                              │                                     │
                              │                 (5+ ventanas de     ▼
                              │                  bloqueo o alerta)[Bloqueado]──(desbloquear: admin)──►[Activo]
                              │                                     │
                              └───────────────►[Eliminado]◄─────────┘   (lógico; solo admin;
                                                                          irreversible por UI)
```

| Estado | Puede iniciar sesión | Quién lo provoca | Notas |
|---|---|---|---|
| Verificación pendiente | Sí, con funciones limitadas | Registro público | Banner permanente "verifica tu correo"; no puede crear solicitudes con pago |
| Pendiente | Solo para cambiar contraseña | Alta por admin | Pasa a Activo al completar el primer cambio de contraseña |
| Activo | Sí | Verificación o activación | Estado normal |
| Suspendido | No | Coordinador o Admin (con motivo) | Temporal; reversible por quien tenga `users.activate`. Ya existe la validación de procesos activos antes de suspender |
| Bloqueado | No | Sistema (seguridad) o Admin | Requiere `users.unlock`; siempre genera alerta |
| Eliminado | No | Solo Admin (con motivo) | Lógico: la cuenta desaparece de listados operativos; persona y trazas clínicas/financieras se conservan. El email/documento quedan liberados para re-registro solo por decisión explícita del admin |

Cada transición registra en `auditoria`: actor, estado anterior/nuevo, motivo, IP.
Las transiciones también emiten los eventos correspondientes (§10) para que
Notification Center avise al usuario afectado cuando aplique.

---

## 8. User Profile Service — diseño

**`usuario_perfil`** *(nueva — 1:1 con usuarios)*
| Campo | Notas |
|---|---|
| foto_path | En `storage/avatares/` fuera del docroot, servida por ruta autenticada (mismo patrón que comprobantes) |
| idioma | default `es` |
| zona_horaria | default `America/Bogota` (hoy fija en config) |
| preferencias_notificacion | Por canal: in-app siempre activo; email opt-out por tipo |
| tema, accesibilidad | Reservado |

- Datos civiles (nombre, documento, teléfono, dirección) siguen siendo del
  Identity Service / dominios de negocio (direcciones del paciente ya existen).
- **Autogestión**: todo usuario edita su propio perfil, foto, contraseña y
  preferencias sin intervención administrativa. El documento de identidad NO es
  autoeditable una vez verificado (cambio solo por admin con auditoría).
- El perfil del paciente actual (`PerfilPacienteService`) y el futuro perfil del
  profesional consumen este servicio para la parte de cuenta/preferencias y
  mantienen lo específico de su dominio (dependientes, certificaciones).

---

## 9. Seguridad — registro de accesos y detección de anomalías

**`historial_accesos`** *(nueva)*
| Campo | Notas |
|---|---|
| usuario_id (nullable) | Null cuando el email no existe (también se registra) |
| email_intentado, exito | |
| ip, user_agent, navegador, so, dispositivo | Parseo básico local, sin servicios externos |
| pais_aproximado | Solo si en el futuro se integra un GeoIP local; el diseño no depende de ello |
| tipo | login · logout · reset_solicitado · reset_completado · otp_enviado · otp_validado · cambio_password |
| fecha | |

**Reglas de alerta (evaluadas en cada evento de acceso):**

| Regla | Acción |
|---|---|
| ≥5 intentos fallidos en la ventana | Ya bloquea 15 min (vigente); además notifica al usuario ("intentos fallidos en tu cuenta") y registra evento de seguridad |
| Bloqueos consecutivos (≥3 ventanas en 24 h) | Cuenta → estado Bloqueado + alerta a Administradores vía Notification Center |
| Login desde dispositivo/navegador nunca visto | Notificación al usuario ("nuevo dispositivo") con fecha, IP y dispositivo |
| Login desde nuevo país (si hay GeoIP) | Igual que dispositivo nuevo, prioridad alta |
| Sesiones activas simultáneas > umbral (default 3) | Notificación al usuario + visible en "Mis sesiones" |
| ≥3 resets de contraseña en 24 h | Alerta a Administradores; el 4º exige OTP (cuando exista) |

**`eventos_seguridad`** *(nueva)*: cada disparo de regla queda como registro
consultable por Admin y Auditor (`access_log.view`), además de la notificación.

---

## 10. Eventos del dominio

### Emite (contratos internos vía EventBus)

| Evento | Payload mínimo | Consumidores previstos |
|---|---|---|
| `UserCreated` | usuario_id, rol(es), origen (registro/admin/invitación) | Notification, Patient/Professional Service, Analytics |
| `UserUpdated` | usuario_id, campos cambiados (nombres, no valores sensibles) | Auditoría, Analytics |
| `UserActivated` / `UserSuspended` / `UserBlocked` / `UserDeleted` | usuario_id, actor, motivo | Notification (avisa al afectado), Operations |
| `PasswordChanged` | usuario_id, origen (perfil/reset/temporal) | Sesiones (invalidación), Notification |
| `PasswordResetRequested` / `PasswordResetCompleted` | usuario_id, ip | Seguridad, Notification |
| `LoginSucceeded` / `LoginFailed` / `LogoutSucceeded` | usuario_id/email, ip, dispositivo | Historial de accesos, reglas de anomalía |
| `RoleAssigned` / `RoleRevoked` | usuario_id, rol, actor | Auditoría, Notification |
| `PermissionGranted` / `PermissionRevoked` | usuario_id/rol, permiso, efecto, actor | Auditoría (crítico) |
| `EmailVerified` | usuario_id | Desbloquea funciones limitadas |
| `SecurityAlertRaised` | usuario_id, regla, contexto | Notification (usuario y/o admins) |

### Consume

| Evento | Reacción del dominio |
|---|---|
| `ProfessionalCreated` / `PatientCreated` | Vincula la entidad de dominio a la persona/cuenta; asigna el rol si no lo tiene |
| `InvitationAccepted` (futuro) | Activa la cuenta invitada y fuerza el primer cambio de contraseña |
| `AccountVerified` | Sinónimo interno de `EmailVerified` para integraciones externas futuras |
| `CompanyCreated` (futuro multi-tenant) | Reservado: creará el vínculo cuenta-empresa |

---

## 11. Relaciones con otros dominios

- **Todos** los dominios (Patient, Professional, Clinical, Appointment, Payment,
  Financial, Notification, Analytics, Operations, Compliance…) dependen de este
  para identidad y permisos. Ninguno guarda contraseñas, roles ni sesiones.
- Los dominios referencian usuarios/personas **solo por UUID público** en
  contratos nuevos (los FKs internos siguen siendo numéricos dentro del monolito).
- Compliance consume la auditoría y el historial de accesos de este dominio como
  fuente primaria de trazabilidad.
- Notification Center es el canal de todas las alertas de seguridad y avisos de
  ciclo de vida de cuenta (ya operativo desde v2.1).

---

## 12. Plan de implementación por fases (sin ruptura)

| Fase | Contenido | Riesgo |
|---|---|---|
| **I-1 · RBAC base** | Tablas `permisos`, `rol_permisos`, `usuario_roles`, `usuario_permisos`; seed del catálogo §6.2 y de los 6 roles §6.3 (los 4 actuales conservan sus ids); `AuthorizationService` con resolución §6.1; middleware por permiso conviviendo con el de rol; rutas migradas módulo a módulo | Bajo — mientras una ruta no migre, su middleware de rol sigue vigente |
| **I-2 · Estados + accesos** | Columna `estado` en usuarios (migrando `activo`: 1→Activo, 0→Suspendido); máquina de estados §7 en el servicio; `historial_accesos` + `sesiones_activas`; "Mis sesiones" en perfil; invalidación de sesiones al cambiar contraseña; cambio de contraseña desde perfil; flujo completo de verificación de email; reglas de anomalía §9 | Medio — tocar login exige regresión completa del E2E y de los 4 roles |
| **I-3 · Persona/Cuenta + perfil** | Tabla `personas` + migración de datos civiles; `usuario_perfil` (foto, idioma, zona horaria, preferencias); UUIDs públicos; pantalla de perfil unificada para los 4 roles | Medio — migración de datos con verificación |
| **I-4 · UI de administración RBAC + Auditor + OTP email** | Gestión de roles/permisos para Admin (no críticos) y Superadmin (críticos); alta del rol Auditor y del Superadministrador; visor de auditoría y accesos; OTP por email sobre `tokens_identidad`; exportación de usuarios | Bajo |
| **I-5 · Futuro** | 2FA TOTP, OTP SMS (proveedor), OAuth externo, multi-empresa | Depende de Integration Platform |

**Criterio de cierre de cada fase:** E2E en verde + recorrido navegado por rol +
verificación de que ninguna acción quedó accesible sin su permiso (prueba negativa
por cada permiso del módulo migrado).

---

## 13. Reglas de negocio (normativas del dominio)

1. Todo usuario tiene identificador único e inmutable (UUID público).
2. Todo usuario pertenece al menos a un rol; el sistema impide dejar una cuenta sin roles.
3. Todo permiso, otorgamiento y revocación es auditable con actor y motivo.
4. Ninguna acción se ejecuta sin autorización explícita (default-deny, §6.1).
5. Todo cambio de contraseña invalida las demás sesiones activas del usuario
   (salvo política explícita en contrario, configurable por el Superadministrador).
6. Las cuentas se eliminan solo lógicamente; la trazabilidad clínica y financiera
   asociada a la persona es intocable.
7. Toda autenticación y autorización pasa exclusivamente por este dominio; un
   módulo que implemente login o chequeo de permisos propio es un defecto de
   arquitectura a corregir de inmediato.
8. Los permisos críticos (§6.2) solo los administra el Superadministrador.
9. El rol Auditor es estructuralmente de solo lectura: el sistema rechaza
   agregarle permisos de escritura.
10. Nadie puede suspenderse, bloquearse, eliminarse ni quitarse roles a sí mismo
    (ya vigente para toggle/reset; se generaliza).

---

## 14. Decisiones de arquitectura y trade-offs registrados

| Decisión | Alternativa descartada | Razón |
|---|---|---|
| RBAC plano con composición de roles | Jerarquía/herencia de roles | La herencia crea cadenas de privilegio difíciles de auditar; copiar-y-editar es explícito |
| Deny individual gana sobre todo | Solo grants | Permite restricciones quirúrgicas (ej. quitar `payments.approve` a UN coordinador) sin crear roles ad-hoc |
| Permisos en caché por request | Permisos en la sesión | Sesión desactualizada = ventana de privilegio tras una revocación; por request siempre refleja la verdad |
| Tokens hasheados en BD | Token en claro | Un dump de BD no debe servir para tomar cuentas |
| Estado como columna enum propia | Reutilizar `tabla_estados` global | Los estados de cuenta son del dominio identidad; mezclar catálogos acopla dominios |
| Persona separada de cuenta (Fase 3, no día 1) | Separar de inmediato | La migración de datos civiles merece su propia fase con verificación; el RBAC no depende de ella |
| Sin dependencia de GeoIP/servicios externos | Geolocalización obligatoria | Hosting compartido y presupuesto: las reglas de anomalía funcionan con IP/dispositivo; país es mejora opcional |

---

*Documento vivo del dominio 01. Los siguientes dominios de la serie deben declarar
sus permisos en la notación §6.2 y sus eventos en el formato §10 para integrarse.*
