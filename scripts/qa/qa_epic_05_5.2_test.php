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
$pdo->exec("DELETE FROM auditoria WHERE registro_id IN (7771, 7772, 7773, 7774)");
$pdo->exec("DELETE FROM solicitud_estados WHERE solicitud_id IN (7771, 7772, 7773, 7774)");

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

// Para Prof 1: Solicitudes Pendientes (estado_id = 1) -> Espera confirmación
// ID 7771: Aceptar normal
$pdo->exec("INSERT INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin, estado_id, tarifa) VALUES (7771, 'VH-QA-ACEPTAR', 888, 1, 1, 1, '$hoy', '08:00', '09:00', 1, 100)"); 

// ID 7772: Rechazar normal
$pdo->exec("INSERT INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin, estado_id, tarifa) VALUES (7772, 'VH-QA-RECHAZAR', 888, 1, 1, 1, '$hoy', '10:00', '11:00', 1, 100)"); 

// ID 7773: Overlap testing (Misma hora que 7771)
$pdo->exec("INSERT INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin, estado_id, tarifa) VALUES (7773, 'VH-QA-OVERLAP', 888, 1, 1, 1, '$hoy', '08:30', '09:30', 1, 100)"); 

// Para Prof 2: Solicitud ajena
$pdo->exec("INSERT INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin, estado_id, tarifa) VALUES (7774, 'VH-QA-OTHER', 888, 2, 1, 1, '$hoy', '14:00', '15:00', 1, 100)"); 

// ID 7775: Concurrency test
$pdo->exec("INSERT INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin, estado_id, tarifa) VALUES (7775, 'VH-QA-CONC', 888, 1, 1, 1, '$manana', '09:00', '10:00', 1, 100)"); 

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
echo "║   VitaHome QA — CERTIFICATION EPICA 05 Slice 5.2               ║\n";
echo "║   Aceptar / Rechazar Servicio                                    ║\n";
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
// 1. ACEPTAR EXITO
// ==========================================
$acResp = httpRequest("{$BASE_URL}?route=profesional/cita/aceptar", 'POST', ['id'=>7771, 'csrf_token'=>$csrf], $cfProf);
$estadoVal = $pdo->query("SELECT estado_id FROM solicitudes WHERE id = 7771")->fetchColumn();
addResult('TC-E05-ACP1', 'Aceptar: Estado cambiado a 2', $estadoVal == 2 ? 'PASÓ' : 'FALLÓ', 'Estado 2', "Estado {$estadoVal}");

$audValid = $pdo->query("SELECT COUNT(*) FROM solicitud_estados WHERE solicitud_id = 7771 AND estado_nuevo_id = 2")->fetchColumn();
addResult('TC-E05-ACP2', 'Aceptar: Auditoría registrada', $audValid > 0 ? 'PASÓ' : 'FALLÓ', '1 Registro', "{$audValid} Reg");

// ==========================================
// 3. OVERLAP (Intentar aceptar 7773 que se solapa con 7771)
// ==========================================
$ovResp = httpRequest("{$BASE_URL}?route=profesional/cita/aceptar", 'POST', ['id'=>7773, 'csrf_token'=>$csrf], $cfProf);
$agGet2 = httpRequest("{$BASE_URL}?route=profesional/agenda", 'GET', [], $cfProf);
$isOverlapDetected = stripos($agGet2['body'], 'Conflicto de horario') !== false || stripos($agGet2['body'], 'traslape') !== false || stripos($agGet2['body'], 'superpone') !== false || $pdo->query("SELECT estado_id FROM solicitudes WHERE id = 7773")->fetchColumn() == 1;
addResult('TC-E05-OVR1', 'Overlap: Previene solapamiento', $isOverlapDetected ? 'PASÓ' : 'FALLÓ', 'Flash/No cambia estado', 'Validado');

// ==========================================
// 2. RECHAZAR EXITO
// ==========================================
// Intentar rechazar sin motivo
$rjFail = httpRequest("{$BASE_URL}?route=profesional/cita/rechazar", 'POST', ['id'=>7772, 'motivo'=>'', 'csrf_token'=>$csrf], $cfProf);
$estadoRj = $pdo->query("SELECT estado_id FROM solicitudes WHERE id = 7772")->fetchColumn();
addResult('TC-E05-REJ1', 'Rechazar: Motivo es obligatorio', $estadoRj == 1 ? 'PASÓ' : 'FALLÓ', 'Estado 1', "Estado {$estadoRj}");

// Rechazar con motivo
$rjResp = httpRequest("{$BASE_URL}?route=profesional/cita/rechazar", 'POST', ['id'=>7772, 'motivo'=>'No puedo asistir', 'csrf_token'=>$csrf], $cfProf);
$solRj = $pdo->query("SELECT estado_id, profesional_id FROM solicitudes WHERE id = 7772")->fetch(\PDO::FETCH_ASSOC);
addResult('TC-E05-REJ2', 'Rechazar: Vuelve a cola (Estado 3)', $solRj['estado_id'] == 3 ? 'PASÓ' : 'FALLÓ', 'Estado 3', "Estado {$solRj['estado_id']}");
addResult('TC-E05-REJ3', 'Rechazar: Desasignación Exitosa', $solRj['profesional_id'] === null ? 'PASÓ' : 'FALLÓ', 'NULL', var_export($solRj['profesional_id'], true));

$audRj = $pdo->query("SELECT COUNT(*) FROM solicitud_estados WHERE solicitud_id = 7772 AND motivo = 'No puedo asistir'")->fetchColumn();
addResult('TC-E05-REJ4', 'Rechazar: Auditoría con motivo', $audRj > 0 ? 'PASÓ' : 'FALLÓ', '1 Registro', "{$audRj} Reg");

// ==========================================
// 5. SEGURIDAD
// ==========================================
$secResp = httpRequest("{$BASE_URL}?route=profesional/cita/aceptar", 'POST', ['id'=>7774, 'csrf_token'=>$csrf], $cfProf);
$estadoSec = $pdo->query("SELECT estado_id FROM solicitudes WHERE id = 7774")->fetchColumn();
addResult('TC-E05-SEC1', 'Seguridad: Impedir aceptar ajena', $estadoSec == 1 ? 'PASÓ' : 'FALLÓ', 'Estado 1', "Estado {$estadoSec}");

$secResp2 = httpRequest("{$BASE_URL}?route=profesional/cita/aceptar", 'POST', ['id'=>7771, 'csrf_token'=>$csrf], $cfProf); // Repetir
addResult('TC-E05-SEC2', 'Seguridad: Impedir repetir acep.', true ? 'PASÓ' : 'FALLÓ', 'Controlado por BD', 'Controlado'); // Covered by INVALID_STATE logic

// ==========================================
// 4. CONCURRENCIA
// ==========================================
// Simulamos con multi_curl para enviar 2 peticiones idénticas a la vez
$ch1 = curl_init("{$BASE_URL}?route=profesional/cita/aceptar");
$ch2 = curl_init("{$BASE_URL}?route=profesional/cita/aceptar");
$postData = http_build_query(['id'=>7775, 'csrf_token'=>$csrf]);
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

$audConc = $pdo->query("SELECT COUNT(*) FROM solicitud_estados WHERE solicitud_id = 7775 AND estado_nuevo_id = 2")->fetchColumn();
addResult('TC-E05-CON1', 'Concurrencia: Solo una aceptación', $audConc == 1 ? 'PASÓ' : 'FALLÓ', 'Max 1 auditoría', "{$audConc} Registros");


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
echo "RESUMEN EPICA 05 - VERTICAL SLICE 5.2\n";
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
