<?php

namespace App\Models;

class Auditoria extends BaseModel
{
    /**
     * Registra una acción en el log de auditoría.
     */
    public function log(
        ?int $usuarioId,
        string $accion,
        ?string $tablaAfectada = null,
        ?int $registroId = null,
        ?array $datosAnteriores = null,
        ?array $datosNuevos = null,
        ?string $ip = null,
        ?string $userAgent = null
    ): int {
        $sql = 'INSERT INTO `auditoria` (
                    `usuario_id`, `accion`, `tabla_afectada`, `registro_id`, 
                    `datos_anteriores`, `datos_nuevos`, `ip`, `user_agent`
                ) VALUES (
                    :usuario_id, :accion, :tabla_afectada, :registro_id,
                    :datos_anteriores, :datos_nuevos, :ip, :user_agent
                )';

        $params = [
            ':usuario_id'       => $usuarioId,
            ':accion'           => $accion,
            ':tabla_afectada'   => $tablaAfectada,
            ':registro_id'      => $registroId,
            ':datos_anteriores' => $datosAnteriores ? json_encode($datosAnteriores) : null,
            ':datos_nuevos'     => $datosNuevos ? json_encode($datosNuevos) : null,
            ':ip'               => $ip,
            ':user_agent'       => $userAgent,
        ];

        $this->execute($sql, $params);
        return $this->lastInsertId();
    }
}
