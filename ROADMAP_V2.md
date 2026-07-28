# 🗺️ ROADMAP V2 — VitaHome MVP

## Épicas y Vertical Slices

### ÉPICA 04: Centro Operativo del Coordinador
- ✅ Slice 4.1: Dashboard y KPIs
- ✅ Slice 4.2: Asignación Manual y MCAI Override
- ✅ Slice 4.3: Auditoría y Alertas

### ÉPICA 05: Clinical Core (Gestión de Servicios)
- ✅ Slice 5.1: Agenda Profesional
- ✅ Slice 5.2: Aceptar / Rechazar Servicio
- ✅ Slice 5.3: Inicio de Atención
- ✅ Slice 5.4: Historia Clínica y Adjuntos

### ÉPICA 06: Centro de Control Administrativo
- ✅ Slice 6.1: Dashboard Ejecutivo

### ÉPICA 07: Calidad e ICV
- ✅ Slice 7.1: Calificación del Servicio (Paciente/Profesional)
- ✅ Slice 7.2: Motor de ICV (Backend) — `IcvService` + evento `SurveyResponded` sincroniza `profesionales.calificacion_promedio`
- ✅ Slice 7.3: Visualización de Calidad (Dashboards) — ICV global + ranking en dashboard Admin, KPI ICV en dashboard Coordinador

### ÉPICA 08: Perfil de Paciente y Dependientes
- ✅ Perfil (datos personales/clínicos), dependientes (beneficiarios) y direcciones — `paciente/perfil`

### RECORRIDO UX POR PERFILES (2026-07-28)
- ✅ Journey real por navegador validado: paciente crea+paga → coordinador asigna → profesional atiende+cierra HC → encuesta → liquidación → ACE
- ✅ Panel Financiero del Admin (`admin/finanzas`): recaudo, por cobrar, margen VitaHome, honorarios + tabla por solicitud
- ✅ Detalle de solicitud Admin ahora incluye Información Financiera (pagos + liquidación)
- ✅ Bandeja del Coordinador conectada de verdad: botones Validar/Rechazar Pago reales, paciente y fechas visibles, asignación funcional
- ✅ Encuesta del paciente conectada al backend CQTP (antes apuntaba a una ruta inexistente)
- ✅ Encoding reparado en todas las vistas (mojibake + acentos perdidos)
- ✅ Fixes: View::url con query params, login del profesional (iba a ruta inexistente), CSRF faltante en formularios de detalle/HC, parent::__construct en 2 controladores

### TRANSVERSAL (2026-07-27)
- ✅ Correo: `MailService` (+ registro en `notificaciones_email` y `storage/logs/mail.log`)
- ✅ Recuperación de contraseña: `auth/recuperar` → token → `auth/restablecer`
- ✅ Migración 006: snapshot financiero en `solicitudes`, tabla `ledger`, estado 21 (Cierre Administrativo)
- ✅ Journey E2E automatizado: `scripts/test_journey_e2e.php`
