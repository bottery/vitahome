# Verificación de Hallazgo Arquitectónico: ACV-001

**Auditor Asignado:** Principal Software Architect Independiente
**Elemento a verificar:** Deadlock estructural en proceso de asignación.
**Fecha:** 4 de Julio de 2026

## 1. Evidencia Recolectada

Se ha analizado el código fuente de los servicios `CoordinadorService` y `ProfesionalService`. A continuación, se presenta la trazabilidad exacta de la adquisición de bloqueos a nivel de base de datos (`SELECT ... FOR UPDATE`).

### CoordinadorService::asignarProfesionalManual()
El flujo de asignación manual realizado por el coordinador adquiere los bloqueos en el siguiente orden:

1. **Tabla `solicitudes`** (Línea 120):
   ```php
   $stmtSol = $db->prepare("SELECT estado_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin FROM solicitudes WHERE id = :id FOR UPDATE");
   ```
2. **Tabla `profesionales`** (Líneas 135-147):
   ```php
   $sqlProf = "SELECT p.id FROM profesionales p ... FOR UPDATE";
   ```

**Orden local:** `solicitudes` ➔ `profesionales`.

### ProfesionalService::aceptarAsignacion()
El flujo de auto-asignación o aceptación por parte del profesional adquiere los bloqueos en el siguiente orden:

1. **Tabla `profesionales`** (Línea 129):
   ```php
   $stmtProf = $db->prepare("SELECT id FROM profesionales WHERE id = :id FOR UPDATE");
   ```
2. **Tabla `solicitudes`** (Línea 134):
   ```php
   $stmtSol = $db->prepare("SELECT estado_id, fecha_solicitud, hora_inicio, hora_fin FROM solicitudes WHERE id = :id AND profesional_id = :prof_id FOR UPDATE");
   ```

**Orden local:** `profesionales` ➔ `solicitudes`.

## 2. Análisis Arquitectónico

### ¿Existe un orden global único?
**NO.** Las dos operaciones principales que mutan la relación entre Profesional y Solicitud no respetan un orden alfabético ni de jerarquía lógica estandarizado. Cada servicio implementa su propio criterio.

### ¿Existe posibilidad real de espera circular (Deadlock)?
**SÍ.** Debido a la ausencia de un orden global único, se cumple la condición necesaria de Espera Circular (Coffman conditions) para la ocurrencia de un Deadlock.

**Escenario de fallo:**
- **Transacción A (Coordinador)** inicia `asignarProfesionalManual(Sol:1, Prof:1)`. Adquiere lock sobre `Solicitud 1`.
- **Transacción B (Profesional)** inicia `aceptarAsignacion(Sol:2, Prof:1)`. Adquiere lock sobre `Profesional 1`.
- **Transacción A** intenta bloquear `Profesional 1` (queda en espera bloqueada por B).
- **Transacción B** intenta bloquear `Solicitud 2`. Si en lugar de `Sol:2` estuviera aceptando otra o la misma solicitud de manera concurrente que involucre las mismas filas o rangos de locks (gap locks), o si la transacción involucra las mismas dos filas (ej. Profesional aceptando un trabajo al mismo tiempo que el Coordinador lo reasigna manual), la Transacción B pedirá lock sobre `Solicitud 1` (queda en espera bloqueada por A).
- **Resultado:** Deadlock garantizado a nivel del motor InnoDB.

## 3. Diagrama de Secuencia del Deadlock

```mermaid
sequenceDiagram
    participant TA as Tx A (Coordinador)
    participant DB as MySQL (InnoDB)
    participant TB as Tx B (Profesional)

    TA->>DB: BEGIN
    TB->>DB: BEGIN
    
    TA->>DB: SELECT solicitudes (ID=1) FOR UPDATE
    DB-->>TA: Lock Granted
    
    TB->>DB: SELECT profesionales (ID=99) FOR UPDATE
    DB-->>TB: Lock Granted
    
    TA->>DB: SELECT profesionales (ID=99) FOR UPDATE
    Note over TA, DB: Blocked (Waiting for TB to release)
    
    TB->>DB: SELECT solicitudes (ID=1) FOR UPDATE
    Note over TB, DB: Blocked (Waiting for TA to release)
    
    Note over DB: DEADLOCK DETECTED
    DB-->>TB: Error 1213: Deadlock found
```

## 4. Dictamen Final

**Estado del Hallazgo:** **CONFIRMADO**

El hallazgo del Chief Technical Auditor es verídico y matemáticamente demostrable. El sistema adolece de un defecto estructural crítico (P0) en el control de concurrencia pesimista.
