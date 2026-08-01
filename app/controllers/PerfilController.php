<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Session;
use App\Services\AseguramientoService;
use App\Services\PerfilPacienteService;

/**
 * VitaHome MVP 1.0 — Perfil de Paciente y Dependientes (Épica 08)
 *
 * Acciones:
 *   index()                    → GET  paciente/perfil
 *   postActualizar()           → POST paciente/perfil/actualizar
 *   postBeneficiarioCrear()    → POST paciente/beneficiarios/crear
 *   postBeneficiarioToggle()   → POST paciente/beneficiarios/toggle
 *   postDireccionCrear()       → POST paciente/direcciones/crear
 *   postDireccionToggle()      → POST paciente/direcciones/toggle
 *   postDireccionPrincipal()   → POST paciente/direcciones/principal
 */
class PerfilController extends Controller
{
    private PerfilPacienteService $perfilService;

    public function __construct()
    {
        parent::__construct();
        $this->perfilService = new PerfilPacienteService();
    }

    /**
     * GET paciente/perfil
     */
    public function index(): void
    {
        $usuario = Session::getUser();
        $data = $this->perfilService->getPerfilCompleto((int)$usuario['id']);

        if (!$data) {
            $this->flash('error', 'No se encontró tu perfil de paciente.');
            $this->redirect('paciente/dashboard');
            return;
        }

        $aseguramiento = new AseguramientoService();
        $pacienteId = $aseguramiento->pacienteIdDeUsuario((int)$usuario['id']);

        $this->view('paciente/perfil', [
            'title'         => 'Mi Perfil',
            'perfil'        => $data['perfil'],
            'beneficiarios' => $data['beneficiarios'],
            'direcciones'   => $data['direcciones'],
            'ciudades'      => $data['ciudades'],
            'contactos'     => $data['contactos'] ?? [],
            'afiliaciones'  => $pacienteId ? $aseguramiento->afiliaciones($pacienteId) : [],
            'aseguradoras'  => $aseguramiento->catalogo(),
            'familiares'    => $pacienteId ? (new \App\Services\FamiliarAutorizadoService())->listar($pacienteId) : [],
            'autorizaciones' => \App\Services\FamiliarAutorizadoService::AUTORIZACIONES,
            'breadcrumb'    => [
                ['label' => 'Inicio', 'url' => 'paciente/dashboard'],
                ['label' => 'Mi Perfil']
            ]
        ], 'main');
    }

    /**
     * POST paciente/perfil/actualizar
     */
    public function postActualizar(): void
    {
        $usuario = Session::getUser();
        $result = $this->perfilService->actualizarDatos((int)$usuario['id'], $_POST);
        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('paciente/perfil');
    }

    /**
     * GET paciente/perfil/exportar — P-5: habeas data. Descarga JSON
     * de los datos propios; queda auditado con alcance.
     */
    public function exportar(): void
    {
        $usuario = Session::getUser();
        $r = (new \App\Services\ExportPacienteService())->exportarPropio((int)$usuario['id']);
        if (!$r['success']) {
            $this->flash('error', $r['message']);
            $this->redirect('paciente/perfil');
            return;
        }
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="vitahome-mis-datos-' . date('Ymd') . '.json"');
        echo json_encode($r['data'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    /**
     * POST paciente/beneficiarios/crear
     */
    public function postBeneficiarioCrear(): void
    {
        $usuario = Session::getUser();
        $result = $this->perfilService->crearBeneficiario((int)$usuario['id'], $_POST);
        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('paciente/perfil');
    }

    /**
     * POST paciente/beneficiarios/toggle
     */
    public function postBeneficiarioToggle(): void
    {
        $usuario = Session::getUser();
        $beneficiarioId = (int)($_POST['id'] ?? 0);
        $result = $this->perfilService->toggleBeneficiario((int)$usuario['id'], $beneficiarioId);
        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('paciente/perfil');
    }

    /**
     * POST paciente/direcciones/crear
     */
    public function postDireccionCrear(): void
    {
        $usuario = Session::getUser();
        $result = $this->perfilService->crearDireccion((int)$usuario['id'], $_POST);
        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('paciente/perfil');
    }

    /**
     * POST paciente/direcciones/toggle
     */
    public function postDireccionToggle(): void
    {
        $usuario = Session::getUser();
        $direccionId = (int)($_POST['id'] ?? 0);
        $result = $this->perfilService->toggleDireccion((int)$usuario['id'], $direccionId);
        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('paciente/perfil');
    }

    /**
     * POST paciente/direcciones/principal
     */
    public function postDireccionPrincipal(): void
    {
        $usuario = Session::getUser();
        $direccionId = (int)($_POST['id'] ?? 0);
        $result = $this->perfilService->marcarDireccionPrincipal((int)$usuario['id'], $direccionId);
        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('paciente/perfil');
    }

    // ================================================================
    // Contactos de emergencia (P-1)
    // ================================================================

    public function postContactoCrear(): void
    {
        $usuario = Session::getUser();
        $result = $this->perfilService->crearContacto((int)$usuario['id'], $_POST);
        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('paciente/perfil');
    }

    public function postContactoEliminar(): void
    {
        $usuario = Session::getUser();
        $result = $this->perfilService->eliminarContacto((int)$usuario['id'], (int)($_POST['id'] ?? 0));
        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('paciente/perfil');
    }

    public function postContactoPrincipal(): void
    {
        $usuario = Session::getUser();
        $result = $this->perfilService->contactoPrincipal((int)$usuario['id'], (int)($_POST['id'] ?? 0));
        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('paciente/perfil');
    }

    // ================================================================
    // Aseguramiento declarativo (P-2)
    // ================================================================

    public function postAseguramientoDeclarar(): void
    {
        $usuario = Session::getUser();
        $servicio = new AseguramientoService();
        $pacienteId = $servicio->pacienteIdDeUsuario((int)$usuario['id']);

        $result = $pacienteId
            ? $servicio->declarar($pacienteId, (int)($_POST['aseguradora_id'] ?? 0),
                (string)($_POST['numero_afiliacion'] ?? ''), (int)$usuario['id'])
            : ['success' => false, 'message' => 'No se encontró tu perfil de paciente.'];

        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('paciente/perfil');
    }

    public function postAseguramientoRetirar(): void
    {
        $usuario = Session::getUser();
        $servicio = new AseguramientoService();
        $pacienteId = $servicio->pacienteIdDeUsuario((int)$usuario['id']);

        $result = $pacienteId
            ? $servicio->retirar($pacienteId, (int)($_POST['id'] ?? 0), (int)$usuario['id'])
            : ['success' => false, 'message' => 'No se encontró tu perfil de paciente.'];

        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('paciente/perfil');
    }

    // ================================================================
    // Familiares autorizados (P-4)
    // ================================================================

    public function postFamiliarAutorizar(): void
    {
        $usuario = Session::getUser();
        $pacienteId = (new AseguramientoService())->pacienteIdDeUsuario((int)$usuario['id']);
        $result = $pacienteId
            ? (new \App\Services\FamiliarAutorizadoService())->autorizar($pacienteId, $_POST, (int)$usuario['id'])
            : ['success' => false, 'message' => 'No se encontró tu perfil de paciente.'];
        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('paciente/perfil');
    }

    public function postFamiliarRevocar(): void
    {
        $usuario = Session::getUser();
        $pacienteId = (new AseguramientoService())->pacienteIdDeUsuario((int)$usuario['id']);
        $result = $pacienteId
            ? (new \App\Services\FamiliarAutorizadoService())->revocar($pacienteId, (int)($_POST['id'] ?? 0), (int)$usuario['id'])
            : ['success' => false, 'message' => 'No se encontró tu perfil de paciente.'];
        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('paciente/perfil');
    }
}
