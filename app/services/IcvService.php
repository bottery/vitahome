<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;
use PDO;

/**
 * VitaHome MVP 1.0 — Motor de ICV (Épica 07, Slice 7.2)
 *
 * ICV = Índice de Calidad VitaHome (escala 0-100).
 *
 * Fuente de datos: encuestas CQTP respondidas (dirección
 * paciente_a_profesional, no congeladas). El promedio 1-5 de
 * `puntuacion_promedio` se escala a 0-100.
 *
 * Además mantiene sincronizado `profesionales.calificacion_promedio`
 * (escala 1-5), que alimenta al MCAI para recomendar candidatos.
 */
class IcvService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * ICV y métricas de un profesional (por usuario_id del profesional).
     */
    public function getIcvProfesional(int $profesionalUsuarioId): array
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS respondidas, AVG(puntuacion_promedio) AS promedio
             FROM encuestas
             WHERE evaluado_usuario_id = :uid
               AND direccion = 'paciente_a_profesional'
               AND estado = 'respondida'
               AND congelada = 0"
        );
        $stmt->execute([':uid' => $profesionalUsuarioId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $promedio = $row && $row['promedio'] !== null ? (float)$row['promedio'] : null;

        return [
            'respondidas' => (int)($row['respondidas'] ?? 0),
            'promedio'    => $promedio,                                    // escala 1-5
            'icv'         => $promedio !== null ? round(($promedio / 5) * 100, 1) : null, // escala 0-100
        ];
    }

    /**
     * Sincroniza `profesionales.calificacion_promedio` con las encuestas
     * respondidas. Llamado por el listener de SurveyResponded.
     */
    public function actualizarCalificacionProfesional(int $profesionalUsuarioId): void
    {
        $metrics = $this->getIcvProfesional($profesionalUsuarioId);

        if ($metrics['promedio'] === null) {
            return;
        }

        $stmt = $this->db->prepare(
            "UPDATE profesionales
             SET calificacion_promedio = :promedio
             WHERE usuario_id = :uid"
        );
        $stmt->execute([
            ':promedio' => round($metrics['promedio'], 2),
            ':uid'      => $profesionalUsuarioId
        ]);
    }

    /**
     * Ranking de profesionales por ICV (Slice 7.3 — dashboards).
     */
    public function getRankingProfesionales(int $limit = 10): array
    {
        $limit = max(1, min(50, $limit));

        $stmt = $this->db->prepare(
            "SELECT
                p.id AS profesional_id,
                CONCAT(u.nombre, ' ', u.apellido) AS nombre,
                COUNT(e.id) AS encuestas_respondidas,
                ROUND(AVG(e.puntuacion_promedio), 2) AS promedio,
                ROUND(AVG(e.puntuacion_promedio) / 5 * 100, 1) AS icv,
                p.total_atenciones
             FROM profesionales p
             INNER JOIN usuarios u ON p.usuario_id = u.id
             LEFT JOIN encuestas e
                ON e.evaluado_usuario_id = u.id
               AND e.direccion = 'paciente_a_profesional'
               AND e.estado = 'respondida'
               AND e.congelada = 0
             WHERE u.activo = 1
             GROUP BY p.id, u.nombre, u.apellido, p.total_atenciones
             ORDER BY AVG(e.puntuacion_promedio) IS NULL, AVG(e.puntuacion_promedio) DESC, COUNT(e.id) DESC
             LIMIT {$limit}"
        );
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Resumen global de calidad para dashboards (Slice 7.3).
     */
    public function getResumenGlobal(): array
    {
        $stmt = $this->db->query(
            "SELECT
                COUNT(*) AS total,
                SUM(estado = 'respondida') AS respondidas,
                SUM(estado = 'pendiente')  AS pendientes,
                AVG(CASE WHEN estado = 'respondida' AND congelada = 0
                         THEN puntuacion_promedio END) AS promedio_global
             FROM encuestas
             WHERE direccion = 'paciente_a_profesional'"
        );
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $total       = (int)($row['total'] ?? 0);
        $respondidas = (int)($row['respondidas'] ?? 0);
        $promedio    = $row['promedio_global'] !== null ? (float)$row['promedio_global'] : null;

        return [
            'total_encuestas' => $total,
            'respondidas'     => $respondidas,
            'pendientes'      => (int)($row['pendientes'] ?? 0),
            'tasa_respuesta'  => $total > 0 ? round($respondidas / $total * 100, 1) : 0.0,
            'promedio_global' => $promedio !== null ? round($promedio, 2) : null,   // 1-5
            'icv_global'      => $promedio !== null ? round($promedio / 5 * 100, 1) : null, // 0-100
        ];
    }
}
