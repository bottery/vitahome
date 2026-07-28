<?php
namespace App\Middleware;

use Core\Request;
use Core\Session;

class SafeNavigationMiddleware
{
    public function handle(): bool
    {
        $request = new Request();
        
        // Solo guardamos peticiones GET no AJAX
        if ($request->isPost() || $request->isAjax()) {
            return true;
        }

        $url = $request->uri();
        $route = $_GET['route'] ?? 'auth/login';
        
        // Excluimos rutas que no deben ser el destino de un "Safe Return"
        $excluded = [
            'auth/login',
            'auth/logout',
            'auth/registro',
            'error',
            'favicon.ico',
            'test/hello',
            'api/'
        ];

        foreach ($excluded as $exc) {
            if (str_contains($route, $exc)) {
                return true;
            }
        }

        // Reconstruimos querystring omitiendo la ruta principal
        $params = $_GET;
        unset($params['route']);
        $qs = http_build_query($params);
        
        $fullUrl = $route . ($qs ? '&' . $qs : '');

        Session::set('safe_return_url', $fullUrl);
        Session::set('safe_return_timestamp', time());

        // Asegurar que guardamos el rol y dashboard correspondiente del usuario logueado en su última visita segura
        $user = Session::getUser();
        if ($user) {
            Session::set('safe_return_rol', $user['rol_id'] ?? null);
        }

        return true;
    }
}
