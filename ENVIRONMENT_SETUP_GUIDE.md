# 📋 ENVIRONMENT_SETUP_GUIDE — VitaHome MVP 1.0

**Proyecto:** VitaHome MVP 1.0  
**Código:** PR-000  
**Rol:** Platform Engineer Master  
**Estado:** 🟡 PENDIENTE APROBACIÓN CTO  
**Fecha:** 2026-07-02  
**Versión:** 1.0  

---

> [!IMPORTANT]
> Esta guía permite a cualquier desarrollador reconstruir el entorno de VitaHome
> desde cero en menos de 30 minutos. Seguir los pasos en orden estricto.

---

## Requisitos Previos

### Software Obligatorio

| Software | Versión Mínima | Descarga | Verificación |
|---|---|---|---|
| **XAMPP** | 8.0+ (PHP 8.0+) | [apachefriends.org](https://www.apachefriends.org/) | `php -v` |
| **MySQL** | 8.0+ (incluido en XAMPP) | Incluido en XAMPP | `mysql --version` |
| **Git** | 2.30+ | [git-scm.com](https://git-scm.com/) | `git --version` |
| **Navegador** | Chrome / Firefox / Edge | Cualquiera moderno | — |

### Extensiones PHP Requeridas (Incluidas en XAMPP por defecto)

```
pdo, pdo_mysql, mbstring, openssl, json, session, fileinfo
```

**Verificar extensiones activas:**
```bash
php -m | findstr /i "pdo mbstring openssl json session fileinfo"
```

### Módulos Apache Requeridos

```
mod_rewrite, mod_headers, mod_deflate, mod_expires, mod_authz_core
```

**Verificar:** Abrir `C:\xampp\apache\conf\httpd.conf` y confirmar que estas líneas NO están comentadas:
```apache
LoadModule rewrite_module modules/mod_rewrite.so
LoadModule headers_module modules/mod_headers.so
LoadModule deflate_module modules/mod_deflate.so
LoadModule expires_module modules/mod_expires.so
```

---

## Paso 1: Instalar XAMPP

1. Descargar XAMPP desde [apachefriends.org](https://www.apachefriends.org/)
2. Instalar en `C:\xampp` (ruta por defecto)
3. Seleccionar componentes: **Apache**, **MySQL**, **PHP**, **phpMyAdmin**
4. **No** instalar FileZilla, Mercury, ni Tomcat (innecesarios)
5. Iniciar **XAMPP Control Panel** como Administrador

---

## Paso 2: Iniciar Servicios

1. Abrir **XAMPP Control Panel**
2. Hacer clic en **Start** junto a **Apache**
3. Hacer clic en **Start** junto a **MySQL**
4. Verificar que ambos servicios muestran estado **verde**

**Verificación rápida:**
- Abrir `http://localhost/` → Debe mostrar el dashboard de XAMPP
- Abrir `http://localhost/phpmyadmin/` → Debe mostrar phpMyAdmin

> [!WARNING]
> Si Apache no inicia, verificar que el puerto 80 no esté ocupado por otro servicio
> (Skype, IIS, etc.). Alternativa: cambiar puerto a 8080 en httpd.conf.

---

## Paso 3: Clonar el Proyecto

### Opción A: Desde repositorio Git
```bash
cd C:\xampp\htdocs
git clone [URL_REPOSITORIO] VitaHome
```

### Opción B: Copia manual
Copiar la carpeta completa del proyecto a:
```
C:\xampp\htdocs\VitaHome\
```

### Verificar estructura mínima
```
C:\xampp\htdocs\VitaHome\
├── .htaccess           ← CRÍTICO: Seguridad raíz
├── app\                ← Capa de aplicación
├── config\             ← Configuración
├── core\               ← Framework MVC
├── database\           ← Schema y seeds SQL
├── public\             ← Directorio web (punto de entrada)
│   ├── .htaccess       ← CRÍTICO: Front Controller
│   └── index.php       ← ÚNICO punto de entrada PHP
├── storage\            ← Almacenamiento
│   ├── adjuntos\
│   ├── logs\
│   └── rate_limits\
└── views\              ← Templates
```

---

## Paso 4: Configurar Apache (AllowOverride)

Para que los archivos `.htaccess` funcionen correctamente, Apache debe permitir overrides.

1. Abrir `C:\xampp\apache\conf\httpd.conf`
2. Buscar la sección `<Directory "C:/xampp/htdocs">`
3. Cambiar `AllowOverride None` a `AllowOverride All`:

```apache
<Directory "C:/xampp/htdocs">
    Options Indexes FollowSymLinks Includes ExecCGI
    AllowOverride All
    Require all granted
</Directory>
```

4. **Reiniciar Apache** desde XAMPP Control Panel

---

## Paso 5: Crear la Base de Datos

### 5.1 Crear la base de datos vacía

**Opción A: Vía phpMyAdmin**
1. Abrir `http://localhost/phpmyadmin/`
2. Clic en **"Nueva"** (panel izquierdo)
3. Nombre: `vitahome_db`
4. Cotejamiento: `utf8mb4_unicode_ci`
5. Clic en **"Crear"**

**Opción B: Vía línea de comandos**
```bash
C:\xampp\mysql\bin\mysql -u root -e "CREATE DATABASE IF NOT EXISTS vitahome_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 5.2 Ejecutar Schema (35 tablas)

**Opción A: Vía phpMyAdmin**
1. Seleccionar la base `vitahome_db` en el panel izquierdo
2. Clic en la pestaña **"Importar"**
3. Seleccionar archivo: `C:\xampp\htdocs\VitaHome\database\schema.sql`
4. Charset: `utf8mb4`
5. Clic en **"Continuar"**

**Opción B: Vía línea de comandos**
```bash
C:\xampp\mysql\bin\mysql -u root vitahome_db < C:\xampp\htdocs\VitaHome\database\schema.sql
```

### 5.3 Ejecutar Seeds (datos iniciales — 168 registros)

```bash
C:\xampp\mysql\bin\mysql -u root vitahome_db < C:\xampp\htdocs\VitaHome\database\seeds.sql
```

### 5.4 Ejecutar Migraciones (en orden estricto)

```bash
C:\xampp\mysql\bin\mysql -u root vitahome_db < C:\xampp\htdocs\VitaHome\database\migrations\003_solicitudes_profesional_nullable.sql
C:\xampp\mysql\bin\mysql -u root vitahome_db < C:\xampp\htdocs\VitaHome\database\migrations\004_epic07_calidad_icv.sql
```

### 5.5 Ejecutar Test Seeds (usuarios de prueba)

```bash
C:\xampp\mysql\bin\mysql -u root vitahome_db < C:\xampp\htdocs\VitaHome\database\test_seeds.sql
```

### 5.6 Verificar instalación de BD

```bash
C:\xampp\mysql\bin\mysql -u root vitahome_db -e "SELECT COUNT(*) AS total_tablas FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'vitahome_db';"
```

**Resultado esperado:** `38` tablas (35 de schema + 3 de migración 004)

```bash
C:\xampp\mysql\bin\mysql -u root vitahome_db -e "SELECT archivo, ejecutado_en FROM migraciones ORDER BY id;"
```

**Resultado esperado:**
```
schema.sql                                    | [fecha]
seeds.sql                                     | [fecha]
003_solicitudes_profesional_nullable.sql      | [fecha]
test_seeds.sql                                | [fecha]
```

---

## Paso 6: Verificar Configuración

### 6.1 Variables que NO necesitan cambio (desarrollo local)

| Archivo | Variable | Valor | Estado |
|---|---|---|---|
| `config/database.php` | host | `localhost` | ✅ Correcto |
| `config/database.php` | database | `vitahome_db` | ✅ Correcto |
| `config/database.php` | username | `root` | ✅ Correcto |
| `config/database.php` | password | `''` | ✅ Correcto para XAMPP |
| `config/app.php` | url | `http://localhost/VitaHome/public` | ✅ Correcto |
| `config/app.php` | debug | Auto-detecta localhost | ✅ Correcto |
| `config/app.php` | timezone | `America/Bogota` | ✅ Correcto |

### 6.2 Variable de entorno opcional

| Variable | Propósito | Cómo activar |
|---|---|---|
| `VITAHOME_DEBUG=1` | Forzar modo debug en cualquier host | Agregar a variables de entorno del sistema o en `php.ini` |

---

## Paso 7: Verificar Directorios de Storage

Los siguientes directorios deben existir y tener permisos de escritura:

```
storage/
├── adjuntos/           ← Archivos clínicos subidos
├── logs/               ← Logs de aplicación (app.log)
└── rate_limits/        ← Datos de rate limiting
```

**En Windows/XAMPP:** Los permisos son automáticos. Solo verificar que existan los directorios.

**En Linux/Producción:**
```bash
chmod -R 775 storage/
chown -R www-data:www-data storage/
```

---

## Paso 8: Verificación Final del Entorno

### 8.1 Test de conexión a BD

Abrir en el navegador:
```
http://localhost/VitaHome/public/index.php?route=test/hello
```

**Resultado esperado:** Página del TestController mostrando confirmación.

### 8.2 Test de login

1. Abrir: `http://localhost/VitaHome/public/index.php?route=auth/login`
2. Ingresar: `admin@vitahome.com` / `Admin2026!`
3. **Resultado esperado:** Redireccionamiento a `admin/dashboard`

### 8.3 Test de roles (verificar los 4 usuarios)

| # | Email | Contraseña | Dashboard Esperado |
|---|---|---|---|
| 1 | `admin@vitahome.com` | `Admin2026!` | `admin/dashboard` |
| 2 | `paciente@vitahome.com` | `Paciente2026!` | `paciente/dashboard` |
| 3 | `profesional@vitahome.com` | `Profesional2026!` | `profesional/agenda` |
| 4 | `coordinador@vitahome.com` | `Coordinador2026!` | `coordinador/dashboard` |

### 8.4 Test de seguridad

1. Intentar acceder a `http://localhost/VitaHome/config/database.php`
   → **Esperado:** HTTP 403 Forbidden
2. Intentar acceder a `http://localhost/VitaHome/core/App.php`
   → **Esperado:** HTTP 403 Forbidden
3. Intentar acceder a `http://localhost/VitaHome/database/schema.sql`
   → **Esperado:** HTTP 403 Forbidden

---

## Paso 9: Usuarios de Prueba (Referencia Rápida)

### Credenciales de Desarrollo/QA

| Rol | Email | Contraseña | ID | Permisos |
|---|---|---|---|---|
| **SuperAdmin** | `admin@vitahome.com` | `Admin2026!` | 1 | Acceso total. Panel de administración, usuarios, solicitudes. |
| **Paciente** | `paciente@vitahome.com` | `Paciente2026!` | 2 | Dashboard paciente, solicitar servicio, calificar. 1 beneficiario, 1 dirección. |
| **Profesional** | `profesional@vitahome.com` | `Profesional2026!` | 3 | Agenda, aceptar/rechazar citas, iniciar/finalizar atención, historia clínica. |
| **Coordinador** | `coordinador@vitahome.com` | `Coordinador2026!` | 4 | Dashboard coordinador, bandeja, alertas, asignar profesionales, validar pagos. |

### Datos Pre-cargados del Profesional de Prueba

- **Especialidades:** Medicina General, Medicina Familiar
- **Ciudades cobertura:** Barranquilla, Soledad
- **Modalidades:** Domicilio (COP 120,000), Virtual (COP 80,000)
- **Horarios:** Lun-Vie 08:00-16:00 (domicilio), Sáb 08:00-12:00 (virtual)
- **Coordinador asignado:** Laura Díaz (ID 4)

---

## Paso 10: Procedimiento de Reconstrucción Total (Nuclear Reset)

Cuando se necesite reiniciar el entorno completamente:

### 10.1 Eliminar y recrear la base de datos

```bash
C:\xampp\mysql\bin\mysql -u root -e "DROP DATABASE IF EXISTS vitahome_db; CREATE DATABASE vitahome_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 10.2 Ejecutar toda la cadena SQL en orden

```bash
C:\xampp\mysql\bin\mysql -u root vitahome_db < C:\xampp\htdocs\VitaHome\database\schema.sql
C:\xampp\mysql\bin\mysql -u root vitahome_db < C:\xampp\htdocs\VitaHome\database\seeds.sql
C:\xampp\mysql\bin\mysql -u root vitahome_db < C:\xampp\htdocs\VitaHome\database\migrations\003_solicitudes_profesional_nullable.sql
C:\xampp\mysql\bin\mysql -u root vitahome_db < C:\xampp\htdocs\VitaHome\database\migrations\004_epic07_calidad_icv.sql
C:\xampp\mysql\bin\mysql -u root vitahome_db < C:\xampp\htdocs\VitaHome\database\test_seeds.sql
```

### 10.3 Limpiar storage

```bash
del /q C:\xampp\htdocs\VitaHome\storage\logs\*.log
del /q C:\xampp\htdocs\VitaHome\storage\rate_limits\*
REM NO eliminar .htaccess de storage\adjuntos\
REM NO eliminar .gitkeep de storage\logs\
```

### 10.4 Verificar

Repetir los tests del Paso 8.

---

## Procedimiento Oficial de Actualización

### Al recibir nuevos cambios del repositorio

```bash
cd C:\xampp\htdocs\VitaHome
git pull origin main
```

### Si hay nuevas migraciones SQL

1. Revisar `database/migrations/` para archivos nuevos
2. Verificar tabla `migraciones` para saber cuáles ya se ejecutaron:
   ```bash
   C:\xampp\mysql\bin\mysql -u root vitahome_db -e "SELECT archivo FROM migraciones ORDER BY id;"
   ```
3. Ejecutar SOLO las migraciones faltantes, en orden numérico:
   ```bash
   C:\xampp\mysql\bin\mysql -u root vitahome_db < database\migrations\NNN_nombre.sql
   ```

### Si hay cambios en seeds.sql

> [!CAUTION]
> **NUNCA** re-ejecutar `seeds.sql` sobre una BD con datos existentes.
> Hacer Nuclear Reset (Paso 10) si los seeds base cambiaron.

### Si hay cambios en schema.sql

> [!CAUTION]
> Cambios al schema requieren Nuclear Reset seguido de la cadena SQL completa.
> Las migraciones son el mecanismo para cambios incrementales.

---

## Solución de Problemas Frecuentes

### Error: "Access denied for user 'root'@'localhost'"
- XAMPP normalmente usa root sin contraseña
- Verificar en phpMyAdmin → Cuentas de usuario

### Error: ".htaccess: RewriteEngine not allowed here"
- AllowOverride no está en `All` (ver Paso 4)
- Reiniciar Apache después del cambio

### Error: "404 Not Found" en todas las rutas
- Verificar que `mod_rewrite` está habilitado
- Verificar que ambos `.htaccess` existen (raíz + `public/`)
- Verificar la URL: `http://localhost/VitaHome/public/index.php?route=auth/login`

### Error: "500 Internal Server Error"
- Activar modo debug: establecer `VITAHOME_DEBUG=1` como variable de entorno
- Revisar `storage/logs/app.log`
- Revisar error log de Apache: `C:\xampp\apache\logs\error.log`

### Error: "SQLSTATE[HY000] [2002]"
- MySQL no está ejecutándose
- Iniciar MySQL desde XAMPP Control Panel

### Error: "Table 'vitahome_db.xxx' doesn't exist"
- La BD no fue creada o los scripts SQL no se ejecutaron
- Seguir Paso 10 para Nuclear Reset

---

**Documento generado por:** Platform Engineer Master  
**Fecha:** 2026-07-02 19:30 COT  
**Próximo paso:** Aprobación del CTO  
