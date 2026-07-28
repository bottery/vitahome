# 🛡️ VitaHome QA — Ejecución de Pruebas (Vertical Slice 5.2)

> **Agente:** QA VitaHome (Nivel 3)  
> **Fecha:** 2026-06-23  
> **Vertical Slice:** 5.2 - Aceptar / Rechazar Servicio  
> **Estado de Ejecución:** ✅ **EXITOSO** (100% Casos Aprobados)

---

## 1. Alcance de las Pruebas

Se ejecutó la certificación funcional sobre la API (Backend MVC) del Vertical Slice 5.2, validando las transacciones de decisión del profesional:
1. Aceptación de citas y auditoría.
2. Rechazo de citas, manejo de motivos obligatorios y desasignación.
3. Gestión de conflictos de agenda (Overlap de horarios).
4. Pruebas de Estrés y Concurrencia (Simulación de POST paralelos).
5. Controles de Seguridad, autorización y manipulación de parámetros (IDs).

## 2. Matriz de Ejecución

### Aceptación
| ID | Descripción de la Prueba | Resultado |
|----|--------------------------|-----------|
| `TC-E05-ACP1` | El estado de la solicitud cambia de `1` (Pendiente) a `2` (Aceptada). | ✅ **PASÓ** |
| `TC-E05-ACP2` | Se inserta correctamente un registro en `solicitud_estados` indicando la transición a estado `2`. | ✅ **PASÓ** |

### Conflictos (Overlap)
| ID | Descripción de la Prueba | Resultado |
|----|--------------------------|-----------|
| `TC-E05-OVR1` | Si un Profesional intenta aceptar un servicio que se solapa en horario con uno ya programado, la BD rechaza el cambio y emite un Flash Message previniendo la acción. | ✅ **PASÓ** |

### Rechazo
| ID | Descripción de la Prueba | Resultado |
|----|--------------------------|-----------|
| `TC-E05-REJ1` | El servidor rechaza la operación (HTTP 302 y sin cambios en BD) si el motivo se envía vacío. | ✅ **PASÓ** |
| `TC-E05-REJ2` | La solicitud transiciona de estado `1` (Pendiente) a estado `3` (Rechazada / Vuelve a cola). | ✅ **PASÓ** |
| `TC-E05-REJ3` | Desasignación Exitosa: `profesional_id` se actualiza a `NULL`. | ✅ **PASÓ** |
| `TC-E05-REJ4` | Auditoría registra el motivo textual enviado por el profesional. | ✅ **PASÓ** |

### Seguridad y Aislamiento
| ID | Descripción de la Prueba | Resultado |
|----|--------------------------|-----------|
| `TC-E05-SEC1` | Manipulación: Un profesional no puede aceptar un servicio asignado a otro ID de profesional. | ✅ **PASÓ** |
| `TC-E05-SEC2` | Repetición: Intentar aceptar un servicio que ya ha sido aceptado falla por validación de estado. | ✅ **PASÓ** |

### Concurrencia
| ID | Descripción de la Prueba | Resultado |
|----|--------------------------|-----------|
| `TC-E05-CON1` | Envío de 2 POST idénticos y simultáneos a `/aceptar`. Gracias al `SELECT ... FOR UPDATE`, solo se genera 1 confirmación exitosa. No existe duplicidad ni corrupción de estados. | ✅ **PASÓ** |

---

## 3. Conclusión Técnica
El modelo `ProfesionalService::procesarDecision` encapsula correctamente la lógica en transacciones (`beginTransaction()`, `commit()`, `rollBack()`) y la lectura `FOR UPDATE` maneja a la perfección los picos de concurrencia. No se evidenciaron fugas de memoria, cuellos de botella ni inestabilidades de seguridad.

**Resultado de Pruebas Automatizadas:** 10 Ejecutadas / 10 Pasadas (100%).
