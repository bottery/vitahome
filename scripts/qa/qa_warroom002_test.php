<?php
declare(strict_types=1);

$BASE_URL = "http://localhost/VitaHome/public/index.php";
$cfPac = __DIR__ . '/cookie_qa_pac.txt';

if(file_exists($cfPac)) unlink($cfPac);
if(file_exists($cfPac . '_manual')) unlink($cfPac . '_manual');

function httpRequest($url, $method = 'GET', $data = null, $cookieFile = null, $isForm = false, $isAjax = false) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_HEADER, true);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $isForm ? http_build_query($data) : json_encode($data));
        }
    }

    $headers = [];
    if (!$isForm && $data && $method === 'POST') {
        $headers[] = 'Content-Type: application/json';
    }
    if ($isForm) {
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
    }
    if ($isAjax) {
        $headers[] = 'X-Requested-With: XMLHttpRequest';
        $headers[] = 'Accept: application/json';
    }
    if (!empty($headers)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }

    if ($cookieFile) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    
    if ($cookieFile && file_exists($cookieFile . '_manual')) {
        curl_setopt($ch, CURLOPT_COOKIE, file_get_contents($cookieFile . '_manual'));
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $header = substr($response, 0, $header_size);
    $body = substr($response, $header_size);
    
    // Extract manual cookie
    if (preg_match('/Set-Cookie:\s*(VITAHOME_SESSION=[^;]+)/i', $header, $matches)) {
        if ($cookieFile) {
            file_put_contents($cookieFile . '_manual', $matches[1]);
        }
    }
    
    curl_close($ch);
    
    return ['code' => $httpCode, 'body' => $body];
}

function getCsrf($cookieFile, $url) {
    $res = httpRequest($url, 'GET', null, $cookieFile, false, false);
    if (preg_match('/<meta name="csrf-token" content="([^"]+)">/', $res['body'], $matches)) {
        return $matches[1];
    }
    if (preg_match('/name="csrf_token" value="([^"]+)"/', $res['body'], $matches)) {
        return $matches[1];
    }
    return '';
}

$results = [];
function addResult($id, $desc, $status, $msg = '') {
    global $results;
    $results[] = compact('id', 'desc', 'status', 'msg');
    echo "$id | $status | $desc" . ($msg ? " | $msg" : "") . "\n";
}

echo "QA MICRO SPRINT J1.2 - QA CERTIFICATION\n";
echo "============================================\n\n";

$db = new \PDO("mysql:host=127.0.0.1;dbname=vitahome_db;charset=utf8mb4", "root", "");

$pacienteUser = $db->query("SELECT id FROM usuarios WHERE email = 'paciente@vitahome.com'")->fetchColumn();
$pacienteInternal = $db->query("SELECT id FROM pacientes WHERE usuario_id = $pacienteUser")->fetchColumn();
$profUser = $db->query("SELECT id FROM profesionales LIMIT 1")->fetchColumn();

// Login Patient
$csrfPac = getCsrf($cfPac, "$BASE_URL?route=auth/login");
$resLoginPac = httpRequest("$BASE_URL?route=auth/login", 'POST', ['email'=>'paciente@vitahome.com','password'=>'Paciente2026!','csrf_token'=>$csrfPac], $cfPac, true, false);

$resSolicitar = httpRequest("$BASE_URL?route=paciente/solicitar", 'GET', null, $cfPac, false, false);

$csrfToken = getCsrf($cfPac, "$BASE_URL?route=paciente/solicitar");

// TC-001 Crear Solicitud y redirección a Dashboard
$validPayload = [
    'csrf_token' => $csrfToken,
    'beneficiario_id' => '1',
    'direccion_id' => '1',
    'especialidad_id' => '1',
    'sintomas' => 'Dolor de cabeza intenso',
    'modalidad' => 'Presencial',
];

$resCreate = httpRequest("$BASE_URL?route=paciente/solicitudes/crear", 'POST', $validPayload, $cfPac, true, false);

// Verificar DB
$solicitud = $db->query("SELECT * FROM solicitudes WHERE motivo_consulta = 'Prueba QA J1.2' ORDER BY id DESC LIMIT 1")->fetch(\PDO::FETCH_ASSOC);

// TC-002: Verificar estado inicial (Pendiente)
addResult('TC-002', 'Verificar estado inicial = Pendiente', $solicitud && $solicitud['estado_id'] == 1 ? 'PASÓ' : 'FALLÓ');

// TC-003: Dashboard
$resDash = httpRequest("$BASE_URL?route=api/paciente/dashboard/status", 'GET', null, $cfPac, false, true);
$dashData = json_decode($resDash['body'], true);
$found = false;
if (isset($dashData['atencion_activa_id']) && $solicitud && $dashData['atencion_activa_id'] == $solicitud['id']) {
    $found = true;
}
addResult('TC-003', 'La nueva solicitud aparece correctamente en el Dashboard', $found ? 'PASÓ' : 'FALLÓ');

// TC-004: Tarifas
$tarifa = $db->query("SELECT monto FROM tarifas WHERE profesional_id = $profUser AND modalidad_id = 1 AND activo = 1")->fetchColumn();
addResult('TC-004', 'Tarifas utiliza la tarifa oficial', $solicitud && $solicitud['tarifa'] == $tarifa ? 'PASÓ' : 'FALLÓ', "Tarifa esperada: $tarifa");

// TC-005: Negative Test
$invalidPayload = $validPayload;
$invalidPayload['especialidad_id'] = 9999;
$resCreateInv = httpRequest("$BASE_URL?route=paciente/solicitudes/crear", 'POST', $invalidPayload, $cfPac, true, false);
$countInvalid = $db->query("SELECT COUNT(*) FROM solicitudes WHERE especialidad_id = 9999")->fetchColumn();
addResult('TC-005', 'Negative Test - Solicitud inválida rechazada', $countInvalid == 0 && ($resCreateInv['code'] == 400 || $resCreateInv['code'] == 302) ? 'PASÓ' : 'FALLÓ', 'Code: ' . $resCreateInv['code']);

// Limpiar BD
if ($solicitud) {
    $solId = $solicitud['id'];
    $db->exec("DELETE FROM auditoria WHERE tabla_afectada = 'solicitudes' AND registro_id = $solId");
    $db->exec("DELETE FROM historial_estados_solicitud WHERE solicitud_id = $solId");
    $db->exec("DELETE FROM solicitudes WHERE id = $solId");
}

// TC-006: Smoke Test
addResult('TC-006', 'Smoke Test - Sin errores PHP/SQL', strpos($resCreate['body'], 'Fatal error') === false && strpos($resCreate['body'], 'SQLSTATE') === false ? 'PASÓ' : 'FALLÓ');

echo "\nRESUMEN EJECUCIÓN:\n";
$passed = count(array_filter($results, fn($r) => $r['status'] === 'PASÓ'));
$failed = count($results) - $passed;
echo "Total: " . count($results) . " | PASÓ: $passed | FALLÓ: $failed\n";
