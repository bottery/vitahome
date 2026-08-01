<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Session;
use App\Services\IncidenteService;

/**
 * VitaHome — OP-1: Centro de incidentes (09 §3)
 * ============================================================
 * Bandeja del coordinador/admin: crear, tomar, escalar, resolver
 * y cerrar con evidencia. La bitácora del incidente seleccionado
 * se muestra en línea.
 */
class IncidentesController extends Controller
{
    /** GET coordinador/incidentes[?estado=&ver=] */
    public function index(): void
    {
        $srv = new IncidenteService();
        $estado = trim((string) $this->get('estado', ''));
        $ver = (int) $this->get('ver', 0);

        $this->view('coordinador/incidentes', [
            'title'      => 'Centro de incidentes',
            'incidentes' => $srv->listar($estado !== '' ? $estado : null),
            'estado'     => $estado,
            'ver'        => $ver,
            'bitacora'   => $ver > 0 ? $srv->bitacora($ver) : [],
        ], 'main');
    }

    /** POST coordinador/incidentes/crear */
    public function crear(): void
    {
        $r = (new IncidenteService())->crear($_POST, (int) Session::getUserId());
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('coordinador/incidentes');
    }

    /** POST coordinador/incidentes/accion (tomar|escalar|resolver|cerrar) */
    public function accion(): void
    {
        $srv = new IncidenteService();
        $actorId = (int) Session::getUserId();
        $id = (int)($_POST['incidente_id'] ?? 0);
        $texto = (string)($_POST['texto'] ?? '');

        $r = match ((string)($_POST['accion'] ?? '')) {
            'tomar'    => $srv->tomar($id, $actorId),
            'escalar'  => $srv->escalar($id, $actorId, $texto),
            'resolver' => $srv->resolver($id, $actorId, $texto),
            'cerrar'   => $srv->cerrar($id, $actorId, $texto),
            default    => ['success' => false, 'message' => 'Acción inválida.', 'data' => null],
        };
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('coordinador/incidentes?ver=' . $id);
    }
}
