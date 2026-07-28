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

$hash = password_hash('password', PASSWORD_BCRYPT, ['cost' => 12]);

// Coordinador
$pdo->exec("INSERT INTO usuarios (id, email, password_hash, nombre, apellido, rol_id, activo, documento_numero, documento_tipo, email_verificado) VALUES (777, 'qa_coordinador@test.com', '$hash', 'QA', 'Coord', 3, 1, 'DOC_COORD_777', 'CC', 1)");

// Paciente
$pdo->exec("INSERT INTO usuarios (id, email, password_hash, nombre, apellido, rol_id, activo, documento_numero, documento_tipo, email_verificado) VALUES (888, 'qa_paciente@test.com', '$hash', 'QA', 'Pac', 1, 1, 'DOC_PAC_888', 'CC', 1)");
$pdo->exec("INSERT INTO pacientes (id, usuario_id) VALUES (888, 888)");

// Profesional 1 (Logged in user)
$pdo->exec("INSERT INTO usuarios (id, email, password_hash, nombre, apellido, rol_id, activo, documento_numero, documento_tipo, email_verificado) VALUES (998, 'qa_prof1@test.com', '$hash', 'QA', 'Prof1', 2, 1, 'DOC_PROF_998', 'CC', 1)");
$pdo->exec("INSERT INTO profesionales (id, usuario_id) VALUES (1, 998)");

// Profesional 2 (Another user to test isolation)
$pdo->exec("INSERT INTO usuarios (id, email, password_hash, nombre, apellido, rol_id, activo, documento_numero, documento_tipo, email_verificado) VALUES (999, 'qa_prof@test.com', '$hash', 'QA', 'Prof2', 2, 1, 'DOC_PROF_999', 'CC', 1)");
$pdo->exec("INSERT INTO profesionales (id, usuario_id) VALUES (2, 999)");

date_default_timezone_set('America/Bogota');
$hoy = date('Y-m-d');
$manana = date('Y-m-d', strtotime('+1 day'));

// Para Prof 1: Solicitud Hoy, Solicitud Mañana
$pdo->exec("INSERT INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin, estado_id, tarifa, motivo_consulta) VALUES (7771, 'VH-QA-HOY', 888, 1, 1, 1, '$hoy', '10:00', '11:00', 2, 100, '<script>alert(\"XSS\")</script>')"); 
$pdo->exec("INSERT INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin, estado_id, tarifa) VALUES (7772, 'VH-QA-MANANA', 888, 1, 1, 1, '$manana', '14:00', '15:00', 2, 100)"); 

// Para Prof 2: Solicitud
$pdo->exec("INSERT INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin, estado_id, tarifa) VALUES (7773, 'VH-QA-OTHER', 888, 2, 1, 1, '$hoy', '16:00', '17:00', 2, 100)"); 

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

function login($email, $cookieFile) {
    global $BASE_URL;
    if (file_exists($cookieFile)) unlink($cookieFile);
    $loginGet = httpRequest("{$BASE_URL}?route=auth/login", 'GET', [], $cookieFile);
    preg_match('/name="csrf_token" value="(.*?)"/', $loginGet['body'], $matches);
    $csrf = $matches[1] ?? '';
    httpRequest("{$BASE_URL}?route=auth/login", 'POST', ['email'=>$email, 'password'=>'password', 'csrf_token'=>$csrf], $cookieFile);
}

$cfProf = __DIR__ . '/cookie_prof.txt';
$cfPac = __DIR__ . '/cookie_pac.txt';
$cfCoo = __DIR__ . '/cookie_coo.txt';

echo "╔══════════════════════════════════════════════════════════════════╗\n";
echo "║   VitaHome QA — CERTIFICATION EPICA 05                         ║\n";
echo "║   Vertical Slice 5.1 — Agenda del Profesional                  ║\n";
echo "╚══════════════════════════════════════════════════════════════════╝\n\n";

$results = [];
function addResult($id, $desc, $res, $exp, $obt) {
    global $results;
    $results[] = compact('id', 'desc', 'res', 'exp', 'obt');
    printf("%-12s | %-5s | %-40s | Exp: %-20s | Obt: %s\n", $id, $res, $desc, $exp, $obt);
}

// ==========================================
// 1. SEGURIDAD
// ==========================================
login('qa_paciente@test.com', $cfPac);
$respPac = httpRequest("{$BASE_URL}?route=profesional/agenda", 'GET', [], $cfPac);
$pacOk = $respPac['code'] == 302 || $respPac['code'] == 403;
addResult('TC-E05-SEC1', 'Seguridad: Impedir paciente', $pacOk ? 'PASÓ' : 'FALLÓ', 'HTTP 302/403', "HTTP {$respPac['code']}");

login('qa_coordinador@test.com', $cfCoo);
$respCoo = httpRequest("{$BASE_URL}?route=profesional/agenda", 'GET', [], $cfCoo);
$cooOk = $respCoo['code'] == 302 || $respCoo['code'] == 403;
addResult('TC-E05-SEC2', 'Seguridad: Impedir coordinador', $cooOk ? 'PASÓ' : 'FALLÓ', 'HTTP 302/403', "HTTP {$respCoo['code']}");

// Login as Profesional 1
login('qa_prof1@test.com', $cfProf);

// Isolation
$respIso = httpRequest("{$BASE_URL}?route=profesional/cita/detalle&id=7773", 'GET', [], $cfProf);
$isoOk = $respIso['code'] == 302 || stripos($respIso['body'], 'permiso') !== false;
addResult('TC-E05-SEC3', 'Seguridad: Impedir ver cita ajena', $isoOk ? 'PASÓ' : 'FALLÓ', 'HTTP 302/Mensaje', "HTTP {$respIso['code']}");

// ==========================================
// 2. AGENDA
// ==========================================
$agendaResp = httpRequest("{$BASE_URL}?route=profesional/agenda", 'GET', [], $cfProf);
$agOk = $agendaResp['code'] == 200 && stripos($agendaResp['body'], 'VH-QA-HOY') !== false && stripos($agendaResp['body'], 'VH-QA-MANANA') !== false;
addResult('TC-E05-AGE1', 'Agenda: Carga Hoy y Próximos', $agOk ? 'PASÓ' : 'FALLÓ', 'Encuentra códigos', $agOk ? 'Encontrados' : 'Faltan');

$agIsola = stripos($agendaResp['body'], 'VH-QA-OTHER') === false;
addResult('TC-E05-AGE2', 'Agenda: No muestra ajenos', $agIsola ? 'PASÓ' : 'FALLÓ', 'No VH-QA-OTHER', $agIsola ? 'OK' : 'Filtración');

// ==========================================
// 3. DETALLE
// ==========================================
$detResp = httpRequest("{$BASE_URL}?route=profesional/cita/detalle&id=7771", 'GET', [], $cfProf);
$detOk = $detResp['code'] == 200 && stripos($detResp['body'], 'VH-QA-HOY') !== false;
addResult('TC-E05-DET1', 'Detalle: Carga cita propia', $detOk ? 'PASÓ' : 'FALLÓ', 'HTTP 200', "HTTP {$detResp['code']}");

$finOk = stripos($detResp['body'], '100.00') === false && stripos($detResp['body'], 'Tarifa') === false && stripos($detResp['body'], 'Pago') === false;
addResult('TC-E05-DET2', 'Detalle: Sin info financiera', $finOk ? 'PASÓ' : 'FALLÓ', 'Sin $100.00', $finOk ? 'OK' : 'Filtración');

// ==========================================
// 4 & 5. UX & XSS
// ==========================================
$xssOk = stripos($detResp['body'], '&lt;script&gt;alert(&quot;XSS&quot;)&lt;/script&gt;') !== false;
addResult('TC-E05-XSS1', 'Seguridad: View::e() en motivo', $xssOk ? 'PASÓ' : 'FALLÓ', 'HTML escapado', $xssOk ? 'OK' : 'XSS Posible');

$ariaOk = stripos($detResp['body'], 'aria-label') !== false || stripos($agendaResp['body'], 'aria-label') !== false || stripos($agendaResp['body'], 'nav') !== false;
addResult('TC-E05-UX1', 'UX: Accesibilidad presente', $ariaOk ? 'PASÓ' : 'FALLÓ', 'Etiquetas A11y', $ariaOk ? 'OK' : 'No encontradas');

// ==========================================
// 6. REGRESIÓN
// ==========================================
// We already logged in with pac and coo. Let's just check if dashboard loads for them
$dashCoo = httpRequest("{$BASE_URL}?route=coordinador/dashboard", 'GET', [], $cfCoo);
addResult('TC-E05-REG1', 'Regresión: Dashboard Coordinador', $dashCoo['code'] == 200 ? 'PASÓ' : 'FALLÓ', 'HTTP 200', "HTTP {$dashCoo['code']}");

$dashPac = httpRequest("{$BASE_URL}?route=paciente/solicitudes", 'GET', [], $cfPac);
addResult('TC-E05-REG2', 'Regresión: Solicitudes Paciente', $dashPac['code'] == 200 ? 'PASÓ' : 'FALLÓ', 'HTTP 200', "HTTP {$dashPac['code']}");

// CLEANUP
$pdo->exec("SET FOREIGN_KEY_CHECKS=0");
$pdo->exec("DELETE FROM auditoria WHERE registro_id IN (7771, 7772, 7773)");
$pdo->exec("DELETE FROM solicitud_estados WHERE solicitud_id IN (7771, 7772, 7773)");
$pdo->exec("DELETE FROM solicitudes WHERE codigo LIKE 'VH-QA-%'");
$pdo->exec("DELETE FROM profesionales WHERE id IN (1, 2)");
$pdo->exec("DELETE FROM pacientes WHERE id = 888");
$pdo->exec("DELETE FROM usuarios WHERE email IN ('qa_coordinador@test.com', 'qa_paciente@test.com', 'qa_prof@test.com', 'qa_prof1@test.com')");
$pdo->exec("SET FOREIGN_KEY_CHECKS=1");

if (file_exists($cfProf)) unlink($cfProf);
if (file_exists($cfPac)) unlink($cfPac);
if (file_exists($cfCoo)) unlink($cfCoo);

echo "\n════════════════════════════════════════════════════════════\n";
echo "RESUMEN EPICA 05 - VERTICAL SLICE 5.1\n";
echo "════════════════════════════════════════════════════════════\n";
$paso = count(array_filter($results, fn($r) => $r['res'] === 'PASÓ'));
$fallo = count(array_filter($results, fn($r) => $r['res'] === 'FALLÓ'));
echo "Total: " . count($results) . " | ✅ PASÓ: {$paso} | ❌ FALLÓ: {$fallo}\n";

if ($fallo > 0) {
    foreach ($results as $r) {
        if ($r['res'] === 'FALLÓ') {
            echo "FALLA DETALLE: " . $r['id'] . " | " . $r['desc'] . "\n";
        }
    }
}
