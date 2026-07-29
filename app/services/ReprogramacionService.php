<?php

namespace App\Services;

use App\Helpers\BusinessConstants;
use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — Reprogramación de citas asignadas (O-4, 05 §6)
 * ============================================================
 * Completa la Ola 1 (autoservicio sin profesional asignado):
 *
 *   - Con profesional asignado (estado 2) el paciente SOLICITA:
 *       · el mismo profesional tiene el nuevo slot → se reprograma
 *         al instante y se notifica a todos ('auto');
 *       · no lo tiene → la solicitud queda 'pendiente' en la bandeja
 *         del coordinador (aprobar / reasignar / rechazar con motivo).
 *   - Antelación mínima: la misma de cancelación
 *     (`horas_minimas_cancelacion`, default 24 h).
 *   - Tope antiabuso `veces_reprogramada` (`reprogramacion_tope`,
 *     default 3): al exceder, solo el coordinador reprograma.
 *   - El profesional NUNCA reprograma unilateralmente: reporta
 *     novedad (O-2) y el coordinador decide.
 *   - "Reagendada" es un hecho, no un estado: la solicitud conserva
 *     su estado; el cambio queda en historial + contador.
 */
class ReprogramacionService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * El paciente solicita reprogramar una cita YA ASIGNADA (estado 2).
     */
    public function solicitar(int $solicitudId, int $usuarioId, string $fecha, string $horaInicio, string $motivo, string $ip): array
    {
        $motivo = trim($motivo);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) || !preg_match('/^\d{2}:\d{2}$/', $horaInicio)) {
            return $this->fallo('Selecciona una fecha y un horario válidos.');
        }
        if (mb_strlen($motivo) < 5) {
            return $this->fallo('Cuéntanos brevemente el motivo del cambio.');
        }
        if (strtotime($fecha) === false || $fecha < date('Y-m-d')) {
            return $this->fallo('La nueva fecha debe ser futura.');
        }

        $paciente = (new \App\Models\Paciente())->findByUsuarioId($usuarioId);
        if (!$paciente) {
            return $this->fallo('No se encontró el perfil de paciente.');
        }

        $stmt = $this->db->prepare(
            "SELECT s.*, p.usuario_id AS profesional_usuario_id
             FROM solicitudes s
             INNER JOIN profesionales p ON s.profesional_id = p.id
             WHERE s.id = :id AND s.paciente_id = :pid"
        );
        $stmt->execute([':id' => $solicitudId, ':pid' => (int)$paciente['id']]);
        $solicitud = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$solicitud) {
            return $this->fallo('Solicitud no encontrada o sin profesional asignado.');
        }
        if ((int)$solicitud['estado_id'] !== 2) {
            return $this->fallo('Esta vía es para citas ya asignadas. Si tu solicitud está sin asignar, reprograma directamente.');
        }

        // Antelación mínima (misma regla de cancelación, 05 §6)
        $horasMinimas = (int)(new ConfigService())->get('horas_minimas_cancelacion', 24);
        $inicioActual = strtotime($solicitud['fecha_solicitud'] . ' ' . $solicitud['hora_inicio']);
        if ($inicioActual !== false && ($inicioActual - time()) < $horasMinimas * 3600) {
            return $this->fallo("La reprogramación exige al menos {$horasMinimas} h de antelación. Comunícate con la coordinación.");
        }

        // Tope antiabuso (05 §6)
        $tope = (int)(new ConfigService())->get('reprogramacion_tope', 3);
        if ((int)$solicitud['veces_reprogramada'] >= $tope) {
            return $this->fallo("Alcanzaste el máximo de {$tope} reprogramaciones. Comunícate con la coordinación para gestionar el cambio.");
        }

        // Ya hay una petición pendiente: no acumular
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM reprogramacion_solicitudes WHERE solicitud_id = :sid AND estado = 'pendiente'"
        );
        $stmt->execute([':sid' => $solicitudId]);
        if ((int)$stmt->fetchColumn() > 0) {
            return $this->fallo('Ya tienes una solicitud de reprogramación en revisión por la coordinación.');
        }

        $horaFin = date('H:i', strtotime($horaInicio) + 3600);

        // ¿El MISMO profesional tiene el nuevo slot? (05 §6)
        $disponible = (new AvailabilityService())->estaDisponible(
            (int)$solicitud['profesional_id'], $fecha, $horaInicio, $horaFin
        ) === 'DISPONIBLE';

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "INSERT INTO reprogramacion_solicitudes
                    (solicitud_id, solicitado_por, fecha_anterior, hora_anterior,
                     fecha_propuesta, hora_propuesta_inicio, hora_propuesta_fin, motivo, estado)
                 VALUES (:sid, :uid, :fant, :hant, :fprop, :hini, :hfin, :motivo, :estado)"
            );
            $stmt->execute([
                ':sid' => $solicitudId, ':uid' => $usuarioId,
                ':fant' => $solicitud['fecha_solicitud'], ':hant' => $solicitud['hora_inicio'],
                ':fprop' => $fecha, ':hini' => $horaInicio . ':00', ':hfin' => $horaFin . ':00',
                ':motivo' => mb_substr($motivo, 0, 255),
                ':estado' => $disponible ? 'auto' : 'pendiente',
            ]);
            $reprogramacionId = (int)$this->db->lastInsertId();

            if ($disponible) {
                $this->aplicarCambio($solicitud, $fecha, $horaInicio, $horaFin, $usuarioId,
                    "Reprogramada por el paciente (mismo profesional disponible): {$solicitud['fecha_solicitud']} " . substr((string)$solicitud['hora_inicio'], 0, 5) . " → {$fecha} {$horaInicio}. Motivo: {$motivo}", $ip);
            }

            (new Auditoria())->log($usuarioId, $disponible ? 'reprogramacion_auto' : 'reprogramacion_solicitada',
                'reprogramacion_solicitudes', $reprogramacionId, null,
                ['solicitud_id' => $solicitudId, 'propuesta' => "{$fecha} {$horaInicio}", 'motivo' => $motivo],
                $ip, null);

            $this->db->commit();
        } catch (\Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('ReprogramacionService::solicitar: ' . $e->getMessage());
            return $this->fallo('Error interno al registrar la reprogramación.');
        }

        // Notificaciones fuera de la TX
        try {
            $notif = new NotificationService();
            if ($disponible) {
                $notif->notificar(
                    (int)$solicitud['profesional_usuario_id'],
                    'solicitud_reprogramada',
                    'Cita reprogramada',
                    "La solicitud {$solicitud['codigo']} se movió a {$fecha} {$horaInicio}. Revisa tu agenda.",
                    'profesional/cita/detalle?id=' . $solicitudId
                );
                $notif->notificarRol(
                    BusinessConstants::ROL_COORDINADOR,
                    'solicitud_reprogramada',
                    'Solicitud reprogramada',
                    "La solicitud {$solicitud['codigo']} cambió a {$fecha} {$horaInicio} (mismo profesional, automática).",
                    'coordinador/bandeja'
                );
            } else {
                $notif->notificarRol(
                    BusinessConstants::ROL_COORDINADOR,
                    'reprogramacion_por_resolver',
                    'Reprogramación por resolver',
                    "El paciente pide mover la solicitud {$solicitud['codigo']} a {$fecha} {$horaInicio}, pero el profesional no tiene ese horario.",
                    'coordinador/reprogramaciones'
                );
            }
        } catch (\Throwable $e) {
            error_log('Notificación reprogramación asignada: ' . $e->getMessage());
        }

        return $this->ok($disponible
            ? 'Tu cita quedó reprogramada: tu profesional también está disponible en el nuevo horario.'
            : 'Tu profesional no tiene ese horario: la coordinación revisará tu solicitud y te avisaremos.',
            ['reprogramacion_id' => $reprogramacionId, 'auto' => $disponible]);
    }

    /**
     * El coordinador resuelve una petición pendiente (05 §6):
     *   aprobar   → aplica el horario propuesto conservando el profesional
     *   reasignar → aplica el horario y LIBERA al profesional (estado 1)
     *   rechazar  → la cita queda como estaba; motivo obligatorio
     */
    public function resolver(int $reprogramacionId, string $accion, int $coordinadorId, string $motivo, string $ip): array
    {
        if (!in_array($accion, ['aprobar', 'reasignar', 'rechazar'], true)) {
            return $this->fallo('Acción inválida.');
        }
        $motivo = trim($motivo);
        if ($accion === 'rechazar' && mb_strlen($motivo) < 5) {
            return $this->fallo('El rechazo exige un motivo para el paciente.');
        }

        $stmt = $this->db->prepare(
            "SELECT r.*, s.codigo, s.estado_id, s.profesional_id, s.fecha_solicitud, s.hora_inicio AS s_hora_inicio,
                    s.veces_reprogramada, pac.usuario_id AS paciente_usuario_id,
                    p.usuario_id AS profesional_usuario_id
             FROM reprogramacion_solicitudes r
             INNER JOIN solicitudes s ON r.solicitud_id = s.id
             INNER JOIN pacientes pac ON s.paciente_id = pac.id
             LEFT JOIN profesionales p ON s.profesional_id = p.id
             WHERE r.id = :id"
        );
        $stmt->execute([':id' => $reprogramacionId]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$r) {
            return $this->fallo('La solicitud de reprogramación no existe.');
        }
        if ($r['estado'] !== 'pendiente') {
            return $this->fallo('Esta solicitud ya fue resuelta.');
        }

        $estadoFinal = ['aprobar' => 'aprobada', 'reasignar' => 'reasignada', 'rechazar' => 'rechazada'][$accion];
        $fecha = (string)$r['fecha_propuesta'];
        $hini = substr((string)$r['hora_propuesta_inicio'], 0, 5);
        $hfin = substr((string)$r['hora_propuesta_fin'], 0, 5);

        try {
            $this->db->beginTransaction();

            if ($accion !== 'rechazar') {
                $solicitud = [
                    'id' => (int)$r['solicitud_id'], 'codigo' => $r['codigo'],
                    'estado_id' => (int)$r['estado_id'],
                    'fecha_solicitud' => $r['fecha_solicitud'], 'hora_inicio' => $r['s_hora_inicio'],
                ];
                $detalle = $accion === 'aprobar'
                    ? "Reprogramación aprobada por coordinación: {$r['fecha_anterior']} " . substr((string)$r['hora_anterior'], 0, 5) . " → {$fecha} {$hini}."
                    : "Reprogramada con reasignación: {$r['fecha_anterior']} " . substr((string)$r['hora_anterior'], 0, 5) . " → {$fecha} {$hini}. El profesional fue liberado.";
                $this->aplicarCambio($solicitud, $fecha, $hini, $hfin, $coordinadorId, $detalle, $ip);

                if ($accion === 'reasignar') {
                    // Libera al profesional: vuelve a la cola de asignación (estado 1)
                    $this->db->prepare("UPDATE solicitudes SET profesional_id = NULL, estado_id = 1 WHERE id = :id")
                        ->execute([':id' => (int)$r['solicitud_id']]);
                    (new \App\Models\Solicitud())->logEstado([
                        'solicitud_id'       => (int)$r['solicitud_id'],
                        'estado_anterior_id' => (int)$r['estado_id'],
                        'estado_nuevo_id'    => 1,
                        'cambiado_por'       => $coordinadorId,
                        'motivo'             => 'Profesional liberado por reprogramación: requiere nueva asignación.',
                        'ip'                 => $ip,
                    ]);
                }
            }

            $this->db->prepare(
                "UPDATE reprogramacion_solicitudes
                 SET estado = :estado, resuelto_por = :uid, resuelto_motivo = :motivo, fecha_resolucion = NOW()
                 WHERE id = :id"
            )->execute([
                ':estado' => $estadoFinal, ':uid' => $coordinadorId,
                ':motivo' => $motivo !== '' ? mb_substr($motivo, 0, 255) : null,
                ':id' => $reprogramacionId,
            ]);

            (new Auditoria())->log($coordinadorId, 'reprogramacion_' . $estadoFinal, 'reprogramacion_solicitudes',
                $reprogramacionId, ['estado' => 'pendiente'], ['estado' => $estadoFinal, 'motivo' => $motivo ?: null],
                $ip, null);

            $this->db->commit();
        } catch (\Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('ReprogramacionService::resolver: ' . $e->getMessage());
            return $this->fallo('Error interno al resolver la reprogramación.');
        }

        // Notificaciones fuera de la TX
        try {
            $notif = new NotificationService();
            $textos = [
                'aprobada'   => "Tu cita {$r['codigo']} quedó reprogramada para {$fecha} {$hini}.",
                'reasignada' => "Tu cita {$r['codigo']} quedó para {$fecha} {$hini}; te asignaremos un profesional y te avisaremos.",
                'rechazada'  => "No fue posible mover tu cita {$r['codigo']}: {$motivo}. Se mantiene el horario original.",
            ];
            $notif->notificar(
                (int)$r['paciente_usuario_id'],
                'solicitud_reprogramada',
                $estadoFinal === 'rechazada' ? 'Reprogramación no aprobada' : 'Reprogramación resuelta',
                $textos[$estadoFinal],
                'paciente/solicitudes/detalle?id=' . (int)$r['solicitud_id']
            );
            if ($estadoFinal === 'aprobada' && !empty($r['profesional_usuario_id'])) {
                $notif->notificar(
                    (int)$r['profesional_usuario_id'],
                    'solicitud_reprogramada',
                    'Cita reprogramada',
                    "La solicitud {$r['codigo']} se movió a {$fecha} {$hini}. Revisa tu agenda.",
                    'profesional/cita/detalle?id=' . (int)$r['solicitud_id']
                );
            }
        } catch (\Throwable $e) {
            error_log('Notificación resolución reprogramación: ' . $e->getMessage());
        }

        return $this->ok("Reprogramación {$estadoFinal}.");
    }

    /**
     * Peticiones pendientes para la bandeja del coordinador.
     */
    public function pendientes(): array
    {
        $stmt = $this->db->query(
            "SELECT r.*, s.codigo, s.prioridad,
                    CONCAT(u_pac.nombre, ' ', u_pac.apellido) AS paciente,
                    CONCAT(u_pro.nombre, ' ', u_pro.apellido) AS profesional
             FROM reprogramacion_solicitudes r
             INNER JOIN solicitudes s ON r.solicitud_id = s.id
             INNER JOIN pacientes pac ON s.paciente_id = pac.id
             INNER JOIN usuarios u_pac ON pac.usuario_id = u_pac.id
             LEFT JOIN profesionales p ON s.profesional_id = p.id
             LEFT JOIN usuarios u_pro ON p.usuario_id = u_pro.id
             WHERE r.estado = 'pendiente'
             ORDER BY r.fecha_creacion ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Última petición de una solicitud (para el detalle del paciente).
     */
    public function deSolicitud(int $solicitudId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM reprogramacion_solicitudes WHERE solicitud_id = :sid ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute([':sid' => $solicitudId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // ── internos ────────────────────────────────────────────

    /**
     * Aplica el cambio de fecha/hora sobre la solicitud (dentro de la
     * TX del llamador): update + contador + historial.
     */
    private function aplicarCambio(array $solicitud, string $fecha, string $horaInicio, string $horaFin, int $actorId, string $detalle, string $ip): void
    {
        $this->db->prepare(
            "UPDATE solicitudes
             SET fecha_solicitud = :fecha, hora_inicio = :hi, hora_fin = :hf,
                 veces_reprogramada = veces_reprogramada + 1
             WHERE id = :id"
        )->execute([
            ':fecha' => $fecha, ':hi' => $horaInicio . ':00', ':hf' => $horaFin . ':00',
            ':id' => (int)$solicitud['id'],
        ]);

        (new \App\Models\Solicitud())->logEstado([
            'solicitud_id'       => (int)$solicitud['id'],
            'estado_anterior_id' => (int)$solicitud['estado_id'],
            'estado_nuevo_id'    => (int)$solicitud['estado_id'],
            'cambiado_por'       => $actorId,
            'motivo'             => $detalle,
            'ip'                 => $ip,
        ]);
    }

    private function ok(string $mensaje, ?array $data = null): array
    {
        return ['success' => true, 'message' => $mensaje, 'data' => $data, 'errors' => null];
    }

    private function fallo(string $mensaje): array
    {
        return ['success' => false, 'message' => $mensaje, 'data' => null, 'errors' => null];
    }
}
