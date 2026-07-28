<?php
namespace App\Services;

use App\Models\PaymentIntent;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\Auditoria;
use Core\EventBus;
use Exception;

class PaymentService
{
    private PaymentIntent $intentModel;
    private Payment $paymentModel;
    private PaymentTransaction $transactionModel;
    private Auditoria $auditoria;
    private ?PaymentGatewayInterface $gateway;
    
    public function __construct(?PaymentGatewayInterface $gateway = null)
    {
        $this->intentModel = new PaymentIntent();
        $this->paymentModel = new Payment();
        $this->transactionModel = new PaymentTransaction();
        $this->auditoria = new Auditoria();
        $this->gateway = $gateway;
    }

    public function crearPaymentIntent(int $solicitudId, float $amount, string $currency = 'COP', array $metadata = []): int
    {
        $providerIntentId = null;
        if ($this->gateway) {
            try {
                $response = $this->gateway->createIntent($amount, $currency, $metadata);
                $providerIntentId = $response['intent_id'];
                $this->auditoria->log(null, 'CREATE_INTENT', 'payment_intents', null, null, $response);
            } catch (Exception $e) {
                $this->auditoria->log(null, 'CREATE_INTENT_ERROR', 'payment_intents', null, null, ['error' => $e->getMessage()]);
                throw $e;
            }
        }

        return $this->intentModel->create([
            'solicitud_id' => $solicitudId,
            'amount' => $amount,
            'currency' => $currency,
            'status' => 'PENDING',
            'provider_intent_id' => $providerIntentId
        ]);
    }

    public function autorizarPago(int $intentId, int $solicitudId, int $paymentMethodId, float $amount, string $providerIntentId): int
    {
        if ($this->gateway) {
            try {
                $response = $this->gateway->authorize($providerIntentId, (string)$paymentMethodId);
                $this->auditoria->log(null, 'AUTHORIZE_PAYMENT', 'payments', $intentId, null, $response);
                
                if (!$response['success']) {
                    $this->intentModel->updateStatus($intentId, 'FAILED');
                    throw new Exception("Authorization failed: " . ($response['message'] ?? 'Unknown error'));
                }
            } catch (Exception $e) {
                $this->auditoria->log(null, 'AUTHORIZE_ERROR', 'payments', $intentId, null, ['error' => $e->getMessage()]);
                throw $e;
            }
        }

        // BP-002: Persistencia local protegida contra fallo post-autorización
        try {
            $this->intentModel->updateStatus($intentId, 'SUCCEEDED');
            
            $paymentId = $this->paymentModel->create([
                'payment_intent_id' => $intentId,
                'solicitud_id' => $solicitudId,
                'payment_method_id' => $paymentMethodId,
                'amount' => $amount,
                'status' => 'AUTHORIZED',
                'provider_reference' => $providerIntentId
            ]);

            $this->registrarTransaccion($paymentId, 'AUTHORIZATION', $amount, 'SUCCESS', 'Authorized correctly');
        } catch (\Throwable $dbError) {
            // La pasarela YA cobró. Intentar revertir el cobro externo.
            $this->compensateGateway($providerIntentId, $intentId, $amount, 'AUTHORIZE', $dbError);
            throw $dbError;
        }
        
        return $paymentId;
    }

    public function confirmarPago(int $paymentId, float $amount, string $providerIntentId): void
    {
        if ($this->gateway) {
            try {
                $response = $this->gateway->capture($providerIntentId);
                $this->auditoria->log(null, 'CONFIRM_PAYMENT', 'payments', $paymentId, null, $response);
                if (!$response['success']) {
                    throw new Exception("Capture failed");
                }
            } catch (Exception $e) {
                $this->auditoria->log(null, 'CONFIRM_ERROR', 'payments', $paymentId, null, ['error' => $e->getMessage()]);
                throw $e;
            }
        }

        // BP-002: Persistencia local protegida contra fallo post-captura
        try {
            $this->paymentModel->updateStatus($paymentId, 'COMPLETED');
            $this->registrarTransaccion($paymentId, 'CAPTURE', $amount, 'SUCCESS', 'Captured');
            
            EventBus::dispatch('PaymentCompleted', ['payment_id' => $paymentId]);
        } catch (\Throwable $dbError) {
            // La pasarela YA capturó el cobro. Intentar revertir.
            $this->compensateGateway($providerIntentId, $paymentId, $amount, 'CAPTURE', $dbError);
            throw $dbError;
        }
    }

    public function cancelarPago(int $paymentId, float $amount, string $providerIntentId): void
    {
        if ($this->gateway) {
            try {
                $response = $this->gateway->cancel($providerIntentId);
                $this->auditoria->log(null, 'CANCEL_PAYMENT', 'payments', $paymentId, null, $response);
            } catch (Exception $e) {
                $this->auditoria->log(null, 'CANCEL_ERROR', 'payments', $paymentId, null, ['error' => $e->getMessage()]);
                throw $e;
            }
        }

        $this->paymentModel->updateStatus($paymentId, 'FAILED');
        $this->registrarTransaccion($paymentId, 'CHARGEBACK', $amount, 'SUCCESS', 'Canceled');
        
        EventBus::dispatch('PaymentFailed', ['payment_id' => $paymentId]);
    }
    
    public function reembolsarPago(int $paymentId, float $amount, string $providerIntentId): void
    {
        if ($this->gateway) {
            try {
                $response = $this->gateway->refund($providerIntentId, $amount);
                $this->auditoria->log(null, 'REFUND_PAYMENT', 'payments', $paymentId, null, $response);
            } catch (Exception $e) {
                $this->auditoria->log(null, 'REFUND_ERROR', 'payments', $paymentId, null, ['error' => $e->getMessage()]);
                throw $e;
            }
        }

        $this->paymentModel->updateStatus($paymentId, 'REFUNDED');
        $this->registrarTransaccion($paymentId, 'REFUND', $amount, 'SUCCESS', 'Refunded');
        
        EventBus::dispatch('PaymentRefunded', ['payment_id' => $paymentId]);
    }

    private function registrarTransaccion(int $paymentId, string $type, float $amount, string $status, ?string $response): int
    {
        return $this->transactionModel->create([
            'payment_id' => $paymentId,
            'transaction_type' => $type,
            'amount' => $amount,
            'status' => $status,
            'provider_response' => $response
        ]);
    }

    /**
     * BP-002: Transacción compensatoria.
     *
     * Cuando la pasarela externa YA cobró pero la BD local falló,
     * intenta cancelar/revertir el cobro en la pasarela para evitar
     * dinero huérfano. Si la reversión también falla, registra un
     * log de emergencia en disco para conciliación manual.
     */
    private function compensateGateway(
        string $providerIntentId,
        int $localReferenceId,
        float $amount,
        string $failedOperation,
        \Throwable $originalError
    ): void {
        $compensated = false;

        if ($this->gateway) {
            try {
                $this->gateway->cancel($providerIntentId);
                $compensated = true;
            } catch (\Throwable $cancelError) {
                // La cancelación también falló. Registrar en disco.
                $compensated = false;
            }
        }

        // Siempre registrar en disco, independientemente del resultado.
        // Este log es la última línea de defensa contra dinero huérfano.
        $logEntry = json_encode([
            'timestamp'          => date('Y-m-d H:i:s'),
            'severity'           => $compensated ? 'COMPENSATED' : 'ORPHAN_PAYMENT',
            'provider_intent_id' => $providerIntentId,
            'local_reference_id' => $localReferenceId,
            'amount'             => $amount,
            'failed_operation'   => $failedOperation,
            'compensated'        => $compensated,
            'db_error'           => $originalError->getMessage(),
            'db_error_file'      => $originalError->getFile() . ':' . $originalError->getLine(),
        ], JSON_UNESCAPED_UNICODE);

        $logPath = defined('ROOT_PATH')
            ? ROOT_PATH . '/storage/logs/orphan_payments.log'
            : dirname(__DIR__, 2) . '/storage/logs/orphan_payments.log';

        @file_put_contents($logPath, $logEntry . "\n", FILE_APPEND | LOCK_EX);

        // Intentar registrar en auditoría de BD (best effort, puede fallar)
        try {
            $this->auditoria->log(
                null,
                $compensated ? 'PAYMENT_COMPENSATED' : 'ORPHAN_PAYMENT_ALERT',
                'payments',
                $localReferenceId,
                null,
                [
                    'provider_intent_id' => $providerIntentId,
                    'amount' => $amount,
                    'compensated' => $compensated,
                    'error' => $originalError->getMessage()
                ]
            );
        } catch (\Throwable $ignored) {
            // BD sigue caída, ya se registró en disco.
        }
    }
}
