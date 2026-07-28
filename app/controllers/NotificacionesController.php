<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Session;
use App\Services\NotificationService;

/**
 * Notification Center — endpoints de la campana del navbar.
 */
class NotificacionesController extends Controller
{
    /**
     * Marca una notificación como leída y redirige a su URL destino.
     * GET notificaciones/ir?id=X
     */
    public function ir(): void
    {
        $usuario = Session::getUser();
        if (!$usuario) {
            $this->redirect('auth/login');
            return;
        }

        $id = (int)($_GET['id'] ?? 0);
        $service = new NotificationService();
        $url = $service->marcarLeida($id, (int)$usuario['id']);

        // Solo rutas internas: nunca redirigir a URLs absolutas externas
        if ($url && !preg_match('#^https?://#i', $url)) {
            $this->redirect($url);
            return;
        }

        // Sin URL destino: volver a la página anterior o al inicio del rol
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        if ($referer !== '' && strpos($referer, 'route=') !== false) {
            header('Location: ' . $referer);
            exit;
        }
        $this->redirect('');
    }

    /**
     * Marca todas las notificaciones del usuario como leídas.
     * POST notificaciones/leidas
     */
    public function marcarTodas(): void
    {
        $usuario = Session::getUser();
        if (!$usuario) {
            $this->redirect('auth/login');
            return;
        }

        (new NotificationService())->marcarTodasLeidas((int)$usuario['id']);

        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        if ($referer !== '' && strpos($referer, 'route=') !== false) {
            header('Location: ' . $referer);
            exit;
        }
        $this->redirect('');
    }
}
