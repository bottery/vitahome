<?php

declare(strict_types=1);

namespace Core;

/**
 * VitaHome MVP 1.0 — PSR-4 Autoloader Manual
 *
 * Registra un autoloader que mapea namespaces a directorios del proyecto.
 * No requiere Composer. Compatible con hosting compartido.
 *
 * Namespaces registrados:
 *   Core\            → /core/
 *   App\Controllers\ → /app/controllers/
 *   App\Models\      → /app/models/
 *   App\Services\    → /app/services/
 *   App\Middleware\  → /app/middleware/
 *   App\Helpers\     → /app/helpers/
 *
 * Uso:
 *   require_once __DIR__ . '/core/Autoloader.php';
 *   Core\Autoloader::register();
 *
 * @package Core
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
class Autoloader
{
    /**
     * Ruta raíz del proyecto (directorio que contiene /core, /app, /config, etc.)
     */
    private static string $basePath = '';

    /**
     * Mapa de prefijos de namespace a directorios relativos.
     * El orden importa: se evalúan de más específico a más general.
     *
     * @var array<string, string>
     */
    private static array $namespaceMap = [
        'App\\Controllers\\' => 'app/controllers',
        'App\\Models\\'      => 'app/models',
        'App\\Services\\'    => 'app/services',
        'App\\Middleware\\'  => 'app/middleware',
        'App\\Helpers\\'     => 'app/helpers',
        'Core\\'             => 'core',
    ];

    /**
     * Registra el autoloader en la pila de SPL.
     *
     * Debe llamarse una única vez desde bootstrap.php ANTES
     * de usar cualquier clase con namespace.
     *
     * @return void
     */
    public static function register(): void
    {
        self::$basePath = dirname(__DIR__);

        spl_autoload_register([self::class, 'loadClass']);
    }

    /**
     * Intenta cargar una clase dado su Fully Qualified Class Name (FQCN).
     *
     * Recorre el mapa de namespaces buscando coincidencia por prefijo.
     * Si encuentra el archivo correspondiente, lo incluye.
     *
     * @param string $className FQCN de la clase (ej: 'Core\Database')
     * @return void
     */
    public static function loadClass(string $className): void
    {
        foreach (self::$namespaceMap as $prefix => $directory) {
            // Verificar si el className comienza con este prefijo
            if (strpos($className, $prefix) !== 0) {
                continue;
            }

            // Extraer la parte del nombre después del prefijo
            $relativeClass = substr($className, strlen($prefix));

            // Convertir namespace separators a directory separators
            $relativeClass = str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass);

            // Construir la ruta completa del archivo
            $filePath = self::$basePath
                . DIRECTORY_SEPARATOR
                . $directory
                . DIRECTORY_SEPARATOR
                . $relativeClass
                . '.php';

            // Si el archivo existe, incluirlo
            if (file_exists($filePath)) {
                require_once $filePath;
                return;
            }
        }
    }

    /**
     * Retorna la ruta raíz del proyecto.
     *
     * Útil para que otras clases del Core resuelvan rutas
     * sin depender de constantes globales.
     *
     * @return string Ruta absoluta al directorio raíz del proyecto
     */
    public static function getBasePath(): string
    {
        return self::$basePath;
    }
}
