<?php
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'Autoloader.php';
Core\Autoloader::register();

define('ROOT_PATH', dirname(__DIR__));
$storageDir = ROOT_PATH . '/storage/adjuntos/';
if (!is_dir($storageDir)) {
    mkdir($storageDir, 0775, true);
}
// Ensure it's writable at the start
chmod($storageDir, 0777);

$pdo = new PDO('mysql:host=localhost;dbname=vitahome_db;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

// Setup Dummy Data
$pdo->exec("SET FOREIGN_KEY_CHECKS=0");
$pdo->exec("DELETE FROM solicitudes WHERE codigo LIKE 'VH-QA-%'");
$pdo->exec("DELETE FROM usuarios WHERE email IN ('qa_coordinador@test.com', 'qa_paciente@test.com', 'qa_prof@test.com', 'qa_prof1@test.com')");
$pdo->exec("DELETE FROM pacientes WHERE id = 888");
$pdo->exec("DELETE FROM profesionales WHERE id IN (1, 2)");
$pdo->exec("DELETE FROM auditoria WHERE registro_id IN (7771, 7772, 7773, 7774, 7775, 7776)");
$pdo->exec("DELETE FROM solicitud_estados WHERE solicitud_id IN (7771, 7772, 7773, 7774, 7775, 7776)");
$pdo->exec("DELETE FROM atenciones WHERE solicitud_id IN (7771, 7772, 7773, 7774, 7775, 7776)");
$pdo->exec("DELETE FROM adjuntos_clinicos WHERE atencion_id IN (SELECT id FROM atenciones WHERE solicitud_id IN (7771, 7772, 7773, 7774, 7775, 7776))");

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

// 7771: En Curso (estado 7) -> Lista para Finalizar
$pdo->exec("INSERT INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin, estado_id, tarifa) VALUES (7771, 'VH-QA-FIN1', 888, 1, 1, 1, '$hoy', '08:00', '09:00', 7, 100)"); 

// 7772: Pendiente (estado 1) -> No se puede finalizar
$pdo->exec("INSERT INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin, estado_id, tarifa) VALUES (7772, 'VH-QA-FIN2', 888, 1, 1, 1, '$hoy', '10:00', '11:00', 1, 100)"); 

// 7773: Aceptada (estado 2) -> No se puede finalizar
$pdo->exec("INSERT INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin, estado_id, tarifa) VALUES (7773, 'VH-QA-FIN3', 888, 1, 1, 1, '$hoy', '12:00', '13:00', 2, 100)"); 

// 7774: Cancelada (estado 6) -> No se puede finalizar
$pdo->exec("INSERT INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin, estado_id, tarifa) VALUES (7774, 'VH-QA-FIN4', 888, 1, 1, 1, '$hoy', '14:00', '15:00', 6, 100)"); 

// 7775: Finalizada (estado 8) -> No se puede finalizar
$pdo->exec("INSERT INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin, estado_id, tarifa) VALUES (7775, 'VH-QA-FIN5', 888, 1, 1, 1, '$hoy', '16:00', '17:00', 8, 100)"); 

// 7776: En Curso (estado 7) de OTRO Profesional
$pdo->exec("INSERT INTO solicitudes (id, codigo, paciente_id, profesional_id, especialidad_id, modalidad_id, fecha_solicitud, hora_inicio, hora_fin, estado_id, tarifa) VALUES (7776, 'VH-QA-FIN6', 888, 2, 1, 1, '$hoy', '18:00', '19:00', 7, 100)"); 

$pdo->exec("SET FOREIGN_KEY_CHECKS=1");

$BASE_URL = 'http://localhost/VitaHome/public/index.php';

function httpRequest($url, $method = 'GET', $data = [], $cookieFile = null) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        
        // If data contains CURLFile, use multipart/form-data implicitly
        $hasFile = false;
        if (is_array($data)) {
            foreach($data as $k => $v) {
                if ($v instanceof CURLFile) $hasFile = true;
                if (is_array($v)) {
                    foreach($v as $sv) {
                        if ($sv instanceof CURLFile) $hasFile = true;
                    }
                }
            }
        }
        
        if ($hasFile) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        } else {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        }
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
echo "║   VitaHome QA — CERTIFICATION EPICA 05 Slice 5.4               ║\n";
echo "║   Historia Clínica                                               ║\n";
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

$basePost = [
    'diagnostico' => 'Cefalea',
    'tratamiento' => 'Ibuprofeno',
    'csrf_token' => $csrf
];

// ==========================================
// 2. VALIDACIONES DE ESTADO
// ==========================================
$stTests = [
    ['id'=>7772, 'st'=>1, 'name'=>'Pendiente'],
    ['id'=>7773, 'st'=>2, 'name'=>'Aceptada'],
    ['id'=>7774, 'st'=>6, 'name'=>'Cancelada'],
    ['id'=>7775, 'st'=>8, 'name'=>'Finalizada']
];

foreach ($stTests as $i => $test) {
    $req = array_merge($basePost, ['id' => $test['id']]);
    httpRequest("{$BASE_URL}?route=profesional/cita/finalizar", 'POST', $req, $cfProf);
    $estado = $pdo->query("SELECT estado_id FROM solicitudes WHERE id = {$test['id']}")->fetchColumn();
    addResult("TC-E05-HCVAL" . ($i+1), "Bloquear desde {$test['name']}", $estado == $test['st'] ? 'PASÓ' : 'FALLÓ', "Estado {$test['st']}", "Estado {$estado}");
}

// ==========================================
// 6. SEGURIDAD
// ==========================================
httpRequest("{$BASE_URL}?route=profesional/cita/finalizar", 'POST', array_merge($basePost, ['id'=>7776]), $cfProf);
$stSec = $pdo->query("SELECT estado_id FROM solicitudes WHERE id = 7776")->fetchColumn();
addResult('TC-E05-HCSEC1', 'Seguridad: Impedir finalización ajena', $stSec == 7 ? 'PASÓ' : 'FALLÓ', 'Estado 7', "Estado {$stSec}");

// ==========================================
// 3. ARCHIVOS & MIME
// ==========================================
$tempFiles = [];
function createTempFile($name, $content) {
    global $tempFiles;
    $path = __DIR__ . '/' . $name;
    file_put_contents($path, $content);
    $tempFiles[] = $path;
    return $path;
}

$validPng = createTempFile('test.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
$invalidPhp = createTempFile('test.php', '<?php echo "HACK"; ?>');
$fakeMime = createTempFile('fake.png', '<?php echo "HACK"; ?>'); // Extensión PNG pero contenido PHP

// Try fake mime
$reqMime = array_merge($basePost, [
    'id' => 7771,
    'adjunto' => new CURLFile($fakeMime, 'image/png', 'fake.png')
]);
httpRequest("{$BASE_URL}?route=profesional/cita/finalizar", 'POST', $reqMime, $cfProf);
$stMime = $pdo->query("SELECT estado_id FROM solicitudes WHERE id = 7771")->fetchColumn();
addResult('TC-E05-HCFIL1', 'Archivos: Bloquear MIME falsificado', $stMime == 7 ? 'PASÓ' : 'FALLÓ', 'Estado 7', "Estado {$stMime}");

// ==========================================
// 4. ROLLBACK
// ==========================================
// To force a rollback, we will trigger the MIME failure (or size failure)
$hcCountMime = $pdo->query("SELECT COUNT(*) FROM atenciones WHERE solicitud_id = 7771")->fetchColumn();
addResult('TC-E05-HCRBK1', 'Rollback: Mantener estado ante error', $stMime == 7 ? 'PASÓ' : 'FALLÓ', 'Estado 7', "Estado {$stMime}");
addResult('TC-E05-HCRBK2', 'Rollback: Ausencia Historia Clínica', $hcCountMime == 0 ? 'PASÓ' : 'FALLÓ', '0 Registros', "{$hcCountMime} Registros");

// ==========================================
// 5. CONCURRENCIA & 1. CREACIÓN EXITOSA
// ==========================================
$ch1 = curl_init("{$BASE_URL}?route=profesional/cita/finalizar");
$ch2 = curl_init("{$BASE_URL}?route=profesional/cita/finalizar");

// Send multiple CURLFiles using array syntax for PHP
$postDataArr = array_merge($basePost, ['id' => 7771]);
foreach ([$ch1, $ch2] as $ch) {
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postDataArr);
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

$stFin = $pdo->query("SELECT estado_id FROM solicitudes WHERE id = 7771")->fetchColumn();
addResult('TC-E05-HCFIN1', 'Creación Exitosa: Transición 7 -> 8', $stFin == 8 ? 'PASÓ' : 'FALLÓ', 'Estado 8', "Estado {$stFin}");

file_put_contents(__DIR__ . '/debug_res1.txt', $res1);
file_put_contents(__DIR__ . '/debug_res2.txt', $res2);

$hcTotal = $pdo->query("SELECT COUNT(*) FROM atenciones WHERE solicitud_id = 7771")->fetchColumn();
addResult('TC-E05-HCFIN2', 'Concurrencia: Una sola persistencia', $hcTotal == 1 ? 'PASÓ' : 'FALLÓ', '1 Registro', "{$hcTotal} Registros");

$audTot = $pdo->query("SELECT COUNT(*) FROM auditoria WHERE accion = 'iniciar_atencion' OR accion = 'finalizar_atencion' AND registro_id = 7771")->fetchColumn();
addResult('TC-E05-HCAUD1', 'Auditoría: Registro generado correctamente', $audTot > 0 ? 'PASÓ' : 'FALLÓ', '> 0 Registros', "{$audTot} Registros");


// CLEANUP
foreach ($tempFiles as $f) {
    if (file_exists($f)) unlink($f);
}

$pdo->exec("SET FOREIGN_KEY_CHECKS=0");
$pdo->exec("DELETE FROM auditoria WHERE registro_id IN (7771, 7772, 7773, 7774, 7775, 7776)");
$pdo->exec("DELETE FROM solicitud_estados WHERE solicitud_id IN (7771, 7772, 7773, 7774, 7775, 7776)");
$pdo->exec("DELETE FROM adjuntos_clinicos WHERE atencion_id IN (SELECT id FROM atenciones WHERE solicitud_id IN (7771, 7772, 7773, 7774, 7775, 7776))");
$pdo->exec("DELETE FROM atenciones WHERE solicitud_id IN (7771, 7772, 7773, 7774, 7775, 7776)");
$pdo->exec("DELETE FROM solicitudes WHERE codigo LIKE 'VH-QA-%'");
$pdo->exec("DELETE FROM profesionales WHERE id IN (1, 2)");
$pdo->exec("DELETE FROM pacientes WHERE id = 888");
$pdo->exec("DELETE FROM usuarios WHERE email IN ('qa_coordinador@test.com', 'qa_paciente@test.com', 'qa_prof@test.com', 'qa_prof1@test.com')");
$pdo->exec("SET FOREIGN_KEY_CHECKS=1");

if (file_exists($cfProf)) unlink($cfProf);

echo "\n════════════════════════════════════════════════════════════\n";
echo "RESUMEN EPICA 05 - VERTICAL SLICE 5.4\n";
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
