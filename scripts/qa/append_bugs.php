<?php
$file = 'c:/xampp/htdocs/VitaHome/BUG_REPORT.md';
$bugs = <<<EOT

---

### 🔴 BUG-037 — Formularios administrativos (Slice 6.2) con CSRF vacío e inoperables

**RESUMEN:**  
Los formularios de acciones administrativas ("Desactivar Usuario" y "Restablecer Contraseña") en la vista `views/admin/usuarios/show.php` utilizan `\Core\Session::get('csrf_token')` en lugar del helper oficial `\Core\Csrf::getToken()`. Dado que la clave interna del token es `_csrf_token`, el input oculto se renderiza vacío. Como consecuencia, el `CsrfMiddleware` bloquea de forma silenciosa el 100% de las transacciones (Reset, Auto-Bloqueo, DA-02).

**OBJETIVO:**  
Garantizar que las acciones de estado POST incluyan un token CSRF válido y puedan llegar al Controlador.

**ESTADO:** 🔴 **ABIERTO**

**SEVERIDAD:** 🔴 **Crítica**  
Justificación: Bloquea completamente la funcionalidad principal de Gestión de Usuarios para el SuperAdministrador. 

**RECOMENDACIÓN:**  
Reemplazar `\Core\Session::get('csrf_token')` por `\Core\Csrf::getToken()` o usar directamente el helper oficial `\Core\Csrf::tokenField()` en los formularios de la vista `show.php`.

---

### 🔴 BUG-038 — Mensajes Flash no se renderizan en el Drawer de Usuario

**RESUMEN:**  
La vista `views/admin/usuarios/show.php` intenta leer los mensajes de éxito o error utilizando `\Core\Session::has('flash_error')` y `\Core\Session::getFlash('flash_error')`. Sin embargo, la clase `Session` prefija automáticamente las claves con `_flash_`. Esto causa que ningún mensaje de error (incluyendo bloqueos DA-02, CSRF o Auto-bloqueo) ni mensaje de éxito (como la nueva contraseña temporal generada) sea visible para el administrador.

**OBJETIVO:**  
Asegurar que la retroalimentación de la interfaz de usuario se muestre correctamente.

**ESTADO:** 🔴 **ABIERTO**

**SEVERIDAD:** 🔴 **Crítica**  
Justificación: El restablecimiento de contraseña genera una clave criptográfica que se muestra por única vez a través del flash message. Al no renderizarse, el administrador nunca puede conocer la nueva clave, dejando al usuario bloqueado permanentemente. Además oculta los errores de CSRF del BUG-037.

**RECOMENDACIÓN:**  
Reemplazar las llamadas a `Session::has('flash_error')` y `Session::getFlash('flash_error')` por `Session::hasFlash('error')` y `Session::getFlash('error')` respectivamente (igual para success).

EOT;
file_put_contents($file, $bugs, FILE_APPEND);
echo "OK";
