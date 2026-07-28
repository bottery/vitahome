# HOTFIX R2.2-001 — Implementación

## Objetivo
Eliminar la condición de Lost Update durante el guardado concurrente de la Historia Clínica.

## Causa Raíz
`guardarBorradorHistoriaClinica()` leía la atención con `getDetalle()` fuera de la transacción (lectura simple sin candado), y luego ejecutaba un `UPDATE` dentro de la transacción. Si dos pestañas del mismo profesional guardaban simultáneamente, la segunda sobrescribía silenciosamente el contenido de la primera.

Adicionalmente, el campo `fecha_actualizacion` no se actualizaba en el `UPDATE`, impidiendo la trazabilidad temporal de las ediciones.

## Archivos Modificados

### `app/models/Atencion.php`
- **Nuevo método `findForUpdate()`**: Ejecuta `SELECT ... FOR UPDATE` sobre la tabla `atenciones` filtrando por `id` y `profesional_id`. Serializa el acceso concurrente a la misma atención.
- **Método `guardarBorrador()` modificado**: Se añadió `fecha_actualizacion = NOW()` al `UPDATE`.

### `app/services/ProfesionalService.php`
- **Método `guardarBorradorHistoriaClinica()` reestructurado**: La lectura de la atención se movió dentro de la transacción utilizando `findForUpdate()` en lugar de `getDetalle()`.

## Secuencia Transaccional

### Antes (Vulnerable)
```
getDetalle(atencionId)              ← Lectura SIN lock, FUERA de TX
Validar propiedad y estado
BEGIN
  guardarBorrador(UPDATE)           ← UPDATE sin protección
  logAuditoria
COMMIT
```

### Después (Hotfix)
```
BEGIN
  findForUpdate(atencionId, profId) ← SELECT ... FOR UPDATE (SERIALIZA)
  Validar propiedad y estado        ← Bajo el candado
  guardarBorrador(UPDATE + NOW())   ← UPDATE protegido + timestamp
  logAuditoria
COMMIT
```

## Contratos No Modificados
- Entrada: `(int $atencionId, int $usuarioId, array $data)` — Sin cambios.
- Salida: `array` con `atencion_id` — Sin cambios.
- Códigos de error: `PROF_NOT_FOUND`, `NOT_FOUND_OR_FORBIDDEN`, `CLOSED_ENCOUNTER`, `INTERNAL_ERROR` — Sin cambios.

## Módulos No Afectados
- Frontend
- BIFM / LiquidationService
- CQTP / CalidadService
- PAM / CoordinadorService
- Ledger
- Cierre Clínico (finalizarAtencion)
- Historia Clínica visual (getHistoriaClinica / getDetalle)
