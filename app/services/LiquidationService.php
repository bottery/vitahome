<?php

namespace App\Services;

use App\Models\LiquidacionModel;
use App\Models\LedgerModel;
use Core\Database;
use PDOException;
use Exception;

class LiquidationService
{
    private LiquidacionModel $liquidacionModel;
    private LedgerModel $ledgerModel;

    public function __construct()
    {
        $this->liquidacionModel = new LiquidacionModel();
        $this->ledgerModel = new LedgerModel();
    }

    /**
     * Genera la liquidación financiera de una atención médica.
     * Implementa Idempotencia, Financial Snapshot y Máquina de Estados.
     */
    public function generarLiquidacion(int $atencionId, int $profesionalId, float $tarifaPublica, float $honorarioProfesional, float $margenVitahome): void
    {
        $db = Database::getInstance();
        
        try {
            $isNested = $db->inTransaction();
            if (!$isNested) {
                $db->beginTransaction();
            }

            // 2. Insertar Liquidación (Estado inicial FSM: 'pendiente')
            //    monto_total = tarifa pública; monto_profesional = honorario; comisión = margen VitaHome
            $liquidacionId = $this->liquidacionModel->insertLiquidacion(
                $atencionId,
                $profesionalId,
                $tarifaPublica,
                $honorarioProfesional,
                $margenVitahome
            );

            // 3. Registrar Ledger (Append-only)
            $this->ledgerModel->insertMovimiento(
                $liquidacionId,
                'CREDITO',
                $honorarioProfesional,
                "Honorarios por atención médica ID $atencionId"
            );

            if (!$isNested) {
                $db->commit();
            }
            
            error_log("BIFM-01: Liquidación generada exitosamente para la Atención $atencionId (Liq ID: $liquidacionId)");

        } catch (PDOException $e) {
            // 1062 o 23000 denotan violación del constraint UNIQUE(atencion_id)
            if (in_array($e->getCode(), [23000, 1062, '23000'])) {
                error_log("BIFM Idempotencia: Intento de doble liquidación absorbido para Atención ID $atencionId.");
                return;
            }
            
            if (!$isNested && $db->inTransaction()) {
                $db->rollBack();
            }
            error_log("BIFM PDOException: " . $e->getMessage());
            throw $e;
        } catch (Exception $e) {
            if (isset($isNested) && !$isNested && $db->inTransaction()) {
                $db->rollBack();
            }
            error_log("BIFM Exception: " . $e->getMessage());
            throw $e;
        }
    }
}
