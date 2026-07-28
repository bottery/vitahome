<?php

declare(strict_types=1);

namespace Core;

use RuntimeException;

/**
 * VitaHome MVP 1.0 — Motor de Vistas
 *
 * Renderiza archivos PHP ubicados en /views/ con soporte
 * para layouts, componentes, errores y escape XSS.
 *
 * Estructura oficial:
 *   views/
 *   ├── layouts/       → main.php, auth.php, email.php
 *   ├── components/    → navbar.php, sidebar.php, alert.php, modal.php, ...
 *   ├── errors/        → 403.php, 404.php, 405.php, 500.php
 *   ├── auth/          → login.php, registro.php, ...
 *   ├── paciente/      → dashboard.php, perfil.php, ...
 *   ├── profesional/   → dashboard.php, perfil.php, ...
 *   ├── coordinador/   → dashboard.php, ...
 *   └── admin/         → dashboard.php, ...
 *
 * Sistema de layouts:
 *   1. Se renderiza la vista hija → captura su output en $content
 *   2. Se renderiza el layout padre → recibe $content + $data
 *   3. El layout inserta $content con <?= $content ?>
 *
 * Escape XSS:
 *   Usar <?= \Core\View::e($variable) ?> en todas las vistas
 *   para escapar output dinámico. NUNCA usar <?= $variable ?> directo.
 *
 * Uso desde Controller:
 *   Core\View::render('paciente/dashboard', ['solicitudes' => $data], 'main');
 *
 * @package Core
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
class View
{
    /**
     * Ruta base al directorio de vistas.
     */
    private static string $viewsPath = '';

    /**
     * Directorio de layouts dentro de views.
     */
    private const LAYOUTS_DIR = 'layouts';

    /**
     * Directorio de componentes dentro de views.
     */
    private const COMPONENTS_DIR = 'components';

    /**
     * Directorio de páginas de error dentro de views.
     */
    private const ERRORS_DIR = 'errors';

    /**
     * Scripts por página registrados por las vistas.
     * Se acumulan durante el render de la vista hija y el layout
     * los imprime con renderScripts().
     *
     * @var string[]
     */
    private static array $pageScripts = [];

    // ================================================================
    // Renderizado Principal
    // ================================================================

    /**
     * Renderiza una vista con datos y layout opcional.
     *
     * @param string              $view   Ruta relativa a la vista (sin .php). Ej: 'paciente/dashboard'
     * @param array<string,mixed> $data   Variables disponibles en la vista
     * @param string              $layout Nombre del layout (sin .php). Ej: 'main', 'auth'. Vacío = sin layout.
     *
     * @return void Envía el output directamente al navegador
     *
     * @throws RuntimeException Si el archivo de vista no existe
     */
    public static function render(string $view, array $data = [], string $layout = ''): void
    {
        $viewPath = self::resolveViewPath($view);

        if (!file_exists($viewPath)) {
            throw new RuntimeException(
                "Vista no encontrada: {$view} (buscado en: {$viewPath})"
            );
        }

        // Renderizar la vista hija capturando su output
        $content = self::renderFile($viewPath, $data);

        // Si hay layout, renderizar el layout inyectando el contenido
        if (!empty($layout)) {
            $layoutPath = self::resolveLayoutPath($layout);

            if (!file_exists($layoutPath)) {
                throw new RuntimeException(
                    "Layout no encontrado: {$layout} (buscado en: {$layoutPath})"
                );
            }

            // El layout recibe $content + todos los $data
            $layoutData = array_merge($data, ['content' => $content]);
            $output = self::renderFile($layoutPath, $layoutData);
        } else {
            $output = $content;
        }

        echo $output;
    }

    /**
     * Renderiza una vista y retorna el HTML como string (sin enviar al navegador).
     *
     * Útil para renderizar emails, PDFs, o fragmentos para AJAX.
     *
     * @param string              $view   Ruta relativa a la vista
     * @param array<string,mixed> $data   Variables
     * @param string              $layout Layout opcional
     *
     * @return string HTML renderizado
     */
    public static function renderToString(string $view, array $data = [], string $layout = ''): string
    {
        ob_start();
        self::render($view, $data, $layout);
        return ob_get_clean() ?: '';
    }

    // ================================================================
    // Componentes
    // ================================================================

    /**
     * Renderiza un componente reutilizable.
     *
     * Los componentes viven en /views/components/.
     *
     * Uso dentro de una vista:
     *   <?= \Core\View::component('alert', ['type' => 'success', 'message' => '...']) ?>
     *
     * @param string              $name Nombre del componente (sin .php). Ej: 'alert', 'modal'
     * @param array<string,mixed> $data Variables del componente
     *
     * @return string HTML del componente renderizado
     *
     * @throws RuntimeException Si el componente no existe
     */
    public static function component(string $name, array $data = []): string
    {
        $componentPath = self::getViewsPath()
            . DIRECTORY_SEPARATOR . self::COMPONENTS_DIR
            . DIRECTORY_SEPARATOR . $name . '.php';

        if (!file_exists($componentPath)) {
            throw new RuntimeException(
                "Componente no encontrado: {$name} (buscado en: {$componentPath})"
            );
        }

        return self::renderFile($componentPath, $data);
    }

    // ================================================================
    // Páginas de Error
    // ================================================================

    /**
     * Renderiza una página de error desde views/errors/.
     *
     * Si la vista de error no existe, retorna HTML inline como fallback.
     *
     * @param int    $code    Código HTTP (403, 404, 405, 500)
     * @param string $message Mensaje de error
     *
     * @return string HTML de la página de error
     */
    public static function error(int $code, string $message = '', array $extraData = []): string
    {
        $errorPath = self::getViewsPath()
            . DIRECTORY_SEPARATOR . self::ERRORS_DIR
            . DIRECTORY_SEPARATOR . $code . '.php';

        if (file_exists($errorPath)) {
            $data = array_merge([
                'code'    => $code,
                'message' => $message,
            ], $extraData);
            return self::renderFile($errorPath, $data);
        }

        // Fallback: HTML inline si la vista de error no existe
        return self::fallbackErrorPage($code, $message);
    }

    // ================================================================
    // Escape XSS
    // ================================================================

    /**
     * Escapa una cadena para output seguro en HTML.
     *
     * DEBE usarse en TODA variable dinámica dentro de vistas:
     *   <?= \Core\View::e($usuario['nombre']) ?>
     *
     * @param mixed  $value   Valor a escapar (se convierte a string)
     * @param string $charset Charset (default: UTF-8)
     *
     * @return string Valor escapado seguro para HTML
     */
    public static function e(mixed $value, string $charset = 'UTF-8'): string
    {
        if ($value === null) {
            return '';
        }

        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, $charset);
    }

    /**
     * Escapa un valor para uso seguro dentro de atributos HTML.
     *
     * Uso: <input value="<?= \Core\View::eAttr($valor) ?>">
     *
     * @param mixed $value Valor a escapar
     *
     * @return string Valor escapado para atributos
     */
    public static function eAttr(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Escapa un valor para uso seguro en JavaScript inline.
     *
     * Uso: <script>var nombre = '<?= \Core\View::eJs($nombre) ?>';</script>
     *
     * @param mixed $value Valor a escapar
     *
     * @return string Valor escapado para JS
     */
    public static function eJs(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        return json_encode($value, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
    }

    // ================================================================
    // Helpers para Vistas
    // ================================================================

    /**
     * Genera una URL completa para una ruta interna.
     *
     * Uso: <a href="<?= \Core\View::url('paciente/dashboard') ?>">
     *
     * @param string $route Ruta interna
     *
     * @return string URL completa
     */
    public static function url(string $route): string
    {
        $appConfig = self::loadAppConfig();
        $baseUrl   = rtrim($appConfig['url'] ?? '', '/');

        // Soportar rutas con query params: "pagos/checkout?id=5"
        // → index.php?route=pagos%2Fcheckout&id=5
        $parts      = explode('?', ltrim($route, '/'), 2);
        $routePath  = $parts[0];
        $extraQuery = $parts[1] ?? '';

        $url = $baseUrl . '/index.php?route=' . urlencode($routePath);

        if ($extraQuery !== '') {
            $url .= '&' . $extraQuery;
        }

        return $url;
    }

    /**
     * Genera una URL para un asset estático.
     *
     * Uso: <link href="<?= \Core\View::asset('css/variables.css') ?>">
     *
     * @param string $path Ruta relativa al asset dentro de /public/assets/
     *
     * @return string URL completa del asset
     */
    public static function asset(string $path): string
    {
        $appConfig = self::loadAppConfig();
        $baseUrl   = rtrim($appConfig['url'] ?? '', '/');

        return $baseUrl . '/assets/' . ltrim($path, '/');
    }

    /**
     * Genera el campo CSRF para formularios.
     *
     * Atajo para no importar Core\Csrf directamente en vistas.
     *
     * Uso: <?= \Core\View::csrf() ?>
     *
     * @return string HTML del input hidden CSRF
     */
    public static function csrf(): string
    {
        return Csrf::tokenField();
    }

    /**
     * Verifica si el usuario actual tiene un rol específico.
     *
     * Útil para condicionales en vistas:
     *   <?php if (\Core\View::isRole(4)): ?> <!-- Solo admin -->
     *
     * @param int $rolId ID del rol
     *
     * @return bool
     */
    public static function isRole(int $rolId): bool
    {
        return Session::isRole($rolId);
    }

    /**
     * Retorna datos del usuario autenticado para uso en vistas.
     *
     * @param string $field   Campo específico (ej: 'nombre')
     * @param mixed  $default Valor por defecto
     *
     * @return mixed
     */
    public static function auth(string $field = '', mixed $default = null): mixed
    {
        if (empty($field)) {
            return Session::getUser();
        }

        return Session::getUserField($field, $default);
    }

    // ================================================================
    // Scripts por Página
    // ================================================================

    /**
     * Registra un script específico de la página actual.
     *
     * La vista hija se renderiza ANTES que el layout, por lo que los
     * scripts registrados aquí quedan disponibles cuando el layout
     * llama a renderScripts(). (Las variables locales de la vista,
     * como el antiguo $_scripts, mueren con su scope y nunca llegaban
     * al layout — este mecanismo estático lo reemplaza.)
     *
     * Uso en una vista:
     *   <?php \Core\View::addScript('js/patient.js'); ?>
     *
     * @param string $assetPath Ruta relativa dentro de /public/assets/ (ej: 'js/patient.js')
     */
    public static function addScript(string $assetPath): void
    {
        self::$pageScripts[] = $assetPath;
    }

    /**
     * Imprime las etiquetas <script> registradas y limpia la cola.
     *
     * Uso en el layout, antes de </body>:
     *   <?= \Core\View::renderScripts() ?>
     *
     * @return string HTML de los scripts por página
     */
    public static function renderScripts(): string
    {
        $html = '';
        foreach (array_unique(self::$pageScripts) as $path) {
            $html .= '<script src="' . self::e(self::asset($path)) . '"></script>' . PHP_EOL;
        }
        self::$pageScripts = [];
        return $html;
    }

    // ================================================================
    // Renderizado Interno
    // ================================================================

    /**
     * Renderiza un archivo PHP con output buffering.
     *
     * Extrae el array $data como variables locales disponibles
     * dentro del archivo incluido.
     *
     * @param string              $filePath Ruta absoluta al archivo PHP
     * @param array<string,mixed> $data     Variables a inyectar
     *
     * @return string Output capturado
     */
    private static function renderFile(string $filePath, array $data): string
    {
        // Extraer variables del array para el scope de la vista
        // $data = ['titulo' => 'Hola'] → $titulo = 'Hola'
        extract($data, EXTR_SKIP);

        ob_start();

        try {
            require $filePath;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        return ob_get_clean() ?: '';
    }

    // ================================================================
    // Resolución de Rutas
    // ================================================================

    /**
     * Resuelve la ruta absoluta de una vista.
     *
     * @param string $view Ruta relativa (ej: 'paciente/dashboard')
     *
     * @return string Ruta absoluta
     */
    private static function resolveViewPath(string $view): string
    {
        // Normalizar separadores
        $view = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $view);

        return self::getViewsPath() . DIRECTORY_SEPARATOR . $view . '.php';
    }

    /**
     * Resuelve la ruta absoluta de un layout.
     *
     * @param string $layout Nombre del layout (ej: 'main')
     *
     * @return string Ruta absoluta
     */
    private static function resolveLayoutPath(string $layout): string
    {
        return self::getViewsPath()
            . DIRECTORY_SEPARATOR . self::LAYOUTS_DIR
            . DIRECTORY_SEPARATOR . $layout . '.php';
    }

    /**
     * Retorna la ruta base al directorio /views/.
     *
     * @return string Ruta absoluta
     */
    private static function getViewsPath(): string
    {
        if (empty(self::$viewsPath)) {
            self::$viewsPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'views';
        }

        return self::$viewsPath;
    }

    /**
     * Permite sobreescribir la ruta de vistas (útil para testing).
     *
     * @param string $path Ruta absoluta al directorio de vistas
     *
     * @return void
     */
    public static function setViewsPath(string $path): void
    {
        self::$viewsPath = $path;
    }

    /**
     * Carga config/app.php.
     *
     * @return array<string,mixed>
     */
    private static function loadAppConfig(): array
    {
        static $config = null;

        if ($config === null) {
            $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';
            $config = file_exists($path) ? require $path : [];
        }

        return $config;
    }

    /**
     * Página de error HTML inline como fallback.
     *
     * Se usa solo cuando no existe el archivo views/errors/{code}.php.
     *
     * @param int    $code    Código HTTP
     * @param string $message Mensaje
     *
     * @return string HTML
     */
    private static function fallbackErrorPage(int $code, string $message): string
    {
        $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

        return <<<HTML
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Error {$code} — VitaHome</title>
            <style>
                body { font-family: system-ui, -apple-system, sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; background: #f8f9fa; color: #333; }
                .error { text-align: center; }
                .error h1 { font-size: 4rem; margin: 0; color: #dc3545; }
                .error p { font-size: 1.25rem; color: #666; }
            </style>
        </head>
        <body>
            <div class="error">
                <h1>{$code}</h1>
                <p>{$safeMessage}</p>
            </div>
        </body>
        </html>
        HTML;
    }
}
