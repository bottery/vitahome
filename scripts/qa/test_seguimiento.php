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

// 3. GET /paciente/solicitudes
list($httpCode, $res) = get('http://localhost/VitaHome/public/index.php?route=paciente/solicitudes');
echo "HTTP Code GET solicitudes: $httpCode\n";
if ($httpCode == 500) {
    echo "Error 500:\n";
    echo "";
}

// 4. GET /paciente/solicitudes/detalle?id=1
list($httpCode2, $res2) = get('http://localhost/VitaHome/public/index.php?route=paciente/solicitudes/detalle&id=1');
echo "HTTP Code GET detalle: $httpCode2\n";
if ($httpCode2 == 500) {
    echo "Error 500:\n";
    echo substr(strip_tags($res2), 0, 500) . "\n";
}

// 5. Test another patient's request (assuming ID 99 doesn't belong to them)
list($httpCode3, $res3) = get('http://localhost/VitaHome/public/index.php?route=paciente/solicitudes/detalle&id=999');
echo "HTTP Code GET detalle (cross-access): $httpCode3\n";


