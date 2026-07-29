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

    /**
     * Preferencias de notificación por categoría/canal (N-2).
     * GET notificaciones/preferencias
     */
    public function preferencias(): void
    {
        $usuario = Session::getUser();
        $matriz = (new \App\Services\NotificacionPreferenciaService())->obtener((int)$usuario['id']);

        $this->view('notificaciones/preferencias', [
            'title'        => 'Preferencias de notificación',
            'preferencias' => $matriz,
        ]);
    }

    /**
     * Envíos manuales y campañas (N-3). GET comunicaciones
     */
    public function comunicaciones(): void
    {
        $service = new \App\Services\CampaniaService();
        $rolesStmt = \Core\Database::getInstance()->query("SELECT id, nombre FROM roles ORDER BY id");

        $this->view('notificaciones/comunicaciones', [
            'title'     => 'Comunicaciones',
            'segmentos' => \App\Services\CampaniaService::SEGMENTOS,
            'roles'     => $rolesStmt->fetchAll(\PDO::FETCH_ASSOC),
            'historial' => $service->historial(),
        ]);
    }

    /**
     * POST comunicaciones/enviar (N-3)
     */
    public function enviarComunicacion(): void
    {
        $usuario = Session::getUser();
        $result = (new \App\Services\CampaniaService())->enviar($_POST, (int)$usuario['id']);

        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('comunicaciones');
    }

    /**
     * GET comunicaciones/previsualizar — conteo del segmento (JSON, N-3)
     */
    public function previsualizarSegmento(): void
    {
        $destinatarios = (new \App\Services\CampaniaService())->resolverSegmento(
            (string)($_GET['segmento'] ?? ''),
            isset($_GET['valor']) ? (string)$_GET['valor'] : null
        );

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => true,
            'total'   => count($destinatarios),
            'muestra' => array_slice(array_column($destinatarios, 'nombre'), 0, 5),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * POST notificaciones/preferencias/guardar
     */
    public function guardarPreferencias(): void
    {
        $usuario = Session::getUser();
        $resultado = (new \App\Services\NotificacionPreferenciaService())
            ->guardar((int)$usuario['id'], (array)($_POST['email'] ?? []));

        $this->flash($resultado['success'] ? 'success' : 'error', $resultado['message']);
        $this->redirect('notificaciones/preferencias');
    }
}
