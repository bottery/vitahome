<?php

/**
 * VitaHome MVP 1.0 — Front Controller
 *
 * Punto de entrada único de la aplicación.
 * Todas las peticiones HTTP pasan por este archivo.
 *
 * Flujo:
 *   1. Cargar Autoloader (require_once, sin namespace)
 *   2. Registrar autoloader PSR-4
 *   3. Ejecutar Core\App::run()
 *      → boot (constantes, config, entorno, sesión, CSRF)
 *      → dispatch (Router → Middleware → Controller)
 *
 * URL de acceso:
 *   Desarrollo: http://localhost/VitaHome/public/index.php?route=auth/login
 *   Producción: https://dominio.com/index.php?route=auth/login
 *
 * @package Public
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */

// ================================================================
// 1. Cargar Autoloader manualmente (antes de cualquier clase)
// ================================================================

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'Autoloader.php';

// ================================================================
// 2. Registrar autoloader PSR-4
// ================================================================

Core\Autoloader::register();

// ================================================================
// 3. Arrancar la aplicación
// ================================================================

Core\App::run();
