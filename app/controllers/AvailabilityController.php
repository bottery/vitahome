<?php
namespace App\Controllers;

use Core\Controller;
use Core\Session;
use App\Services\AvailabilityService;
use Exception;

class AvailabilityController extends Controller
{
    private AvailabilityService $availabilityService;

    public function __construct()
    {
        parent::__construct();
        $this->availabilityService = new AvailabilityService();
    }

    private function getProfesionalId(int $usuarioId): int
    {
        $db = \Core\Database::getInstance();
        $stmt = $db->prepare("SELECT id FROM profesionales WHERE usuario_id = :id");
        $stmt->execute([':id' => $usuarioId]);
        $prof = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $prof ? (int)$prof['id'] : 1;
    }

    private function checkAuth()
    {
        $user = Session::getUser();
        if (!$user || !isset($user['id']) || $user['rol_id'] != 2) {
            Session::flash('error', 'Acceso no autorizado.');
            $this->redirect('auth/login');
        }
        return $user;
    }

    public function disponibilidad()
    {
        $usuario = $this->checkAuth();
        $profesionalId = $this->getProfesionalId((int)$usuario['id']);

        $data = $this->availabilityService->obtenerDisponibilidad($profesionalId);

        $this->view('profesional/disponibilidad', [
            'title' => 'Gestión de Disponibilidad',
            'rutina' => $data['rutina'],
            'bloqueos' => $data['bloqueos']
        ]);
    }

    public function guardarDisponibilidad()
    {
        if (!$this->isAjax()) {
            $this->jsonError('Debe ser AJAX', 400);
        }

        $usuario = Session::getUser();
        if (!$usuario || $usuario['rol_id'] != 2) {
            $this->jsonError('No autorizado', 403);
        }

        $profesionalId = $this->getProfesionalId((int)$usuario['id']);
        
        $input = json_decode(file_get_contents('php://input'), true);
        $bloques = $input['bloques'] ?? [];

        try {
            $this->availabilityService->guardarDisponibilidad($profesionalId, $bloques, $usuario['id']);
            $this->jsonSuccess('Disponibilidad guardada exitosamente');
        } catch (Exception $e) {
            $this->jsonError($e->getMessage(), 400);
        }
    }

    public function guardarBloqueo()
    {
        if (!$this->isAjax()) {
            $this->jsonError('Debe ser AJAX', 400);
        }

        $usuario = Session::getUser();
        if (!$usuario || $usuario['rol_id'] != 2) {
            $this->jsonError('No autorizado', 403);
        }

        $profesionalId = $this->getProfesionalId((int)$usuario['id']);
        
        $datos = [
            'motivo' => $_POST['motivo'] ?? '',
            'fecha_inicio' => $_POST['fecha_inicio'] ?? '',
            'fecha_fin' => $_POST['fecha_fin'] ?? '',
            'hora_inicio' => $_POST['hora_inicio'] ?? '',
            'hora_fin' => $_POST['hora_fin'] ?? '',
            'estado' => 'ACTIVO',
            'observaciones' => $_POST['observaciones'] ?? ''
        ];

        try {
            $id = $this->availabilityService->guardarBloqueo($profesionalId, $datos, $usuario['id']);
            $this->jsonSuccess('Bloqueo registrado exitosamente', ['id' => $id]);
        } catch (Exception $e) {
            $this->jsonError($e->getMessage(), 400);
        }
    }

    public function eliminarBloqueo()
    {
        if (!$this->isAjax()) {
            $this->jsonError('Debe ser AJAX', 400);
        }

        $usuario = Session::getUser();
        if (!$usuario || $usuario['rol_id'] != 2) {
            $this->jsonError('No autorizado', 403);
        }

        $id = (int)($_POST['id'] ?? 0);

        try {
            $this->availabilityService->eliminarBloqueo($id, $usuario['id']);
            $this->jsonSuccess('Bloqueo eliminado exitosamente');
        } catch (Exception $e) {
            $this->jsonError($e->getMessage(), 400);
        }
    }
}
