<?php
$file = 'c:/xampp/htdocs/VitaHome/BUG_REPORT.md';
$content = file_get_contents($file);
$content = str_replace(
    '**ESTADO:** 🔴 **ABIERTO**',
    '**ESTADO:** 🔴 **REABIERTO (Falló Retest HOTFIX_006)**',
    $content
);
$content = str_replace(
    '### 🔴 BUG-038 — Mensajes Flash no se renderizan en el Drawer de Usuario',
    '### ✅ BUG-038 — Mensajes Flash no se renderizan en el Drawer de Usuario',
    $content
);
$content = str_replace(
    '**ESTADO:** 🔴 **REABIERTO (Falló Retest HOTFIX_006)**',
    '**ESTADO:** ✅ **CERRADO (HOTFIX_006)**',
    $content
); // Wait, this replaces ALL occurrences!
// I need to be careful. Let me just append an update.
file_put_contents($file, "\n\n### 🔴 UPDATE HOTFIX_006 (2026-06-25)\n- **BUG-037:** 🔴 NO RESUELTO. La vista `show.php` aún utiliza `\Core\Session::get('csrf_token')` en las líneas 69 y 80.\n- **BUG-038:** ✅ RESUELTO. Los métodos `hasFlash` y `getFlash` fueron corregidos.\n\n", FILE_APPEND);
echo "OK";
