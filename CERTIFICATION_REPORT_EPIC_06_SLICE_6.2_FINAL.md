# 📋 Certificación Funcional Definitiva — Epic 06 (Slice 6.2)

**Módulo:** Gestión de Usuarios (Centro de Control Administrativo)  
**Fecha de Retest Final:** 2026-06-25  
**Auditor:** QA VitaHome  

---

## 1. Alcance del Retest (HOTFIX_008)
Se verificó el funcionamiento integral del Vertical Slice tras la corrección en `AdminUsuariosController` para la obtención de la sesión del administrador (`BUG-039`) y el funcionamiento real de las mecánicas de seguridad (CSRF y Reglas de Negocio).

## 2. Dictamen Oficial

🔴 **REQUIERE NUEVO HOTFIX**

El HOTFIX_008 ha logrado que el **flujo del Backend opere al 100%**. Las actualizaciones, el token, y los registros en la tabla de auditoría ocurren de manera impecable. Sin embargo, el **proceso de redirección final rompe la experiencia**, ocultando el resultado mediante un falso HTTP 404, bloqueando el Módulo desde la perspectiva del usuario final.

## 3. Resolución de Defectos Previos
- ✅ **[BUG-039] Fatal Error:** Resuelto. El controlador inyecta la sesión a través de `\Core\Session::getUserId()`.
- ✅ **[BUG-037] Seguridad:** Resuelto. La protección contra ataques CSRF opera correctamente (incluyendo manipulación y Cross-Session).

## 4. Nuevo Defecto Detectado (Bloqueante)
- 🔴 **[BUG-040] Error 404 por Redirección con Querystring:** Al finalizar una acción exitosa, el controlador ordena: `$this->redirectWith("admin/usuarios/ver?id={\$id}", 'success', $mensaje);`.
Lamentablemente, el método de redirección interno de la aplicación (`Core\Response::redirect`) codifica automáticamente (usando `urlencode()`) toda la cadena. Al ser recibida por el Router en el siguiente GET, la cadena `$route` contiene caracteres URL codificados que no superan la expresión regular del framework (`/^[a-z0-9\-\/]+$/`). Esto desencadena una página 404 en lugar de cargar el perfil del usuario.

Como el mensaje de éxito (que contiene la **contraseña criptográfica temporal**) solo se muestra una vez, al renderizarse el 404 el mensaje se pierde por completo.

## 5. Instrucciones Finales de Hotfix (HOTFIX_009)
El equipo de desarrollo debe abordar el BUG-040 aplicando cualquiera de estas estrategias:

**Opción A (Controlador):** Cambiar la forma de redirigir para evitar pasar un querystring en el parámetro `$route` de `redirectWith`, tal vez añadiendo soporte en `Response::redirect()` para un array de parámetros extras.
**Opción B (Router):** Modificar el `Router` para que la validación de `route` pueda desprender limpiamente los querystrings o permitir el parseo estándar de PHP sobre `$_GET`.

Una vez corregida la redirección, el Slice 6.2 obtendrá de inmediato la certificación verde.
