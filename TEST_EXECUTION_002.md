# Reporte de Ejecución de Pruebas: TEST_EXECUTION_002

> [!NOTE]
> **Proyecto:** VitaHome
> **Fase:** Pruebas de Regresión - Sprint 001

## 1. Resumen Ejecutivo

Durante este ciclo de pruebas (Sprint 001), se ha llevado a cabo una validación exhaustiva de las funcionalidades críticas y la comprobación de la corrección de errores (bugs) previamente identificados. En total, se ejecutaron **51 casos de prueba**, obteniendo los siguientes resultados globales:

| Estado | Cantidad de Casos | Porcentaje |
| :--- | :---: | :---: |
| ✅ **Aprobados (PASÓ)** | 48 | 94.1% |
| ❌ **Fallidos (FALLÓ)** | 1 | 2.0% |
| ⚠️ **Bloqueados (BLOQUEADO)** | 2 | 3.9% |
| **Total Ejecutado** | **51** | **100%** |

> [!IMPORTANT]
> A pesar del alto porcentaje de aprobación (94.1%), la presencia de una vulnerabilidad de seguridad crítica no resuelta impide la liberación de este incremento.

---

## 2. Detalle de Validación de Errores (Sprint 001)

Se validaron 8 errores reportados en iteraciones previas para confirmar su adecuada resolución. A continuación, se detalla el estado actual de cada uno:

| ID del Defecto | Descripción del Error Validado | Estado Actual | Observaciones |
| :--- | :--- | :--- | :--- |
| **BUG-001** | Fuga de información (Info leak) | ❌ **FALLÓ** | *Regresión:* El error no ha sido corregido adecuadamente. El sistema sigue mostrando el mensaje "verificar correo" o un mensaje diferente que permite la enumeración de usuarios. |
| **BUG-002** | Configuración de `debug` dinámico y `cookie_secure` | ✅ **PASÓ** | Configuración validada correctamente en los entornos respectivos. |
| **BUG-003** | Servicio de autenticación (`AuthService`) lee configuración | ✅ **PASÓ** | El servicio accede y utiliza los parámetros de configuración según las especificaciones. |
| **BUG-004** | Validación de token CSRF en proceso de logout | ✅ **PASÓ** | El mecanismo de seguridad contra falsificación de solicitudes (CSRF) opera correctamente. |
| **BUG-005** | `AuthMiddleware` verifica integridad de sesión en Base de Datos | ✅ **PASÓ** | Las validaciones contra la base de datos se ejecutan en tiempo real. |
| **BUG-006** | Función `eJs` utiliza `json_encode` de manera segura | ✅ **PASÓ** | Las salidas JSON se sanitizan y formatean correctamente sin romper el contexto. |
| **BUG-007** | Middlewares de roles existen y extienden funcionalidad base | ✅ **PASÓ** | La herencia e instanciación de los middlewares de control de acceso son conformes a la arquitectura. |
| **BUG-021** | Protección estricta de directorios sensibles | ✅ **PASÓ** | Las reglas de acceso y denegación en servidor están correctamente implementadas. |

> [!WARNING]
> La falta de resolución del **BUG-001** representa un riesgo inaceptable, ya que expone los datos de los usuarios registrados frente a potenciales ataques de enumeración de correos.

---

## 3. Análisis por Categorías de Regresión

Las pruebas funcionales de regresión abarcaron los principales flujos del sistema. Los resultados por módulo son:

| Categoría | Módulos / Funcionalidades | Estado | Casos Observados |
| :--- | :--- | :--- | :--- |
| **Login** | Flujo principal, validación de credenciales | ⚠️ **Advertencia** | Todos los casos fueron aprobados excepto **TC-LOGIN-011** (Bloqueado) y el defecto **BUG-001** (Falló). |
| **Registro** | Creación de cuentas, validación de formatos | ✅ **PASÓ** | El módulo completo funciona y responde según los requisitos esperados. |
| **Logout** | Cierre de sesión, destrucción de cookies/tokens | ✅ **PASÓ** | Flujo validado sin incidencias, reforzado por la corrección del BUG-004. |
| **Seguridad** | Exposición, enrutamiento, middlewares | ⚠️ **Advertencia** | Se aprobaron la mayoría de los controles de seguridad, con la excepción de la prueba **TC-SEC-009**, que se encuentra bloqueada debido al fallo persistente de la enumeración de usuarios. |

---

## 4. Comparativa Histórica: TEST_EXECUTION_001 vs TEST_EXECUTION_002

El avance de estabilidad del producto se evidencia en la siguiente tabla comparativa, contrastando el estado previo frente al actual:

| Métrica | TEST_EXECUTION_001 | TEST_EXECUTION_002 (Sprint 001) | Variación |
| :--- | :---: | :---: | :--- |
| **Total de Pruebas** | N/A | 51 | Se estandarizó la suite de pruebas. |
| **Tasa de Aprobación** | N/A | 94.1% (48/51) | 📈 Mejora significativa en la estabilidad general. |
| **Bugs Críticos Activos** | 8 | 1 | 📉 Resolución exitosa del 87.5% de los defectos analizados. |
| **Bloqueos de Ejecución** | N/A | 2 (TC-LOGIN-011, TC-SEC-009) | ⚠️ Bloqueos derivados directamente del BUG-001 residual. |

---

## 5. Decisión Final de QA

Con base en la evaluación cualitativa y cuantitativa de esta ejecución de pruebas, el equipo de Aseguramiento de la Calidad (QA) emite el siguiente dictamen:

> [!CAUTION]
> ### 🔴 ESTADO: REQUIERE SPRINT_002
>
> Pese a la excelente estabilidad general demostrada en las categorías de Registro y Logout, y a la corrección satisfactoria de 7 de los 8 defectos principales identificados previamente, el sistema **NO** se encuentra apto para su paso a producción.
> 
> La persistencia del **BUG-001 (Fuga de información)** viola los requisitos fundamentales de seguridad al permitir la enumeración de correos electrónicos. Esta vulnerabilidad mantiene bloqueados los casos de prueba de regresión correspondientes (TC-LOGIN-011 y TC-SEC-009). Es estrictamente necesario planificar y ejecutar un **Sprint 002** enfocado de manera prioritaria en la corrección de este defecto antes de autorizar cualquier despliegue.
