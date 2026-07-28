<?php

declare(strict_types=1);

/**
 * VitaHome MVP 1.0 — Configuración de Correo Electrónico
 *
 * Soporta dos drivers:
 *   - 'mail' : función mail() nativa de PHP (default, hosting compartido)
 *   - 'smtp' : conexión SMTP directa (más confiable, requiere datos del hosting)
 *
 * En producción, actualizar host, port, username y password
 * con los valores proporcionados por cPanel → Cuentas de correo.
 *
 * @package Config
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */

return [

    // ──────────────────────────────────────────────
    // Driver de envío
    // 'mail' = función mail() de PHP
    // 'smtp' = conexión SMTP directa
    // ──────────────────────────────────────────────

    'driver' => 'mail',

    // ──────────────────────────────────────────────
    // Configuración SMTP
    // (Solo aplica si driver = 'smtp')
    // ──────────────────────────────────────────────

    'smtp' => [
        'host'       => getenv('SMTP_HOST') ?: '',
        'port'       => (int)(getenv('SMTP_PORT') ?: 587),
        'username'   => getenv('SMTP_USER') ?: '',
        'password'   => getenv('SMTP_PASS') ?: '',
        'encryption' => getenv('SMTP_ENC') ?: 'tls',   // 'tls' o 'ssl'
        'timeout'    => 30,      // segundos
    ],

    // ──────────────────────────────────────────────
    // Remitente por defecto
    // ──────────────────────────────────────────────

    'from' => [
        'email' => 'no-reply@vitahome.com',
        'name'  => 'VitaHome',
    ],

    // ──────────────────────────────────────────────
    // Opciones generales
    // ──────────────────────────────────────────────

    'charset'    => 'UTF-8',
    'content_type' => 'text/html',

    // ──────────────────────────────────────────────
    // Reintentos en caso de fallo
    // ──────────────────────────────────────────────

    'max_retries' => 1,

];
