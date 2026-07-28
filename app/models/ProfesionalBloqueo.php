<?php
namespace App\Models;

class ProfesionalBloqueo extends BaseModel
{
    public function create(array $data): int
    {
        $sql = "INSERT INTO profesional_bloqueos (profesional_id, motivo, fecha_inicio, fecha_fin, hora_inicio, hora_fin, estado, observaciones) 
                VALUES (:profesional_id, :motivo, :fecha_inicio, :fecha_fin, :hora_inicio, :hora_fin, :estado, :observaciones)";
        $this->execute($sql, [
            ':profesional_id' => $data['profesional_id'],
            ':motivo' => $data['motivo'],
            ':fecha_inicio' => $data['fecha_inicio'],
            ':fecha_fin' => $data['fecha_fin'],
            ':hora_inicio' => $data['hora_inicio'],
            ':hora_fin' => $data['hora_fin'],
            ':estado' => $data['estado'] ?? 'ACTIVO',
            ':observaciones' => $data['observaciones'] ?? null
        ]);
        return $this->lastInsertId();
    }

    public function delete(int $id): bool
    {
        $sql = "DELETE FROM profesional_bloqueos WHERE id = :id";
        return $this->execute($sql, [':id' => $id]);
    }

    public function getActiveByProfesional(int $profesionalId, string $date): array
    {
        $sql = "SELECT * FROM profesional_bloqueos 
                WHERE profesional_id = :profesional_id 
                AND estado = 'ACTIVO'
                AND :date BETWEEN fecha_inicio AND fecha_fin";
        return $this->query($sql, [
            ':profesional_id' => $profesionalId,
            ':date' => $date
        ]);
    }
    
    public function getAllActive(int $profesionalId): array
    {
        $sql = "SELECT * FROM profesional_bloqueos WHERE profesional_id = :id AND estado = 'ACTIVO'";
        return $this->query($sql, [':id' => $profesionalId]);
    }
}
