<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Session;
use App\Services\ComplianceService;

/**
 * VitaHome — Compliance CO-1: visores de solo lectura (09 §4)
 *
 * Rutas:
 *   auditoria                 [can:audit.view]               Admin/Auditor
 *   auditoria/accesos         [can:clinical_access_log.view] Admin/Auditor
 *   auditoria/consentimientos [can:compliance.view_consents] Admin/Auditor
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
}
