<?php
$file = 'c:/xampp/htdocs/VitaHome/BUG_REPORT.md';
$bugs = <<<EOT

---
**ACTUALIZACIÓN 2026-06-25 (Retest HOTFIX_011):**  
El HOTFIX_011 intentó solventar la incidencia añadiendo un alias (`AS id`) explícito en la consulta PDO de `AdminUsuariosService`. Sin embargo, durante el retest se confirmó que la vista sigue recibiendo iteraciones sin llaves (arrojando múltiples Warnings PHP: `Undefined array key "id"`, `"nombre"`, `"apellido"`).  
**Dictamen QA:** El defecto sigue activo en frontend y bloquea la certificación.
EOT;
file_put_contents($file, $bugs, FILE_APPEND);
echo "OK";
