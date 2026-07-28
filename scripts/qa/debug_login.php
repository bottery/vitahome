<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');
$BASE_URL = 'http://localhost/VitaHome/public/index.php';

function httpRequest($url, $method = 'GET', $postData = [], $cookieFile = null) {
    $ch = curl_init();
    curl_setopt_array($ch, [CURLOPT_URL => $url, CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 15]);
    if ($cookieFile) { curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile); curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile); }
    if ($method === 'POST') { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData)); }
    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return ['code' => $httpCode, 'headers' => substr($response, 0, $headerSize), 'body' => substr($response, $headerSize)];
}
function extractCsrf($html) {
    if (preg_match('/name="csrf_token"\s+value="([a-f0-9]+)"/i', $html, $m)) return $m[1];
    return null;
}

$cf = tempnam(sys_get_temp_dir(), 'vh_');
$lp = httpRequest("{$BASE_URL}?route=auth/login", 'GET', [], $cf);
$csrf = extractCsrf($lp['body']);
$lr = httpRequest("{$BASE_URL}?route=auth/login", 'POST', ['email'=>'paciente@vitahome.com','password'=>'Paciente2026!','csrf_token'=>$csrf], $cf);

echo "Login status: " . $lr['code'] . "\n";
echo "Login headers: \n" . $lr['headers'] . "\n";

$formResp = httpRequest("{$BASE_URL}?route=paciente/solicitar", 'GET', [], $cf);
echo "Form status: " . $formResp['code'] . "\n";
echo "Form headers: \n" . $formResp['headers'] . "\n";

$isForm = stripos($formResp['body'], 'form-solicitar') !== false;
echo "Is Form: " . ($isForm ? "YES" : "NO") . "\n";
@unlink($cf);
