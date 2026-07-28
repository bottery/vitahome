<?php

namespace App\Controllers;

use Core\Controller;
use Core\Session;
use App\Services\PatientDashboardService;

class PatientDashboardController extends Controller
{
    private PatientDashboardService $dashboardService;

    public function __construct()
    {
        parent::__construct();
        $this->dashboardService = new PatientDashboardService();
    }

    /**
     * Muestra la vista principal del Dashboard del Paciente.
     * Controlador delgado: Valida sesión y renderiza.
     */
    public function index(): void
    {
        $usuario = Session::getUser();
        if (!$usuario || (int)$usuario['rol_id'] !== 1) { // 1 = Paciente
            // Redirigir si no es paciente o no está autenticado
            $this->redirect('auth/login');
            return;
        }

        $usuarioId = (int)$usuario['id'];

        // Obtener el snapshot completo del servicio
        $dashboardData = $this->dashboardService->getDashboardSnapshot($usuarioId);

        // Renderizar la vista inyectando los datos bajo variables controladas
        // (Asumiendo que el framework base extrae el array en variables locales)
        $this->view('paciente/dashboard/index', $dashboardData);
    }

    /**
     * Endpoint ligero para sincronización (Polling del Frontend).
     * Retorna un hash o los campos mínimos requeridos para saber si hay que refrescar.
     */
    public function statusSync(): void
    {
        $usuario = Session::getUser();
        if (!$usuario || (int)$usuario['rol_id'] !== 1) {
            http_response_code(401);
            echo json_encode(['error' => 'No autorizado']);
            exit;
        }

        $usuarioId = (int)$usuario['id'];
        $payload = $this->dashboardService->getPollingSnapshot($usuarioId);

        // Se calcula un hash para que el front sepa si hay cambios sustanciales
        $payload['hash'] = md5(json_encode($payload));

        header('Content-Type: application/json');
        echo json_encode($payload);
        exit;
    }
}
