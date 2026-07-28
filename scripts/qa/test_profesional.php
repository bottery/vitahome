<?php

$cookieFile = __DIR__ . '/cookie_prof.txt';

function get($url) {
    global $cookieFile;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    $html = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$httpCode, $html];
}

function post($url, $data) {
    global $cookieFile;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    $html = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$httpCode, $html];
}

echo "=== Testing Profesional Agenda ===\n";

// 1. Try to access without login
list($c1, $h1) = get('http://localhost/VitaHome/public/index.php?route=profesional/agenda');
echo "1. No login: $c1 (Expect 302 or 403)\n";

// 2. Login as Paciente
if (file_exists($cookieFile)) unlink($cookieFile);
list($c2, $h2) = get('http://localhost/VitaHome/public/index.php?route=auth/login');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $h2, $matches);
$csrf = $matches[1] ?? '';

post('http://localhost/VitaHome/public/index.php?route=auth/login', [
    'email' => 'paciente@vitahome.com',
    'password' => 'Paciente2026!',
    'csrf_token' => $csrf
]);

list($c3, $h3) = get('http://localhost/VitaHome/public/index.php?route=profesional/agenda');
echo "2. Paciente login: $c3 (Expect 403)\n";

// 3. Login as Profesional
if (file_exists($cookieFile)) unlink($cookieFile);
list($c4, $h4) = get('http://localhost/VitaHome/public/index.php?route=auth/login');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $h4, $matches);
$csrf = $matches[1] ?? '';

// Inject profesional in DB if missing for testing
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/Model.php';
require_once __DIR__ . '/app/models/BaseModel.php';
require_once __DIR__ . '/app/models/Profesional.php';
require_once __DIR__ . '/app/models/Solicitud.php';
require_once __DIR__ . '/app/services/ProfesionalService.php';

$config = require __DIR__ . '/config/app.php';
\Core\Database::getInstance(require __DIR__ . '/config/database.php');
$db = \Core\Database::getInstance();
$db->query("INSERT IGNORE INTO profesionales (id, usuario_id, total_atenciones, calificacion_promedio, disponible, acepta_nuevas_solicitudes) VALUES (1, 3, 0, 5.00, 1, 1)");

post('http://localhost/VitaHome/public/index.php?route=auth/login', [
    'email' => 'profesional@vitahome.com', 
    'password' => 'Profesional2026!',
    'csrf_token' => $csrf
]);

list($c5, $h5) = get('http://localhost/VitaHome/public/index.php?route=profesional/agenda');
echo "3. Profesional login (Agenda): $c5 (Expect 200)\n";
if ($c5 == 500) {
    echo "ERROR 500: \n" . strip_tags($h5) . "\n";
}

list($c6, $h6) = get('http://localhost/VitaHome/public/index.php?route=profesional/cita/detalle&id=999');
echo "4. Profesional login (Detalle Inexistente): $c6 (Expect 302 Redirect)\n";

echo "\n--- Service Layer Test ---\n";
$service = new \App\Services\ProfesionalService();
$res = $service->getAgenda(3);
if ($res['success']) {
    echo "Service Agenda Success! Data array keys: " . implode(', ', array_keys($res['data'])) . "\n";
} else {
    echo "Service Agenda Failed: " . print_r($res, true) . "\n";
}
