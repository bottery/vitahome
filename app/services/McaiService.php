<?php

namespace App\Services;

use App\Models\Solicitud;
use Core\Database;
use PDO;

class McaiService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Retorna una lista de candidatos recomendados para una solicitud
     */
    public function getRecommendedCandidates(int $solicitudId): array
    {
        $sqlSol = "SELECT especialidad_id, modalidad_id, direccion_id, fecha_solicitud, hora_inicio, hora_fin FROM solicitudes WHERE id = :id";
        $stmt = $this->db->prepare($sqlSol);
        $stmt->execute([':id' => $solicitudId]);
        $sol = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$sol) return [];

        // Compuerta de aptitud (PR-3): estado contractual + licencia vigente
        $filtroAptitud = (new \App\Services\AptitudService())->sqlFiltroAptitud('p');

        $sqlCandidates = "
            SELECT
                p.id as profesional_id,
                CONCAT(u.nombre, ' ', u.apellido) as nombre,
                p.calificacion_promedio as icv,
                p.total_atenciones
            FROM profesionales p
            INNER JOIN usuarios u ON p.usuario_id = u.id
            INNER JOIN profesional_especialidad pe ON p.id = pe.profesional_id
            INNER JOIN profesional_modalidad pm ON p.id = pm.profesional_id
            WHERE u.activo = 1
              AND p.disponible = 1
              AND p.acepta_nuevas_solicitudes = 1
              AND pe.especialidad_id = :especialidad_id
              AND pm.modalidad_id = :modalidad_id
              {$filtroAptitud}
            ORDER BY p.calificacion_promedio DESC, p.total_atenciones DESC
        ";

        $stmtC = $this->db->prepare($sqlCandidates);
        $stmtC->execute([
            ':especialidad_id' => $sol['especialidad_id'],
            ':modalidad_id'    => $sol['modalidad_id']
        ]);
        $candidatos = $stmtC->fetchAll(PDO::FETCH_ASSOC);

        // Prioridad: quien PUEDE ATENDER el horario de la solicitud va
        // primero (agenda real, sin choques). Los demás quedan visibles
        // pero al final, marcados — el coordinador decide con contexto.
        // OJO: estaDisponible compara horas como strings — pasar 'HH:MM:SS'.
        if (!empty($sol['fecha_solicitud']) && !empty($sol['hora_inicio'])) {
            $disponibilidad = new AvailabilityService();
            foreach ($candidatos as &$c) {
                $c['puede_atender'] = $disponibilidad->estaDisponible(
                    (int)$c['profesional_id'],
                    (string)$sol['fecha_solicitud'],
                    (string)$sol['hora_inicio'],
                    (string)$sol['hora_fin']
                ) === 'DISPONIBLE';
            }
            unset($c);
            usort($candidatos, function (array $a, array $b) {
                if ($a['puede_atender'] !== $b['puede_atender']) {
                    return $a['puede_atender'] ? -1 : 1;
                }
                return [$b['icv'], $b['total_atenciones']] <=> [$a['icv'], $a['total_atenciones']];
            });
        }

        return $candidatos;
    }
}
