<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — P-3: Estado administrativo del paciente (02 §6)
 * ============================================================
 * Independiente del estado de la CUENTA (01): un paciente puede
 * tener cuenta activa y estado administrativo suspendido (cartera),
 * y una suspensión de cuenta NO cambia este estado (decisión del
 * coordinador). Reglas:
 *
 *   - Activo ⇄ Suspendido: coordinador/admin, siempre con motivo.
 *   - Eliminado (lógico): SOLO admin (patients.delete, crítico);
 *     historia clínica y trazas financieras intocables.
 *   - Suspendido: no crea solicitudes nuevas; sigue viendo su
 *     historial. Las activas se gestionan caso a caso.
 */
class PacienteEstadoService
{
    public const ESTADOS = [
        'activo'     => 'Activo',
        'suspendido' => 'Suspendido',
        'eliminado'  => 'Eliminado (lógico)',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Estado actual con contexto. */
    public function estadoDe(int $pacienteId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT p.id, p.estado, p.estado_motivo, p.estado_cambiado_en,
                    p.observaciones_administrativas,
                    CONCAT(u.nombre, ' ', u.apellido) AS cambiado_por
             FROM pacientes p
             LEFT JOIN usuarios u ON p.estado_cambiado_por = u.id
             WHERE p.id = :id"
        );
        $stmt->execute([':id' => $pacienteId]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    /** ¿El paciente puede operar (crear solicitudes nuevas)? */
    public function puedeOperar(int $pacienteId): bool
    {
        $stmt = $this->db->prepare("SELECT estado FROM pacientes WHERE id = :id");
        $stmt->execute([':id' => $pacienteId]);
        return (string)$stmt->fetchColumn() === 'activo';
    }

    /**
     * Suspende (patients.suspend) o reactiva (patients.activate) —
     * siempre con motivo y auditado.
     */
    public function cambiarEstado(int $pacienteId, string $nuevoEstado, string $motivo, int $actorId): array
    {
        if (!isset(self::ESTADOS[$nuevoEstado])) {
            return $this->fallo('Estado inválido.');
        }
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 5) {
            return $this->fallo('El cambio de estado exige un motivo.');
        }

        $permiso = match ($nuevoEstado) {
            'activo'     => 'patients.activate',
            'suspendido' => 'patients.suspend',
            'eliminado'  => 'patients.delete', // crítico: solo admin
        };
        if (!(new AuthorizationService())->can($actorId, $permiso)) {
            return $this->fallo($nuevoEstado === 'eliminado'
                ? 'La eliminación lógica de un paciente es exclusiva del administrador.'
                : 'No tienes permiso para cambiar el estado del paciente.');
        }

        $actual = $this->estadoDe($pacienteId);
        if (!$actual) {
            return $this->fallo('El paciente no existe.');
        }
        if ($actual['estado'] === $nuevoEstado) {
            return $this->fallo("El paciente ya está {$nuevoEstado}.");
        }
        if ($actual['estado'] === 'eliminado') {
            return $this->fallo('Un paciente eliminado no cambia de estado (la historia no se reescribe).');
        }

        $this->db->prepare(
            "UPDATE pacientes
             SET estado = :estado, estado_motivo = :motivo,
                 estado_cambiado_por = :actor, estado_cambiado_en = NOW()
             WHERE id = :id"
        )->execute([':estado' => $nuevoEstado, ':motivo' => mb_substr($motivo, 0, 255),
                    ':actor' => $actorId, ':id' => $pacienteId]);

        (new Auditoria())->log($actorId, 'cambiar_estado_paciente', 'pacientes', $pacienteId,
            ['estado' => $actual['estado']], ['estado' => $nuevoEstado, 'motivo' => $motivo],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        \Core\EventBus::dispatch('PatientStatusChanged', [
            'paciente_id' => $pacienteId, 'estado' => $nuevoEstado,
        ]);

        return $this->ok('Paciente ' . self::ESTADOS[$nuevoEstado] . '. ' .
            ($nuevoEstado === 'suspendido' ? 'No podrá crear solicitudes nuevas; sigue viendo su historial.' : ''));
    }

    // ================================================================

    private function ok(string $mensaje): array
    {
        return ['success' => true, 'message' => trim($mensaje)];
    }

    private function fallo(string $mensaje): array
    {
        return ['success' => false, 'message' => $mensaje];
    }
}
