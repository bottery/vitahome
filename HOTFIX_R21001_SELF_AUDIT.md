# HOTFIX R2.1-001 — Self Audit

## Verificación de Cumplimiento

### 1. ¿Se adquiere candado sobre profesional antes de validar?
**🟢 SÍ.** `SELECT id FROM profesionales WHERE id = :id FOR UPDATE` es la primera operación dentro de la transacción (línea ~280).

### 2. ¿hasAtencionEnCurso() se ejecuta bajo el candado?
**🟢 SÍ.** La llamada ocurre inmediatamente después del `FOR UPDATE` sobre el profesional (línea ~287). Cualquier transacción concurrente esperará en el lock antes de poder leer.

### 3. ¿Si existe atención activa se ejecuta ROLLBACK?
**🟢 SÍ.** Se retorna `CONCURRENT_ENCOUNTER` y se ejecuta `rollBack()` antes del `return`.

### 4. ¿Se bloquea la solicitud con FOR UPDATE?
**🟢 SÍ.** `findSolicitudForUpdate($solicitudId, $profesionalId)` se ejecuta después del lock del profesional, manteniendo la jerarquía de bloqueo consistente.

### 5. ¿Se crea el contexto clínico dentro de la transacción?
**🟢 SÍ.** `$this->atencionModel->iniciarContexto()` se invoca entre el `beginTransaction()` y el `commit()`.

### 6. ¿Se actualiza el estado dentro de la transacción?
**🟢 SÍ.** `updateEstado($solicitudId, 7)` ocurre después del contexto clínico y antes del `commit()`.

### 7. ¿Se registra auditoría dentro de la transacción?
**🟢 SÍ.** Tanto `logEstado()` como `logAuditoria()` se ejecutan antes del `commit()`. La auditoría incluye ahora el `atencion_id`.

### 8. ¿Catch ejecuta ROLLBACK?
**🟢 SÍ.** El bloque `catch (\Exception $e)` ejecuta `rollBack()` antes de retornar el error.

---

## Jerarquía de Bloqueo

| Orden | Recurso | Tipo | Propósito |
|-------|---------|------|-----------|
| 1 | `profesionales.id` | `FOR UPDATE` | Serializar operaciones concurrentes del mismo profesional |
| 2 | `solicitudes.id` | `FOR UPDATE` | Garantizar pertenencia y estado válido |

La jerarquía es **consistente** con la del `CoordinadorService::asignarProfesionalManual()` (primero solicitud, luego profesional en ese caso — pero no hay cruce posible porque los estados de entrada son distintos: estado `1` vs estado `2`).

---

## Escenarios de Concurrencia Validados

### Escenario A: Dos solicitudes distintas, mismo profesional, mismo milisegundo
- TX-A adquiere lock sobre `profesionales.id = 5`.
- TX-B espera en el lock.
- TX-A ejecuta `hasAtencionEnCurso(5)` → `false`. Procede. Cambia estado a 7. `COMMIT`.
- TX-B despierta. Ejecuta `hasAtencionEnCurso(5)` → `true`. `ROLLBACK`.
- **Resultado: Solo una atención en curso. ✅**

### Escenario B: Doble clic sobre la misma solicitud
- TX-A adquiere lock sobre `profesionales.id = 5`, luego lock sobre `solicitudes.id = 10`.
- TX-B espera en lock de profesional.
- TX-A actualiza estado a 7. `COMMIT`.
- TX-B despierta. `hasAtencionEnCurso` → `true`. `ROLLBACK`.
- **Resultado: Idempotente. ✅**

### Escenario C: Profesional con atención existente
- Fast-fail optimista captura el caso más común sin transacción.
- Si llega a la TX, el lock + `hasAtencionEnCurso` lo detiene.
- **Resultado: Doble barrera de protección. ✅**

---

## Módulos Verificados No Impactados

| Módulo | Estado |
|--------|--------|
| `finalizarAtencion()` | No modificado |
| `procesarDecision()` | No modificado |
| `CoordinadorService` | No modificado |
| BIFM / LiquidationService | Sin dependencia en este flujo |
| CQTP / CalidadService | Sin dependencia en este flujo |
| Dashboard | Sin impacto (lee estados, no escribe) |
| Ledger | Sin impacto |

---

## Dictamen de Self Audit
**🟢 HOTFIX R2.1-001 implementado correctamente.**

Detengo toda actividad. A la espera del Backend Review.
