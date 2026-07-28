<?php

namespace App\Controllers;

use Core\Controller;
use Core\Session;
use App\Models\Pago;
use App\Services\CheckoutService;

class CheckoutController extends Controller
{
    /**
     * Muestra el resumen económico de la solicitud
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

        $data = [
            'title' => 'Resumen Económico',
            'pago'  => $pagoInfo,
            'breadcrumb' => [
                ['label' => 'Inicio', 'url' => 'paciente/dashboard'],
                ['label' => 'Resumen Económico']
            ]
        ];

        $this->view('paciente/checkout', $data, 'main');
    }

    /**
     * Procesa el pago in-app simulado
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
        $result = $checkoutService->procesarPagoInApp(
            $pagoId,
            (int)$usuario['id'],
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
        );

        if ($result['success']) {
            $this->flash('success', 'Pago procesado exitosamente. Buscando médico cercano...');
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
}
