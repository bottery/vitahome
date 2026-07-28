<?php
namespace App\Models;

class Payment extends BaseModel
{
    public function create(array $data): int
    {
        $sql = "INSERT INTO payments (payment_intent_id, solicitud_id, payment_method_id, amount, status, provider_reference) 
                VALUES (:intent_id, :sol_id, :method_id, :amount, :status, :ref)";
        $this->execute($sql, [
            ':intent_id' => $data['payment_intent_id'],
            ':sol_id' => $data['solicitud_id'],
            ':method_id' => $data['payment_method_id'],
            ':amount' => $data['amount'],
            ':status' => $data['status'] ?? 'AUTHORIZED',
            ':ref' => $data['provider_reference'] ?? null
        ]);
        return $this->lastInsertId();
    }

    public function updateStatus(int $id, string $status): void
    {
        $this->execute("UPDATE payments SET status = :status WHERE id = :id", [
            ':status' => $status,
            ':id' => $id
        ]);
    }
}
