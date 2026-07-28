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
     * Gestión de Feature Flags (Dominio 10 §4.2).
     *
     * GET admin/flags — requiere el permiso crítico feature_flags.manage
     */
    public function flags(): void
    {
        $service = new \App\Services\FeatureFlagService();

        $db = \Core\Database::getInstance();
        $cron = $db->query(
            "SELECT job, ultima_corrida, ultimo_estado, ultimo_detalle, duracion_ms, corridas_total
             FROM cron_jobs ORDER BY job"
        )->fetchAll(\PDO::FETCH_ASSOC);

        $this->view('admin/flags', [
            'title' => 'Feature Flags',
            'flags' => $service->todos(),
            'cron'  => $cron,
        ]);
    }

    /**
     * POST admin/flags/toggle
     */
    public function flagsToggle(): void
    {
        $clave  = trim((string)($_POST['clave'] ?? ''));
        $activo = (bool)($_POST['activo'] ?? false);
        $adminId = \Core\Session::getUserId();

        $service = new \App\Services\FeatureFlagService();

        if ($clave !== '' && $service->setActivo($clave, $activo, $adminId)) {
            (new \App\Models\Auditoria())->log(
                $adminId,
                $activo ? 'activar_flag' : 'desactivar_flag',
                'feature_flags',
                null,
                null,
                ['clave' => $clave, 'activo' => $activo],
                $_SERVER['REMOTE_ADDR'] ?? null,
                'Sistema Admin'
            );
            $this->flash('success', "Flag «{$clave}» " . ($activo ? 'activado' : 'desactivado') . '.');
        } else {
            $this->flash('error', 'Flag no encontrado.');
        }

        $this->redirect('admin/flags');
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

    /**
     * GET admin/reembolsos — doble control del circuito (F-2):
     * autorizar/negar solicitudes de coordinación y ejecutar con evidencia.
     */
    public function reembolsos(): void
    {
        $service = new \App\Services\ReembolsoService();
        $this->view('admin/reembolsos', [
            'title'      => 'Reembolsos',
            'reembolsos' => $service->listar(),
        ], 'main');
    }

    /**
     * POST admin/reembolsos/decidir — autorizar o negar (refunds.authorize).
     */
    public function decidirReembolso(): void
    {
        $usuarioId = \Core\Session::getUserId();
        $result = (new \App\Services\ReembolsoService())->decidir(
            (int)($_POST['reembolso_id'] ?? 0),
            ($_POST['decision'] ?? '') === 'autorizar',
            (string)($_POST['motivo'] ?? ''),
            $usuarioId,
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
        );

        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('admin/reembolsos');
    }

    /**
     * POST admin/reembolsos/ejecutar — evidencia + referencia (refunds.execute).
     */
    public function ejecutarReembolso(): void
    {
        $usuarioId = \Core\Session::getUserId();
        $result = (new \App\Services\ReembolsoService())->ejecutar(
            (int)($_POST['reembolso_id'] ?? 0),
            $_FILES['evidencia'] ?? [],
            (string)($_POST['referencia'] ?? ''),
            $usuarioId,
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
        );

        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('admin/reembolsos');
    }

    /**
     * GET admin/reembolsos/evidencia?id= — sirve la evidencia de la devolución.
     */
    public function evidenciaReembolso(): void
    {
        $reembolso = (new \App\Services\ReembolsoService())->porId((int)($_GET['id'] ?? 0));

        if (!$reembolso || empty($reembolso['evidencia'])) {
            http_response_code(404);
            echo 'Evidencia no encontrada.';
            return;
        }

        $ruta = dirname(__DIR__, 2) . '/' . ltrim($reembolso['evidencia'], '/');
        $base = realpath(dirname(__DIR__, 2) . '/storage/reembolsos');
        $real = realpath($ruta);
        if ($base === false || $real === false || strpos($real, $base) !== 0 || !is_file($real)) {
            http_response_code(404);
            echo 'Evidencia no disponible.';
            return;
        }

        header('Content-Type: ' . ($reembolso['evidencia_mime'] ?: 'application/octet-stream'));
        header('Content-Length: ' . filesize($real));
        header('Content-Disposition: inline; filename="' . basename($reembolso['evidencia_nombre'] ?: $real) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($real);
        exit;
    }

    /**
     * POST admin/pagos/revertir — reversa administrativa (F-1, payments.revert).
     */
    public function revertirPago(): void
    {
        $usuarioId = \Core\Session::getUserId();
        $result = (new \App\Services\PagoAdminService())->revertirAprobacion(
            (int)($_POST['solicitud_id'] ?? 0),
            (string)($_POST['motivo'] ?? ''),
            $usuarioId,
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
        );

        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('admin/solicitudes/ver?id=' . (int)($_POST['solicitud_id'] ?? 0));
    }

    /**
     * POST admin/pagos/anular — anulación por error operativo (F-1, payments.void).
     */
    public function anularPago(): void
    {
        $usuarioId = \Core\Session::getUserId();
        $result = (new \App\Services\PagoAdminService())->anularPago(
            (int)($_POST['solicitud_id'] ?? 0),
            (string)($_POST['motivo'] ?? ''),
            $usuarioId,
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
        );

        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('admin/solicitudes/ver?id=' . (int)($_POST['solicitud_id'] ?? 0));
    }
}
