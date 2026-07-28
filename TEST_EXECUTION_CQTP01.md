# QA Test Execution Report
## Product Slice: CQTP-01 - Clinical Quality & Trust Platform

**Fecha:** 25-06-2026
**Rol:** QA Functional Master
**Entorno:** Desarrollo Local (`error_reporting(E_ALL)`)
**Módulo:** `paciente/calidad`

---

### Resumen de Ejecución
**Módulo QA CQTP-01 - E2E STORYBOARD**
- **Estado de Pruebas:** Bloqueo Crítico (Showstopper)
- **Ejecución Completada:** Falla Estructural Total

### Detalle de Casos de Prueba (E2E Storyboard)

| ID | Descripción | Estado | Observación |
|----|-------------|--------|-------------|
| **TC-08** | Paciente sin encuestas no ve encuestas pendientes | 🟢 PASÓ | (Condicionado) Al no existir tablas, no retorna alertas. |
| **TC-01/02** | Paciente visualiza encuesta pendiente de atención | 🔴 FALLÓ | No es posible visualizar ni generar encuestas debido a la inexistencia de la tabla en base de datos. |
| **TC-03/04** | Paciente responde encuesta exitosamente | 🔴 FALLÓ | Endpoint `POST paciente/calidad/encuesta` falla. Incongruencia entre Controlador y Servicio. |
| **TC-05** | Encuesta desaparece tras responder | 🟢 PASÓ | Falso positivo debido al fallo en TC-03. |
| **TC-06** | No puede responder dos veces | 🟢 PASÓ | Falso positivo por caída del endpoint base. |
| **TC-07** | Encuesta expirada no permite respuesta | 🟢 PASÓ | Falso positivo por caída del endpoint base. |
| **TC-09** | Acceso denegado a otro rol | 🟢 PASÓ | Validado, retorna 403/401 si un Profesional intenta acceder al endpoint de calidad del paciente. |

---

### Hallazgos Críticos (Defectos Identificados)

#### 1. BUG-CQTP01-01: Tabla de Base de Datos Inexistente (Falla Estructural)
**Descripción:**
El módulo completo depende de la tabla `encuestas_satisfaccion` (o `encuestas` según lo referenciado por `PatientDashboardService`).
Sin embargo, **ninguna de estas tablas existe** en la base de datos `vitahome_db`. Solo existe una tabla legada `calificaciones` sin columnas de estado.
**Impacto:** Cualquier intento de registrar, listar o visualizar encuestas finaliza en un Fatal Error de PDO `Base table or view not found`.

#### 2. BUG-CQTP01-02: Incongruencia entre Controlador y Servicio
**Descripción:**
El `CalidadController.php` intenta consumir métodos que no existen o difieren en firma dentro de `CalidadService.php`.
- El controlador llama a `$this->calidadService->getPreguntas()`, pero este método no está definido en el servicio.
- El controlador llama a `$this->calidadService->getEncuestasPendientes()`, pero el servicio tiene `getPendientesPorPaciente()`.
- El controlador llama a `$this->calidadService->responderEncuesta()`, pero el servicio define `registrarRespuesta()`.
**Impacto:** El controlador fallará invariablemente con `Fatal error: Call to undefined method`, provocando que el Backend sea completamente inoperante.

#### 3. BUG-CQTP01-03: Regresión en Inicio de Sesión (Patient Dashboard)
**Descripción:**
El bloqueo previamente reportado (PS-001) en `PatientDashboardController` (`patient` vs `paciente`) impide que el paciente inicie sesión y visualice la interfaz para interactuar con el sistema de calidad.
