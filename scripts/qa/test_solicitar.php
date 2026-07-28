<?php
// Test script for GET /paciente/solicitar
$cookieFile = __DIR__ . '/cookie.txt';

if (file_exists($cookieFile)) unlink($cookieFile);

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
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    $html = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$httpCode, $html];
}

// 1. Get Login Page for CSRF
list($code, $html) = get('http://localhost/VitaHome/public/index.php?route=auth/login');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $html, $matches);
$csrf = $matches[1] ?? '';

// 2. Login
post('http://localhost/VitaHome/public/index.php?route=auth/login', [
    'email' => 'paciente@vitahome.com',
    'password' => 'Paciente2026!',
    'csrf_token' => $csrf
]);

// 3. GET /paciente/solicitar
list($httpCode, $res) = get('http://localhost/VitaHome/public/index.php?route=paciente/solicitar');

echo "HTTP Code GET: $httpCode\n";

if ($httpCode == 500) {
    echo "Error: 500 Internal Server Error\n";
    echo substr($res, 0, 500); // Print first 500 chars of response
}

// 4. Test POST
// get new csrf from the page we just visited
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $res, $matches2);
$newCsrf = $matches2[1] ?? '';

// Create Request
list($postCode, $postRes) = post('http://localhost/VitaHome/public/index.php?route=paciente/solicitudes/crear', [
    'profesional_id' => 1,
    'especialidad_id' => 1, 
    'modalidad_id' => 1, 
    'direccion_id' => 1,
    'fecha_solicitud' => '2026-06-30',
    'hora_inicio' => '10:00',
    'hora_fin' => '11:00',
    'motivo_consulta' => 'Dolor de cabeza fuerte',
    'csrf_token' => $newCsrf
]);

echo "HTTP Code POST: $postCode\n";
if ($postCode == 500) {
    echo "Error POST: 500 Internal Server Error\n";
    echo $postRes; 
}

