<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;
use PDO;

/**
 * VitaHome — Compuerta de Aptitud del Profesional (Dominio 03 §5, Fase PR-3)
 * ============================================================
 * Regla dura: ningún profesional es elegible para asignación si no
 * tiene licencia vigente APROBADA (tarjeta profesional o RETHUS) y
 * estado contractual Activo.
 *
 * Gobernada por el flag `professionals.aptitude_gate` (permite
 * desactivar la compuerta durante regularizaciones masivas — nunca
 * salta el RBAC, solo la exigencia documental).
 */
class AptitudService
{
    public const TIPOS_LICENCIA = ['tarjeta_profesional', 'rethus'];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * ¿La compuerta está activa?
     */
    public function gateActiva(): bool
    {
        return (new FeatureFlagService())->isEnabled('professionals.aptitude_gate');
    }

    /**
     * Evalúa la aptitud de un profesional.
     *
     * @return array{apto: bool, razones: array<int, string>}
     */
    public function evaluar(int $profesionalId): array
    {
        $razones = [];

        $stmt = $this->db->prepare(
            "SELECT estado_contractual FROM profesionales WHERE id = :id"
        );
        $stmt->execute([':id' => $profesionalId]);
        $estado = $stmt->fetchColumn();

        if ($estado === false) {
            return ['apto' => false, 'razones' => ['El profesional no existe.']];
        }
        if ($estado !== 'activo') {
            $razones[] = "Estado contractual: {$estado}.";
        }

        if ($this->gateActiva() && !$this->tieneLicenciaVigente($profesionalId)) {
            $razones[] = 'Sin licencia vigente aprobada (tarjeta profesional o RETHUS).';
        }

        return ['apto' => empty($razones), 'razones' => $razones];
    }

    public function tieneLicenciaVigente(int $profesionalId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM documentos_profesional
             WHERE profesional_id = :pid
               AND estado = 'aprobado'
               AND tipo_documento IN ('tarjeta_profesional', 'rethus')
               AND (fecha_vencimiento IS NULL OR fecha_vencimiento >= CURDATE())"
        );
        $stmt->execute([':pid' => $profesionalId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Fragmento SQL de la compuerta para filtros de matching (MCAI).
     * Devuelve '' si la compuerta está apagada.
     */
    public function sqlFiltroAptitud(string $aliasProfesional = 'p'): string
    {
        $filtro = " AND {$aliasProfesional}.estado_contractual = 'activo'";
        if ($this->gateActiva()) {
            $filtro .= " AND EXISTS (
                SELECT 1 FROM documentos_profesional dp
                WHERE dp.profesional_id = {$aliasProfesional}.id
                  AND dp.estado = 'aprobado'
                  AND dp.tipo_documento IN ('tarjeta_profesional','rethus')
                  AND (dp.fecha_vencimiento IS NULL OR dp.fecha_vencimiento >= CURDATE())
            )";
        }
        return $filtro;
    }

    /**
     * Suspensión automática por documentación (radar de vencimientos).
     */
    public function suspenderPorDocumentacion(int $profesionalId, string $motivo): void
    {
        $this->db->prepare(
            "UPDATE profesionales
             SET estado_contractual = 'suspendido', suspension_motivo = :motivo
             WHERE id = :id AND estado_contractual = 'activo'"
        )->execute([':motivo' => mb_substr($motivo, 0, 255), ':id' => $profesionalId]);
    }

    /**
     * Reactivación automática: si estaba suspendido por documentación y
     * ya vuelve a ser apto documentalmente, regresa a Activo.
     */
    public function reactivarSiCorresponde(int $profesionalId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT estado_contractual, suspension_motivo FROM profesionales WHERE id = :id"
        );
        $stmt->execute([':id' => $profesionalId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || $row['estado_contractual'] !== 'suspendido') {
            return false;
        }
        // Solo revierte suspensiones de origen documental (automáticas)
        if (strpos((string)$row['suspension_motivo'], '[documentacion]') !== 0) {
            return false;
        }
        if (!$this->tieneLicenciaVigente($profesionalId)) {
            return false;
        }

        $this->db->prepare(
            "UPDATE profesionales SET estado_contractual = 'activo', suspension_motivo = NULL WHERE id = :id"
        )->execute([':id' => $profesionalId]);
        return true;
    }
}
