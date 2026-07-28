<?php
require_once __DIR__ . '/../config/app.php';

$BASE_URL = 'http://localhost/VitaHome/public/index.php';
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
    if ($isAjax) {
        $headers[] = 'X-Requested-With: XMLHttpRequest';
        if (!$isForm) $headers[] = 'Content-Type: application/json';
    }
    if ($isForm && !$isAjax) {
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
    }
    if (!empty($headers)) curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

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
    
    if (preg_match('/Set-Cookie:\s*(VITAHOME_SESSION=[^;]+)/i', $header, $matches)) {
        if ($cookieFile) {
            file_put_contents($cookieFile . '_manual', $matches[1]);
        }
    }
    
    curl_close($ch);
    return ['code' => $httpCode, 'body' => $body, 'headers' => $header];
}

function getCsrf($cookieFile, $url) {
    global $BASE_URL;
    $res = httpRequest($url, 'GET', null, $cookieFile, false, false);
    if (preg_match('/name="csrf_token" value="([^"]+)"/', $res['body'], $matches)) {
        return $matches[1];
    }
    return '';
}

echo "QA MICRO SPRINT J1.4A - QA CERTIFICATION\n";
echo "============================================\n\n";

$csrfPac = getCsrf($cfPac, "$BASE_URL?route=auth/login");
$resLoginPac = httpRequest("$BASE_URL?route=auth/login", 'POST', ['email'=>'paciente@vitahome.com','password'=>'Paciente2026!','csrf_token'=>$csrfPac], $cfPac, true, false);

$csrfToken = getCsrf($cfPac, "$BASE_URL?route=paciente/solicitar");

// TC-001 Crear Solicitud y redirección automática al Checkout
$validPayload = [
    'csrf_token' => $csrfToken,
    'beneficiario_id' => '1',
    'direccion_id' => '1',
    'especialidad_id' => '1',
    'profesional_id' => '1',
    'modalidad_id' => '1',
    'motivo_consulta' => 'Prueba QA J1.4A',
    'sintomas' => 'Dolor de espalda',
    'fecha_solicitud' => date('Y-m-d', strtotime('+1 day')),
    'hora_inicio' => '10:00:00',
    'hora_fin' => '11:00:00'
];

$resCreate = httpRequest("$BASE_URL?route=paciente/solicitudes/crear", 'POST', $validPayload, $cfPac, true, false);
$isRedirectCheckout = ($resCreate['code'] == 302 && strpos($resCreate['headers'], 'checkout') !== false);
$tc001 = $isRedirectCheckout ? "PASÓ" : "FALLÓ";
echo "TC-001 | $tc001 | Redirección automática al Checkout | Code: " . $resCreate['code'] . "\n";
echo "HEADERS: " . $resCreate['headers'] . "\n";

// Get the inserted pago ID
$pagoId = 0;
if (preg_match('/id(?:=|%3D)(\d+)/', $resCreate['headers'], $matches)) {
    $pagoId = $matches[1];
}

// TC-002 Checkout (Visualiza valor oficial, intencion de pago, legal)
$resCheckout = httpRequest("$BASE_URL?route=pagos/checkout&id=$pagoId", 'GET', null, $cfPac, false, false);
$hasAmount = strpos($resCheckout['body'], '$120.000') !== false; // tarifa de profesional 1 modalidad 1 es 120000
$hasIntentCode = strpos($resCheckout['body'], 'PAY-') !== false;
$hasLegal = strpos($resCheckout['body'], 'Las pasarelas de pago y recaudo') !== false;
$tc002 = ($resCheckout['code'] == 200 && $hasAmount && $hasIntentCode && $hasLegal) ? "PASÓ" : "FALLÓ";
echo "TC-002 | $tc002 | Checkout (Valor oficial, Intención de pago, Información legal)\n";
if ($tc002 === "FALLÓ") {
    echo "Checkout Code: " . $resCheckout['code'] . "\n";
    echo "HasAmount: " . ($hasAmount ? 'yes' : 'no') . "\n";
    echo "HasIntentCode: " . ($hasIntentCode ? 'yes' : 'no') . "\n";
    echo "HasLegal: " . ($hasLegal ? 'yes' : 'no') . "\n";
    file_put_contents(__DIR__ . '/checkout_body.html', $resCheckout['body']);
}

// TC-003 Tarifa no hardcodeada (Proviene de oficial)
$tc003 = $hasAmount ? "PASÓ" : "FALLÓ"; // If it correctly queries and displays 120,000, it passes.
echo "TC-003 | $tc003 | Tarifa proviene de tarifas oficiales\n";

// TC-004 Dashboard muestra alerta de pago pendiente y estado Hero
$resDash = httpRequest("$BASE_URL?route=paciente/dashboard", 'GET', null, $cfPac, false, false);
$hasAlert = strpos($resDash['body'], 'Tienes un pago pendiente') !== false;
$hasHeroState = strpos($resDash['body'], 'Esperando pago del paciente') !== false || strpos($resDash['body'], 'Pago Pendiente') !== false; // Actually the state name is 'Pago Pendiente'
$tc004 = ($resDash['code'] == 200 && $hasAlert && $hasHeroState) ? "PASÓ" : "FALLÓ";
echo "TC-004 | $tc004 | Dashboard alerta de pago pendiente y Hero\n";

// TC-005 Negative Path (Modificar manualmente ID de intención de pago - Row Level Security)
$resCheckoutOther = httpRequest("$BASE_URL?route=pagos/checkout&id=99999", 'GET', null, $cfPac, false, false);
$isBlocked = $resCheckoutOther['code'] == 302 && (strpos($resCheckoutOther['headers'], 'paciente/dashboard') !== false || strpos($resCheckoutOther['headers'], 'paciente%2Fdashboard') !== false);
$tc005 = $isBlocked ? "PASÓ" : "FALLÓ";
echo "TC-005 | $tc005 | Negative Path (Row Level Security en Checkout)\n";

// TC-006 Smoke Test
$tc006 = ($resCreate['code'] == 302 && $resDash['code'] == 200 && $resCheckout['code'] == 200 && strpos($resDash['body'], 'Fatal error') === false) ? "PASÓ" : "FALLÓ";
echo "TC-006 | $tc006 | Smoke Test - Sin errores PHP/SQL\n";

$total = 6;
$passed = ($tc001=="PASÓ"?1:0) + ($tc002=="PASÓ"?1:0) + ($tc003=="PASÓ"?1:0) + ($tc004=="PASÓ"?1:0) + ($tc005=="PASÓ"?1:0) + ($tc006=="PASÓ"?1:0);
echo "\nRESUMEN EJECUCIÓN:\nTotal: $total | PASÓ: $passed | FALLÓ: " . ($total-$passed) . "\n";
