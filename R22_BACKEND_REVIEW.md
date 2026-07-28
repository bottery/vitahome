# BACKEND REVIEW — SPRINT R2.2 (Historia Clínica MVP)

**Dictamen:** 🔴 REQUIERE HOTFIX

He auditado exclusivamente el flujo de guardado de la Historia Clínica (`ProfesionalService::guardarBorradorHistoriaClinica()` + `Atencion::guardarBorrador()`). A continuación, las respuestas a los criterios de validación:

## 1. Autorización del Profesional Propietario
**Estado: 🟢 APROBADO**
La función recupera el `profesionalId` del `usuarioId` autenticado y lo compara con `$atencion['profesional_id']`. Un profesional externo recibirá `NOT_FOUND_OR_FORBIDDEN`.

## 2. Transaccionalidad
**Estado: 🟢 APROBADO**
El guardado está encapsulado en `beginTransaction()` / `commit()` con `rollBack()` en el `catch`.

## 3. Protección contra ediciones simultáneas
**Estado: 🔴 REQUIERE HOTFIX (CRÍTICO)**
La función `guardarBorradorHistoriaClinica()` lee la atención con `getDetalle()` (línea 386), que ejecuta `SELECT * FROM atenciones WHERE id = :id LIMIT 1` — una **lectura simple sin candado**. Luego ejecuta `guardarBorrador()` que hace un `UPDATE atenciones SET ... WHERE id = :atencion_id` sin `FOR UPDATE` previo.

Si el profesional tiene dos pestañas abiertas y guarda simultáneamente:
- TX-A lee la atención (snapshot A).
- TX-B lee la atención (snapshot B).
- TX-A escribe su versión → `COMMIT`.
- TX-B escribe su versión → `COMMIT` — **sobrescribe silenciosamente lo escrito por TX-A**.

Esto constituye una condición de **Lost Update**. Se requiere un `SELECT ... FOR UPDATE` sobre la atención dentro de la transacción antes de ejecutar el `UPDATE`.

## 4. Unicidad del Contexto Clínico
**Estado: 🟢 APROBADO**
El guardado opera como un `UPDATE` sobre el registro existente creado por `iniciarContexto()`. No crea registros nuevos en `atenciones`.

## 5. Estructura JSON
**Estado: 🟢 APROBADO**
El modelo `guardarBorrador()` construye un objeto JSON con estructura determinista:
```json
{
  "anamnesis": "...",
  "signos_vitales": "...",
  "examen_fisico": "...",
  "observaciones": "..."
}
```
Codificado via `json_encode()`. El `getDetalle()` lo desempaqueta con `json_decode()` e incluye un fallback seguro si el JSON no es un array válido (línea 122).

## 6. Guardado incremental sin cambio de estado
**Estado: 🟢 APROBADO**
El SQL de `guardarBorrador()` actualiza únicamente `diagnostico`, `tratamiento` y `observaciones`. No existe ninguna sentencia `UPDATE ... estado_id` ni llamada a `updateEstado()`. El estado de la atención permanece en `7` (En Curso).

## 7. Cero dependencias BIFM
**Estado: 🟢 APROBADO**
Verificado. No existe instanciación ni invocación de `LiquidationService` en ningún punto del flujo de guardado.

## 8. Cero dependencias CQTP
**Estado: 🟢 APROBADO**
Verificado. No existe instanciación ni invocación de `CalidadService`.

## 9. Auditoría clínica
**Estado: 🟢 APROBADO**
El evento `logAuditoria` se dispara con acción `guardar_borrador_hc`, tabla `atenciones`, y payload que incluye `atencion_id` y `campos_actualizados`. La invocación está dentro de la transacción.

## 10. Pérdida parcial de información
**Estado: 🔴 REQUIERE HOTFIX (CRÍTICO)**
Derivado del punto 3. El Lost Update puede destruir información clínica previamente guardada. En un contexto médico, la pérdida de anamnesis, signos vitales o diagnósticos previos constituye un riesgo de responsabilidad profesional.

Adicionalmente: el `UPDATE` en `guardarBorrador()` no incluye la actualización de `fecha_actualizacion`. Esto impide que el Frontend implemente detección de conflictos por timestamp en futuras iteraciones.

---

### Hallazgos Consolidados

| # | Hallazgo | Severidad |
|---|----------|-----------|
| H-001 | Lost Update: guardado sin `SELECT ... FOR UPDATE` sobre `atenciones` | 🔴 CRÍTICO |
| H-002 | `fecha_actualizacion` no se actualiza en `guardarBorrador()` | 🟡 MEDIO |

### Acción Ejecutiva
Se requiere un Hotfix para:
1. Mover la lectura de la atención dentro de la transacción con `SELECT ... FOR UPDATE`.
2. Incluir `fecha_actualizacion = NOW()` en el `UPDATE` de `guardarBorrador()`.

**Detengo toda actividad. A la espera de la decisión del CTO.**
