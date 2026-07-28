# 🛡️ VitaHome QA — Ejecución de Pruebas (Épica 04)

> **Agente:** QA VitaHome (Nivel 3)  
> **Fecha:** 2026-06-23  
> **Módulo:** Centro Operativo del Coordinador (Épica 04)  
> **Script de Ejecución:** `qa_epic_04_test.php`

---

## 1. Alcance de las Pruebas

El objetivo principal fue certificar funcionalmente la "Épica 04: Centro Operativo del Coordinador", asegurando la funcionalidad de Dashboard, Bandeja, Validación de Pagos, Asignación, Reasignación, Alertas, y el resguardo del acceso exclusivo mediante seguridad de roles.

## 2. Matriz de Ejecución

| ID | Área | Descripción de la Prueba | Resultado |
|----|------|--------------------------|-----------|
| `TC-E04-SEC1` | Seguridad | Paciente o visitante no pueden acceder a las rutas de Coordinador. | ✅ **PASÓ** |
| `TC-E04-DSH1` | Dashboard | El Dashboard carga correctamente con KPIs. | ✅ **PASÓ** |
| `TC-E04-BAN1` | Bandeja | La bandeja carga y muestra solicitudes pendientes. | ✅ **PASÓ** |
| `TC-E04-ALE1` | Alertas | El centro de alertas carga sin errores. | ✅ **PASÓ** |
| `TC-E04-UX1` | A11y | Accesibilidad validada: Elementos `aria-hidden` y `aria-label` presentes. | ✅ **PASÓ** |
| `TC-E04-UX2` | UX | Componentes presentes: Responsive Grid. | ✅ **PASÓ** |
| `TC-E04-PAG1` | Validación Pagos | Endpoint de validación de pagos responde sin caída HTTP 500. | ✅ **PASÓ** |
| `TC-E04-PAG2` | Validación Pagos | El estado de la solicitud cambia a Pendiente (ID 1) tras validación de pago. | ❌ **FALLÓ** |
| `TC-E04-PAG3` | Validación Pagos | Se registra correctamente en auditoría/solicitud_estados. | ❌ **FALLÓ** |
| `TC-E04-ASG1` | Asignación | Endpoint de asignación de profesional manual responde. | ✅ **PASÓ** |
| `TC-E04-ASG2` | Asignación | El ID del profesional se sobreescribe correctamente (Override manual). | ❌ **FALLÓ** |
| `TC-E04-REA1` | Reasignación | Endpoint responde y no arroja error fatal HTTP 500. | ❌ **FALLÓ** |
| `TC-E04-REA2` | Reasignación | El profesional queda nulo (regresa a la cola). | ❌ **FALLÓ** |
| `TC-E04-REA3` | Reasignación | Se registra correctamente en auditoría/solicitud_estados. | ❌ **FALLÓ** |

## 3. Observaciones
Durante la ejecución automatizada, se detectaron múltiples fallos transaccionales a nivel de Base de Datos y excepciones fatales de PHP:
1. **Validación de Pagos:** La transacción sufre Rollback debido a un intento de actualizar la columna `notas_auditoria` en la tabla `pagos`, la cual no existe.
2. **Reasignación:** Arroja un error `HTTP 500 Fatal Error` por un llamado directo a `execute()`, un método protegido de la clase base, directamente desde el contexto de `CoordinadorService`.
3. **Asignación Manual:** Falla y genera Rollback, no se persisten los cambios sobre el estado y el ID de profesional.

## 4. Conclusión Técnica
La **Épica 04 NO cumple** con los criterios de aceptación. Existen defectos críticos de concurrencia y mapeo de BD en las rutas principales de trabajo del Coordinador (`validar_pago`, `asignar`, `reasignar`). Se requiere corrección (Bugfix/Hotfix) y re-certificación.
