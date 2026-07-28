# HOTFIX R2.5-001 — Implementación

## Objetivo
Blindar la creación automática de encuestas CQTP contra duplicados y garantizar trazabilidad forense.

## Causa Raíz
1. **Falta de idempotencia:** `Encuesta::crearEncuestasBidireccionales()` ejecutaba dos `INSERT` sin verificar si ya existían encuestas para la misma `atencion_id`. Un doble procesamiento del evento generaba encuestas duplicadas.
2. **Ausencia de auditoría:** La generación automática de encuestas no invocaba `logAuditoria()`, violando la política global de trazabilidad.

## Archivos Modificados

### `app/models/Encuesta.php`
- **Nuevo método `existsByAtencionId()`:** Consulta la existencia de encuestas por `atencion_id` (`SELECT 1 ... LIMIT 1`).
- **Método `crearEncuestasBidireccionales()` modificado:** Invoca `existsByAtencionId()` como primera operación dentro de la transacción. Si ya existen encuestas, retorna `false` (absorción silenciosa) sin insertar duplicados. Si no existen, crea las dos encuestas y retorna `true`.

### `app/services/CalidadService.php`
- **Nueva dependencia `Solicitud`:** Se añadió `$solicitudModel` para acceder a `logAuditoria()`.
- **Método `generarEncuestaPendiente()` modificado:** Captura el retorno booleano de `crearEncuestasBidireccionales()`. Si `true` (creación exitosa), registra auditoría con acción `generar_encuestas_cqtp`. Si `false` (idempotencia), registra absorción en `error_log`.

## Secuencia del Flujo (Después)

```
EventBus::dispatch('ClinicalClosed')
  → Listener CQTP (events.php:65)
    → CalidadService::generarEncuestaPendiente()
      → Resolver usuario_ids
      → Encuesta::crearEncuestasBidireccionales()
        → BEGIN
        → existsByAtencionId() → Si existe: COMMIT + return false
        → INSERT paciente_a_profesional
        → INSERT profesional_a_paciente
        → COMMIT + return true
      → Si created: logAuditoria('generar_encuestas_cqtp')
      → Si !created: error_log (absorción silenciosa)
```

## Contratos No Modificados
- `generarEncuestaPendiente()`: Firma `(int, int, int): void` — Sin cambios.
- `crearEncuestasBidireccionales()`: Firma idéntica. Retorno cambia de `bool` (siempre `true`) a `bool` (`true`=creado, `false`=ya existía).
- Contratos públicos de `CalidadService` (getPreguntas, getEncuestasPendientes, responderEncuesta) — Sin cambios.

## Módulos No Afectados
- MCAI / ProfesionalService (finalizarAtencion, iniciarAtencion)
- BIFM / LiquidationService
- PAM / CoordinadorService
- Dashboard
- EventBus (core)
- Frontend
- Ledger
