<?php

declare(strict_types=1);

/**
 * VitaHome MVP 1.0 — Configuración de Base de Datos
 *
 * Credenciales y opciones PDO para la conexión MySQL.
 * En producción (hosting compartido), actualizar driver, host,
 * database, username y password con los valores provistos por cPanel.
 *
 * @package Config
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */

return [

    // ──────────────────────────────────────────────
    // Conexión MySQL
    // ──────────────────────────────────────────────

    'driver'    => getenv('DB_DRIVER') ?: 'mysql',
    'host'      => getenv('DB_HOST') ?: 'localhost',
    'port'      => (int)(getenv('DB_PORT') ?: 3306),
    'database'  => getenv('DB_NAME') ?: 'vitahome_db',
    'username'  => getenv('DB_USER') ?: 'root',
    'password'  => getenv('DB_PASS') ?: '',
    'charset'   => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',

    // ──────────────────────────────────────────────
    // Opciones PDO
    // ──────────────────────────────────────────────
    // ERRMODE_EXCEPTION:  lanza excepciones en errores SQL
    // FETCH_ASSOC:        retorna arrays asociativos por defecto
    // EMULATE_PREPARES:   false = prepared statements nativos MySQL
    // ──────────────────────────────────────────────

    'options' => [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ],

];
