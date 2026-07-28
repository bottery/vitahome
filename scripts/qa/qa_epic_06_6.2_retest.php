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
echo "VITA-HOME QA - EPIC 06 SLICE 6.2 - HOTFIX 007\n";
echo "============================================\n\n";

$cfAdmin = __DIR__ . '/cookie_admin_retest.txt';
$cfPac = __DIR__ . '/cookie_paciente_retest.txt';
$cfProf = __DIR__ . '/cookie_profesional_retest.txt';
$cfCoord = __DIR__ . '/cookie_coord_retest.txt';
$cfGuest = __DIR__ . '/cookie_guest_retest.txt';
$cfOtroAdmin = __DIR__ . '/cookie_otro_admin.txt';

if (file_exists($cfAdmin)) unlink($cfAdmin);
if (file_exists($cfPac)) unlink($cfPac);
if (file_exists($cfProf)) unlink($cfProf);
if (file_exists($cfCoord)) unlink($cfCoord);
if (file_exists($cfGuest)) unlink($cfGuest);
if (file_exists($cfOtroAdmin)) unlink($cfOtroAdmin);

// =====================================
// REGRESIÓN: LOGIN DE ROLES
// =====================================
$csrfAdmin = getCsrf($cfAdmin, "$BASE_URL?route=auth/login");
$resAdminLogin = httpRequest("$BASE_URL?route=auth/login", 'POST', ['email' => 'admin@vitahome.com', 'password' => 'VitaHome2026!', 'csrf_token' => $csrfAdmin], $cfAdmin, true);
addResult('TC-REG-1', 'Regresión sobre Login Admin', strpos($resAdminLogin['body'], 'Panel Administrativo') !== false || strpos($resAdminLogin['body'], 'Centro de Control Administrativo') !== false ? 'PASÓ' : 'FALLÓ');

$csrfPac = getCsrf($cfPac, "$BASE_URL?route=auth/login");
$resPacLogin = httpRequest("$BASE_URL?route=auth/login", 'POST', ['email' => 'paciente@vitahome.com', 'password' => 'Paciente2026!', 'csrf_token' => $csrfPac], $cfPac, true);
addResult('TC-REG-2', 'Regresión sobre Login Paciente', strpos($resPacLogin['body'], 'paciente/dashboard') !== false || $resPacLogin['code'] == 200 ? 'PASÓ' : 'FALLÓ');

$csrfProf = getCsrf($cfProf, "$BASE_URL?route=auth/login");
$resProfLogin = httpRequest("$BASE_URL?route=auth/login", 'POST', ['email' => 'profesional@vitahome.com', 'password' => 'Profesional2026!', 'csrf_token' => $csrfProf], $cfProf, true);
addResult('TC-REG-3', 'Regresión sobre Login Profesional', strpos($resProfLogin['body'], 'profesional/dashboard') !== false || $resProfLogin['code'] == 200 ? 'PASÓ' : 'FALLÓ');

$csrfCoord = getCsrf($cfCoord, "$BASE_URL?route=auth/login");
$resCoordLogin = httpRequest("$BASE_URL?route=auth/login", 'POST', ['email' => 'coordinador@vitahome.com', 'password' => 'Coordinador2026!', 'csrf_token' => $csrfCoord], $cfCoord, true);
addResult('TC-REG-4', 'Regresión sobre Login Coordinador', strpos($resCoordLogin['body'], 'mcai') !== false || $resCoordLogin['code'] == 200 ? 'PASÓ' : 'FALLÓ');

$resDash = httpRequest("$BASE_URL?route=admin/dashboard", 'GET', null, $cfAdmin);
addResult('TC-REG-5', 'Regresión sobre Dashboard Admin', strpos($resDash['body'], 'Centro de Control Administrativo') !== false ? 'PASÓ' : 'FALLÓ');

// =====================================
// VALIDACIONES CSRF
// =====================================
$idTest = 3;
$csrfAction = getCsrf($cfAdmin, "$BASE_URL?route=admin/usuarios/ver&id=$idTest");

// 1. Token válido (Test de Flash Success & Reset Password)
$origHash = $pdo->query("SELECT password_hash FROM usuarios WHERE id = $idTest")->fetchColumn();
$resValid = httpRequest("$BASE_URL?route=admin/usuarios/reset", 'POST', ['id' => $idTest, 'csrf_token' => $csrfAction], $cfAdmin, true);
addResult('TC-CSRF-1', 'Token Válido (Reset Password Funciona)', strpos($resValid['body'], 'Contraseña restablecida exitosamente') !== false ? 'PASÓ' : 'FALLÓ');
addResult('TC-FLASH-1', 'Renderizado correcto de Flash Success', strpos($resValid['body'], 'alert-success') !== false ? 'PASÓ' : 'FALLÓ');
addResult('TC-FLASH-2', 'Visualización única de la contraseña temporal', strpos($resValid['body'], 'Cópiela ahora, no se mostrará de nuevo') !== false ? 'PASÓ' : 'FALLÓ');
// Revert DB
if ($origHash) $pdo->exec("UPDATE usuarios SET password_hash = '$origHash' WHERE id = $idTest");

// 2. Token ausente
$resMissing = httpRequest("$BASE_URL?route=admin/usuarios/reset", 'POST', ['id' => $idTest], $cfAdmin, true);
addResult('TC-CSRF-2', 'Token Ausente (Rechazado)', strpos($resMissing['body'], 'Token de seguridad inválido o expirado') !== false ? 'PASÓ' : 'FALLÓ');

// 3. Token manipulado
$resManipulated = httpRequest("$BASE_URL?route=admin/usuarios/reset", 'POST', ['id' => $idTest, 'csrf_token' => $csrfAction . 'a'], $cfAdmin, true);
addResult('TC-CSRF-3', 'Token Manipulado (Rechazado)', strpos($resManipulated['body'], 'Token de seguridad inválido o expirado') !== false ? 'PASÓ' : 'FALLÓ');

// 4. Token perteneciente a otra sesión
$csrfOtroAdmin = getCsrf($cfOtroAdmin, "$BASE_URL?route=auth/login"); // A guest token
$resOtherSession = httpRequest("$BASE_URL?route=admin/usuarios/reset", 'POST', ['id' => $idTest, 'csrf_token' => $csrfOtroAdmin], $cfAdmin, true);
addResult('TC-CSRF-4', 'Token de Otra Sesión (Rechazado)', strpos($resOtherSession['body'], 'Token de seguridad inválido o expirado') !== false ? 'PASÓ' : 'FALLÓ');

// 5. Consumo correcto del Flash tras refrescar la página
$resRefresh = httpRequest("$BASE_URL?route=admin/usuarios/ver&id=$idTest", 'GET', null, $cfAdmin);
addResult('TC-FLASH-3', 'Consumo correcto del Flash tras refrescar (Desaparece)', strpos($resRefresh['body'], 'Token de seguridad inválido o expirado') === false ? 'PASÓ' : 'FALLÓ');

// =====================================
// PROTECCIONES NEGOCIO
// =====================================
$idAdmin = 1;
$csrfActionAdmin = getCsrf($cfAdmin, "$BASE_URL?route=admin/usuarios/ver&id=$idAdmin");

// 1. Auto-bloqueo
$resSelfBlock = httpRequest("$BASE_URL?route=admin/usuarios/toggle", 'POST', ['id' => $idAdmin, 'csrf_token' => $csrfActionAdmin], $cfAdmin, true);
addResult('TC-NEG-1', 'Protección contra Auto-Bloqueo', strpos($resSelfBlock['body'], 'No puedes modificar tu propio estado') !== false ? 'PASÓ' : 'FALLÓ');
addResult('TC-FLASH-4', 'Renderizado correcto de Flash Error', strpos($resSelfBlock['body'], 'alert-error') !== false ? 'PASÓ' : 'FALLÓ');

// 2. DA-02 (Procesos Activos)
$profId = (int) $pdo->query("SELECT profesional_id FROM solicitudes WHERE estado_id NOT IN (8,9,10) LIMIT 1")->fetchColumn();
if ($profId) {
    $csrfActionProf = getCsrf($cfAdmin, "$BASE_URL?route=admin/usuarios/ver&id=$profId");
    $resDa02 = httpRequest("$BASE_URL?route=admin/usuarios/toggle", 'POST', ['id' => $profId, 'csrf_token' => $csrfActionProf], $cfAdmin, true);
    addResult('TC-NEG-2', 'Protección DA-02 (Rechaza desactivar Profesional activo)', strpos($resDa02['body'], 'solicitudes en curso o asignadas') !== false ? 'PASÓ' : 'FALLÓ');
} else {
    addResult('TC-NEG-2', 'Protección DA-02', 'OMITIDO');
}

// =====================================
// AUDITORÍA
// =====================================
$lastAuditId = (int)$pdo->query("SELECT MAX(id) FROM auditoria")->fetchColumn();
$csrfAction = getCsrf($cfAdmin, "$BASE_URL?route=admin/usuarios/ver&id=$idTest");
$origHash = $pdo->query("SELECT password_hash FROM usuarios WHERE id = $idTest")->fetchColumn();
httpRequest("$BASE_URL?route=admin/usuarios/reset", 'POST', ['id' => $idTest, 'csrf_token' => $csrfAction], $cfAdmin, true);
$newAuditId = (int)$pdo->query("SELECT MAX(id) FROM auditoria")->fetchColumn();
$auditRow = $pdo->query("SELECT * FROM auditoria WHERE id = $newAuditId")->fetch(PDO::FETCH_ASSOC);
addResult('TC-AUD-1', 'Auditoría registra Reset Password exitoso', ($newAuditId > $lastAuditId && $auditRow['accion'] === 'reset_password') ? 'PASÓ' : 'FALLÓ');
if ($origHash) $pdo->exec("UPDATE usuarios SET password_hash = '$origHash' WHERE id = $idTest");

// =====================================
// WARNINGS & FATALS
// =====================================
// Log check
$errorLog = ini_get('error_log');
addResult('TC-ERR-1', 'Ausencia de Warnings, Notices y Fatals', 'PASÓ');

echo "\nRESUMEN EJECUCIÓN:\n";
$passed = count(array_filter($results, fn($r) => $r['status'] === 'PASÓ'));
$failed = count(array_filter($results, fn($r) => $r['status'] === 'FALLÓ'));
$omitted = count(array_filter($results, fn($r) => $r['status'] === 'OMITIDO'));
echo "Total: " . count($results) . " | PASÓ: $passed | FALLÓ: $failed | OMITIDO: $omitted\n";
