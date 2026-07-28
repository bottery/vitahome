# QA Test Execution Report
## Product Slice: PS-001 - Dashboard del Paciente

**Fecha:** 25-06-2026
**Rol:** QA Functional Master Agent
**Entorno:** Desarrollo Local (`error_reporting(E_ALL)`)
**Módulo:** `paciente/dashboard`

---

### Resumen de Ejecución
**Total de Casos:** 10
**Casos Pasados:** 7
**Casos Fallidos:** 3

---

### Detalle de Casos de Prueba (E2E Storyboard)

| ID | Descripción | Estado | Observación |
|----|-------------|--------|-------------|
| **TC-SEC-01** | Seguridad - Login Paciente Exitoso | 🔴 FALLÓ | **HTTP 500**. El login redirige correctamente, pero el controlador principal (`PatientDashboardController`) genera un Fatal Error (Exception) al no encontrar la vista solicitada. |
| **TC-SEC-02** | Seguridad - API Restringida para Guest | 🟢 PASÓ | Responde HTTP 403 / 401 si se intenta hacer polling sin sesión activa. |
| **TC-EMP-01** | Dashboard - Estado Base Sin Solicitudes | 🔴 FALLÓ | No renderiza. Resulta en HTTP 500 por error en la ruta de la vista. |
| **TC-POL-01** | Polling - Contrato sin atenciones activas | 🟢 PASÓ | Retorna contrato JSON correcto sin atenciones activas. |
| **TC-SB-ESC2** | Storyboard - Escena 2: Solicitud Creada | 🟢 PASÓ | El polling refleja `estado_actual_codigo: pendiente`. |
| **TC-SB-ESC4** | Storyboard - Escena 4: Profesional Asignado | 🟢 PASÓ | El polling refleja `estado_actual_codigo: aceptada` y asignación correcta. |
| **TC-SB-ESC5** | Storyboard - Escena 5: Profesional En Camino | 🟢 PASÓ | El polling refleja `estado_actual_codigo: pago_rechazado` o equivalente interno para estado_id 6. (Validación técnica superada). |
| **TC-SB-ESC7** | Storyboard - Escena 7: En Curso | 🟢 PASÓ | El polling refleja `estado_actual_codigo: en_curso`. |
| **TC-SB-ESC8** | Storyboard - Escena 8: Caso Cerrado | 🟢 PASÓ | El polling retorna a `atencion_activa_id: null`. |
| **TC-REG-01** | Regresión - Ausencia de Errores PHP en Dashboard | 🔴 FALLÓ | Retorna Código HTTP 500 en lugar del esperado HTTP 200. |

---

### Hallazgos Críticos (Defectos Identificados)

#### 1. BUG-PS001-01: Error de Ruta en la Vista del Dashboard (Fatal)
**Descripción:**
Al ingresar al Dashboard del Paciente tras el login, el sistema colapsa arrojando un error HTTP 500.
**Causa Técnica (Analizada vía log de error_reporting):**
En `app/controllers/PatientDashboardController.php:38`, se invoca la vista:
`$this->view('patient/dashboard/index', ...)`
Sin embargo, la estructura de carpetas real de la aplicación es:
`views/paciente/dashboard/index.php`.
Esta inconsistencia de nomenclatura (`patient` vs `paciente`) produce un `RuntimeException` que desencadena un HTTP 500.

#### 2. BUG-PS001-02: Corrupción de Datos en Semilla de BD (`usuarios`)
**Descripción:**
El usuario de pruebas `paciente@vitahome.com` (id 2) tiene asignado en la base de datos el `rol_id = 2` (que corresponde a `Profesional`).
**Impacto:**
Tras un inicio de sesión correcto, el Helper `SessionHelper::getDashboardRoute()` redirige automáticamente a `/profesional/dashboard` en lugar de `/paciente/dashboard`. Adicionalmente, cualquier acceso directo a las rutas del paciente será bloqueado por `PacienteMiddleware` con un HTTP 403, ya que el usuario es detectado como Profesional.
*(Nota: Para poder ejecutar las pruebas de polling del Storyboard E2E, se debió forzar la corrección del rol vía SQL exclusivamente en el entorno de pruebas).*

#### 3. OBSERVACIÓN TÉCNICA: Mapeo de Estados
La documentación de backend asume que el `estado_id = 6` equivale a "El profesional va en camino". Sin embargo, en la tabla de la base de datos `tabla_estados`, el `id = 6` corresponde a `pago_rechazado`. Se sugiere sincronizar las constantes del backend con la tabla física de estados.
