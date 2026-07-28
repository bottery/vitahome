<?php
$file = 'c:/xampp/htdocs/VitaHome/BUG_REPORT.md';
$bugs = <<<EOT

---

### 🔴 BUG-039 — Fatal Error en AdminUsuariosController (Método id() indefinido)

**RESUMEN:**  
Al corregir el BUG-037 (CSRF), las solicitudes `POST` ahora logran llegar al `AdminUsuariosController`. Sin embargo, tanto el método `toggleStatus` como `resetPassword` intentan obtener el ID del administrador ejecutando `SessionHelper::id()`. Dicho método no existe en `App\Helpers\SessionHelper`, resultando en un `HTTP 500 Fatal Error: Uncaught Error: Call to undefined method App\Helpers\SessionHelper::id()`.

**OBJETIVO:**  
Obtener el ID del usuario autenticado correctamente para procesar la regla de Anti-Autobloqueo y registro de Auditoría.

**ESTADO:** 🔴 **ABIERTO**

**SEVERIDAD:** 🔴 **Crítica**  
Justificación: Genera un HTTP 500 (pantalla de error en modo debug o blank page en prod), rompiendo por completo las dos acciones principales del Panel de Gestión de Usuarios.

**RECOMENDACIÓN:**  
Reemplazar `SessionHelper::id()` por `\Core\Session::getUserId()` (o implementar el método `id()` correspondiente en el `SessionHelper` que actúe como wrapper).
EOT;
file_put_contents($file, $bugs, FILE_APPEND);
echo "OK";
