# 📝 CQTP-01: Implementation Plan

**Plataforma:** Clinical Quality & Trust Platform (CQTP)
**Slice:** 01 - Evaluación de Calidad Clínica Base
**Responsable Objetivo:** Developer Agents (Front/Back) y DBA

Este plan establece los pasos exactos de codificación, respetando la organización de la **AI Factory v2.0**. No se escribirá código en este documento; sirve de guía estructurada para el momento de la ejecución.

---

## Fase 1: Base de Datos (DBA Agent)
1. **Migración DDL:** Crear la tabla `encuestas_satisfaccion`.
   - Campos propuestos: `id`, `atencion_id` (FK), `paciente_id` (FK), `profesional_id` (FK), `puntuacion` (TINYINT, nullable), `comentario` (TEXT, nullable), `estado` (ENUM: 'pendiente', 'completada', 'expirada'), `expira_en` (DATETIME), `created_at`, `updated_at`.
2. **Índices de Performance:** Crear índices compuestos `idx_paciente_estado (paciente_id, estado)` e `idx_atencion_encuesta (atencion_id)`.
3. Entregar script SQL para revisión en Staging.

## Fase 2: Lógica Backend (Backend Developer Agent)
1. **Creación de Modelo:** Crear la clase `EncuestaCalidadModel.php` interactuando con el Singleton PDO del Framework Core.
2. **Creación de Service:** Crear `CalidadService.php` e implementar:
   - `generarEncuestaPendiente(...)`: Calcula `$expira_en = date('+7 days')` e inserta registro en estado `pendiente`.
   - `registrarRespuesta(...)`: Realiza un `BEGIN TRANSACTION`, busca la encuesta por ID y Paciente, valida que esté `pendiente`, actualiza a `completada` registrando puntuación, y ejecuta `COMMIT`. Lanza `BusinessException` en caso contrario.
   - `getPendientesPorPaciente(...)`: Retorna el listado limpio para integración.
3. **Integración con Atenciones:** Localizar el punto exacto en `AtencionService` (cuando se cierra un encuentro) e inyectar la llamada a `CalidadService->generarEncuestaPendiente()`.
4. **Creación de Controlador:** Programar `EncuestaCalidadController.php` con el método POST respetando validación de entrada (Request) y protección CSRF.

## Fase 3: Lógica Frontend (Frontend Developer Agent)
1. **Modificación de Vista (Dashboard):** Agregar la alerta tipo "Banner Prominente" en `views/patient/dashboard/index.php` informando que hay evaluaciones pendientes.
2. **Componente Formulario:** Crear la vista `/patient/encuestas/responder.php` que contenga un sistema de puntuación intuitivo (ej. 5 estrellas renderizadas en UI) y una caja de texto opcional.
3. **Manejo de Errores UX:** Asegurar que si el Controlador retorna con `SessionHelper::setFlash('error', ...)`, el diseño base (Toasts/Alerts) lo muestre correctamente al usuario.

## Fase 4: Integration Gate (QA Architecture)
1. Antes de realizar el Merge, el *QA Architecture Agent* validará los entregables del Front y Back contra el `CQTP_01_ARCHITECTURE.md`.
2. Chequeo de variables reservadas (ADR-011).
3. Confirmación de atomicidad transaccional.

## Fase 5: Functional QA
1. Ejecutar caso de prueba: Simular finalización de cita médica.
2. Iniciar sesión como Paciente: Verificar aparición del Banner.
3. Enviar formulario de 5 estrellas con comentario: Confirmar base de datos y UI.
4. Intentar forzar un segundo POST con el mismo formulario: Verificar rebote limpio.
