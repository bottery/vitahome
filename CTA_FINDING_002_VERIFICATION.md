# CTA_FINDING_002_VERIFICATION — Integridad Transaccional Completa

**Dictamen:** PARCIALMENTE CONFIRMADO

**Auditor:** Principal Backend Reviewer (Independiente)
**Fecha:** 2026-07-04
**Alcance:** Todos los servicios y modelos con gestión transaccional

---

## MATRIZ TRANSACCIONAL COMPLETA

### Servicios

| # | Método | Archivo | Línea BEGIN | Línea COMMIT | Líneas ROLLBACK | FOR UPDATE | Estado |
|---|--------|---------|-------------|--------------|-----------------|------------|--------|
| 1 | `aceptarAsignacion()` | ProfesionalService.php | 126 | 179 | 139, 154, 184 | 129, 134 | 🟢 CORRECTO |
| 2 | `rechazarAsignacion()` | ProfesionalService.php | 197 | 232 | 204, 237 | 199 | 🟢 CORRECTO |
| 3 | `iniciarAtencion()` | ProfesionalService.php | 274 | 345 | 285, 298, 309, 358 | 278, 295(model) | 🟢 CORRECTO |
| 4 | `guardarBorradorHC()` | ProfesionalService.php | 389 | 425 | 395, 406, 434 | 392(model) | 🟢 CORRECTO |
| 5 | `finalizarAtencion()` | ProfesionalService.php | 487 | 539 | 492, 498, 503, 511, 556 | 490(model), 509(model) | 🟢 CORRECTO |
| 6 | `validarPago()` | CoordinadorService.php | 51 | 93 | 55, 102 | — | 🟢 CORRECTO |
| 7 | `asignarProfesionalManual()` | CoordinadorService.php | 117 | 203 | 212 | 120, 146 | 🟢 CORRECTO |
| 8 | `reasignar()` | CoordinadorService.php | 226 | 242 | 251 | — | 🟢 CORRECTO |
| 9 | `generarLiquidacion()` | LiquidationService.php | 33 | 57 | 70, 76 | — | 🔴 DEFECTO |
| 10 | `responderEncuesta()` | CalidadService.php | 213 | 221 | 229 | — | 🟢 CORRECTO |
| 11 | `evaluateClosure()` | AdministrativeClosureService.php | 40 | 137 | 49, 57, 73, 81, 90, 101, 149 | 43 | 🟢 CORRECTO |
| 12 | `createSolicitud()` | SolicitudService.php | 64 | 122 | 136 | — | 🟢 CORRECTO |

### Modelos con transacciones propias

| # | Método | Archivo | Línea BEGIN | Línea COMMIT | Líneas ROLLBACK | Estado |
|---|--------|---------|-------------|--------------|-----------------|--------|
| 13 | `crearEncuestasBidireccionales()` | Encuesta.php | 75 | 80, 102 | 105 | 🟢 CORRECTO |

### Modelos con FOR UPDATE (sin TX propia)

| # | Método | Archivo | Línea FOR UPDATE | TX gestionada por |
|---|--------|---------|------------------|-------------------|
| 14 | `findForUpdate()` | Atencion.php | 93 | ProfesionalService (caller) |
| 15 | `getDetalleForUpdate()` | Atencion.php | 155 | ProfesionalService (caller) |
| 16 | `findSolicitudForUpdate()` | Solicitud.php | 383 | ProfesionalService / CoordinadorService (caller) |

### Servicios sin transacciones

| Servicio | Resultado |
|----------|-----------|
| AdminDashboardService.php | Sin TX. Solo lectura. |
| AdminUsuariosService.php | Sin TX. Solo lectura/escrituras simples. |
| AuthService.php | Sin TX. |
| McaiService.php | Sin TX. Solo lectura. |
| PatientDashboardService.php | Sin TX. Solo lectura. |
| SolicitudAdminService.php | Sin TX. Solo lectura. |

---

## HALLAZGOS

### 🔴 HALLAZGO H-001 — Transacción huérfana en LiquidationService (CRÍTICO)

**Archivo:** [LiquidationService.php](file:///C:/xampp/htdocs/VitaHome/app/services/LiquidationService.php) — líneas 62-67
**Método:** `generarLiquidacion()`
**Tipo:** `return` sin `rollBack` ni `commit`

**Evidencia:**
```php
// Línea 31-33: Inicia TX propia si no está anidada
$isNested = $db->inTransaction();
if (!$isNested) {
    $db->beginTransaction();   // ← TX abierta
}

// ... INSERT liquidación (falla con UNIQUE constraint) ...

// Línea 62-67: catch PDOException
} catch (PDOException $e) {
    if (in_array($e->getCode(), [23000, 1062, '23000'])) {
        error_log("BIFM Idempotencia: ...");
        return;                // ← RETURN SIN ROLLBACK NI COMMIT
    }
    // ... rollBack sólo si NO es 23000 ...
}
```

**Escenario de fallo:**
Cuando `$isNested === false` (invocación no anidada) y el `INSERT` dispara `PDOException 23000` (UNIQUE violation), la transacción fue iniciada en línea 33 pero el `return` de línea 66 **abandona la función sin cerrar la transacción**. MySQL liberará la transacción al finalizar la conexión PDO, pero si la misma conexión se reutiliza downstream (patrón Singleton en `Database::getInstance()`), la transacción huérfana puede contaminar operaciones posteriores.

**Contexto actual de invocación:**
En el flujo real, `generarLiquidacion()` se invoca desde el listener BIFM en `events.php` (línea 49). En este contexto, la transacción clínica ya ha hecho `COMMIT` (línea 539 de ProfesionalService), por lo que `$db->inTransaction()` retorna `false` → la TX es propia → el defecto es alcanzable.

**Impacto:** En la práctica del MVP sincrónico, el script PHP termina inmediatamente después y la conexión se cierra, por lo que MySQL ejecuta un `ROLLBACK` implícito. Sin embargo, el defecto es real y explotable en entornos con connection pooling o workers persistentes.

---

### 🟢 VALIDACIÓN DE HOTFIXES

#### ProfesionalService — aceptarAsignacion (línea 121)
- `beginTransaction()` en línea 126.
- Línea 138: `if (!$solicitud || estado !== 1)` → `rollBack()` + `return`. **CORRECTO.** Las dos condiciones se evalúan en una sola guarda con rollBack previo.
- Línea 153: conflicto agenda → `rollBack()` + `return`. **CORRECTO.**
- Línea 183: `catch(\Exception)` → `rollBack()`. **CORRECTO.**
- Todos los caminos finalizan en COMMIT o ROLLBACK. ✅

#### ProfesionalService — rechazarAsignacion (línea 189)
- `beginTransaction()` en línea 197.
- Línea 203: `if (!$solicitud || estado !== 1)` → `rollBack()` + `return`. **CORRECTO.**
- Línea 236: `catch(\Exception)` → `rollBack()`. **CORRECTO.**
- Todos los caminos finalizan en COMMIT o ROLLBACK. ✅

#### ProfesionalService — iniciarAtencion (línea 246)
- HOTFIX R2.1-001 verificado.
- `SELECT profesional FOR UPDATE` en línea 278 antes de `hasAtencionEnCurso`.
- 4 puntos de `rollBack()` explícito (285, 298, 309, 358). Todos con `return` posterior.
- `commit()` en línea 345. ✅

#### ProfesionalService — guardarBorradorHC (línea 372)
- HOTFIX R2.2-001 verificado.
- `findForUpdate()` en línea 392 (candado pesimista sobre atención).
- 2 puntos de `rollBack()` explícito (395, 406). `catch` con `rollBack` en 434.
- `commit()` en línea 425. ✅

#### ProfesionalService — finalizarAtencion (línea 477)
- 4 puntos de `rollBack()` explícito (492, 498, 503, 511). `catch` con `rollBack` en 556.
- `commit()` en línea 539. `dispatch('ClinicalClosed')` en 542 DESPUÉS del COMMIT. ✅

#### CoordinadorService — asignarProfesionalManual (línea 113)
- Patrón `throw new \Exception()` para todas las validaciones (125, 130, 157, 170).
- Un único `catch` en 211 ejecuta `rollBack()` en 212. **CORRECTO.** ✅

#### CoordinadorService — reasignar (línea 223)
- Sin retornos anticipados dentro del try.
- `commit()` en 242. `catch` con `rollBack` en 251. ✅

#### CalidadService — responderEncuesta (línea 120)
- Todas las validaciones (131, 139, 150, 161, 175, 183, 192) son ANTES del `beginTransaction()`.
- `commit()` en 221. `catch(\Throwable)` verifica `inTransaction()` antes de `rollBack()`. ✅

#### Encuesta — crearEncuestasBidireccionales (línea 70)
- HOTFIX R2.5-001 verificado.
- Guarda de idempotencia: `existsByAtencionId()` retorna true → `commit()` + `return false`. **CORRECTO.** No quedan TX abiertas.
- Ruta de creación: dos `INSERT` → `commit()` + `return true`. `catch(\Throwable)` → `rollBack()` + `throw`. ✅

#### AdministrativeClosureService — evaluateClosure (línea 36)
- HOTFIX R3.1-001 verificado.
- `BEGIN` + `FOR UPDATE` como primera operación.
- 6 puntos de `rollBack()` explícito (49, 57, 73, 81, 90, 101). Cada uno seguido de `return false`.
- `catch` con `rollBack` protegido en try-catch interno (149). ✅

---

## VERIFICACIÓN NEGATIVA (Patrones Peligrosos Buscados)

| Patrón buscado | ¿Encontrado? | Detalle |
|----------------|---------------|---------|
| `return` antes de `rollBack` dentro de TX | 🔴 SÍ | LiquidationService línea 66 |
| `throw` sin `rollBack` dentro de TX | 🟢 NO | Todos los `throw` caen en `catch` con `rollBack` |
| `catch` incompleto (sin `rollBack`) | 🟢 NO | Todos los `catch` ejecutan `rollBack` o verifican `inTransaction` |
| `commit` múltiples en misma TX | 🟡 NOTA | Encuesta.php tiene 2 `commit` (80 y 102) pero en ramas mutuamente excluyentes (correcto) |
| `commit` sin `begin` | 🟢 NO | Ningún caso encontrado |
| `rollBack` duplicado | 🟢 NO | Ningún caso encontrado |

---

## DICTAMEN FINAL

**PARCIALMENTE CONFIRMADO**

La integridad transaccional del backend es sólida en 12 de 13 métodos auditados. Los Hotfixes R2.1-001, R2.2-001, R2.5-001 y R3.1-001 están correctamente implementados y cierran todas las vulnerabilidades identificadas en sprints anteriores.

El único defecto encontrado es la transacción huérfana en `LiquidationService::generarLiquidacion()` (H-001), donde la absorción idempotente por UNIQUE constraint ejecuta `return` sin `rollBack` ni `commit`, dejando la transacción abierta si la invocación no es anidada.
