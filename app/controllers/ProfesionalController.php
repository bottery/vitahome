<?php

namespace App\Controllers;

use App\Services\ProfesionalService;
use Core\Controller;
use Core\Session;

class ProfesionalController extends Controller
{
    private ProfesionalService $profesionalService;

    public function __construct()
    {
        parent::__construct();
        $this->profesionalService = new ProfesionalService();
    }

    /**
     * GET /profesional/agenda
     */
    public function agenda()
    {
        $user = Session::getUser();
        if (!$user || !isset($user['id'])) {
            Session::flash('error', 'Sesión no válida.');
            $this->redirect('auth/login');
        }
        $usuarioId = (int)$user['id'];
        $result = $this->profesionalService->getAgenda($usuarioId);

        if (!$result['success']) {
            Session::flash('error', $result['message']);
            // Redirigir a login o mostrar 403. Por defecto vamos al home/login.
            $this->redirect('auth/login');
        }

        $this->view('profesional/agenda', [
            'title' => 'Mi Agenda',
            'agenda' => $result['data']
        ]);
    }

    /**
     * GET /profesional/cita/detalle
     */
    public function detalleCita()
    {
        $user = Session::getUser();
        if (!$user || !isset($user['id'])) {
            Session::flash('error', 'Sesión no válida.');
            $this->redirect('auth/login');
        }
        $usuarioId = (int)$user['id'];
        $solicitudId = (int)($_GET['id'] ?? 0);

        if ($solicitudId <= 0) {
            Session::flash('error', 'Solicitud inválida.');
            $this->redirect('profesional/agenda');
        }

        $result = $this->profesionalService->getDetalleCita($solicitudId, $usuarioId);

        if (!$result['success']) {
            Session::flash('error', $result['message']);
            $this->redirect('profesional/agenda');
        }

        $this->view('profesional/detalle', [
            'title' => 'Detalle de Cita',
            'cita' => $result['data']
        ]);
    }

    /**
     * POST /profesional/cita/aceptar
     */
    public function postAceptar()
    {
        $user = Session::getUser();
        if (!$user || !isset($user['id'])) {
            Session::flash('error', 'Sesión no válida.');
            $this->redirect('auth/login');
        }
        $usuarioId = (int)$user['id'];
        $solicitudId = (int)($_POST['id'] ?? 0);

        if ($solicitudId <= 0) {
            Session::flash('error', 'Solicitud inválida.');
            $this->redirect('profesional/agenda');
        }

        $result = $this->profesionalService->procesarDecision($solicitudId, $usuarioId, 'ACEPTAR');

        if ($result['success']) {
            Session::flash('success', $result['message']);
        } else {
            Session::flash('error', $result['message']);
        }

        $this->redirect('profesional/agenda');
    }

    /**
     * POST /profesional/cita/rechazar
     */
    public function postRechazar()
    {
        $user = Session::getUser();
        if (!$user || !isset($user['id'])) {
            Session::flash('error', 'Sesión no válida.');
            $this->redirect('auth/login');
        }
        $usuarioId = (int)$user['id'];
        $solicitudId = (int)($_POST['id'] ?? 0);
        $motivo = $_POST['motivo'] ?? '';

        if ($solicitudId <= 0) {
            Session::flash('error', 'Solicitud inválida.');
            $this->redirect('profesional/agenda');
        }

        $result = $this->profesionalService->procesarDecision($solicitudId, $usuarioId, 'RECHAZAR', $motivo);

        if ($result['success']) {
            Session::flash('success', $result['message']);
        } else {
            Session::flash('error', $result['message']);
        }

        $this->redirect('profesional/agenda');
    }

    /**
     * POST /profesional/cita/iniciar
     */
    /**
     * POST /profesional/cita/despacho — marca "en camino" o "llegada" (O-1).
     */
    public function postDespacho()
    {
        $user = Session::getUser();
        if (!$user || !isset($user['id'])) {
            Session::flash('error', 'Sesión no válida.');
            $this->redirect('auth/login');
        }

        $solicitudId = (int)($_POST['id'] ?? 0);
        $hito        = (string)($_POST['hito'] ?? '');

        if ($solicitudId <= 0) {
            Session::flash('error', 'Solicitud inválida.');
            $this->redirect('profesional/agenda');
        }

        $result = $this->profesionalService->marcarDespacho($solicitudId, (int)$user['id'], $hito);
        Session::flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('profesional/cita/detalle?id=' . $solicitudId);
    }

    public function postIniciar()
    {
        $user = Session::getUser();
        if (!$user || !isset($user['id'])) {
            Session::flash('error', 'Sesión no válida.');
            $this->redirect('auth/login');
        }
        $usuarioId = (int)$user['id'];
        $solicitudId = (int)($_POST['id'] ?? 0);

        if ($solicitudId <= 0) {
            Session::flash('error', 'Solicitud inválida.');
            $this->redirect('profesional/agenda');
        }

        $result = $this->profesionalService->iniciarAtencion($solicitudId, $usuarioId);

        if ($result['success']) {
            Session::flash('success', $result['message']);
            // Redirigir a la historia clínica
            $atencionId = $result['data']['atencion_id'] ?? 0;
            $this->redirect('profesional/historia_clinica?solicitud_id=' . $solicitudId . '&atencion_id=' . $atencionId);
        } else {
            Session::flash('error', $result['message']);
            $this->redirect('profesional/agenda');
        }
    }

    /**
     * GET /profesional/historia_clinica
     * Vista de la Historia Clínica MVP
     */
    public function historiaClinica()
    {
        $user = Session::getUser();
        if (!$user || !isset($user['id'])) {
            $this->redirect('auth/login');
        }
        $usuarioId = (int)$user['id'];
        $atencionId = (int)($_GET['atencion_id'] ?? 0);

        if ($atencionId <= 0) {
            Session::flash('error', 'Falta el ID de atención.');
            $this->redirect('profesional/agenda');
        }

        $result = $this->profesionalService->getHistoriaClinica($atencionId, $usuarioId);
        
        if (!$result['success']) {
            Session::flash('error', $result['message']);
            $this->redirect('profesional/agenda');
        }

        // Evolución estructurada (C-1)
        $evolucionModel = new \App\Models\Evolucion();
        $atencionId = (int)$result['data']['atencion']['id'];
        $evolucion = $evolucionModel->findByAtencion($atencionId);
        if (!$evolucion) {
            $evolucionModel->crearDesdeAtencion($atencionId);
            $evolucion = $evolucionModel->findByAtencion($atencionId);
        }

        $this->view('profesional/historia_clinica', [
            'title' => 'Historia Clínica',
            'atencion' => $result['data']['atencion'],
            'solicitud' => $result['data']['solicitud'],
            'evolucion' => $evolucion,
            'signos' => $evolucion ? $evolucionModel->getSignos((int)$evolucion['id']) : null,
            'diagnosticos' => $evolucion ? $evolucionModel->getDiagnosticos((int)$evolucion['id']) : [],
        ]);
    }

    /**
     * GET /api/profesional/cie10?q= — búsqueda type-ahead del catálogo.
     */
    public function apiCie10()
    {
        header('Content-Type: application/json; charset=utf-8');
        $q = trim((string)($_GET['q'] ?? ''));
        if (mb_strlen($q) < 2) {
            echo json_encode(['success' => true, 'resultados' => []]);
            return;
        }
        $resultados = (new \App\Models\Evolucion())->buscarCie10($q);
        echo json_encode(['success' => true, 'resultados' => $resultados], JSON_UNESCAPED_UNICODE);
    }

    /**
     * POST /profesional/historia_clinica/guardar
     * Guarda borrador de la historia clínica
     */
    public function postGuardarHistoriaClinica()
    {
        $user = Session::getUser();
        if (!$user || !isset($user['id'])) {
            $this->redirect('auth/login');
        }
        $usuarioId = (int)$user['id'];
        $atencionId = (int)($_POST['atencion_id'] ?? 0);

        if ($atencionId <= 0) {
            Session::flash('error', 'Atención inválida.');
            $this->redirect('profesional/agenda');
        }

        // Evolución estructurada (C-1)
        $data = [
            'enfermedad_actual'  => $_POST['enfermedad_actual'] ?? '',
            'examen_fisico'      => $_POST['examen_fisico'] ?? '',
            'analisis_evolucion' => $_POST['analisis_evolucion'] ?? '',
            'plan_manejo'        => $_POST['plan_manejo'] ?? '',
            'recomendaciones'    => $_POST['recomendaciones'] ?? '',
            'observaciones'      => $_POST['observaciones'] ?? '',
            'signos'             => $_POST['signos'] ?? [],
            'diagnosticos_json'  => $_POST['diagnosticos_json'] ?? '[]',
        ];

        $result = $this->profesionalService->guardarBorradorHistoriaClinica($atencionId, $usuarioId, $data);

        if ($result['success']) {
            Session::flash('success', $result['message']);
        } else {
            Session::flash('error', $result['message']);
        }

        $this->redirect('profesional/historia_clinica?atencion_id=' . $atencionId);
    }

    /**
     * POST /profesional/historia_clinica/finalizar
     * Cierre clínico definitivo (MVP)
     */
    public function postFinalizarHistoriaClinica()
    {
        $user = Session::getUser();
        if (!$user || !isset($user['id'])) {
            $this->redirect('auth/login');
        }
        $usuarioId = (int)$user['id'];
        $atencionId = (int)($_POST['atencion_id'] ?? 0);

        if ($atencionId <= 0) {
            Session::flash('error', 'Atención inválida.');
            $this->redirect('profesional/agenda');
        }

        $result = $this->profesionalService->finalizarAtencion($atencionId, $usuarioId);

        if ($result['success']) {
            Session::flash('success', $result['message']);
            // Se redirige a la agenda porque la atención ya cerr
            $this->redirect('profesional/agenda');
        } else {
            Session::flash('error', $result['message']);
            $this->redirect('profesional/historia_clinica?atencion_id=' . $atencionId);
        }
    }

    /**
     * POST /profesional/cita/finalizar
     *
     * Ruta legacy: resuelve la atención activa de la solicitud y delega en el
     * cierre clínico oficial (el flujo principal es la Historia Clínica).
     */
    public function postFinalizar()
    {
        $user = Session::getUser();
        if (!$user || !isset($user['id'])) {
            Session::flash('error', 'Sesión no válida.');
            $this->redirect('auth/login');
        }
        $usuarioId = (int)$user['id'];
        $solicitudId = (int)($_POST['id'] ?? 0);

        if ($solicitudId <= 0) {
            Session::flash('error', 'Solicitud inválida.');
            $this->redirect('profesional/agenda');
        }

        $atencion = (new \App\Models\Atencion())->findUltimaBySolicitud($solicitudId);
        if (!$atencion) {
            Session::flash('error', 'La solicitud no tiene una atención iniciada.');
            $this->redirect('profesional/agenda');
        }

        $result = $this->profesionalService->finalizarAtencion((int)$atencion['id'], $usuarioId);

        if ($result['success']) {
            Session::flash('success', $result['message']);
        } else {
            Session::flash('error', $result['message']);
        }

        $this->redirect('profesional/agenda');
    }
}
