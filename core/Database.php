<?php

declare(strict_types=1);

namespace Core;

use PDO;
use PDOException;
use RuntimeException;

/**
 * VitaHome MVP 1.0 — Singleton de Conexión PDO
 *
 * Gestiona una única instancia PDO para toda la aplicación.
 * Lee la configuración desde config/database.php.
 *
 * Características:
 *   - Singleton thread-safe (una sola conexión por request)
 *   - Prepared statements nativos (EMULATE_PREPARES = false)
 *   - Charset utf8mb4 con collation utf8mb4_unicode_ci
 *   - ERRMODE_EXCEPTION para manejo explícito de errores
 *   - Compatible con MySQL 8+ y hosting compartido
 *
 * Uso:
 *   $pdo = Core\Database::getInstance();
 *   $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = :id");
 *
 * @package Core
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
class Database
{
    /**
     * Instancia única de PDO.
     */
    private static ?PDO $instance = null;

    /**
     * Configuración de BD cargada desde config/database.php.
     *
     * @var array<string, mixed>
     */
    private static array $config = [];

    /**
     * Constructor privado — impide instanciación directa.
     */
    private function __construct()
    {
    }

    /**
     * Previene clonación del singleton.
     */
    private function __clone()
    {
    }

    /**
     * RF-03: Previene deserialización del singleton.
     *
     * @throws RuntimeException Siempre
     */
    public function __wakeup(): void
    {
        throw new RuntimeException('No se permite deserializar el Singleton de Database.');
    }

    /**
     * Retorna la instancia única de PDO.
     *
     * En la primera llamada, carga la configuración y crea la conexión.
     * Las llamadas posteriores retornan la misma instancia.
     *
     * @return PDO Instancia de conexión PDO activa
     *
     * @throws RuntimeException Si el archivo de configuración no existe
     * @throws PDOException     Si la conexión a MySQL falla
     */
    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            self::loadConfig();
            self::connect();
        }

        return self::$instance;
    }

    /**
     * Carga la configuración desde config/database.php.
     *
     * @return void
     *
     * @throws RuntimeException Si el archivo no existe o no retorna un array
     */
    private static function loadConfig(): void
    {
        $configPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';

        if (!file_exists($configPath)) {
            throw new RuntimeException(
                "Archivo de configuración de base de datos no encontrado: {$configPath}"
            );
        }

        $config = require $configPath;

        if (!is_array($config)) {
            throw new RuntimeException(
                'config/database.php debe retornar un array.'
            );
        }

        self::$config = $config;
    }

    /**
     * Crea la conexión PDO con la configuración cargada.
     *
     * DSN: mysql:host={host};port={port};dbname={database};charset={charset}
     *
     * Después de conectar, ejecuta:
     *   SET NAMES {charset} COLLATE {collation}
     *
     * @return void
     *
     * @throws PDOException Si la conexión falla
     */
    private static function connect(): void
    {
        $driver    = self::$config['driver']    ?? 'mysql';
        $host      = self::$config['host']      ?? 'localhost';
        $port      = self::$config['port']      ?? 3306;
        $database  = self::$config['database']  ?? '';
        $username  = self::$config['username']  ?? '';
        $password  = self::$config['password']  ?? '';
        $charset   = self::$config['charset']   ?? 'utf8mb4';
        $collation = self::$config['collation'] ?? 'utf8mb4_unicode_ci';
        $options   = self::$config['options']   ?? [];

        // Opciones por defecto si no se especifican en config
        $defaultOptions = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $pdoOptions = $options + $defaultOptions;

        $dsn = sprintf(
            '%s:host=%s;port=%d;dbname=%s;charset=%s',
            $driver,
            $host,
            $port,
            $database,
            $charset
        );

        try {
            self::$instance = new PDO($dsn, $username, $password, $pdoOptions);

            // Forzar charset y collation a nivel de conexión
            self::$instance->exec(
                sprintf("SET NAMES '%s' COLLATE '%s'", $charset, $collation)
            );

            // Timezone Colombia
            self::$instance->exec("SET time_zone = '-05:00'");

        } catch (PDOException $e) {
            // En producción, no exponer detalles de conexión
            $debug = self::isDebug();

            throw new PDOException(
                $debug
                    ? 'Error de conexión a BD: ' . $e->getMessage()
                    : 'Error de conexión a base de datos. Contacte al administrador.',
                (int) $e->getCode(),
                $e
            );
        }
    }

    /**
     * Verifica si el modo debug está activo.
     *
     * @return bool
     */
    private static function isDebug(): bool
    {
        $appConfigPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';

        if (!file_exists($appConfigPath)) {
            return false;
        }

        $appConfig = require $appConfigPath;

        return (bool) ($appConfig['debug'] ?? false);
    }

    /**
     * Destruye la conexión PDO.
     *
     * Útil para tests o para forzar una reconexión.
     *
     * @return void
     */
    public static function destroy(): void
    {
        self::$instance = null;
        self::$config   = [];
    }
}
