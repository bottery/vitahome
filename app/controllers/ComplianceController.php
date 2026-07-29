<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Session;
use App\Services\AuthorizationService;
use App\Services\ComplianceService;
use App\Services\IntegridadService;
use App\Services\RetencionService;

/**
 * VitaHome — Compliance CO-1 (visores) + CO-2 (retención e integridad)
 *
 * Rutas:
 *   auditoria                 [can:audit.view]               Admin/Auditor
 *   auditoria/accesos         [can:clinical_access_log.view] Admin/Auditor
 *   auditoria/consentimientos [can:compliance.view_consents] Admin/Auditor
 *   auditoria/retencion       [can:compliance.view_retention]
 *   auditoria/integridad      [can:compliance.view_integrity]
 *   paciente/mi-historia/accesos [paciente]                  El dueño del expediente
 */
class ComplianceController extends Controller
{
    private ComplianceService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new ComplianceService();
    }

    /**
     * GET auditoria — visor con filtros
     */
    public function auditoria(): void
    {
        $filtros = [
            'usuario' => trim((string)($_GET['usuario'] ?? '')),
            'tabla'   => trim((string)($_GET['tabla'] ?? '')),
            'accion'  => trim((string)($_GET['accion'] ?? '')),
            'desde'   => trim((string)($_GET['desde'] ?? '')),
            'hasta'   => trim((string)($_GET['hasta'] ?? '')),
        ];
        $pagina = max(1, (int)($_GET['pagina'] ?? 1));

        $this->view('compliance/auditoria', [
            'title'     => 'Visor de auditoría',
            'resultado' => $this->service->auditoria($filtros, $pagina),
            'filtros'   => $filtros,
            'catalogos' => $this->service->catalogosAuditoria(),
        ]);
    }

    /**
     * GET auditoria/accesos — lecturas clínicas
     */
    public function accesosClinicos(): void
    {
        $pagina = max(1, (int)($_GET['pagina'] ?? 1));
        $this->view('compliance/accesos', [
            'title'     => 'Lecturas clínicas',
            'resultado' => $this->service->accesosClinicos($pagina),
        ]);
    }

    /**
     * GET auditoria/consentimientos — inventario
     */
    public function consentimientos(): void
    {
        $this->view('compliance/consentimientos', [
            'title'      => 'Inventario de consentimientos',
            'inventario' => $this->service->inventarioConsentimientos(),
            'tipos'      => \App\Services\ConsentimientoService::TIPOS,
            'generales'  => (new \App\Services\ConsentimientoGeneralService())->resumenCompliance(),
            'tipos_generales' => \App\Services\ConsentimientoGeneralService::TIPOS,
        ]);
    }

    /**
     * GET paciente/mi-historia/accesos — "¿quién ha visto mi historia?"
     */
    public function misAccesos(): void
    {
        $usuario = Session::getUser();
        $this->view('paciente/mi_historia_accesos', [
            'title'   => '¿Quién ha visto mi historia?',
            'accesos' => $this->service->accesosDeMiHistoria((int)$usuario['id']),
        ]);
    }

    // ================================================================
    // CO-2: Motor de retención
    // ================================================================

    /**
     * GET auditoria/retencion — políticas + corridas del motor
     */
    public function retencion(): void
    {
        $usuario = Session::getUser();
        $auth = new AuthorizationService();
        $retencion = new RetencionService();

        $this->view('compliance/retencion', [
            'title'        => 'Políticas de retención',
            'politicas'    => $retencion->politicas(),
            'corridas'     => $retencion->corridas(),
            'puede_editar'  => $auth->can((int)$usuario['id'], 'compliance.manage_retention'),
            'puede_ejecutar' => $auth->can((int)$usuario['id'], 'compliance.run_checks'),
        ]);
    }

    /**
     * POST auditoria/retencion/guardar — editar una política editable
     */
    public function postRetencion(): void
    {
        $usuario = Session::getUser();
        $periodo = ($_POST['periodo_anios'] ?? '') !== '' ? (int)$_POST['periodo_anios'] : null;

        $resultado = (new RetencionService())->editar(
            (int)($_POST['politica_id'] ?? 0),
            $periodo,
            (string)($_POST['accion'] ?? ''),
            (int)$usuario['id']
        );

        $this->flash($resultado['success'] ? 'success' : 'error', $resultado['message']);
        $this->redirect('auditoria/retencion');
    }

    // ================================================================
    // CO-2: Verificador de integridad
    // ================================================================

    /**
     * GET auditoria/integridad — corridas del verificador con detalle
     */
    public function integridad(): void
    {
        $usuario = Session::getUser();

        $this->view('compliance/integridad', [
            'title'          => 'Verificador de integridad',
            'corridas'       => (new IntegridadService())->corridas(),
            'puede_ejecutar' => (new AuthorizationService())->can((int)$usuario['id'], 'compliance.run_checks'),
        ]);
    }

    /**
     * POST auditoria/verificar — corre bajo demanda verificador + motor
     */
    public function postVerificar(): void
    {
        $usuario = Session::getUser();
        $actorId = (int)$usuario['id'];

        $integridad = (new IntegridadService())->verificar($actorId);
        (new RetencionService())->ejecutar($actorId);

        if ($integridad['estado'] === 'ok') {
            $this->flash('success', "Verificación completa: {$integridad['total']} sellos y registros intactos. El motor de retención también corrió.");
        } else {
            $this->flash('error', "Verificación con {$integridad['anomalias']} anomalía(s) — revisa el detalle de la corrida #{$integridad['corrida_id']}.");
        }
        $this->redirect('auditoria/integridad');
    }
}
