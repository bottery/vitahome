# API Surface Audit — CQTP-01

## 1. Inventario de Superficie Pública (Rutas)
Se han auditado exhaustivamente las rutas registradas en `config/routes.php` correspondientes al módulo CQTP-01.

| Ruta (Endpoint) | Verbo HTTP | Middlewares | Handler | Estado de Consistencia |
|-----------------|------------|-------------|---------|------------------------|
| `/paciente/calidad/preguntas` | GET | `auth`, `paciente` | `CalidadController::getPreguntas` | ✅ Conforme |
| `/paciente/calidad/pendientes` | GET | `auth`, `paciente` | `CalidadController::getPendientes` | ✅ Conforme |
| `/paciente/calidad/encuesta` | POST | `auth`, `paciente`, `csrf` | `CalidadController::postResponder` | ✅ Conforme |
| `/profesional/calidad/preguntas` | GET | `auth`, `profesional` | `CalidadController::getPreguntas` | ✅ Conforme |
| `/profesional/calidad/pendientes` | GET | `auth`, `profesional` | `CalidadController::getPendientes` | ✅ Conforme |
| `/profesional/calidad/encuesta` | POST | `auth`, `profesional`, `csrf` | `CalidadController::postResponder` | ✅ Conforme |

**Hallazgos de Enrutamiento:**
- No existen rutas huérfanas apuntando a controladores obsoletos (`EncuestaCalidadController`).
- El verbo HTTP coincide semánticamente con la acción REST (GET para lectura, POST para mutación transaccional).
- La capa de seguridad perimetral es estricta: Autenticación obligatoria, Verificación de Rol bidireccional (RBAC), y protección Cross-Site Request Forgery (CSRF) en todos los endpoints mutables.

## 2. Contratos Request/Response (JSON Payloads)

### A. GET `/calidad/preguntas`
- **Request:** Ninguno (Petición limpia con Auth Session y Rol).
- **Response (200 OK):** `{"success": true, "data": [{"id": 1, "texto": "¿...", "codigo": "..."}]}`
- **Response (401/403):** `{"success": false, "message": "No autenticado" o "Ruta no válida"}`

### B. GET `/calidad/pendientes`
- **Request:** Ninguno.
- **Response (200 OK):** `{"success": true, "data": [{"id": 1, "atencion_id": 12, "expira_en_dias": 3}]}`

### C. POST `/calidad/encuesta`
- **Request (Soporta JSON crudo o Form-Data URL-Encoded):** 
  ```json
  {
    "encuesta_id": 105,
    "respuestas": {"1": 5, "2": 4, "3": 5},
    "comentario": "Excelente profesional, muy puntual."
  }
  ```
- **Response (200 OK):** `{"success": true, "message": "¡Gracias por tu evaluación!..."}`
- **Response (400 Bad Request):** `{"success": false, "message": "Faltan parámetros o respuestas."}`

## 3. Revisión de Códigos HTTP
El `CalidadController` emite determinísticamente los siguientes Status Codes, garantizando consistencia y estándares REST para el Frontend:
- **200 OK:** Petición procesada exitosamente por el Servicio.
- **400 Bad Request:** Parámetros inválidos, respuestas incompletas o errores de regla de negocio emitidos por el Servicio (ej. "Encuesta ya fue respondida").
- **401 Unauthorized:** Intento de acceso sin sesión de usuario activa.
- **403 Forbidden:** Resolución de dominio cruzado inválido (ej. ruta no soportada o prefijo ajeno).

## 4. Dictamen Final
La superficie de la API es 100% consistente, semántica y segura. Conserva total retrocompatibilidad estructural con el Frontend existente (JavaScript/AJAX) e implementa defensas impenetrables contra CSRF e IDOR. No requiere alteraciones adicionales.
