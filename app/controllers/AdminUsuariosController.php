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

            $this->view('admin/usuarios/show', [
                'pageTitle' => 'Detalle de Usuario — VitaHome',
                'usuario'   => $usuario,
            ]);
        } catch (Exception $e) {
            $this->redirectWith('admin/usuarios', 'error', $e->getMessage());
        }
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

        $this->view('admin/usuarios/crear', [
            'pageTitle'      => 'Crear Usuario — VitaHome',
            'title'          => 'Crear Usuario',
            'especialidades' => $especialidades,
            'modalidades'    => $modalidades,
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
