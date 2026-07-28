<?php
/**
 * QA VitaHome — Epic 04 Certification Test Runner
 * Centro Operativo del Coordinador
 */
declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', '1');

$BASE_URL = 'http://localhost/VitaHome/public/index.php';
$ROOT = dirname(__DIR__);

$passed = 0; $failed = 0; $blocked = 0; $total = 0;
$results = [];

function addResult($id, $desc, $status, $exp, $obt) {
    global $results, $passed, $failed, $blocked, $total;
    $total++;
    if ($status === 'PASÓ') $passed++;
    elseif ($status === 'FALLÓ') $failed++;
    else $blocked++;
    $results[] = compact('id','desc','status','exp','obt');
    echo str_pad($id, 12) . " | " . str_pad($status, 6) . " | " . $desc . " | Exp: $exp | Obt: $obt\n";
}

function httpRequest($url, $method = 'GET', $postData = [], $cookieFile = null) {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url, 
        CURLOPT_RETURNTRANSFER => true, 
        CURLOPT_FOLLOWLOCATION => false, 
        CURLOPT_HEADER => true, 
        CURLOPT_TIMEOUT => 15
    ]);
    if ($cookieFile) { 
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile); 
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile); 
    }
    if ($method === 'POST') { 
        curl_setopt($ch, CURLOPT_POST, true); 
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData)); 
    }
    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    
    return [
        'code' => $httpCode, 
        'headers' => substr($response, 0, $headerSize), 
        'body' => substr($response, $headerSize)
    ];
}

function extractCsrf($html) {
    if (preg_match('/name="csrf_token"\s+value="([a-f0-9]+)"/i', $html, $m)) return $m[1];
    if (preg_match('/name="csrf-token"\s+content="([a-f0-9]+)"/i', $html, $m)) return $m[1];
    return null;
}

function login($email, $pass) {
    global $BASE_URL;
    $cf = tempnam(sys_get_temp_dir(), 'vh_');
    $lp = httpRequest("{$BASE_URL}?route=auth/login", 'GET', [], $cf);
    $csrf = extractCsrf($lp['body']);
    $lr = httpRequest("{$BASE_URL}?route=auth/login", 'POST', ['email'=>$email,'password'=>$pass,'csrf_token'=>$csrf], $cf);
    if ($lr['code'] == 302 && stripos($lr['headers'], 'dashboard') !== false || stripos($lr['headers'], 'solicitudes') !== false) {
        return $cf;
    }
    echo "LOGIN FAILED for {$email}: Code {$lr['code']}\nHeaders: {$lr['headers']}\n";
    @unlink($cf);
    return null;
}

echo "╔══════════════════════════════════════════════════════════════════╗\n";
echo "║   VitaHome QA — CERTIFICATION EPICA 04                         ║\n";
echo "║   Centro Operativo del Coordinador                             ║\n";
echo "╚══════════════════════════════════════════════════════════════════╝\n\n";

$pdo = new PDO('mysql:host=localhost;dbname=vitahome_db;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

// Setup Dummy Data
$pdo->exec("SET FOREIGN_KEY_CHECKS=0");
$pdo->exec("DELETE FROM solicitudes WHERE codigo LIKE 'VH-QA-%'");
$pdo->exec("DELETE FROM usuarios WHERE email IN ('qa_coordinador@test.com', 'qa_paciente@test.com', 'qa_prof@test.com')");
$pdo->exec("DELETE FROM pacientes WHERE id = 888");
$pdo->exec("DELETE FROM profesionales WHERE id = 2");

// Coordinador
$pdo->exec("INSERT INTO usuarios (id, email, password_hash, nombre, apellido, rol_id, activo, documento_numero, documento_tipo, email_verificado) VALUES (777, 'qa_coordinador@test.com', 'xxx', 'QA', 'Coord', 3, 1, 'DOC_COORD_777', 'CC', 1)");
// Paciente
$pdo->exec("INSERT INTO usuarios (id, email, password_hash, nombre, apellido, rol_id, activo, documento_numero, documento_tipo, email_verificado) VALUES (888, 'qa_paciente@test.com', 'xxx', 'QA', 'Pac', 1, 1, 'DOC_PAC_888', 'CC', 1)");
$pdo->exec("INSERT INTO pacientes (id, usuario_id) VALUES (888, 888)");

// Profesional 2
$pdo->exec("INSERT INTO usuarios (id, email, password_hash, nombre, apellido, rol_id, activo, documento_numero, documento_tipo, email_verificado) VALUES (999, 'qa_prof@test.com', 'xxx', 'QA', 'Prof', 2, 1, 'DOC_PROF_999', 'CC', 1)");
$pdo->exec("INSERT INTO profesionales (id, usuario_id) VALUES (2, 999)");


// Mock a payment pending request
$pdo->exec("INSERT INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin, estado_id, tarifa) VALUES (7771, 'VH-QA-1', 888, 1, 1, 1, '2026-08-01', '10:00', '11:00', 3, 100)"); // 3 = Pago Pendiente / Pago Registrado
$pdo->exec("INSERT INTO solicitud_estados (solicitud_id, estado_nuevo_id, cambiado_por, motivo, ip) VALUES (7771, 3, 888, 'Pago subido', '127.0.0.1')");
$pdo->exec("INSERT INTO pagos (solicitud_id, monto, estado_id) VALUES (7771, 100, 10)");

$pdo->exec("SET FOREIGN_KEY_CHECKS=1");

// ==========================================
// 7. Seguridad (Paciente intentando acceder)
// ==========================================
$cfPac = login('qa_paciente@test.com', 'xxx'); 
// Fallara xq password_hash 'xxx' no es valido.
// We must hash it properly or use existing paciente@vitahome.com
$cfPac = login('paciente@vitahome.com', 'Paciente2026!');
$secResp = httpRequest("{$BASE_URL}?route=coordinador/dashboard", 'GET', [], $cfPac);
$secOk = $secResp['code'] == 302 || $secResp['code'] == 403 || stripos($secResp['headers'], 'auth/login') !== false || stripos($secResp['headers'], 'dashboard') !== false;
addResult('TC-E04-SEC1', 'Seguridad: Impedir paciente en Coordinador', $secOk ? 'PASÓ' : 'FALLÓ', 'Redirección/Error', "HTTP {$secResp['code']}");

// To login as Coordinator, we update password hash
$validHash = password_hash('Paciente2026!', PASSWORD_BCRYPT, ['cost'=>12]);
$pdo->exec("UPDATE usuarios SET password_hash = '{$validHash}' WHERE email IN ('qa_coordinador@test.com', 'qa_paciente@test.com')");

$cfCoo = login('qa_coordinador@test.com', 'Paciente2026!');
if (!$cfCoo) die("Bloqueado: No se pudo hacer login como coordinador.\n");

// ==========================================
// 1. Dashboard
// ==========================================
$dashResp = httpRequest("{$BASE_URL}?route=coordinador/dashboard", 'GET', [], $cfCoo);
$dashOk = $dashResp['code'] == 200 && stripos($dashResp['body'], 'Dashboard') !== false && stripos($dashResp['body'], 'panel') !== false;
if (!$dashOk) {
    echo "DASHBOARD FAILED: Code {$dashResp['code']}\nHeaders: {$dashResp['headers']}\nBody excerpt: " . substr(strip_tags($dashResp['body']), 0, 500) . "\n";
}
addResult('TC-E04-DSH1', 'Dashboard carga KPIs', $dashOk ? 'PASÓ' : 'FALLÓ', 'HTTP 200 y HTML', "HTTP {$dashResp['code']}");
$csrfCoo = extractCsrf($dashResp['body']);

// ==========================================
// 2. Bandeja
// ==========================================
$banResp = httpRequest("{$BASE_URL}?route=coordinador/bandeja", 'GET', [], $cfCoo);
$banOk = $banResp['code'] == 200 && stripos($banResp['body'], 'VH-QA-1') !== false;
addResult('TC-E04-BAN1', 'Bandeja muestra solicitudes', $banOk ? 'PASÓ' : 'FALLÓ', 'VH-QA-1 visible', $banOk ? 'OK' : 'No encontrado');

// ==========================================
// 3. Validación de Pagos
// ==========================================
$valResp = httpRequest("{$BASE_URL}?route=coordinador/pagos/validar", 'POST', ['solicitud_id'=>7771, 'es_valido'=>1, 'csrf_token'=>$csrfCoo], $cfCoo);
addResult('TC-E04-PAG1', 'Validar Pago: Confirmación HTTP', $valResp['code'] == 302 ? 'PASÓ' : 'FALLÓ', 'Redirección', "HTTP {$valResp['code']}");

// Verificar BD (Estado 1 = Pendiente de asignación)
$estadoVal = $pdo->query("SELECT estado_id FROM solicitudes WHERE id = 7771")->fetchColumn();
addResult('TC-E04-PAG2', 'Validar Pago: Cambio Estado', $estadoVal == 1 ? 'PASÓ' : 'FALLÓ', 'Estado 1 (Pendiente)', "Estado {$estadoVal}");

// Auditoria (en solicitud_estados)
$audValid = $pdo->query("SELECT id FROM solicitud_estados WHERE solicitud_id = 7771 AND estado_nuevo_id = 1 AND motivo LIKE '%Pago%'")->fetchColumn();
addResult('TC-E04-PAG3', 'Validar Pago: Auditoría', $audValid ? 'PASÓ' : 'FALLÓ', 'Registro en solicitud_estados', $audValid ? 'OK' : 'Error');

// ==========================================
// 4. Asignación
// ==========================================
$asigResp = httpRequest("{$BASE_URL}?route=coordinador/asignar", 'POST', ['solicitud_id'=>7771, 'profesional_id'=>2, 'csrf_token'=>$csrfCoo], $cfCoo);
$asigGet = httpRequest("{$BASE_URL}?route=coordinador/bandeja", 'GET', [], $cfCoo);
preg_match('/<div class="alert alert--.*?">(.*?)<\/div>/s', $asigGet['body'], $m);
if (!empty($m)) { echo "FLASH ASIGNAR: " . trim(strip_tags($m[1])) . "\n"; }

addResult('TC-E04-ASG1', 'Asignación: HTTP', $asigResp['code'] == 302 ? 'PASÓ' : 'FALLÓ', 'Redirección', "HTTP {$asigResp['code']}");
$profVal = $pdo->query("SELECT profesional_id FROM solicitudes WHERE id = 7771")->fetchColumn();
addResult('TC-E04-ASG2', 'Asignación: Override Manual', $profVal == 2 ? 'PASÓ' : 'FALLÓ', 'Profesional 2', "Prof {$profVal}");

// ==========================================
// 5. Reasignación
// ==========================================
$reasigResp = httpRequest("{$BASE_URL}?route=coordinador/reasignar", 'POST', ['solicitud_id'=>7771, 'csrf_token'=>$csrfCoo], $cfCoo);
$reaGet = httpRequest("{$BASE_URL}?route=coordinador/bandeja", 'GET', [], $cfCoo);
preg_match('/<div class="alert alert--.*?">(.*?)<\/div>/s', $reaGet['body'], $m2);
if (!empty($m2)) { echo "FLASH REASIGNAR: " . trim(strip_tags($m2[1])) . "\n"; }

addResult('TC-E04-REA1', 'Reasignación: HTTP', $reasigResp['code'] == 302 ? 'PASÓ' : 'FALLÓ', 'Redirección', "HTTP {$reasigResp['code']}");
$profRea = $pdo->query("SELECT profesional_id FROM solicitudes WHERE id = 7771")->fetchColumn();
addResult('TC-E04-REA2', 'Reasignación: Regreso a cola', $profRea === null || $profRea === '' ? 'PASÓ' : 'FALLÓ', 'Profesional NULL', "Prof " . var_export($profRea, true));

$audRea = $pdo->query("SELECT id FROM solicitud_estados WHERE solicitud_id = 7771 AND motivo LIKE '%Reasignación%'")->fetchColumn();
addResult('TC-E04-REA3', 'Reasignación: Auditoría', $audRea ? 'PASÓ' : 'FALLÓ', 'Registro en solicitud_estados', $audRea ? 'OK' : 'Error');

// ==========================================
// 6. Alertas
// ==========================================
$aleResp = httpRequest("{$BASE_URL}?route=coordinador/alertas", 'GET', [], $cfCoo);
$aleOk = $aleResp['code'] == 200 && stripos($aleResp['body'], 'alert') !== false;
addResult('TC-E04-ALE1', 'Alertas: Carga Vista', $aleOk ? 'PASÓ' : 'FALLÓ', 'HTTP 200', "HTTP {$aleResp['code']}");

// ==========================================
// 8. Accesibilidad y UX
// ==========================================
$htmlFull = $dashResp['body'] . $banResp['body'] . $aleResp['body'];
$hasAria = stripos($htmlFull, 'aria-label') !== false || stripos($htmlFull, 'aria-hidden') !== false;
$hasResponsive = stripos($htmlFull, 'd-grid') !== false || stripos($htmlFull, 'hidden-mobile') !== false;

addResult('TC-E04-UX1', 'Accesibilidad: aria-label/hidden', $hasAria ? 'PASÓ' : 'FALLÓ', 'Atributos A11y', $hasAria ? 'Encontrados' : 'No');
addResult('TC-E04-UX2', 'UX: Diseño Responsivo', $hasResponsive ? 'PASÓ' : 'FALLÓ', 'Clases grid/mobile', $hasResponsive ? 'Encontrados' : 'No');

// Cleanup
$pdo->exec("SET FOREIGN_KEY_CHECKS=0");
$pdo->exec("DELETE FROM pagos WHERE solicitud_id = 7771");
$pdo->exec("DELETE FROM auditoria WHERE registro_id = 7771");
$pdo->exec("DELETE FROM solicitud_estados WHERE solicitud_id = 7771");
$pdo->exec("DELETE FROM solicitudes WHERE id = 7771");
$pdo->exec("DELETE FROM profesionales WHERE id = 2");
$pdo->exec("DELETE FROM pacientes WHERE id = 888");
$pdo->exec("DELETE FROM usuarios WHERE id IN (777, 888, 999)");
$pdo->exec("SET FOREIGN_KEY_CHECKS=1");

echo "\n" . str_repeat('═', 60) . "\n";
echo "RESUMEN EPICA 04\n" . str_repeat('═', 60) . "\n";
echo "Total: {$total} | ✅ PASÓ: {$passed} | ❌ FALLÓ: {$failed} | ⏸️ BLOQ: {$blocked}\n";
