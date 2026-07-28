<?php
$file = 'c:/xampp/htdocs/VitaHome/BUG_REPORT.md';
$content = file_get_contents($file);
$content = str_replace(
    '**ESTADO:** 🔴 **ABIERTO**',
    '**ESTADO:** ✅ **CERRADO (HOTFIX_008)**',
    $content
);
$content = str_replace(
    '### 🔴 BUG-039 — Fatal Error en AdminUsuariosController (Método id() indefinido)',
    '### ✅ BUG-039 — Fatal Error en AdminUsuariosController (Método id() indefinido)',
    $content
);
file_put_contents($file, $content);

$bugs = <<<EOT

---

### 🔴 BUG-040 — Redirección 404 en AdminUsuariosController

**RESUMEN:**  
Al resolverse el BUG-037 y BUG-039, las solicitudes POST completan su ciclo de éxito y llaman a la redirección de controlador. Sin embargo, el método `Response::redirect` internamente hace `urlencode(\$route)`. Como la ruta ingresada incluye querystrings (`admin/usuarios/ver?id=3`), se codifica todo el string, provocando que en el siguiente request el Router intente validar `route=admin/usuarios/ver?id=3` contra la expresión regular `/^[a-z0-9\-\/]+$/`. Esto resulta en un fallo inmediato y muestra la vista 404 Página No Encontrada, ocultando el mensaje flash y perdiendo para siempre la contraseña generada.

**OBJETIVO:**  
Redirigir correctamente al Drawer del usuario conservando el mensaje Flash, sin romper el Router.

**ESTADO:** 🔴 **ABIERTO**

**SEVERIDAD:** 🔴 **Crítica**  
Justificación: Tras restablecer la contraseña exitosamente, el administrador es enviado a una página de error 404, por lo que nunca puede visualizar la contraseña temporal y el usuario modificado queda bloqueado.

**RECOMENDACIÓN:**  
Solucionar la manera en que el Controlador `AdminUsuariosController` pasa los parámetros al método `redirectWith()`, o extender el sistema de `Router`/`Response` para tolerar y reconstruir los querystrings de forma nativa.
EOT;
file_put_contents($file, $bugs, FILE_APPEND);
echo "OK";
