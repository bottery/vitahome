# Certification Dictum
## Vertical Slice: CQTP-01 - Clinical Quality & Trust Platform

### 1. Resumen de Certificación

**Dictamen QA:** 🔴 RECHAZADO

**Motivo Principal:** 
El Product Slice CQTP-01 presenta un **Bloqueo Estructural Severo** que imposibilita su ejecución y uso. La base de datos requerida para el funcionamiento del módulo (`encuestas_satisfaccion`) no ha sido implementada, y existe una profunda desalineación de firmas y métodos entre el Controlador (`CalidadController.php`) y la Capa de Servicios (`CalidadService.php`), lo que provoca Fatal Errors (HTTP 500) en todos los flujos E2E descritos en el Storyboard.

---

### 2. Hallazgos Bloqueantes (Showstoppers)

1. **Inexistencia del Modelo Físico de Datos:** 
   El backend espera interactuar con la tabla `encuestas_satisfaccion` (o alternativamente `encuestas` según `PatientDashboardService`). Ninguna de estas tablas existe en la Base de Datos, provocando fallos PDO en las sentencias INSERT o SELECT.

2. **Incompatibilidad de APIs Internas (Controller vs Service):**
   `CalidadController` invoca métodos que no existen en `CalidadService`:
   - `$this->calidadService->getPreguntas()` vs (Inexistente).
   - `$this->calidadService->getEncuestasPendientes()` vs `getPendientesPorPaciente()`.
   - `$this->calidadService->responderEncuesta()` vs `registrarRespuesta()`.

3. **Bloqueo Heredado (PS-001):**
   El error de la ruta a la vista `patient/dashboard/index` (en lugar de `paciente/dashboard/index.php`) del Product Slice PS-001 sigue impidiendo que un paciente pueda iniciar sesión en el entorno y ver la alerta en su interfaz de usuario.

---

### 3. Requisitos para Autorización Final

Se solicita al equipo de Ingeniería / Backend lo siguiente antes de solicitar un nuevo Retest de QA:

1. **Migración de Base de Datos:** Generar el script SQL o migración que cree la tabla `encuestas_satisfaccion` cumpliendo con las columnas necesarias (estado, expira_en, puntuacion, comentario, etc).
2. **Sincronización de Contratos:** Alinear estrictamente los nombres de los métodos y los parámetros recibidos entre `CalidadController` y `CalidadService`.
3. **Resolución de Bloqueos de PS-001:** Resolver los incidentes de enrutamiento y sesión previamente identificados en PS-001 para poder certificar la capa de presentación desde el Frontend.

> Todo el flujo funcional se encuentra detenido. QA queda a la espera de la resolución de estos incidentes y de una nueva iteración de desarrollo.
