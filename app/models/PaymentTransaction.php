<?php
namespace App\Models;

class PaymentTransaction extends BaseModel
{
    public function create(array $data): int
    {
        $sql = "INSERT INTO payment_transactions (payment_id, transaction_type, amount, status, provider_response) 
                VALUES (:payment_id, :type, :amount, :status, :response)";
        $this->execute($sql, [
            ':payment_id' => $data['payment_id'],
            ':type' => $data['transaction_type'],
            ':amount' => $data['amount'],
            ':status' => $data['status'],
            ':response' => $data['provider_response'] ?? null
        ]);
        return $this->lastInsertId();
    }
}
