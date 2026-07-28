# BACKEND REVIEW — SPRINT R0.1 (Refactor Operativo)

**Dictamen:** 🔴 REQUIERE HOTFIX

A continuación el resultado de la auditoría técnica independiente sobre el impacto del refactor operativo (eliminación de selección de profesional por parte del paciente).

## 1. Asunciones de NULL en Services
**Estado: 🔴 RIESGO DETECTADO**
Aunque `SolicitudService::createSolicitud()` fue correctamente refactorizado para enviar `profesional_id => null`, los métodos de lectura consumidos por este y otros servicios asumen implícitamente la existencia de un profesional, lo que desencadena el problema descrito en el siguiente punto.

## 2. Consultas SQL con INNER JOIN
**Estado: 🔴 REQUIERE HOTFIX (CRÍTICO)**
Se identificaron dos consultas críticas en `app/models/Solicitud.php` que utilizan un `INNER JOIN` estricto hacia las tablas `profesionales` y `usuarios` (para extraer el nombre del profesional):
1. `Solicitud::findAllByPaciente()` (Líneas 112-113)
2. `Solicitud::findDetalleByIdAndPaciente()` (Líneas 138-139)

**Impacto:** Al nacer las solicitudes con `profesional_id = NULL`, estas consultas filtrarán y ocultarán automáticamente todas las nuevas solicitudes. Los pacientes **no podrán ver** las solicitudes que acaban de crear en su listado ni acceder a su detalle, rompiendo por completo la experiencia de usuario y el flujo operativo. Se deben convertir obligatoriamente a `LEFT JOIN`.

## 3. Restricciones de Base de Datos
**Estado: 🟢 APROBADO**
La migración `003_solicitudes_profesional_nullable.sql` preparó correctamente la base de datos. No existen restricciones (Constraints) a nivel de esquema que impidan la inserción de registros con `profesional_id = NULL`.

## 4. Payment Intent
**Estado: 🟡 ADVERTENCIA**
A nivel de inserción de datos, el backend genera correctamente la intención de pago (Payment Intent) en estado "Pendiente" y la asocia al `solicitud_id`. Sin embargo, debido a la regresión del `INNER JOIN` (Punto 2), el paciente no tendrá acceso en la interfaz para visualizar su solicitud ni efectuar el pago.

## 5. BIFM (Liquidation Engine)
**Estado: 🟢 APROBADO**
El motor de liquidaciones (BIFM) se ejecuta en la etapa de finalización de atención (`ProfesionalService::finalizarAtencion`). En esta etapa del ciclo de vida, la solicitud obligatoriamente ya cuenta con un profesional asignado. El snapshot financiero se capturará sin errores de nulidad.

## 6. CQTP (Quality Platform)
**Estado: 🟢 APROBADO**
La generación de encuestas de calidad (CQTP) se realiza al finalizar la cita. Conserva su total independencia y cuenta con los parámetros de `paciente_id` y `profesional_id` ya consolidados. Ningún impacto negativo.

## 7. Historia Clínica
**Estado: 🟢 APROBADO**
El inicio y llenado de la historia clínica (`ProfesionalService::iniciarAtencion` y `finalizarAtencion`) mantiene sus validaciones intactas de autorización vertical. Obliga a que la solicitud pertenezca al profesional logueado (`findSolicitudForUpdate`), lo que intrínsecamente valida que ya hubo una asignación previa.

## 8. Regresiones Potenciales
**Estado: 🔴 ALTO RIESGO**
La falla en las consultas de lectura (`INNER JOIN` vs `LEFT JOIN`) es una regresión catastrófica que impedirá que los pacientes den seguimiento a sus servicios.

---

### Acción Ejecutiva
Se requiere un **Hotfix urgente** sobre `app/models/Solicitud.php` para cambiar los `INNER JOIN` hacia la tabla de `profesionales` (y la subsecuente tabla de `usuarios` del profesional) por **`LEFT JOIN`** en los métodos `findAllByPaciente` y `findDetalleByIdAndPaciente`. 

**Se detiene toda actividad. A la espera de las órdenes del CTO.**
