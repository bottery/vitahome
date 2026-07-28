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
$pdo->exec("DELETE FROM auditoria WHERE registro_id IN (7771, 7772, 7773, 7774, 7775)");
$pdo->exec("DELETE FROM solicitud_estados WHERE solicitud_id IN (7771, 7772, 7773, 7774, 7775)");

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

// 7771: Aceptada (estado 2) -> Lista para Iniciar
$pdo->exec("INSERT INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin, estado_id, tarifa) VALUES (7771, 'VH-QA-INI1', 888, 1, 1, 1, '$hoy', '08:00', '09:00', 2, 100)"); 

// 7772: Pendiente (estado 1) -> No se puede iniciar
$pdo->exec("INSERT INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin, estado_id, tarifa) VALUES (7772, 'VH-QA-INI2', 888, 1, 1, 1, '$hoy', '10:00', '11:00', 1, 100)"); 

// 7773: Finalizada (estado 8) -> No se puede iniciar
$pdo->exec("INSERT INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin, estado_id, tarifa) VALUES (7773, 'VH-QA-INI3', 888, 1, 1, 1, '$hoy', '12:00', '13:00', 8, 100)"); 

// 7774: Aceptada (estado 2) PERO de otro profesional
$pdo->exec("INSERT INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin, estado_id, tarifa) VALUES (7774, 'VH-QA-INI4', 888, 2, 1, 1, '$hoy', '14:00', '15:00', 2, 100)"); 

// 7775: Aceptada (estado 2) -> Para prueba de Single Encounter (cuando 7771 ya esté En Curso)
$pdo->exec("INSERT INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin, estado_id, tarifa) VALUES (7775, 'VH-QA-INI5', 888, 1, 1, 1, '$manana', '16:00', '17:00', 2, 100)"); 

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

echo "╔══════════════════════════════════════════════════════════════════╗\n";
echo "║   VitaHome QA — CERTIFICATION EPICA 05 Slice 5.3               ║\n";
echo "║   Inicio de Atención                                             ║\n";
echo "╚══════════════════════════════════════════════════════════════════╝\n\n";

$results = [];
function addResult($id, $desc, $res, $exp, $obt) {
    global $results;
    $results[] = compact('id', 'desc', 'res', 'exp', 'obt');
    printf("%-12s | %-5s | %-40s | Exp: %-20s | Obt: %s\n", $id, $res, $desc, $exp, $obt);
}

// Get CSRF
login('qa_prof1@test.com', $cfProf);
$agGet = httpRequest("{$BASE_URL}?route=profesional/agenda", 'GET', [], $cfProf);
preg_match('/name="csrf_token" value="(.*?)"/', $agGet['body'], $matches);
$csrf = $matches[1] ?? '';

// ==========================================
// 2. VALIDACIÓN DE ESTADOS
// ==========================================
// Intentar iniciar Pendiente (1)
httpRequest("{$BASE_URL}?route=profesional/cita/iniciar", 'POST', ['id'=>7772, 'csrf_token'=>$csrf], $cfProf);
$st2 = $pdo->query("SELECT estado_id FROM solicitudes WHERE id = 7772")->fetchColumn();
addResult('TC-E05-INIST1', 'Val: Bloquear inicio en Pendiente', $st2 == 1 ? 'PASÓ' : 'FALLÓ', 'Estado 1', "Estado {$st2}");

// Intentar iniciar Finalizada (8)
httpRequest("{$BASE_URL}?route=profesional/cita/iniciar", 'POST', ['id'=>7773, 'csrf_token'=>$csrf], $cfProf);
$st3 = $pdo->query("SELECT estado_id FROM solicitudes WHERE id = 7773")->fetchColumn();
addResult('TC-E05-INIST2', 'Val: Bloquear inicio en Finalizada', $st3 == 8 ? 'PASÓ' : 'FALLÓ', 'Estado 8', "Estado {$st3}");

// ==========================================
// 5. SEGURIDAD
// ==========================================
httpRequest("{$BASE_URL}?route=profesional/cita/iniciar", 'POST', ['id'=>7774, 'csrf_token'=>$csrf], $cfProf);
$st4 = $pdo->query("SELECT estado_id FROM solicitudes WHERE id = 7774")->fetchColumn();
addResult('TC-E05-SEC1', 'Seguridad: Impedir inicio ajeno', $st4 == 2 ? 'PASÓ' : 'FALLÓ', 'Estado 2', "Estado {$st4}");

// ==========================================
// 3. CONCURRENCIA
// ==========================================
// Multi-curl para Iniciar 7771 (Doble Clic)
$ch1 = curl_init("{$BASE_URL}?route=profesional/cita/iniciar");
$ch2 = curl_init("{$BASE_URL}?route=profesional/cita/iniciar");
$postData = http_build_query(['id'=>7771, 'csrf_token'=>$csrf]);
foreach ([$ch1, $ch2] as $ch) {
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cfProf);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cfProf);
}
$mh = curl_multi_init();
curl_multi_add_handle($mh, $ch1);
curl_multi_add_handle($mh, $ch2);
$active = null;
do {
    $mrc = curl_multi_exec($mh, $active);
} while ($mrc == CURLM_CALL_MULTI_PERFORM);
while ($active && $mrc == CURLM_OK) {
    if (curl_multi_select($mh) != -1) {
        do {
            $mrc = curl_multi_exec($mh, $active);
        } while ($mrc == CURLM_CALL_MULTI_PERFORM);
    }
}
$res1 = curl_multi_getcontent($ch1);
$res2 = curl_multi_getcontent($ch2);
curl_multi_remove_handle($mh, $ch1);
curl_multi_remove_handle($mh, $ch2);
curl_multi_close($mh);

// ==========================================
// 1. INICIO EXITOSO (A través de la concurrencia)
// ==========================================
$st1 = $pdo->query("SELECT estado_id FROM solicitudes WHERE id = 7771")->fetchColumn();
addResult('TC-E05-INI1', 'Inicio: Transición 2 -> 7', $st1 == 7 ? 'PASÓ' : 'FALLÓ', 'Estado 7', "Estado {$st1}");

$audIni = $pdo->query("SELECT COUNT(*) FROM solicitud_estados WHERE solicitud_id = 7771 AND estado_nuevo_id = 7")->fetchColumn();
addResult('TC-E05-INI2', 'Concurrencia: Solo un registro auditoría', $audIni == 1 ? 'PASÓ' : 'FALLÓ', '1 Registro', "{$audIni} Registros");

$logAud = $pdo->query("SELECT COUNT(*) FROM auditoria WHERE accion = 'iniciar_atencion' AND registro_id = 7771")->fetchColumn();
addResult('TC-E05-INI3', 'Auditoría: Registro general creado', $logAud == 1 ? 'PASÓ' : 'FALLÓ', '1 Registro', "{$logAud} Reg");

// ==========================================
// 4. SINGLE ENCOUNTER
// ==========================================
// Intentar iniciar 7775 mientras 7771 está En Curso (Estado 7)
httpRequest("{$BASE_URL}?route=profesional/cita/iniciar", 'POST', ['id'=>7775, 'csrf_token'=>$csrf], $cfProf);
$st5 = $pdo->query("SELECT estado_id FROM solicitudes WHERE id = 7775")->fetchColumn();
addResult('TC-E05-SING1', 'Single Encounter: Rechazo con otra en curso', $st5 == 2 ? 'PASÓ' : 'FALLÓ', 'Estado 2', "Estado {$st5}");

// CLEANUP
$pdo->exec("SET FOREIGN_KEY_CHECKS=0");
$pdo->exec("DELETE FROM auditoria WHERE registro_id IN (7771, 7772, 7773, 7774, 7775)");
$pdo->exec("DELETE FROM solicitud_estados WHERE solicitud_id IN (7771, 7772, 7773, 7774, 7775)");
$pdo->exec("DELETE FROM solicitudes WHERE codigo LIKE 'VH-QA-%'");
$pdo->exec("DELETE FROM profesionales WHERE id IN (1, 2)");
$pdo->exec("DELETE FROM pacientes WHERE id = 888");
$pdo->exec("DELETE FROM usuarios WHERE email IN ('qa_coordinador@test.com', 'qa_paciente@test.com', 'qa_prof@test.com', 'qa_prof1@test.com')");
$pdo->exec("SET FOREIGN_KEY_CHECKS=1");

if (file_exists($cfProf)) unlink($cfProf);

echo "\n════════════════════════════════════════════════════════════\n";
echo "RESUMEN EPICA 05 - VERTICAL SLICE 5.3\n";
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
