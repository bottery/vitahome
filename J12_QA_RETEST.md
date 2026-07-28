# MICRO SPRINT J1.2 - QA RETEST (HOTFIX_WRJ12001)

## Estado Final
🔴 **J1.2 RECHAZADO**

---

## 1. Objetivo del Retest
Validar que el HOTFIX_WRJ12001 eliminó el bloqueo (HTTP 500) en el formulario de solicitudes y certificar el Micro Sprint J1.2.

---

## 2. Resumen de Ejecución
Se ejecutó nuevamente la batería de pruebas E2E, simulando la persistencia de sesión. 
El resultado fue negativo. El HOTFIX implementado por el equipo de Backend reemplazó un error fatal por otro diferente en la misma ruta.

---

## 3. Incidentes Detectados (Showstoppers)

### INCIDENTE 1: Nuevo HTTP 500 por llamada a método inexistente
- **Ruta Afectada:** `GET /paciente/solicitar`
- **Servicio:** `SolicitudService::getCatalogosParaSolicitud()`
- **Causa Raíz:** En la línea 275 de `SolicitudService.php` se ejecuta `$db = \Core\Database::getInstance()->getConnection();`. Dado que `getInstance()` ya retorna directamente el objeto `PDO`, PHP lanza un error fatal: `Call to undefined method PDO::getConnection()`.
- **Impacto:** El paciente sigue sin poder visualizar el formulario de solicitud. El bloqueo E2E persiste.

---

## 4. Detalle de Casos de Prueba (E2E)

| ID | Descripción | Estado | Observación |
|----|-------------|--------|-------------|
| TC-001 | Acceder al formulario de solicitud | 🔴 FALLÓ | Retorna HTTP 500 Error Fatal por método indefinido en PDO. |
| TC-002 | Crear solicitud válida (POST) | 🔴 BLOQUEADO | No se puede generar/validar CSRF. |
| TC-003 | Verificar estado inicial (Pendiente) | 🔴 BLOQUEADO | Dependiente de TC-002. |
| TC-004 | Dashboard (Aparece solicitud) | 🔴 BLOQUEADO | Dependiente de TC-002. |
| TC-005 | Negative Path | 🔴 BLOQUEADO | Dependiente de TC-002. |
| TC-006 | Smoke Test | 🟢 PASÓ | Sin regresiones críticas de J1.1. |

---

## 5. Dictamen del QA Functional Master
El HOTFIX_WRJ12001 falló en la certificación. 
El Micro Sprint J1.2 **SE RECHAZA**.

El equipo de desarrollo no validó el funcionamiento básico del código tras aplicar la corrección. Se requiere eliminar la invocación `->getConnection()` de la línea 275 del servicio y volver a someter el código a QA.
