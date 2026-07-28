<?php

declare(strict_types=1);

namespace App\Middleware;

/**
 * VitaHome MVP 1.0 — Middleware de Coordinador
 *
 * Restringe el acceso a rutas del Coordinador.
 * Permite usuarios con rol_id = 3 (Coordinador) y rol_id = 4 (Admin).
 * El Administrador hereda acceso a las rutas de coordinación.
 *
 * Roles del sistema:
 *   1 = Paciente
 *   2 = Profesional
 *   3 = Coordinador  ← este middleware
 *   4 = Administrador ← también permitido (superusuario)
 *
 * Prerequisito: AuthMiddleware debe ejecutarse antes.
 *
 * Uso en config/routes.php:
 *   'coordinador/asignar' => ['CoordinadorController', 'asignar', 'POST', ['auth', 'coordinador']],
 *
 * @package App\Middleware
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
class CoordinadorMiddleware extends RoleMiddleware
{
    /**
     * Roles permitidos: Coordinador y Administrador.
     *
     * @return array<int, int>
     */
    protected function allowedRoles(): array
    {
        return [3, 4];
    }
}
