# 📋 Certificación Funcional — Epic 06 (Slice 6.2)

**Módulo:** Gestión de Usuarios (Centro de Control Administrativo)  
**Fecha de Certificación:** 2026-06-25  
**Auditor:** QA VitaHome  

---

## 1. Alcance de la Certificación
Se evaluó el Vertical Slice 6.2, correspondiente a la **Gestión de Usuarios** por parte del SuperAdministrador. Las pruebas incluyeron validación de arquitectura, seguridad (middlewares, anti-SQL injection), bloqueos paramétricos de negocio (DA-02, protección contra auto-bloqueo/reset), restablecimiento criptográfico de contraseña, auditoría y experiencia de usuario en Drawer de Solo Lectura.

## 2. Dictamen Oficial

🔴 **RECHAZADO (Requiere Hotfix - Errores Críticos en Vista)**

El componente Backend (Reglas de negocio, consultas SQL, Middlewares y Auditoría) está operando correctamente bajo el capó. Sin embargo, la **Capa de Presentación (Vista del Drawer)** contiene dos defectos críticos que inutilizan por completo el componente.

## 3. Resumen de Hallazgos y Defectos

1. **[BUG-037] CSRF Vacío e Inoperabilidad:** La vista `show.php` utiliza equivocadamente `Session::get('csrf_token')` en lugar de `Csrf::getToken()`. Al estar vacío el valor en el DOM, el `CsrfMiddleware` bloquea silenciosamente todos los formularios POST, abortando las acciones de "Activar/Desactivar" y "Restablecer Contraseña".
2. **[BUG-038] Ausencia de Renderizado de Mensajes Flash:** La vista utiliza `Session::has('flash_error')`, pero el prefijo interno del framework es `_flash_`. Esto provoca que ningún mensaje del sistema sea visible. Como consecuencia, **si el Reset de Password tuviese éxito, el administrador jamás podría ver la nueva contraseña temporal**, resultando en un soft-lock permanente para la cuenta afectada.

## 4. Áreas con Comportamiento Exitoso
- **Protección Backend:** La API está debidamente protegida. Cualquier rol distinto a `admin` (incluyendo Guests) recibe un bloqueo 403 Forbidden o redirección al portal de Login.
- **Consultas Seguras:** Todas las extracciones a BD utilizan `PDO::prepare`, evadiendo vectores de inyección SQL (SQLi).
- **Control de Permisos de Datos:** La vista Drawer es correctamente de solo lectura, sin exponer mecanismos HTML vulnerables para forzar actualización de perfil ajeno.

## 5. Próximos Pasos Recomendados
El equipo de desarrollo debe abordar prioritariamente los **BUGS 037 y 038**. La corrección es unívoca en el archivo `views/admin/usuarios/show.php`. Una vez aplicados los ajustes a la vista, se autorizará un Retest Rápido Dirigido.
