<?php

declare(strict_types=1);

namespace App\Middleware;

use Core\Session;
use Core\Response;
use Core\View;
use App\Services\AuthorizationService;

/**
 * VitaHome — Middleware de Permiso (RBAC)
 * ============================================================
 * Dominio 01, Fase I-1. Reemplaza gradualmente a los middleware
 * de rol: la ruta declara el permiso concreto que exige.
 *
 * Uso en config/routes.php (conviviendo con los alias de rol):
 *   'admin/usuarios' => ['AdminUsuariosController', 'index', 'GET', ['auth', 'can:users.view']],
 *
 * Resolución delegada íntegramente a AuthorizationService
 * (denegar > conceder > rol > default-deny).
 *
 * Prerequisito: 'auth' debe ir antes en la cadena.
 */
class PermissionMiddleware
{
    private string $permiso;

    public function __construct(string $permiso)
    {
        $this->permiso = $permiso;
    }

    public function handle(): bool
    {
        if (!Session::isAuthenticated()) {
            Session::flash('error', 'Debe iniciar sesión.');
            (new Response())->redirect('auth/login');
            return false;
        }

        $usuarioId = (int) Session::getUserId();

        if (!(new AuthorizationService())->can($usuarioId, $this->permiso)) {
            $this->denyAccess();
            return false;
        }

        return true;
    }

    /**
     * 403: JSON para AJAX, vista de error para navegador
     * (mismo comportamiento que RoleMiddleware).
     */
    private function denyAccess(): void
    {
        $isAjax = (
            (isset($_SERVER['HTTP_X_REQUESTED_WITH'])
                && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (isset($_SERVER['HTTP_ACCEPT'])
                && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
        );

        if ($isAjax) {
            http_response_code(403);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => false,
                'message' => 'No tiene permisos para acceder a este recurso.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        http_response_code(403);
        echo View::error(403, 'No tiene permisos para acceder a este recurso.');
        exit;
    }
}
