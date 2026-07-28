<?php
require_once __DIR__ . '/../core/Autoloader.php';
\Core\Autoloader::register();

echo "==============================================\n";
echo "RELIABILITY REVIEW: BREAKPOINT-003 XSS\n";
echo "==============================================\n\n";

$payloads = [
    'Original War Room' => '"><script>alert(document.cookie)</script>',
    'Single Quotes' => '\'><script>alert(1)</script>',
    'Double Quotes' => '"" onclick="alert(1)"',
    'HTML Escape Bypass' => 'javascript:alert(1)',
    'UTF-8 Payload' => '"><script>alert("áéíóú")</script>',
    'Long URL' => str_repeat('a', 2000) . '"><script>alert(1)</script>',
    'Special Chars' => '`~!@#$%^&*()_+-=[]{}|;:\',./<>?'
];

$failed = false;

foreach ($payloads as $name => $payload) {
    echo "--- Test: $name ---\n";
    $data = [
        'code' => 404,
        'message' => 'Not Found',
        'safe_return_url' => $payload,
        'dashboard_url' => '/auth/login'
    ];
    
    $output = \Core\View::renderToString('errors/404', $data);
    
    // Check if the exact payload exists unescaped (this would break HTML if it has quotes)
    if (strpos($output, 'href="' . $payload . '"') !== false && strpos($payload, '"') !== false) {
        echo "[VULNERABLE] El payload rompió el atributo href: $name\n";
        $failed = true;
    } else {
        // Since we used eAttr(), let's check what it actually outputted
        $escaped = \Core\View::eAttr($payload);
        if (strpos($output, 'href="' . $escaped . '"') !== false) {
            echo "[SEGURO] Payload escapado correctamente.\n";
        } else {
            echo "[ADVERTENCIA] El payload no se encontró en la salida esperada.\n";
        }
    }
}

// Evaluate javascript: pseudo protocol which eAttr() does NOT filter
echo "\n--- Análisis de javascript: pseudo protocol ---\n";
$jsPayloadOutput = \Core\View::renderToString('errors/404', [
    'code' => 404,
    'message' => 'Not Found',
    'safe_return_url' => 'javascript:alert(1)',
    'dashboard_url' => '/auth/login'
]);

if (strpos($jsPayloadOutput, 'href="javascript:alert(1)"') !== false) {
    echo "[HALLAZGO] El protocolo javascript: NO es filtrado por eAttr().\n";
    echo "           Esto podría ejecutar JS si el usuario hace clic.\n";
} else {
    echo "[SEGURO] El protocolo javascript: es neutralizado.\n";
}

if ($failed) {
    echo "\n[RESULTADO GLOBAL] FALLO. La vista sigue vulnerable a ruptura de atributos.\n";
} else {
    echo "\n[RESULTADO GLOBAL] ÉXITO. Ningún payload logró romper la estructura HTML.\n";
}
