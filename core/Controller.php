<?php

declare(strict_types=1);

namespace Core;

/**
 * VitaHome MVP 1.0 — Controlador Base
 *
 * Clase abstracta que todos los controladores de App\Controllers\
 * deben extender. Proporciona acceso centralizado a Request,
 * Response, Session, Csrf y View.
 *
 * Estructura de vistas oficial:
 *   views/layouts/      → main.php, auth.php, email.php
 *   views/components/   → navbar.php, sidebar.php, alert.php, ...
 *   views/errors/       → 403.php, 404.php, 405.php, 500.php
 *   views/{modulo}/     → dashboard.php, perfil.php, ...
 *
 * Patrón:
 *   Controller (este) → Service → Model → PDO → MySQL
 *
 * Reglas:
 *   - Sin lógica SQL en controllers (delegar a Services/Models)
 *   - Sin HTML en controllers (delegar a View::render)
 *   - Métodos delgados: validar input, llamar service, retornar respuesta
 *   - Sin echo directo — usar view(), json(), redirect()
 *
 * @package Core
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
abstract class Controller
{
    /**
     * Instancia del Request HTTP actual.
     */
    protected Request $request;

    /**
     * Instancia del Response HTTP.
     */
    protected Response $response;

    /**
     * Constructor — inicializa Request y Response.
     *
     * Los controladores hijos pueden sobreescribir el constructor
     * pero DEBEN llamar a parent::__construct().
     */
    public function __construct()
    {
        $this->request  = new Request();
        $this->response = new Response();
    }

    // ================================================================
    // Vistas (views/)
    // ================================================================

    /**
     * Renderiza una vista con datos y layout opcional.
     *
     * Busca en: views/{$view}.php
     * Layout:  views/layouts/{$layout}.php
     *
     * @param string              $view   Ruta relativa a la vista (ej: 'paciente/dashboard')
     * @param array<string,mixed> $data   Variables para la vista
     * @param string              $layout Layout a usar (ej: 'main', 'auth'). Vacío = sin layout.
     *
     * @return void
     */
    protected function view(string $view, array $data = [], string $layout = 'main'): void
    {
        // Inyectar datos comunes a todas las vistas
        $data = array_merge($this->getSharedViewData(), $data);

        View::render($view, $data, $layout);
    }

    /**
     * Renderiza una página de error desde views/errors/.
     *
     * @param int    $code    Código HTTP (403, 404, 405, 500)
     * @param string $message Mensaje de error
     *
     * @return never
     */
    protected function viewError(int $code, string $message = ''): never
    {
        http_response_code($code);
        echo View::error($code, $message);
        exit;
    }

    /**
     * Retorna datos que se comparten con TODAS las vistas.
     *
     * @return array<string,mixed>
     */
    private function getSharedViewData(): array
    {
        return [
            '_user'      => Session::getUser(),
            '_rol_id'    => Session::getRolId(),
            '_flashes'   => Session::getAllFlash(),
            '_csrf'      => Csrf::tokenField(),
            '_csrf_meta' => Csrf::tokenMeta(),
        ];
    }

    // ================================================================
    // Respuestas JSON
    // ================================================================

    /**
     * Envía una respuesta JSON genérica.
     *
     * @param mixed $data       Datos a serializar
     * @param int   $statusCode Código HTTP
     *
     * @return never
     */
    protected function json(mixed $data, int $statusCode = 200): never
    {
        $this->response->json($data, $statusCode);
    }

    /**
     * Envía una respuesta JSON de éxito.
     *
     * @param string $message    Mensaje
     * @param mixed  $data       Datos adicionales
     * @param int    $statusCode Código HTTP
     *
     * @return never
     */
    protected function jsonSuccess(string $message = 'Operación exitosa', mixed $data = null, int $statusCode = 200): never
    {
        $this->response->jsonSuccess($message, $data, $statusCode);
    }

    /**
     * Envía una respuesta JSON de error.
     *
     * @param string            $message    Mensaje
     * @param int               $statusCode Código HTTP
     * @param array<int,string> $errors     Errores específicos
     *
     * @return never
     */
    protected function jsonError(string $message = 'Error', int $statusCode = 400, array $errors = []): never
    {
        $this->response->jsonError($message, $statusCode, $errors);
    }

    // ================================================================
    // Redirecciones
    // ================================================================

    /**
     * Redirige a una ruta interna.
     *
     * @param string $route      Ruta (ej: 'paciente/dashboard')
     * @param int    $statusCode Código HTTP (302 o 301)
     *
     * @return never
     */
    protected function redirect(string $route, int $statusCode = 302): never
    {
        $this->response->redirect($route, $statusCode);
    }

    /**
     * Redirige a la página anterior.
     *
     * @return never
     */
    protected function back(): never
    {
        $this->response->back();
    }

    /**
     * Redirige con un mensaje flash.
     *
     * @param string $route   Ruta destino
     * @param string $type    Tipo de flash ('success', 'error', 'warning', 'info')
     * @param string $message Mensaje
     *
     * @return never
     */
    protected function redirectWith(string $route, string $type, string $message): never
    {
        Session::flash($type, $message);
        $this->redirect($route);
    }

    // ================================================================
    // Lectura de Input
    // ================================================================

    /**
     * Obtiene un valor de POST o GET (prioridad POST).
     *
     * @param string $key     Nombre del parámetro
     * @param mixed  $default Valor por defecto
     *
     * @return mixed
     */
    protected function input(string $key, mixed $default = null): mixed
    {
        return $this->request->input($key, $default);
    }

    /**
     * Obtiene un valor de POST.
     *
     * @param string $key     Nombre del parámetro
     * @param mixed  $default Valor por defecto
     *
     * @return mixed
     */
    protected function post(string $key, mixed $default = null): mixed
    {
        return $this->request->post($key, $default);
    }

    /**
     * Obtiene un valor de GET.
     *
     * @param string $key     Nombre del parámetro
     * @param mixed  $default Valor por defecto
     *
     * @return mixed
     */
    protected function get(string $key, mixed $default = null): mixed
    {
        return $this->request->get($key, $default);
    }

    /**
     * Obtiene todos los datos POST.
     *
     * @return array<string,mixed>
     */
    protected function allPost(): array
    {
        return $this->request->allPost();
    }

    /**
     * Obtiene datos de un archivo subido.
     *
     * @param string $key Nombre del campo file
     *
     * @return array<string,mixed>|null
     */
    protected function file(string $key): ?array
    {
        return $this->request->file($key);
    }

    /**
     * Verifica si hay un archivo subido.
     *
     * @param string $key Nombre del campo file
     *
     * @return bool
     */
    protected function hasFile(string $key): bool
    {
        return $this->request->hasFile($key);
    }

    // ================================================================
    // Verificación de Método HTTP
    // ================================================================

    /**
     * Verifica si el request es POST.
     *
     * @return bool
     */
    protected function isPost(): bool
    {
        return $this->request->isPost();
    }

    /**
     * Verifica si el request es AJAX.
     *
     * @return bool
     */
    protected function isAjax(): bool
    {
        return $this->request->isAjax();
    }

    // ================================================================
    // Sesión y Autenticación
    // ================================================================

    /**
     * Establece un mensaje flash en la sesión.
     *
     * @param string $type    Tipo ('success', 'error', 'warning', 'info')
     * @param string $message Mensaje
     *
     * @return void
     */
    protected function flash(string $type, string $message): void
    {
        Session::flash($type, $message);
    }

    /**
     * Retorna los datos del usuario autenticado.
     *
     * @return array<string,mixed>|null
     */
    protected function user(): ?array
    {
        return Session::getUser();
    }

    /**
     * Retorna el ID del usuario autenticado.
     *
     * @return int|null
     */
    protected function userId(): ?int
    {
        return Session::getUserId();
    }

    /**
     * Retorna el rol_id del usuario autenticado.
     *
     * @return int|null
     */
    protected function rolId(): ?int
    {
        return Session::getRolId();
    }

    /**
     * Verifica si el usuario tiene un rol específico.
     *
     * @param int $rolId ID del rol
     *
     * @return bool
     */
    protected function isRole(int $rolId): bool
    {
        return Session::isRole($rolId);
    }

    // ================================================================
    // Errores HTTP
    // ================================================================

    /**
     * Envía error 403 Forbidden usando views/errors/403.php.
     *
     * @param string $message Mensaje
     *
     * @return never
     */
    protected function forbidden(string $message = 'Acceso denegado'): never
    {
        if ($this->isAjax()) {
            $this->jsonError($message, 403);
        }

        $this->viewError(403, $message);
    }

    /**
     * Envía error 404 Not Found usando views/errors/404.php.
     *
     * @param string $message Mensaje
     *
     * @return never
     */
    protected function notFound(string $message = 'Recurso no encontrado'): never
    {
        if ($this->isAjax()) {
            $this->jsonError($message, 404);
        }

        $this->viewError(404, $message);
    }

    // ================================================================
    // Utilidades
    // ================================================================

    /**
     * Retorna la IP del cliente.
     *
     * @return string
     */
    protected function clientIp(): string
    {
        return $this->request->ip();
    }
}
