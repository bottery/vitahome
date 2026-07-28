<?php

declare(strict_types=1);

namespace App\Middleware;

use Core\Session;
use Core\Response;
use Core\View;

/**
 * VitaHome MVP 1.0 — Middleware Base de Rol
 *
 * Clase abstracta que verifica si el usuario autenticado
 * tiene uno de los roles permitidos para acceder a la ruta.
 *
 * Cada middleware de rol específico extiende esta clase e
 * implementa allowedRoles() con los IDs correspondientes:
 *
 *   class AdminMiddleware extends RoleMiddleware {
 *       protected function allowedRoles(): array { return [4]; }
 *   }
 *
 *   class PacienteMiddleware extends RoleMiddleware {
 *       protected function allowedRoles(): array { return [1]; }
 *   }
 *
 *   class CoordinadorMiddleware extends RoleMiddleware {
 *       protected function allowedRoles(): array { return [3, 4]; }
 *   }
 *
 * Flujo:
 *   1. ¿Autenticado?           → NO → redirect login (delega a AuthMiddleware)
 *   2. ¿Rol está en permitidos? → NO → 403 Forbidden
 *   3. Todo OK                  → return true
 *
 * Nota: Este middleware asume que AuthMiddleware ya fue ejecutado
 *       antes en la cadena. En config/routes.php siempre poner
 *       'auth' antes del middleware de rol:
 *         ['auth', 'admin']    ✅ correcto
 *         ['admin']            ⚠️ inseguro
 *
 * @package App\Middleware
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
abstract class RoleMiddleware
{
    /**
     * Define los rol_id permitidos para esta ruta.
     *
     * @return array<int, int> Lista de IDs de rol permitidos
     */
    abstract protected function allowedRoles(): array;

    /**
     * Ejecuta la verificación de rol.
     *
     * @return bool true si el usuario tiene un rol permitido
     */
    public function handle(): bool
    {
        // Verificación defensiva: si no está autenticado, rechazar
        // (AuthMiddleware debería haberse ejecutado antes)
        if (!Session::isAuthenticated()) {
            Session::flash('error', 'Debe iniciar sesión.');
            $response = new Response();
            $response->redirect('auth/login');
            return false;
        }

        $rolId = Session::getRolId();

        // Verificar si el rol está en la lista permitida
        if ($rolId === null || !in_array($rolId, $this->allowedRoles(), true)) {
            $this->denyAccess();
            return false;
        }

        return true;
    }

    /**
     * Envía respuesta 403 Forbidden.
     *
     * AJAX recibe JSON, navegador recibe views/errors/403.php.
     *
     * @return void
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
