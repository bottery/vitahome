<?php
namespace App\Models;

class PaymentIntent extends BaseModel
{
    public function create(array $data): int
    {
        $sql = "INSERT INTO payment_intents (solicitud_id, amount, currency, status, provider_intent_id) 
                VALUES (:sol_id, :amount, :currency, :status, :provider_id)";
        $this->execute($sql, [
            ':sol_id' => $data['solicitud_id'],
            ':amount' => $data['amount'],
            ':currency' => $data['currency'] ?? 'COP',
            ':status' => $data['status'] ?? 'PENDING',
            ':provider_id' => $data['provider_intent_id'] ?? null
        ]);
        return $this->lastInsertId();
    }

    public function updateStatus(int $id, string $status): void
    {
        $this->execute("UPDATE payment_intents SET status = :status WHERE id = :id", [
            ':status' => $status,
            ':id' => $id
        ]);
    }
}
