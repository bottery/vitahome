<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use App\Services\AdminDashboardService;

/**
 * VitaHome MVP 1.0 — Controlador del Panel de Administración
 *
 * Gestiona las solicitudes exclusivas del SuperAdministrador.
 *
 * Acciones:
 *   dashboard() -> GET admin/dashboard -> Panel principal con KPIs
 *
 * @package App\Controllers
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
class AdminController extends Controller
{
    /**
     * Servicio de Dashboard para SuperAdministrador
     */
    private AdminDashboardService $dashboardService;

    /**
     * Constructor — inyecta dependencias
     */
    public function __construct()
    {
        parent::__construct();
        $this->dashboardService = new AdminDashboardService();
    }

    /**
     * Muestra el Dashboard Ejecutivo del SuperAdministrador.
     *
     * GET admin/dashboard
     * Middleware: auth, admin
     * Vista: views/admin/dashboard.php
     * Layout: main
     *
     * @return void
     */
    public function dashboard(): void
    {
        // 1. Obtener todos los KPIs desde el servicio (único objeto/array estructurado)
        $kpis = $this->dashboardService->getDashboardKpis();

        // 2. Calidad e ICV (Épica 07, Slice 7.3)
        $icv = null;
        $icvRanking = [];
        try {
            $icvService = new \App\Services\IcvService();
            $icv        = $icvService->getResumenGlobal();
            $icvRanking = $icvService->getRankingProfesionales(10);
        } catch (\Exception $e) {
            error_log('Admin dashboard ICV: ' . $e->getMessage());
        }

        // 3. Renderizar la vista
        $this->view('admin/dashboard', [
            'pageTitle'  => 'Dashboard Ejecutivo — VitaHome',
            'kpis'       => $kpis,
            'icv'        => $icv,
            'icvRanking' => $icvRanking,
        ]);
    }

    /**
     * Panel Financiero (Solo Lectura).
     *
     * GET admin/finanzas
     * Middleware: auth, admin
     */
    public function finanzas(): void
    {
        $service = new \App\Services\AdminFinanzasService();

        $page = max(1, (int)($_GET['page'] ?? 1));

        $this->view('admin/finanzas', [
            'title'    => 'Panel Financiero',
            'resumen'  => $service->getResumen(),
            'listado'  => $service->getFinanzasPorSolicitud($page),
        ]);
    }

    /**
     * Dispersión de honorarios: marca una liquidación como pagada.
     *
     * POST admin/finanzas/liquidacion/pagar
     * Middleware: auth, admin, csrf
     */
    public function pagarLiquidacion(): void
    {
        $liquidacionId = (int)($_POST['liquidacion_id'] ?? 0);
        $referencia    = (string)($_POST['referencia'] ?? '');
        $adminId       = \Core\Session::getUserId();
        $ip            = $_SERVER['REMOTE_ADDR'] ?? null;

        try {
            $service = new \App\Services\AdminFinanzasService();
            $liq = $service->marcarLiquidacionPagada($liquidacionId, $adminId, $referencia, $ip);

            $monto = number_format((float)$liq['monto_profesional'], 0, ',', '.');
            $this->flash('success', "Liquidación #{$liquidacionId} marcada como pagada (\${$monto} al profesional).");
        } catch (\Exception $e) {
            $this->flash('error', $e->getMessage());
        }

        $this->redirect('admin/finanzas');
    }
}
