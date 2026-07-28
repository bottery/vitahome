# MODULE RECOVERY SPECIFICATION — CQTP-01

Este documento establece la estrategia y el diseño arquitectónico oficial para la reconstrucción del módulo CQTP-01 (Clinical Quality & Trust Platform), resolviendo el bloqueo (Showstopper) derivado de inconsistencias previas.

## 1. Arquitectura Oficial
La arquitectura de CQTP-01 obedecerá estrictamente al patrón MVC Vanilla, respetando el diagrama relacional establecido por la Base de Datos (DBA) como fuente de verdad. Se estructurará bajo el principio de "Fat Models, Thin Controllers", donde el `CalidadService` actuará como único orquestador de lógica de negocio transaccional.

## 2. Componentes que permanecen
* Migración SQL oficial (`004_epic07_calidad_icv.sql`).
* Archivo de enrutamiento principal (`config/routes.php`), preservando los prefijos `paciente/calidad/` y `profesional/calidad/`.
* `CalidadController.php` (como único punto de entrada HTTP).
* `CalidadService.php` (como único punto de orquestación de negocio).

## 3. Componentes que deben eliminarse
* `app/controllers/EncuestaCalidadController.php` (Controlador redundante e huérfano).
* Cualquier suposición lógica o consulta dirigida hacia la tabla ficticia `encuestas_satisfaccion`.

## 4. Migraciones Oficiales
El módulo operará EXCLUSIVAMENTE sobre las tablas definidas en `004_epic07_calidad_icv.sql`:
* `preguntas_encuesta` (Catálogo maestro).
* `encuestas` (Registro transaccional de estados).
* `respuestas_encuesta` (Detalle de calificaciones).

## 5. Modelos Oficiales
* **`EncuestaModel` / `CalidadModel`:** Reemplazará al defectuoso `EncuestaCalidadModel`.
  * Realizará los INSERT y UPDATE en `encuestas` y `respuestas_encuesta`.
  * Manejará los SELECT de la tabla `preguntas_encuesta`.

## 6. Services Oficiales
`CalidadService` será el único contrato válido para el controlador, debiendo exponer obligatoriamente los siguientes métodos públicos:
* `getPreguntas(string $direccion): array`
* `getEncuestasPendientes(int $usuarioId): array`
* `responderEncuesta(int $encuestaId, int $usuarioId, array $respuestas, ?string $comentario): array`
* `generarEncuestaPendiente(int $atencionId, int $pacienteId, int $profesionalId): void`

## 7. Controllers Oficiales
`CalidadController` absorberá todas las peticiones, conteniendo las acciones:
* `getPreguntas()`
* `getPendientes()`
* `postResponder()`

## 8. Rutas Oficiales
La integración en `routes.php` será estricta:
* `get:paciente/calidad/preguntas` -> `[CalidadController, getPreguntas]`
* `get:paciente/calidad/pendientes` -> `[CalidadController, getPendientes]`
* `post:paciente/calidad/encuesta` -> `[CalidadController, postResponder]`
*(Igual para el rol profesional).*

## 9. Contratos Oficiales y Restricciones (ADR-011)
* **View Contract:** Al renderizar respuestas o vistas, el controlador tiene estrictamente PROHIBIDO inyectar variables con los nombres `data`, `layout`, `view`, `request`, `response` o `session` en la plantilla visual (cumplimiento de ADR-011).
* **Service Contract:** El controlador no puede contener lógica de bases de datos. Todo input debe sanearse y enviarse al Servicio.

## 10. Estrategia de Migración
Se ejecutará una reconstrucción "In-Place" ascendente (Bottom-Up):
1. Alinear la capa de Datos (Modelo).
2. Alinear la capa Lógica (Service).
3. Alinear la capa de Presentación (Controller).
4. Limpiar basura (Borrado de controladores redundantes).

## 11. Riesgos
* Posible ruptura de los scripts Frontend (AJAX/JS) si la estructura del JSON retornado por `CalidadController` cambia radicalmente. 

## 12. Compatibilidad
* El `CalidadController` debe garantizar que el formato de respuesta (`json_encode(['success' => true, 'data' => $...])`) se mantenga exactamente igual al que el Frontend espera para no requerir retrabajo en el cliente. *(Nota: La variable `data` aquí es en JSON, no en el View Engine, por lo que es segura).*

## 13. Orden Exacto de Implementación
Para garantizar 0% de interrupciones o fallos durante la refactorización, los agentes de desarrollo deberán seguir esta secuencia de Hotfixes:

1. **HOTFIX-CQTP-001 (Model):** Refactorizar `app/models/EncuestaCalidadModel.php` mapeando `encuestas`, `preguntas_encuesta` y `respuestas_encuesta`.
2. **HOTFIX-CQTP-002 (Service):** Refactorizar `app/services/CalidadService.php` para consumir el nuevo modelo y exponer `getPreguntas`, `getEncuestasPendientes`, `responderEncuesta`.
3. **HOTFIX-CQTP-003 (Cleanup & Controller):** Eliminar `EncuestaCalidadController.php`. Refactorizar `CalidadController.php` para consumir exactamente el servicio y manejar las validaciones de ADR-011.
4. **HOTFIX-CQTP-004 (Routes):** Confirmar y ajustar `config/routes.php`.
