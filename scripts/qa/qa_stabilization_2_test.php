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

$results = [];
function addResult($id, $desc, $status) {
    global $results;
    $results[] = compact('id', 'desc', 'status');
    echo "$id | $status | $desc\n";
}

echo "============================================\n";
echo "VITA-HOME QA - SPRINT ESTABILIZACIÓN 2.0\n";
echo "============================================\n\n";

$cfAdmin = __DIR__ . '/cookie_admin_stab2.txt';
if(file_exists($cfAdmin)) unlink($cfAdmin);
function getCsrf($cookieFile, $url) {
    global $BASE_URL;
    $res = httpRequest($url, 'GET', null, $cookieFile);
    if (preg_match('/name="csrf_token"\s+value="([^"]+)"/', $res['body'], $matches)) return $matches[1];
    return '';
}

// 1. REGRESIÓN LOGIN Y ROLES
$csrfAdmin = getCsrf($cfAdmin, "$BASE_URL?route=auth/login");
$resLogin = httpRequest("$BASE_URL?route=auth/login", 'POST', ['email'=>'admin@vitahome.com','password'=>'VitaHome2026!','csrf_token'=>$csrfAdmin], $cfAdmin, true, true);
addResult('TC-REG-LOGIN', 'Regresión Login Admin', $resLogin['code'] == 200 ? 'PASÓ' : 'FALLÓ');

function checkErrors($html) {
    $errors = [
        '<b>Notice</b>', 
        '<b>Warning</b>', 
        '<b>Deprecated</b>', 
        'Undefined array key', 
        'Undefined variable', 
        'Undefined index', 
        'Trying to access array offset', 
        '<b>Fatal error</b>', 
        'SQLSTATE'
    ];
    foreach($errors as $e) {
        // Simple case insensitive check
        if (stripos($html, $e) !== false) {
            $pos = stripos($html, $e);
            return $e . ' Context: ' . substr($html, max(0, $pos - 20), 100);
        }
    }
    return false;
}

$routesToTest = [
    'TC-DASH' => 'admin/dashboard',
    'TC-USR'  => 'admin/usuarios',
    'TC-SOL'  => 'admin/solicitudes'
];

// Fetch one ID for usuarios and solicitudes to test the 'ver' endpoints
$db = new \PDO("mysql:host=127.0.0.1;dbname=vitahome_db;charset=utf8mb4", "root", "");
$userId = $db->query("SELECT id FROM usuarios LIMIT 1")->fetchColumn();
if ($userId) $routesToTest['TC-USR-VER'] = "admin/usuarios/ver&id=$userId";

$solId = $db->query("SELECT id FROM solicitudes LIMIT 1")->fetchColumn();
if ($solId) $routesToTest['TC-SOL-VER'] = "admin/solicitudes/ver&id=$solId";

foreach ($routesToTest as $id => $route) {
    $res = httpRequest("$BASE_URL?route=$route", 'GET', null, $cfAdmin, false, true);
    
    // Check HTTP 500
    if ($res['code'] >= 500) {
        addResult($id . '-500', "Ruta $route - HTTP 500", 'FALLÓ');
    } else {
        addResult($id . '-500', "Ruta $route - Sin HTTP 500", 'PASÓ');
    }
    
    // Check PHP Errors
    $err = checkErrors($res['body']);
    if ($err) {
        addResult($id . '-PHP', "Ruta $route - Libre de errores PHP", 'FALLÓ - ' . $err);
    } else {
        addResult($id . '-PHP', "Ruta $route - Libre de errores PHP", 'PASÓ');
    }
    
    // Check Sidebar layout structure
    if (strpos($res['body'], 'app__sidebar') === false) {
        addResult($id . '-SIDEBAR', "Ruta $route - Sidebar renderizado", 'FALLÓ');
    } else {
        addResult($id . '-SIDEBAR', "Ruta $route - Sidebar renderizado", 'PASÓ');
    }
}

// Check CSRF on an action
$resUsu = httpRequest("$BASE_URL?route=admin/usuarios", 'GET', null, $cfAdmin, false, true);
if (preg_match('/name="csrf_token"\s+value="([^"]+)"/', $resUsu['body'], $matches)) {
    addResult('TC-REG-CSRF', 'Regresión CSRF token renderizado', 'PASÓ');
} else {
    addResult('TC-REG-CSRF', 'Regresión CSRF token renderizado', 'FALLÓ');
}

echo "\nRESUMEN EJECUCIÓN:\n";
$passed = count(array_filter($results, fn($r) => $r['status'] === 'PASÓ'));
$failed = count(array_filter($results, fn($r) => strpos($r['status'], 'FALLÓ') !== false));
echo "Total: " . count($results) . " | PASÓ: $passed | FALLÓ: $failed\n";
