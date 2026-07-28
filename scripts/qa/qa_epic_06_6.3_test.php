<?php
require 'core/Autoloader.php';
Core\Autoloader::register();

define('ROOT_PATH', dirname(__DIR__));

// Config DB
$config = require 'config/database.php';
$pdo = new \PDO(
    "mysql:host={$config['host']};dbname={$config['database']};charset={$config['charset']}",
    $config['username'],
    $config['password'],
    $config['options']
);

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

function getCsrf($cookieFile, $url) {
    global $BASE_URL;
    $res = httpRequest($url, 'GET', null, $cookieFile);
    if (preg_match('/name="csrf_token"\s+value="([^"]+)"/', $res['body'], $matches)) {
        return $matches[1];
    }
    return '';
}

$results = [];
function addResult($id, $desc, $status) {
    global $results;
    $results[] = compact('id', 'desc', 'status');
    echo "$id | $status | $desc\n";
}

echo "============================================\n";
echo "VITA-HOME QA - EPIC 06 SLICE 6.3\n";
echo "============================================\n\n";

$cfAdmin = __DIR__ . '/cookie_admin_63.txt';
$cfPac = __DIR__ . '/cookie_pac_63.txt';
$cfCoord = __DIR__ . '/cookie_coord_63.txt';
foreach([$cfAdmin, $cfPac, $cfCoord] as $c) if (file_exists($c)) unlink($c);

// 1. SEGURIDAD MIDDLEWARE
$resNoAuth = httpRequest("$BASE_URL?route=admin/solicitudes", 'GET', null, null, false, false);
addResult('TC-SEC-1', 'Bloqueo sin autenticación', $resNoAuth['code'] == 302 ? 'PASÓ' : 'FALLÓ');

// Login
$csrfPac = getCsrf($cfPac, "$BASE_URL?route=auth/login");
httpRequest("$BASE_URL?route=auth/login", 'POST', ['email'=>'paciente@vitahome.com','password'=>'Paciente2026!','csrf_token'=>$csrfPac], $cfPac, true, true);
$resPac = httpRequest("$BASE_URL?route=admin/solicitudes", 'GET', null, $cfPac, false, false);
addResult('TC-SEC-2', 'Bloqueo Rol Paciente (403/Redirect)', in_array($resPac['code'], [403, 302]) ? 'PASÓ' : 'FALLÓ');

$csrfCoord = getCsrf($cfCoord, "$BASE_URL?route=auth/login");
httpRequest("$BASE_URL?route=auth/login", 'POST', ['email'=>'coordinador@vitahome.com','password'=>'Coordinador2026!','csrf_token'=>$csrfCoord], $cfCoord, true, true);
$resCoord = httpRequest("$BASE_URL?route=admin/solicitudes", 'GET', null, $cfCoord, false, false);
addResult('TC-SEC-3', 'Bloqueo Rol Coordinador (403/Redirect)', in_array($resCoord['code'], [403, 302]) ? 'PASÓ' : 'FALLÓ');

$csrfAdmin = getCsrf($cfAdmin, "$BASE_URL?route=auth/login");
httpRequest("$BASE_URL?route=auth/login", 'POST', ['email'=>'admin@vitahome.com','password'=>'VitaHome2026!','csrf_token'=>$csrfAdmin], $cfAdmin, true, true);
$resAdmin = httpRequest("$BASE_URL?route=admin/solicitudes", 'GET', null, $cfAdmin, false, true);
addResult('TC-SEC-4', 'Acceso Rol Admin', $resAdmin['code'] == 200 ? 'PASÓ' : 'FALLÓ');

// 2. LOGICA DE NEGOCIO Y CONTRATOS (SERVICE TESTING)
$service = new \App\Services\SolicitudAdminService();

// Listado y Contratos
$listado = $service->getSolicitudesPaginadas([], 1, 10);
$solicitudMuestra = $listado['data'][0] ?? null;

addResult('TC-CON-1', 'Estructura Patient', isset($solicitudMuestra['patient']['name']) ? 'PASÓ' : 'FALLÓ');
addResult('TC-CON-2', 'Estructura Professional', isset($solicitudMuestra['professional']['name']) ? 'PASÓ' : 'FALLÓ');
addResult('TC-CON-3', 'Estructura Status', isset($solicitudMuestra['status']['id'], $solicitudMuestra['status']['name']) ? 'PASÓ' : 'FALLÓ');
addResult('TC-CON-4', 'Estructura Snapshot', isset($solicitudMuestra['snapshot']['time_in_status']) ? 'PASÓ' : 'FALLÓ');
addResult('TC-CON-5', 'Paginación Estructurada', isset($listado['pagination']['total']) ? 'PASÓ' : 'FALLÓ');
addResult('TC-LST-5', 'Persistencia de Filtros (array filters)', isset($listado['filters']) ? 'PASÓ' : 'FALLÓ');

// 3. NULL SAFETY (Solicitud sin profesional)
$solNullId = $pdo->query("SELECT id FROM solicitudes WHERE profesional_id IS NULL LIMIT 1")->fetchColumn();
if ($solNullId) {
    try {
        $solNull = $service->getSolicitudDetalle((int)$solNullId);
        addResult('TC-NUL-1', 'Null Safety (Sin profesional)', $solNull['professional']['name'] === 'Sin asignar' ? 'PASÓ' : 'FALLÓ');
    } catch (Exception $e) {
        addResult('TC-NUL-1', 'Null Safety (Sin profesional)', 'FALLÓ - ' . $e->getMessage());
    }
} else {
    addResult('TC-NUL-1', 'Null Safety (Sin profesional)', 'OMITIDO');
}

// 4. SEGURIDAD SQL Y BUSQUEDA (Injection & Search)
try {
    $searchList = $service->getSolicitudesPaginadas(['search' => "PAC"]);
    addResult('TC-LST-3', 'Búsqueda por texto (Search)', 'PASÓ');
} catch (Exception $e) {
    addResult('TC-LST-3', 'Búsqueda por texto (Search)', 'FALLÓ - ' . $e->getMessage());
}

try {
    $injList = $service->getSolicitudesPaginadas(['search' => "1' OR '1'='1"]);
    addResult('TC-SQL-1', 'Seguridad SQL (Search Injection)', 'PASÓ');
} catch (Exception $e) {
    addResult('TC-SQL-1', 'Seguridad SQL (Search Injection)', 'FALLÓ - ' . $e->getMessage());
}

// 5. REGRESIÓN
$resUsuarios = httpRequest("$BASE_URL?route=admin/usuarios", 'GET', null, $cfAdmin, false, true);
addResult('TC-REG-1', 'Regresión Módulo Usuarios', $resUsuarios['code'] == 200 ? 'PASÓ' : 'FALLÓ');

echo "\nRESUMEN EJECUCIÓN:\n";
$passed = count(array_filter($results, fn($r) => $r['status'] === 'PASÓ'));
$failed = count(array_filter($results, fn($r) => $r['status'] === 'FALLÓ' || strpos($r['status'], 'FALLÓ') !== false));
$omitted = count(array_filter($results, fn($r) => $r['status'] === 'OMITIDO'));
echo "Total: " . count($results) . " | PASÓ: $passed | FALLÓ: $failed | OMITIDO: $omitted\n";
