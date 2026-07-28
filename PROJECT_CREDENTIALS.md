# 🔐 PROJECT_CREDENTIALS — VitaHome MVP

> **ADVERTENCIA DE SEGURIDAD**
> Este documento es de uso **EXCLUSIVAMENTE INTERNO** del equipo de desarrollo.
> **No** hace parte del producto final. **No** debe ser publicado en repositorios públicos. **No** debe exponerse al usuario final.

---

## 1. Usuarios del Sistema (Ambiente de Desarrollo/QA)

| Rol | Nombre | Email / Usuario | Contraseña | Estado | Observaciones |
|---|---|---|---|---|---|
| **SuperAdministrador** | Administrador Root | `admin@vitahome.com` | `Admin2026!` | Activo | Acceso total al panel de administración. |
| **Coordinador** | Laura Díaz Herrera | `coordinador@vitahome.com` | `Coordinador2026!` | Activo | Gestión de profesionales y validación de pagos (Usuario ID 4). |
| **Profesional** | Andrés Martínez Ruiz | `profesional@vitahome.com` | `Profesional2026!` | Activo | Médico domiciliario de prueba (Usuario ID 3). |
| **Paciente** | María García López | `paciente@vitahome.com` | `Paciente2026!` | Activo | Paciente con beneficiarios (Usuario ID 2). |

*(Nota: Las contraseñas están almacenadas como hash en la base de datos local; estas claves en texto plano corresponden únicamente a los datos insertados en `test_seeds.sql`).*

---

## 2. Credenciales Técnicas

| Servicio | Usuario / Clave | Referencia / Contraseña | URL / Host | Observaciones |
|---|---|---|---|---|
| **Base de Datos (MySQL)** | `root` | *(Vacío)* | `localhost` / `127.0.0.1` | Puerto 3306. Base de datos: `vitahome_db`. |
| **phpMyAdmin** | `root` | *(Vacío)* | `http://localhost/phpmyadmin/` | Gestión local de la BD XAMPP. |
| **Servidor Web Local** | N/A | N/A | `http://localhost/VitaHome/` | XAMPP Apache, puerto 80. |
| **Hosting Target** | TBD | TBD | cPanel (Producción) | Pendiente de asignación. |
| **GitHub** | TBD | TBD | Repositorio Privado | Configurado vía SSH/Token personal. |
| **SMTP (Envío de correos)** | TBD | TBD | TBD | Configurar previo a Producción. |
| **OpenAI / Claude / Gemini** | TBD | TBD | N/A | Credenciales de IA gestionadas externamente. |
| **Google Maps API** | TBD | TBD | N/A | Pendiente para cálculo BIFM (distancia de rutas). |

---

## 3. Ambientes

### Ambiente de Desarrollo (Local)
- **URL:** `http://localhost/VitaHome/`
- **DB:** `vitahome_db` (`root`@`localhost`)
- **Propósito:** Desarrollo activo, ejecución de scripts SQL locales, testing de backend/frontend en Windows.

### Ambiente de QA (Staging)
- **URL:** *(Pendiente de despliegue)*
- **DB:** *(Pendiente)*
- **Propósito:** Pruebas E2E, validación de Vertical Slices por QA VitaHome. Datos anonimizados y de prueba.

### Ambiente de Producción
- **URL:** *(Pendiente)*
- **DB:** *(Pendiente)*
- **Propósito:** Operación real del MCAI y BIFM. Pacientes reales.
- **Regla estricta:** **NUNCA mezclar credenciales de Producción con los ambientes de QA o Desarrollo.**

---

## 4. Historial

| Fecha | Usuario | Cambio realizado | Responsable |
|---|---|---|---|
| 2026-06-23 | PMO VitaHome | Creación oficial del documento centralizado de credenciales (Seeds MVP 1.0) | Juan (Director) |

---

## 5. Reglas de Seguridad

- 🚫 **No compartir fuera del equipo de desarrollo.**
- 🚫 **No subir al repositorio público (Añadir este archivo al `.gitignore` urgentemente).**
- 🔄 **Mantener el documento permanentemente actualizado.**
- 🔑 **Cambiar todas las credenciales base antes de pasar a Producción.**
- 🛑 **Nunca almacenar contraseñas reales de producción en texto plano, ni en este documento ni en ningún código del proyecto.**
