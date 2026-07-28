# 🏗️ CQTP-01: Architecture Document

**Plataforma:** Clinical Quality & Trust Platform (CQTP)
**Slice:** 01 - Evaluación de Calidad Clínica Base
**Rol Responsable:** Software Architect Master

Este documento define la solución estructural respetando la **AI Factory v2.0**, los *ADRs* del proyecto (particularmente `ADR-011`) y la separación estricta del modelo MVC.

---

## 1. Arquitectura MVC y Componentes

### Controllers
- **`EncuestaCalidadController`**: Controlador exclusivo de este dominio.
  - `POST /paciente/encuestas/{id}/responder`: Captura el submission, valida la solicitud HTTP, invoca el Service y redirige con mensaje flash.

### Services (Capa de Negocio)
- **`CalidadService`**: Nuevo servicio core de la plataforma CQTP.
  - `public function generarEncuestaPendiente(int $atencionId, int $pacienteId, int $profesionalId): void` (Llamado de forma síncrona/asíncrona por `AtencionService` cuando finaliza una cita).
  - `public function registrarRespuesta(int $encuestaId, int $pacienteId, array $datos): void` (Valida reglas y guarda la calificación).

### Models
- **`EncuestaCalidadModel`**: Mapeo directo a la nueva entidad transaccional. Contendrá la lógica de `PDO` para inserciones y updates de la calificación.

---

## 2. Contratos de Datos (Data Contracts)

### Contract: Controller a Service (Payload de Registro)
El controlador inyectará en `registrarRespuesta` un array estructurado (limpiado por `Request`):
```json
{
  "puntuacion": 5,
  "comentario": "El profesional llegó a tiempo y fue muy amable.",
  "ip_address": "190.158.x.x"
}
```

### Contract: Service a Controller/Vista (Para el Dashboard PS-001)
El `CalidadService` proveerá un método de consulta para integrarse con el Dashboard:
```json
[
  {
    "id": 842,
    "atencion_id": 991,
    "profesional_nombre": "Dr. Carlos Ruiz",
    "fecha_servicio": "2026-06-25",
    "expira_en_dias": 2
  }
]
```

---

## 3. Flujo MVC Integrado
1. `AtencionService` finaliza cita ➔ `CalidadService->generarEncuestaPendiente()`.
2. `PatientDashboardController` carga la vista ➔ Llama a `CalidadService->getPendientes($pacienteId)`.
3. Vista renderiza formulario (componente).
4. Paciente envía POST ➔ Router ➔ `EncuestaCalidadController` ➔ Valida CSRF ➔ `CalidadService->registrarRespuesta()` ➔ `EncuestaCalidadModel`.

---

## 4. Riesgos Técnicos y Mitigaciones

| Riesgo | Impacto | Mitigación Arquitectónica |
|---|---|---|
| **Race Conditions (Doble Click)** | Doble calificación para un mismo médico, corrompiendo futuras métricas ICV. | Transacción de BD (`FOR UPDATE` en la fila de la encuesta) antes de validar el estado actual, asegurando atomicidad. |
| **Pérdida de Rendimiento (N+1)** | El Dashboard tarda en cargar al buscar encuestas pendientes. | Crear un índice B-Tree en BD `(paciente_id, estado)` para que la consulta de `pendientes` cueste < 5ms. |
| **Inyección SQL/XSS** | Paciente escribe scripts JS en el campo de `comentario`. | Filtros de saneamiento estrictos en el Controlador y enmascaramiento HTML (ej. `htmlspecialchars`) al renderizar en el futuro en paneles administrativos. |

---

## 5. Seguridad

- **Autorización Horizontal:** Validación estricta `WHERE id = $encuestaId AND paciente_id = $sessionPacienteId`. Previene que un usuario altere encuestas adivinando IDs secuenciales.
- **Protección Transaccional:** El formulario debe incluir Token CSRF (`<input type="hidden" name="csrf_token">`).
- **Data Protection:** Los comentarios cualitativos no deben exponer el diagnóstico médico (privacidad clínica), por lo que se separan de la tabla principal de historia clínica.

---

## 6. Integraciones (Cross-Domain)

- **Con Módulo de Operaciones (`VOS-001`):** La tabla de encuestas es el insumo crudo para el futuro cálculo del ICV.
- **Con `Patient Dashboard` (PS-001):** Requiere inyectar las encuestas pendientes en el array del Controller del Dashboard.

---

## 7. Estrategia de Pruebas (Pre-QA)

El equipo de *QA Architecture* validará en el Gate 3:
1. Que `EncuestaCalidadController` no tenga consultas SQL incrustadas.
2. Que `registrarRespuesta()` lance una `BusinessException` si el estado no es `pendiente`.
3. Que el índice `idx_paciente_estado` exista en las migraciones enviadas por el DBA.
