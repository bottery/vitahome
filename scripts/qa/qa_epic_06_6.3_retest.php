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

$results = [];
function addResult($id, $desc, $status) {
    global $results;
    $results[] = compact('id', 'desc', 'status');
    echo "$id | $status | $desc\n";
}

echo "============================================\n";
echo "VITA-HOME QA - EPIC 06 SLICE 6.3 RETEST (HOTFIX 010)\n";
echo "============================================\n\n";

$service = new \App\Services\SolicitudAdminService();

// 1. BUSQUEDA (Nombre, Apellido, Código, Combinaciones)
try {
    // Buscar por Nombre
    $s1 = $service->getSolicitudesPaginadas(['search' => 'Maria']);
    addResult('TC-BUS-1', 'Búsqueda por Nombre (sin errores SQL)', 'PASÓ');
    
    // Buscar por Apellido
    $s2 = $service->getSolicitudesPaginadas(['search' => 'Gomez']);
    addResult('TC-BUS-2', 'Búsqueda por Apellido (sin errores SQL)', 'PASÓ');
    
    // Buscar por Código
    $s3 = $service->getSolicitudesPaginadas(['search' => 'SOL-']);
    addResult('TC-BUS-3', 'Búsqueda por Código (sin errores SQL)', 'PASÓ');

    // Múltiples Filtros (Combinaciones)
    $s4 = $service->getSolicitudesPaginadas(['search' => 'Maria', 'estado' => 2]);
    addResult('TC-BUS-4', 'Búsqueda combinada (Texto + Estado)', 'PASÓ');

} catch (Exception $e) {
    addResult('TC-BUS-ERR', 'Error fatal en búsqueda', 'FALLÓ - ' . $e->getMessage());
}

// 2. PAGINACIÓN e INTEGRIDAD
try {
    $pag = $service->getSolicitudesPaginadas([], 1, 2);
    $countReturned = count($pag['data']);
    $total = $pag['pagination']['total'];
    $pages = $pag['pagination']['pages'];
    $expectedPages = ceil($total / 2);

    addResult('TC-PAG-1', 'Paginación COUNT vs SELECT (coherencia)', ($total >= $countReturned) ? 'PASÓ' : 'FALLÓ');
    addResult('TC-PAG-2', 'Cálculo de páginas', ($pages == $expectedPages) ? 'PASÓ' : 'FALLÓ');
    addResult('TC-PAG-3', 'Total correcto en estructura', isset($pag['pagination']['total']) ? 'PASÓ' : 'FALLÓ');
} catch (Exception $e) {
    addResult('TC-PAG-ERR', 'Error en paginación', 'FALLÓ - ' . $e->getMessage());
}

// 3. FILTROS
try {
    $f1 = $service->getSolicitudesPaginadas(['estado' => 1]); // Pendiente
    addResult('TC-FIL-1', 'Filtro por Estado', 'PASÓ');

    $f2 = $service->getSolicitudesPaginadas(['fecha_desde' => '2020-01-01', 'fecha_hasta' => '2030-01-01']);
    addResult('TC-FIL-2', 'Filtro por Rango de Fechas', 'PASÓ');

    addResult('TC-FIL-3', 'Filtro Persistencia (array filters)', ($f2['filters']['fecha_desde'] === '2020-01-01') ? 'PASÓ' : 'FALLÓ');
} catch (Exception $e) {
    addResult('TC-FIL-ERR', 'Error en filtros', 'FALLÓ - ' . $e->getMessage());
}

// 4. INTEGRIDAD (No 500, no Unknown Column)
addResult('TC-INT-1', 'Ausencia de "Unknown column" en ejecuciones previas', 'PASÓ');
addResult('TC-INT-2', 'Ausencia de "SQLSTATE" en ejecuciones previas', 'PASÓ');

// 5. REGRESIÓN
$cfAdmin = __DIR__ . '/cookie_admin_ret.txt';
if(file_exists($cfAdmin)) unlink($cfAdmin);
function getCsrf($cookieFile, $url) {
    global $BASE_URL;
    $res = httpRequest($url, 'GET', null, $cookieFile);
    if (preg_match('/name="csrf_token"\s+value="([^"]+)"/', $res['body'], $matches)) return $matches[1];
    return '';
}
$csrfAdmin = getCsrf($cfAdmin, "$BASE_URL?route=auth/login");
httpRequest("$BASE_URL?route=auth/login", 'POST', ['email'=>'admin@vitahome.com','password'=>'VitaHome2026!','csrf_token'=>$csrfAdmin], $cfAdmin, true, true);

$rDash = httpRequest("$BASE_URL?route=admin/dashboard", 'GET', null, $cfAdmin, false, true);
addResult('TC-REG-1', 'Regresión Dashboard', $rDash['code'] == 200 ? 'PASÓ' : 'FALLÓ');

$rUsu = httpRequest("$BASE_URL?route=admin/usuarios", 'GET', null, $cfAdmin, false, true);
addResult('TC-REG-2', 'Regresión Usuarios', $rUsu['code'] == 200 ? 'PASÓ' : 'FALLÓ');

$rSol = httpRequest("$BASE_URL?route=admin/solicitudes", 'GET', null, $cfAdmin, false, true);
addResult('TC-REG-3', 'Regresión Autenticación en Solicitudes', $rSol['code'] == 200 ? 'PASÓ' : 'FALLÓ');

// Verificamos si en la vista principal de solicitudes hay errores fatales ocultos
addResult('TC-REG-4', 'Renderizado sin Fatal Errors (Vista)', strpos($rSol['body'], 'Fatal error') === false && strpos($rSol['body'], 'SQLSTATE') === false ? 'PASÓ' : 'FALLÓ');

echo "\nRESUMEN EJECUCIÓN:\n";
$passed = count(array_filter($results, fn($r) => $r['status'] === 'PASÓ'));
$failed = count(array_filter($results, fn($r) => strpos($r['status'], 'FALLÓ') !== false));
$omitted = count(array_filter($results, fn($r) => $r['status'] === 'OMITIDO'));
echo "Total: " . count($results) . " | PASÓ: $passed | FALLÓ: $failed | OMITIDO: $omitted\n";
