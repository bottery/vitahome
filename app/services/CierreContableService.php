<?php

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — Cierres contables mensuales (F-4, 06 §4.1)
 * ============================================================
 * Reglas:
 *   - Solo se cierran meses YA TERMINADOS (nunca el mes corriente).
 *   - El cierre CONGELA el período: el resumen queda sellado con
 *     firma SHA-256 y los servicios que reescriben hechos con fecha
 *     dentro del período (reversa/anulación de pagos) consultan
 *     periodoCerrado() y se bloquean.
 *   - Los movimientos NUEVOS (reembolsos, notas, dispersiones) no
 *     se bloquean: nacen con fecha actual — la historia no se
 *     reescribe, se corrige hacia adelante.
 *   - Reapertura: SOLO Superadmin (closings.reopen), con motivo,
 *     auditada y excepcional.
 */
class CierreContableService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * ¿La fecha cae en un período con cierre vigente?
     * Compuerta que consultan los servicios financieros.
     */
    public function periodoCerrado(string $fecha): bool
    {
        $periodo = substr($fecha, 0, 7);
        if (!preg_match('/^\d{4}-\d{2}$/', $periodo)) {
            return false;
        }
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM cierres_contables WHERE periodo = :p AND estado = 'cerrado'"
        );
        $stmt->execute([':p' => $periodo]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Resumen financiero de un período (lo que se congela al cerrar).
     */
    public function resumenPeriodo(string $periodo): array
    {
        $ini = $periodo . '-01';
        $fin = date('Y-m-t', strtotime($ini));

        $ingresos = $this->db->prepare(
            "SELECT COUNT(*) AS pagos, COALESCE(SUM(monto - descuento), 0) AS total
             FROM pagos WHERE estado_id IN (11, 25) AND DATE(fecha_verificacion) BETWEEN :ini AND :fin"
        );
        $ingresos->execute([':ini' => $ini, ':fin' => $fin]);
        $ing = $ingresos->fetch(PDO::FETCH_ASSOC);

        $liq = $this->db->prepare(
            "SELECT COUNT(*) AS n, COALESCE(SUM(comision_plataforma), 0) AS comisiones,
                    COALESCE(SUM(monto_profesional), 0) AS honorarios
             FROM liquidaciones WHERE estado <> 'anulada' AND DATE(fecha_creacion) BETWEEN :ini AND :fin"
        );
        $liq->execute([':ini' => $ini, ':fin' => $fin]);
        $l = $liq->fetch(PDO::FETCH_ASSOC);

        $reemb = $this->db->prepare(
            "SELECT COUNT(*) AS n, COALESCE(SUM(monto), 0) AS total
             FROM reembolsos WHERE estado = 'ejecutado' AND DATE(fecha_ejecucion) BETWEEN :ini AND :fin"
        );
        $reemb->execute([':ini' => $ini, ':fin' => $fin]);
        $r = $reemb->fetch(PDO::FETCH_ASSOC);

        // Saldo por pagar al corte: liquidaciones aún pendientes creadas hasta el fin del período
        $saldo = $this->db->prepare(
            "SELECT COALESCE(SUM(monto_profesional), 0) FROM liquidaciones
             WHERE estado = 'pendiente' AND DATE(fecha_creacion) <= :fin"
        );
        $saldo->execute([':fin' => $fin]);

        return [
            'periodo'               => $periodo,
            'ingresos_pagos'        => (int)$ing['pagos'],
            'ingresos_total'        => (float)$ing['total'],
            'liquidaciones'         => (int)$l['n'],
            'comisiones'            => (float)$l['comisiones'],
            'honorarios'            => (float)$l['honorarios'],
            'reembolsos'            => (int)$r['n'],
            'reembolsos_total'      => (float)$r['total'],
            'saldo_por_pagar_corte' => (float)$saldo->fetchColumn(),
        ];
    }

    /**
     * Cierra un período (Contabilidad, closings.manage).
     */
    public function cerrar(string $periodo, int $actorId): array
    {
        if (!preg_match('/^\d{4}-\d{2}$/', $periodo)) {
            return $this->fallo('El período debe tener formato AAAA-MM.');
        }
        if ($periodo >= date('Y-m')) {
            return $this->fallo('Solo se cierran meses ya terminados — el mes en curso sigue vivo.');
        }
        $stmt = $this->db->prepare("SELECT id, estado FROM cierres_contables WHERE periodo = :p");
        $stmt->execute([':p' => $periodo]);
        $existente = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($existente && $existente['estado'] === 'cerrado') {
            return $this->fallo("El período {$periodo} ya está cerrado.");
        }

        $resumen = $this->resumenPeriodo($periodo);
        $momento = date('Y-m-d H:i:s');
        $json = json_encode($resumen, JSON_UNESCAPED_UNICODE);
        $firma = hash('sha256', implode('|', [$periodo, $json, $actorId, $momento]));

        try {
            if ($existente) {
                // Re-cierre tras una reapertura excepcional: nuevo resumen y nueva firma
                $this->db->prepare(
                    "UPDATE cierres_contables
                     SET estado = 'cerrado', resumen_json = :json, firma_hash = :firma,
                         cerrado_por = :uid, fecha_cierre = :momento
                     WHERE id = :id"
                )->execute([':json' => $json, ':firma' => $firma, ':uid' => $actorId, ':momento' => $momento, ':id' => (int)$existente['id']]);
                $cierreId = (int)$existente['id'];
            } else {
                $this->db->prepare(
                    "INSERT INTO cierres_contables (periodo, resumen_json, firma_hash, cerrado_por, fecha_cierre)
                     VALUES (:p, :json, :firma, :uid, :momento)"
                )->execute([':p' => $periodo, ':json' => $json, ':firma' => $firma, ':uid' => $actorId, ':momento' => $momento]);
                $cierreId = (int)$this->db->lastInsertId();
            }

            (new Auditoria())->log($actorId, 'cerrar_periodo', 'cierres_contables', $cierreId, null,
                ['periodo' => $periodo, 'firma' => $firma] + $resumen,
                $_SERVER['REMOTE_ADDR'] ?? null, null);
        } catch (\Exception $e) {
            error_log('CierreContableService::cerrar: ' . $e->getMessage());
            return $this->fallo('Error interno al cerrar el período.');
        }

        return $this->ok("Período {$periodo} cerrado y sellado. Ingresos: $" . number_format($resumen['ingresos_total'], 0, ',', '.') . '.',
            ['cierre_id' => $cierreId, 'firma' => $firma, 'resumen' => $resumen]);
    }

    /**
     * Reapertura EXCEPCIONAL: exige el permiso crítico closings.reopen
     * (solo Superadmin) — validado también aquí porque es la última línea.
     */
    public function reabrir(int $cierreId, string $motivo, int $actorId): array
    {
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 10) {
            return $this->fallo('La reapertura exige un motivo detallado (mínimo 10 caracteres).');
        }
        if (!(new AuthorizationService())->can($actorId, 'closings.reopen')) {
            return $this->fallo('La reapertura de un período cerrado es exclusiva del superadministrador.');
        }

        $stmt = $this->db->prepare("SELECT * FROM cierres_contables WHERE id = :id");
        $stmt->execute([':id' => $cierreId]);
        $cierre = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$cierre) {
            return $this->fallo('El cierre no existe.');
        }
        if ($cierre['estado'] !== 'cerrado') {
            return $this->fallo('Este período ya está reabierto.');
        }

        $this->db->prepare(
            "UPDATE cierres_contables
             SET estado = 'reabierto', reabierto_por = :uid, reapertura_motivo = :m, fecha_reapertura = NOW()
             WHERE id = :id AND estado = 'cerrado'"
        )->execute([':uid' => $actorId, ':m' => $motivo, ':id' => $cierreId]);

        (new Auditoria())->log($actorId, 'reabrir_periodo', 'cierres_contables', $cierreId,
            ['estado' => 'cerrado'], ['estado' => 'reabierto', 'motivo' => $motivo],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        return $this->ok("Período {$cierre['periodo']} reabierto de forma excepcional. Ciérralo de nuevo al terminar el ajuste.");
    }

    /**
     * Cierres para la vista (recientes primero, resumen decodificado).
     */
    public function listar(int $limit = 24): array
    {
        $limit = max(1, min(60, $limit));
        $stmt = $this->db->query(
            "SELECT c.*, CONCAT(u.nombre, ' ', u.apellido) AS cerrado_por_nombre
             FROM cierres_contables c
             INNER JOIN usuarios u ON c.cerrado_por = u.id
             ORDER BY c.periodo DESC LIMIT {$limit}"
        );
        $cierres = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cierres as &$c) {
            $c['resumen'] = json_decode((string)$c['resumen_json'], true) ?: [];
        }
        unset($c);
        return $cierres;
    }

    // ── internos ────────────────────────────────────────────

    private function ok(string $mensaje, ?array $data = null): array
    {
        return ['success' => true, 'message' => $mensaje, 'data' => $data, 'errors' => null];
    }

    private function fallo(string $mensaje): array
    {
        return ['success' => false, 'message' => $mensaje, 'data' => null, 'errors' => null];
    }
}
