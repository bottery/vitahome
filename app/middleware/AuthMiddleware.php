<?php

declare(strict_types=1);

namespace App\Middleware;

use Core\Session;
use Core\Response;
use Core\Database;

/**
 * VitaHome MVP 1.0 — Middleware de Autenticación
 *
 * Verifica que el usuario esté autenticado antes de acceder
 * a rutas protegidas. Valida sesión activa, fingerprint,
 * y que el usuario siga activo en la base de datos.
 *
 * Flujo:
 *   1. ¿Hay usuario en sesión? → NO → redirect auth/login
 *   2. ¿Fingerprint válido?    → NO → destroy sesión + redirect
 *   3. ¿Usuario activo en BD?  → NO → destroy sesión + redirect
 *   4. Todo OK                 → return true (continuar)
 *
 * BUG-005: Se agregó verificación de usuario activo en BD
 * para invalidar sesiones de usuarios desactivados por un admin.
 *
 * Registrado en Router como alias 'auth'.
 *
 * Uso en config/routes.php:
 *   'paciente/dashboard' => ['PacienteController', 'dashboard', 'GET', ['auth', 'paciente']],
 *
 * @package App\Middleware
 * @version 1.1.0
 * @author  Backend PHP VitaHome
 */
class AuthMiddleware
{
    /**
     * Ejecuta la verificación de autenticación.
     *
     * @return bool true si el usuario está autenticado, false si no
     */
    public function handle(): bool
    {
        // 1. Verificar que hay sesión de usuario activa
        if (!Session::isAuthenticated()) {
            $this->redirectToLogin('Debe iniciar sesión para acceder a esta página.');
            return false;
        }

        // 2. Validar fingerprint (anti session hijacking)
        if (!Session::validateFingerprint()) {
            Session::destroy();
            $this->redirectToLogin('Su sesión ha sido invalidada por seguridad.');
            return false;
        }

        // 3. BUG-005: Verificar que el usuario sigue activo en BD
        if (!$this->isUserStillActive()) {
            Session::destroy();
            $this->redirectToLogin('Su cuenta ha sido desactivada. Contacte al administrador.');
            return false;
        }

        // 4. I-2: la sesión debe seguir vigente en sesiones_activas —
        //    una sesión revocada (remota o administrativamente) muere aquí.
        if (!$this->isSessionStillValid()) {
            Session::destroy();
            $this->redirectToLogin('Esta sesión fue cerrada desde otro dispositivo o por seguridad.');
            return false;
        }

        return true;
    }

    /**
     * Valida la sesión contra el registro I-2 (y refresca actividad).
     * Fail-open ante errores de BD, como el resto del middleware.
     */
    private function isSessionStillValid(): bool
    {
        try {
            $userId = Session::getUserId();
            if ($userId === null) {
                return false;
            }
            return (new \App\Services\SesionService())->sesionVigente(
                (int)$userId,
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null
            );
        } catch (\Throwable) {
            return true;
        }
    }

    /**
     * Verifica que el usuario en sesión siga activo en la base de datos.
     *
     * Query ligero: solo consulta la columna `activo` por ID.
     * Retorna false si el usuario no existe o está inactivo.
     *
     * @return bool true si el usuario existe y está activo
     */
    private function isUserStillActive(): bool
    {
        $userId = Session::getUserId();

        if ($userId === null) {
            return false;
        }

        try {
            $db   = Database::getInstance();
            $stmt = $db->prepare('SELECT activo FROM usuarios WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $userId]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);

            if ($row === false) {
                return false; // Usuario no existe
            }

            return (bool) $row['activo'];
        } catch (\Throwable) {
            // Si la BD falla, permitir acceso (fail-open)
            // para no bloquear usuarios ante errores transitorios
            return true;
        }
    }

    /**
     * Redirige al login con un mensaje flash de error.
     *
     * @param string $message Mensaje para el usuario
     *
     * @return void
     */
    private function redirectToLogin(string $message): void
    {
        $isAjax = (
            (isset($_SERVER['HTTP_X_REQUESTED_WITH'])
                && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (isset($_SERVER['HTTP_ACCEPT'])
                && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
        );

        if ($isAjax) {
            http_response_code(401);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => false,
                'message' => $message,
                'redirect' => '?route=auth/login'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        Session::flash('error', $message);

        $response = new Response();
        $response->redirect('auth/login');
    }
}
