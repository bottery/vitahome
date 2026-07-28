<?php
namespace App\Services;

interface PaymentGatewayInterface
{
    public function createIntent(float $amount, string $currency, array $metadata = []): array;
    public function authorize(string $intentId, string $paymentMethodId): array;
    public function capture(string $intentId): array;
    public function cancel(string $intentId): array;
    public function refund(string $reference, float $amount): array;
}
