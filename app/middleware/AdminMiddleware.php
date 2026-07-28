<?php

declare(strict_types=1);

namespace App\Middleware;

/**
 * VitaHome MVP 1.0 — Middleware de Administrador
 *
 * Restringe el acceso a rutas exclusivas del Administrador.
 * Solo permite usuarios con rol_id = 4.
 *
 * Roles del sistema:
 *   1 = Paciente
 *   2 = Profesional
 *   3 = Coordinador
 *   4 = Administrador  ← este middleware
 *
 * Prerequisito: AuthMiddleware debe ejecutarse antes.
 *
 * Uso en config/routes.php:
 *   'admin/dashboard' => ['AdminController', 'dashboard', 'GET', ['auth', 'admin']],
 *
 * @package App\Middleware
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
class AdminMiddleware extends RoleMiddleware
{
    /**
     * Roles permitidos: solo Administrador.
     *
     * @return array<int, int>
     */
    protected function allowedRoles(): array
    {
        return [4];
    }
}
