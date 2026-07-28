<?php
namespace App\Models;

class PaymentMethod extends BaseModel
{
    public function create(array $data): int
    {
        $sql = "INSERT INTO payment_methods (provider_name, type, is_active) VALUES (:provider, :type, :active)";
        $this->execute($sql, [
            ':provider' => $data['provider_name'],
            ':type' => $data['type'],
            ':active' => $data['is_active'] ?? 1
        ]);
        return $this->lastInsertId();
    }
}
