<?php

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — Operaciones administrativas del pago (F-1)
 * ============================================================
 * Reversa (06 §3.6): deshace una aprobación ERRÓNEA devolviendo el
 *   pago a revisión — solo si la atención no inició y no hay
 *   liquidación. Si ya hay ejecución, el camino es el reembolso:
 *   nunca se reescribe historia.
 * Anulación (06 §3.1): sella como Anulado (26) un pago que nunca
 *   debió existir (error operativo) — distinto del rechazo
 *   (comprobante inválido) y del reembolso (dinero devuelto).
 */
class PagoAdminService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Reversa administrativa (payments.revert, solo Admin).
     * Pago 11 → 10 (vuelve a revisión); solicitud 1 → 4.
     */
    public function revertirAprobacion(int $solicitudId, string $motivo, int $adminId, string $ip): array
    {
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 10) {
            return $this->fallo('La reversa exige un motivo auditado (mínimo 10 caracteres).');
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "SELECT s.id, s.codigo, s.estado_id, s.profesional_id,
                        p.id AS pago_id, p.codigo AS pago_codigo, p.estado_id AS pago_estado_id, p.monto,
                        p.fecha_verificacion
                 FROM solicitudes s
                 INNER JOIN pagos p ON p.solicitud_id = s.id
                     AND p.id = (SELECT MAX(p2.id) FROM pagos p2 WHERE p2.solicitud_id = s.id)
                 WHERE s.id = :sid FOR UPDATE"
            );
            $stmt->execute([':sid' => $solicitudId]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            // F-4 (06 §4.1): un período cerrado no se reescribe — la reversa
            // toca un hecho contable pasado; corrige con reembolso/nota.
            if ($fila && !empty($fila['fecha_verificacion'])
                && (new CierreContableService())->periodoCerrado((string)$fila['fecha_verificacion'])) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'El pago pertenece a un período contable CERRADO: no se revierte. Corrige hacia adelante con un reembolso o una nota de ajuste.', 'data' => null, 'errors' => ['code' => 'PERIODO_CERRADO']];
            }

            if (!$fila) {
                $this->db->rollBack();
                return $this->fallo('La solicitud no existe o no tiene pagos.');
            }
            if ((int)$fila['pago_estado_id'] !== 11) {
                $this->db->rollBack();
                return $this->fallo('Solo se revierte un pago aprobado (Verificado).');
            }
            // La reversa es para aprobaciones recién erradas: antes de asignar.
            // Con profesional asignado o atención en curso, el camino es el reembolso.
            if ((int)$fila['estado_id'] !== 1 || $fila['profesional_id'] !== null) {
                $this->db->rollBack();
                return $this->fallo('La solicitud ya avanzó (profesional asignado o atención en curso). Usa el circuito de reembolso: la historia no se reescribe.');
            }
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM liquidaciones l
                 INNER JOIN atenciones a ON l.atencion_id = a.id
                 WHERE a.solicitud_id = :sid"
            );
            $stmt->execute([':sid' => $solicitudId]);
            if ((int)$stmt->fetchColumn() > 0) {
                $this->db->rollBack();
                return $this->fallo('Ya existe liquidación para esta solicitud. Usa el circuito de reembolso.');
            }

            // Pago vuelve a revisión (10) conservando el comprobante
            $dispositivo = substr($_SERVER['HTTP_USER_AGENT'] ?? 'cli', 0, 255);
            $stmt = $this->db->prepare(
                "UPDATE pagos SET estado_id = 10,
                        notas_verificacion = :motivo,
                        verificado_por = :uid,
                        fecha_verificacion = NOW(),
                        dispositivo_aprobacion = :disp
                 WHERE id = :pid"
            );
            $stmt->execute([':motivo' => 'REVERSA: ' . $motivo, ':uid' => $adminId, ':disp' => $dispositivo, ':pid' => (int)$fila['pago_id']]);

            // Solicitud regresa a Pago Pendiente (4)
            $stmt = $this->db->prepare("UPDATE solicitudes SET estado_id = 4 WHERE id = :sid");
            $stmt->execute([':sid' => $solicitudId]);
            $stmt = $this->db->prepare(
                "INSERT INTO solicitud_estados (solicitud_id, estado_anterior_id, estado_nuevo_id, cambiado_por, motivo, ip)
                 VALUES (:sid, 1, 4, :uid, :motivo, :ip)"
            );
            $stmt->execute([':sid' => $solicitudId, ':uid' => $adminId, ':motivo' => 'Reversa administrativa de la aprobación del pago: ' . $motivo, ':ip' => $ip]);

            (new Auditoria())->log($adminId, 'revertir_pago', 'pagos', (int)$fila['pago_id'],
                ['estado_id' => 11], ['estado_id' => 10, 'motivo' => $motivo, 'dispositivo' => $dispositivo],
                $ip, 'Administración');

            $this->db->commit();

            $this->notificarPaciente(
                $solicitudId,
                'pago_en_revision',
                'Tu pago volvió a revisión',
                "La aprobación del pago de la solicitud {$fila['codigo']} fue revertida por un error operativo. Tu comprobante será verificado nuevamente; no necesitas hacer nada."
            );

            return $this->ok("Aprobación revertida. El pago de {$fila['codigo']} volvió a revisión y la solicitud a Pago Pendiente.");
        } catch (\Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('PagoAdminService::revertirAprobacion: ' . $e->getMessage());
            return $this->fallo('Error interno al revertir la aprobación.');
        }
    }

    /**
     * Anulación (payments.void, solo Admin): pago que nunca debió
     * existir. Pago (10|12) → 26 y la solicitud se cancela (9).
     */
    public function anularPago(int $solicitudId, string $motivo, int $adminId, string $ip): array
    {
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 10) {
            return $this->fallo('La anulación exige un motivo auditado (mínimo 10 caracteres).');
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "SELECT s.id, s.codigo, s.estado_id,
                        p.id AS pago_id, p.codigo AS pago_codigo, p.estado_id AS pago_estado_id,
                        p.fecha_creacion AS pago_fecha_creacion
                 FROM solicitudes s
                 INNER JOIN pagos p ON p.solicitud_id = s.id
                     AND p.id = (SELECT MAX(p2.id) FROM pagos p2 WHERE p2.solicitud_id = s.id)
                 WHERE s.id = :sid FOR UPDATE"
            );
            $stmt->execute([':sid' => $solicitudId]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$fila) {
                $this->db->rollBack();
                return $this->fallo('La solicitud no existe o no tiene pagos.');
            }
            if (!in_array((int)$fila['pago_estado_id'], [10, 12], true)) {
                $this->db->rollBack();
                return $this->fallo('Solo se anula un pago no verificado (Pendiente o Rechazado). Un pago verificado se revierte o se reembolsa.');
            }
            if ((int)$fila['estado_id'] !== 4) {
                $this->db->rollBack();
                return $this->fallo('La solicitud no está en Pago Pendiente; su pago no puede anularse desde aquí.');
            }
            // F-4 (06 §4.1): período contable cerrado = intocable
            if (!empty($fila['pago_fecha_creacion'])
                && (new CierreContableService())->periodoCerrado((string)$fila['pago_fecha_creacion'])) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'El pago pertenece a un período contable CERRADO: no se anula. Corrige hacia adelante con un reembolso o una nota de ajuste.', 'data' => null, 'errors' => ['code' => 'PERIODO_CERRADO']];
            }

            $stmt = $this->db->prepare(
                "UPDATE pagos SET estado_id = 26, notas_verificacion = :motivo, verificado_por = :uid, fecha_verificacion = NOW() WHERE id = :pid"
            );
            $stmt->execute([':motivo' => 'ANULADO: ' . $motivo, ':uid' => $adminId, ':pid' => (int)$fila['pago_id']]);

            $stmt = $this->db->prepare("UPDATE solicitudes SET estado_id = 9 WHERE id = :sid");
            $stmt->execute([':sid' => $solicitudId]);
            $stmt = $this->db->prepare(
                "INSERT INTO solicitud_estados (solicitud_id, estado_anterior_id, estado_nuevo_id, cambiado_por, motivo, ip)
                 VALUES (:sid, 4, 9, :uid, :motivo, :ip)"
            );
            $stmt->execute([':sid' => $solicitudId, ':uid' => $adminId, ':motivo' => 'Pago anulado por error operativo: ' . $motivo, ':ip' => $ip]);

            (new Auditoria())->log($adminId, 'anular_pago', 'pagos', (int)$fila['pago_id'],
                ['estado_id' => $fila['pago_estado_id']], ['estado_id' => 26, 'motivo' => $motivo],
                $ip, 'Administración');

            $this->db->commit();

            $this->notificarPaciente(
                $solicitudId,
                'pago_anulado',
                'Solicitud anulada',
                "La solicitud {$fila['codigo']} fue anulada por un error operativo ({$motivo}). Si el servicio sigue siendo necesario, crea una nueva solicitud."
            );

            return $this->ok("Pago {$fila['pago_codigo']} anulado y solicitud {$fila['codigo']} cancelada.");
        } catch (\Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('PagoAdminService::anularPago: ' . $e->getMessage());
            return $this->fallo('Error interno al anular el pago.');
        }
    }

    // ── internos ────────────────────────────────────────────

    private function notificarPaciente(int $solicitudId, string $tipo, string $titulo, string $mensaje): void
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT u.id FROM solicitudes s
                 INNER JOIN pacientes pac ON s.paciente_id = pac.id
                 INNER JOIN usuarios u ON pac.usuario_id = u.id
                 WHERE s.id = :sid LIMIT 1"
            );
            $stmt->execute([':sid' => $solicitudId]);
            $usuarioId = (int)$stmt->fetchColumn();
            if ($usuarioId > 0) {
                (new NotificationService())->notificar($usuarioId, $tipo, $titulo, $mensaje, 'paciente/solicitudes/detalle?id=' . $solicitudId);
            }
        } catch (\Throwable $e) {
            error_log('PagoAdminService notificación: ' . $e->getMessage());
        }
    }

    private function ok(string $mensaje): array
    {
        return ['success' => true, 'message' => $mensaje, 'data' => null, 'errors' => null];
    }

    private function fallo(string $mensaje): array
    {
        return ['success' => false, 'message' => $mensaje, 'data' => null, 'errors' => null];
    }
}
