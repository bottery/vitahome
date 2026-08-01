<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Session;
use App\Services\AnalyticsService;
use App\Services\AuthorizationService;

/**
 * VitaHome — A-1: Panel analítico (09 §2)
 * ============================================================
 * Lee EXCLUSIVAMENTE de agregados_diarios (la regla A-1).
 * Operativas/calidad con analytics.view_operational; las
 * financieras solo se muestran con analytics.view_financial.
 */
class AnaliticaController extends Controller
{
    private const METRICAS_FINANCIERAS = [
        'ingresos_verificados', 'pagos_aprobados', 'reembolsos_ejecutados',
    ];

    /** GET analitica */
    public function index(): void
    {
        $usuarioId = (int) Session::getUserId();
        $auth = new AuthorizationService();
        $veFinanciero = $auth->can($usuarioId, 'analytics.view_financial');

        $series = (new AnalyticsService())->panel(14);
        if (!$veFinanciero) {
            $series = array_diff_key($series, array_flip(self::METRICAS_FINANCIERAS));
        }

        $this->view('analitica/index', [
            'title'          => 'Analítica',
            'series'         => $series,
            've_financiero'  => $veFinanciero,
            'puede_refrescar' => $auth->can($usuarioId, 'analytics.refresh'),
        ], 'main');
    }

    /** POST analitica/refrescar — recalcula hoy y ayer bajo demanda */
    public function refrescar(): void
    {
        $srv = new AnalyticsService();
        $srv->agregarDia(date('Y-m-d', strtotime('-1 day')));
        $hoy = $srv->agregarDia();
        $this->flash('success', 'Agregados recalculados (' . count($hoy) . ' métricas de hoy y ayer).');
        $this->redirect('analitica');
    }
}
