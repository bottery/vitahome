<?php
require_once __DIR__ . '/../core/Autoloader.php';
\Core\Autoloader::register();

echo "==============================================\n";
echo "TEST BREAKPOINT-003: The XSS Vector\n";
echo "==============================================\n\n";

// --- ESCENARIO A: safe_return_url válido ---
$validUrl = '/paciente/dashboard?id=5';
$dataA = [
    'code' => 404,
    'message' => 'Not Found',
    'safe_return_url' => $validUrl,
    'dashboard_url' => '/auth/login'
];
$outputA = \Core\View::renderToString('errors/404', $dataA);

echo "--- ESCENARIO A: safe_return_url válido ---\n";
if (strpos($outputA, 'href="' . $validUrl . '"') !== false) {
    echo "[ÉXITO] El enlace válido se generó correctamente.\n";
} else {
    echo "[FALLO] El enlace válido no se encuentra intacto en el HTML.\n";
}

// --- ESCENARIO B: safe_return_url manipulado con payload XSS ---
$maliciousPayload = '"><script>alert(1)</script>';
$dataB = [
    'code' => 404,
    'message' => 'Not Found',
    'safe_return_url' => $maliciousPayload,
    'dashboard_url' => '/auth/login'
];
$outputB = \Core\View::renderToString('errors/404', $dataB);

echo "\n--- ESCENARIO B: safe_return_url manipulado ---\n";
if (strpos($outputB, 'href=""><script>alert(1)</script>"') !== false) {
    echo "[FALLO / VULNERABLE] El payload se renderizó de forma insegura y rompió el HTML.\n";
} else {
    // Check if it's escaped
    $escapedPayload = \Core\View::eAttr($maliciousPayload);
    if (strpos($outputB, 'href="' . $escapedPayload . '"') !== false) {
        echo "[ÉXITO] El payload malicioso fue escapado correctamente.\n";
        echo "        Output renderizado: href=\"$escapedPayload\"\n";
    } else {
        echo "[ERROR] El payload no fue encontrado ni en su forma original ni escapada.\n";
    }
}

echo "\n==============================================\n";
echo "VALIDACIÓN FINALIZADA.\n";
echo "==============================================\n";
