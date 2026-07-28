<?php

declare(strict_types=1);

namespace App\Middleware;

use Core\Session;
use Core\Response;
use App\Helpers\SessionHelper;

/**
 * VitaHome MVP 1.0 — Middleware de Invitado (Guest)
 *
 * Verifica que el usuario NO esté autenticado.
 * Se usa en rutas de login y registro para evitar que un
 * usuario ya autenticado vea esas páginas.
 *
 * Flujo:
 *   1. ¿Hay usuario en sesión? → SÍ → redirect a su dashboard
 *   2. No autenticado          → return true (continuar)
 *
 * Registrado en Router como alias 'guest'.
 *
 * Uso en config/routes.php:
 *   'auth/login'    => ['AuthController', 'loginForm', 'GET', ['guest']],
 *   'auth/registro' => ['AuthController', 'registroForm', 'GET', ['guest']],
 *
 * @package App\Middleware
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
class GuestMiddleware
{
    /**
     * Ejecuta la verificación de invitado.
     *
     * @return bool true si el usuario NO está autenticado, false si ya lo está
     */
    public function handle(): bool
    {
        // Si el usuario ya está autenticado, redirigir a su dashboard
        if (Session::isAuthenticated()) {
            $dashboardRoute = SessionHelper::getDashboardRoute();

            $response = new Response();
            $response->redirect($dashboardRoute);

            // No se alcanza, redirect hace exit
            return false;
        }

        return true;
    }
}
