<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\CalidadService;
use Core\Controller;
use Core\Session;

/**
 * VitaHome MVP 1.0 — CalidadController (CQTP-01)
 *
 * Único controlador oficial para el módulo de Calidad.
 * Cumple con RECOVERY-03A y MODULE_RECOVERY_SPEC_CQTP01.
 *
 * @package App\Controllers
 * @author  Backend Master
 */
class CalidadController extends Controller
{
    private CalidadService $calidadService;

    public function __construct()
    {
        parent::__construct();
        $this->calidadService = new CalidadService();
    }

    /**
     * Endpoint GET para mostrar la vista de encuestas pendientes (Frontend UI)
     */
    public function indexPaciente(): void
    {
        $usuario = Session::getUser();
        if (!$usuario || (int)$usuario['rol_id'] !== 1) { // 1 = Paciente
            $this->redirect('auth/login');
            return;
        }

        $pendientes = $this->calidadService->getEncuestasPendientes((int)$usuario['id']);
        $encuesta = !empty($pendientes) ? $pendientes[0] : null;

        $estado = $encuesta ? null : 'success'; // Mostrar mensaje vaco/completado

        $this->view('paciente/encuestas/responder', [
            'encuesta' => $encuesta,
            'estado'   => $estado
        ]);
    }

    /**
     * Endpoint GET para obtener preguntas del catálogo.
     * Soporta rutas prefijadas con paciente/ o profesional/
     */
    public function getPreguntas(): void
    {
        $usuario = Session::getUser();
        if (!$usuario) {
            $this->jsonResponse(401, false, 'No autenticado');
            return;
        }

        $route = $_GET['route'] ?? '';
        $direccion = '';
        
        if (strpos($route, 'paciente/') === 0) {
            $direccion = 'paciente_a_profesional';
        } elseif (strpos($route, 'profesional/') === 0) {
            $direccion = 'profesional_a_paciente';
        } else {
            $this->jsonResponse(403, false, 'Ruta no válida para preguntas');
            return;
        }

        $preguntas = $this->calidadService->getPreguntas($direccion);
        
        header('Content-Type: application/json; charset=utf-8');
        // 'data' en JSON es permitido (ADR-011 aplica solo al View Engine)
        echo json_encode(['success' => true, 'data' => $preguntas]);
    }

    /**
     * Endpoint GET para obtener encuestas pendientes
     */
    public function getPendientes(): void
    {
        $usuario = Session::getUser();
        if (!$usuario) {
            $this->jsonResponse(401, false, 'No autenticado');
            return;
        }

        $pendientes = $this->calidadService->getEncuestasPendientes((int)$usuario['id']);
        
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => true, 'data' => $pendientes]);
    }

    /**
     * Endpoint POST para responder una encuesta
     */
    public function postResponder(): void
    {
        $usuario = Session::getUser();
        if (!$usuario) {
            $this->jsonResponse(401, false, 'No autenticado');
            return;
        }

        // Obtener input (JSON raw o form data)
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            $input = $_POST;
        }

        $encuestaId = (int)($input['encuesta_id'] ?? 0);
        $respuestas = $input['respuestas'] ?? [];
        $comentario = $input['comentario'] ?? null;

        if ($encuestaId <= 0 || empty($respuestas) || !is_array($respuestas)) {
            $this->jsonResponse(400, false, 'Faltan parámetros o respuestas.');
            return;
        }

        $resultado = $this->calidadService->responderEncuesta($encuestaId, (int)$usuario['id'], $respuestas, $comentario);

        header('Content-Type: application/json; charset=utf-8');
        if (!$resultado['success']) {
            http_response_code(400);
        }
        echo json_encode($resultado);
    }

    /**
     * Endpoint POST clásico (formulario) para responder la encuesta del paciente.
     *
     * La UI pide UNA calificación global (1-5); se aplica esa puntuación a
     * todas las preguntas activas del catálogo para cumplir el contrato CQTP.
     */
    public function postResponderForm(): void
    {
        $usuario = Session::getUser();
        if (!$usuario || (int)$usuario['rol_id'] !== 1) {
            $this->redirect('auth/login');
            return;
        }

        $encuestaId = (int)($_POST['encuesta_id'] ?? 0);
        $puntuacion = (int)($_POST['puntuacion'] ?? 0);
        $comentario = $_POST['comentario'] ?? null;

        if ($encuestaId <= 0 || $puntuacion < 1 || $puntuacion > 5) {
            $this->flash('error', 'Selecciona una calificación de 1 a 5 estrellas.');
            $this->redirect('paciente/encuestas');
            return;
        }

        // Aplicar la calificación global a todas las preguntas activas
        $preguntas = $this->calidadService->getPreguntas('paciente_a_profesional');
        $respuestas = [];
        foreach ($preguntas as $p) {
            $respuestas[(int)$p['id']] = $puntuacion;
        }

        if (empty($respuestas)) {
            $this->flash('error', 'No hay preguntas de calidad configuradas. Contacta al administrador.');
            $this->redirect('paciente/encuestas');
            return;
        }

        $resultado = $this->calidadService->responderEncuesta(
            $encuestaId,
            (int)$usuario['id'],
            $respuestas,
            is_string($comentario) ? $comentario : null
        );

        $this->flash($resultado['success'] ? 'success' : 'error', $resultado['message']);
        $this->redirect($resultado['success'] ? 'paciente/dashboard' : 'paciente/encuestas');
    }

    /**
     * Helper interno para respuestas JSON de error
     */
    private function jsonResponse(int $code, bool $success, string $message): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => $success, 'message' => $message]);
    }
}
