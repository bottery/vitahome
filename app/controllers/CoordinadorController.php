<?php

namespace App\Controllers;

use App\Services\CoordinadorService;
use App\Services\McaiService;
use Core\Controller;
use Core\Csrf;

class CoordinadorController extends Controller
{
    private CoordinadorService $coordinadorService;
    private McaiService $mcaiService;

    public function __construct()
    {
        parent::__construct();
        $this->coordinadorService = new CoordinadorService();
        $this->mcaiService = new McaiService();
    }

    public function dashboard(): void
    {
        $result = $this->coordinadorService->getDashboardMetrics();
        $this->view('coordinador/dashboard', ['metrics' => $result['data']], 'main');
    }

    public function bandeja(): void
    {
        $result = $this->coordinadorService->getBandejaTrabajo();
        $this->view('coordinador/bandeja', ['solicitudes' => $result['data']], 'main');
    }

    public function alertas(): void
    {
        $result = $this->coordinadorService->getCentroAlertas();
        $this->view('coordinador/alertas', ['alertas' => $result['data']], 'main');
    }

    public function showAsignar(): void
    {
        $id = (int)$this->get('id');
        $candidatos = $this->mcaiService->getRecommendedCandidates($id);
        $this->view('coordinador/asignar', ['solicitud_id' => $id, 'candidatos' => $candidatos], 'main');
    }

    public function validarPago(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::isValid($_POST['csrf_token'] ?? '')) {
            $this->redirect('/coordinador/bandeja');
            return;
        }

        $usuario = \Core\Session::getUser();
        $solicitudId = (int)$_POST['solicitud_id'];
        $esValido = (bool)$_POST['es_valido'];
        $motivo = $_POST['motivo'] ?? '';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        $res = $this->coordinadorService->validarPago($solicitudId, $esValido, $motivo, (int)$usuario['id'], $ip);
        if ($res['success']) {
            $this->flash('success', $res['message']);
        } else {
            $this->flash('error', $res['message']);
        }
        $this->redirect('/coordinador/bandeja');
    }

    public function asignar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::isValid($_POST['csrf_token'] ?? '')) {
            $this->redirect('/coordinador/bandeja');
            return;
        }

        $usuario = \Core\Session::getUser();
        $solicitudId = (int)$_POST['solicitud_id'];
        $profesionalId = (int)$_POST['profesional_id'];
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        $res = $this->coordinadorService->asignarProfesionalManual($solicitudId, $profesionalId, (int)$usuario['id'], $ip);
        
        if ($res['success']) {
            $this->flash('success', $res['message']);
        } else {
            $this->flash('error', $res['message']);
        }
        $this->redirect('/coordinador/bandeja');
    }

    public function reasignar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::isValid($_POST['csrf_token'] ?? '')) {
            $this->redirect('/coordinador/bandeja');
            return;
        }

        $usuario = \Core\Session::getUser();
        $solicitudId = (int)$_POST['solicitud_id'];
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        $res = $this->coordinadorService->reasignar($solicitudId, (int)$usuario['id'], $ip);
        
        if ($res['success']) {
            $this->flash('success', $res['message']);
        } else {
            $this->flash('error', $res['message']);
        }
        $this->redirect('/coordinador/bandeja');
    }
}
