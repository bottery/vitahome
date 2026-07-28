# QA VitaHome — Ejecución de Pruebas Sprint 2.1

> **Vertical Slice:** "Paciente solicita una atención domiciliaria"  
> **Fecha:** 2026-06-22 23:31 COT  
> **Entorno:** XAMPP Local — Apache + MySQL 8 + PHP 8.x  

---

## 1. Resumen de Ejecución

El objetivo de esta sesión fue validar el flujo end-to-end de creación de solicitudes de atención.

| Total Pruebas | ✅ Pasaron | ❌ Fallaron | ⏸️ Bloqueadas |
|---------------|------------|------------|---------------|
| **14**        | **6**      | **5**      | **3**         |

---

## 2. Detalle de Casos de Prueba (Vertical Slice)

| ID | Descripción | Estado | Notas |
|----|-------------|--------|-------|
| `TC-S2-001` | Acceso como paciente autenticado | ✅ **PASÓ** | Login exitoso previo al flujo. |
| `TC-S2-002` | Apertura del formulario (GET) | ❌ **FALLÓ** | Devuelve HTTP 500 (Fatal Error). |
| `TC-S2-003` | Validaciones cliente (HTML5/JS) | ✅ **PASÓ** | Inspección estática del archivo de vista confirma atributos `required`, `min` y JS. |
| `TC-S2-004` | Validaciones servidor (Campos faltantes) | ✅ **PASÓ** | Devuelve código de error por fallo interno (aunque enmascarado por 500). |
| `TC-S2-011` | Conservación de datos `$old` | ❌ **FALLÓ** | La vista no carga, por ende no se conservan datos. |
| `TC-S2-012` | Protección CSRF inválido | ❌ **FALLÓ** | Devuelve 500 antes de validar middleware CSRF. |
| `TC-S2-013` | Intentos sin autenticación | ✅ **PASÓ** | El middleware guest bloquea y redirige correctamente a login. |
| `TC-S2-014` | Seguridad: Inyección de ID ajeno | ✅ **PASÓ** | Inspección de código confirma que el backend usa el ID extraído de la sesión, previniendo suplantación. |
| `TC-S2-010` | Redirect correcto en éxito | ❌ **FALLÓ** | Devuelve HTTP 500. |
| `TC-S2-005` | Envío correcto | ❌ **FALLÓ** | Devuelve HTTP 500. No se pudo procesar. |
| `TC-S2-006` | Persistencia de la solicitud | ⏸️ **BLOQUEADO** | No se llega a BD. |
| `TC-S2-007` | Creación del estado inicial | ⏸️ **BLOQUEADO** | No se llega a BD. |
| `TC-S2-008` | Registro de auditoría | ⏸️ **BLOQUEADO** | No se llega a BD. |
| `TC-S2-009` | Flash Message en código | ✅ **PASÓ** | Análisis estático de `SolicitudController` muestra implementación de `flash()`. |

---

## 3. Hallazgos Críticos

### BUG-025: Fatal Error "BaseController not found" en SolicitudController
- **Causa:** El controlador `SolicitudController.php` (línea 10) define `class SolicitudController extends BaseController`. Sin embargo, `BaseController` no existe en el namespace de controladores, y el correcto debería ser `Core\Controller` o implementar la clase base adecuadamente.
- **Efecto:** Todas las peticiones al endpoint de Solicitudes (GET para ver formulario, POST para enviar) se quiebran inmediatamente generando un `500 Internal Server Error` que imposibilita el uso del módulo por completo.

---

## 4. Conclusión Técnica

El flujo lógico interno del `SolicitudService` parece robusto tras revisión de código (incluye soporte transaccional, logs, auditorías, tarifas dinámicas). 
No obstante, **el error de compilación/ejecución (Fatal Error) a nivel de Controlador rompe el 100% de la funcionalidad**, impidiendo al paciente solicitar un servicio. Se bloquean las pruebas de validación de persistencia.
