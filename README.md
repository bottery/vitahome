# 🏥 VitaHome

**Plataforma de atención médica domiciliaria** — conecta pacientes con profesionales de la salud para servicios a domicilio, consultorio o virtuales, con operación coordinada y trazabilidad completa.

> PHP 8 · MVC propio (sin framework) · MySQL/MariaDB · Vanilla JS · Diseñado para XAMPP y hosting compartido

---

## ✨ ¿Qué hace?

El ciclo de vida completo de un servicio médico, de punta a punta:

```
Paciente crea solicitud → Paga in-app → Coordinador asigna profesional (MCAI)
    → Profesional atiende y firma la Historia Clínica
        → Automáticamente: Liquidación (BIFM) + Encuesta de calidad (CQTP)
            → Cierre Administrativo (ACE)
```

### Por rol

| Rol | Capacidades |
|---|---|
| 🧑 **Paciente** | Dashboard con estado en vivo, solicitar servicio (con triaje de síntomas de alarma), checkout, historial, encuestas de calidad, perfil con dependientes y direcciones |
| 🩺 **Profesional** | Agenda (hoy/próximos), aceptar/rechazar servicios, gestión de disponibilidad y bloqueos, historia clínica con borrador y firma de cierre |
| 🗂️ **Coordinador** | Centro operativo con KPIs e ICV, bandeja de trabajo (validar pagos, asignar/reasignar), recomendador de candidatos MCAI, feed de actividad |
| 👑 **Admin** | Dashboard ejecutivo, **panel financiero** (recaudo, margen, honorarios, detalle por solicitud), monitor de solicitudes con historial de transiciones, gestión de usuarios, ranking de calidad (ICV), log global de auditoría |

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
   ```

4. **Abrir la app:** http://localhost/VitaHome/public/index.php?route=auth/login

   La conexión a BD se configura en `config/database.php` (por defecto: `root` sin contraseña, BD `vitahome_db`; soporta variables de entorno `DB_*`).

### Credenciales de prueba (seeds)

| Rol | Email | Contraseña |
|---|---|---|
| Paciente | `paciente@vitahome.com` | `Paciente2026!` |
| Profesional | `profesional@vitahome.com` | `Profesional2026!` |
| Coordinador | `coordinador@vitahome.com` | `Coordinador2026!` |
| Admin | `admin@vitahome.com` | `VitaHome2026!` |

> ℹ️ El profesional de prueba solo tiene disponibilidad los **martes de 08:00 a 18:00** — agenda las solicitudes de prueba en ese horario.

---

## 🧪 Pruebas

Test E2E del journey completo (21 verificaciones a nivel de servicios):

```bash
C:\xampp\php\php.exe scripts\test_journey_e2e.php
```

Cubre: creación de solicitud → checkout idempotente → asignación → inicio de atención → historia clínica → cierre clínico → liquidación + ledger → encuesta → cierre administrativo.

---

## 📁 Estructura

```
VitaHome/
├── public/            # Docroot: index.php (front controller), assets, JS
├── core/              # Micro-framework: Router, View, Database, Session, Csrf, EventBus...
├── app/
│   ├── controllers/   # Controladores por dominio
│   ├── services/      # Lógica de negocio (Solicitud, Checkout, Liquidación, ICV, Perfil...)
│   ├── models/        # Acceso a datos (PDO prepared statements)
│   ├── middleware/    # auth, csrf, roles, safe navigation
│   └── events.php     # Listeners del bus de eventos (BIFM, CQTP, ACE, ICV)
├── views/             # Vistas PHP + layouts + componentes reutilizables
├── config/            # app, database, routes, roles, mail
├── database/          # schema.sql, seeds, migraciones
└── scripts/           # Test E2E, utilidades, QA histórico
```

### Decisiones de arquitectura

- **Routing por query string** (`?route=modulo/accion`) para máxima compatibilidad con hosting compartido.
- **Máquina de estados centralizada** en `tabla_estados` con historial de transiciones (`solicitud_estados`) y auditoría global (`auditoria`).
- **Concurrencia**: candados pesimistas (`SELECT ... FOR UPDATE`) con política de orden global de locks para eliminar write skew y lost updates.
- **Seguridad**: CSRF en todo POST, prepared statements, escape XSS por helper de vistas, rate limiting de login, middleware por rol, ledger financiero inmutable.

---

## 🗺️ Pendientes conocidos

- Pasarela de pago real (Wompi/Stripe) — hoy el checkout usa una pasarela simulada sobre `CheckoutService`.
- Envío SMTP real — `MailService` registra en `notificaciones_email` y `storage/logs/mail.log` en local.
- Panel del coordinador para marcar liquidaciones como pagadas (dispersión).
- Decidir el destino del dominio `payment_*` (arquitectura alternativa de pagos, actualmente sin uso).

El historial de desarrollo por épicas está en [ROADMAP_V2.md](ROADMAP_V2.md).
