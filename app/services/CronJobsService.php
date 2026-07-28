<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;
use PDO;

/**
 * VitaHome — Trabajos programados (lógica de los jobs de cron)
 * ============================================================
 * Orquestados por scripts/cron.php. Cada job es idempotente y
 * tolerante a re-ejecución (puede correr cada 5 minutos sin
 * duplicar efectos).
 *
 * Jobs de esta fase (ruta crítica, paso 2):
 *   - expirarPagos():       06 §3.4 — pagos pendientes sin comprobante
 *   - recordatoriosCitas(): 09 §1.5 N-4 — recordatorio a paciente y profesional
 */
class CronJobsService
{
    private PDO $db;
    private ConfigService $config;
    private NotificationService $notif;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->config = new ConfigService();
        $this->notif = new NotificationService();
    }

    // ================================================================
    // JOB: Expiración de pagos (06 §3.4)
    // ================================================================

    /**
     * - Aviso previo: pagos pendientes SIN comprobante a 1 día de expirar.
     * - Expiración: pago → 27 (Expirado) y solicitud → 9 (Cancelada) con el
     *   motivo de sistema "Incumplimiento de pago".
     * Con comprobante cargado un pago NUNCA expira (espera decisión humana).
     *
     * @return array{avisados: int, expirados: int}
     */
    public function expirarPagos(): array
    {
        $dias = max(1, $this->config->getInt('pago_expiracion_dias', 5));
        $avisados = 0;
        $expirados = 0;

        // ── Aviso previo (a falta de 1 día) ─────────────────────
        $stmt = $this->db->prepare(
            "SELECT p.id AS pago_id, p.monto, s.id AS solicitud_id, s.codigo,
                    u.id AS usuario_id
             FROM pagos p
             INNER JOIN solicitudes s ON p.solicitud_id = s.id
             INNER JOIN pacientes pa ON s.paciente_id = pa.id
             INNER JOIN usuarios u ON pa.usuario_id = u.id
             WHERE p.estado_id = 10
               AND p.comprobante IS NULL
               AND s.estado_id = 4
               AND p.fecha_creacion <= DATE_SUB(NOW(), INTERVAL :d1 DAY)
               AND p.fecha_creacion >  DATE_SUB(NOW(), INTERVAL :d2 DAY)"
        );
        $stmt->execute([':d1' => $dias - 1, ':d2' => $dias]);

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if ($this->yaNotificado((int)$row['usuario_id'], 'pago_por_expirar', $row['codigo'])) {
                continue;
            }
            $montoFmt = number_format((float)$row['monto'], 0, ',', '.');
            $this->notif->notificar(
                (int)$row['usuario_id'],
                'pago_por_expirar',
                'Tu solicitud expira mañana ⏳',
                "No hemos recibido el comprobante de \${$montoFmt} de la solicitud {$row['codigo']}. Súbelo antes de mañana o la solicitud se cancelará automáticamente.",
                'pagos/checkout?id=' . (int)$row['pago_id']
            );
            $avisados++;
        }

        // ── Expiración ──────────────────────────────────────────
        $stmt = $this->db->prepare(
            "SELECT p.id AS pago_id, p.monto, s.id AS solicitud_id, s.codigo, s.estado_id,
                    u.id AS usuario_id
             FROM pagos p
             INNER JOIN solicitudes s ON p.solicitud_id = s.id
             INNER JOIN pacientes pa ON s.paciente_id = pa.id
             INNER JOIN usuarios u ON pa.usuario_id = u.id
             WHERE p.estado_id = 10
               AND p.comprobante IS NULL
               AND s.estado_id = 4
               AND p.fecha_creacion <= DATE_SUB(NOW(), INTERVAL :dias DAY)"
        );
        $stmt->execute([':dias' => $dias]);

        // Motivo de sistema "Incumplimiento de pago" (catálogo seed, id 10)
        $motivoId = (int)($this->db
            ->query("SELECT id FROM motivos_cancelacion WHERE nombre = 'Incumplimiento de pago' LIMIT 1")
            ->fetchColumn() ?: 0);

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            try {
                $this->db->beginTransaction();

                $upd = $this->db->prepare(
                    "UPDATE pagos SET estado_id = 27,
                            notas_verificacion = 'Expirado automáticamente: sin comprobante tras {$dias} días'
                     WHERE id = :id AND estado_id = 10"
                );
                $upd->execute([':id' => (int)$row['pago_id']]);
                if ($upd->rowCount() === 0) {
                    $this->db->rollBack();
                    continue; // otro proceso lo tomó
                }

                $this->db->prepare(
                    "UPDATE solicitudes SET estado_id = 9, motivo_cancelacion_id = :motivo
                     WHERE id = :id AND estado_id = 4"
                )->execute([':motivo' => $motivoId ?: null, ':id' => (int)$row['solicitud_id']]);

                $this->db->prepare(
                    "INSERT INTO solicitud_estados (solicitud_id, estado_anterior_id, estado_nuevo_id, cambiado_por, motivo, ip)
                     VALUES (:sid, 4, 9, NULL, :motivo, 'sistema')"
                )->execute([
                    ':sid' => (int)$row['solicitud_id'],
                    ':motivo' => 'Cancelación automática: pago expirado sin comprobante (' . $dias . ' días).'
                ]);

                $this->db->commit();
                $expirados++;
            } catch (\Throwable $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                error_log('Cron expirarPagos ' . $row['codigo'] . ': ' . $e->getMessage());
                continue;
            }

            // Notificación fuera de la transacción
            try {
                $this->notif->notificar(
                    (int)$row['usuario_id'],
                    'pago_expirado',
                    'Solicitud cancelada por falta de pago',
                    "La solicitud {$row['codigo']} se canceló automáticamente porque no recibimos el comprobante de transferencia. Puedes crear una nueva cuando quieras.",
                    'paciente/solicitudes/detalle?id=' . (int)$row['solicitud_id']
                );
            } catch (\Throwable $e) {
                error_log('Cron expirarPagos notif: ' . $e->getMessage());
            }
        }

        return ['avisados' => $avisados, 'expirados' => $expirados];
    }

    // ================================================================
    // JOB: Recordatorios de cita (09 N-4)
    // ================================================================

    /**
     * Recuerda a paciente y profesional las citas asignadas de mañana.
     *
     * @return array{recordatorios: int}
     */
    public function recordatoriosCitas(): array
    {
        $enviados = 0;

        $stmt = $this->db->query(
            "SELECT s.id, s.codigo, s.fecha_solicitud, s.hora_inicio,
                    e.nombre AS especialidad, m.nombre AS modalidad,
                    u_pac.id AS paciente_usuario_id,
                    u_pro.id AS profesional_usuario_id,
                    CONCAT(u_pro.nombre, ' ', u_pro.apellido) AS profesional_nombre
             FROM solicitudes s
             INNER JOIN especialidades e ON s.especialidad_id = e.id
             INNER JOIN modalidades m ON s.modalidad_id = m.id
             INNER JOIN pacientes pac ON s.paciente_id = pac.id
             INNER JOIN usuarios u_pac ON pac.usuario_id = u_pac.id
             INNER JOIN profesionales pro ON s.profesional_id = pro.id
             INNER JOIN usuarios u_pro ON pro.usuario_id = u_pro.id
             WHERE s.estado_id = 2
               AND s.fecha_solicitud = DATE_ADD(CURDATE(), INTERVAL 1 DAY)"
        );

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $hora = substr((string)$row['hora_inicio'], 0, 5);

            if (!$this->yaNotificado((int)$row['paciente_usuario_id'], 'recordatorio_cita', $row['codigo'])) {
                $this->notif->notificar(
                    (int)$row['paciente_usuario_id'],
                    'recordatorio_cita',
                    'Tu cita es mañana 📅',
                    "Mañana a las {$hora}: {$row['especialidad']} ({$row['modalidad']}) con {$row['profesional_nombre']} — solicitud {$row['codigo']}.",
                    'paciente/solicitudes/detalle?id=' . (int)$row['id']
                );
                $enviados++;
            }

            if (!$this->yaNotificado((int)$row['profesional_usuario_id'], 'recordatorio_cita', $row['codigo'])) {
                $this->notif->notificar(
                    (int)$row['profesional_usuario_id'],
                    'recordatorio_cita',
                    'Servicio programado mañana 📅',
                    "Mañana a las {$hora}: {$row['especialidad']} ({$row['modalidad']}) — solicitud {$row['codigo']}. Revisa tu agenda.",
                    'profesional/cita/detalle?id=' . (int)$row['id']
                );
                $enviados++;
            }
        }

        return ['recordatorios' => $enviados];
    }

    // ================================================================

    /**
     * Deduplicación simple: ¿ya existe una notificación de este tipo
     * mencionando este código para este usuario?
     */
    private function yaNotificado(int $usuarioId, string $tipo, string $codigo): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM notificaciones
             WHERE usuario_id = :uid AND tipo = :tipo AND mensaje LIKE :cod"
        );
        $stmt->execute([':uid' => $usuarioId, ':tipo' => $tipo, ':cod' => '%' . $codigo . '%']);
        return (int)$stmt->fetchColumn() > 0;
    }
}
