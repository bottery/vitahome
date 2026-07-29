<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\LedgerModel;
use Core\Database;
use PDO;

/**
 * VitaHome — Circuito de reembolsos con doble control (F-2, 06 §3.3)
 * ============================================================
 * Flujo: solicitado → autorizado → ejecutado (o negado con motivo).
 *
 * Reglas de negocio:
 *   - Solo se reembolsan pagos VERIFICADOS (11) — un pago pendiente
 *     se rechaza/anula, no se reembolsa.
 *   - Doble control (06 principio 5): quien SOLICITA jamás AUTORIZA.
 *   - Un pago admite un solo reembolso vivo (solicitado/autorizado)
 *     o ejecutado a la vez; los negados no bloquean reintentos.
 *   - Al ejecutar: evidencia de la transferencia obligatoria,
 *     pago → Reembolsado (25), y si existía liquidación se registra
 *     el DEBITO de reversa en el ledger (nunca se borra historia).
 */
class ReembolsoService
{
    public const ORIGENES = ['cancelacion', 'no_show', 'error_operativo', 'garantia'];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Paso 1 — Solicitar (coordinador, refunds.request).
     */
    public function solicitar(int $solicitudId, float $monto, string $motivo, string $origen, int $usuarioId, string $ip): array
    {
        $motivo = trim($motivo);
        if ($motivo === '' || mb_strlen($motivo) < 10) {
            return $this->fallo('Describe el motivo del reembolso (mínimo 10 caracteres).');
        }
        if (!in_array($origen, self::ORIGENES, true)) {
            return $this->fallo('Origen de reembolso inválido.');
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "SELECT p.id, p.codigo, p.monto, p.estado_id, s.codigo AS solicitud_codigo
                 FROM pagos p INNER JOIN solicitudes s ON p.solicitud_id = s.id
                 WHERE p.solicitud_id = :sid ORDER BY p.id DESC LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([':sid' => $solicitudId]);
            $pago = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$pago) {
                $this->db->rollBack();
                return $this->fallo('La solicitud no tiene pagos registrados.');
            }
            if ((int)$pago['estado_id'] !== 11) {
                $this->db->rollBack();
                return $this->fallo('Solo se reembolsan pagos verificados. Estado actual del pago: ' . $this->nombreEstado((int)$pago['estado_id']) . '.');
            }
            if ($monto <= 0 || $monto > (float)$pago['monto']) {
                $this->db->rollBack();
                return $this->fallo('El monto debe ser mayor a cero y no superar el pago verificado ($' . number_format((float)$pago['monto'], 0, ',', '.') . ').');
            }

            // Un solo reembolso vivo o ejecutado por pago
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM reembolsos WHERE pago_id = :pid AND estado IN ('solicitado','autorizado','ejecutado')"
            );
            $stmt->execute([':pid' => (int)$pago['id']]);
            if ((int)$stmt->fetchColumn() > 0) {
                $this->db->rollBack();
                return $this->fallo('Este pago ya tiene un reembolso en curso o ejecutado.');
            }

            $stmt = $this->db->prepare(
                "INSERT INTO reembolsos (pago_id, solicitud_id, monto, motivo, origen, estado, solicitado_por)
                 VALUES (:pid, :sid, :monto, :motivo, :origen, 'solicitado', :uid)"
            );
            $stmt->execute([
                ':pid' => (int)$pago['id'], ':sid' => $solicitudId, ':monto' => $monto,
                ':motivo' => $motivo, ':origen' => $origen, ':uid' => $usuarioId,
            ]);
            $reembolsoId = (int)$this->db->lastInsertId();

            (new Auditoria())->log($usuarioId, 'solicitar_reembolso', 'reembolsos', $reembolsoId, null, [
                'pago' => $pago['codigo'], 'solicitud' => $pago['solicitud_codigo'],
                'monto' => $monto, 'origen' => $origen, 'motivo' => $motivo,
            ], $ip, 'Coordinación');

            $this->db->commit();

            // Aviso a los administradores: hay un reembolso por autorizar
            try {
                $montoFmt = number_format($monto, 0, ',', '.');
                (new NotificationService())->notificarRol(
                    \App\Helpers\BusinessConstants::ROL_ADMIN,
                    'reembolso_por_autorizar',
                    'Reembolso por autorizar',
                    "Coordinación solicitó reembolsar \${$montoFmt} de la solicitud {$pago['solicitud_codigo']} (origen: {$origen}). Requiere tu autorización.",
                    'admin/reembolsos'
                );
            } catch (\Throwable $e) {
                error_log('Notificación reembolso solicitado: ' . $e->getMessage());
            }

            return $this->ok("Reembolso solicitado por \$" . number_format($monto, 0, ',', '.') . ". Queda pendiente de autorización del administrador.", ['reembolso_id' => $reembolsoId]);
        } catch (\Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('ReembolsoService::solicitar: ' . $e->getMessage());
            return $this->fallo('Error interno al solicitar el reembolso.');
        }
    }

    /**
     * Paso 2 — Autorizar o negar (admin, refunds.authorize).
     * Doble control: el autorizador no puede ser quien solicitó.
     */
    public function decidir(int $reembolsoId, bool $autorizar, ?string $motivoNegacion, int $adminId, string $ip): array
    {
        if (!$autorizar && trim((string)$motivoNegacion) === '') {
            return $this->fallo('Para negar un reembolso debes indicar el motivo.');
        }

        try {
            $this->db->beginTransaction();

            $reembolso = $this->bloquear($reembolsoId);
            if (!$reembolso) {
                $this->db->rollBack();
                return $this->fallo('El reembolso no existe.');
            }
            if ($reembolso['estado'] !== 'solicitado') {
                $this->db->rollBack();
                return $this->fallo('Este reembolso ya fue decidido (estado: ' . $reembolso['estado'] . ').');
            }
            if ((int)$reembolso['solicitado_por'] === $adminId) {
                $this->db->rollBack();
                return $this->fallo('Doble control: quien solicita el reembolso no puede autorizarlo. Debe decidirlo otro administrador.');
            }

            if ($autorizar) {
                $stmt = $this->db->prepare(
                    "UPDATE reembolsos SET estado = 'autorizado', autorizado_por = :uid, fecha_autorizacion = NOW() WHERE id = :id"
                );
                $stmt->execute([':uid' => $adminId, ':id' => $reembolsoId]);
            } else {
                $stmt = $this->db->prepare(
                    "UPDATE reembolsos SET estado = 'negado', autorizado_por = :uid, negado_motivo = :motivo, fecha_autorizacion = NOW() WHERE id = :id"
                );
                $stmt->execute([':uid' => $adminId, ':motivo' => trim((string)$motivoNegacion), ':id' => $reembolsoId]);
            }

            (new Auditoria())->log($adminId, $autorizar ? 'autorizar_reembolso' : 'negar_reembolso', 'reembolsos', $reembolsoId,
                ['estado' => 'solicitado'],
                ['estado' => $autorizar ? 'autorizado' : 'negado', 'motivo_negacion' => $motivoNegacion],
                $ip, 'Administración');

            $this->db->commit();

            // Avisar al coordinador solicitante
            try {
                $montoFmt = number_format((float)$reembolso['monto'], 0, ',', '.');
                (new NotificationService())->notificar(
                    (int)$reembolso['solicitado_por'],
                    $autorizar ? 'reembolso_autorizado' : 'reembolso_negado',
                    $autorizar ? 'Reembolso autorizado' : 'Reembolso negado',
                    $autorizar
                        ? "El reembolso de \${$montoFmt} ({$reembolso['solicitud_codigo']}) fue autorizado. El administrador realizará la transferencia."
                        : "El reembolso de \${$montoFmt} ({$reembolso['solicitud_codigo']}) fue negado: " . trim((string)$motivoNegacion),
                    'coordinador/reembolsos'
                );
            } catch (\Throwable $e) {
                error_log('Notificación decisión reembolso: ' . $e->getMessage());
            }

            return $this->ok($autorizar ? 'Reembolso autorizado. Ahora ejecuta la transferencia y registra la evidencia.' : 'Reembolso negado. Se notificó a coordinación.');
        } catch (\Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('ReembolsoService::decidir: ' . $e->getMessage());
            return $this->fallo('Error interno al decidir el reembolso.');
        }
    }

    /**
     * Paso 3 — Ejecutar (admin, refunds.execute): registra la evidencia
     * de la transferencia, sella el pago como Reembolsado (25) y revierte
     * en el ledger si había liquidación.
     */
    public function ejecutar(int $reembolsoId, array $archivo, string $referencia, int $adminId, string $ip): array
    {
        $referencia = trim($referencia);
        if ($referencia === '') {
            return $this->fallo('Registra la referencia de la transferencia de devolución.');
        }
        if (empty($archivo['tmp_name']) || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return $this->fallo('Adjunta el comprobante de la transferencia (evidencia obligatoria).');
        }

        $mime = mime_content_type($archivo['tmp_name']) ?: '';
        $permitidos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];
        if (!isset($permitidos[$mime])) {
            return $this->fallo('La evidencia debe ser JPG, PNG o PDF.');
        }
        if ((int)$archivo['size'] > 5 * 1024 * 1024) {
            return $this->fallo('La evidencia no puede superar 5 MB.');
        }

        try {
            $this->db->beginTransaction();

            $reembolso = $this->bloquear($reembolsoId);
            if (!$reembolso) {
                $this->db->rollBack();
                return $this->fallo('El reembolso no existe.');
            }
            if ($reembolso['estado'] !== 'autorizado') {
                $this->db->rollBack();
                return $this->fallo('Solo se ejecutan reembolsos autorizados (estado actual: ' . $reembolso['estado'] . ').');
            }

            // Guardar evidencia fuera del docroot (storage/, git-ignorado)
            $dir = ROOT_PATH . '/storage/reembolsos';
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $nombreFisico = 'reembolso_' . $reembolsoId . '_' . time() . '.' . $permitidos[$mime];
            $destino = $dir . '/' . $nombreFisico;
            $movido = (PHP_SAPI === 'cli') ? copy($archivo['tmp_name'], $destino) : move_uploaded_file($archivo['tmp_name'], $destino);
            if (!$movido) {
                $this->db->rollBack();
                return $this->fallo('No fue posible guardar la evidencia. Intenta de nuevo.');
            }

            $stmt = $this->db->prepare(
                "UPDATE reembolsos
                 SET estado = 'ejecutado', ejecutado_por = :uid, fecha_ejecucion = NOW(),
                     evidencia = :ev, evidencia_nombre = :nombre, evidencia_mime = :mime,
                     referencia_transferencia = :ref
                 WHERE id = :id"
            );
            $stmt->execute([
                ':uid' => $adminId, ':ev' => 'storage/reembolsos/' . $nombreFisico,
                ':nombre' => (string)($archivo['name'] ?? $nombreFisico), ':mime' => $mime,
                ':ref' => $referencia, ':id' => $reembolsoId,
            ]);

            // Pago → Reembolsado (25). Movimiento nuevo, jamás reescritura.
            $stmt = $this->db->prepare(
                "UPDATE pagos SET estado_id = 25, notas_verificacion = CONCAT(COALESCE(notas_verificacion,''), ' | Reembolso #', :rid, ' ejecutado') WHERE id = :pid"
            );
            $stmt->execute([':rid' => $reembolsoId, ':pid' => (int)$reembolso['pago_id']]);

            // Reversa en el ledger si la atención ya había liquidado (06 §3.3)
            $stmt = $this->db->prepare(
                "SELECT l.id FROM liquidaciones l
                 INNER JOIN atenciones a ON l.atencion_id = a.id
                 WHERE a.solicitud_id = :sid ORDER BY l.id DESC LIMIT 1"
            );
            $stmt->execute([':sid' => (int)$reembolso['solicitud_id']]);
            $liquidacionId = (int)$stmt->fetchColumn();
            $reversaLedger = false;
            if ($liquidacionId > 0) {
                (new LedgerModel())->insertMovimiento(
                    $liquidacionId,
                    'DEBITO',
                    (float)$reembolso['monto'],
                    "Reversa por reembolso #{$reembolsoId} de la solicitud {$reembolso['solicitud_codigo']} (ref. {$referencia})"
                );
                $reversaLedger = true;
            }

            (new Auditoria())->log($adminId, 'ejecutar_reembolso', 'reembolsos', $reembolsoId,
                ['estado' => 'autorizado'],
                ['estado' => 'ejecutado', 'referencia' => $referencia, 'monto' => $reembolso['monto'], 'reversa_ledger' => $reversaLedger],
                $ip, 'Administración');

            $this->db->commit();

            $this->notificarEjecucion($reembolso, $referencia);

            return $this->ok('Reembolso ejecutado. El pago quedó como Reembolsado y se notificó al paciente.' . ($reversaLedger ? ' Se registró la reversa en el ledger.' : ''), ['reversa_ledger' => $reversaLedger]);
        } catch (\Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('ReembolsoService::ejecutar: ' . $e->getMessage());
            return $this->fallo('Error interno al ejecutar el reembolso.');
        }
    }

    /**
     * Reembolsos con contexto para las bandejas (coordinador/admin).
     */
    public function listar(?string $estado = null): array
    {
        $sql = "SELECT r.*, p.codigo AS pago_codigo, p.monto AS pago_monto,
                       s.codigo AS solicitud_codigo,
                       CONCAT(u_pac.nombre, ' ', u_pac.apellido) AS paciente,
                       CONCAT(u_sol.nombre, ' ', u_sol.apellido) AS solicitante,
                       CONCAT(u_aut.nombre, ' ', u_aut.apellido) AS autorizador
                FROM reembolsos r
                INNER JOIN pagos p ON r.pago_id = p.id
                INNER JOIN solicitudes s ON r.solicitud_id = s.id
                INNER JOIN pacientes pac ON s.paciente_id = pac.id
                INNER JOIN usuarios u_pac ON pac.usuario_id = u_pac.id
                INNER JOIN usuarios u_sol ON r.solicitado_por = u_sol.id
                LEFT JOIN usuarios u_aut ON r.autorizado_por = u_aut.id";
        $params = [];
        if ($estado !== null) {
            $sql .= " WHERE r.estado = :estado";
            $params[':estado'] = $estado;
        }
        $sql .= " ORDER BY FIELD(r.estado, 'solicitado', 'autorizado', 'ejecutado', 'negado'), r.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Casos reembolsables para el formulario del coordinador: solicitudes
     * canceladas o no-show con pago verificado y sin reembolso vivo.
     */
    public function casosReembolsables(): array
    {
        $stmt = $this->db->query(
            "SELECT s.id, s.codigo, s.fecha_solicitud, te.nombre AS estado,
                    p.id AS pago_id, p.codigo AS pago_codigo, p.monto,
                    CONCAT(u.nombre, ' ', u.apellido) AS paciente
             FROM solicitudes s
             INNER JOIN tabla_estados te ON s.estado_id = te.id
             INNER JOIN pacientes pac ON s.paciente_id = pac.id
             INNER JOIN usuarios u ON pac.usuario_id = u.id
             INNER JOIN pagos p ON p.solicitud_id = s.id AND p.estado_id = 11
                 AND p.id = (SELECT MAX(p2.id) FROM pagos p2 WHERE p2.solicitud_id = s.id)
             WHERE s.estado_id IN (9, 24, 26)
               AND NOT EXISTS (
                   SELECT 1 FROM reembolsos r
                   WHERE r.pago_id = p.id AND r.estado IN ('solicitado','autorizado','ejecutado')
               )
             ORDER BY s.id DESC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function porId(int $reembolsoId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM reembolsos WHERE id = :id");
        $stmt->execute([':id' => $reembolsoId]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    /**
     * Reembolso de una solicitud (para el detalle del paciente).
     */
    public function deSolicitud(int $solicitudId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT estado, monto, origen, fecha_solicitud, fecha_ejecucion, referencia_transferencia
             FROM reembolsos WHERE solicitud_id = :sid AND estado <> 'negado'
             ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute([':sid' => $solicitudId]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    // ── internos ────────────────────────────────────────────

    private function bloquear(int $reembolsoId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT r.*, s.codigo AS solicitud_codigo
             FROM reembolsos r INNER JOIN solicitudes s ON r.solicitud_id = s.id
             WHERE r.id = :id FOR UPDATE"
        );
        $stmt->execute([':id' => $reembolsoId]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    private function notificarEjecucion(array $reembolso, string $referencia): void
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT u.id, u.email, u.nombre FROM solicitudes s
                 INNER JOIN pacientes pac ON s.paciente_id = pac.id
                 INNER JOIN usuarios u ON pac.usuario_id = u.id
                 WHERE s.id = :sid LIMIT 1"
            );
            $stmt->execute([':sid' => (int)$reembolso['solicitud_id']]);
            $dest = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$dest) {
                return;
            }

            $montoFmt = number_format((float)$reembolso['monto'], 0, ',', '.');

            (new NotificationService())->notificar(
                (int)$dest['id'],
                'reembolso_ejecutado',
                'Devolución realizada',
                "Te devolvimos \${$montoFmt} de la solicitud {$reembolso['solicitud_codigo']}. Referencia: {$referencia}. Puede tardar hasta 2 días hábiles en reflejarse.",
                'paciente/solicitudes/detalle?id=' . (int)$reembolso['solicitud_id']
            );

            if (!empty($dest['email'])
                && (new NotificacionPreferenciaService())->emailPermitido((int)$dest['id'], 'reembolso_ejecutado')) {
                (new MailService())->enviarPlantilla('reembolso_ejecutado', $dest['email'], [
                    'nombre'     => $dest['nombre'],
                    'monto'      => $montoFmt,
                    'codigo'     => $reembolso['solicitud_codigo'],
                    'referencia' => $referencia,
                ], (int)$dest['id']);
            }
        } catch (\Throwable $e) {
            error_log('Notificación reembolso ejecutado: ' . $e->getMessage());
        }
    }

    private function nombreEstado(int $estadoId): string
    {
        $stmt = $this->db->prepare("SELECT nombre FROM tabla_estados WHERE id = :id");
        $stmt->execute([':id' => $estadoId]);
        return (string)($stmt->fetchColumn() ?: $estadoId);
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
