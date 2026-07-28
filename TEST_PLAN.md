# VitaHome MVP — Plan de Pruebas (TEST\_PLAN.md)

> **Documento de Control de Calidad**
> Creado por: QA VitaHome (Nivel 3)
> Fecha: 2026-06-18
> Versión: 1.0
> Estado: Activo

---

## 1. Información General

| Campo                  | Valor                                                                                                                                      |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------------------------ |
| **Proyecto**           | VitaHome MVP 1.0                                                                                                                           |
| **Tipo de pruebas**    | Funcionales, Integración, E2E, Navegación, Roles, Seguridad, Validaciones, Formularios, Base de Datos, Accesibilidad Básica, Responsive Básico |
| **Responsable QA**     | QA VitaHome                                                                                                                                |
| **Alcance actual**     | Fase 0 (Fundamentos Técnicos) + Fase 1 (Autenticación y Seguridad)                                                                        |
| **Stack bajo prueba**  | PHP 8+ (MVC vanilla), MySQL 8+, CSS vanilla (BEM), HTML5                                                                                  |
| **Entorno objetivo**   | XAMPP local (Apache + MySQL + PHP)                                                                                                         |
| **URL base**           | `http://localhost/VitaHome/public/`                                                                                                        |
| **Navegadores objetivo** | Chrome 120+, Firefox 120+, Edge 120+, Safari 17+                                                                                         |
| **Dispositivos**       | Desktop (1920×1080, 1366×768), Tablet (768×1024), Mobile (375×667, 390×844)                                                                |

---

## 2. Objetivo General

Validar que los módulos construidos de VitaHome MVP (Fase 0 y Fase 1) cumplen con los criterios de aceptación definidos, funcionan correctamente en todos los escenarios contemplados, y no presentan errores críticos ni de seguridad que impidan su paso a las fases siguientes.

Este plan de pruebas establece el marco de trabajo, la estrategia, los criterios y los entregables que guiarán toda la actividad de aseguramiento de calidad durante las fases iniciales del proyecto.

---

## 3. Alcance de Pruebas

### 3.1 En Alcance (IN SCOPE)

#### Fase 0 — Fundamentos Técnicos

| Categoría             | Componentes                                                                                      | Archivos |
| --------------------- | ------------------------------------------------------------------------------------------------ | -------- |
| **Core MVC**          | App, Router, Controller, Model, View, Request, Response, Session, CSRF, Database, Autoloader     | 11       |
| **Configuración**     | app.php, database.php, mail.php, roles.php, routes.php                                           | 5        |
| **Front Controller**  | public/index.php                                                                                 | 1        |
| **URL Rewriting**     | public/.htaccess                                                                                 | 1        |
| **Seguridad raíz**    | .htaccess                                                                                        | 1        |
| **Design System CSS** | variables.css, reset.css, layout.css, components.css, forms.css, utilities.css, responsive.css   | 7        |
| **Layouts**           | auth.php, main.php                                                                               | 2        |
| **Componentes UI**    | alert, breadcrumb, navbar, sidebar, footer                                                       | 5        |
| **Schema SQL**        | 35 tablas definidas                                                                              | 1        |
| **Seeds SQL**         | 168 registros iniciales                                                                          | 1        |
| **Test Seeds SQL**    | Datos de prueba para QA                                                                          | 1        |

**Total Fase 0:** 36 archivos

#### Fase 1 — Autenticación y Seguridad

| Categoría        | Componentes                                               | Archivos |
| ---------------- | --------------------------------------------------------- | -------- |
| **Modelos**      | BaseModel, Usuario, Paciente                              | 3        |
| **Servicio**     | AuthService (login, rate limiting, sesión)                 | 1        |
| **Middleware**   | AuthMiddleware, GuestMiddleware, RoleMiddleware            | 3        |
| **Helpers**      | SessionHelper, ValidationHelper                           | 2        |
| **Controlador**  | AuthController (5 acciones)                               | 1        |
| **Vistas**       | login.php, register.php                                   | 2        |
| **Rutas**        | 6 rutas registradas (1 test + 5 auth)                     | —        |
| **Seguridad**    | CSRF, BCrypt, sesión segura, rate limiting                 | —        |

**Total Fase 1:** 12 archivos

---

### 3.2 Fuera de Alcance (OUT OF SCOPE)

| Elemento                                  | Razón                              | Fase esperada |
| ----------------------------------------- | ---------------------------------- | ------------- |
| Módulos 2–13                              | No construidos                     | Fases 2–13    |
| Pruebas de carga / rendimiento            | Fuera de alcance MVP               | Post-MVP      |
| Pentesting profesional                    | Fuera de alcance MVP               | Post-MVP      |
| Pruebas de infraestructura                | No aplica para entorno local       | Producción    |
| PWA (manifest.json, service-worker.js)    | No construido                      | Fase futura   |
| Verificación de email                     | Diferido                           | Fase 11       |
| Recuperación de contraseña                | Diferido                           | Fase 11       |
| JavaScript interactivo                    | No construido                      | Fase 2+       |
| Módulos JS base                           | Diferido                           | Fase 2+       |
| Directorio `storage/`                     | Diferido                           | Fase 3+       |

---

## 4. Tipos de Pruebas

| #  | Tipo                    | Descripción                                                                                         | Aplicabilidad Actual                              |
| -- | ----------------------- | --------------------------------------------------------------------------------------------------- | ------------------------------------------------- |
| 1  | **Funcionales**         | Validar que cada función produce el resultado esperado con entradas válidas e inválidas              | ✅ Aplicable                                      |
| 2  | **Integración**         | Verificar que los componentes interactúan correctamente (Controller → Service → Model → DB)         | ⚠️ Parcial (requiere BD)                          |
| 3  | **End-to-End (E2E)**    | Flujo completo desde la UI hasta la Base de Datos y de vuelta                                       | ❌ Bloqueado (requiere BD instalada)               |
| 4  | **Navegación**          | Verificar rutas, redirects, errores 404, errores 405                                                | ✅ Aplicable (parcial)                             |
| 5  | **Roles**               | Validar control de acceso por rol (paciente, profesional, coordinador, admin)                        | ⚠️ Parcial (middleware de roles concretos no existe aún) |
| 6  | **Seguridad**           | CSRF, prevención XSS, prevención SQL injection, seguridad de sesión                                 | ✅ Aplicable                                      |
| 7  | **Validaciones**        | Reglas de validación en formularios (backend)                                                       | ✅ Aplicable                                      |
| 8  | **Formularios**         | Campos, tipos, atributos HTML, repoblación de datos, mensajes de error                              | ✅ Aplicable                                      |
| 9  | **Base de Datos**       | Schema, constraints, foreign keys, indexes, seeds                                                   | ⚠️ Parcial (requiere BD instalada)                |
| 10 | **Accesibilidad Básica**| ARIA labels, roles, skip links, contraste de colores, navegación por teclado                        | ✅ Aplicable                                      |
| 11 | **Responsive Básico**   | Breakpoints, navegación móvil, layouts adaptivos                                                    | ✅ Aplicable                                      |

---

## 5. Entorno de Pruebas

### 5.1 Pre-requisitos del Entorno

| #  | Requisito                                              | Estado        | Bloqueante                    |
| -- | ------------------------------------------------------ | ------------- | ----------------------------- |
| 1  | XAMPP instalado y ejecutando (Apache + MySQL)           | ⚠️ Verificar  | Sí                            |
| 2  | PHP 8.0+ configurado correctamente                     | ⚠️ Verificar  | Sí                            |
| 3  | MySQL 8.0+ corriendo en puerto 3306                    | ⚠️ Verificar  | Sí                            |
| 4  | Base de datos `vitahome_db` creada                     | ❌ Pendiente   | **Sí — BLOQUEANTE CRÍTICO**   |
| 5  | `schema.sql` ejecutado exitosamente                    | ❌ Pendiente   | Sí                            |
| 6  | `seeds.sql` ejecutado exitosamente                     | ❌ Pendiente   | Sí                            |
| 7  | `test_seeds.sql` ejecutado exitosamente                | ❌ Pendiente   | Sí                            |
| 8  | `mod_rewrite` habilitado en Apache                     | ⚠️ Verificar  | Sí                            |
| 9  | `mod_headers` habilitado en Apache                     | ⚠️ Verificar  | No (graceful degradation)     |
| 10 | Directorio `storage/rate_limits/` creado con permisos  | ❌ Pendiente   | Sí (para rate limiting)       |
| 11 | Directorio `storage/logs/` creado con permisos         | ❌ Pendiente   | No (graceful degradation)     |

> [!CAUTION]
> **BLOQUEANTE CRÍTICO:** La base de datos `vitahome_db` no ha sido creada ni poblada. Esto bloquea TODAS las pruebas E2E, pruebas de integración completas, y pruebas de base de datos. Se debe escalar al PMO inmediatamente.

---

### 5.2 Usuarios de Prueba

Usuarios definidos en `test_seeds.sql` para la ejecución de pruebas:

| ID | Rol                | Email                        | Contraseña        | documento\_tipo | documento\_numero | activo | email\_verificado |
| -- | ------------------ | ---------------------------- | ----------------- | --------------- | ----------------- | ------ | ----------------- |
| 1  | Admin (4)          | admin@vitahome.com           | VitaHome2026!     | CC              | ADMIN001          | 1      | 1                 |
| 2  | Paciente (1)       | paciente@vitahome.com        | Paciente2026!     | CC              | 1001234567        | 1      | 1                 |
| 3  | Profesional (2)    | profesional@vitahome.com     | Profesional2026!  | CC              | 1087654321        | 1      | 1                 |
| 4  | Coordinador (3)    | coordinador@vitahome.com     | Coordinador2026!  | CC              | 1051234567        | 1      | 1                 |

> [!NOTE]
> Las contraseñas listadas son las contraseñas en texto plano. En la base de datos se almacenan hasheadas con BCrypt. Los usuarios de prueba solo deben existir en el entorno de QA, nunca en producción.

---

## 6. Criterios de Entrada

Para iniciar la ejecución formal de pruebas, **todos** los siguientes criterios deben cumplirse:

| #  | Criterio                                                               | Estado       |
| -- | ---------------------------------------------------------------------- | ------------ |
| 1  | Código fuente entregado y aprobado por el Director del Proyecto        | ✅ Cumplido  |
| 2  | Documentación de referencia disponible (`PROJECT_STATUS.md`)           | ✅ Cumplido  |
| 3  | Entorno de pruebas configurado (XAMPP + Apache + MySQL + PHP)          | ⚠️ Parcial   |
| 4  | Base de datos instalada con schema + seeds + test\_seeds               | ❌ Pendiente |
| 5  | Todos los pre-requisitos del entorno verificados (sección 5.1)         | ❌ Pendiente |
| 6  | Directorio `storage/` creado con subdirectorios y permisos adecuados   | ❌ Pendiente |

> [!WARNING]
> **Estado actual:** Los criterios de entrada NO se cumplen en su totalidad. Las pruebas de código estático (Code Review) pueden ejecutarse, pero las pruebas E2E están bloqueadas hasta que se cumplan los criterios 3–6.

---

## 7. Criterios de Salida

Para considerar la fase de pruebas como **completada exitosamente**, se deben cumplir:

| #  | Criterio                                                                          | Obligatorio |
| -- | --------------------------------------------------------------------------------- | ----------- |
| 1  | **0 errores de severidad Crítica** abiertos                                       | ✅ Sí       |
| 2  | **0 errores de severidad Alta** abiertos (o con plan de mitigación aprobado)      | ✅ Sí       |
| 3  | **100% de casos de prueba** ejecutados (ninguno en estado BLOQUEADO)              | ✅ Sí       |
| 4  | Reporte de errores (`BUG_REPORT.md`) actualizado y completo                      | ✅ Sí       |
| 5  | Release Checklist (`RELEASE_CHECKLIST.md`) completado y firmado                   | ✅ Sí       |
| 6  | Certificación escrita del QA Engineer                                             | ✅ Sí       |
| 7  | Errores de severidad Media con plan de resolución documentado                     | ⚠️ Deseable |
| 8  | Errores de severidad Baja registrados en backlog                                  | ⚠️ Deseable |

---

## 8. Criterios de Aceptación por Entregable

### 8.1 — Entregable 1.14: Login Funcional E2E

| #    | Criterio de Aceptación                                                         | Prioridad |
| ---- | ------------------------------------------------------------------------------ | --------- |
| 1.14.1 | Usuario puede acceder a la página de login vía URL directa                   | Crítica   |
| 1.14.2 | Usuario puede iniciar sesión con credenciales válidas (email + contraseña)    | Crítica   |
| 1.14.3 | Sesión se crea correctamente con los datos del usuario (id, rol, nombre)     | Crítica   |
| 1.14.4 | Usuario es redirigido al dashboard correspondiente a su rol tras login       | Alta      |
| 1.14.5 | Credenciales inválidas muestran mensaje de error genérico (no revela info)   | Crítica   |
| 1.14.6 | Rate limiting funciona correctamente (5 intentos → 15 min bloqueo)           | Alta      |
| 1.14.7 | Token CSRF se valida en cada solicitud POST                                  | Crítica   |
| 1.14.8 | Sesión incluye fingerprint de seguridad (IP + User-Agent)                    | Alta      |

### 8.2 — Entregable 1.15: Registro Funcional E2E

| #    | Criterio de Aceptación                                                         | Prioridad |
| ---- | ------------------------------------------------------------------------------ | --------- |
| 1.15.1 | Usuario puede acceder a la página de registro vía URL directa                | Crítica   |
| 1.15.2 | Formulario valida todos los campos obligatorios antes de enviar              | Crítica   |
| 1.15.3 | Email debe ser único en el sistema (validación de duplicado)                 | Crítica   |
| 1.15.4 | Número de documento debe ser único en el sistema                             | Crítica   |
| 1.15.5 | Contraseña cumple requisitos de complejidad (mín 8 chars, 1 mayúscula, 1 minúscula, 1 dígito) | Alta |
| 1.15.6 | Confirmación de contraseña debe coincidir con la contraseña                  | Alta      |
| 1.15.7 | Usuario se crea con rol Paciente (1), activo=1, email\_verificado=0          | Crítica   |
| 1.15.8 | Registro en tabla `pacientes` se crea en la misma transacción                | Crítica   |
| 1.15.9 | Redirect a login con mensaje de verificación de email pendiente              | Alta      |
| 1.15.10 | Token CSRF se valida en la solicitud POST del formulario                    | Crítica   |

---

## 9. Riesgos del Plan de Pruebas

| #        | Riesgo                                                           | Impacto       | Probabilidad | Mitigación                                           |
| -------- | ---------------------------------------------------------------- | ------------- | ------------ | ---------------------------------------------------- |
| R-QA-01  | BD no instalada — bloquea TODAS las pruebas E2E                  | 🔴 Crítico    | 🔴 Alta (actualmente activo) | Escalar al PMO inmediatamente                        |
| R-QA-02  | `storage/` no existe — rate limiting y logs fallarán             | 🟠 Alto       | 🔴 Alta      | Crear directorio antes de iniciar pruebas            |
| R-QA-03  | No hay JS — funcionalidades frontend incompletas                 | 🟡 Medio      | 🔴 Alta (confirmado) | Documentar como limitación conocida                  |
| R-QA-04  | Middleware de roles concretos no existen                          | 🟡 Medio      | 🔴 Alta (confirmado) | Probar solo los middleware base existentes            |
| R-QA-05  | Dashboard routes no existen — redirect post-login fallará        | 🟠 Alto       | 🔴 Alta (confirmado) | Documentar como dependencia de Fase 2                |
| R-QA-06  | Favicon e íconos referenciados no existen                        | 🟢 Bajo       | 🔴 Alta (confirmado) | Reportar como bug cosmético (severidad Baja)         |

### Matriz de Riesgos — Resumen Visual

```
                    PROBABILIDAD
                    Baja    Media    Alta
    ┌──────────┬─────────┬─────────┬─────────┐
    │ Crítico  │         │         │ R-QA-01 │
I   ├──────────┼─────────┼─────────┼─────────┤
M   │ Alto     │         │         │ R-QA-02 │
P   │          │         │         │ R-QA-05 │
A   ├──────────┼─────────┼─────────┼─────────┤
C   │ Medio    │         │         │ R-QA-03 │
T   │          │         │         │ R-QA-04 │
O   ├──────────┼─────────┼─────────┼─────────┤
    │ Bajo     │         │         │ R-QA-06 │
    └──────────┴─────────┴─────────┴─────────┘
```

> [!IMPORTANT]
> **R-QA-01 es el riesgo más crítico** y actualmente está activo. Hasta que la base de datos no sea creada y poblada, más del 60% de los casos de prueba permanecerán en estado BLOQUEADO.

---

## 10. Estrategia de Ejecución

La ejecución de pruebas se organiza en **5 fases secuenciales**, con dependencias explícitas entre ellas:

### Fase A — Revisión de Código (Code Review) ✅ COMPLETADA

> **Tipo:** Análisis estático del código fuente sin ejecución.
> **Pre-requisito:** Código fuente disponible.
> **Estado:** ✅ Completada

| #   | Actividad                                  | Estado       |
| --- | ------------------------------------------ | ------------ |
| A.1 | Revisión de arquitectura MVC               | ✅ Completada |
| A.2 | Revisión de validaciones (backend)         | ✅ Completada |
| A.3 | Revisión de seguridad (CSRF, XSS, SQLi)   | ✅ Completada |
| A.4 | Revisión de consultas SQL (prepared stmts) | ✅ Completada |
| A.5 | Revisión de manejo de errores              | ✅ Completada |
| A.6 | Revisión de componentes UI (HTML/CSS)      | ✅ Completada |

---

### Fase B — Pruebas de Schema SQL ⚠️ REQUIERE BD

> **Tipo:** Verificación de estructura de base de datos.
> **Pre-requisito:** MySQL corriendo + `vitahome_db` creada.
> **Estado:** ❌ Bloqueada por R-QA-01

| #   | Actividad                                                    | Estado       |
| --- | ------------------------------------------------------------ | ------------ |
| B.1 | Ejecutar `schema.sql` y verificar creación de 35 tablas      | ❌ Bloqueado |
| B.2 | Verificar constraints (NOT NULL, UNIQUE, CHECK, DEFAULT)     | ❌ Bloqueado |
| B.3 | Verificar foreign keys y relaciones entre tablas             | ❌ Bloqueado |
| B.4 | Verificar indexes y performance considerations               | ❌ Bloqueado |
| B.5 | Ejecutar `seeds.sql` y verificar 168 registros iniciales     | ❌ Bloqueado |
| B.6 | Ejecutar `test_seeds.sql` y verificar usuarios de prueba     | ❌ Bloqueado |

---

### Fase C — Pruebas Funcionales E2E ❌ REQUIERE BD

> **Tipo:** Pruebas funcionales completas de extremo a extremo.
> **Pre-requisito:** Fases A + B completadas exitosamente.
> **Estado:** ❌ Bloqueada por R-QA-01

| #   | Actividad                                                    | Estado       |
| --- | ------------------------------------------------------------ | ------------ |
| C.1 | Login con cada rol (Admin, Paciente, Profesional, Coordinador) | ❌ Bloqueado |
| C.2 | Login con credenciales inválidas (email incorrecto, contraseña incorrecta) | ❌ Bloqueado |
| C.3 | Rate limiting (5 intentos fallidos → bloqueo 15 minutos)     | ❌ Bloqueado |
| C.4 | Registro de nuevo paciente con datos válidos                 | ❌ Bloqueado |
| C.5 | Registro con datos inválidos (validaciones de formulario)    | ❌ Bloqueado |
| C.6 | Protección CSRF en formularios POST                          | ❌ Bloqueado |
| C.7 | Gestión de sesión (crear, verificar, destruir)               | ❌ Bloqueado |
| C.8 | Logout y destrucción de sesión                               | ❌ Bloqueado |

---

### Fase D — Pruebas de Navegación ⚠️ PARCIAL

> **Tipo:** Verificación de rutas y control de acceso.
> **Pre-requisito:** Apache corriendo con mod\_rewrite.
> **Estado:** ⚠️ Parcialmente ejecutable

| #   | Actividad                                                    | Estado             |
| --- | ------------------------------------------------------------ | ------------------ |
| D.1 | Acceso a rutas válidas (/, /login, /register)                | ⚠️ Parcial         |
| D.2 | Acceso a rutas inválidas → error 404                         | ⚠️ Parcial         |
| D.3 | Método HTTP incorrecto → error 405                           | ⚠️ Parcial         |
| D.4 | Redirects de AuthMiddleware (usuario no autenticado)         | ❌ Bloqueado (BD)  |
| D.5 | Redirects de GuestMiddleware (usuario ya autenticado)        | ❌ Bloqueado (BD)  |

---

### Fase E — Pruebas de UI/UX ✅ POSIBLE

> **Tipo:** Verificación visual, responsive y accesibilidad.
> **Pre-requisito:** Servidor web sirviendo archivos estáticos.
> **Estado:** ✅ Ejecutable (no depende de BD)

| #   | Actividad                                                    | Estado       |
| --- | ------------------------------------------------------------ | ------------ |
| E.1 | Renderizado correcto de formularios (login, registro)        | ✅ Posible   |
| E.2 | Responsive design en breakpoints definidos                   | ✅ Posible   |
| E.3 | Accesibilidad básica (ARIA, labels, roles, contraste)        | ✅ Posible   |
| E.4 | Componentes UI (navbar, sidebar, footer, alerts, breadcrumb) | ✅ Posible   |
| E.5 | Design System CSS (variables, reset, layout)                 | ✅ Posible   |

---

## 11. Entregables QA

| #  | Documento                | Archivo                  | Descripción                                        | Estado      |
| -- | ------------------------ | ------------------------ | -------------------------------------------------- | ----------- |
| 1  | **Plan de Pruebas**      | `TEST_PLAN.md`           | Este documento — estrategia, alcance y criterios   | ✅ Creado   |
| 2  | **Casos de Prueba**      | `TEST_CASES.md`          | Casos de prueba detallados con formato QA estándar  | ✅ Creado   |
| 3  | **Reporte de Errores**   | `BUG_REPORT.md`          | Errores encontrados, clasificados por severidad     | ✅ Creado   |
| 4  | **Release Checklist**    | `RELEASE_CHECKLIST.md`   | Lista de verificación pre-release para cada fase    | ✅ Creado   |

### Formato Estándar de Casos de Prueba

Todos los casos de prueba documentados en `TEST_CASES.md` siguen el formato obligatorio:

```
## TC-XXX: [Nombre del Caso de Prueba]

- **RESUMEN:** Descripción breve del caso de prueba
- **OBJETIVO:** Qué se busca validar
- **PRECONDICIONES:** Estado necesario antes de ejecutar
- **PASOS:**
  1. Paso 1
  2. Paso 2
  3. ...
- **RESULTADO ESPERADO:** Qué debería ocurrir
- **RESULTADO OBTENIDO:** Qué ocurrió realmente (o "No ejecutado")
- **ESTADO:** PASÓ | FALLÓ | BLOQUEADO
- **SEVERIDAD:** Crítica | Alta | Media | Baja
- **RECOMENDACIÓN:** Acción sugerida
```

---

## 12. Trazabilidad de Requisitos vs. Casos de Prueba

| Requisito / Entregable | Criterio de Aceptación | Caso(s) de Prueba Asociados           |
| ----------------------- | ---------------------- | ------------------------------------- |
| 1.14 Login E2E          | 1.14.1                 | TC-LOGIN-001                          |
| 1.14 Login E2E          | 1.14.2                 | TC-LOGIN-002, TC-LOGIN-003            |
| 1.14 Login E2E          | 1.14.3                 | TC-LOGIN-004                          |
| 1.14 Login E2E          | 1.14.4                 | TC-LOGIN-005                          |
| 1.14 Login E2E          | 1.14.5                 | TC-LOGIN-006, TC-LOGIN-007            |
| 1.14 Login E2E          | 1.14.6                 | TC-LOGIN-008                          |
| 1.14 Login E2E          | 1.14.7                 | TC-SEC-001                            |
| 1.14 Login E2E          | 1.14.8                 | TC-SEC-002                            |
| 1.15 Registro E2E       | 1.15.1                 | TC-REG-001                            |
| 1.15 Registro E2E       | 1.15.2                 | TC-REG-002                            |
| 1.15 Registro E2E       | 1.15.3                 | TC-REG-003                            |
| 1.15 Registro E2E       | 1.15.4                 | TC-REG-004                            |
| 1.15 Registro E2E       | 1.15.5                 | TC-REG-005                            |
| 1.15 Registro E2E       | 1.15.6                 | TC-REG-006                            |
| 1.15 Registro E2E       | 1.15.7                 | TC-REG-007                            |
| 1.15 Registro E2E       | 1.15.8                 | TC-REG-008                            |
| 1.15 Registro E2E       | 1.15.9                 | TC-REG-009                            |
| 1.15 Registro E2E       | 1.15.10                | TC-SEC-001                            |

---

## 13. Aprobaciones

| Rol                      | Nombre         | Fecha       | Firma      |
| ------------------------ | -------------- | ----------- | ---------- |
| **QA Engineer**          | QA VitaHome    | 2026-06-18  | ✅         |
| **PMO**                  | PMO VitaHome   | —           | Pendiente  |
| **Director del Proyecto**| Juan           | —           | Pendiente  |

---

## 14. Historial de Cambios

| Versión | Fecha       | Autor       | Cambios                                      |
| ------- | ----------- | ----------- | --------------------------------------------- |
| 1.0     | 2026-06-18  | QA VitaHome | Creación inicial del Plan de Pruebas          |

---

## 15. Glosario

| Término          | Definición                                                                                  |
| ---------------- | ------------------------------------------------------------------------------------------- |
| **E2E**          | End-to-End — pruebas de extremo a extremo que verifican el flujo completo                   |
| **MVC**          | Model-View-Controller — patrón de arquitectura de software                                  |
| **CSRF**         | Cross-Site Request Forgery — ataque de falsificación de solicitudes entre sitios             |
| **XSS**          | Cross-Site Scripting — ataque de inyección de scripts maliciosos                            |
| **SQLi**         | SQL Injection — ataque de inyección de código SQL                                           |
| **BCrypt**       | Algoritmo de hashing de contraseñas                                                         |
| **Rate Limiting**| Limitación de tasa de solicitudes para prevenir ataques de fuerza bruta                     |
| **BEM**          | Block Element Modifier — metodología de nomenclatura CSS                                    |
| **ARIA**         | Accessible Rich Internet Applications — atributos de accesibilidad web                     |
| **PMO**          | Project Management Office — oficina de gestión de proyectos                                 |
| **MVP**          | Minimum Viable Product — producto mínimo viable                                             |
| **QA**           | Quality Assurance — aseguramiento de calidad                                                |
| **FK**           | Foreign Key — clave foránea en base de datos                                                |

---

> **Última actualización:** 2026-06-18 08:15 COT
> **Próxima actualización:** Cuando se instale la BD y se ejecuten las pruebas E2E
> **Documento generado por:** QA VitaHome (Nivel 3) — Control de Calidad
