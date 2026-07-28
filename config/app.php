<?php

declare(strict_types=1);

/**
 * VitaHome MVP 1.0 — Configuración General de la Aplicación
 *
 * Este archivo define todas las constantes y parámetros globales
 * del sistema. Los valores aquí deben coincidir con los registrados
 * en la tabla `configuracion` de la base de datos.
 *
 * @package Config
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */

return [

    // ──────────────────────────────────────────────
    // Identidad de la Aplicación
    // ──────────────────────────────────────────────

    'name'    => 'VitaHome',
    'version' => '1.0.0',
    'locale'  => 'es_CO',
    'charset' => 'UTF-8',

    // ──────────────────────────────────────────────
    // URLs y Rutas
    // ──────────────────────────────────────────────

    'url'           => 'http://localhost/VitaHome/public',
    'default_route' => 'auth/login',

    // ──────────────────────────────────────────────
    // Entorno
    // ──────────────────────────────────────────────
    // BUG-002: debug deshabilitado por defecto.
    // Se activa solo si:
    //   - Variable de entorno VITAHOME_DEBUG=1, o
    //   - El servidor es localhost (desarrollo local)
    // ──────────────────────────────────────────────

    'debug'    => false,
    'timezone' => 'America/Bogota',

    // ──────────────────────────────────────────────
    // Moneda
    // ──────────────────────────────────────────────

    'moneda'       => 'COP',
    'pais_default' => 'Colombia',

    // ──────────────────────────────────────────────
    // Seguridad — Contraseñas
    // ──────────────────────────────────────────────

    'bcrypt_cost' => 12,

    // ──────────────────────────────────────────────
    // Seguridad — Rate Limiting (Login)
    // ──────────────────────────────────────────────

    'login_max_attempts'    => 5,
    'login_lockout_minutes' => 15,

    // ──────────────────────────────────────────────
    // Sesión
    // ──────────────────────────────────────────────

    'session' => [
        'name'            => 'VITAHOME_SESSION',
        'lifetime'        => 7200,      // 2 horas en segundos
        // BUG-002: cookie_secure detecta automáticamente HTTPS
        'cookie_secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                             || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'),
        'cookie_httponly'  => true,
        'cookie_samesite' => 'Strict',
        'cookie_path'     => '/',
    ],

    // ──────────────────────────────────────────────
    // Límites Operativos
    // (Coinciden con tabla `configuracion` en BD)
    // ──────────────────────────────────────────────

    'max_beneficiarios_paciente'    => 10,
    'max_direcciones_paciente'      => 5,
    'max_calificaciones_pendientes' => 3,

    // ──────────────────────────────────────────────
    // Pagos — Transferencia bancaria (verificación manual)
    // El paciente transfiere a esta cuenta y sube el comprobante;
    // un coordinador lo verifica manualmente desde la Bandeja.
    // ──────────────────────────────────────────────

    'banco' => [
        'entidad'      => 'Bancolombia',
        'tipo_cuenta'  => 'Cuenta de Ahorros',
        'numero'       => '123-456789-00',
        'titular'      => 'VitaHome S.A.S.',
        'nit'          => '901.234.567-8',
    ],

    // ──────────────────────────────────────────────
    // Archivos — Upload
    // ──────────────────────────────────────────────

    'upload' => [
        'max_size_mb'    => 5,
        'max_size_bytes' => 5 * 1024 * 1024,  // 5 MB
        'allowed_mimes'  => [
            'image/jpeg',
            'image/png',
            'image/webp',
            'application/pdf',
        ],
        'allowed_extensions' => ['jpg', 'jpeg', 'png', 'webp', 'pdf'],
    ],

    // ──────────────────────────────────────────────
    // Agenda
    // ──────────────────────────────────────────────

    'duracion_slot_default'     => 60,   // minutos
    'horas_minimas_cancelacion' => 24,   // horas antes de la cita

    // ──────────────────────────────────────────────
    // Logs
    // ──────────────────────────────────────────────

    'log_file' => 'storage/logs/app.log',

];
