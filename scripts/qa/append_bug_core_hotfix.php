<?php
$file = 'c:/xampp/htdocs/VitaHome/BUG_REPORT.md';
$content = file_get_contents($file);
$content = str_replace(
    '**ESTADO:** 🔴 **ABIERTO**',
    '**ESTADO:** ✅ **CERRADO (CORE HOTFIX 001)**',
    $content
);
$content = str_replace(
    '### 🔴 BUG-040 — Redirección 404 en AdminUsuariosController',
    '### ✅ BUG-040 — Redirección 404 en AdminUsuariosController',
    $content
);
file_put_contents($file, $content);

$bugs = <<<EOT

---

### 🟢 UPDATE CORE HOTFIX 001 (2026-06-25)
- **BUG-040:** ✅ RESUELTO DEFINITIVAMENTE. El framework separa correctamente la ruta principal de los querystrings antes de pasarlos por el `urlencode()`. Esto asegura la interoperabilidad con la expresión regular del enrutador central y previene el descarte de mensajes de sesión.
EOT;
file_put_contents($file, $bugs, FILE_APPEND);
echo "OK";
