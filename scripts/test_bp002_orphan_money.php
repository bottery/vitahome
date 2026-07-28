<?php
/**
 * Test BREAKPOINT-002: The Orphan Money (Standalone, sin BD)
 *
 * Prueba aislada que verifica la lógica de compensación del PaymentService.
 * Usa Reflection para evitar constructores que requieren MySQL.
 */

if (!defined('ROOT_PATH')) define('ROOT_PATH', dirname(__DIR__));
if (!defined('CONFIG_PATH')) define('CONFIG_PATH', ROOT_PATH . '/config');

require_once ROOT_PATH . '/core/Autoloader.php';
\Core\Autoloader::register();

// ================================================================
// Subclases con override del comportamiento de BD
// ================================================================

/**
 * PaymentIntent que explota al hacer updateStatus('SUCCEEDED')
 * simulando un Deadlock de base de datos.
 */
class DeadlockPaymentIntent extends \App\Models\PaymentIntent
{
    // Saltamos el constructor padre (evita Database::getInstance)
    public function __construct() {}

    public function create(array $data): int { return 1; }

    public function updateStatus(int $id, string $status): void
    {
        if ($status === 'SUCCEEDED') {
            throw new \PDOException(
                "SQLSTATE[40001]: Serialization failure: 1213 Deadlock found when trying to get lock"
            );
        }
    }
}

class StubPayment extends \App\Models\Payment
{
    public function __construct() {}
    public function create(array $data): int { return 10; }
    public function updateStatus(int $id, string $status): void {}
}

class StubPaymentTransaction extends \App\Models\PaymentTransaction
{
    public function __construct() {}
    public function create(array $data): int { return 100; }
}

class StubAuditoria extends \App\Models\Auditoria
{
    public function __construct() {}
    public function log(
        ?int $usuarioId,
        string $accion,
        ?string $tablaAfectada = null,
        ?int $registroId = null,
        ?array $datosAnteriores = null,
        ?array $datosNuevos = null,
        ?string $ip = null,
        ?string $userAgent = null
    ): int { return 1; }
}

// ================================================================
// Gateway espía: registra qué métodos fueron invocados
// ================================================================
class SpyGateway implements \App\Services\PaymentGatewayInterface
{
    public bool $authorizeCalled = false;
    public bool $cancelCalled = false;

    public function createIntent(float $amount, string $currency, array $metadata = []): array
    {
        return ['success' => true, 'intent_id' => 'spy_001'];
    }
    public function authorize(string $intentId, string $paymentMethodId): array
    {
        $this->authorizeCalled = true;
        return ['success' => true, 'status' => 'AUTHORIZED', 'transaction_id' => 'spy_txn_001'];
    }
    public function capture(string $intentId): array
    {
        return ['success' => true, 'status' => 'CAPTURED'];
    }
    public function cancel(string $intentId): array
    {
        $this->cancelCalled = true;
        return ['success' => true, 'status' => 'CANCELED'];
    }
    public function refund(string $reference, float $amount): array
    {
        return ['success' => true, 'status' => 'REFUNDED'];
    }
}

// ================================================================
// TEST
// ================================================================

echo "==============================================\n";
echo "TEST BREAKPOINT-002: The Orphan Money\n";
echo "(Standalone - sin conexión a BD)\n";
echo "==============================================\n\n";

// Limpiar log previo
$logPath = ROOT_PATH . '/storage/logs/orphan_payments.log';
if (file_exists($logPath)) {
    @unlink($logPath);
}

$gateway = new SpyGateway();

// Crear PaymentService sin invocar su constructor
$ref = new ReflectionClass(\App\Services\PaymentService::class);
$service = $ref->newInstanceWithoutConstructor();

// Inyectar stubs con tipos correctos
$props = [
    'intentModel'      => new DeadlockPaymentIntent(),
    'paymentModel'     => new StubPayment(),
    'transactionModel' => new StubPaymentTransaction(),
    'auditoria'        => new StubAuditoria(),
    'gateway'          => $gateway,
];

foreach ($props as $name => $value) {
    $prop = $ref->getProperty($name);
    $prop->setAccessible(true);
    $prop->setValue($service, $value);
}

echo "Escenario: Gateway autoriza \$250,000 COP exitosamente.\n";
echo "           BD local lanza Deadlock al persistir.\n\n";

echo "ANTES (sin corrección BP-002):\n";
echo "  - gateway->cancel() NUNCA era invocado.\n";
echo "  - El dinero quedaba cobrado en la pasarela.\n";
echo "  - VitaHome no tenía registro alguno.\n";
echo "  - Resultado: DINERO HUÉRFANO.\n\n";

echo "DESPUÉS (con corrección BP-002):\n";

$exceptionCaught = false;
$exceptionClass = '';

try {
    $service->autorizarPago(
        intentId: 1,
        solicitudId: 100,
        paymentMethodId: 1,
        amount: 250000.00,
        providerIntentId: 'spy_001'
    );
} catch (\Throwable $e) {
    $exceptionCaught = true;
    $exceptionClass = get_class($e);
}

echo "\n--- RESULTADOS ---\n\n";

$allPassed = true;

// T1: Excepción propagada correctamente
if ($exceptionCaught) {
    echo "[ÉXITO] T1: Excepción propagada ({$exceptionClass}). No fue ocultada.\n";
} else {
    echo "[FALLO] T1: La excepción fue tragada silenciosamente.\n";
    $allPassed = false;
}

// T2: Gateway authorize fue invocado (el cobro SÍ pasó)
if ($gateway->authorizeCalled) {
    echo "[ÉXITO] T2: gateway->authorize() invocado (cobro efectuado en pasarela).\n";
} else {
    echo "[FALLO] T2: gateway->authorize() NO fue invocado.\n";
    $allPassed = false;
}

// T3: Gateway cancel fue invocado (compensación)
if ($gateway->cancelCalled) {
    echo "[ÉXITO] T3: gateway->cancel() invocado (COMPENSACIÓN EJECUTADA).\n";
} else {
    echo "[FALLO] T3: gateway->cancel() NO fue invocado (DINERO HUÉRFANO).\n";
    $allPassed = false;
}

// T4: Log de emergencia en disco
if (file_exists($logPath)) {
    $logContent = file_get_contents($logPath);
    $logData = json_decode(trim($logContent), true);

    echo "[ÉXITO] T4: Log de emergencia escrito en disco.\n";
    echo "        Severity:     " . ($logData['severity'] ?? 'N/A') . "\n";
    echo "        Provider ID:  " . ($logData['provider_intent_id'] ?? 'N/A') . "\n";
    echo "        Amount:       " . ($logData['amount'] ?? 'N/A') . "\n";
    echo "        Compensated:  " . (($logData['compensated'] ?? false) ? 'SÍ' : 'NO') . "\n";
    echo "        DB Error:     " . ($logData['db_error'] ?? 'N/A') . "\n";
} else {
    echo "[FALLO] T4: Log de emergencia NO encontrado en disco.\n";
    $allPassed = false;
}

echo "\n==============================================\n";
if ($allPassed) {
    echo "BREAKPOINT-002 ELIMINADO.\n";
    echo "Flujo verificado:\n";
    echo "  Gateway cobra → BD falla (Deadlock) → Gateway cancela →\n";
    echo "  Log escrito en disco → Excepción propagada.\n";
    echo "  El paciente NO pierde dinero.\n";
} else {
    echo "BREAKPOINT-002 PERSISTE. Revisar implementación.\n";
}
echo "==============================================\n";
