<?php

namespace App\Services;

use App\Helpers\BusinessConstants;
use App\Models\Pago;
use App\Models\Solicitud;
use Core\EventBus;
use Exception;

/**
 * Procesamiento del pago in-app (MVP: pasarela simulada).
 *
 * Transiciones:
 *   pagos:       Pendiente (10)      -> Verificado (11)
 *   solicitudes: Pago Pendiente (4)  -> Pendiente de Asignación (1)
 */
class CheckoutService
{
    private Pago $pagoModel;
    private Solicitud $solicitudModel;

    public function __construct()
    {
        $this->pagoModel = new Pago();
        $this->solicitudModel = new Solicitud();
    }

    /**
     * Obtiene el resumen económico validando la pertenencia al paciente.
     */
    public function getResumen(int $pagoId, int $usuarioId): ?array
    {
        return $this->pagoModel->getResumenCheckout($pagoId, $usuarioId);
    }

    /**
     * Procesa el pago in-app simulado. Idempotente.
     */
    public function procesarPagoInApp(int $pagoId, int $usuarioId, string $ip = '127.0.0.1'): array
    {
        $pagoInfo = $this->pagoModel->getResumenCheckout($pagoId, $usuarioId);

        if (!$pagoInfo) {
            return ['success' => false, 'message' => 'No se encontró la intención de pago.', 'data' => null, 'errors' => ['code' => 'NOT_FOUND']];
        }

        $solicitudId = (int)$pagoInfo['solicitud_id'];

        // Idempotencia: solo se procesa un pago Pendiente sobre una solicitud en Pago Pendiente
        if ((int)$pagoInfo['estado_id'] !== BusinessConstants::PAGO_PENDIENTE
            || (int)$pagoInfo['solicitud_estado_id'] !== BusinessConstants::SOLICITUD_PAGO_PENDIENTE) {
            return [
                'success' => false,
                'message' => 'Este pago ya fue procesado anteriormente.',
                'data'    => ['solicitud_id' => $solicitudId],
                'errors'  => ['code' => 'ALREADY_PROCESSED']
            ];
        }

        try {
            $this->solicitudModel->beginTransaction();

            // 1. Pago: Pendiente (10) -> Verificado (11). verificado_por NULL = pago in-app automático.
            $this->pagoModel->updateEstado($solicitudId, BusinessConstants::PAGO_VERIFICADO, 'Pago in-app (pasarela simulada)', null);

            // 2. Solicitud: Pago Pendiente (4) -> Pendiente de Asignación (1)
            $this->solicitudModel->updateEstado($solicitudId, BusinessConstants::SOLICITUD_PENDIENTE);

            $this->solicitudModel->logEstado([
                'solicitud_id'       => $solicitudId,
                'estado_anterior_id' => BusinessConstants::SOLICITUD_PAGO_PENDIENTE,
                'estado_nuevo_id'    => BusinessConstants::SOLICITUD_PENDIENTE,
                'cambiado_por'       => $usuarioId,
                'motivo'             => 'Pago procesado in-app. Solicitud transferida a asignación.',
                'comentario_interno' => null,
                'ip'                 => $ip
            ]);

            $this->solicitudModel->logAuditoria($usuarioId, 'pago_checkout', 'pagos', $pagoId, [
                'pago_id'      => $pagoId,
                'solicitud_id' => $solicitudId,
                'monto'        => $pagoInfo['monto'],
                'estado_nuevo' => BusinessConstants::PAGO_VERIFICADO
            ]);

            $this->solicitudModel->commit();
        } catch (Exception $e) {
            $this->solicitudModel->rollBack();
            error_log('Checkout error (pago_id ' . $pagoId . '): ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error al procesar el pago. Intente nuevamente.', 'data' => null, 'errors' => ['code' => 'TX_ERROR']];
        }

        // Evento fuera de la transacción
        EventBus::dispatch('PaymentCompleted', [
            'pago_id'      => $pagoId,
            'solicitud_id' => $solicitudId,
            'monto'        => (float)$pagoInfo['monto']
        ]);

        return [
            'success' => true,
            'message' => 'Pago procesado exitosamente.',
            'data'    => ['solicitud_id' => $solicitudId, 'pago_id' => $pagoId],
            'errors'  => null
        ];
    }
}
