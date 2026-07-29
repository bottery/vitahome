<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Session;
use App\Services\LaboratorioService;

/**
 * VitaHome — LB-1: Laboratorio, ciclo manual (07 §3)
 *
 * Rutas:
 *   coordinador/laboratorio            [can:lab.track]     Tablero + radar
 *   coordinador/laboratorio/abrir      [can:lab.schedule_sample]
 *   coordinador/laboratorio/muestra    [can:lab.track]
 *   coordinador/laboratorio/procesando [can:lab.track]
 *   coordinador/laboratorio/resultado  [can:lab.upload_result]
 *   coordinador/laboratorio/cancelar   [can:lab.resolve_incidents]
 *   profesional/laboratorio/revisar    [can:lab.view_results]
 */
class LaboratorioController extends Controller
{
    private LaboratorioService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new LaboratorioService();
    }

    /**
     * GET coordinador/laboratorio — tablero + radar de órdenes sin proceso
     */
    public function tablero(): void
    {
        $this->view('coordinador/laboratorio', [
            'title'        => 'Laboratorio — seguimiento',
            'procesos'     => $this->service->tablero(),
            'sin_proceso'  => $this->service->ordenesSinProceso(),
            'laboratorios' => $this->service->laboratorios(),
            'habilitado'   => $this->service->habilitado(),
            'estados'      => LaboratorioService::ESTADOS,
        ]);
    }

    public function abrir(): void
    {
        $usuario = Session::getUser();
        $toma = ($_POST['solicitud_toma_id'] ?? '') !== '' ? (int)$_POST['solicitud_toma_id'] : null;
        $r = $this->service->abrirProceso(
            (int)($_POST['orden_medica_id'] ?? 0),
            (int)($_POST['laboratorio_id'] ?? 0),
            (int)$usuario['id'],
            $toma
        );
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('coordinador/laboratorio');
    }

    public function muestra(): void
    {
        $usuario = Session::getUser();
        $r = $this->service->marcarMuestraTomada((int)($_POST['proceso_id'] ?? 0), (int)$usuario['id']);
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('coordinador/laboratorio');
    }

    public function procesando(): void
    {
        $usuario = Session::getUser();
        $r = $this->service->marcarEnProcesamiento((int)($_POST['proceso_id'] ?? 0), (int)$usuario['id']);
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('coordinador/laboratorio');
    }

    public function resultado(): void
    {
        $usuario = Session::getUser();
        $archivo = $_FILES['resultado'] ?? null;
        if (!$archivo || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->flash('error', 'Adjunta el archivo del resultado (PDF o imagen).');
            $this->redirect('coordinador/laboratorio');
            return;
        }
        $r = $this->service->cargarResultado((int)($_POST['proceso_id'] ?? 0), $archivo, (int)$usuario['id']);
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('coordinador/laboratorio');
    }

    public function cancelar(): void
    {
        $usuario = Session::getUser();
        $r = $this->service->cancelar((int)($_POST['proceso_id'] ?? 0), (int)$usuario['id'],
            (string)($_POST['motivo'] ?? ''));
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('coordinador/laboratorio');
    }

    /**
     * POST profesional/laboratorio/revisar — cierra el ciclo (07 §3.4)
     */
    public function revisar(): void
    {
        $usuario = Session::getUser();
        $r = $this->service->marcarRevisado((int)($_POST['proceso_id'] ?? 0), (int)$usuario['id']);
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $solicitudId = (int)($_POST['solicitud_id'] ?? 0);
        $this->redirect($solicitudId ? 'profesional/cita/detalle?id=' . $solicitudId : 'profesional/agenda');
    }
}
