<?php

namespace App\Controllers;

use Core\Controller;
use Core\Session;
use App\Models\Pago;
use App\Services\CheckoutService;

class CheckoutController extends Controller
{
    /**
     * Muestra las instrucciones de pago por transferencia y el
     * formulario para subir el comprobante.
     */
    public function checkout(): void
    {
        $usuario = Session::getUser();
        if (!$usuario || (int)$usuario['rol_id'] !== 1) { // 1 = Paciente
            $this->redirect('auth/login');
            return;
        }

        $pagoId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

        if ($pagoId <= 0) {
            $this->flash('error', 'Intención de pago no válida.');
            $this->redirect('paciente/dashboard');
            return;
        }

        $pagoModel = new Pago();

        // Se delega la obtención de los datos al modelo concreto, respetando MVC
        $pagoInfo = $pagoModel->getResumenCheckout($pagoId, (int)$usuario['id']);

        if (!$pagoInfo) {
            $this->flash('error', 'No se encontró la intención de pago o no tiene permisos para verla.');
            $this->redirect('paciente/dashboard');
            return;
        }

        $appConfig = require dirname(__DIR__, 2) . '/config/app.php';

        $data = [
            'title' => 'Pago por Transferencia',
            'pago'  => $pagoInfo,
            'banco' => $appConfig['banco'] ?? [],
            'breadcrumb' => [
                ['label' => 'Inicio', 'url' => 'paciente/dashboard'],
                ['label' => 'Pago por Transferencia']
            ]
        ];

        $this->view('paciente/checkout', $data, 'main');
    }

    /**
     * Recibe el comprobante de la transferencia bancaria.
     */
    public function processPayment(): void
    {
        $usuario = Session::getUser();
        if (!$usuario || (int)$usuario['rol_id'] !== 1) {
            $this->redirect('auth/login');
            return;
        }

        $pagoId = isset($_POST['pago_id']) ? (int)$_POST['pago_id'] : 0;

        if ($pagoId <= 0) {
            $this->flash('error', 'Intención de pago no válida.');
            $this->redirect('paciente/dashboard');
            return;
        }

        $checkoutService = new CheckoutService();
        $result = $checkoutService->reportarTransferencia(
            $pagoId,
            (int)$usuario['id'],
            $_FILES['comprobante'] ?? [],
            trim((string)($_POST['referencia'] ?? '')),
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
        );

        if ($result['success']) {
            $this->flash('success', $result['message']);
            $this->redirect('paciente/solicitudes/detalle?id=' . $result['data']['solicitud_id']);
            return;
        }

        if (($result['errors']['code'] ?? '') === 'ALREADY_PROCESSED') {
            $this->flash('info', $result['message']);
            $this->redirect('paciente/solicitudes/detalle?id=' . $result['data']['solicitud_id']);
            return;
        }

        $this->flash('error', $result['message']);
        $this->redirect('pagos/checkout?id=' . $pagoId);
    }

    /**
     * Sirve el comprobante de un pago desde storage/ (fuera del docroot).
     * Acceso: coordinador (3), admin (4) o el paciente dueño de la solicitud.
     */
    public function comprobante(): void
    {
        $usuario = Session::getUser();
        if (!$usuario) {
            $this->redirect('auth/login');
            return;
        }

        $pagoId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $rolId  = (int)$usuario['rol_id'];

        $pagoModel = new Pago();

        if (in_array($rolId, [3, 4], true)) {
            $pago = $pagoModel->findById($pagoId);
        } else {
            // El paciente solo puede ver su propio comprobante
            $pago = $pagoModel->getResumenCheckout($pagoId, (int)$usuario['id']);
        }

        if (!$pago || empty($pago['comprobante'])) {
            http_response_code(404);
            echo 'Comprobante no encontrado.';
            return;
        }

        $ruta = dirname(__DIR__, 2) . '/' . ltrim($pago['comprobante'], '/');
        // Nunca salir de storage/comprobantes aunque la BD esté corrupta
        $base = realpath(dirname(__DIR__, 2) . '/storage/comprobantes');
        $real = realpath($ruta);
        if ($base === false || $real === false || strpos($real, $base) !== 0 || !is_file($real)) {
            http_response_code(404);
            echo 'Comprobante no disponible.';
            return;
        }

        header('Content-Type: ' . ($pago['mime_type_comprobante'] ?: 'application/octet-stream'));
        header('Content-Length: ' . filesize($real));
        header('Content-Disposition: inline; filename="' . basename($pago['nombre_archivo_comprobante'] ?: $real) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($real);
        exit;
    }

    /**
     * Recibo de pago en PDF (F-1, 06 §3.5).
     * Acceso: el paciente dueño de la solicitud, o roles internos
     * (coordinador/admin/auditor) que ya ven todos los pagos.
     */
    public function recibo(): void
    {
        $usuario = Session::getUser();
        if (!$usuario) {
            $this->redirect('auth/login');
            return;
        }

        $solicitudId = isset($_GET['solicitud_id']) ? (int)$_GET['solicitud_id'] : 0;
        $esPaciente  = (int)$usuario['rol_id'] === 1;

        $reciboService = new \App\Services\ReciboService();
        $recibo = $reciboService->datosRecibo($solicitudId, (int)$usuario['id'], $esPaciente);

        if (!$recibo) {
            http_response_code(404);
            $this->flash('error', 'El recibo no está disponible: el pago aún no ha sido aprobado o la solicitud no es tuya.');
            $this->redirect($esPaciente ? 'paciente/solicitudes' : 'coordinador/bandeja');
            return;
        }

        $pdf = $reciboService->generarPdf($recibo);

        header('Content-Type: application/pdf');
        header('Content-Length: ' . strlen($pdf));
        header('Content-Disposition: inline; filename="recibo-' . $recibo['codigo'] . '.pdf"');
        header('X-Content-Type-Options: nosniff');
        echo $pdf;
        exit;
    }
}
