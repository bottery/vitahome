<?php

declare(strict_types=1);

namespace App\Middleware;

use Core\Csrf;
use Core\Session;
use Core\Response;
use Core\View;

/**
 * VitaHome MVP 1.0 — Middleware de Protección CSRF
 *
 * Valida el token CSRF en requests que modifican estado
 * (POST, PUT, PATCH, DELETE). Los métodos de solo lectura
 * (GET, HEAD, OPTIONS) se excluyen de la validación.
 *
 * Flujo:
 *   1. ¿Método es GET/HEAD/OPTIONS? → return true (sin validar)
 *   2. ¿Token CSRF válido?          → return true (continuar)
 *   3. Token inválido + AJAX        → JSON 403
 *   4. Token inválido + navegador   → flash error + redirect back
 *
 * Registro en Router como alias 'csrf'.
 *
 * Uso en config/routes.php:
 *   'auth/login-post' => ['AuthController', 'login', 'POST', ['csrf']],
 *
 * @package App\Middleware
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
class CsrfMiddleware
{
    /**
     * Métodos HTTP que NO requieren validación CSRF.
     *
     * @var array<int, string>
     */
    private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    /**
     * Ejecuta la validación CSRF.
     *
     * @return bool true si la validación pasa o no aplica, false si se rechazó
     */
    public function handle(): bool
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        // Métodos seguros: no requieren token CSRF
        if (in_array($method, self::SAFE_METHODS, true)) {
            return true;
        }

        // Validar token CSRF para métodos que modifican estado
        if (Csrf::isValid()) {
            return true;
        }

        // Token inválido — rechazar el request
        $this->denyRequest();

        return false;
    }

    /**
     * Rechaza el request por token CSRF inválido.
     *
     * AJAX → respuesta JSON 403.
     * Navegador → flash de error + redirect a la página anterior.
     *
     * @return void
     */
    private function denyRequest(): void
    {
        $message = 'Token de seguridad inválido o expirado. Por favor, recargue la página e intente de nuevo.';

        // Detectar si es una petición AJAX/fetch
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
                'message' => $message,
                'error'   => 'csrf_invalid',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Navegador: flash de error y redirigir a la página anterior
        Session::flash('error', $message);

        $response = new Response();
        $response->back();
    }
}
