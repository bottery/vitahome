# Backend Review - Product Slice PS-001 (Dashboard del Paciente)

**Dictamen Final:** 🔴 REQUIERE HOTFIX

A continuación, se detalla la Auditoría Técnica Integral de la implementación del Backend frente al documento `SLICE_PS001_ARCHITECTURE.md`.

---

## 1. Arquitectura
**Estado: 🟡 OBSERVACIÓN CRÍTICA**
* **Aciertos:** Controlador delgado que inyecta sin mutar. Lógica contenida 100% en `PatientDashboardService`.
* **Fallo:** El endpoint `statusSync()` fue diseñado en la arquitectura para ser un endpoint de mitigación (una *"consulta extremadamente liviana que solo retorne un hash"*). Sin embargo, la implementación actual llama a `getDashboardSnapshot($usuarioId)`, ejecutando toda la orquestación (6 consultas, incluyendo historial y notificaciones) para solo extraer 4 atributos. Esto anula el propósito del endpoint ligero.

## 2. Contrato
**Estado: 🟢 APROBADO**
* La estructura implementada (las keys del array asociativo) coincide al 100% con el payload del contrato.
* Correcto manejo de *Null Safety* mediante operador `?? null` en el controlador y estructuras Empty Control (e.g. `['existe' => false]`) en el servicio.

## 3. SQL
**Estado: 🔴 FALLO**
* **JOIN Erróneo/Redundante:** En `PatientDashboardService::getAtencionActiva()`, se incluyó la sentencia `LEFT JOIN especialidades es_prof ON s.especialidad_id = es_prof.id`. Esto toma nuevamente la especialidad de la *solicitud* (la cual ya se unió en la línea 125 con el alias `e`) en lugar de cruzar correctamente con el perfil del profesional (ej. `p_prof.especialidad_id`). 
* **Consultas redundantes:** El método `getNotificacionesBadge($pacienteId)` realiza un `SELECT usuario_id FROM pacientes WHERE id = :pid`, un viaje a la BD totalmente innecesario considerando que la variable `$usuarioId` ya era conocida desde el `index()` y utilizada al inicio del Service.
* **Prepared Statements / N+1:** Cumple satisfactoriamente. Todo parametrizado y sin N+1.

## 4. Seguridad
**Estado: 🟢 APROBADO**
* **Row Level Security (RLS):** Totalmente cubierto. Toda interacción de base de datos se cruza internamente con el `$usuarioId` o su derivado `$pacienteId` validado desde sesión. 
* Aislamiento de registros garantizado; imposible acceder a IDs manipulados por GET/POST.

## 5. Performance
**Estado: 🔴 FALLO (Riesgo de Caída de Servidor)**
* **Polling Destructivo:** Derivado del punto de arquitectura, el polling que bajará a 15 segundos ejecutará todo el árbol de consultas de `getDashboardSnapshot()`. Si el sistema maneja simultáneamente miles de usuarios con atención "En Camino", el servidor colapsará por la lectura de historial, encuestas y documentos repetidamente. Requiere obligatoriamente un método dedicado en el Service (ej. `getPollingHash($pacienteId)`).

## 6. Código
**Estado: 🟡 APROBADO CON OBSERVACIONES**
* Cohesión y Acoplamiento correctos.
* Ausencia de "Magic Numbers" en estados mediante comentarios claros.
* Recomendación de refactor a futuro: El mock de tiempos (`return 15`) deberá extraerse debidamente a un `TimeProvider` como dicta el plan a futuro.

## 7. Escalabilidad
**Estado: 🟢 APROBADO**
* La forma de retornar los arreglos (`historial_reciente`, `acciones_rapidas`) soportará perfectamente la futura integración con Farmacias, Laboratorios, o Telemedicina, implementando polimorfismo a nivel de consultas sin alterar el contrato.

## 8. Observabilidad
**Estado: 🟢 APROBADO**
* El código es altamente testeable y permitirá inyectar métricas de tracing (APM) fácilmente envolviendo el `PatientDashboardService` sin alterar los controladores.

---

### Acción Requerida
Detención inmediata. Se requiere que Backend aplique un **Hotfix** resolviendo el consumo de base de datos en el polling y la lógica del JOIN antes de dar luz verde a Frontend.
