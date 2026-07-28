<?php
// Test script for Seguimiento de Paciente
$cookieFile = __DIR__ . '/cookie_seguimiento.txt';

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

list($code, $html) = get('http://localhost/VitaHome/public/index.php?route=auth/login');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $html, $matches);
$csrf = $matches[1] ?? '';

post('http://localhost/VitaHome/public/index.php?route=auth/login', [
    'email' => 'paciente@vitahome.com',
    'password' => 'Paciente2026!',
    'csrf_token' => $csrf
]);

list($httpCode, $res) = get('http://localhost/VitaHome/public/index.php?route=paciente/solicitudes');
echo "HTTP Code GET solicitudes: $httpCode\n";
if ($httpCode == 500) {
    preg_match('/<h1[^>]*>(.*?)<\/h1>/s', $res, $m);
    echo "ERROR 1: " . trim(strip_tags($m[1] ?? '')) . "\n";
}

list($httpCode2, $res2) = get('http://localhost/VitaHome/public/index.php?route=paciente/solicitudes/detalle&id=1');
echo "HTTP Code GET detalle: $httpCode2\n";
if ($httpCode2 == 500) {
    preg_match('/<h1[^>]*>(.*?)<\/h1>/s', $res2, $m2);
    echo "ERROR 2: " . trim(strip_tags($m2[1] ?? '')) . "\n";
}
