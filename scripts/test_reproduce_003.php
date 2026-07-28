<?php
require_once __DIR__ . '/../core/Autoloader.php';
\Core\Autoloader::register();

// Simulamos que $safe_return_url llega contaminado a la vista
$payload = '"><script>alert(document.cookie)</script>';
$data = [
    'code' => 404,
    'message' => 'Not Found',
    'safe_return_url' => $payload
];

$output = \Core\View::renderToString('errors/404', $data);

if (strpos($output, 'href=""><script>alert(document.cookie)</script>"') !== false) {
    echo "[VULNERABLE] El payload XSS se imprimió directamente sin escape en el atributo href.\n";
} else {
    echo "[SEGURO] El payload fue escapado o no se imprimió.\n";
}
