# VitaHome MVP — Lista de Verificación de Release (RELEASE_CHECKLIST.md)

> **Documento de Control de Calidad**
> Creado por: QA VitaHome (Nivel 3)
> Fecha: 2026-06-18
> Versión: 1.0
> Fase: 1 — Autenticación y Seguridad
> Estado: ❌ NO APROBADO PARA RELEASE

---

## Resumen Ejecutivo

| Criterio | Estado | Observaciones |
|----------|--------|---------------|
| Errores Críticos Abiertos | 🔴 2 abiertos | No se puede aprobar |
| Errores Altos Abiertos | 🔴 7 abiertos | No se puede aprobar |
| Pruebas E2E Ejecutadas | 🔴 0% | BD no instalada |
| Pruebas Funcionales Pasadas | 🔴 0% | BD no instalada |
| **Decisión** | ❌ **NO APROBADO** | Requiere correcciones y ejecución de pruebas |

---

## Pre-requisitos de Release

### Infraestructura

| # | Requisito | Estado | Responsable | Bloqueante |
|---|-----------|--------|-------------|------------|
| 1 | Base de datos `vitahome_db` creada en MySQL | ❌ Pendiente | DBA / Backend | Sí |
| 2 | Schema.sql ejecutado (35 tablas) | ❌ Pendiente | DBA | Sí |
| 3 | Seeds.sql ejecutado (168 registros) | ❌ Pendiente | DBA | Sí |
| 4 | Test_seeds.sql ejecutado (4 usuarios prueba) | ❌ Pendiente | DBA | Sí |
| 5 | Directorio storage/ creado con subdirectorios | ❌ Pendiente | Backend | Sí |
| 6 | Directorio storage/rate_limits/ con permisos escritura | ❌ Pendiente | Backend | Sí |
| 7 | Directorio storage/logs/ con permisos escritura | ❌ Pendiente | Backend | No |
| 8 | mod_rewrite habilitado en Apache | ⚠️ Verificar | DevOps | Sí |
| 9 | mod_headers habilitado en Apache | ⚠️ Verificar | DevOps | No |
| 10 | PHP 8.0+ con extensiones: pdo, pdo_mysql, mbstring, json | ⚠️ Verificar | DevOps | Sí |

### Configuración de Seguridad

| # | Requisito | Estado | Archivo | Bloqueante |
|---|-----------|--------|---------|------------|
| 11 | `debug = false` | ❌ Actualmente `true` | config/app.php | Sí — BUG-002 |
| 12 | `cookie_secure = true` (si HTTPS) | ❌ Actualmente `false` | config/app.php | Sí — BUG-002 |
| 13 | Credenciales BD cambiadas (no root sin password) | ❌ Pendiente | config/database.php | Sí |
| 14 | `app.url` apunta a URL correcta | ⚠️ Actualmente localhost | config/app.php | Sí |

### Código

| # | Requisito | Estado | Observaciones | Bloqueante |
|---|-----------|--------|---------------|------------|
| 15 | AuthController funcional | ⚠️ Escrito, sin probar E2E | Requiere BD | Sí |
| 16 | AuthService funcional | ⚠️ Escrito, sin probar E2E | Requiere BD | Sí |
| 17 | Modelos (Usuario, Paciente, BaseModel) funcionales | ⚠️ Escritos, sin probar | Requiere BD | Sí |
| 18 | Middleware (Auth, Guest, Role) funcionales | ⚠️ Escritos, sin probar | Requiere BD | Sí |
| 19 | Vista Login renderiza correctamente | ⚠️ Sin verificar runtime | Requiere servidor | Sí |
| 20 | Vista Registro renderiza correctamente | ⚠️ Sin verificar runtime | Requiere servidor | Sí |
| 21 | Config/routes.php con 6 rutas auth | ✅ Código verificado | Code review | No |
| 22 | CSRF implementation funcional | ⚠️ Código verificado, sin probar runtime | Requiere servidor | Sí |

### Errores que DEBEN corregirse antes de release

| # | BUG | Severidad | Estado | Bloqueante |
|---|-----|-----------|--------|------------|
| 23 | BUG-001: Verificación email revela existencia de cuentas | 🔴 Crítica | Abierto | Sí |
| 24 | BUG-002: debug=true y cookie_secure=false | 🔴 Crítica | Abierto | Sí |
| 25 | BUG-003: Config login_max_attempts ignorada | 🟠 Alta | Abierto | Sí |
| 26 | BUG-004: No CSRF en logout | 🟠 Alta | Abierto | Sí |
| 27 | BUG-005: AuthMiddleware no revalida en BD | 🟠 Alta | Abierto | Recomendado |
| 28 | BUG-006: View::eJs() usa addslashes() | 🟠 Alta | Abierto | Sí |
| 29 | BUG-007: Middleware de roles no existen | 🟠 Alta | Abierto | Sí (para Fase 2) |
| 30 | BUG-008: Doble-encoding Request+View | 🟠 Alta | Abierto | Sí |
| 31 | BUG-009: Logout links usan GET | 🟠 Alta | Abierto | Sí |

### Errores RECOMENDADOS de corregir

| # | BUG | Severidad | Estado | Bloqueante |
|---|-----|-----------|--------|------------|
| 32 | BUG-010: Rate limiting solo por IP | 🟡 Media | Abierto | No |
| 33 | BUG-011: CSRF no se rota por request | 🟡 Media | Abierto | No |
| 34 | BUG-012: No CSP header | 🟡 Media | Abierto | No |
| 35 | BUG-013: $userEmail no pasa a navbar | 🟡 Media | Abierto | No |
| 36 | BUG-014: BCrypt 72-byte truncation | 🟡 Media | Abierto | No |
| 37 | BUG-015: Validación rules desconocidas pasan | 🟡 Media | Abierto | No |
| 38 | BUG-016: LIKE wildcards no escapados | 🟡 Media | Abierto | No |

### Pruebas QA

| # | Requisito | Estado | Observaciones |
|---|-----------|--------|---------------|
| 39 | Login E2E con 4 roles probado | ❌ BLOQUEADO | BD no instalada |
| 40 | Registro E2E probado | ❌ BLOQUEADO | BD no instalada |
| 41 | Rate limiting probado | ❌ BLOQUEADO | BD + storage/rate_limits/ |
| 42 | CSRF protection probada runtime | ❌ BLOQUEADO | BD no instalada |
| 43 | Session management probado | ❌ BLOQUEADO | BD no instalada |
| 44 | Redirects por rol probados | ❌ BLOQUEADO | BD no instalada |
| 45 | Validaciones de formulario probadas | ❌ BLOQUEADO | BD no instalada |
| 46 | Seguridad probada (.htaccess, headers) | ❌ BLOQUEADO | Servidor no verificado |
| 47 | Responsive probado | ❌ BLOQUEADO | Servidor no verificado |
| 48 | Accesibilidad básica probada | ❌ BLOQUEADO | Servidor no verificado |

---

## Criterios de Aprobación de Fase 1

Para que la Fase 1 sea certificada como COMPLETADA por QA:

1. ✅ Backend aprobado (código escrito — verificado por code review)
2. ✅ Frontend aprobado (código escrito — verificado por code review)
3. ❌ BD instalada y funcional
4. ❌ Login funcional E2E (Entregable 1.14)
5. ❌ Registro funcional E2E (Entregable 1.15)
6. ❌ 0 errores Críticos abiertos (actualmente: 2)
7. ❌ 0 errores Altos abiertos sin plan de mitigación (actualmente: 7)
8. ❌ 100% casos de prueba ejecutados (actualmente: 0%)
9. ❌ QA certifica pruebas exitosas
10. ❌ PMO actualiza PROJECT_STATUS.md

**Estado actual: 2 de 10 criterios cumplidos (20%)**

---

## Acciones Bloqueantes (Orden de Prioridad)

1. **URGENTE**: Instalar BD en MySQL (schema + seeds + test_seeds) — Responsable: DBA/Backend
2. **URGENTE**: Crear directorio storage/ con subdirectorios — Responsable: Backend
3. **CRÍTICO**: Corregir BUG-002 (debug=true, cookie_secure=false) — Responsable: Backend
4. **CRÍTICO**: Corregir BUG-001 (email verification info leak) — Responsable: Backend
5. **ALTO**: Corregir BUG-009 (logout links GET→POST) — Responsable: Frontend
6. **ALTO**: Corregir BUG-008 (doble encoding) — Responsable: Backend
7. **ALTO**: Corregir BUG-006 (eJs addslashes) — Responsable: Backend
8. **ALTO**: Corregir BUG-004 (CSRF en logout) — Responsable: Backend
9. **ALTO**: Corregir BUG-003 (config values ignoradas) — Responsable: Backend
10. **ALTO**: Crear middleware de roles concretos (BUG-007) — Responsable: Backend

---

## Comunicación al PMO

> **INFORME DE QA AL PMO:**
>
> El Módulo 1 (Autenticación y Seguridad) **NO puede ser marcado como COMPLETADO** en este momento.
>
> **Razones:**
> 1. La base de datos no está instalada — bloqueando el 100% de las pruebas E2E
> 2. Existen 2 errores de severidad Crítica abiertos
> 3. Existen 7 errores de severidad Alta abiertos
> 4. 0% de los 99 casos de prueba han sido ejecutados
>
> **Acción requerida:** Instalar la BD inmediatamente y corregir los errores críticos y altos antes de solicitar nueva certificación QA.
>
> Firmado: QA VitaHome — 2026-06-18

---

## Historial de Revisiones

| Versión | Fecha | Cambio | Autor |
|---------|-------|--------|-------|
| 1.0 | 2026-06-18 | Creación inicial — Revisión de código completada | QA VitaHome |

---

> **Última actualización:** 2026-06-18 08:15 COT
> **Próxima revisión:** Cuando se instale la BD y se corrijan errores críticos
