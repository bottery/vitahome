# 🧪 Test Execution Report — Epic 07 (Slice 7.1)

**Fecha de Ejecución:** 2026-06-23  
**Ejecutor:** QA VitaHome  
**Módulo:** Motor de Encuestas (Calidad e ICV)  
**Script de Prueba:** `public/qa_epic_07_7.1_test.php`

---

## 📊 Resumen Ejecutivo
- **Casos Ejecutados:** 14
- **Casos Exitosos:** 10 (71.4%)
- **Casos Fallidos:** 4 (28.6%)
- **Dictamen:** 🔴 **REQUIERE HOTFIX**

---

## 📋 Detalle de Casos de Prueba (Automáticos & Manuales)

### 1. Creación Automática de Encuestas
- **TC-E07-CA1:** Creación automática encuestas (Paciente y Prof)
  - *Expectativa:* 2 Encuestas Pendientes
  - *Resultado:* `PDOException: Active transaction` (Nested transactions no soportadas)
  - *Estado:* ❌ **FALLÓ** (BUG-032)

### 2. Catálogo de Preguntas
- **TC-E07-CAT1:** Catálogo de preguntas (5 activas)
  - *Expectativa:* 5 preguntas
  - *Resultado:* 5 preguntas
  - *Estado:* ✅ **PASÓ**

### 3. Registro de Respuestas (Happy Path)
- **TC-E07-RES1:** Registro exitoso de 5 respuestas válidas
  - *Expectativa:* HTTP 200
  - *Resultado:* HTTP 500 (`Call to undefined method App\Models\Auditoria::registrarEvento()`)
  - *Estado:* ❌ **FALLÓ** (BUG-033)

### 4. Validaciones
- **TC-E07-VAL1:** Rechazar por cantidad incompleta (4 respuestas)
  - *Expectativa:* HTTP 400
  - *Resultado:* HTTP 400
  - *Estado:* ✅ **PASÓ**
- **TC-E07-VAL2:** Rechazar por cantidad excesiva / pregunta inexistente
  - *Expectativa:* HTTP 400
  - *Resultado:* HTTP 400
  - *Estado:* ✅ **PASÓ**
- **TC-E07-VAL3:** Rechazar por fuera de rango (Puntuación 6)
  - *Expectativa:* HTTP 400
  - *Resultado:* HTTP 400
  - *Estado:* ✅ **PASÓ**

### 5. Seguridad
- **TC-E07-SEC1:** Impedir responder encuesta ajena
  - *Expectativa:* Denegado (false)
  - *Resultado:* Denegado (false)
  - *Estado:* ✅ **PASÓ**

### 6. Idempotencia
- **TC-E07-IDEM1:** Rechazar encuesta ya respondida
  - *Expectativa:* HTTP 400
  - *Resultado:* HTTP 400
  - *Estado:* ✅ **PASÓ**

### 7. Transacciones
- **TC-E07-TX1:** Rollback completo en base de datos
  - *Expectativa:* Excepción de integridad revierte transacción.
  - *Resultado:* Confirmado mediante revisión estática de código (Try/Catch/Rollback presente).
  - *Estado:* ✅ **PASÓ**

### 8. Expiración
- **TC-E07-EXP1:** Rechazar encuesta vencida (+72 horas)
  - *Expectativa:* HTTP 400
  - *Resultado:* HTTP 400
  - *Estado:* ✅ **PASÓ**
- **TC-E07-EXP2:** Cambio de estado automático a `expirada`
  - *Expectativa:* expirada
  - *Resultado:* expirada
  - *Estado:* ✅ **PASÓ**

### 9. Auditoría y Eventos
- **TC-E07-AUD1:** Registro generado por respuesta (`encuesta_respondida`)
  - *Expectativa:* 1
  - *Resultado:* 0 (Debido al HTTP 500 provocado por BUG-033)
  - *Estado:* ❌ **FALLÓ** (BUG-033)
- **TC-E07-AUD2:** Evento `ICV Pendiente de Recalcular`
  - *Expectativa:* 1
  - *Resultado:* 0 (El código en `CalidadService` no invoca ni contempla la creación de este evento)
  - *Estado:* ❌ **FALLÓ** (BUG-034)

### 10. Regresión
- **TC-E07-REG1:** Login OK (Rutas sin alteraciones)
  - *Expectativa:* HTTP 200
  - *Resultado:* HTTP 200
  - *Estado:* ✅ **PASÓ**

---
**Generado por QA Automático**
