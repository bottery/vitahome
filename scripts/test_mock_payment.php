<?php
require_once __DIR__ . '/../core/Autoloader.php';
\Core\Autoloader::register();

// Dependencias
require_once __DIR__ . '/../core/EventBus.php';
require_once __DIR__ . '/../app/events.php'; // Cargar listeners

use App\Services\PaymentService;
use App\Services\MockPaymentGateway;

$gateway = new MockPaymentGateway();
$service = new PaymentService($gateway);

$solicitudId = 1001; // Mock Solicitud ID
$amount = 150000;
$methodId = 1; // Tarjeta

function printResult($name, $closure) {
    echo "====================================\n";
    echo "Ejecutando: $name\n";
    try {
        $closure();
        echo "[ÉXITO]\n";
    } catch (\Exception $e) {
        echo "[EXCEPCIÓN] " . $e->getMessage() . "\n";
    }
    echo "\n";
}

// Caso 1: Pago Aprobado
printResult("Caso 1: Pago aprobado completo", function() use ($service, $solicitudId, $amount, $methodId) {
    $intentId = $service->crearPaymentIntent($solicitudId, $amount, 'COP', ['scenario' => 'success']);
    $providerId = 'mock_intent_success';
    $paymentId = $service->autorizarPago($intentId, $solicitudId, $methodId, $amount, $providerId);
    $service->confirmarPago($paymentId, $amount, $providerId);
});

// Caso 2: Pago Rechazado
printResult("Caso 2: Pago rechazado en autorización", function() use ($service, $solicitudId, $amount, $methodId) {
    $intentId = $service->crearPaymentIntent($solicitudId, $amount, 'COP', ['scenario' => 'reject']);
    $providerId = 'mock_intent_reject';
    $paymentId = $service->autorizarPago($intentId, $solicitudId, $methodId, $amount, $providerId);
});

// Caso 3: Pago Cancelado
printResult("Caso 3: Pago cancelado por el usuario/sistema", function() use ($service, $solicitudId, $amount, $methodId) {
    $intentId = $service->crearPaymentIntent($solicitudId, $amount, 'COP', ['scenario' => 'success_to_cancel']);
    $providerId = 'mock_intent_success_to_cancel';
    $paymentId = $service->autorizarPago($intentId, $solicitudId, $methodId, $amount, $providerId);
    $service->cancelarPago($paymentId, $amount, $providerId);
});

// Caso 4: Timeout
printResult("Caso 4: Timeout del proveedor", function() use ($service, $solicitudId, $amount) {
    $service->crearPaymentIntent($solicitudId, $amount, 'COP', ['scenario' => 'timeout']);
});

// Caso 5: Reembolso
printResult("Caso 5: Reembolso", function() use ($service, $solicitudId, $amount, $methodId) {
    $intentId = $service->crearPaymentIntent($solicitudId, $amount, 'COP', ['scenario' => 'success_to_refund']);
    $providerId = 'mock_intent_success_to_refund';
    $paymentId = $service->autorizarPago($intentId, $solicitudId, $methodId, $amount, $providerId);
    $service->confirmarPago($paymentId, $amount, $providerId);
    $service->reembolsarPago($paymentId, $amount, $providerId);
});

echo "Pruebas finalizadas. Revise la base de datos (tablas payment_* y auditoria) para validar registros.\n";
