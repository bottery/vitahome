<?php
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'Autoloader.php';
Core\Autoloader::register();

$pdo = new PDO('mysql:host=localhost;dbname=vitahome_db;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

// Setup Dummy Data
$pdo->exec("SET FOREIGN_KEY_CHECKS=0");
$pdo->exec("DELETE FROM solicitudes WHERE codigo LIKE 'VH-QA-%'");
$pdo->exec("DELETE FROM usuarios WHERE email IN ('qa_coordinador@test.com', 'qa_paciente@test.com', 'qa_prof@test.com', 'qa_prof1@test.com')");
$pdo->exec("DELETE FROM pacientes WHERE id = 888");
$pdo->exec("DELETE FROM profesionales WHERE id IN (1, 2)");

// Coordinador
$pdo->exec("INSERT INTO usuarios (id, email, password_hash, nombre, apellido, rol_id, activo, documento_numero, documento_tipo, email_verificado) VALUES (777, 'qa_coordinador@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'QA', 'Coord', 3, 1, 'DOC_COORD_777', 'CC', 1)");
// Paciente
$pdo->exec("INSERT INTO usuarios (id, email, password_hash, nombre, apellido, rol_id, activo, documento_numero, documento_tipo, email_verificado) VALUES (888, 'qa_paciente@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'QA', 'Pac', 1, 1, 'DOC_PAC_888', 'CC', 1)");
$pdo->exec("INSERT INTO pacientes (id, usuario_id) VALUES (888, 888)");

// Profesional 1
$pdo->exec("INSERT INTO usuarios (id, email, password_hash, nombre, apellido, rol_id, activo, documento_numero, documento_tipo, email_verificado) VALUES (998, 'qa_prof1@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'QA', 'Prof1', 2, 1, 'DOC_PROF_998', 'CC', 1)");
$pdo->exec("INSERT INTO profesionales (id, usuario_id) VALUES (1, 998)");

// Profesional 2
$pdo->exec("INSERT INTO usuarios (id, email, password_hash, nombre, apellido, rol_id, activo, documento_numero, documento_tipo, email_verificado) VALUES (999, 'qa_prof@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'QA', 'Prof2', 2, 1, 'DOC_PROF_999', 'CC', 1)");
$pdo->exec("INSERT INTO profesionales (id, usuario_id) VALUES (2, 999)");

// Mock a request assigned to Profesional 1
$pdo->exec("INSERT INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin, estado_id, tarifa) VALUES (7771, 'VH-QA-1', 888, 1, 1, 1, '2026-08-01', '10:00', '11:00', 2, 100)"); 
$pdo->exec("INSERT INTO solicitud_estados (solicitud_id, estado_nuevo_id, cambiado_por, motivo, ip) VALUES (7771, 2, 777, 'Asignada a Prof1', '127.0.0.1')");
$pdo->exec("INSERT INTO pagos (solicitud_id, monto, estado_id) VALUES (7771, 100, 10)");

$pdo->exec("SET FOREIGN_KEY_CHECKS=1");

$BASE_URL = 'http://localhost/VitaHome/public/index.php';

function httpRequest($url, $method = 'GET', $data = [], $cookieFile = null) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    }
    if ($cookieFile) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    
    $response = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $headerStr = substr($response, 0, $headerSize);
    $body = substr($response, $headerSize);
    curl_close($ch);
    
    return ['code' => $code, 'body' => $body, 'headers' => $headerStr];
}

$cfCoo = __DIR__ . '/cookie_coordinador.txt';
if (file_exists($cfCoo)) unlink($cfCoo);

// Login
$loginGet = httpRequest("{$BASE_URL}?route=auth/login", 'GET', [], $cfCoo);
preg_match('/name="csrf_token" value="(.*?)"/', $loginGet['body'], $matches);
$loginCsrf = $matches[1] ?? '';

$resp = httpRequest("{$BASE_URL}?route=auth/login", 'POST', ['email'=>'qa_coordinador@test.com', 'password'=>'password', 'csrf_token'=>$loginCsrf], $cfCoo);

// Get CSRF
$dashGet = httpRequest("{$BASE_URL}?route=coordinador/dashboard", 'GET', [], $cfCoo);
preg_match('/name="csrf_token" value="(.*?)"/', $dashGet['body'], $matches);
$csrf = $matches[1] ?? '';

echo "╔══════════════════════════════════════════════════════════════════╗\n";
echo "║   VitaHome QA — RETEST EPICA 04                                ║\n";
echo "╚══════════════════════════════════════════════════════════════════╝\n\n";

$results = [];
function addResult($id, $desc, $res, $exp, $obt) {
    global $results;
    $results[] = compact('id', 'desc', 'res', 'exp', 'obt');
    printf("%-12s | %-5s | %-40s | Exp: %-20s | Obt: %s\n", $id, $res, $desc, $exp, $obt);
}

$reaResp = httpRequest("{$BASE_URL}?route=coordinador/reasignar", 'POST', ['solicitud_id'=>7771, 'csrf_token'=>$csrf], $cfCoo);
addResult('RETEST-01', 'Reasignación HTTP 302', $reaResp['code'] == 302 ? 'PASÓ' : 'FALLÓ', 'HTTP 302', "HTTP {$reaResp['code']}");

$reaGet = httpRequest("{$BASE_URL}?route=coordinador/bandeja", 'GET', [], $cfCoo);
preg_match('/<div class="alert alert--.*?">(.*?)<\/div>/s', $reaGet['body'], $m);
if (!empty($m)) { echo "FLASH REASIGNAR: " . trim(strip_tags($m[1])) . "\n"; }

$sol = $pdo->query("SELECT profesional_id, estado_id FROM solicitudes WHERE id = 7771")->fetch();
addResult('RETEST-02', 'Elimina asignación actual', $sol['profesional_id'] === null ? 'PASÓ' : 'FALLÓ', 'NULL', var_export($sol['profesional_id'], true));
addResult('RETEST-03', 'Regresa a cola (Estado Pendiente)', $sol['estado_id'] == 1 ? 'PASÓ' : 'FALLÓ', 'Estado 1', "Estado {$sol['estado_id']}");

$auditoria = $pdo->query("SELECT motivo FROM solicitud_estados WHERE solicitud_id = 7771 ORDER BY id DESC LIMIT 1")->fetchColumn();
addResult('RETEST-04', 'Auditoría Registrada', strpos($auditoria, 'Reasignación') !== false ? 'PASÓ' : 'FALLÓ', 'Log existe', substr($auditoria, 0, 15));

// 2. NUEVA ASIGNACIÓN
$asigResp = httpRequest("{$BASE_URL}?route=coordinador/asignar", 'POST', ['solicitud_id'=>7771, 'profesional_id'=>2, 'csrf_token'=>$csrf], $cfCoo);
addResult('RETEST-05', 'Asignación a otro profesional', $asigResp['code'] == 302 ? 'PASÓ' : 'FALLÓ', 'HTTP 302', "HTTP {$asigResp['code']}");

$sol2 = $pdo->query("SELECT profesional_id, estado_id FROM solicitudes WHERE id = 7771")->fetch();
addResult('RETEST-06', 'Nuevo Profesional Asignado', $sol2['profesional_id'] == 2 ? 'PASÓ' : 'FALLÓ', 'Prof 2', "Prof {$sol2['profesional_id']}");

// 3. REGRESIÓN: VALIDACIÓN DE PAGOS
$pagoResp = httpRequest("{$BASE_URL}?route=coordinador/pagos/validar", 'POST', ['solicitud_id'=>7771, 'es_valido'=>1, 'motivo'=>'OK', 'csrf_token'=>$csrf], $cfCoo);
addResult('RETEST-07', 'Regresión Pagos HTTP', $pagoResp['code'] == 302 ? 'PASÓ' : 'FALLÓ', 'HTTP 302', "HTTP {$pagoResp['code']}");
$pagoVal = $pdo->query("SELECT estado_id FROM pagos WHERE solicitud_id = 7771")->fetchColumn();
addResult('RETEST-08', 'Regresión Pagos BD', $pagoVal == 11 ? 'PASÓ' : 'FALLÓ', 'Estado 11', "Estado {$pagoVal}");

// 4. REGRESIÓN: DASHBOARD
$dash2Get = httpRequest("{$BASE_URL}?route=coordinador/dashboard", 'GET', [], $cfCoo);
addResult('RETEST-09', 'Regresión Dashboard', $dash2Get['code'] == 200 ? 'PASÓ' : 'FALLÓ', 'HTTP 200', "HTTP {$dash2Get['code']}");

// CLEANUP
$pdo->exec("SET FOREIGN_KEY_CHECKS=0");
$pdo->exec("DELETE FROM auditoria WHERE registro_id = 7771");
$pdo->exec("DELETE FROM solicitud_estados WHERE solicitud_id = 7771");
$pdo->exec("DELETE FROM solicitudes WHERE id = 7771");
$pdo->exec("DELETE FROM profesionales WHERE id IN (1, 2)");
$pdo->exec("DELETE FROM pacientes WHERE id = 888");
$pdo->exec("DELETE FROM usuarios WHERE id IN (777, 888, 998, 999)");
$pdo->exec("SET FOREIGN_KEY_CHECKS=1");

echo "\n════════════════════════════════════════════════════════════\n";
echo "RESUMEN RETEST EPICA 04\n";
echo "════════════════════════════════════════════════════════════\n";
$paso = count(array_filter($results, fn($r) => $r['res'] === 'PASÓ'));
$fallo = count(array_filter($results, fn($r) => $r['res'] === 'FALLÓ'));
echo "Total: " . count($results) . " | ✅ PASÓ: {$paso} | ❌ FALLÓ: {$fallo}\n";
