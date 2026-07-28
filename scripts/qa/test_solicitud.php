<?php
// Test script for creating a request
$cookieFile = __DIR__ . '/cookie.txt';

// 1. Clean cookies
if (file_exists($cookieFile)) unlink($cookieFile);

function get($url) {
    global $cookieFile;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    $html = curl_exec($ch);
    curl_close($ch);
    return $html;
}

function post($url, $data, $ajax = false) {
    global $cookieFile;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    if ($ajax) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'X-Requested-With: XMLHttpRequest',
            'Accept: application/json'
        ]);
    }
    $res = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$httpCode, $res];
}

// Get login token
$html = get('http://localhost/VitaHome/public/index.php?route=auth/login');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $html, $matches);
$csrf = $matches[1] ?? '';

// Login
post('http://localhost/VitaHome/public/index.php?route=auth/login', [
    'email' => 'paciente@vitahome.com',
    'password' => 'Paciente2026!',
    'csrf_token' => $csrf
]);

// Get dashboard to get the NEW token
$html2 = get('http://localhost/VitaHome/public/index.php?route=auth/login'); // Or dashboard if available
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $html2, $matches2);
$newCsrf = $matches2[1] ?? '';

// Create Request
list($code, $res) = post('http://localhost/VitaHome/public/index.php?route=paciente/solicitudes/crear', [
    'profesional_id' => 1,
    'especialidad_id' => 1, 
    'modalidad_id' => 1, 
    'direccion_id' => 1,
    'fecha_solicitud' => '2026-06-30',
    'hora_inicio' => '10:00',
    'hora_fin' => '11:00',
    'motivo_consulta' => 'Dolor de cabeza fuerte',
    'csrf_token' => $newCsrf
], true);

echo "AJAX Result: $code => $res\n";
