<?php
$file = 'c:/xampp/htdocs/VitaHome/BUG_REPORT.md';
$bugs = <<<EOT

---

### 🔴 BUG-043 — Warning PHP (Undefined array key) en Vista de Usuarios

**RESUMEN:**  
En el módulo de Gestión de Usuarios (`admin/usuarios`), el iterador de la tabla principal (`index.php`) invoca `\$user['id']` en la línea 23 para renderizar la columna del ID de usuario. Sin embargo, bajo un entorno estricto con `error_reporting(E_ALL)`, esto levanta un `Warning: Undefined array key "id"`. Aunque el query en `AdminUsuariosService` solicita la columna `u.id`, en algún punto del paso de variables entre PDO, el array multidimensional del Service y la Vista, la clave literal "id" se pierde o resulta indefinida, rompiendo el renderizado limpio del HTML.

**OBJETIVO:**  
Garantizar Zero Warnings (0% de errores Notice, Deprecated, Undefined index/key) en todas las vistas administrativas.

**ESTADO:** 🔴 **ABIERTO**

**SEVERIDAD:** 🟠 **Media**  
Justificación: No produce caída total del sistema (HTTP 500) ni vulnerabilidad de base de datos, pero inyecta trazas PHP en la Interfaz de Usuario y rompe los estándares de calidad del software en producción (Sprint de Estabilización).

**RECOMENDACIÓN:**  
Revisar `AdminUsuariosService::getUsuariosPaginated()`. Verificar si `u.id` está siendo sobrescrito o si el array retornado por PDO no posee la clave "id" debido a una aliasing faltante. Confirmar que el array devuelto cumpla estructuralmente con el contrato esperado por `views/admin/usuarios/index.php`.
EOT;
file_put_contents($file, $bugs, FILE_APPEND);
echo "OK";
