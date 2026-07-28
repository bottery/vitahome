<?php
namespace App\Models;

class ProfesionalDisponibilidad extends BaseModel
{
    public function create(array $data): int
    {
        $sql = "INSERT INTO profesional_disponibilidad (profesional_id, dia_semana, hora_inicio, hora_fin) 
                VALUES (:profesional_id, :dia_semana, :hora_inicio, :hora_fin)";
        $this->execute($sql, [
            ':profesional_id' => $data['profesional_id'],
            ':dia_semana' => $data['dia_semana'],
            ':hora_inicio' => $data['hora_inicio'],
            ':hora_fin' => $data['hora_fin']
        ]);
        return $this->lastInsertId();
    }

    public function deleteByProfesional(int $profesionalId): void
    {
        $sql = "DELETE FROM profesional_disponibilidad WHERE profesional_id = :profesional_id";
        $this->execute($sql, [':profesional_id' => $profesionalId]);
    }

    public function getByProfesional(int $profesionalId): array
    {
        $sql = "SELECT * FROM profesional_disponibilidad WHERE profesional_id = :profesional_id";
        return $this->query($sql, [':profesional_id' => $profesionalId]);
    }
}
