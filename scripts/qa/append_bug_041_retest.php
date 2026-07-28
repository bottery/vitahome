<?php
$file = 'c:/xampp/htdocs/VitaHome/BUG_REPORT.md';
$content = file_get_contents($file);
$content = str_replace(
    '**ESTADO:** 🔴 **ABIERTO**',
    '**ESTADO:** ✅ **CERRADO (HOTFIX_010)**',
    $content
);
$content = str_replace(
    '### 🔴 BUG-041 — Fatal Error SQL en Paginación de Solicitudes (Búsqueda)',
    '### ✅ BUG-041 — Fatal Error SQL en Paginación de Solicitudes (Búsqueda)',
    $content
);
file_put_contents($file, $content);
echo "OK";
