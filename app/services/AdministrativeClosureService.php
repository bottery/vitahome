<?php

namespace App\Services;

use Core\Database;
use App\Models\Solicitud;
use PDO;
use Exception;

/**
 * Motor de Cierre Administrativo (ACE)
 *
 * Evala las compuertas (Gates) para permitir que un expediente
 * pase a estado de "Cierre Administrativo", lo que indica que 
 * los ciclos Clínico (MCAI), Financiero (BIFM) y Calidad (CQTP)
 * han concluido exitosamente.
 */
class AdministrativeClosureService
{
    private PDO $db;
    private Solicitud $solicitudModel;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->solicitudModel = new Solicitud();
    }

    /**
     * Evalúa si una solicitud cumple todos los criterios para el Cierre Administrativo.
     * HOTFIX R3.1-001: Gates evaluados DENTRO de la transacción para eliminar TOCTOU.
     * Es idempotente y transaccional.
     *
     * @return bool true si se cerró, false si no cumplió Gates o ya estaba cerrada
     */
    public function evaluateClosure(int $solicitudId): bool
    {
        try {
            // 1. BEGIN
            $this->solicitudModel->beginTransaction();

            // 2. SELECT solicitud FOR UPDATE — serializa evaluaciones concurrentes
            $sqlLock = "SELECT estado_id FROM solicitudes WHERE id = :id FOR UPDATE";
            $stmtLock = $this->db->prepare($sqlLock);
            $stmtLock->execute([':id' => $solicitudId]);
            $solicitudRow = $stmtLock->fetch(PDO::FETCH_ASSOC);

            if (!$solicitudRow) {
                $this->solicitudModel->rollBack();
                return false;
            }

            $estadoActual = (int)$solicitudRow['estado_id'];

            // Idempotencia: ya cerrada administrativamente
            if ($estadoActual === \App\Helpers\BusinessConstants::SOLICITUD_CERRADA) {
                $this->solicitudModel->rollBack();
                return false;
            }

            // 3. Evaluar Gates DENTRO de la transacción (bajo el candado)

            // Obtener atención vinculada
            $sqlAtencion = "SELECT id as atencion_id, estado_id as atencion_estado 
                            FROM atenciones 
                            WHERE solicitud_id = :sid 
                            ORDER BY id DESC LIMIT 1";
            $stmtA = $this->db->prepare($sqlAtencion);
            $stmtA->execute([':sid' => $solicitudId]);
            $atencion = $stmtA->fetch(PDO::FETCH_ASSOC);

            if (!$atencion) {
                $this->solicitudModel->rollBack();
                return false;
            }

            $atencionId = (int)$atencion['atencion_id'];

            // GATE 1: HISTORIA CLÍNICA (Debe estar cerrada, estado 14)
            if ((int)$atencion['atencion_estado'] !== 14) {
                $this->solicitudModel->rollBack();
                return false;
            }

            // GATE 2: LIQUIDACIÓN BIFM (Debe existir liquidación para esta atención)
            $sqlLiq = "SELECT id FROM liquidaciones WHERE atencion_id = :aid LIMIT 1";
            $stmtL = $this->db->prepare($sqlLiq);
            $stmtL->execute([':aid' => $atencionId]);
            if (!$stmtL->fetch()) {
                $this->solicitudModel->rollBack();
                return false;
            }

            // GATE 3: ENCUESTAS CQTP (Deben estar generadas)
            $sqlSur = "SELECT COUNT(*) FROM encuestas WHERE atencion_id = :aid";
            $stmtS = $this->db->prepare($sqlSur);
            $stmtS->execute([':aid' => $atencionId]);
            $encuestas = (int)$stmtS->fetchColumn();

            if ($encuestas === 0) {
                $this->solicitudModel->rollBack();
                return false;
            }

            // 4. Todos los Gates superados bajo el candado. Cerrar expediente.
            $nuevoEstadoId = \App\Helpers\BusinessConstants::SOLICITUD_CERRADA;
            $this->solicitudModel->updateEstado($solicitudId, $nuevoEstadoId);

            $sqlAdmin = "UPDATE solicitudes SET estado_administrativo = 'CERRADO' WHERE id = :id";
            $stmtAdmin = $this->db->prepare($sqlAdmin);
            $stmtAdmin->execute([':id' => $solicitudId]);

            // Log de Estado
            $this->solicitudModel->logEstado([
                'solicitud_id'       => $solicitudId,
                'estado_anterior_id' => $estadoActual,
                'estado_nuevo_id'    => $nuevoEstadoId,
                'cambiado_por'       => 0, // 0 = Sistema (ACE)
                'motivo'             => 'Cierre Administrativo Automático (ACE)',
                'comentario_interno' => 'Gates de Historia Clínica, Liquidación y Encuestas validados.',
                'ip'                 => '127.0.0.1'
            ]);

            // Auditoría ACE
            $this->solicitudModel->logAuditoria(0, 'cierre_administrativo', 'solicitudes', $solicitudId, [
                'solicitud_id' => $solicitudId,
                'atencion_id'  => $atencionId,
                'gates'        => ['clinico' => 'ok', 'financiero' => 'ok', 'calidad' => 'ok']
            ]);

            // COMMIT
            $this->solicitudModel->commit();

            // 5. Emitir AdministrativeClosed SOLO después del COMMIT
            \Core\EventBus::dispatch('AdministrativeClosed', [
                'solicitud_id' => $solicitudId,
                'atencion_id'  => $atencionId
            ]);

            return true;

        } catch (Exception $e) {
            if ($this->solicitudModel) {
                try { $this->solicitudModel->rollBack(); } catch (Exception $e2) {}
            }
            error_log("ACE Error (solicitud_id: $solicitudId): " . $e->getMessage());
            return false;
        }
    }
}

