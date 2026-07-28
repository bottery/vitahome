<?php

require 'core/Autoloader.php';
Core\Autoloader::register();

define('ROOT_PATH', dirname(__DIR__));

// Config DB
$config = require 'config/database.php';
$pdo = new PDO(
    "mysql:host={$config['host']};dbname={$config['database']};charset={$config['charset']}",
    $config['username'],
    $config['password'],
    $config['options']
);

$BASE_URL = 'http://localhost/VitaHome/public/index.php';

function httpRequest($url, $method = 'GET', $data = null, $cookieFile = null, $isForm = false) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    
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
    curl_close($ch);
    
    return ['code' => $httpCode, 'body' => $response];
}

function getCsrf($cookieFile, $url) {
    global $BASE_URL;
    $res = httpRequest($url, 'GET', null, $cookieFile);
    if (preg_match('/name="csrf_token" value="([^"]+)"/', $res['body'], $matches)) {
        return $matches[1];
    }
    return '';
}

$results = [];
function addResult($id, $desc, $status, $exp, $obt) {
    global $results;
    $results[] = compact('id', 'desc', 'status', 'exp', 'obt');
    echo "$id | $status | $desc | Exp: $exp | Obt: $obt\n";
}

echo "============================================\n";
echo "VITA-HOME QA - EPIC 06 SLICE 6.2\n";
echo "============================================\n\n";

$cfAdmin = __DIR__ . '/cookie_admin.txt';
$cfPac = __DIR__ . '/cookie_paciente.txt';
$cfProf = __DIR__ . '/cookie_profesional.txt';
$cfCoord = __DIR__ . '/cookie_coord.txt';

// =====================================
// 1. AUTHENTICATION & LOGIN
// =====================================
$csrfAdmin = getCsrf($cfAdmin, "$BASE_URL?route=auth/login");
httpRequest("$BASE_URL?route=auth/login", 'POST', ['email' => 'admin@vitahome.com', 'password' => 'VitaHome2026!', 'csrf_token' => $csrfAdmin], $cfAdmin, true);

$csrfPac = getCsrf($cfPac, "$BASE_URL?route=auth/login");
httpRequest("$BASE_URL?route=auth/login", 'POST', ['email' => 'paciente@vitahome.com', 'password' => 'Paciente2026!', 'csrf_token' => $csrfPac], $cfPac, true);

$csrfProf = getCsrf($cfProf, "$BASE_URL?route=auth/login");
httpRequest("$BASE_URL?route=auth/login", 'POST', ['email' => 'profesional@vitahome.com', 'password' => 'Profesional2026!', 'csrf_token' => $csrfProf], $cfProf, true);

$csrfCoord = getCsrf($cfCoord, "$BASE_URL?route=auth/login");
httpRequest("$BASE_URL?route=auth/login", 'POST', ['email' => 'coordinador@vitahome.com', 'password' => 'Coordinador2026!', 'csrf_token' => $csrfCoord], $cfCoord, true);

// =====================================
// 2. ARQUITECTURA MVC & ROUTING
// =====================================
$resList = httpRequest("$BASE_URL?route=admin/usuarios", 'GET', null, $cfAdmin);
$mvcOk = ($resList['code'] == 200 && strpos($resList['body'], 'Gestión de Usuarios') !== false);
addResult('TC-E06-6.2-MVC', 'Arquitectura MVC y renderizado de lista', $mvcOk ? 'PASÓ' : 'FALLÓ', '200 OK + View', $resList['code']);

// =====================================
// 3. SEGURIDAD & MIDDLEWARE
// =====================================
$resSecPac = httpRequest("$BASE_URL?route=admin/usuarios", 'GET', null, $cfPac);
$resSecProf = httpRequest("$BASE_URL?route=admin/usuarios", 'GET', null, $cfProf);
$resSecCoord = httpRequest("$BASE_URL?route=admin/usuarios", 'GET', null, $cfCoord);
$secOk = ($resSecPac['code'] == 403 && $resSecProf['code'] == 403 && $resSecCoord['code'] == 403);
addResult('TC-E06-6.2-SEC', 'Protección Middleware Admin', $secOk ? 'PASÓ' : 'FALLÓ', '403 Forbidden', "P:{$resSecPac['code']}, PR:{$resSecProf['code']}, C:{$resSecCoord['code']}");

// =====================================
// 4. RESET PASSWORD & AUDITORÍA
// =====================================
$idTest = 3; // id = 3 is usually Paciente
// Get the current hash to revert later
$origHash = $pdo->query("SELECT password_hash FROM usuarios WHERE id = $idTest")->fetchColumn();
$lastAuditId = (int)$pdo->query("SELECT MAX(id) FROM auditoria")->fetchColumn();

$csrfAction = getCsrf($cfAdmin, "$BASE_URL?route=admin/usuarios/ver&id=$idTest");
$resReset = httpRequest("$BASE_URL?route=admin/usuarios/reset", 'POST', ['id' => $idTest, 'csrf_token' => $csrfAction], $cfAdmin, true);
$resetOk = (strpos($resReset['body'], 'Contraseña restablecida exitosamente') !== false);

// Check Audit
$newAuditId = (int)$pdo->query("SELECT MAX(id) FROM auditoria")->fetchColumn();
$auditRow = $pdo->query("SELECT * FROM auditoria WHERE id = $newAuditId")->fetch(PDO::FETCH_ASSOC);
$auditOk = ($newAuditId > $lastAuditId && $auditRow['accion'] === 'reset_password' && $auditRow['entidad'] === 'usuarios' && $auditRow['entidad_id'] == $idTest);

addResult('TC-E06-6.2-RST', 'Reset Password Genera Contraseña', $resetOk ? 'PASÓ' : 'FALLÓ', 'Success Msg', $resetOk ? 'Success Msg' : 'Failed');
addResult('TC-E06-6.2-AUD1', 'Auditoría guarda reset_password', $auditOk ? 'PASÓ' : 'FALLÓ', 'Audit Row', $auditOk ? 'Found' : 'Not Found');

// Revert DB change for password
if ($origHash) {
    $pdo->exec("UPDATE usuarios SET password_hash = '$origHash' WHERE id = $idTest");
}

// =====================================
// 5. PROTECCIÓN AUTO-BLOQUEO
// =====================================
$idAdmin = 1;
$csrfActionAdmin = getCsrf($cfAdmin, "$BASE_URL?route=admin/usuarios/ver&id=$idAdmin");
$resToggleSelf = httpRequest("$BASE_URL?route=admin/usuarios/toggle", 'POST', ['id' => $idAdmin, 'csrf_token' => $csrfActionAdmin], $cfAdmin, true);
$selfBlockPrevented = (strpos($resToggleSelf['body'], 'No puedes modificar tu propio estado') !== false);
addResult('TC-E06-6.2-SELF', 'Protección contra Auto-Bloqueo', $selfBlockPrevented ? 'PASÓ' : 'FALLÓ', 'Error Auto-Bloqueo', $selfBlockPrevented ? 'Prevented' : 'Allowed');

$resResetSelf = httpRequest("$BASE_URL?route=admin/usuarios/reset", 'POST', ['id' => $idAdmin, 'csrf_token' => $csrfActionAdmin], $cfAdmin, true);
$selfResetPrevented = (strpos($resResetSelf['body'], 'No puedes restablecer tu propia contrase') !== false);
addResult('TC-E06-6.2-SELF2', 'Protección Auto-Reset', $selfResetPrevented ? 'PASÓ' : 'FALLÓ', 'Error Auto-Reset', $selfResetPrevented ? 'Prevented' : 'Allowed');

// =====================================
// 6. PROTECCIÓN DA-02 (Procesos Activos)
// =====================================
// We need a professional with active requests. Let's find one.
$profId = $pdo->query("SELECT profesional_id FROM solicitudes WHERE estado_id NOT IN (8,9,10) LIMIT 1")->fetchColumn();
if ($profId) {
    $csrfActionProf = getCsrf($cfAdmin, "$BASE_URL?route=admin/usuarios/ver&id=$profId");
    $resToggleProf = httpRequest("$BASE_URL?route=admin/usuarios/toggle", 'POST', ['id' => $profId, 'csrf_token' => $csrfActionProf], $cfAdmin, true);
    // Should get 409 error or an error message about active requests
    $da02Prevented = (strpos($resToggleProf['body'], 'solicitudes en curso o asignadas') !== false);
    addResult('TC-E06-6.2-DA02', 'Protección DA-02 (Bloqueo Desactivación con procesos activos)', $da02Prevented ? 'PASÓ' : 'FALLÓ', 'Error DA-02', $da02Prevented ? 'Prevented' : 'Allowed');
} else {
    addResult('TC-E06-6.2-DA02', 'Protección DA-02', 'OMITIDO', 'Necesita datos', 'Sin profesional con proceso activo');
}

// =====================================
// 7. SQL INJECTION (Paginación)
// =====================================
$resSql = httpRequest("$BASE_URL?route=admin/usuarios&page=1%20UNION%20SELECT%201,2,3", 'GET', null, $cfAdmin);
$sqlOk = ($resSql['code'] == 200 && strpos($resSql['body'], 'Gestión de Usuarios') !== false);
addResult('TC-E06-6.2-SQL', 'Prevención SQLi en Paginación', $sqlOk ? 'PASÓ' : 'FALLÓ', 'Safe render', $resSql['code']);

// =====================================
// 8. PAGINACIÓN
// =====================================
$resPage2 = httpRequest("$BASE_URL?route=admin/usuarios&page=2", 'GET', null, $cfAdmin);
$pageOk = ($resPage2['code'] == 200 && strpos($resPage2['body'], 'Gestión de Usuarios') !== false);
addResult('TC-E06-6.2-PAG', 'Paginación carga correctamente', $pageOk ? 'PASÓ' : 'FALLÓ', '200 OK', $resPage2['code']);

// =====================================
// 9. KPIs / DASHBOARD REGRESSION
// =====================================
$resDash = httpRequest("$BASE_URL?route=admin/dashboard", 'GET', null, $cfAdmin);
$dashOk = ($resDash['code'] == 200 && strpos($resDash['body'], 'Centro de Control Administrativo') !== false);
addResult('TC-E06-6.2-REG1', 'Regresión Dashboard Admin OK', $dashOk ? 'PASÓ' : 'FALLÓ', '200 OK', $resDash['code']);

// =====================================
// 10. DRAWER SOLO LECTURA
// =====================================
$resVer = httpRequest("$BASE_URL?route=admin/usuarios/ver&id=$idTest", 'GET', null, $cfAdmin);
// Must not contain <input type="text" or similar for updating details
$drawerOk = (strpos($resVer['body'], '<form') === false || strpos($resVer['body'], 'action="?route=admin/usuarios/toggle"') !== false);
addResult('TC-E06-6.2-DRW', 'Drawer de Solo Lectura (sin forms de edición de perfil)', $drawerOk ? 'PASÓ' : 'FALLÓ', 'No editable profile forms', $drawerOk ? 'Confirmed' : 'Forms found');

echo "\nRESUMEN EJECUCIÓN:\n";
$passed = count(array_filter($results, fn($r) => $r['status'] === 'PASÓ'));
$failed = count(array_filter($results, fn($r) => $r['status'] === 'FALLÓ'));
echo "Total: " . count($results) . " | PASÓ: $passed | FALLÓ: $failed\n";
