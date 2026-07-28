# HOTFIX R2.1-001 — Implementación

## Objetivo
Eliminar la condición de carrera (Write Skew) en `ProfesionalService::iniciarAtencion()` que permitía a un profesional iniciar dos atenciones clínicas simultáneas.

## Causa Raíz
La validación `hasAtencionEnCurso()` se ejecutaba como una lectura simple (`SELECT 1 ...`) dentro de REPEATABLE READ. Dos transacciones concurrentes leían sus snapshots aislados, ambas veían cero atenciones activas y ambas procedían al `COMMIT`.

## Archivo Modificado
- `app/services/ProfesionalService.php` — Método `iniciarAtencion()`

## Cambios Implementados

### Secuencia Transaccional (Antes)
```
BEGIN
  findSolicitudForUpdate(solicitudId, profesionalId)  ← Lock solicitud
  hasAtencionEnCurso(profesionalId)                   ← Lectura sin lock (VULNERABLE)
  updateEstado → 7
  iniciarContexto
  logEstado
  logAuditoria
COMMIT
```

### Secuencia Transaccional (Después — Hotfix)
```
BEGIN
  SELECT profesional FOR UPDATE                       ← Lock profesional (SERIALIZA)
  hasAtencionEnCurso(profesionalId)                   ← Lectura bajo candado (SEGURA)
  findSolicitudForUpdate(solicitudId, profesionalId)  ← Lock solicitud
  iniciarContexto                                     ← Crear contexto clínico
  updateEstado → 7                                    ← Cambiar estado
  logEstado                                           ← Historial
  logAuditoria                                        ← Auditoría (incluye atencion_id)
COMMIT
```

### Detalle de Cambios

1. **Candado pesimista sobre profesional:** Se adquiere `SELECT id FROM profesionales WHERE id = :id FOR UPDATE` como primera operación dentro de la transacción. Esto serializa todas las peticiones concurrentes del mismo profesional, obligando a la segunda transacción a esperar hasta que la primera haga `COMMIT` o `ROLLBACK`.

2. **Validación bajo lock:** `hasAtencionEnCurso()` ahora ejecuta su lectura después de que el candado ha sido adquirido. Cuando la segunda transacción despierta, la primera ya habrá insertado el estado `7` (En Curso) y el `hasAtencionEnCurso` devolverá `true`, abortando la operación.

3. **Reordenamiento de operaciones:** El contexto clínico (`iniciarContexto`) se crea antes del cambio de estado para garantizar que el `atencion_id` esté disponible para la auditoría.

4. **Auditoría enriquecida:** El payload de `logAuditoria` ahora incluye el `atencion_id` generado para mejorar la trazabilidad forense.

## Contratos No Modificados
- Entrada: `(int $solicitudId, int $usuarioId)` — Sin cambios.
- Salida: `array` con `solicitud_id`, `nuevo_estado_id`, `atencion_id` — Sin cambios.
- Códigos de error: `PROF_NOT_FOUND`, `CONCURRENT_ENCOUNTER`, `NOT_FOUND_OR_REASSIGNED`, `INVALID_STATE_TRANSITION`, `INTERNAL_ERROR` — Sin cambios.

## Módulos No Afectados
- Historia Clínica (finalizarAtencion)
- BIFM / LiquidationService
- CQTP / CalidadService
- PAM / CoordinadorService
- Dashboard
- Frontend
- Ledger
