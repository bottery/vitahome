<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Session;
use App\Services\SolicitudAdminService;
use Exception;

/**
 * Controlador de Gestión de Solicitudes Operativas (Slice 6.3)
 *
 * Ultra-delgado. Recibe petición HTTP, delega al Service y despacha a la Vista.
 * Zero Business Logic (DA-17).
 *
 * @package App\Controllers
 * @version 1.0.0
 */
class AdminSolicitudesController extends Controller
{
    private SolicitudAdminService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new SolicitudAdminService();
    }

    /**
     * Listado paginado de solicitudes con filtros (DA-13).
     *
     * GET admin/solicitudes
     */
    public function index(): void
    {
        $page = (int) $this->get('page', 1);
        if ($page < 1) {
            $page = 1;
        }

        $filtros = [
            'estado'      => $this->get('estado', ''),
            'fecha_desde' => $this->get('fecha_desde', ''),
            'fecha_hasta' => $this->get('fecha_hasta', ''),
            'search'      => $this->get('search', ''),
        ];

        $result  = $this->service->getSolicitudesPaginadas($filtros, $page);
        $estados = $this->service->getEstadosDisponibles();

        $this->view('admin/solicitudes/index', [
            'pageTitle'  => 'Gestión de Solicitudes — VitaHome',
            'result'     => $result,
            'estados'    => $estados,
        ]);
    }

    /**
     * Detalle de una solicitud (read-only).
     *
     * GET admin/solicitudes/ver?id=X
     */
    public function show(): void
    {
        $id = (int) $this->get('id', 0);

        try {
            $solicitud = $this->service->getSolicitudDetalle($id);

            $finanzasService = new \App\Services\AdminFinanzasService();
            $finanzas = $finanzasService->getFinanzasDeSolicitud($id);

            $this->view('admin/solicitudes/detalle', [
                'pageTitle'  => 'Detalle de Solicitud — VitaHome',
                'solicitud'  => $solicitud,
                'finanzas'   => $finanzas,
            ]);
        } catch (Exception $e) {
            $this->redirectWith('admin/solicitudes', 'error', $e->getMessage());
        }
    }
}
