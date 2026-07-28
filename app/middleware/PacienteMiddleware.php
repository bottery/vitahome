<?php

declare(strict_types=1);

namespace App\Middleware;

/**
 * VitaHome MVP 1.0 — Middleware de Paciente
 *
 * Restringe el acceso a rutas exclusivas del Paciente.
 * Solo permite usuarios con rol_id = 1.
 *
 * Roles del sistema:
 *   1 = Paciente  ← este middleware
 *   2 = Profesional
 *   3 = Coordinador
 *   4 = Administrador
 *
 * Prerequisito: AuthMiddleware debe ejecutarse antes.
 *
 * Uso en config/routes.php:
 *   'paciente/dashboard' => ['PacienteController', 'dashboard', 'GET', ['auth', 'paciente']],
 *
 * @package App\Middleware
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
class PacienteMiddleware extends RoleMiddleware
{
    /**
     * Roles permitidos: solo Paciente.
     *
     * @return array<int, int>
     */
    protected function allowedRoles(): array
    {
        return [1];
    }
}
