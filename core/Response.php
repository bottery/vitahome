<?php

declare(strict_types=1);

namespace Core;

/**
 * VitaHome MVP 1.0 — Abstracción del Response HTTP
 *
 * Centraliza el envío de respuestas HTTP: headers, status codes,
 * JSON, redirecciones y descargas de archivos.
 *
 * Todas las respuestas del sistema deben pasar por esta clase
 * para garantizar consistencia en headers y formatos.
 *
 * Uso:
 *   $response = new Core\Response();
 *   $response->json(['success' => true, 'data' => $usuarios]);
 *   $response->redirect('paciente/dashboard');
 *
 * @package Core
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
class Response
{
    /**
     * Código de estado HTTP.
     */
    private int $statusCode = 200;

    /**
     * Headers HTTP pendientes de enviar.
     *
     * @var array<string, string>
     */
    private array $headers = [];

    // ================================================================
    // Status Code
    // ================================================================

    /**
     * Establece el código de estado HTTP.
     *
     * @param int $code Código HTTP (200, 301, 302, 400, 401, 403, 404, 500, etc.)
     *
     * @return self Fluent interface
     */
    public function setStatusCode(int $code): self
    {
        $this->statusCode = $code;
        return $this;
    }

    /**
     * Retorna el código de estado HTTP actual.
     *
     * @return int
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    // ================================================================
    // Headers
    // ================================================================

    /**
     * Agrega un header HTTP a la respuesta.
     *
     * @param string $name  Nombre del header
     * @param string $value Valor del header
     *
     * @return self Fluent interface
     */
    public function setHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    /**
     * Envía todos los headers pendientes y el status code.
     *
     * @return void
     */
    private function sendHeaders(): void
    {
        if (headers_sent()) {
            return;
        }

        http_response_code($this->statusCode);

        foreach ($this->headers as $name => $value) {
            header("{$name}: {$value}");
        }
    }

    // ================================================================
    // Respuestas JSON
    // ================================================================

    /**
     * Envía una respuesta JSON y termina la ejecución.
     *
     * @param mixed $data       Datos a serializar como JSON
     * @param int   $statusCode Código HTTP (default: el establecido previamente)
     *
     * @return never
     */
    public function json(mixed $data, int $statusCode = 0): never
    {
        if ($statusCode > 0) {
            $this->statusCode = $statusCode;
        }

        $this->setHeader('Content-Type', 'application/json; charset=UTF-8');
        $this->setHeader('Cache-Control', 'no-cache, no-store, must-revalidate');

        $this->sendHeaders();

        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        exit;
    }

    /**
     * Envía una respuesta JSON de éxito estandarizada.
     *
     * Formato: {"success": true, "message": "...", "data": {...}}
     *
     * @param string      $message    Mensaje de éxito
     * @param mixed       $data       Datos adicionales
     * @param int         $statusCode Código HTTP (default: 200)
     *
     * @return never
     */
    public function jsonSuccess(string $message = 'Operación exitosa', mixed $data = null, int $statusCode = 200): never
    {
        $response = [
            'success' => true,
            'message' => $message,
        ];

        if ($data !== null) {
            $response['data'] = $data;
        }

        $this->json($response, $statusCode);
    }

    /**
     * Envía una respuesta JSON de error estandarizada.
     *
     * Formato: {"success": false, "message": "...", "errors": [...]}
     *
     * @param string            $message    Mensaje de error
     * @param int               $statusCode Código HTTP (default: 400)
     * @param array<int,string> $errors     Lista de errores específicos
     *
     * @return never
     */
    public function jsonError(string $message = 'Error en la solicitud', int $statusCode = 400, array $errors = []): never
    {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if (!empty($errors)) {
            $response['errors'] = $errors;
        }

        $this->json($response, $statusCode);
    }

    // ================================================================
    // Redirecciones
    // ================================================================

    /**
     * Redirige a una ruta interna del sistema.
     *
     * Construye la URL completa usando APP_URL de config/app.php.
     *
     * @param string $route      Ruta interna (ej: 'paciente/dashboard')
     * @param int    $statusCode Código HTTP de redirección (302 o 301)
     *
     * @return never
     */
    public function redirect(string $route, int $statusCode = 302): never
    {
        $appConfig = $this->loadAppConfig();
        $baseUrl   = rtrim($appConfig['url'] ?? '', '/');

        // Separar ruta base de query params adicionales
        // Ej: "admin/usuarios/ver?id=15" → ruta="admin/usuarios/ver", extra="id=15"
        $parts     = explode('?', $route, 2);
        $routePath = $parts[0];
        $extraQuery = $parts[1] ?? '';

        $url = $baseUrl . '/index.php?route=' . urlencode($routePath);

        if ($extraQuery !== '') {
            $url .= '&' . $extraQuery;
        }

        $this->statusCode = $statusCode;
        $this->setHeader('Location', $url);
        $this->sendHeaders();

        exit;
    }

    /**
     * Redirige a una URL absoluta externa.
     *
     * @param string $url        URL completa
     * @param int    $statusCode Código HTTP de redirección (302 o 301)
     *
     * @return never
     */
    public function redirectUrl(string $url, int $statusCode = 302): never
    {
        $this->statusCode = $statusCode;
        $this->setHeader('Location', $url);
        $this->sendHeaders();

        exit;
    }

    /**
     * Redirige a la página anterior (HTTP_REFERER).
     *
     * Si no hay referer, redirige a la ruta por defecto.
     *
     * @return never
     */
    public function back(): never
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '';

        if (!empty($referer)) {
            $this->redirectUrl($referer);
        }

        $appConfig   = $this->loadAppConfig();
        $defaultRoute = $appConfig['default_route'] ?? 'auth/login';

        $this->redirect($defaultRoute);
    }

    // ================================================================
    // Respuestas HTML
    // ================================================================

    /**
     * Envía contenido HTML y termina la ejecución.
     *
     * @param string $html       Contenido HTML
     * @param int    $statusCode Código HTTP
     *
     * @return never
     */
    public function html(string $html, int $statusCode = 200): never
    {
        $this->statusCode = $statusCode;
        $this->setHeader('Content-Type', 'text/html; charset=UTF-8');
        $this->sendHeaders();

        echo $html;

        exit;
    }

    // ================================================================
    // Errores HTTP
    // ================================================================

    /**
     * Envía un error 403 Forbidden.
     *
     * @param string $message Mensaje de error
     *
     * @return never
     */
    public function forbidden(string $message = 'Acceso denegado'): never
    {
        if ($this->isAjax()) {
            $this->jsonError($message, 403);
        }

        $this->html($this->errorPage(403, $message), 403);
    }

    /**
     * Envía un error 404 Not Found.
     *
     * @param string $message Mensaje de error
     *
     * @return never
     */
    public function notFound(string $message = 'Página no encontrada'): never
    {
        if ($this->isAjax()) {
            $this->jsonError($message, 404);
        }

        $this->html($this->errorPage(404, $message), 404);
    }

    /**
     * Envía un error 500 Internal Server Error.
     *
     * @param string $message Mensaje de error
     *
     * @return never
     */
    public function serverError(string $message = 'Error interno del servidor'): never
    {
        if ($this->isAjax()) {
            $this->jsonError($message, 500);
        }

        $this->html($this->errorPage(500, $message), 500);
    }

    // ================================================================
    // Descargas
    // ================================================================

    /**
     * Envía un archivo para descarga.
     *
     * @param string $filePath Ruta absoluta al archivo
     * @param string $fileName Nombre para la descarga (si vacío, usa el original)
     *
     * @return never
     */
    public function download(string $filePath, string $fileName = ''): never
    {
        if (!file_exists($filePath)) {
            $this->notFound('Archivo no encontrado');
        }

        if (empty($fileName)) {
            $fileName = basename($filePath);
        }

        $this->statusCode = 200;
        $this->setHeader('Content-Type', 'application/octet-stream');
        $this->setHeader('Content-Disposition', 'attachment; filename="' . $fileName . '"');
        $this->setHeader('Content-Length', (string) filesize($filePath));
        $this->setHeader('Cache-Control', 'no-cache, must-revalidate');

        $this->sendHeaders();

        readfile($filePath);

        exit;
    }

    // ================================================================
    // Internos
    // ================================================================

    /**
     * Verifica si el request actual es AJAX.
     *
     * @return bool
     */
    private function isAjax(): bool
    {
        if (
            isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
        ) {
            return true;
        }

        if (
            isset($_SERVER['HTTP_ACCEPT'])
            && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false
        ) {
            return true;
        }

        return false;
    }

    /**
     * Genera una página HTML de error minimalista.
     *
     * Sin dependencias de templates/layouts.
     * Se reemplazará por vistas propias cuando se construyan.
     *
     * @param int    $code    Código HTTP
     * @param string $message Mensaje de error
     *
     * @return string HTML de la página de error
     */
    private function errorPage(int $code, string $message): string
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

    /**
     * Carga config/app.php.
     *
     * @return array<string, mixed>
     */
    private function loadAppConfig(): array
    {
        $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';

        if (!file_exists($path)) {
            return [];
        }

        return require $path;
    }
}
