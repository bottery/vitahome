<?php
$cookieFile = __DIR__ . '/cookie_coord.txt';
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
    $html = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$httpCode, $html];
}

list($code, $html) = get('http://localhost/VitaHome/public/index.php?route=auth/login');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $html, $matches);
$csrf = $matches[1] ?? '';

// Login Coordinador
post('http://localhost/VitaHome/public/index.php?route=auth/login', [
    'email' => 'coordinador@vitahome.com',
    'password' => 'Coordinador2026!',
    'csrf_token' => $csrf
]);

echo "=== Coordinador Tests ===\n";
list($c1, $r1) = get('http://localhost/VitaHome/public/index.php?route=coordinador/dashboard');
echo "Dashboard: \$c1\\n"; if ($c1 == 500) echo strip_tags($r1);

list($c2, $r2) = get('http://localhost/VitaHome/public/index.php?route=coordinador/bandeja');
echo "Bandeja: $c2\n";

list($c3, $r3) = get('http://localhost/VitaHome/public/index.php?route=coordinador/alertas');
echo "Alertas: $c3\n";

list($c4, $r4) = get('http://localhost/VitaHome/public/index.php?route=coordinador/asignar&id=1');
echo "Asignar (GET): $c4\n";

// Test Security: Login as Paciente
if (file_exists($cookieFile)) unlink($cookieFile);
list($code, $html) = get('http://localhost/VitaHome/public/index.php?route=auth/login');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $html, $matches);
$csrf = $matches[1] ?? '';
post('http://localhost/VitaHome/public/index.php?route=auth/login', [
    'email' => 'paciente@vitahome.com',
    'password' => 'Paciente2026!',
    'csrf_token' => $csrf
]);

echo "\n=== Security Tests (Paciente) ===\n";
list($c5, $r5) = get('http://localhost/VitaHome/public/index.php?route=coordinador/dashboard');
echo "Dashboard (Paciente): $c5\n"; // Should be 403 or redirect 302

