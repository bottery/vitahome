<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;
use PDO;
use App\Models\Auditoria;
use App\Services\NotificationService;

/**
 * VitaHome MVP 1.0 — Finanzas del Administrador
 *
 * Consolida la información financiera de la plataforma:
 *   - Recaudo (pagos de pacientes)
 *   - Liquidaciones (obligaciones con profesionales)
 *   - Margen VitaHome
 *   - Dispersión de honorarios (marcar liquidaciones como pagadas)
 */
class AdminFinanzasService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * KPIs globales de dinero.
     */
    public function getResumen(): array
    {
        // Recaudo de pacientes
        $pagos = $this->db->query(
            "SELECT
                COALESCE(SUM(CASE WHEN estado_id = 11 THEN monto END), 0) AS recaudado,
                COALESCE(SUM(CASE WHEN estado_id = 10 THEN monto END), 0) AS por_cobrar,
                SUM(estado_id = 11) AS pagos_verificados,
                SUM(estado_id = 10) AS pagos_pendientes
             FROM pagos"
        )->fetch(PDO::FETCH_ASSOC);

        // Obligaciones con profesionales + margen
        $liq = $this->db->query(
            "SELECT
                COALESCE(SUM(monto_total), 0) AS facturado,
                COALESCE(SUM(comision_plataforma), 0) AS margen_vitahome,
                COALESCE(SUM(CASE WHEN estado = 'pendiente' THEN monto_profesional END), 0) AS honorarios_por_pagar,
                COALESCE(SUM(CASE WHEN estado = 'pagada' THEN monto_profesional END), 0) AS honorarios_pagados,
                COUNT(*) AS total_liquidaciones
             FROM liquidaciones"
        )->fetch(PDO::FETCH_ASSOC);

        return [
            'recaudado'            => (float)$pagos['recaudado'],
            'por_cobrar'           => (float)$pagos['por_cobrar'],
            'pagos_verificados'    => (int)$pagos['pagos_verificados'],
            'pagos_pendientes'     => (int)$pagos['pagos_pendientes'],
            'facturado'            => (float)$liq['facturado'],
            'margen_vitahome'      => (float)$liq['margen_vitahome'],
            'honorarios_por_pagar' => (float)$liq['honorarios_por_pagar'],
            'honorarios_pagados'   => (float)$liq['honorarios_pagados'],
            'total_liquidaciones'  => (int)$liq['total_liquidaciones'],
        ];
    }

    /**
     * Detalle financiero por solicitud (tabla del panel).
     */
    public function getFinanzasPorSolicitud(int $page = 1, int $perPage = 25): array
    {
        $page    = max(1, $page);
        $perPage = max(5, min(100, $perPage));
        $offset  = ($page - 1) * $perPage;

        $total = (int)$this->db->query("SELECT COUNT(*) FROM solicitudes")->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT
                s.id, s.codigo, s.fecha_solicitud, s.tarifa,
                s.honorario_profesional, s.margen_vitahome,
                te.nombre AS estado_solicitud,
                CONCAT(u_pac.nombre, ' ', u_pac.apellido) AS paciente,
                CONCAT(u_pro.nombre, ' ', u_pro.apellido) AS profesional,
                (SELECT te2.nombre FROM pagos p
                    INNER JOIN tabla_estados te2 ON p.estado_id = te2.id
                    WHERE p.solicitud_id = s.id ORDER BY p.id DESC LIMIT 1) AS estado_pago,
                (SELECT COALESCE(SUM(p.monto), 0) FROM pagos p
                    WHERE p.solicitud_id = s.id AND p.estado_id = 11) AS pagado,
                l.id AS liquidacion_id,
                l.estado AS estado_liquidacion,
                l.monto_profesional AS liq_honorario,
                l.comision_plataforma AS liq_margen,
                l.transaccion_referencia AS liq_referencia,
                l.fecha_pago AS liq_fecha_pago
             FROM solicitudes s
             INNER JOIN tabla_estados te ON s.estado_id = te.id
             INNER JOIN pacientes pac ON s.paciente_id = pac.id
             INNER JOIN usuarios u_pac ON pac.usuario_id = u_pac.id
             LEFT JOIN profesionales pro ON s.profesional_id = pro.id
             LEFT JOIN usuarios u_pro ON pro.usuario_id = u_pro.id
             LEFT JOIN atenciones a ON a.solicitud_id = s.id
             LEFT JOIN liquidaciones l ON l.atencion_id = a.id
             GROUP BY s.id
             ORDER BY s.id DESC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute();

        return [
            'rows'     => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total'    => $total,
            'page'     => $page,
            'per_page' => $perPage,
            'pages'    => (int)ceil($total / $perPage),
        ];
    }

    /**
     * Información financiera de UNA solicitud (para el detalle admin).
     */
    public function getFinanzasDeSolicitud(int $solicitudId): array
    {
        $stmtP = $this->db->prepare(
            "SELECT p.id, p.monto, p.referencia_pago, p.fecha_verificacion, p.notas_verificacion,
                    te.nombre AS estado,
                    mp.nombre AS metodo,
                    CONCAT(u.nombre, ' ', u.apellido) AS verificado_por_nombre
             FROM pagos p
             INNER JOIN tabla_estados te ON p.estado_id = te.id
             LEFT JOIN metodos_pago mp ON p.metodo_pago_id = mp.id
             LEFT JOIN usuarios u ON p.verificado_por = u.id
             WHERE p.solicitud_id = :sid
             ORDER BY p.id DESC"
        );
        $stmtP->execute([':sid' => $solicitudId]);

        $stmtL = $this->db->prepare(
            "SELECT l.*
             FROM liquidaciones l
             INNER JOIN atenciones a ON l.atencion_id = a.id
             WHERE a.solicitud_id = :sid
             ORDER BY l.id DESC
             LIMIT 1"
        );
        $stmtL->execute([':sid' => $solicitudId]);
        $liquidacion = $stmtL->fetch(PDO::FETCH_ASSOC);

        return [
            'pagos'       => $stmtP->fetchAll(PDO::FETCH_ASSOC),
            'liquidacion' => $liquidacion ?: null,
        ];
    }

    /**
     * Dispersión de honorarios: marca una liquidación pendiente como pagada
     * registrando la referencia de la transferencia al profesional.
     *
     * @throws \RuntimeException
     */
    public function marcarLiquidacionPagada(int $liquidacionId, int $adminId, string $referencia, ?string $ip): array
    {
        $referencia = trim($referencia);
        if ($referencia === '') {
            throw new \RuntimeException('Debes registrar la referencia de la transferencia al profesional.', 422);
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT * FROM liquidaciones WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $liquidacionId]);
            $liq = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$liq) {
                throw new \RuntimeException('La liquidación no existe.', 404);
            }
            if ($liq['estado'] !== 'pendiente') {
                throw new \RuntimeException('Solo se pueden pagar liquidaciones en estado pendiente (actual: ' . $liq['estado'] . ').', 409);
            }

            $stmt = $this->db->prepare(
                "UPDATE liquidaciones
                 SET estado = 'pagada',
                     metodo_pago = 'transferencia_bancaria',
                     transaccion_referencia = :ref,
                     fecha_pago = NOW(),
                     fecha_estado_cambio = NOW()
                 WHERE id = :id"
            );
            $stmt->execute([':ref' => $referencia, ':id' => $liquidacionId]);

            (new Auditoria())->log(
                $adminId,
                'pagar_liquidacion',
                'liquidaciones',
                $liquidacionId,
                ['estado' => 'pendiente'],
                ['estado' => 'pagada', 'referencia' => $referencia, 'monto' => $liq['monto_profesional']],
                $ip,
                'Sistema Admin'
            );

            $this->db->commit();

            // Notificar al profesional que sus honorarios fueron dispersados
            try {
                $stmt = $this->db->prepare(
                    "SELECT u.id FROM profesionales p
                     INNER JOIN usuarios u ON p.usuario_id = u.id
                     WHERE p.id = :pid LIMIT 1"
                );
                $stmt->execute([':pid' => (int)$liq['profesional_id']]);
                $usuarioId = (int)$stmt->fetchColumn();
                if ($usuarioId > 0) {
                    $monto = number_format((float)$liq['monto_profesional'], 0, ',', '.');
                    (new NotificationService())->notificar(
                        $usuarioId,
                        'liquidacion_pagada',
                        'Honorarios pagados ✅',
                        "Te transferimos \${$monto} por la liquidación #{$liquidacionId}. Referencia: {$referencia}.",
                        null
                    );
                }
            } catch (\Throwable $e) {
                error_log('Notificación liquidación pagada: ' . $e->getMessage());
            }

            return $liq;
        } catch (\Exception $e) {
            $this->db->rollBack();
            if ((int)$e->getCode() >= 400) {
                throw $e;
            }
            throw new \RuntimeException('Error al registrar el pago de la liquidación: ' . $e->getMessage(), 500);
        }
    }
}
