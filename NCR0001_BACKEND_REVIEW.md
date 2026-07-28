# NCR-0001 BACKEND REVIEW — Verificación Independiente de Eliminación de Deadlock

**Dictamen:** 🟢 APROBADO

**Auditor:** Principal Backend Review Master (Independiente)
**Fecha:** 2026-07-04
**Método:** Reconstrucción completa del grafo de locks desde código fuente. Cero confianza en documentos previos.

---

## 1. INVENTARIO COMPLETO DE MÉTODOS CON SELECT ... FOR UPDATE

Verificado directamente sobre el código fuente. Incluye tanto sentencias SQL inline como invocaciones a modelos que contienen `FOR UPDATE`.

| # | Servicio | Método | Recurso bloqueado | Línea | Tipo |
|---|----------|--------|-------------------|-------|------|
| 1 | CoordinadorService | asignarProfesionalManual | `profesionales` | 120 | SQL inline |
| 2 | CoordinadorService | asignarProfesionalManual | `solicitudes` | 124 | SQL inline |
| 3 | CoordinadorService | asignarProfesionalManual | `profesionales` (JOIN) | 150 | SQL inline |
| 4 | ProfesionalService | aceptarAsignacion | `profesionales` | 129 | SQL inline |
| 5 | ProfesionalService | aceptarAsignacion | `solicitudes` | 134 | SQL inline |
| 6 | ProfesionalService | rechazarAsignacion | `solicitudes` | 199 | SQL inline |
| 7 | ProfesionalService | iniciarAtencion | `profesionales` | 278 | SQL inline |
| 8 | ProfesionalService | iniciarAtencion | `solicitudes` | 295 | vía `findSolicitudForUpdate()` |
| 9 | ProfesionalService | guardarBorradorHC | `atenciones` | 392 | vía `findForUpdate()` |
| 10 | ProfesionalService | finalizarAtencion | `solicitudes` | 497 | vía `findSolicitudForUpdate()` |
| 11 | ProfesionalService | finalizarAtencion | `atenciones` | 504 | vía `getDetalleForUpdate()` |
| 12 | ACE | evaluateClosure | `solicitudes` | 43 | SQL inline |

---

## 2. TABLA DE ORDEN DE ADQUISICIÓN DE LOCKS

Construida independientemente desde el código fuente.

| # | Servicio | Método | Lock 1 | Lock 2 | Lock 3 |
|---|----------|--------|--------|--------|--------|
| 1 | CoordinadorService | `asignarProfesionalManual` | `profesionales` (L120) | `solicitudes` (L124) | `profesionales` (L150)¹ |
| 2 | ProfesionalService | `aceptarAsignacion` | `profesionales` (L129) | `solicitudes` (L134) | — |
| 3 | ProfesionalService | `rechazarAsignacion` | `solicitudes` (L199) | — | — |
| 4 | ProfesionalService | `iniciarAtencion` | `profesionales` (L278) | `solicitudes` (L295) | — |
| 5 | ProfesionalService | `guardarBorradorHC` | `atenciones` (L392) | — | — |
| 6 | ProfesionalService | `finalizarAtencion` | `solicitudes` (L497) | `atenciones` (L504) | — |
| 7 | ACE | `evaluateClosure` | `solicitudes` (L43) | — | — |

¹ El Lock 3 en `asignarProfesionalManual` (L150) lockea la **misma fila** de `profesionales` que ya fue lockeada en L120 (mismo `profesional_id`). InnoDB trata re-locks de la misma fila dentro de la misma TX como no-ops. No es una nueva adquisición.

---

## 3. GRAFO DE ADQUISICIÓN DE LOCKS (Reconstrucción Independiente)

```
POLÍTICA GLOBAL OBSERVADA:
  profesionales → solicitudes → atenciones
  (Mayor jerarquía → menor jerarquía)
```

### Verificación método por método:

**asignarProfesionalManual:**
```
profesionales (L120) → solicitudes (L124) → profesionales (L150, SAME ROW = NO-OP)
Orden efectivo: profesionales → solicitudes ✅
```

**aceptarAsignacion:**
```
profesionales (L129) → solicitudes (L134)
Orden efectivo: profesionales → solicitudes ✅
```

**rechazarAsignacion:**
```
solicitudes (L199) — único lock
Sin conflicto posible ✅
```

**iniciarAtencion:**
```
profesionales (L278) → solicitudes (L295)
Orden efectivo: profesionales → solicitudes ✅
```

**guardarBorradorHC:**
```
atenciones (L392) — único lock
Sin conflicto posible ✅
```

**finalizarAtencion:**
```
solicitudes (L497) → atenciones (L504)
Orden efectivo: solicitudes → atenciones ✅
```

**evaluateClosure (ACE):**
```
solicitudes (L43) — único lock
Sin conflicto posible ✅
```

---

## 4. VERIFICACIÓN DE POLÍTICA GLOBAL

**Política observada:** `profesionales → solicitudes → atenciones`

| Método | Respeta política | Evidencia |
|--------|-----------------|-----------|
| asignarProfesionalManual | ✅ | prof(120) → sol(124) |
| aceptarAsignacion | ✅ | prof(129) → sol(134) |
| rechazarAsignacion | ✅ | sol(199) — único |
| iniciarAtencion | ✅ | prof(278) → sol(295) |
| guardarBorradorHC | ✅ | aten(392) — único |
| finalizarAtencion | ✅ | sol(497) → aten(504) |
| evaluateClosure | ✅ | sol(43) — único |

**Resultado: CERO excepciones.** Todos los métodos multi-lock adquieren en orden `profesionales → solicitudes → atenciones`.

---

## 5. BÚSQUEDA DE INVERSIONES DE CANDADOS

### 5.1 Inversión directa (A→B vs B→A)
Ningún método adquiere `solicitudes` antes de `profesionales` cuando otro método hace lo inverso.

- **Antes del hotfix (deadlock original):** CoordinadorService adquiría `solicitudes → profesionales` mientras ProfesionalService adquiría `profesionales → solicitudes`. Eso era una inversión clásica A→B vs B→A.
- **Después del hotfix:** CoordinadorService ahora adquiere `profesionales (L120) → solicitudes (L124)`. La inversión ha sido eliminada.

### 5.2 Inversión indirecta (A→B→C vs C→B)
No existe. `finalizarAtencion` adquiere `solicitudes → atenciones`, y `guardarBorradorHC` adquiere solo `atenciones`. No hay conflicto porque no existe un método que adquiera `atenciones → solicitudes`.

### 5.3 Candidatos a new-order violation
El único método que adquiere `solicitudes` sin adquirir primero `profesionales` es `rechazarAsignacion`. Pero como solo adquiere un lock, no puede participar en un deadlock.

**Resultado: CERO inversiones encontradas.**

---

## 6. ANÁLISIS DE RIESGOS CONCURRENTES

### 6.1 Deadlock
No es posible. Todos los métodos multi-lock respetan el orden `profesionales → solicitudes → atenciones`. Un deadlock requiere que dos transacciones adquieran locks en orden opuesto. Esto no ocurre en ninguna combinación.

### 6.2 Starvation
Riesgo bajo. Los candados `FOR UPDATE` son de corta duración (escritura + commit inmediato). No existen esperas explícitas ni sleeps dentro de las transacciones. InnoDB resuelve la contención con FIFO en el lock manager.

### 6.3 Lock Inversion
Eliminada. Ver sección 5.

### 6.4 Priority Inversion
No aplica. MySQL no implementa prioridades de locks. Todos los clients compiten en igualdad.

### 6.5 Esperas Circulares
Imposibles dado el orden lineal estricto `profesionales → solicitudes → atenciones`. Un ciclo requeriría al menos un camino inverso (e.g., `atenciones → profesionales`), que no existe.

---

## 7. ESCENARIOS CONCURRENTES

### Escenario 1: Coordinador A asigna Profesional X + Profesional X acepta otra solicitud simultáneamente
```
TX-A (Coordinador): LOCK prof(X) → LOCK sol(42) → write → COMMIT
TX-B (Profesional): LOCK prof(X) → [ESPERA en prof(X)]
TX-A completa → TX-B despierta → LOCK sol(99) → write → COMMIT
```
**Resultado: Serialización limpia. Sin deadlock. ✅**

### Escenario 2: Coordinador A + Coordinador B asignan al mismo profesional
```
TX-A: LOCK prof(X) → LOCK sol(42) → write → COMMIT
TX-B: LOCK prof(X) → [ESPERA en prof(X)]
TX-A completa → TX-B despierta → LOCK sol(77) → write → COMMIT
```
**Resultado: Serialización en `profesionales`. ✅**

### Escenario 3: Profesional inicia atención + Coordinador asigna nueva solicitud al mismo profesional
```
TX-A (Profesional): LOCK prof(X) → LOCK sol(42) → write → COMMIT
TX-B (Coordinador): LOCK prof(X) → [ESPERA en prof(X)]
TX-A completa → TX-B despierta → LOCK sol(99) → write → COMMIT
```
**Resultado: Serialización en `profesionales`. ✅**

### Escenario 4: Profesional finaliza atención + ACE evalúa cierre simultáneamente
```
TX-A (Profesional): LOCK sol(42) → LOCK aten(10) → write → COMMIT → dispatch(ClinicalClosed)
TX-B (ACE via event): LOCK sol(42) → [ESPERA en sol(42)]
TX-A completa → dispatch → TX-B despierta → evalúa Gates → write → COMMIT
```
**Resultado: Serialización en `solicitudes`. ACE espera a que finalice el cierre clínico. ✅**

### Escenario 5: Profesional guarda HC + Profesional finaliza atención (doble pestaña)
```
TX-A (guardarBorrador): LOCK aten(10) → write → COMMIT
TX-B (finalizarAtencion): LOCK sol(42) → LOCK aten(10) → [ESPERA en aten(10)]
TX-A completa → TX-B despierta → read aten(10) → write → COMMIT
```
**Resultado: Serialización en `atenciones`. TX-B espera a que el borrador se guarde. ✅**

**¿Puede invertirse?** guardarBorrador lockea solo `atenciones`. finalizarAtencion lockea `solicitudes → atenciones`. No hay inversión posible porque guardarBorrador nunca adquiere `solicitudes`.

### Escenario 6: Coordinador asigna + BIFM liquida (post-cierre)
```
TX-A (Coordinador): LOCK prof(X) → LOCK sol(42) → ... → COMMIT
TX-B (BIFM): No usa FOR UPDATE. Sin contención.
```
**Resultado: BIFM no compite por locks. ✅**

### Escenario 7: CQTP genera encuestas + ACE evalúa cierre
```
TX-A (CQTP): No usa FOR UPDATE (INSERT con idempotencia).
TX-B (ACE): LOCK sol(42) → read-only gates → write → COMMIT
```
**Resultado: CQTP no compite por locks. ✅**

---

## 8. VERIFICACIÓN DE NO-REGRESIONES

| Módulo | Impactado | Evidencia |
|--------|-----------|-----------|
| **PAM** | ✅ Modificado — funcional | `asignarProfesionalManual` cambió orden de locks (prof→sol). Las validaciones de negocio, `throw` para errores, y `rollBack` en catch se mantienen. |
| **Journey Profesional** | ✅ Verificado | `aceptarAsignacion` (prof→sol), `rechazarAsignacion` (sol), `iniciarAtencion` (prof→sol) — todos funcionales. |
| **Journey Paciente** | ✅ Sin impacto | `SolicitudService::createSolicitud` no fue modificada. Sin FOR UPDATE. |
| **MCAI** | ✅ Verificado | `guardarBorradorHC` (aten), `finalizarAtencion` (sol→aten) — sin cambios funcionales. |
| **ACE** | ✅ Sin impacto | `evaluateClosure` no fue modificada en NCR-0001. Lock único en `solicitudes`. |
| **CQTP** | ✅ Sin impacto | No usa FOR UPDATE. Sin contención. |
| **BIFM** | ✅ Sin impacto | No usa FOR UPDATE. Sin contención. |

---

## DICTAMEN FINAL

### 🟢 APROBADO

La política global de ordenamiento de locks `profesionales → solicitudes → atenciones` se respeta en **todos** los métodos que utilizan `SELECT ... FOR UPDATE` en el backend:

- **7 métodos** auditados con candados pesimistas.
- **0 inversiones** de orden encontradas.
- **0 esperas circulares** posibles.
- **7 escenarios** concurrentes verificados sin deadlock.
- **0 regresiones** funcionales detectadas.

El deadlock estructural original entre `CoordinadorService::asignarProfesionalManual()` y `ProfesionalService::aceptarAsignacion()` ha sido eliminado mediante la reordenación del primer lock en `asignarProfesionalManual` de `solicitudes` a `profesionales`, alineándolo con el resto del sistema.
