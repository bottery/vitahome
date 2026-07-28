<?php

namespace App\Models;

use Core\Database;
use InvalidArgumentException;
use PDO;

class LiquidacionModel
{
    /**
     * Estados válidos de la FSM financiera (migración 005).
     */
    private const ESTADOS_VALIDOS = ['pendiente', 'en_proceso', 'pagada', 'congelada', 'anulada'];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Inserta la liquidación, congelando los valores del Financial Snapshot.
     * UNIQUE(atencion_id) a nivel de esquema garantiza idempotencia.
     *
     * Regla de integridad (CHECK en BD): monto_profesional = monto_total - comision_plataforma
     */
    public function insertLiquidacion(int $atencionId, int $profesionalId, float $montoTotal, float $montoProfesional, float $comisionPlataforma, ?int $generadoPor = null): int
    {
        $porcentajeComision = $montoTotal > 0
            ? round(($comisionPlataforma / $montoTotal) * 100, 2)
            : 0.00;

        $sql = "INSERT INTO liquidaciones (
                    atencion_id, profesional_id, monto_total, comision_plataforma,
                    monto_profesional, porcentaje_comision, estado, generado_por
                ) VALUES (
                    :atencion_id, :profesional_id, :monto_total, :comision_plataforma,
                    :monto_profesional, :porcentaje_comision, 'pendiente', :generado_por
                )";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':atencion_id'         => $atencionId,
            ':profesional_id'      => $profesionalId,
            ':monto_total'         => $montoTotal,
            ':comision_plataforma' => $comisionPlataforma,
            ':monto_profesional'   => $montoProfesional,
            ':porcentaje_comision' => $porcentajeComision,
            ':generado_por'        => $generadoPor
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Setter estricto para el estado, garantizando la inmutabilidad de los montos.
     */
    public function actualizarEstado(int $liquidacionId, string $nuevoEstado): void
    {
        if (!in_array($nuevoEstado, self::ESTADOS_VALIDOS, true)) {
            throw new InvalidArgumentException("Estado de liquidación inválido: {$nuevoEstado}");
        }

        $sql = "UPDATE liquidaciones
                SET estado = :estado, fecha_estado_cambio = NOW()
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':estado' => $nuevoEstado, ':id' => $liquidacionId]);
    }

    /**
     * Busca la liquidación de una atención (para consultas de idempotencia/reportes).
     */
    public function findByAtencion(int $atencionId): ?array
    {
        $sql = "SELECT * FROM liquidaciones WHERE atencion_id = :aid LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':aid' => $atencionId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}
