<?php
namespace App\Services;

class MockPaymentGateway implements PaymentGatewayInterface
{
    public function createIntent(float $amount, string $currency, array $metadata = []): array
    {
        $scenario = $metadata['scenario'] ?? 'success';

        if ($scenario === 'timeout') {
            throw new \Exception("Timeout connecting to payment gateway", 504);
        }
        if ($scenario === 'error') {
            throw new \Exception("Provider internal error", 500);
        }

        return [
            'success' => true,
            'intent_id' => 'mock_intent_' . $scenario,
            'status' => 'PENDING',
            'amount' => $amount,
            'currency' => $currency
        ];
    }

    public function authorize(string $intentId, string $paymentMethodId): array
    {
        if (strpos($intentId, 'reject') !== false) {
            return ['success' => false, 'status' => 'REJECTED', 'message' => 'Payment rejected by bank'];
        }
        if (strpos($intentId, 'timeout') !== false) {
            throw new \Exception("Timeout during authorization", 504);
        }
        return [
            'success' => true, 
            'status' => 'AUTHORIZED', 
            'transaction_id' => 'mock_txn_auth_' . $intentId
        ];
    }

    public function capture(string $intentId): array
    {
        if (strpos($intentId, 'reject') !== false) {
            return ['success' => false, 'status' => 'CAPTURE_FAILED'];
        }
        return [
            'success' => true, 
            'status' => 'CAPTURED', 
            'transaction_id' => 'mock_txn_cap_' . $intentId
        ];
    }

    public function cancel(string $intentId): array
    {
        return [
            'success' => true, 
            'status' => 'CANCELED', 
            'transaction_id' => 'mock_txn_can_' . $intentId
        ];
    }

    public function refund(string $reference, float $amount): array
    {
        return [
            'success' => true, 
            'status' => 'REFUNDED', 
            'transaction_id' => 'mock_txn_ref_' . $reference
        ];
    }
}
