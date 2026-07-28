<?php

require_once dirname(__DIR__) . '/core/Autoloader.php';
\Core\Autoloader::register();

// Mock Environment
$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest'; // Simular AJAX
$_SERVER['REQUEST_METHOD'] = 'GET';

// Init session but don't set user
\Core\Session::start();
$_SESSION = [];

$middleware = new \App\Middleware\AuthMiddleware();

ob_start();
$middleware->handle();
$output = ob_get_clean();

$status = http_response_code();

echo "Status Code: " . $status . "\n";
echo "Output: " . $output . "\n";

if ($status === 401 && strpos($output, 'success":false') !== false) {
    echo "[ÉXITO] BREAKPOINT-001 resuelto. Retorna 401 JSON en AJAX.\n";
} else {
    echo "[FALLO] No devolvió el JSON esperado.\n";
}
