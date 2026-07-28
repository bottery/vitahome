<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;
use App\Helpers\BusinessConstants;
use PDO;

/**
 * VitaHome — No Show Service (Dominio 05 §7, Fase O-2)
 * ============================================================
 * El acta de novedad: reporte (profesional/coordinador) → estado 24
 * → resolución del coordinador con responsable y desenlace.
 *
 * Reglas:
 *   - Solo citas del día en estados 2/22/23 pueden reportarse.
 *   - Sin acta resuelta la cita no se cierra.
 *   - Resoluciones: reagendada (vuelve a Pendiente de asignación),
 *     cerrada con/sin devolución (Cancelada; con pago verificado
 *     dispara la alerta de devolución del circuito vigente).
 */
class NoShowService
{
    private PDO $db;
    private NotificationService $notif;

    private const MOTIVOS = [
        'paciente_ausente'      => 'Paciente ausente',
        'profesional_ausente'   => 'Profesional ausente',
        'direccion_incorrecta'  => 'Dirección incorrecta',
        'cancelacion_tardia'    => 'Cancelación tardía',
        'emergencia'            => 'Emergencia',
        'clima'                 => 'Condiciones climáticas',
        'incidente_operativo'   => 'Incidente operativo',
    ];

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->notif = new NotificationService();
    }

    public static function motivos(): array
    {
        return self::MOTIVOS;
    }

    /**
     * Reporta un no-show: crea el acta y pasa la cita a estado 24.
     *
     * @param array|null $archivo estructura $_FILES de la evidencia (opcional)
     */
    public function reportar(int $solicitudId, int $usuarioId, string $rol, string $motivo, string $observaciones, ?array $archivo = null): array
    {
        if (!isset(self::MOTIVOS[$motivo])) {
            return ['success' => false, 'message' => 'Motivo de novedad inválido.', 'data' => null, 'errors' => ['code' => 'INVALID_INPUT']];
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "SELECT s.id, s.codigo, s.estado_id, s.fecha_solicitud, s.profesional_id
                 FROM solicitudes s WHERE s.id = :id FOR UPDATE"
            );
            $stmt->execute([':id' => $solicitudId]);
            $solicitud = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$solicitud) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Solicitud no encontrada.', 'data' => null, 'errors' => null];
            }

            // Si reporta un profesional, la cita debe ser suya
            if ($rol === 'profesional') {
                $stmtP = $this->db->prepare("SELECT id FROM profesionales WHERE usuario_id = :uid");
                $stmtP->execute([':uid' => $usuarioId]);
                $profId = (int)$stmtP->fetchColumn();
                if ($profId === 0 || (int)$solicitud['profesional_id'] !== $profId) {
                    $this->db->rollBack();
                    return ['success' => false, 'message' => 'La solicitud no te pertenece.', 'data' => null, 'errors' => ['code' => 'FORBIDDEN']];
                }
            }

            if (!in_array((int)$solicitud['estado_id'], [2, 22, 23], true)) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'El estado actual de la cita no permite reportar una novedad de no-show.', 'data' => null, 'errors' => ['code' => 'INVALID_STATE']];
            }

            if ($solicitud['fecha_solicitud'] > date('Y-m-d')) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'El no-show solo puede reportarse desde el día programado del servicio.', 'data' => null, 'errors' => ['code' => 'SERVICE_DATE_NOT_REACHED']];
            }

            // Evidencia opcional (patrón comprobantes: fuera del docroot)
            $evidenciaPath = null;
            $evidenciaMime = null;
            if ($archivo && ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $config = require dirname(__DIR__, 2) . '/config/app.php';
                $mimes  = $config['upload']['allowed_mimes'] ?? [];
                $mime   = function_exists('mime_content_type') && is_file($archivo['tmp_name'])
                    ? (mime_content_type($archivo['tmp_name']) ?: (string)($archivo['type'] ?? ''))
                    : (string)($archivo['type'] ?? '');

                if ((int)$archivo['size'] <= ($config['upload']['max_size_bytes'] ?? 5242880) && in_array($mime, $mimes, true)) {
                    $extPorMime = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
                    $dir = dirname(__DIR__, 2) . '/storage/novedades';
                    if (!is_dir($dir)) {
                        mkdir($dir, 0775, true);
                    }
                    $nombre = sprintf('noshow_%d_%s.%s', $solicitudId, bin2hex(random_bytes(6)), $extPorMime[$mime] ?? 'bin');
                    $destino = $dir . '/' . $nombre;
                    $movido = (PHP_SAPI === 'cli') ? copy($archivo['tmp_name'], $destino) : move_uploaded_file($archivo['tmp_name'], $destino);
                    if ($movido) {
                        $evidenciaPath = 'storage/novedades/' . $nombre;
                        $evidenciaMime = $mime;
                    }
                }
            }

            $ins = $this->db->prepare(
                "INSERT INTO actas_no_show (solicitud_id, reportado_por, rol_reportante, motivo, observaciones, evidencia_path, evidencia_mime)
                 VALUES (:sid, :por, :rol, :motivo, :obs, :ev, :evm)"
            );
            $ins->execute([
                ':sid' => $solicitudId, ':por' => $usuarioId, ':rol' => $rol,
                ':motivo' => $motivo, ':obs' => trim($observaciones) ?: null,
                ':ev' => $evidenciaPath, ':evm' => $evidenciaMime
            ]);
            $actaId = (int)$this->db->lastInsertId();

            $this->db->prepare("UPDATE solicitudes SET estado_id = 24 WHERE id = :id")
                ->execute([':id' => $solicitudId]);

            $this->db->prepare(
                "INSERT INTO solicitud_estados (solicitud_id, estado_anterior_id, estado_nuevo_id, cambiado_por, motivo, ip)
                 VALUES (:sid, :ant, 24, :por, :motivo, :ip)"
            )->execute([
                ':sid' => $solicitudId,
                ':ant' => (int)$solicitud['estado_id'],
                ':por' => $usuarioId,
                ':motivo' => 'No-show reportado: ' . self::MOTIVOS[$motivo],
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('NoShow reportar: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error interno al reportar la novedad.', 'data' => null, 'errors' => ['code' => 'TX_ERROR']];
        }

        // Notificaciones fuera de la transacción
        try {
            $this->notif->notificarRol(
                BusinessConstants::ROL_COORDINADOR,
                'noshow_reportado',
                'Novedad por resolver ⚠️',
                "La cita {$solicitud['codigo']} no pudo ejecutarse ({$this->motivoLabel($motivo)}). Determina responsable y resolución.",
                'coordinador/novedades'
            );
        } catch (\Throwable $e) {
            error_log('NoShow notif: ' . $e->getMessage());
        }

        return [
            'success' => true,
            'message' => 'Novedad registrada. La coordinación determinará la resolución.',
            'data' => ['acta_id' => $actaId],
            'errors' => null
        ];
    }

    /**
     * Actas abiertas (sin resolución) para la bandeja del coordinador.
     */
    public function abiertas(): array
    {
        $stmt = $this->db->query(
            "SELECT a.*, s.codigo, s.fecha_solicitud, s.hora_inicio,
                    e.nombre AS especialidad,
                    CONCAT(u_pac.nombre, ' ', u_pac.apellido) AS paciente,
                    CONCAT(u_pro.nombre, ' ', u_pro.apellido) AS profesional,
                    CONCAT(u_rep.nombre, ' ', u_rep.apellido) AS reportante,
                    (SELECT p.estado_id FROM pagos p WHERE p.solicitud_id = s.id ORDER BY p.id DESC LIMIT 1) AS pago_estado_id
             FROM actas_no_show a
             INNER JOIN solicitudes s ON a.solicitud_id = s.id
             INNER JOIN especialidades e ON s.especialidad_id = e.id
             INNER JOIN pacientes pac ON s.paciente_id = pac.id
             INNER JOIN usuarios u_pac ON pac.usuario_id = u_pac.id
             LEFT JOIN profesionales pro ON s.profesional_id = pro.id
             LEFT JOIN usuarios u_pro ON pro.usuario_id = u_pro.id
             INNER JOIN usuarios u_rep ON a.reportado_por = u_rep.id
             WHERE a.resolucion IS NULL OR a.resolucion = 'en_disputa'
             ORDER BY a.reportado_en ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Resuelve el acta: responsable + desenlace + consecuencias.
     */
    public function resolver(int $actaId, int $coordinadorId, string $responsable, string $resolucion, string $comentario): array
    {
        $responsables = ['paciente', 'profesional', 'plataforma', 'fuerza_mayor'];
        $resoluciones = ['reagendada', 'cerrada_con_devolucion', 'cerrada_sin_devolucion', 'en_disputa'];
        if (!in_array($responsable, $responsables, true) || !in_array($resolucion, $resoluciones, true)) {
            return ['success' => false, 'message' => 'Responsable o resolución inválidos.', 'data' => null, 'errors' => ['code' => 'INVALID_INPUT']];
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "SELECT a.*, s.codigo, s.estado_id AS sol_estado, s.profesional_id
                 FROM actas_no_show a
                 INNER JOIN solicitudes s ON a.solicitud_id = s.id
                 WHERE a.id = :id FOR UPDATE"
            );
            $stmt->execute([':id' => $actaId]);
            $acta = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$acta) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Acta no encontrada.', 'data' => null, 'errors' => null];
            }
            if ($acta['resolucion'] !== null && $acta['resolucion'] !== 'en_disputa') {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'El acta ya fue resuelta.', 'data' => null, 'errors' => ['code' => 'ALREADY_RESOLVED']];
            }

            $solicitudId = (int)$acta['solicitud_id'];

            $this->db->prepare(
                "UPDATE actas_no_show
                 SET responsable = :resp, resolucion = :res, comentario_resolucion = :com,
                     resuelto_por = :por, resuelto_en = NOW()
                 WHERE id = :id"
            )->execute([
                ':resp' => $responsable, ':res' => $resolucion,
                ':com' => trim($comentario) ?: null, ':por' => $coordinadorId, ':id' => $actaId
            ]);

            // Consecuencias sobre la cita (solo si sigue en No Show)
            $nuevoEstado = null;
            $motivoLog = '';
            if ($resolucion === 'reagendada') {
                // Vuelve a Pendiente de asignación liberando al profesional
                $nuevoEstado = 1;
                $motivoLog = 'No-show resuelto: reagendar. Liberado el profesional; pendiente de nueva asignación.';
                $this->db->prepare("UPDATE solicitudes SET estado_id = 1, profesional_id = NULL WHERE id = :id AND estado_id = 24")
                    ->execute([':id' => $solicitudId]);
            } elseif ($resolucion === 'cerrada_con_devolucion' || $resolucion === 'cerrada_sin_devolucion') {
                $nuevoEstado = 9;
                $motivoLog = 'No-show resuelto: cita cerrada (' . str_replace('_', ' ', $resolucion) . '). Responsable: ' . $responsable . '.';
                $this->db->prepare("UPDATE solicitudes SET estado_id = 9 WHERE id = :id AND estado_id = 24")
                    ->execute([':id' => $solicitudId]);
            }
            // 'en_disputa' no cambia el estado: el acta queda abierta en la bandeja

            if ($nuevoEstado !== null) {
                $this->db->prepare(
                    "INSERT INTO solicitud_estados (solicitud_id, estado_anterior_id, estado_nuevo_id, cambiado_por, motivo, ip)
                     VALUES (:sid, 24, :nuevo, :por, :motivo, :ip)"
                )->execute([
                    ':sid' => $solicitudId, ':nuevo' => $nuevoEstado, ':por' => $coordinadorId,
                    ':motivo' => $motivoLog, ':ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
                ]);
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('NoShow resolver: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error interno al resolver el acta.', 'data' => null, 'errors' => ['code' => 'TX_ERROR']];
        }

        // Notificaciones y alerta de devolución (circuito vigente de Ola 1)
        try {
            $info = $this->db->prepare(
                "SELECT s.codigo,
                        u_pac.id AS paciente_usuario_id,
                        u_pro.id AS profesional_usuario_id,
                        (SELECT p.estado_id FROM pagos p WHERE p.solicitud_id = s.id ORDER BY p.id DESC LIMIT 1) AS pago_estado,
                        (SELECT p.monto FROM pagos p WHERE p.solicitud_id = s.id ORDER BY p.id DESC LIMIT 1) AS pago_monto
                 FROM solicitudes s
                 INNER JOIN pacientes pac ON s.paciente_id = pac.id
                 INNER JOIN usuarios u_pac ON pac.usuario_id = u_pac.id
                 LEFT JOIN profesionales pro ON pro.id = :prof
                 LEFT JOIN usuarios u_pro ON pro.usuario_id = u_pro.id
                 WHERE s.id = :sid"
            );
            $info->execute([':sid' => (int)$acta['solicitud_id'], ':prof' => (int)$acta['profesional_id']]);
            $d = $info->fetch(PDO::FETCH_ASSOC);

            if ($d) {
                $labels = [
                    'reagendada' => 'la cita será reagendada',
                    'cerrada_con_devolucion' => 'la cita se cerró y se gestionará tu devolución',
                    'cerrada_sin_devolucion' => 'la cita se cerró sin devolución',
                    'en_disputa' => 'el caso quedó en revisión'
                ];
                $this->notif->notificar(
                    (int)$d['paciente_usuario_id'],
                    'noshow_resuelto',
                    'Novedad de tu cita resuelta',
                    "Sobre la cita {$d['codigo']}: {$labels[$resolucion]}.",
                    'paciente/solicitudes'
                );
                if (!empty($d['profesional_usuario_id'])) {
                    $this->notif->notificar(
                        (int)$d['profesional_usuario_id'],
                        'noshow_resuelto',
                        'Novedad resuelta',
                        "La novedad de la cita {$d['codigo']} fue resuelta: " . str_replace('_', ' ', $resolucion) . " (responsable: {$responsable}).",
                        'profesional/agenda'
                    );
                }
                // Devolución por gestionar (pago verificado + cierre con devolución)
                if ($resolucion === 'cerrada_con_devolucion' && (int)$d['pago_estado'] === 11) {
                    $montoFmt = number_format((float)$d['pago_monto'], 0, ',', '.');
                    $this->notif->notificarRol(
                        BusinessConstants::ROL_COORDINADOR,
                        'devolucion_requerida',
                        'Devolución por gestionar 💰',
                        "La cita {$d['codigo']} se cerró por no-show con pago verificado de \${$montoFmt}. Solicita el reembolso.",
                        'coordinador/reembolsos'
                    );
                }
            }
        } catch (\Throwable $e) {
            error_log('NoShow notif resolución: ' . $e->getMessage());
        }

        return ['success' => true, 'message' => 'Acta resuelta correctamente.', 'data' => null, 'errors' => null];
    }

    private function motivoLabel(string $motivo): string
    {
        return self::MOTIVOS[$motivo] ?? $motivo;
    }
}
