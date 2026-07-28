<?php

namespace App\Models;

class Tarifa extends BaseModel
{
    /**
     * Obtiene la tarifa activa de un profesional para una modalidad específica.
     */
    public function getTarifaActiva(int $profesionalId, int $modalidadId): ?array
    {
        $sql = 'SELECT * 
                FROM `tarifas` 
                WHERE `profesional_id` = :profesional_id 
                  AND `modalidad_id` = :modalidad_id
                  AND `activo` = 1
                LIMIT 1';

        return $this->queryOne($sql, [
            ':profesional_id' => $profesionalId,
            ':modalidad_id'   => $modalidadId
        ]);
    }

    /**
     * Obtiene la tarifa estndar para una especialidad y modalidad.
     */
    public function getTarifaEstandar(int $especialidadId, int $modalidadId): ?array
    {
        $sql = 'SELECT t.*
                FROM `tarifas` t
                INNER JOIN `profesional_especialidad` pe ON t.profesional_id = pe.profesional_id
                WHERE pe.especialidad_id = :especialidad_id
                  AND t.modalidad_id = :modalidad_id
                  AND t.activo = 1
                LIMIT 1';

        return $this->queryOne($sql, [
            ':especialidad_id' => $especialidadId,
            ':modalidad_id'    => $modalidadId
        ]);
    }
}
