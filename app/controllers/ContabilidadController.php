<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Session;
use App\Services\NominaService;

/**
 * VitaHome — Contabilidad: nómina consolidada + notas de ajuste (F-3)
 *
 * Segregación de funciones (06 §4.2): Contabilidad arma lotes y crea
 * notas; el Admin aprueba/dispersa y decide. El doble control
 * creador≠aprobador se valida en NominaService.
 */
class ContabilidadController extends Controller
{
    private NominaService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new NominaService();
    }

    /**
     * GET contabilidad/lotes
     */
    public function lotes(): void
    {
        $lotes = $this->service->listarLotes();
        $detalles = [];
        foreach ($lotes as $lote) {
            if (in_array($lote['estado'], ['borrador', 'aprobado'], true)) {
                $detalles[(int)$lote['id']] = $this->service->detalleLote((int)$lote['id']);
            }
        }

        $usuarioId = (int)Session::getUser()['id'];
        $auth = new \App\Services\AuthorizationService();

        $this->view('contabilidad/lotes', [
            'title'    => 'Nómina consolidada',
            'lotes'    => $lotes,
            'detalles' => $detalles,
            'puede_crear'   => $auth->can($usuarioId, 'settlements.batch_create'),
            'puede_aprobar' => $auth->can($usuarioId, 'settlements.batch_approve'),
        ]);
    }

    /**
     * POST contabilidad/lotes/crear (Contabilidad)
     */
    public function postCrearLote(): void
    {
        $usuario = Session::getUser();
        $result = $this->service->crearLote(
            (string)($_POST['periodo_inicio'] ?? ''),
            (string)($_POST['periodo_fin'] ?? ''),
            (int)$usuario['id']
        );
        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('contabilidad/lotes');
    }

    /**
     * POST contabilidad/lotes/aprobar (Admin, ≠ creador)
     */
    public function postAprobarLote(): void
    {
        $usuario = Session::getUser();
        $result = $this->service->aprobarLote((int)($_POST['lote_id'] ?? 0), (int)$usuario['id']);
        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('contabilidad/lotes');
    }

    /**
     * POST contabilidad/lotes/dispersar (Admin)
     */
    public function postDispersarLote(): void
    {
        $usuario = Session::getUser();
        $result = $this->service->dispersarLote(
            (int)($_POST['lote_id'] ?? 0),
            (int)$usuario['id'],
            (string)($_POST['referencia'] ?? '')
        );
        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('contabilidad/lotes');
    }

    /**
     * GET contabilidad/notas
     */
    public function notas(): void
    {
        $usuarioId = (int)Session::getUser()['id'];
        $auth = new \App\Services\AuthorizationService();

        $this->view('contabilidad/notas', [
            'title' => 'Notas de ajuste',
            'notas' => $this->service->listarNotas(),
            'puede_crear'   => $auth->can($usuarioId, 'adjustment_notes.create'),
            'puede_decidir' => $auth->can($usuarioId, 'adjustment_notes.approve'),
        ]);
    }

    /**
     * POST contabilidad/notas/crear (Contabilidad)
     */
    public function postCrearNota(): void
    {
        $usuario = Session::getUser();
        $result = $this->service->crearNota(
            (int)($_POST['liquidacion_id'] ?? 0),
            (string)($_POST['tipo'] ?? ''),
            (float)($_POST['monto'] ?? 0),
            (string)($_POST['motivo'] ?? ''),
            (int)$usuario['id']
        );
        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('contabilidad/notas');
    }

    /**
     * POST contabilidad/notas/decidir (Admin, ≠ creador)
     */
    public function postDecidirNota(): void
    {
        $usuario = Session::getUser();
        $result = $this->service->decidirNota(
            (int)($_POST['nota_id'] ?? 0),
            ($_POST['decision'] ?? '') === 'aprobar',
            (int)$usuario['id'],
            (string)($_POST['motivo'] ?? '')
        );
        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('contabilidad/notas');
    }

    /**
     * GET contabilidad/conciliacion (F-4)
     */
    public function conciliacion(): void
    {
        $service = new \App\Services\ConciliacionService();
        $this->view('contabilidad/conciliacion', [
            'title'    => 'Conciliación bancaria',
            'corridas' => $service->listar(),
            'partidas' => $service->partidasEnInvestigacion(),
        ]);
    }

    /**
     * POST contabilidad/conciliacion/cargar — extracto CSV (F-4)
     */
    public function postCargarExtracto(): void
    {
        $usuario = Session::getUser();
        $archivo = $_FILES['extracto'] ?? null;

        if ($archivo === null || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || (int)$archivo['size'] > 1024 * 1024) {
            $this->flash('error', 'Sube el extracto en CSV (máximo 1 MB).');
            $this->redirect('contabilidad/conciliacion');
            return;
        }

        $contenido = (string)file_get_contents($archivo['tmp_name']);
        $result = (new \App\Services\ConciliacionService())
            ->procesarExtracto((string)$archivo['name'], $contenido, (int)$usuario['id']);

        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('contabilidad/conciliacion');
    }

    /**
     * POST contabilidad/conciliacion/resolver (F-4)
     */
    public function postResolverPartida(): void
    {
        $usuario = Session::getUser();
        $result = (new \App\Services\ConciliacionService())->resolverPartida(
            (int)($_POST['partida_id'] ?? 0),
            (string)($_POST['resolucion'] ?? ''),
            (int)$usuario['id']
        );
        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('contabilidad/conciliacion');
    }

    /**
     * GET contabilidad/cierres (F-4)
     */
    public function cierres(): void
    {
        $usuarioId = (int)Session::getUser()['id'];
        $service = new \App\Services\CierreContableService();
        $mesAnterior = date('Y-m', strtotime('first day of last month'));

        $this->view('contabilidad/cierres', [
            'title'        => 'Cierres contables',
            'cierres'      => $service->listar(),
            'mes_anterior' => $mesAnterior,
            'preview'      => $service->resumenPeriodo($mesAnterior),
            'puede_reabrir' => (new \App\Services\AuthorizationService())->can($usuarioId, 'closings.reopen'),
        ]);
    }

    /**
     * POST contabilidad/cierres/cerrar (F-4)
     */
    public function postCerrarPeriodo(): void
    {
        $usuario = Session::getUser();
        $result = (new \App\Services\CierreContableService())->cerrar(
            (string)($_POST['periodo'] ?? ''),
            (int)$usuario['id']
        );
        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('contabilidad/cierres');
    }

    /**
     * POST contabilidad/cierres/reabrir — excepcional, Superadmin (F-4)
     */
    public function postReabrirPeriodo(): void
    {
        $usuario = Session::getUser();
        $result = (new \App\Services\CierreContableService())->reabrir(
            (int)($_POST['cierre_id'] ?? 0),
            (string)($_POST['motivo'] ?? ''),
            (int)$usuario['id']
        );
        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('contabilidad/cierres');
    }

    /**
     * GET profesional/certificado-ingresos?desde=&hasta= — PDF propio (F-3)
     */
    public function certificadoIngresos(): void
    {
        $usuario = Session::getUser();
        $desde = (string)($_GET['desde'] ?? date('Y-01-01'));
        $hasta = (string)($_GET['hasta'] ?? date('Y-m-d'));

        $datos = $this->service->datosCertificado((int)$usuario['id'], $desde, $hasta);
        if ($datos === null) {
            $this->flash('error', 'No fue posible generar el certificado (período inválido o sin perfil profesional).');
            $this->redirect('profesional/perfil');
            return;
        }

        $pdf = $this->service->generarCertificadoPdf($datos);

        header('Content-Type: application/pdf');
        header('Content-Length: ' . strlen($pdf));
        header('Content-Disposition: inline; filename="certificado-ingresos-' . $desde . '-' . $hasta . '.pdf"');
        header('X-Content-Type-Options: nosniff');
        echo $pdf;
        exit;
    }
}
