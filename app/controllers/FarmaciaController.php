<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Session;
use App\Services\FarmaciaService;

/**
 * VitaHome — PH-1: Farmacia, pedido y entrega (07 §2)
 *
 * Rutas:
 *   paciente/farmacia/pedir       [can:pharmacy.order_own]
 *   paciente/farmacia/confirmar   [can:pharmacy.confirm_delivery_own]
 *   paciente/farmacia/cancelar    [can:pharmacy.order_own]
 *   coordinador/farmacia          [can:pharmacy.manage_orders]  Tablero
 *   coordinador/farmacia/validar|rechazar|preparar|despachar|entregar|cancelar
 */
class FarmaciaController extends Controller
{
    private FarmaciaService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new FarmaciaService();
    }

    // ================================================================
    // Paciente
    // ================================================================

    public function pedir(): void
    {
        $usuario = Session::getUser();
        $r = $this->service->pedir(
            (int)($_POST['prescripcion_id'] ?? 0),
            (int)$usuario['id'],
            (int)($_POST['direccion_id'] ?? 0),
            (int)($_POST['farmacia_id'] ?? 0)
        );
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('paciente/solicitudes/detalle?id=' . (int)($_POST['solicitud_id'] ?? 0));
    }

    public function confirmar(): void
    {
        $usuario = Session::getUser();
        $r = $this->service->confirmarEntrega((int)($_POST['pedido_id'] ?? 0), (int)$usuario['id']);
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('paciente/solicitudes/detalle?id=' . (int)($_POST['solicitud_id'] ?? 0));
    }

    public function cancelarPropio(): void
    {
        $usuario = Session::getUser();
        $r = $this->service->cancelar((int)($_POST['pedido_id'] ?? 0), (int)$usuario['id'],
            (string)($_POST['motivo'] ?? 'Cancelado por el paciente'));
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('paciente/solicitudes/detalle?id=' . (int)($_POST['solicitud_id'] ?? 0));
    }

    // ================================================================
    // Coordinador
    // ================================================================

    public function tablero(): void
    {
        $this->view('coordinador/farmacia', [
            'title'      => 'Farmacia — pedidos',
            'pedidos'    => $this->service->tablero(),
            'habilitado' => $this->service->habilitado(),
            'estados'    => FarmaciaService::ESTADOS,
        ]);
    }

    public function validar(): void
    {
        $usuario = Session::getUser();
        $r = $this->service->validar((int)($_POST['pedido_id'] ?? 0), (int)$usuario['id'],
            (float)($_POST['costo_medicamentos'] ?? -1), (float)($_POST['costo_domicilio'] ?? -1));
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('coordinador/farmacia');
    }

    public function rechazar(): void
    {
        $usuario = Session::getUser();
        $r = $this->service->rechazar((int)($_POST['pedido_id'] ?? 0), (int)$usuario['id'],
            (string)($_POST['motivo'] ?? ''));
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('coordinador/farmacia');
    }

    public function preparar(): void
    {
        $usuario = Session::getUser();
        $r = $this->service->preparar((int)($_POST['pedido_id'] ?? 0), (int)$usuario['id']);
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('coordinador/farmacia');
    }

    public function despachar(): void
    {
        $usuario = Session::getUser();
        $r = $this->service->despachar((int)($_POST['pedido_id'] ?? 0), (int)$usuario['id'],
            (string)($_POST['responsable'] ?? ''));
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('coordinador/farmacia');
    }

    public function entregar(): void
    {
        $usuario = Session::getUser();
        $r = $this->service->confirmarEntrega((int)($_POST['pedido_id'] ?? 0), (int)$usuario['id']);
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('coordinador/farmacia');
    }

    public function cancelar(): void
    {
        $usuario = Session::getUser();
        $r = $this->service->cancelar((int)($_POST['pedido_id'] ?? 0), (int)$usuario['id'],
            (string)($_POST['motivo'] ?? ''));
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('coordinador/farmacia');
    }
}
