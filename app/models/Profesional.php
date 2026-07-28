<?php

namespace App\Models;

class Profesional extends BaseModel
{
    protected string $table = 'profesionales';

    /**
     * Retorna el registro del profesional a partir de su ID de usuario.
     * Retorna null si no existe.
     */
    public function findByUsuarioId(int $usuarioId): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE usuario_id = :usuario_id LIMIT 1";
        return $this->queryOne($sql, [':usuario_id' => $usuarioId]);
    }
}
