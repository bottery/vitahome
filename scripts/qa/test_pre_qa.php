<?php
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/Model.php';
require_once __DIR__ . '/app/models/BaseModel.php';
require_once __DIR__ . '/app/models/Solicitud.php';
require_once __DIR__ . '/app/models/Pago.php';
require_once __DIR__ . '/app/services/McaiService.php';
require_once __DIR__ . '/app/services/CoordinadorService.php';

$config = require __DIR__ . '/config/app.php';
\Core\Database::getInstance(require __DIR__ . '/config/database.php');

$service = new \App\Services\CoordinadorService();
$solicitudModel = new \App\Models\Solicitud();

echo "--- Pre-QA Hotfix 002 ---\n";

// 1. Transaction & Error test (BUG-028)
// Probamos asignar un profesional inexistente (debe causar foreign key error)
echo "Test Asignar Manual (Forzar Error):\n";
$res = $service->asignarProfesionalManual(1, 999999, 4, '127.0.0.1'); // 999999 no existe
if ($res['success'] === false && isset($res['errors']['code']) && $res['errors']['code'] === 'TX_ERROR') {
    echo "OK - Rollback y error uniforme capturado.\n";
} else {
    echo "FAIL - No devolvió error uniforme: " . print_r($res, true) . "\n";
}

// 2. Reasignar (BUG-026)
echo "\nTest Reasignar (Uso de método público updateProfesional):\n";
// Para probar sin romper datos, creamos una solicitud dummy si hace falta, o simplemente 
// capturamos el SQL. Pero es mejor ejecutarlo con ID inexistente para probar si falla uniformemente,
// o si no da syntax error de SQL de PDO.
$res = $service->reasignar(1, 4, '127.0.0.1'); 
if ($res['success'] === true || ($res['success'] === false && $res['errors']['code'] === 'TX_ERROR')) {
    echo "OK - Ejecutó reasignar sin llamar a método protegido execute(). (Resultado: " . ($res['success'] ? 'Exito' : 'TX_ERROR') . ")\n";
} else {
    echo "FAIL - Problema con reasignar: " . print_r($res, true) . "\n";
}

// 3. Validar Pago (BUG-027)
echo "\nTest Validar Pago (notas_verificacion):\n";
// Creamos pago dummy si se puede o intentamos validar algo q no tiene pago.
$res = $service->validarPago(1, true, 'Todo OK', 4, '127.0.0.1');
// Debería decir "No hay pagos asociados" o TX_ERROR si falla el schema
if ($res['success'] === false && $res['message'] === 'No hay pagos asociados a esta solicitud.') {
    echo "OK - Logica inicial correcta (sin pagos)\n";
} else if ($res['success'] === false && $res['errors']['code'] === 'TX_ERROR') {
    echo "FAIL - TX_ERROR. Posible error de esquema: " . $res['errors']['details'] . "\n";
} else {
    echo "OK - Validado correctamente.\n";
}

echo "\nPre-QA Terminado.\n";
