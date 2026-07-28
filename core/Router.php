<?php

declare(strict_types=1);

namespace Core;

use RuntimeException;

/**
 * VitaHome MVP 1.0 — Router (Despachador de Rutas)
 *
 * Resuelve la ruta solicitada, ejecuta la cadena de middleware
 * y despacha al controlador correspondiente.
 *
 * Routing basado en query string para compatibilidad con hosting compartido:
 *   GET /index.php?route=modulo/accion
 *
 * Flujo:
 *   1. Leer $_GET['route'] (default: config app.default_route)
 *   2. Buscar en config/routes.php
 *   3. Validar método HTTP (GET/POST)
 *   4. Ejecutar middleware en orden
 *   5. Instanciar controller
 *   6. Llamar action
 *
 * Errores HTTP renderizados desde views/errors/:
 *   - 404 → views/errors/404.php
 *   - 405 → views/errors/405.php
 *
 * @package Core
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
class Router
{
    /**
     * Mapa de rutas cargado de config/routes.php.
     *
     * @var array<string, array{0: string, 1: string, 2: string, 3: array<int,string>}>
     */
    private array $routes = [];

    /**
     * Instancia de Request.
     */
    private Request $request;

    /**
     * Ruta por defecto si no se especifica ninguna.
     */
    private string $defaultRoute = 'auth/login';

    /**
     * Namespace base para controladores.
     */
    private const CONTROLLER_NAMESPACE = 'App\\Controllers\\';

    /**
     * Namespace base para middleware.
     */
    private const MIDDLEWARE_NAMESPACE = 'App\\Middleware\\';

    /**
     * Mapeo de alias de middleware a nombres de clase.
     *
     * @var array<string, string>
     */
    private array $middlewareMap = [
        'auth'         => 'AuthMiddleware',
        'guest'        => 'GuestMiddleware',
        'csrf'         => 'CsrfMiddleware',
        'admin'        => 'AdminMiddleware',
        'coordinador'  => 'CoordinadorMiddleware',
        'profesional'  => 'ProfesionalMiddleware',
        'paciente'     => 'PacienteMiddleware',
        'safe_nav'     => 'SafeNavigationMiddleware',
    ];

    /**
     * Constructor — carga rutas y configuración.
     */
    public function __construct()
    {
        $this->request = new Request();

        $this->loadRoutes();
        $this->loadDefaultRoute();
    }

    // ================================================================
    // Despacho Principal
    // ================================================================

    /**
     * Despacha el request actual al controlador correspondiente.
     *
     * Soporta dos formatos de clave en config/routes.php:
     *   - 'method:ruta' → solo coincide con ese método HTTP
     *     Ej: 'post:auth/login' solo responde a POST
     *   - 'ruta'         → coincide con cualquier método (se valida en [2])
     *     Ej: 'test/hello' responde según el método definido en [2]
     *
     * Prioridad: method:ruta > ruta
     *
     * @return void
     */
    public function dispatch(): void
    {
        // 1. Obtener la ruta solicitada y el método HTTP
        $route  = $this->resolveRoute();
        $method = strtolower($this->request->method());

        // 2. Buscar ruta con prefijo de método primero, luego genérica
        $methodRoute = $method . ':' . $route;

        if (isset($this->routes[$methodRoute])) {
            // Ruta específica por método — no requiere validación de método
            $routeConfig    = $this->routes[$methodRoute];
            $skipMethodCheck = true;
        } elseif (isset($this->routes[$route])) {
            // Ruta genérica — requiere validación de método
            $routeConfig    = $this->routes[$route];
            $skipMethodCheck = false;
        } else {
            $this->sendError(404, "Ruta no encontrada: {$route}");
        }

        $controllerName = $routeConfig[0];
        $actionName     = $routeConfig[1];
        $httpMethod     = $routeConfig[2];
        $middlewareList = $routeConfig[3];
        array_unshift($middlewareList, 'safe_nav');

        // 3. Validar método HTTP (solo para rutas genéricas)
        if (!$skipMethodCheck) {
            $this->validateHttpMethod($httpMethod, $route);
        }

        // 4. Ejecutar cadena de middleware
        $this->runMiddleware($middlewareList);

        // 5. Resolver y ejecutar el controlador
        $this->executeController($controllerName, $actionName);
    }

    // ================================================================
    // Resolución de Ruta
    // ================================================================

    /**
     * Resuelve la ruta del request actual.
     *
     * Lee $_GET['route'], normaliza y aplica la ruta por defecto
     * si no se especifica ninguna.
     *
     * @return string Ruta normalizada (ej: 'auth/login')
     */
    private function resolveRoute(): string
    {
        $route = $this->request->get('route', '', true);

        if ($route === null || $route === '') {
            return $this->defaultRoute;
        }

        // Sanitizar: solo caracteres seguros para rutas
        $route = (string) $route;
        $route = trim($route, '/');
        $route = strtolower($route);

        // Validar formato: solo letras, números, guiones, guiones bajos y slashes
        if (!preg_match('/^[a-z0-9_\-\/]+$/', $route)) {
            $this->sendError(404, 'Ruta inválida');
        }

        return $route;
    }

    // ================================================================
    // Validación HTTP
    // ================================================================

    /**
     * Valida que el método HTTP del request coincida con el esperado.
     *
     * @param string $expectedMethod Método esperado (GET, POST)
     * @param string $route          Ruta (para mensaje de error)
     *
     * @return void
     */
    private function validateHttpMethod(string $expectedMethod, string $route): void
    {
        $actualMethod = $this->request->method();

        if ($actualMethod !== strtoupper($expectedMethod)) {
            $this->sendError(
                405,
                "Método {$actualMethod} no permitido. Se esperaba {$expectedMethod}."
            );
        }
    }

    // ================================================================
    // Middleware
    // ================================================================

    /**
     * Ejecuta la cadena de middleware en orden.
     *
     * Cada middleware debe implementar: public function handle(): bool
     *   - true  → continuar con el siguiente middleware
     *   - false → detener ejecución (el middleware se encarga de la respuesta)
     *
     * @param array<int, string> $middlewareList Lista de alias de middleware
     *
     * @return void
     */
    private function runMiddleware(array $middlewareList): void
    {
        foreach ($middlewareList as $alias) {
            // Middleware parametrizado por permiso RBAC (Fase I-1):
            //   'can:users.view' → PermissionMiddleware('users.view')
            if (str_starts_with($alias, 'can:')) {
                $permiso = substr($alias, 4);
                if ($permiso === '') {
                    throw new RuntimeException("Middleware 'can:' sin permiso declarado.");
                }
                $middleware = new \App\Middleware\PermissionMiddleware($permiso);
                if ($middleware->handle() === false) {
                    exit;
                }
                continue;
            }

            if (!isset($this->middlewareMap[$alias])) {
                throw new RuntimeException(
                    "Middleware no registrado: '{$alias}'"
                );
            }

            $className = self::MIDDLEWARE_NAMESPACE . $this->middlewareMap[$alias];

            if (!class_exists($className)) {
                throw new RuntimeException(
                    "Clase de middleware no encontrada: {$className}"
                );
            }

            $middleware = new $className();

            if (!method_exists($middleware, 'handle')) {
                throw new RuntimeException(
                    "El middleware {$className} no implementa el método handle()"
                );
            }

            $result = $middleware->handle();

            if ($result === false) {
                // Middleware detuvo la ejecución (ya envió respuesta: redirect o error)
                exit;
            }
        }
    }

    // ================================================================
    // Ejecución del Controller
    // ================================================================

    /**
     * Instancia el controlador y ejecuta la acción.
     *
     * @param string $controllerName Nombre de la clase (ej: 'AuthController')
     * @param string $actionName     Nombre del método (ej: 'loginForm')
     *
     * @return void
     */
    private function executeController(string $controllerName, string $actionName): void
    {
        $className = self::CONTROLLER_NAMESPACE . $controllerName;

        // Verificar que la clase existe
        if (!class_exists($className)) {
            throw new RuntimeException(
                "Controlador no encontrado: {$className}"
            );
        }

        // Instanciar controlador
        $controller = new $className();

        // Verificar que la acción existe
        if (!method_exists($controller, $actionName)) {
            throw new RuntimeException(
                "Acción no encontrada: {$controllerName}::{$actionName}()"
            );
        }

        // Ejecutar acción
        $controller->{$actionName}();
    }

    // ================================================================
    // Errores HTTP
    // ================================================================

    /**
     * Envía una respuesta de error HTTP.
     *
     * Usa views/errors/{code}.php si existe, fallback a View::error().
     * Para requests AJAX, responde en JSON.
     *
     * @param int    $code    Código HTTP (404, 405, etc.)
     * @param string $message Mensaje de error
     *
     * @return never
     */
    private function sendError(int $code, string $message): never
    {
        http_response_code($code);

        // AJAX → JSON
        if ($this->request->isAjax()) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => false,
                'message' => $message,
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // HTML → views/errors/{code}.php con fallback
        echo View::error($code, $message);
        exit;
    }

    // ================================================================
    // Carga de Configuración
    // ================================================================

    /**
     * Carga las rutas desde config/routes.php.
     *
     * @return void
     *
     * @throws RuntimeException Si el archivo no existe
     */
    private function loadRoutes(): void
    {
        $routesPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'routes.php';

        if (!file_exists($routesPath)) {
            throw new RuntimeException(
                "Archivo de rutas no encontrado: {$routesPath}"
            );
        }

        $routes = require $routesPath;

        if (!is_array($routes)) {
            throw new RuntimeException(
                'config/routes.php debe retornar un array.'
            );
        }

        $this->routes = $routes;
    }

    /**
     * Carga la ruta por defecto desde config/app.php.
     *
     * @return void
     */
    private function loadDefaultRoute(): void
    {
        $appPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'app.php';

        if (file_exists($appPath)) {
            $appConfig = require $appPath;
            $this->defaultRoute = $appConfig['default_route'] ?? 'auth/login';
        }
    }
}
