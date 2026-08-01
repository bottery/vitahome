# 💻 Guía: descargar y correr VitaHome en otro computador

Esta guía deja VitaHome funcionando **desde cero** en un equipo nuevo
(Windows), con todos los datos de desarrollo, usuarios de prueba y la
suite de verificación. Tiempo estimado: **15–20 minutos**.

Repositorio: **https://github.com/bottery/vitahome** — rama `develop`
(la más actualizada; `main` está sincronizada con ella).

---

## Paso 1 — Instalar XAMPP

1. Descarga **XAMPP para Windows con PHP 8.x** desde
   [apachefriends.org](https://www.apachefriends.org/es/download.html).
2. Instálalo en la ruta por defecto **`C:\xampp`** (las guías asumen esa ruta).
3. Abre el **Panel de Control de XAMPP** y arranca **Apache** y **MySQL**
   (botón *Start* en ambos). Deben quedar en verde.

> Si Apache no arranca, suele ser el puerto 80 ocupado (Skype/IIS):
> en el panel, `Config → httpd.conf` cambia `Listen 80` por `Listen 8080`
> y usa `http://localhost:8080/...` en todas las URLs.

## Paso 2 — Instalar Git y clonar el proyecto

1. Instala Git desde [git-scm.com](https://git-scm.com/download/win)
   (todo por defecto).
2. Abre **Git Bash** (o PowerShell) y ejecuta:

```bash
cd /c/xampp/htdocs
git clone https://github.com/bottery/vitahome.git VitaHome
cd VitaHome
git checkout develop
```

> ⚠️ La carpeta debe llamarse **`VitaHome`** (con esa exacta
> capitalización) dentro de `C:\xampp\htdocs\`, porque las URLs de la
> app son `http://localhost/VitaHome/public/...`.

## Paso 3 — Restaurar la base de datos

**Opción A (recomendada): restaurar el dump completo** — trae el
esquema con las 40 migraciones aplicadas, los usuarios de prueba, los
catálogos (EPS, especialidades, CIE-10, farmacias, laboratorios) y los
datos de desarrollo:

```bash
/c/xampp/mysql/bin/mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS vitahome_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
/c/xampp/mysql/bin/mysql.exe -u root --default-character-set=utf8mb4 vitahome_db < database/vitahome_dump.sql
```

En PowerShell el equivalente es:

```
& C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS vitahome_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
Get-Content C:\xampp\htdocs\VitaHome\database\vitahome_dump.sql | & C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 vitahome_db
```

**Opción B (instalación limpia, sin datos de desarrollo):** ejecuta
`database/schema.sql` y después las migraciones `001` a `040` en orden
(la lista completa está en el README, sección de instalación). Solo
recomendable si quieres arrancar sin historial de pruebas.

> ⚠️ **Siempre** pasa `--default-character-set=utf8mb4` al pipear SQL
> por consola — sin eso los acentos se dañan (lección aprendida).

La conexión de la app ya viene configurada para el XAMPP por defecto:
**usuario `root` sin contraseña**, base `vitahome_db`
(ver `config/database.php` si tu MySQL tiene otra clave).

## Paso 4 — Carpetas de almacenamiento

Los archivos subidos (comprobantes, avatares, documentos) están
git-ignorados. La app crea las carpetas al vuelo, pero puedes dejarlas
listas:

```bash
cd /c/xampp/htdocs/VitaHome
mkdir -p storage/comprobantes storage/avatares storage/documentos_profesional storage/consentimientos storage/novedades storage/reembolsos storage/logs storage/rate_limits
```

## Paso 5 — Probar que todo funciona

1. **Abrir la app:**

```
http://localhost/VitaHome/public/index.php?route=auth/login
```

> ⚠️ El `/public/` en la URL es obligatorio — sin él Apache responde 403.

2. **Correr la suite E2E** (292 verificaciones de todos los dominios):

```bash
cd /c/xampp/htdocs/VitaHome
/c/xampp/php/php.exe scripts/test_journey_e2e.php
```

   Debe terminar con `RESULTADO: TODOS LOS CHECKS PASARON`.
   La suite es re-ejecutable: puedes correrla cuantas veces quieras.

3. **Entrar con los usuarios de prueba** (Opción A del paso 3):

| Rol | Email | Contraseña |
|---|---|---|
| Paciente | `paciente@vitahome.com` | `Paciente2026!` |
| Profesional | `profesional@vitahome.com` | `Profesional2026!` |
| Coordinador | `coordinador@vitahome.com` | `Coordinador2026!` |
| Admin (y Superadmin) | `admin@vitahome.com` | `VitaHome2026!` |
| Contabilidad | `contabilidad@vitahome.com` | `Contabilidad2026!` |
| Auditor | `auditor@vitahome.com` | `Auditor2026!` |

> El profesional de prueba solo tiene agenda los **martes de 08:00 a
> 18:00** — para probar el flujo de solicitud elige un martes.

## Paso 6 — El cron (recordatorios, SLA, analítica, sesiones)

Los trabajos programados (12 jobs: recordatorios de citas, expiración de
pagos, semáforos SLA, salas de telemedicina, retención e integridad,
agregados analíticos, sesiones) corren con:

```bash
/c/xampp/php/php.exe /c/xampp/htdocs/VitaHome/scripts/cron.php
```

Para automatizarlo cada 15 minutos usa el **Programador de tareas de
Windows**: acción = `C:\xampp\php\php.exe`, argumento =
`C:\xampp\htdocs\VitaHome\scripts\cron.php`. (En desarrollo puedes
correrlo a mano cuando lo necesites — la pantalla Admin → Feature Flags
muestra la salud del cron.)

---

## Referencia rápida del proyecto

| Qué | Dónde |
|---|---|
| URL de la app | `http://localhost/VitaHome/public/index.php?route=auth/login` |
| Estado y changelog completo (v1.0 → v2.34) | [README.md](../README.md) |
| Backlog de lo que falta | [TAREAS.md](../TAREAS.md) |
| Arquitectura por dominios (10 documentos) | [docs/dominios/](dominios/) |
| Instalar la app en el celular (PWA) | [docs/GUIA_INSTALAR_APP.md](GUIA_INSTALAR_APP.md) |
| Suite E2E (292 checks) | `scripts/test_journey_e2e.php` |
| Regenerar íconos PWA | `scripts/generar_iconos.php` |
| Dump de BD para migrar | `database/vitahome_dump.sql` |

## Solución de problemas

| Síntoma | Causa | Solución |
|---|---|---|
| 403 al abrir la app | Falta `/public/` en la URL | Usa la URL completa del paso 5 |
| Acentos dañados (Ã©, Ã­...) | SQL pipeado sin utf8mb4 | Re-restaura el dump con `--default-character-set=utf8mb4` |
| "Access denied for user root" | Tu MySQL tiene contraseña | Ajusta `config/database.php` |
| Login rechaza todos | La BD no se restauró | Repite el paso 3 y corre el E2E |
| Los correos no llegan | Sin SMTP en local (esperado) | Se registran en la tabla `notificaciones_email` y en `storage/logs/mail.log` — ahí está p. ej. el enlace de verificación de un registro nuevo |
| Estilos viejos tras actualizar | Caché del service worker | Sube la constante `VERSION` en `public/sw.js` o borra el sitio en el navegador |
| Hora corrida en scripts CLI | Zona horaria del php.ini | Los scripts ya fijan America/Bogota; si creas scripts nuevos, fija la TZ |

## Para seguir desarrollando

- Rama de trabajo: **`develop`** (main está sincronizada al momento del
  traslado). Flujo sugerido: `feature/*` → `develop` → `main`.
- Cada fase nueva: migración SQL numerada en `database/migrations/`,
  servicio con permisos validados dentro, checks nuevos en el E2E, y
  changelog en el README (las reglas visuales: cero emojis en la UI,
  iconos SVG de `views/components/icon.php`).
- Antes de producción: SMTP real (`config/app.php`), HTTPS (la PWA lo
  exige), credenciales de BD propias, y subir `VERSION` del service
  worker en cada despliegue.
