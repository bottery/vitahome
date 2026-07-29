<?php

declare(strict_types=1);

/**
 * VitaHome MVP 1.0 — Definición de Roles y Permisos
 *
 * Este archivo define la estructura de roles del sistema y sus
 * metadatos asociados. Los IDs deben coincidir exactamente con
 * los registrados en la tabla `roles` de la base de datos (seeds.sql).
 *
 * Nomenclatura de permisos en rutas:
 *   - Las rutas en config/routes.php usan la clave del rol como middleware
 *   - Ejemplo: ['auth', 'paciente'] → requiere AuthMiddleware + PacienteMiddleware
 *
 * @package Config
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */

return [

    // ================================================================
    // Definición de Roles
    // ID debe coincidir con tabla `roles` en BD
    // ================================================================

    'roles' => [

        'paciente' => [
            'id'          => 1,
            'nombre'      => 'paciente',
            'descripcion' => 'Usuario paciente que solicita servicios médicos',
            'dashboard'   => 'paciente/dashboard',
        ],

        'profesional' => [
            'id'          => 2,
            'nombre'      => 'profesional',
            'descripcion' => 'Profesional de salud que presta servicios',
            'dashboard'   => 'profesional/dashboard',
        ],

        'coordinador' => [
            'id'          => 3,
            'nombre'      => 'coordinador',
            'descripcion' => 'Coordinador que gestiona profesionales y verifica pagos',
            'dashboard'   => 'coordinador/dashboard',
        ],

        'admin' => [
            'id'          => 4,
            'nombre'      => 'admin',
            'descripcion' => 'Administrador con acceso total al sistema',
            'dashboard'   => 'admin/dashboard',
        ],

    ],

    // ================================================================
    // Mapeo rápido: rol_id => nombre del rol
    // Usado por los middleware para resolver el nombre desde la sesión
    // ================================================================

    'map_id_to_name' => [
        1 => 'paciente',
        2 => 'profesional',
        3 => 'coordinador',
        4 => 'admin',
        5 => 'superadministrador',
        6 => 'auditor',
        7 => 'contabilidad',
    ],

    // ================================================================
    // Mapeo rápido: rol_id => ruta del dashboard
    // Usado después del login para redirigir al dashboard correcto
    // ================================================================

    'map_id_to_dashboard' => [
        1 => 'paciente/dashboard',
        2 => 'profesional/agenda',
        3 => 'coordinador/dashboard',
        4 => 'admin/dashboard',
        6 => 'auditoria',
        7 => 'contabilidad/lotes',
    ],

    // ================================================================
    // Roles que pueden acceder al panel de administración
    // (coordinador tiene acceso parcial, admin tiene acceso total)
    // ================================================================

    'admin_roles' => [3, 4],

    // ================================================================
    // Roles que pueden crear profesionales
    // ================================================================

    'can_create_profesional' => [3, 4],

    // ================================================================
    // Roles que pueden verificar pagos
    // ================================================================

    'can_verify_payment' => [3, 4],

    // ================================================================
    // Roles que pueden responder tickets de soporte
    // ================================================================

    'can_respond_tickets' => [3, 4],

];
