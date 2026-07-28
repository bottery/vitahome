<?php

namespace App\Services;

use App\Helpers\BusinessConstants;
use App\Models\Pago;
use App\Models\Solicitud;
use Core\EventBus;
use Exception;

/**
 * Checkout por transferencia bancaria con verificación manual.
 *
 * Flujo:
 *   1. El paciente transfiere a la cuenta de VitaHome (datos en config/app.php).
 *   2. Sube el comprobante -> reportarTransferencia() (pago sigue Pendiente 10,
 *      solicitud sigue Pago Pendiente 4; el comprobante marca "en verificación").
 *   3. El coordinador aprueba/rechaza desde la Bandeja
 *      (CoordinadorService::validarPago): pago -> 11/12, solicitud -> 1.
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
     * Registra el comprobante de transferencia del paciente.
     *
     * $archivo espera la estructura de $_FILES['comprobante']:
     *   ['name' => ..., 'type' => ..., 'tmp_name' => ..., 'error' => ..., 'size' => ...]
     *
     * Es re-intentable: mientras el pago siga Pendiente (10) el paciente puede
     * reemplazar el comprobante (p. ej. si subió la foto equivocada).
     */
    public function reportarTransferencia(int $pagoId, int $usuarioId, array $archivo, ?string $referencia = null, string $ip = '127.0.0.1'): array
    {
        $pagoInfo = $this->pagoModel->getResumenCheckout($pagoId, $usuarioId);

        if (!$pagoInfo) {
            return ['success' => false, 'message' => 'No se encontró la intención de pago.', 'data' => null, 'errors' => ['code' => 'NOT_FOUND']];
        }

        $solicitudId = (int)$pagoInfo['solicitud_id'];

        if ((int)$pagoInfo['estado_id'] !== BusinessConstants::PAGO_PENDIENTE
            || (int)$pagoInfo['solicitud_estado_id'] !== BusinessConstants::SOLICITUD_PAGO_PENDIENTE) {
            return [
                'success' => false,
                'message' => 'Este pago ya fue procesado anteriormente.',
                'data'    => ['solicitud_id' => $solicitudId],
                'errors'  => ['code' => 'ALREADY_PROCESSED']
            ];
        }

        // ── Validación del archivo ──────────────────────────────
        if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'Debes adjuntar el comprobante de la transferencia (imagen o PDF).', 'data' => null, 'errors' => ['code' => 'FILE_REQUIRED']];
        }

        $config  = require dirname(__DIR__, 2) . '/config/app.php';
        $maxSize = $config['upload']['max_size_bytes'] ?? (5 * 1024 * 1024);
        $mimes   = $config['upload']['allowed_mimes'] ?? ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];

        if ((int)$archivo['size'] > $maxSize) {
            return ['success' => false, 'message' => 'El comprobante supera el tamaño máximo de ' . ($config['upload']['max_size_mb'] ?? 5) . ' MB.', 'data' => null, 'errors' => ['code' => 'FILE_TOO_LARGE']];
        }

        $mime = function_exists('mime_content_type') && is_file($archivo['tmp_name'])
            ? (mime_content_type($archivo['tmp_name']) ?: (string)($archivo['type'] ?? ''))
            : (string)($archivo['type'] ?? '');

        if (!in_array($mime, $mimes, true)) {
            return ['success' => false, 'message' => 'Formato no permitido. Sube una imagen (JPG, PNG, WEBP) o un PDF.', 'data' => null, 'errors' => ['code' => 'FILE_TYPE']];
        }

        // ── Guardar fuera del docroot: storage/comprobantes ─────
        $extPorMime = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
        $ext        = $extPorMime[$mime] ?? 'bin';
        $dir        = dirname(__DIR__, 2) . '/storage/comprobantes';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $nombreFisico = sprintf('pago_%d_%s.%s', $pagoId, bin2hex(random_bytes(6)), $ext);
        $destino      = $dir . '/' . $nombreFisico;

        // move_uploaded_file solo funciona en peticiones HTTP reales;
        // en CLI (tests E2E) usamos copy sobre el archivo temporal.
        $movido = (PHP_SAPI === 'cli')
            ? copy($archivo['tmp_name'], $destino)
            : move_uploaded_file($archivo['tmp_name'], $destino);

        if (!$movido) {
            return ['success' => false, 'message' => 'No fue posible guardar el comprobante. Intenta nuevamente.', 'data' => null, 'errors' => ['code' => 'FILE_MOVE']];
        }

        try {
            $this->pagoModel->guardarComprobante(
                $pagoId,
                'storage/comprobantes/' . $nombreFisico,
                (string)($archivo['name'] ?? $nombreFisico),
                $mime,
                (int)$archivo['size'],
                $referencia !== null && $referencia !== '' ? $referencia : null
            );

            $this->solicitudModel->logAuditoria($usuarioId, 'comprobante_transferencia', 'pagos', $pagoId, [
                'pago_id'      => $pagoId,
                'solicitud_id' => $solicitudId,
                'monto'        => $pagoInfo['monto'],
                'archivo'      => $nombreFisico
            ]);
        } catch (Exception $e) {
            @unlink($destino);
            error_log('reportarTransferencia error (pago_id ' . $pagoId . '): ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error al registrar el comprobante. Intenta nuevamente.', 'data' => null, 'errors' => ['code' => 'TX_ERROR']];
        }

        // Avisar a los coordinadores que hay un comprobante por verificar
        try {
            $montoFmt = number_format((float)$pagoInfo['monto'], 0, ',', '.');
            (new NotificationService())->notificarRol(
                BusinessConstants::ROL_COORDINADOR,
                'comprobante_recibido',
                'Comprobante por verificar 💸',
                "La solicitud {$pagoInfo['solicitud_codigo']} tiene un comprobante de \${$montoFmt} esperando verificación.",
                'coordinador/bandeja'
            );
        } catch (\Throwable $e) {
            error_log('Notificación comprobante: ' . $e->getMessage());
        }

        return [
            'success' => true,
            'message' => 'Comprobante recibido. Un coordinador verificará tu pago en las próximas horas.',
            'data'    => ['solicitud_id' => $solicitudId, 'pago_id' => $pagoId],
            'errors'  => null
        ];
    }

}
