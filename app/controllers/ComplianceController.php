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
     * GET auditoria/seguridad — I-2 (01 §9): historial de accesos y
     * eventos de seguridad (admin y auditor, solo lectura).
     */
    public function seguridad(): void
    {
        $visor = (new \App\Services\AccesoService())->visor();

        $this->view('compliance/seguridad', [
            'title'   => 'Accesos y seguridad',
            'accesos' => $visor['accesos'],
            'eventos' => $visor['eventos'],
        ]);
    }

    // ================================================================
    // CO-3: Registro de riesgos
    // ================================================================

    /**
     * GET auditoria/riesgos
     */
    public function riesgos(): void
    {
        $usuario = Session::getUser();
        $servicio = new \App\Services\RiesgoService();
        $duenos = \Core\Database::getInstance()->query(
            "SELECT id, CONCAT(nombre, ' ', apellido) AS nombre FROM usuarios
             WHERE activo = 1 AND rol_id IN (3, 4, 5, 7) ORDER BY nombre"
        )->fetchAll(\PDO::FETCH_ASSOC);

        $this->view('compliance/riesgos', [
            'title'        => 'Registro de riesgos',
            'riesgos'      => $servicio->listar(),
            'matriz'       => $servicio->matriz(),
            'duenos'       => $duenos,
            'dominios'     => \App\Services\RiesgoService::DOMINIOS,
            'estados'      => \App\Services\RiesgoService::ESTADOS,
            'puede_gestionar' => (new AuthorizationService())->can((int)$usuario['id'], 'compliance.manage_risks'),
        ]);
    }

    public function postRiesgo(): void
    {
        $usuario = Session::getUser();
        $r = (new \App\Services\RiesgoService())->crear($_POST, (int)$usuario['id']);
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('auditoria/riesgos');
    }

    public function postRiesgoEstado(): void
    {
        $usuario = Session::getUser();
        $r = (new \App\Services\RiesgoService())->cambiarEstado(
            (int)($_POST['riesgo_id'] ?? 0), (string)($_POST['estado'] ?? ''),
            (string)($_POST['nota'] ?? ''), (int)$usuario['id']);
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('auditoria/riesgos');
    }

    public function postRiesgoReevaluar(): void
    {
        $usuario = Session::getUser();
        $r = (new \App\Services\RiesgoService())->reevaluar(
            (int)($_POST['riesgo_id'] ?? 0), (int)($_POST['probabilidad'] ?? 0),
            (int)($_POST['impacto'] ?? 0), (string)($_POST['controles'] ?? ''), (int)$usuario['id']);
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('auditoria/riesgos');
    }

    // ================================================================
    // CO-3: Políticas versionadas
    // ================================================================

    /**
     * GET auditoria/politicas — vigentes + borradores + consentimientos
     */
    public function politicas(): void
    {
        $usuario = Session::getUser();
        $servicio = new \App\Services\PoliticaService();
        $auth = new AuthorizationService();

        $this->view('compliance/politicas', [
            'title'      => 'Políticas versionadas',
            'vigentes'   => $servicio->vigentes(),
            'borradores' => $servicio->borradores(),
            'ambitos'    => \App\Services\PoliticaService::AMBITOS,
            'usuario_id' => (int)$usuario['id'],
            'puede_gestionar' => $auth->can((int)$usuario['id'], 'compliance.manage_policies'),
            'puede_versionar_consentimientos' => $auth->can((int)$usuario['id'], 'consents.manage_versions'),
            'consentimientos_vigentes' => (new \App\Services\ConsentimientoGeneralService())->vigentes(),
            'tipos_consentimiento' => \App\Services\ConsentimientoGeneralService::TIPOS,
        ]);
    }

    public function postPolitica(): void
    {
        $usuario = Session::getUser();
        $r = (new \App\Services\PoliticaService())->crearBorrador(
            (string)($_POST['clave'] ?? ''), (string)($_POST['titulo'] ?? ''),
            (string)($_POST['contenido'] ?? ''), (string)($_POST['ambito'] ?? ''), (int)$usuario['id']);
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('auditoria/politicas');
    }

    public function postPoliticaAprobar(): void
    {
        $usuario = Session::getUser();
        $r = (new \App\Services\PoliticaService())->aprobar((int)($_POST['politica_id'] ?? 0), (int)$usuario['id']);
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('auditoria/politicas');
    }

    public function postPoliticaDescartar(): void
    {
        $usuario = Session::getUser();
        $r = (new \App\Services\PoliticaService())->descartarBorrador((int)($_POST['politica_id'] ?? 0), (int)$usuario['id']);
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('auditoria/politicas');
    }

    /**
     * POST auditoria/consentimientos-version — CO-3 absorbe la UI de
     * publicación de versiones de consentimientos generales (P-3).
     */
    public function postConsentimientoVersion(): void
    {
        $usuario = Session::getUser();
        $r = (new \App\Services\ConsentimientoGeneralService())->publicarVersion(
            (string)($_POST['tipo'] ?? ''), (string)($_POST['titulo'] ?? ''),
            (string)($_POST['contenido'] ?? ''), (int)$usuario['id']);
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('auditoria/politicas');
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
