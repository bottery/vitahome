<?php

declare(strict_types=1);

namespace Core;

/**
 * VitaHome MVP 1.0 — Bootstrap de la Aplicación
 *
 * Punto de entrada lógico del sistema. Inicializa todos los
 * componentes del Core en el orden correcto y despacha el request.
 *
 * Estructura de vistas oficial:
 *   views/
 *   ├── layouts/       → main.php, auth.php, email.php
 *   ├── components/    → navbar.php, sidebar.php, alert.php, ...
 *   ├── errors/        → 403.php, 404.php, 405.php, 500.php
 *   ├── auth/          → login.php, registro.php, ...
 *   ├── paciente/      → dashboard.php, perfil.php, ...
 *   ├── profesional/   → dashboard.php, perfil.php, ...
 *   ├── coordinador/   → dashboard.php, ...
 *   └── admin/         → dashboard.php, ...
 *
 * Secuencia de arranque:
 *   1. Definir constantes de rutas (ROOT_PATH, VIEWS_PATH → views/)
 *   2. Registrar Autoloader PSR-4
 *   3. Configurar entorno (timezone, errores, charset)
 *   4. Iniciar Session
 *   5. Generar token CSRF
 *   6. Crear Router y despachar
 *
 * Invocado desde:
 *   public/index.php → require Autoloader → Core\App::run()
 *
 * @package Core
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
class App
{
    /**
     * Indica si la aplicación ya fue inicializada.
     */
    private static bool $booted = false;

    /**
     * Configuración de la aplicación.
     *
     * @var array<string, mixed>
     */
    private static array $config = [];

    // ================================================================
    // Punto de Entrada
    // ================================================================

    /**
     * Ejecuta la aplicación completa.
     *
     * Este método se llama una sola vez desde public/index.php.
     * Realiza todo el bootstrap e inmediatamente despacha el request.
     *
     * @return void
     */
    public static function run(): void
    {
        self::boot();
        self::dispatch();
    }

    // ================================================================
    // Bootstrap
    // ================================================================

    /**
     * Inicializa todos los componentes del sistema.
     *
     * Idempotente: si ya se ejecutó, no hace nada.
     *
     * @return void
     */
    public static function boot(): void
    {
        if (self::$booted) {
            return;
        }

        // 1. Definir constantes de rutas
        self::defineConstants();

        // 2. Cargar configuración
        self::loadConfig();

        // 3. Configurar entorno
        self::configureEnvironment();

        // 4. Configurar manejo de errores
        self::configureErrorHandling();

        // 5. Iniciar sesión
        Session::start();

        // 6. Generar token CSRF (si no existe)
        Csrf::generate();

        // 7. Cargar Registro de Eventos
        if (file_exists(ROOT_PATH . '/app/events.php')) {
            require_once ROOT_PATH . '/app/events.php';
        }

        self::$booted = true;
    }

    // ================================================================
    // Despacho
    // ================================================================

    /**
     * Crea el Router y despacha el request actual.
     *
     * @return void
     */
    private static function dispatch(): void
    {
        try {
            $router = new Router();
            $router->dispatch();
        } catch (\Throwable $e) {
            self::handleException($e);
        }
    }

    // ================================================================
    // Constantes
    // ================================================================

    /**
     * Define las constantes de rutas del proyecto.
     *
     * VIEWS_PATH apunta a /views/ (estructura oficial VitaHome).
     *
     * @return void
     */
    private static function defineConstants(): void
    {
        // Ruta raíz del proyecto (un nivel arriba de /core/)
        if (!defined('ROOT_PATH')) {
            define('ROOT_PATH', dirname(__DIR__));
        }

        if (!defined('APP_PATH')) {
            define('APP_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'app');
        }

        if (!defined('CONFIG_PATH')) {
            define('CONFIG_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'config');
        }

        if (!defined('CORE_PATH')) {
            define('CORE_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'core');
        }

        if (!defined('PUBLIC_PATH')) {
            define('PUBLIC_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'public');
        }

        if (!defined('STORAGE_PATH')) {
            define('STORAGE_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'storage');
        }

        // Estructura oficial: views/ (NO templates/)
        if (!defined('VIEWS_PATH')) {
            define('VIEWS_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'views');
        }
    }

    // ================================================================
    // Configuración
    // ================================================================

    /**
     * Carga config/app.php.
     *
     * @return void
     */
    private static function loadConfig(): void
    {
        $configPath = CONFIG_PATH . DIRECTORY_SEPARATOR . 'app.php';

        if (file_exists($configPath)) {
            self::$config = require $configPath;
        }
    }

    /**
     * Configura el entorno PHP.
     *
     * @return void
     */
    private static function configureEnvironment(): void
    {
        // Timezone
        $timezone = self::$config['timezone'] ?? 'America/Bogota';
        date_default_timezone_set($timezone);

        // Charset de salida
        $charset = self::$config['charset'] ?? 'UTF-8';
        mb_internal_encoding($charset);

        if (!headers_sent()) {
            header("Content-Type: text/html; charset={$charset}");
        }

        // Locale
        $locale = self::$config['locale'] ?? 'es_CO';
        setlocale(LC_ALL, $locale . '.UTF-8', $locale, 'es_ES.UTF-8', 'es_ES');
    }

    /**
     * Configura el manejo de errores según el modo debug.
     *
     * @return void
     */
    private static function configureErrorHandling(): void
    {
        $debug = (bool) (self::$config['debug'] ?? false);

        if ($debug) {
            // Desarrollo: mostrar todos los errores
            error_reporting(E_ALL);
            ini_set('display_errors', '1');
            ini_set('display_startup_errors', '1');
        } else {
            // Producción: ocultar errores, solo loguear
            error_reporting(E_ALL);
            ini_set('display_errors', '0');
            ini_set('display_startup_errors', '0');
            ini_set('log_errors', '1');

            $logFile = self::$config['log_file'] ?? 'storage/logs/app.log';
            $logPath = ROOT_PATH . DIRECTORY_SEPARATOR . $logFile;

            // Crear directorio de logs si no existe
            $logDir = dirname($logPath);
            if (!is_dir($logDir)) {
                mkdir($logDir, 0755, true);
            }

            ini_set('error_log', $logPath);
        }

        // Registrar handler global de excepciones no capturadas
        set_exception_handler([self::class, 'handleException']);

        // Registrar handler de errores fatales
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    // ================================================================
    // Manejo de Errores
    // ================================================================

    /**
     * Maneja excepciones no capturadas.
     *
     * En debug: muestra detalles del error.
     * En producción: views/errors/500.php + log del error.
     *
     * @param \Throwable $e Excepción capturada
     *
     * @return void
     */
    public static function handleException(\Throwable $e): void
    {
        // El RecoveryService encapsula toda la logica de Safe Return y Clasificación
        \App\Services\RecoveryService::handle($e);
    }

    /**
     * Maneja errores fatales en el shutdown.
     *
     * @return void
     */
    public static function handleShutdown(): void
    {
        $error = error_get_last();

        if ($error !== null && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_PARSE], true)) {
            self::handleException(new \ErrorException(
                $error['message'],
                0,
                $error['type'],
                $error['file'],
                $error['line']
            ));
        }
    }

    // ================================================================
    // Acceso a Configuración
    // ================================================================

    /**
     * Retorna un valor de la configuración de la aplicación.
     *
     * @param string $key     Clave de configuración
     * @param mixed  $default Valor por defecto
     *
     * @return mixed
     */
    public static function config(string $key, mixed $default = null): mixed
    {
        return self::$config[$key] ?? $default;
    }

    /**
     * Verifica si la aplicación está en modo debug.
     *
     * @return bool
     */
    public static function isDebug(): bool
    {
        return (bool) (self::$config['debug'] ?? false);
    }

    // ================================================================
    // Páginas de Error (Debug)
    // ================================================================

    /**
     * Página de error detallada para desarrollo.
     *
     * Solo se usa en modo debug. En producción se usa views/errors/500.php.
     *
     * @param \Throwable $e Excepción
     *
     * @return string HTML
     */
    private static function debugErrorPage(\Throwable $e): string
    {
        $class   = htmlspecialchars(get_class($e), ENT_QUOTES, 'UTF-8');
        $message = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        $file    = htmlspecialchars($e->getFile(), ENT_QUOTES, 'UTF-8');
        $line    = $e->getLine();
        $trace   = htmlspecialchars($e->getTraceAsString(), ENT_QUOTES, 'UTF-8');

        return <<<HTML
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Error — VitaHome (Debug)</title>
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body { font-family: 'Segoe UI', system-ui, sans-serif; background: #1a1a2e; color: #eee; min-height: 100vh; padding: 2rem; }
                .container { max-width: 900px; margin: 0 auto; }
                .header { background: #e94560; color: #fff; padding: 1.5rem 2rem; border-radius: 8px 8px 0 0; }
                .header h1 { font-size: 1.25rem; font-weight: 600; }
                .header .class { opacity: 0.8; font-size: 0.875rem; margin-top: 0.25rem; }
                .body { background: #16213e; padding: 2rem; border-radius: 0 0 8px 8px; }
                .field { margin-bottom: 1.5rem; }
                .field label { display: block; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: #a0a0b0; margin-bottom: 0.5rem; }
                .field .value { font-family: 'Cascadia Code', 'Fira Code', monospace; font-size: 0.875rem; background: #0f3460; padding: 1rem; border-radius: 4px; overflow-x: auto; white-space: pre-wrap; word-break: break-all; }
                .trace { font-size: 0.8rem; line-height: 1.6; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>{$message}</h1>
                    <div class="class">{$class}</div>
                </div>
                <div class="body">
                    <div class="field">
                        <label>Archivo</label>
                        <div class="value">{$file}:{$line}</div>
                    </div>
                    <div class="field">
                        <label>Stack Trace</label>
                        <div class="value trace">{$trace}</div>
                    </div>
                </div>
            </div>
        </body>
        </html>
        HTML;
    }
}
