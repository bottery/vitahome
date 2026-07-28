<?php

namespace App\Models;

use Core\Database;
use PDO;

class LedgerModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Registra un movimiento financiero. 
     * Inmutable (Append-only / INSERT). No exponer métodos UPDATE o DELETE.
     */
    public function insertMovimiento(int $liquidacionId, string $tipo, float $monto, string $descripcion): void
    {
        $sql = "INSERT INTO ledger (liquidacion_id, tipo_movimiento, monto, descripcion, fecha_registro) 
                VALUES (:liquidacion_id, :tipo, :monto, :descripcion, NOW())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':liquidacion_id' => $liquidacionId,
            ':tipo' => $tipo,
            ':monto' => $monto,
            ':descripcion' => $descripcion
        ]);
    }
}
