<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Session;
use App\Services\AdminUsuariosService;
use Exception;

/**
 * Controlador de Gestión de Usuarios (Slice 6.2)
 *
 * Delega la lógica de negocio a AdminUsuariosService y 
 * renderiza las vistas correspondientes o redirige.
 */
class AdminUsuariosController extends Controller
{
    private AdminUsuariosService $usuariosService;

    public function __construct()
    {
        parent::__construct();
        $this->usuariosService = new AdminUsuariosService();
    }

    /**
     * Muestra el listado de usuarios con paginación (DA-07).
     *
     * GET admin/usuarios
     */
    public function index(): void
    {
        $page  = (int) $this->get('page', 1);
        if ($page < 1) {
            $page = 1;
        }
        $limit = 20;

        $data = $this->usuariosService->getUsuariosPaginated($page, $limit);

        $this->view('admin/usuarios/index', [
            'pageTitle' => 'Gestión de Usuarios — VitaHome',
            'usuarios'  => $data,
        ]);
    }

    /**
     * Muestra el detalle de un usuario (Drawer/Vista de solo lectura - DA-04).
     *
     * GET admin/usuarios/ver?id=X
     */
    public function ver(): void
    {
        $id = (int) $this->get('id', 0);

        try {
            $usuario = $this->usuariosService->getUsuarioById($id);

            // P-3: estado administrativo del paciente (independiente de la cuenta)
            $estadoPaciente = null;
            $pacienteId = null;
            if ((int)($usuario['rol_id'] ?? 0) === 1) {
                $pacienteId = (int)\Core\Database::getInstance()
                    ->query("SELECT id FROM pacientes WHERE usuario_id = {$id} LIMIT 1")->fetchColumn();
                if ($pacienteId) {
                    $estadoPaciente = (new \App\Services\PacienteEstadoService())->estadoDe($pacienteId);
                }
            }

            $actor = \Core\Session::getUser();
            $auth = new \App\Services\AuthorizationService();
            $actorId = (int)$actor['id'];

            // I-2: estado de la CUENTA + sesiones vigentes del usuario
            $sesionSrv = new \App\Services\SesionService();

            $this->view('admin/usuarios/show', [
                'pageTitle'       => 'Detalle de Usuario — VitaHome',
                'usuario'         => $usuario,
                'paciente_id'     => $pacienteId,
                'estado_paciente' => $estadoPaciente,
                'puede_suspender_paciente' => $auth->can($actorId, 'patients.suspend'),
                'puede_eliminar_paciente'  => $auth->can($actorId, 'patients.delete'),
                'estado_cuenta'   => (new \App\Services\CuentaEstadoService())->estadoDe($id),
                'sesiones_vivas'  => $sesionSrv->contarVigentes($id),
                'puede_bloquear'  => $auth->can($actorId, 'users.block'),
                'puede_desbloquear' => $auth->can($actorId, 'users.unlock'),
                'puede_suspender_cuenta' => $auth->can($actorId, 'users.suspend'),
                'puede_activar_cuenta'   => $auth->can($actorId, 'users.activate'),
                'puede_revocar_sesiones' => $auth->can($actorId, 'sessions.revoke_any'),
            ]);
        } catch (Exception $e) {
            $this->redirectWith('admin/usuarios', 'error', $e->getMessage());
        }
    }

    /**
     * POST admin/pacientes/estado — P-3 (02 §6): suspender/activar/
     * eliminar lógico, siempre con motivo (validado en el servicio).
     */
    public function postEstadoPaciente(): void
    {
        $actor = \Core\Session::getUser();
        $r = (new \App\Services\PacienteEstadoService())->cambiarEstado(
            (int)($_POST['paciente_id'] ?? 0),
            (string)($_POST['estado'] ?? ''),
            (string)($_POST['motivo'] ?? ''),
            (int)$actor['id']
        );
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('admin/usuarios/ver?id=' . (int)($_POST['usuario_id'] ?? 0));
    }

    /**
     * GET admin/pacientes/exportar?id= — P-5: export administrativo
     * (patients.export crítico, validado en el servicio, auditado).
     */
    public function exportarPaciente(): void
    {
        $actorId = (int) Session::getUserId();
        $pacienteId = (int) $this->get('id', 0);
        $r = (new \App\Services\ExportPacienteService())->exportarComoAdmin($pacienteId, $actorId);
        if (!$r['success']) {
            $this->redirectWith('admin/usuarios', 'error', $r['message']);
            return;
        }
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="vitahome-paciente-' . $pacienteId . '-' . date('Ymd') . '.json"');
        echo json_encode($r['data'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    /**
     * POST admin/pacientes/observaciones — P-5: notas operativas
     * internas (patients.edit_admin_notes, jamás contenido clínico).
     */
    public function postObservaciones(): void
    {
        $actorId = (int) Session::getUserId();
        $pacienteId = (int)($_POST['paciente_id'] ?? 0);
        if (!(new \App\Services\AuthorizationService())->can($actorId, 'patients.edit_admin_notes')) {
            $this->redirectWith('admin/usuarios', 'error', 'Editar observaciones exige patients.edit_admin_notes.');
            return;
        }
        $texto = trim((string)($_POST['observaciones'] ?? ''));
        \Core\Database::getInstance()
            ->prepare("UPDATE pacientes SET observaciones_administrativas = :obs WHERE id = :id")
            ->execute([':obs' => $texto !== '' ? mb_substr($texto, 0, 2000) : null, ':id' => $pacienteId]);
        (new \App\Models\Auditoria())->log($actorId, 'editar_observaciones_admin', 'pacientes', $pacienteId,
            null, ['longitud' => mb_strlen($texto)], $_SERVER['REMOTE_ADDR'] ?? null, null);
        $this->flash('success', 'Observaciones administrativas guardadas.');
        $this->redirect('admin/usuarios/ver?id=' . (int)($_POST['usuario_id'] ?? 0));
    }

    /**
     * POST admin/usuarios/estado-cuenta — I-2 (01 §7): máquina de
     * estados de la CUENTA (permiso por estado validado en servicio).
     */
    public function postEstadoCuenta(): void
    {
        $actorId = (int) Session::getUserId();
        $usuarioId = (int)($_POST['usuario_id'] ?? 0);
        $r = (new \App\Services\CuentaEstadoService())->cambiarEstado(
            $usuarioId,
            (string)($_POST['estado'] ?? ''),
            (string)($_POST['motivo'] ?? ''),
            $actorId
        );
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('admin/usuarios/ver?id=' . $usuarioId);
    }

    /**
     * POST admin/usuarios/revocar-sesiones — I-2: tumba todas las
     * sesiones vivas del usuario (sessions.revoke_any en servicio).
     */
    public function postRevocarSesiones(): void
    {
        $actorId = (int) Session::getUserId();
        $usuarioId = (int)($_POST['usuario_id'] ?? 0);
        $r = (new \App\Services\SesionService())->revocarTodasDe($usuarioId, $actorId);
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('admin/usuarios/ver?id=' . $usuarioId);
    }

    /**
     * Formulario de alta de usuario interno (profesional / coordinador).
     *
     * GET admin/usuarios/crear
     */
    public function showCrear(): void
    {
        $db = \Core\Database::getInstance();
        $especialidades = $db->query("SELECT id, nombre FROM especialidades ORDER BY nombre")->fetchAll(\PDO::FETCH_ASSOC);
        $modalidades    = $db->query("SELECT id, nombre FROM modalidades ORDER BY id")->fetchAll(\PDO::FETCH_ASSOC);

        // Qué roles puede otorgar este actor (coordinador: solo profesional)
        $rolesPermitidos = $this->usuariosService->rolesQuePuedeCrear((int) Session::getUserId());

        $this->view('admin/usuarios/crear', [
            'pageTitle'       => 'Crear Usuario — VitaHome',
            'title'           => 'Crear Usuario',
            'especialidades'  => $especialidades,
            'modalidades'     => $modalidades,
            'rolesPermitidos' => $rolesPermitidos,
        ]);
    }

    /**
     * Alta de usuario interno con contraseña temporal.
     *
     * POST admin/usuarios/crear
     */
    public function crear(): void
    {
        $adminId = Session::getUserId();
        $ip      = $_SERVER['REMOTE_ADDR'] ?? null;

        try {
            $res = $this->usuariosService->crearUsuario($_POST, $adminId, $ip);

            $mensaje = "Usuario creado exitosamente. Contraseña temporal: {$res['password_temporal']} — "
                     . "cópiala ahora y compártela de forma segura; no se mostrará de nuevo.";
            $this->redirectWith("admin/usuarios/ver?id={$res['usuario_id']}", 'success', $mensaje);
        } catch (Exception $e) {
            $this->redirectWith('admin/usuarios/crear', 'error', $e->getMessage());
        }
    }

    /**
     * Alterna el estado activo/inactivo de un usuario (DA-02).
     *
     * POST admin/usuarios/toggle
     */
    public function toggleStatus(): void
    {
        $id      = (int) $this->post('id', 0);
        $adminId = Session::getUserId();
        $ip      = $_SERVER['REMOTE_ADDR'] ?? null;

        try {
            $nuevoEstado = $this->usuariosService->toggleStatus($id, $adminId, $ip);
            
            $mensaje = $nuevoEstado ? 'Usuario activado exitosamente.' : 'Usuario desactivado exitosamente.';
            $this->redirectWith("admin/usuarios/ver?id={$id}", 'success', $mensaje);
        } catch (Exception $e) {
            // Manejar HTTP 409 (Conflict) implícitamente o renderizar flash error
            if ($e->getCode() === 409) {
                http_response_code(409);
            }
            $this->redirectWith("admin/usuarios/ver?id={$id}", 'error', $e->getMessage());
        }
    }

    /**
     * Restablecimiento seguro de contraseña (DA-01).
     *
     * POST admin/usuarios/reset
     */
    public function resetPassword(): void
    {
        $id      = (int) $this->post('id', 0);
        $adminId = Session::getUserId();
        $ip      = $_SERVER['REMOTE_ADDR'] ?? null;

        try {
            $tempPassword = $this->usuariosService->resetPassword($id, $adminId, $ip);
            
            // La contraseña se muestra únicamente esta vez por mensaje flash (DA-01)
            $mensaje = "Contraseña restablecida exitosamente. La nueva contraseña temporal es: {$tempPassword} — ¡cópiela ahora, no se mostrará de nuevo!";
            $this->redirectWith("admin/usuarios/ver?id={$id}", 'success', $mensaje);
        } catch (Exception $e) {
            $this->redirectWith("admin/usuarios/ver?id={$id}", 'error', $e->getMessage());
        }
    }
}
