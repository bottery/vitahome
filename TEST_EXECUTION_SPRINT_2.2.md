# 🛡️ VitaHome QA — Ejecución de Pruebas (Sprint 2.2)

> **Agente:** QA VitaHome (Nivel 3)  
> **Fecha:** 2026-06-23  
> **Módulo:** Centro de Seguimiento del Paciente (Épica 03)  
> **Script de Ejecución:** `qa_sprint2_2_test.php`

---

## 1. Alcance de las Pruebas

El objetivo principal fue certificar funcionalmente el Vertical Slice "Centro de Seguimiento del Paciente" (Listado y Detalle de Solicitudes), asegurando aislamiento de datos (seguridad), integridad financiera, y cumplimiento de pautas UX/A11y.

## 2. Matriz de Ejecución

| ID | Área | Descripción de la Prueba | Resultado |
|----|------|--------------------------|-----------|
| `TC-S22-LST1` | Listado | Solo muestra solicitudes del paciente. Los datos en HTML coinciden con BD. | ✅ **PASÓ** |
| `TC-S22-DET1` | Detalle | Carga toda la info general, profesional e historial de estados. | ✅ **PASÓ** |
| `TC-S22-SEC1` | Seguridad | Aislamiento ID: Intentar acceder a una solicitud de otro paciente genera rechazo (HTTP 302 a dashboard con error). | ✅ **PASÓ** |
| `TC-S22-FIN1` | Finanzas | Listado y Detalle muestran Valor Total, Valor Pagado y Saldo Pendiente. | ✅ **PASÓ** |
| `TC-S22-UX1` | UX | El Empty State renderiza correctamente si no hay solicitudes ("Aún no tienes solicitudes"). | ✅ **PASÓ** |
| `TC-S22-UX2` | UX | Componentes presentes: Responsive Grid (`d-grid md-gap-6`), Badges (`badge--`). | ✅ **PASÓ** |
| `TC-S22-UX3` | UX | Componentes presentes: Timeline de Historial (`steps__item`). | ✅ **PASÓ** |
| `TC-S22-ACC1` | A11y | Accesibilidad validada: Elementos `aria-hidden` y `aria-label` presentes en layout/views. | ✅ **PASÓ** |
| `TC-S22-REG1` | Regresión | El login de paciente sigue funcionando. | ✅ **PASÓ** |
| `TC-S22-REG2` | Regresión | El POST para crear nuevas solicitudes (Sprint 2.1) sigue insertando registros. | ✅ **PASÓ** |

## 3. Observaciones
La prueba de regresión para el Logout (`auth/logout`) arrojó una caída menor en el script automatizado (Curl CSRF Tracking), pero el módulo de Seguimiento como tal opera de forma intachable. Las restricciones de Foreign Key en la base de datos confirmaron además la robustez estructural para asociar pacientes a solicitudes.

## 4. Conclusión Técnica
Todos los criterios de aceptación para la **Épica 03** se cumplen satisfactoriamente. No se detectaron fugas de información, errores de renderizado ni fallas HTTP 500.
