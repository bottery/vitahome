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
echo "VITA-HOME QA - HOTFIX 011 RETEST\n";
echo "============================================\n\n";

$cfAdmin = __DIR__ . '/cookie_admin_hf11.txt';
if(file_exists($cfAdmin)) unlink($cfAdmin);

function getCsrf($cookieFile, $url) {
    global $BASE_URL;
    $res = httpRequest($url, 'GET', null, $cookieFile);
    if (preg_match('/name="csrf_token"\s+value="([^"]+)"/', $res['body'], $matches)) return $matches[1];
    return '';
}

// Login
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
        if (stripos($html, $e) !== false) {
            $pos = stripos($html, $e);
            file_put_contents(__DIR__.'/debug_warning.html', substr($html, max(0, $pos - 500), 1000));
            return $e . ' Context: ' . substr($html, max(0, $pos - 20), 100);
        }
    }
    return false;
}

$db = new \PDO("mysql:host=127.0.0.1;dbname=vitahome_db;charset=utf8mb4", "root", "");
$userId = $db->query("SELECT id FROM usuarios WHERE email != 'admin@vitahome.com' LIMIT 1")->fetchColumn();

// 1. Usuarios Listado
$resUsu = httpRequest("$BASE_URL?route=admin/usuarios", 'GET', null, $cfAdmin, false, true);
file_put_contents(__DIR__.'/temp_usuarios.html', $resUsu['body']);
$errUsu = checkErrors($resUsu['body']);
addResult('TC-USR-LIST', 'Usuarios Listado - Sin Errores PHP', $errUsu ? "FALLÓ - $errUsu" : 'PASÓ');

// Contrato
$service = new \App\Services\AdminUsuariosService();
$pag = $service->getUsuariosPaginated(1, 1);
$item = $pag['data'][0] ?? [];
$contratoPasado = isset($item['id'], $item['nombre'], $item['apellido'], $item['email'], $item['rol_nombre'], $item['activo']);
addResult('TC-USR-CONT', 'Usuarios Listado - Contrato (id, nombre, etc)', $contratoPasado ? 'PASÓ' : 'FALLÓ');

// 2. Usuarios Detalle
$resDet = httpRequest("$BASE_URL?route=admin/usuarios/ver&id=$userId", 'GET', null, $cfAdmin, false, true);
$errDet = checkErrors($resDet['body']);
addResult('TC-USR-DET', 'Usuarios Detalle - Sin Errores PHP', $errDet ? "FALLÓ - $errDet" : 'PASÓ');

// 3. Reset Password
$csrfDet = '';
if (preg_match('/name="csrf_token"\s+value="([^"]+)"/', $resDet['body'], $matches)) {
    $csrfDet = $matches[1];
}
$resRes = httpRequest("$BASE_URL?route=admin/usuarios/reset", 'POST', ['id' => $userId, 'csrf_token' => $csrfDet], $cfAdmin, true, true);
$errRes = checkErrors($resRes['body']);
addResult('TC-USR-RES', 'Usuarios Reset Password', strpos($resRes['body'], 'Contraseña temporal') !== false && !$errRes ? 'PASÓ' : 'FALLÓ');

// 4. Toggle Status (Activar/Desactivar)
$resTog = httpRequest("$BASE_URL?route=admin/usuarios/toggle", 'POST', ['id' => $userId, 'csrf_token' => $csrfDet], $cfAdmin, true, true);
$errTog = checkErrors($resTog['body']);
addResult('TC-USR-TOG', 'Usuarios Activar/Desactivar', !$errTog && strpos($resTog['body'], 'exitosamente') !== false ? 'PASÓ' : 'FALLÓ');

// 5. Regresión Dashboard
$resDash = httpRequest("$BASE_URL?route=admin/dashboard", 'GET', null, $cfAdmin, false, true);
$errDash = checkErrors($resDash['body']);
addResult('TC-REG-DASH', 'Regresión Dashboard - Sin Errores', $errDash ? "FALLÓ - $errDash" : 'PASÓ');

// 6. Regresión Solicitudes
$resSol = httpRequest("$BASE_URL?route=admin/solicitudes", 'GET', null, $cfAdmin, false, true);
$errSol = checkErrors($resSol['body']);
addResult('TC-REG-SOL', 'Regresión Solicitudes - Sin Errores', $errSol ? "FALLÓ - $errSol" : 'PASÓ');

// 7. Regresión Sidebar
addResult('TC-REG-SIDE', 'Regresión Sidebar renderizado', strpos($resUsu['body'], 'app__sidebar') !== false ? 'PASÓ' : 'FALLÓ');

echo "\nRESUMEN EJECUCIÓN:\n";
$passed = count(array_filter($results, fn($r) => $r['status'] === 'PASÓ'));
$failed = count(array_filter($results, fn($r) => strpos($r['status'], 'FALLÓ') !== false));
echo "Total: " . count($results) . " | PASÓ: $passed | FALLÓ: $failed\n";
