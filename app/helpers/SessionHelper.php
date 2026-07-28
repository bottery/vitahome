<?php

declare(strict_types=1);

namespace App\Helpers;

use Core\Session;

/**
 * VitaHome MVP 1.0 — Helper de Sesión y Autenticación
 *
 * Funciones utilitarias de alto nivel sobre Core\Session.
 * Resuelve dashboards por rol, valida permisos, y proporciona
 * atajos para operaciones frecuentes de autenticación.
 *
 * Core\Session maneja la mecánica de sesión (start, get, set, destroy).
 * Este helper maneja la lógica de aplicación sobre esos datos.
 *
 * @package App\Helpers
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
class SessionHelper
{
    /**
     * Configuración de roles cacheada.
     *
     * @var array<string,mixed>|null
     */
    private static ?array $rolesConfig = null;

    // ================================================================
    // Dashboard y Redirección por Rol
    // ================================================================

    /**
     * Retorna la ruta del dashboard según el rol del usuario autenticado.
     *
     * Lee config/roles.php['map_id_to_dashboard'].
     *
     * @return string Ruta del dashboard (ej: 'paciente/dashboard')
     */
    public static function getDashboardRoute(): string
    {
        $rolId  = Session::getRolId();
        $config = self::getRolesConfig();

        $map = $config['map_id_to_dashboard'] ?? [];

        return $map[$rolId] ?? 'auth/login';
    }

    /**
     * Retorna el nombre del rol del usuario autenticado.
     *
     * @return string Nombre del rol (ej: 'paciente', 'admin')
     */
    public static function getRoleName(): string
    {
        $rolId  = Session::getRolId();
        $config = self::getRolesConfig();

        $map = $config['map_id_to_name'] ?? [];

        return $map[$rolId] ?? 'desconocido';
    }

    // ================================================================
    // Verificación de Permisos
    // ================================================================

    /**
     * Verifica si el usuario actual puede acceder al panel admin.
     *
     * Roles permitidos: coordinador (3) y admin (4).
     *
     * @return bool
     */
    public static function canAccessAdmin(): bool
    {
        $config     = self::getRolesConfig();
        $adminRoles = $config['admin_roles'] ?? [3, 4];
        $rolId      = Session::getRolId();

        return $rolId !== null && in_array($rolId, $adminRoles, true);
    }

    /**
     * Verifica si el usuario actual puede crear profesionales.
     *
     * @return bool
     */
    public static function canCreateProfesional(): bool
    {
        return self::hasPermission('can_create_profesional');
    }

    /**
     * Verifica si el usuario actual puede verificar pagos.
     *
     * @return bool
     */
    public static function canVerifyPayment(): bool
    {
        return self::hasPermission('can_verify_payment');
    }

    /**
     * Verifica si el usuario actual puede responder tickets.
     *
     * @return bool
     */
    public static function canRespondTickets(): bool
    {
        return self::hasPermission('can_respond_tickets');
    }

    /**
     * Verifica un permiso genérico definido en config/roles.php.
     *
     * @param string $permissionKey Clave del permiso en config/roles.php
     *
     * @return bool
     */
    public static function hasPermission(string $permissionKey): bool
    {
        $config       = self::getRolesConfig();
        $allowedRoles = $config[$permissionKey] ?? [];
        $rolId        = Session::getRolId();

        return $rolId !== null && in_array($rolId, $allowedRoles, true);
    }

    // ================================================================
    // Verificación de Roles Específicos
    // ================================================================

    /**
     * Verifica si el usuario actual es paciente.
     *
     * @return bool
     */
    public static function isPaciente(): bool
    {
        return Session::isRole(1);
    }

    /**
     * Verifica si el usuario actual es profesional.
     *
     * @return bool
     */
    public static function isProfesional(): bool
    {
        return Session::isRole(2);
    }

    /**
     * Verifica si el usuario actual es coordinador.
     *
     * @return bool
     */
    public static function isCoordinador(): bool
    {
        return Session::isRole(3);
    }

    /**
     * Verifica si el usuario actual es admin.
     *
     * @return bool
     */
    public static function isAdmin(): bool
    {
        return Session::isRole(4);
    }

    // ================================================================
    // Datos del Usuario Autenticado
    // ================================================================

    /**
     * Retorna el nombre completo del usuario autenticado.
     *
     * @return string Nombre + Apellido, o cadena vacía
     */
    public static function fullName(): string
    {
        $nombre   = Session::getUserField('nombre', '');
        $apellido = Session::getUserField('apellido', '');

        $full = trim($nombre . ' ' . $apellido);

        return $full !== '' ? $full : 'Usuario';
    }

    /**
     * Retorna el email del usuario autenticado.
     *
     * @return string Email o cadena vacía
     */
    public static function email(): string
    {
        return (string) Session::getUserField('email', '');
    }

    /**
     * Retorna la ruta del avatar del usuario o un valor por defecto.
     *
     * @param string $default Ruta del avatar por defecto
     *
     * @return string
     */
    public static function avatar(string $default = 'assets/img/default-avatar.png'): string
    {
        $avatar = Session::getUserField('avatar');

        return !empty($avatar) ? (string) $avatar : $default;
    }

    // ================================================================
    // Datos para Login/Logout
    // ================================================================

    /**
     * Prepara los datos del usuario para almacenar en sesión.
     *
     * Filtra y normaliza los campos del array de usuario de BD
     * para almacenar solo lo necesario en la sesión.
     *
     * @param array<string,mixed> $dbUser Registro completo del usuario desde BD
     *
     * @return array<string,mixed> Datos filtrados para la sesión
     */
    public static function prepareSessionData(array $dbUser): array
    {
        return [
            'id'               => (int) ($dbUser['id'] ?? 0),
            'rol_id'           => (int) ($dbUser['rol_id'] ?? 0),
            'email'            => (string) ($dbUser['email'] ?? ''),
            'nombre'           => (string) ($dbUser['nombre'] ?? ''),
            'apellido'         => (string) ($dbUser['apellido'] ?? ''),
            'avatar'           => $dbUser['avatar'] ?? null,
            'email_verificado' => (bool) ($dbUser['email_verificado'] ?? false),
            'rol_nombre'       => (string) ($dbUser['rol_nombre'] ?? ''),
        ];
    }

    /**
     * Inicia la sesión del usuario después de un login exitoso.
     *
     * Combina Session::setUser() con la preparación de datos
     * y la resolución del dashboard.
     *
     * @param array<string,mixed> $dbUser Registro del usuario desde BD
     *
     * @return string Ruta del dashboard para redirección
     */
    public static function login(array $dbUser): string
    {
        $sessionData = self::prepareSessionData($dbUser);

        Session::setUser($sessionData);

        return self::getDashboardRoute();
    }

    /**
     * Cierra la sesión del usuario.
     *
     * @return void
     */
    public static function logout(): void
    {
        Session::destroy();
    }

    // ================================================================
    // Internos
    // ================================================================

    /**
     * Carga config/roles.php (con cache estático).
     *
     * @return array<string,mixed>
     */
    private static function getRolesConfig(): array
    {
        if (self::$rolesConfig === null) {
            $path = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'roles.php';

            self::$rolesConfig = file_exists($path) ? require $path : [];
        }

        return self::$rolesConfig;
    }
}
