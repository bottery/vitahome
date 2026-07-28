# 🛡️ VitaHome QA — Ejecución de Pruebas (Épica 04 - HOTFIX)

> **Agente:** QA VitaHome (Nivel 3)  
> **Fecha:** 2026-06-23  
> **Módulo:** Centro Operativo del Coordinador (Épica 04)  
> **Objetivo:** Re-certificación tras despliegue de Hotfix

---

## 1. Alcance de las Pruebas

Se ejecutó la validación estricta de las correcciones implementadas para los defectos críticos reportados en la primera iteración de la Épica 04:
- BUG-026: HTTP 500 en Reasignación
- BUG-027: Rollback en Pagos
- BUG-028: Fallo silencioso en Asignación Manual

Adicionalmente se ejecutó un barrido de regresión sobre las vistas del Dashboard, Seguridad y Alertas.

## 2. Matriz de Ejecución

| ID | Área | Descripción de la Prueba | Resultado |
|----|------|--------------------------|-----------|
| `TC-E04-PAG1` | Validación Pagos | Endpoint de validación responde correctamente. | ✅ **PASÓ** |
| `TC-E04-PAG2` | Validación Pagos | Estado cambia a Pendiente (ID 1) tras validación. | ✅ **PASÓ** |
| `TC-E04-PAG3` | Validación Pagos | Auditoría registra el cambio de estado. | ✅ **PASÓ** |
| `TC-E04-ASG1` | Asignación | Endpoint de asignación de profesional responde correctamente. | ✅ **PASÓ** |
| `TC-E04-ASG2` | Asignación | El ID del profesional se sobreescribe correctamente. | ✅ **PASÓ** |
| `TC-E04-REA1` | Reasignación | Endpoint no produce HTTP 500. | ✅ **PASÓ** |
| `TC-E04-REA2` | Reasignación | El profesional queda nulo (regresa a la cola). | ❌ **FALLÓ** |
| `TC-E04-REA3` | Reasignación | Se registra correctamente en auditoría. | ❌ **FALLÓ** |

### Regresión
- Seguridad: ✅ PASÓ
- Dashboard: ✅ PASÓ
- Bandeja: ✅ PASÓ
- Alertas: ✅ PASÓ

## 3. Observaciones
- **Validación de Pagos:** El error en el mapeo de la columna fue resuelto; se utiliza `notas_verificacion` y los pagos se validan con éxito.
- **Asignación Manual:** Funciona correctamente al asignar a un profesional existente.
- **Reasignación:** Se corrigió el Fatal Error HTTP 500, pero la base de datos lanza un nuevo error durante la ejecución: `Integrity constraint violation: 1452 Cannot add or update a child row: a foreign key constraint fails`. Esto ocurre porque la tabla `solicitudes` no permite valores `NULL` (o su equivalente en strict-mode) en la columna `profesional_id`, obligando a que toda solicitud tenga un profesional físico asignado. Esto causa un Rollback inmediato y la reasignación falla silenciosamente.

## 4. Conclusión Técnica
La **Épica 04 AÚN NO CUMPLE** con los criterios para ser liberada. Si bien el Hotfix resolvió la mayoría de bloqueantes, el diseño/esquema de Base de Datos actual impide técnicamente que una solicitud "regrese a la cola" (desasignando al profesional con `NULL`). Se requiere un segundo Hotfix para ajustar la restricción de BD.
