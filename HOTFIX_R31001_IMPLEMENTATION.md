# HOTFIX R3.1-001 — Implementación

## Objetivo
Eliminar la vulnerabilidad TOCTOU (Time-Of-Check-To-Time-Of-Use) en el Motor de Cierre Administrativo.

## Causa Raíz
Las tres compuertas (Historia Clínica, Liquidación, Encuestas) se evaluaban con lecturas simples **fuera de la transacción**, antes de adquirir el `SELECT ... FOR UPDATE` sobre la solicitud. Existía una ventana temporal entre la evaluación de los Gates y la adquisición del candado donde el estado del sistema podría cambiar, permitiendo un cierre basado en información obsoleta.

## Archivo Modificado
- `app/services/AdministrativeClosureService.php` — Método `evaluateClosure()`

## Secuencia Transaccional

### Antes (Vulnerable — TOCTOU)
```
Gate 1: SELECT atencion.estado_id       ← Lectura sin lock (VULNERABLE)
Gate 2: SELECT liquidaciones             ← Lectura sin lock (VULNERABLE)
Gate 3: SELECT COUNT(*) encuestas       ← Lectura sin lock (VULNERABLE)
BEGIN
  SELECT solicitud FOR UPDATE            ← Lock adquirido DESPUÉS de los Gates
  updateEstado → 11
  logEstado
  logAuditoria
COMMIT
```

### Después (Hotfix — Atómico)
```
BEGIN
  SELECT solicitud FOR UPDATE            ← Lock adquirido PRIMERO
  Idempotencia: si estado === 11 → ROLLBACK
  Gate 1: SELECT atencion.estado_id     ← Lectura BAJO candado
  Gate 2: SELECT liquidaciones           ← Lectura BAJO candado
  Gate 3: SELECT COUNT(*) encuestas     ← Lectura BAJO candado
  updateEstado → 11
  logEstado
  logAuditoria
COMMIT
dispatch('AdministrativeClosed')         ← SOLO después del COMMIT
```

## Detalle de Cambios

1. **BEGIN + FOR UPDATE primero:** `beginTransaction()` y `SELECT ... FOR UPDATE` sobre la solicitud son ahora las primeras operaciones, serializando todas las evaluaciones concurrentes.

2. **Idempotencia inmediata:** La verificación `estado === 11` ocurre bajo el candado, antes de evaluar los Gates, evitando lecturas innecesarias.

3. **Gates bajo candado:** Las tres consultas (atención, liquidación, encuestas) ejecutan dentro de la transacción. Si algún Gate falla, se ejecuta `ROLLBACK` explícito.

4. **Evento AdministrativeClosed:** Se emite un nuevo evento `AdministrativeClosed` exclusivamente después del `COMMIT`, siguiendo el patrón establecido por `ClinicalClosed` en MCAI.

5. **Retorno booleano:** La firma cambia de `void` a `bool`, retornando `true` si el cierre se ejecutó, `false` si falló un Gate o ya estaba cerrada.

## Contratos Modificados
- Entrada: `(int $solicitudId)` — Sin cambios.
- Salida: `void` → `bool` — Nuevo. `true` = cerrado, `false` = no cerrado.
- Nuevo evento: `AdministrativeClosed` con payload `{solicitud_id, atencion_id}`.

## Módulos No Afectados
- MCAI / ProfesionalService
- BIFM / LiquidationService
- CQTP / CalidadService
- PAM / CoordinadorService
- Dashboard
- EventBus (core)
- Frontend
