<?php

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — Dispatch Engine D2: propuesta con score explicable (O-5, 05 §5)
 * ============================================================
 * Evolución del MCAI (D1 ranking asistido):
 *
 *   - FILTROS DUROS (excluyentes, no puntúan): activo + disponible +
 *     acepta nuevas + especialidad + modalidad + aptitud documental
 *     (PR-3) + disponibilidad real del slot de la solicitud +
 *     cobertura de ciudad (si el profesional declaró ciudades).
 *   - SCORE = Σ (peso_i × factor_i) con factores normalizados 0-1 y
 *     pesos configurables en `configuracion` (dispatch_peso_*):
 *       icv          calificación/5
 *       carga        1 - citas del día / 6
 *       equidad      1 - citas de la semana / 20
 *       experiencia  atenciones totales / 100 (tope 1)
 *   - EXPLICABILIDAD: la propuesta guarda el desglose completo; el
 *     cambio o rechazo registra motivo (DispatchRejected) — insumo
 *     para re-entrenar pesos.
 *   - Gate: feature flag `dispatch.d2_propuesta`. El coordinador
 *     permanece en el circuito (D3 queda para el futuro).
 */
class DispatchService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function habilitado(): bool
    {
        return (new FeatureFlagService())->isEnabled('dispatch.d2_propuesta');
    }

    /**
     * Ranking de candidatos con score y desglose para una solicitud.
     */
    public function rankingConScore(int $solicitudId): array
    {
        $stmt = $this->db->prepare(
            "SELECT s.especialidad_id, s.modalidad_id, s.fecha_solicitud, s.hora_inicio, s.hora_fin,
                    d.ciudad_id
             FROM solicitudes s
             LEFT JOIN direcciones d ON s.direccion_id = d.id
             WHERE s.id = :id"
        );
        $stmt->execute([':id' => $solicitudId]);
        $sol = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$sol) {
            return [];
        }

        $filtroAptitud = (new AptitudService())->sqlFiltroAptitud('p');

        // Cobertura de ciudad (05 §5): excluye SOLO si el profesional declaró
        // ciudades y la de la solicitud no está entre ellas.
        $stmt = $this->db->prepare(
            "SELECT p.id AS profesional_id, p.usuario_id,
                    CONCAT(u.nombre, ' ', u.apellido) AS nombre,
                    p.calificacion_promedio, p.total_atenciones,
                    (SELECT COUNT(*) FROM profesional_ciudad pc WHERE pc.profesional_id = p.id) AS ciudades_declaradas,
                    (SELECT COUNT(*) FROM profesional_ciudad pc WHERE pc.profesional_id = p.id AND pc.ciudad_id = :ciudad) AS cubre_ciudad,
                    (SELECT COUNT(*) FROM solicitudes s2 WHERE s2.profesional_id = p.id
                        AND s2.fecha_solicitud = :fecha AND s2.estado_id IN (2,7,22,23)) AS citas_dia,
                    (SELECT COUNT(*) FROM solicitudes s3 WHERE s3.profesional_id = p.id
                        AND YEARWEEK(s3.fecha_solicitud, 1) = YEARWEEK(:fecha2, 1) AND s3.estado_id IN (2,7,14,22,23)) AS citas_semana
             FROM profesionales p
             INNER JOIN usuarios u ON p.usuario_id = u.id
             INNER JOIN profesional_especialidad pe ON p.id = pe.profesional_id
             INNER JOIN profesional_modalidad pm ON p.id = pm.profesional_id
             WHERE u.activo = 1 AND p.disponible = 1 AND p.acepta_nuevas_solicitudes = 1
               AND pe.especialidad_id = :esp AND pm.modalidad_id = :mod
               {$filtroAptitud}"
        );
        $stmt->execute([
            ':ciudad' => (int)($sol['ciudad_id'] ?? 0),
            ':fecha' => $sol['fecha_solicitud'], ':fecha2' => $sol['fecha_solicitud'],
            ':esp' => (int)$sol['especialidad_id'], ':mod' => (int)$sol['modalidad_id'],
        ]);
        $candidatos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $config = new ConfigService();
        $pesos = [
            'icv'         => $config->getInt('dispatch_peso_icv', 40),
            'carga'       => $config->getInt('dispatch_peso_carga', 25),
            'equidad'     => $config->getInt('dispatch_peso_equidad', 20),
            'experiencia' => $config->getInt('dispatch_peso_experiencia', 15),
        ];

        $availability = new AvailabilityService();
        // OJO: estaDisponible compara strings contra la rutina 'HH:MM:SS' —
        // pasar 'HH:MM' haría fallar la comparación de igualdad de hora.
        $horaInicio = (string)$sol['hora_inicio'];
        $horaFin = (string)$sol['hora_fin'];

        $ranking = [];
        foreach ($candidatos as $c) {
            // Filtro duro: cobertura declarada de ciudad
            if ((int)$c['ciudades_declaradas'] > 0 && (int)$c['cubre_ciudad'] === 0) {
                continue;
            }
            // Filtro duro: disponibilidad real del slot
            if ($availability->estaDisponible((int)$c['profesional_id'], (string)$sol['fecha_solicitud'], $horaInicio, $horaFin) !== 'DISPONIBLE') {
                continue;
            }

            $factores = [
                'icv'         => min(1.0, (float)$c['calificacion_promedio'] / 5),
                'carga'       => max(0.0, 1 - (int)$c['citas_dia'] / 6),
                'equidad'     => max(0.0, 1 - (int)$c['citas_semana'] / 20),
                'experiencia' => min(1.0, (int)$c['total_atenciones'] / 100),
            ];

            $score = 0.0;
            $desglose = [];
            foreach ($pesos as $factor => $peso) {
                $puntos = round($peso * $factores[$factor], 2);
                $score += $puntos;
                $desglose[] = ['factor' => $factor, 'peso' => $peso, 'valor' => round($factores[$factor], 3), 'puntos' => $puntos];
            }

            $ranking[] = [
                'profesional_id'   => (int)$c['profesional_id'],
                'nombre'           => $c['nombre'],
                'icv'              => (float)$c['calificacion_promedio'],
                'total_atenciones' => (int)$c['total_atenciones'],
                'citas_dia'        => (int)$c['citas_dia'],
                'citas_semana'     => (int)$c['citas_semana'],
                'score'            => round($score, 2),
                'desglose'         => $desglose,
            ];
        }

        usort($ranking, fn($a, $b) => $b['score'] <=> $a['score']);
        return $ranking;
    }

    /**
     * Genera (o reutiliza) la propuesta viva de una solicitud.
     * Devuelve ['propuesta' => fila, 'ranking' => candidatos con score].
     */
    public function proponer(int $solicitudId, int $actorId): array
    {
        if (!$this->habilitado()) {
            return ['propuesta' => null, 'ranking' => []];
        }

        $ranking = $this->rankingConScore($solicitudId);
        if (empty($ranking)) {
            return ['propuesta' => null, 'ranking' => []];
        }

        // Reutilizar la propuesta viva si el candidato sigue siendo el mismo
        $stmt = $this->db->prepare(
            "SELECT * FROM dispatch_propuestas WHERE solicitud_id = :sid AND estado = 'propuesta' ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute([':sid' => $solicitudId]);
        $viva = $stmt->fetch(PDO::FETCH_ASSOC);

        $top = $ranking[0];
        if ($viva && (int)$viva['profesional_id'] === $top['profesional_id']) {
            return ['propuesta' => $viva, 'ranking' => $ranking];
        }
        if ($viva) {
            // El contexto cambió (agenda/pesos): la propuesta anterior caduca
            $this->db->prepare("UPDATE dispatch_propuestas SET estado = 'rechazada', decision_motivo = 'Reemplazada por nueva propuesta del motor', fecha_decision = NOW() WHERE id = :id")
                ->execute([':id' => (int)$viva['id']]);
        }

        $stmt = $this->db->prepare(
            "INSERT INTO dispatch_propuestas (solicitud_id, profesional_id, score, desglose_json, total_candidatos)
             VALUES (:sid, :pid, :score, :desglose, :total)"
        );
        $stmt->execute([
            ':sid' => $solicitudId, ':pid' => $top['profesional_id'], ':score' => $top['score'],
            ':desglose' => json_encode($top['desglose'], JSON_UNESCAPED_UNICODE), ':total' => count($ranking),
        ]);
        $propuestaId = (int)$this->db->lastInsertId();
        $codigo = 'DSP-' . str_pad((string)$propuestaId, 8, '0', STR_PAD_LEFT);
        $this->db->prepare("UPDATE dispatch_propuestas SET codigo = :c WHERE id = :id")
            ->execute([':c' => $codigo, ':id' => $propuestaId]);

        (new Auditoria())->log($actorId, 'dispatch_proponer', 'dispatch_propuestas', $propuestaId, null,
            ['codigo' => $codigo, 'solicitud_id' => $solicitudId, 'profesional_id' => $top['profesional_id'],
             'score' => $top['score'], 'candidatos' => count($ranking)],
            $_SERVER['REMOTE_ADDR'] ?? null, null);
        \Core\EventBus::dispatch('DispatchProposed', ['propuesta_id' => $propuestaId, 'score' => $top['score']]);

        $stmt = $this->db->prepare("SELECT * FROM dispatch_propuestas WHERE id = :id");
        $stmt->execute([':id' => $propuestaId]);

        return ['propuesta' => $stmt->fetch(PDO::FETCH_ASSOC), 'ranking' => $ranking];
    }

    /**
     * Cierra la propuesta viva tras la asignación del coordinador:
     * eligió al propuesto → confirmada; eligió otro → cambiada con
     * motivo (DispatchRejected, insumo de re-entrenamiento).
     */
    public function resolverTrasAsignacion(int $solicitudId, int $profesionalAsignadoId, int $actorId, string $motivo = ''): void
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM dispatch_propuestas WHERE solicitud_id = :sid AND estado = 'propuesta' ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute([':sid' => $solicitudId]);
        $propuesta = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$propuesta) {
            return;
        }

        $confirmada = (int)$propuesta['profesional_id'] === $profesionalAsignadoId;

        $this->db->prepare(
            "UPDATE dispatch_propuestas
             SET estado = :estado, profesional_final_id = :pfinal, decidida_por = :uid,
                 decision_motivo = :motivo, fecha_decision = NOW()
             WHERE id = :id AND estado = 'propuesta'"
        )->execute([
            ':estado' => $confirmada ? 'confirmada' : 'cambiada',
            ':pfinal' => $confirmada ? null : $profesionalAsignadoId,
            ':uid'    => $actorId,
            ':motivo' => $confirmada ? null : mb_substr(trim($motivo) !== '' ? trim($motivo) : 'Cambio sin motivo declarado', 0, 255),
            ':id'     => (int)$propuesta['id'],
        ]);

        (new Auditoria())->log($actorId, $confirmada ? 'dispatch_confirmar' : 'dispatch_cambiar',
            'dispatch_propuestas', (int)$propuesta['id'],
            ['estado' => 'propuesta'],
            ['estado' => $confirmada ? 'confirmada' : 'cambiada', 'profesional_final' => $profesionalAsignadoId, 'motivo' => $motivo ?: null],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        \Core\EventBus::dispatch($confirmada ? 'DispatchConfirmed' : 'DispatchRejected', [
            'propuesta_id' => (int)$propuesta['id'],
            'motivo' => $confirmada ? null : ($motivo ?: 'sin motivo'),
        ]);
    }

    /**
     * Tasa de acierto del motor (para el futuro re-entrenamiento).
     */
    public function estadisticas(): array
    {
        $stmt = $this->db->query(
            "SELECT estado, COUNT(*) AS n FROM dispatch_propuestas GROUP BY estado"
        );
        $porEstado = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $decididas = (int)($porEstado['confirmada'] ?? 0) + (int)($porEstado['cambiada'] ?? 0);

        return [
            'por_estado' => $porEstado,
            'tasa_acierto' => $decididas > 0 ? round(($porEstado['confirmada'] ?? 0) / $decididas * 100, 1) : null,
        ];
    }
}
