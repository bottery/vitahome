<?php

declare(strict_types=1);

namespace App\Middleware;

/**
 * VitaHome MVP 1.0 — Middleware de Profesional
 *
 * Restringe el acceso a rutas exclusivas del Profesional de salud.
 * Solo permite usuarios con rol_id = 2.
 *
 * Roles del sistema:
 *   1 = Paciente
 *   2 = Profesional  ← este middleware
 *   3 = Coordinador
 *   4 = Administrador
 *
 * Prerequisito: AuthMiddleware debe ejecutarse antes.
 *
 * Uso en config/routes.php:
 *   'profesional/pacientes' => ['ProfesionalController', 'listar', 'GET', ['auth', 'profesional']],
 *
 * @package App\Middleware
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
class ProfesionalMiddleware extends RoleMiddleware
{
    /**
     * Roles permitidos: solo Profesional.
     *
     * @return array<int, int>
     */
    protected function allowedRoles(): array
    {
        return [2];
    }
}
