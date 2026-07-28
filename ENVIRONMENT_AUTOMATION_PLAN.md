# ⚙️ ENVIRONMENT_AUTOMATION_PLAN — VitaHome MVP 1.0

**Proyecto:** VitaHome MVP 1.0  
**Código:** PR-000  
**Rol:** Platform Engineer Master  
**Estado:** 🟡 PENDIENTE APROBACIÓN CTO  
**Fecha:** 2026-07-02  
**Versión:** 1.0  

---

> [!IMPORTANT]
> Este documento define la estrategia de automatización del entorno de desarrollo.
> **No contiene código ejecutable.** Los scripts se implementarán únicamente
> después de la aprobación formal del CTO.

---

## 1. Objetivo

Diseñar un conjunto de scripts y procedimientos automatizados que permitan:

1. **Reconstruir** el entorno desde cero en un solo comando
2. **Verificar** la integridad del entorno automáticamente
3. **Mantener** el entorno actualizado ante nuevos cambios
4. **Documentar** el estado del entorno de forma reproducible

---

## 2. Inventario de Automatizaciones Planificadas

### 2.1 Script Único de Reconstrucción

| Aspecto | Definición |
|---|---|
| **Nombre** | `scripts/rebuild_env.bat` (Windows) / `scripts/rebuild_env.sh` (Linux) |
| **Propósito** | Destruir y reconstruir el entorno completo desde cero |
| **Ubicación** | `VitaHome/scripts/` (nuevo directorio) |
| **Lenguaje** | Batch (Windows) + Bash (Linux/Mac) |
| **Dependencias** | XAMPP instalado, MySQL corriendo |
| **Tiempo estimado** | < 30 segundos |

**Secuencia de operaciones:**

```
1. Verificar que MySQL está corriendo
2. DROP DATABASE IF EXISTS vitahome_db
3. CREATE DATABASE vitahome_db (utf8mb4, utf8mb4_unicode_ci)
4. Ejecutar database/schema.sql
5. Ejecutar database/seeds.sql
6. Ejecutar database/migrations/003_*.sql
7. Ejecutar database/migrations/004_*.sql
8. Ejecutar database/test_seeds.sql
9. Limpiar storage/logs/*.log
10. Limpiar storage/rate_limits/*
11. Verificar conteo de tablas = 38
12. Verificar conteo de usuarios = 4
13. Imprimir resumen de resultados
```

**Diseño de salida:**

```
╔══════════════════════════════════════════╗
║     VitaHome — Environment Rebuild      ║
╠══════════════════════════════════════════╣
║ [1/8] Verificando MySQL...         ✅   ║
║ [2/8] Eliminando BD anterior...    ✅   ║
║ [3/8] Creando BD vitahome_db...    ✅   ║
║ [4/8] Schema (35 tablas)...        ✅   ║
║ [5/8] Seeds (168 registros)...     ✅   ║
║ [6/8] Migraciones (2)...           ✅   ║
║ [7/8] Test seeds (3 usuarios)...   ✅   ║
║ [8/8] Limpieza de storage...       ✅   ║
╠══════════════════════════════════════════╣
║ Tablas creadas:     38                  ║
║ Usuarios activos:   4                   ║
║ Tiempo total:       12.3s               ║
║ RESULTADO:          ✅ ÉXITO            ║
╚══════════════════════════════════════════╝
```

---

### 2.2 Script de Verificación de Entorno

| Aspecto | Definición |
|---|---|
| **Nombre** | `scripts/verify_env.php` |
| **Propósito** | Verificar que el entorno está correctamente configurado sin modificar nada |
| **Lenguaje** | PHP (usa el mismo stack del proyecto) |
| **Modo de ejecución** | `php scripts/verify_env.php` (CLI) |
| **Salida** | Reporte textual con ✅/❌ por cada verificación |

**Verificaciones planificadas:**

| # | Categoría | Verificación | Método |
|---|---|---|---|
| V-01 | PHP | Versión ≥ 8.0 | `PHP_VERSION_ID >= 80000` |
| V-02 | PHP | Extensión pdo cargada | `extension_loaded('pdo')` |
| V-03 | PHP | Extensión pdo_mysql | `extension_loaded('pdo_mysql')` |
| V-04 | PHP | Extensión mbstring | `extension_loaded('mbstring')` |
| V-05 | PHP | Extensión openssl | `extension_loaded('openssl')` |
| V-06 | PHP | Extensión json | `extension_loaded('json')` |
| V-07 | PHP | Extensión session | `extension_loaded('session')` |
| V-08 | PHP | Extensión fileinfo | `extension_loaded('fileinfo')` |
| V-09 | Archivos | .htaccess raíz existe | `file_exists()` |
| V-10 | Archivos | public/.htaccess existe | `file_exists()` |
| V-11 | Archivos | public/index.php existe | `file_exists()` |
| V-12 | Archivos | config/app.php existe y retorna array | `is_array(require ...)` |
| V-13 | Archivos | config/database.php existe | `file_exists()` |
| V-14 | Archivos | config/routes.php existe | `file_exists()` |
| V-15 | Archivos | config/roles.php existe | `file_exists()` |
| V-16 | Archivos | config/mail.php existe | `file_exists()` |
| V-17 | Directorios | core/ tiene 11 archivos | `glob()` |
| V-18 | Directorios | app/controllers/ tiene ≥ 10 archivos | `glob()` |
| V-19 | Directorios | app/models/ tiene ≥ 14 archivos | `glob()` |
| V-20 | Directorios | app/services/ tiene ≥ 11 archivos | `glob()` |
| V-21 | Directorios | app/middleware/ tiene ≥ 8 archivos | `glob()` |
| V-22 | Storage | storage/logs/ existe y es escribible | `is_writable()` |
| V-23 | Storage | storage/adjuntos/ existe y es escribible | `is_writable()` |
| V-24 | Storage | storage/rate_limits/ existe y es escribible | `is_writable()` |
| V-25 | BD | Conexión exitosa a vitahome_db | `new PDO(...)` |
| V-26 | BD | Total tablas = 38 | `COUNT(*) FROM information_schema.TABLES` |
| V-27 | BD | Tabla roles tiene 4 registros | `SELECT COUNT(*) FROM roles` |
| V-28 | BD | Tabla usuarios tiene ≥ 4 registros | `SELECT COUNT(*) FROM usuarios` |
| V-29 | BD | Tabla tabla_estados tiene 20 registros | `SELECT COUNT(*) FROM tabla_estados` |
| V-30 | BD | Tabla configuracion tiene 22 registros | `SELECT COUNT(*) FROM configuracion` |
| V-31 | BD | Tabla especialidades tiene 28 registros | `SELECT COUNT(*) FROM especialidades` |
| V-32 | BD | Tabla migraciones tiene ≥ 4 registros | `SELECT COUNT(*) FROM migraciones` |
| V-33 | BD | Tabla preguntas_encuesta tiene 10 registros | `SELECT COUNT(*) FROM preguntas_encuesta` |
| V-34 | BD | solicitudes.profesional_id es nullable | `information_schema.COLUMNS` |
| V-35 | Config | app.timezone = America/Bogota | Leer config |
| V-36 | Config | database.charset = utf8mb4 | Leer config |
| V-37 | Config | roles contiene 4 roles | Leer config |
| V-38 | Config | routes contiene ≥ 38 rutas | `count(require routes.php)` |
| V-39 | CSS | 7 archivos CSS en public/assets/css/ | `glob()` |
| V-40 | Views | 8 subdirectorios en views/ | `glob()` |

**Diseño de salida:**

```
========================================
  VitaHome Environment Verification
  Date: 2026-07-02 19:30 COT
========================================

PHP RUNTIME
  [V-01] ✅ PHP 8.2.4 (≥ 8.0 required)
  [V-02] ✅ Extension: pdo
  [V-03] ✅ Extension: pdo_mysql
  ...

FILE SYSTEM
  [V-09] ✅ .htaccess (root) exists
  [V-10] ✅ public/.htaccess exists
  ...

DATABASE
  [V-25] ✅ Connection to vitahome_db OK
  [V-26] ✅ Tables: 38 (expected: 38)
  ...

CONFIGURATION
  [V-35] ✅ Timezone: America/Bogota
  ...

========================================
  RESULT: 40/40 PASSED ✅
  Environment is CERTIFIED
========================================
```

---

### 2.3 Script de Migración Incremental

| Aspecto | Definición |
|---|---|
| **Nombre** | `scripts/migrate.bat` / `scripts/migrate.sh` |
| **Propósito** | Ejecutar solo las migraciones pendientes (no ejecutadas) |
| **Lenguaje** | Batch/Bash + MySQL CLI |

**Lógica:**

```
1. Consultar tabla migraciones → obtener archivos ya ejecutados
2. Listar archivos en database/migrations/ → ordenar por nombre
3. Calcular diferencia (pendientes = listados - ejecutados)
4. Si hay pendientes:
   a. Para cada migración pendiente (en orden):
      - Ejecutar el archivo SQL
      - Imprimir resultado
5. Si no hay pendientes:
   - Imprimir "No hay migraciones pendientes"
```

---

### 2.4 Script de Limpieza de Archivos Residuales

| Aspecto | Definición |
|---|---|
| **Nombre** | `scripts/clean_residuals.bat` / `scripts/clean_residuals.sh` |
| **Propósito** | Eliminar archivos de testing/debug que no deben ir a producción |
| **Modo** | `--dry-run` (listar sin borrar) o `--execute` (borrar) |

**Archivos objetivo:**

| Categoría | Patrón | Ubicación | Cantidad Estimada |
|---|---|---|---|
| Test scripts raíz | `test_*.php` | `/` | ~15 |
| Check scripts raíz | `check_*.php` | `/` | ~2 |
| Cookie files raíz | `cookie*.txt` | `/` | ~4 |
| Debug output | `output.html`, `error_output.html` | `/` | 2 |
| QA scripts público | `qa_*.php` | `public/` | ~19 |
| Debug scripts público | `debug_*.php` | `public/` | ~9 |
| Bug append scripts | `append_bug_*.php` | `public/` | ~11 |
| Cookie files público | `cookie_*.txt` | `public/` | ~22 |
| Temp HTML público | `temp_*.html` | `public/` | ~1 |
| Setup/utility público | `setup_*.php`, `test_*.php`, `check_*.php` | `public/` | ~5 |
| Bug management público | `close_bugs.php`, `update_bug_report.php` | `public/` | ~2 |
| **TOTAL** | | | **~92 archivos** |

> [!WARNING]
> Este script **nunca** debe ejecutarse automáticamente en el flujo de rebuild.
> Requiere confirmación explícita del desarrollador.

---

### 2.5 Script de Generación de .gitignore

| Aspecto | Definición |
|---|---|
| **Nombre** | `scripts/generate_gitignore.bat` |
| **Propósito** | Generar el `.gitignore` oficial del proyecto |

**Contenido planificado del .gitignore:**

```gitignore
# ─── Credenciales y seguridad ───
PROJECT_CREDENTIALS.md
.env
*.env.*

# ─── Storage runtime ───
storage/logs/*.log
storage/rate_limits/*
!storage/logs/.gitkeep
!storage/adjuntos/.htaccess

# ─── Archivos temporales de testing ───
cookie*.txt
output.html
error_output.html
public/cookie_*.txt
public/debug_res*.txt
public/temp_*.html

# ─── Sistema operativo ───
Thumbs.db
.DS_Store
desktop.ini

# ─── IDE ───
.vscode/
.idea/
*.swp
*.swo
*~

# ─── XAMPP específico ───
database/htdocs.lnk
```

---

## 3. Estructura del Directorio `scripts/`

```
scripts/                         ← NUEVO directorio (a crear post-aprobación)
├── rebuild_env.bat              ← Reconstrucción total (Windows)
├── rebuild_env.sh               ← Reconstrucción total (Linux/Mac)
├── verify_env.php               ← Verificación de integridad (PHP CLI)
├── migrate.bat                  ← Migraciones pendientes (Windows)
├── migrate.sh                   ← Migraciones pendientes (Linux/Mac)
├── clean_residuals.bat          ← Limpieza de archivos residuales (Windows)
├── clean_residuals.sh           ← Limpieza de archivos residuales (Linux/Mac)
└── generate_gitignore.bat       ← Generar .gitignore oficial
```

> [!NOTE]
> El directorio `scripts/` debe ser protegido en `.htaccess` raíz con la misma
> regla que `app/`, `core/`, etc. Agregar: `RewriteRule ^scripts(/|$) - [F,L]`

---

## 4. Directorio de Protección del .htaccess

### Regla adicional requerida para el directorio `scripts/`

Cuando se cree el directorio `scripts/`, agregar la siguiente línea al `.htaccess` raíz
en la sección de "Bloquear directorios protegidos":

```apache
RewriteRule ^scripts(/|$) - [F,L]
```

Esto debe colocarse junto a las reglas existentes para `app/`, `core/`, etc.

---

## 5. Plan de Ejecución por Fases

### Fase 1: Fundación (Post-aprobación CTO)

| # | Entregable | Prioridad | Esfuerzo |
|---|---|---|---|
| A-01 | Crear directorio `scripts/` | 🔴 Crítico | 1 min |
| A-02 | Proteger `scripts/` en `.htaccess` | 🔴 Crítico | 1 min |
| A-03 | Implementar `rebuild_env.bat` | 🔴 Crítico | 30 min |
| A-04 | Implementar `verify_env.php` | 🔴 Crítico | 45 min |
| A-05 | Generar `.gitignore` oficial | 🟡 Alto | 10 min |

### Fase 2: Operación (Después de Fase 1)

| # | Entregable | Prioridad | Esfuerzo |
|---|---|---|---|
| A-06 | Implementar `migrate.bat` / `.sh` | 🟡 Alto | 30 min |
| A-07 | Implementar `rebuild_env.sh` (Linux) | 🟡 Alto | 20 min |
| A-08 | Implementar `clean_residuals.bat` | 🟢 Medio | 20 min |

### Fase 3: Madurez (Previo a producción)

| # | Entregable | Prioridad | Esfuerzo |
|---|---|---|---|
| A-09 | Script de deploy a staging | 🟡 Alto | 1h |
| A-10 | Script de backup de BD | 🟡 Alto | 30 min |
| A-11 | Script de rotación de logs | 🟢 Medio | 15 min |
| A-12 | Documentación de CI/CD pipeline | 🟢 Medio | 1h |

---

## 6. Variables de Entorno Planificadas

### 6.1 Variables actuales del sistema

| Variable | Estado | Uso |
|---|---|---|
| `VITAHOME_DEBUG` | Existente | Control de modo debug |

### 6.2 Variables propuestas (Post-aprobación)

| Variable | Propósito | Valor Default | Alcance |
|---|---|---|---|
| `VITAHOME_ENV` | Identificar ambiente (development/staging/production) | `development` | Todos los ambientes |
| `VITAHOME_DB_HOST` | Host de base de datos | `localhost` | Producción |
| `VITAHOME_DB_NAME` | Nombre de base de datos | `vitahome_db` | Producción |
| `VITAHOME_DB_USER` | Usuario de base de datos | `root` | Producción |
| `VITAHOME_DB_PASS` | Contraseña de base de datos | `''` | Producción |
| `VITAHOME_LOG_LEVEL` | Nivel de log (debug/info/error) | `debug` | Todos |

> [!CAUTION]
> La adopción de variables de entorno requiere modificar `config/database.php`
> y `config/app.php`. Esto **NO se implementará** en PR-000.
> Se propone para un PR futuro dedicado a preparación de producción.

---

## 7. Procedimiento Oficial de Actualización

### 7.1 Flujo Estándar (Pull + Migrate)

```
Desarrollador recibe notificación de cambios
    │
    ├── git pull origin main
    │
    ├── ¿Hay nuevas migraciones?
    │   ├── SÍ → Ejecutar scripts/migrate.bat
    │   └── NO → Continuar
    │
    ├── ¿Cambió schema.sql o seeds.sql?
    │   ├── SÍ → Ejecutar scripts/rebuild_env.bat (Nuclear Reset)
    │   └── NO → Continuar
    │
    ├── Ejecutar scripts/verify_env.php
    │   ├── 40/40 PASSED → ✅ Entorno listo
    │   └── Fallos → Investigar y corregir
    │
    └── Continuar desarrollo
```

### 7.2 Flujo de Nuclear Reset

```
Desarrollador necesita reset completo
    │
    ├── Ejecutar scripts/rebuild_env.bat
    │   (DROP + CREATE + Schema + Seeds + Migrations + Test Seeds)
    │
    ├── Ejecutar scripts/verify_env.php
    │
    └── ✅ Entorno reconstruido desde cero
```

### 7.3 Flujo de Onboarding (Nuevo Desarrollador)

```
Nuevo desarrollador se une al equipo
    │
    ├── Instalar XAMPP (Paso 1 del Setup Guide)
    ├── Clonar repositorio (Paso 3 del Setup Guide)
    ├── Configurar Apache AllowOverride (Paso 4)
    │
    ├── Ejecutar scripts/rebuild_env.bat
    ├── Ejecutar scripts/verify_env.php
    │
    ├── Completar ENVIRONMENT_CHECKLIST.md
    │   (Firmar con nombre y fecha)
    │
    └── ✅ Desarrollador operativo
```

---

## 8. Matriz de Riesgos de Automatización

| # | Riesgo | Probabilidad | Impacto | Mitigación |
|---|---|---|---|---|
| RA-01 | Script de rebuild ejecutado en producción | Baja | 🔴 Crítico | Verificar hostname antes de DROP DATABASE |
| RA-02 | Migraciones ejecutadas fuera de orden | Media | 🟡 Alto | Validar tabla migraciones antes de ejecutar |
| RA-03 | Clean residuals borra archivos necesarios | Baja | 🟡 Alto | Modo `--dry-run` obligatorio primero |
| RA-04 | MySQL no disponible al ejecutar scripts | Media | 🟡 Alto | Verificar conexión como primer paso |
| RA-05 | Permisos insuficientes en storage/ | Baja | 🟢 Medio | verify_env.php detecta y reporta |

---

## 9. Métricas de Éxito

| Métrica | Valor Objetivo | Método de Medición |
|---|---|---|
| Tiempo de rebuild completo | < 30 segundos | Timer en script |
| Tiempo de verificación | < 5 segundos | Timer en script |
| Cobertura de verificaciones | 40 checks mínimo | Conteo en verify_env.php |
| Tasa de éxito de rebuild | 100% (ambiente limpio) | Ejecución repetida |
| Tiempo de onboarding | < 30 minutos | Desde instalación XAMPP hasta login exitoso |

---

## 10. Restricciones

1. **No se implementará código en PR-000.** Este documento es exclusivamente de diseño.
2. Los scripts se crearán en un PR dedicado posterior a la aprobación del CTO.
3. Ningún script modificará archivos existentes del proyecto (solo BD y storage).
4. El directorio `scripts/` será tratado como infraestructura y protegido por `.htaccess`.
5. Todos los scripts serán auditados por QA antes de su uso en el flujo de desarrollo.

---

**Documento generado por:** Platform Engineer Master  
**Fecha:** 2026-07-02 19:30 COT  
**Estado:** Diseño completo — Esperando aprobación CTO para implementación  
