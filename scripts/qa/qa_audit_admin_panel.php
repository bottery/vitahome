<?php
require 'core/Autoloader.php';
Core\Autoloader::register();

define('ROOT_PATH', dirname(__DIR__));

$BASE_URL = 'http://localhost/VitaHome/public/index.php';

function httpRequest($url, $method = 'GET', $data = null, $cookieFile = null, $isForm = false, $followRedirect = true) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, $followRedirect);
    curl_setopt($ch, CURLOPT_HEADER, true);
    
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data) {
            if ($isForm) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
            } else {
                $payload = json_encode($data);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            }
        }
    }
    
    if ($cookieFile) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $header = substr($response, 0, $headerSize);
    $body = substr($response, $headerSize);
    curl_close($ch);
    
    return ['code' => $httpCode, 'body' => $body, 'header' => $header];
}

$cfAdmin = __DIR__ . '/cookie_admin_audit.txt';
if(file_exists($cfAdmin)) unlink($cfAdmin);
function getCsrf($cookieFile, $url) {
    global $BASE_URL;
    $res = httpRequest($url, 'GET', null, $cookieFile);
    if (preg_match('/name="csrf_token"\s+value="([^"]+)"/', $res['body'], $matches)) return $matches[1];
    return '';
}
$csrfAdmin = getCsrf($cfAdmin, "$BASE_URL?route=auth/login");
httpRequest("$BASE_URL?route=auth/login", 'POST', ['email'=>'admin@vitahome.com','password'=>'VitaHome2026!','csrf_token'=>$csrfAdmin], $cfAdmin, true, true);

$routes = [
    'admin/dashboard',
    'admin/usuarios',
    'admin/configuracion',
    'admin/reportes',
    'admin/tickets',
    'admin/pagos',
    'admin/solicitudes',
    'admin/profesionales'
];

echo "============================================\n";
echo "VITA-HOME QA - ADMIN PANEL INTEGRATION AUDIT\n";
echo "============================================\n\n";

foreach ($routes as $r) {
    $res = httpRequest("$BASE_URL?route=$r", 'GET', null, $cfAdmin, false, true);
    $hasFatal = strpos($res['body'], 'Fatal error') !== false;
    $hasWarning = strpos($res['body'], 'Warning:') !== false;
    $hasNotice = strpos($res['body'], 'Notice:') !== false;
    
    echo "Ruta: $r\n";
    echo "  HTTP Code: {$res['code']}\n";
    echo "  Fatal: " . ($hasFatal ? 'SI' : 'NO') . "\n";
    echo "  Warning: " . ($hasWarning ? 'SI' : 'NO') . "\n";
    echo "  Notice: " . ($hasNotice ? 'SI' : 'NO') . "\n";
    echo "--------------------------------------------\n";
}
