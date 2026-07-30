<?php

namespace App\Controllers;

use App\Services\CoordinadorService;
use App\Services\McaiService;
use Core\Controller;
use Core\Csrf;

class CoordinadorController extends Controller
{
    private CoordinadorService $coordinadorService;
    private McaiService $mcaiService;

    public function __construct()
    {
        parent::__construct();
        $this->coordinadorService = new CoordinadorService();
        $this->mcaiService = new McaiService();
    }

    public function dashboard(): void
    {
        $result = $this->coordinadorService->getDashboardMetrics();
        $this->view('coordinador/dashboard', ['metrics' => $result['data']], 'main');
    }

    public function bandeja(): void
    {
        $result = $this->coordinadorService->getBandejaTrabajo();
        $this->view('coordinador/bandeja', ['solicitudes' => $result['data']], 'main');
    }

    public function alertas(): void
    {
        $result = $this->coordinadorService->getCentroAlertas();
        $this->view('coordinador/alertas', ['alertas' => $result['data']], 'main');
    }

    /**
     * POST /coordinador/solicitudes/prioridad — cambia la prioridad (O-3).
     */
    public function setPrioridad(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::isValid($_POST['csrf_token'] ?? '')) {
            $this->redirect('/coordinador/bandeja');
            return;
        }
        $usuario = \Core\Session::getUser();
        $result = $this->coordinadorService->setPrioridad(
            (int)($_POST['solicitud_id'] ?? 0),
            (string)($_POST['prioridad'] ?? ''),
            (int)$usuario['id'],
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
        );
        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('coordinador/bandeja');
    }

    /**
     * GET /coordinador/documentos — cola de verificación de documentos (PR-2).
     */
    public function documentos(): void
    {
        $service = new \App\Services\DocumentosProfesionalService();
        $this->view('coordinador/documentos', [
            'title' => 'Documentos por Verificar',
            'documentos' => $service->pendientes(),
            'tipos' => \App\Services\DocumentosProfesionalService::TIPOS,
        ], 'main');
    }

    /**
     * POST /coordinador/documentos/decidir
     */
    public function decidirDocumento(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::isValid($_POST['csrf_token'] ?? '')) {
            $this->redirect('/coordinador/documentos');
            return;
        }
        $usuario = \Core\Session::getUser();
        $result = (new \App\Services\DocumentosProfesionalService())->decidir(
            (int)($_POST['documento_id'] ?? 0),
            (int)$usuario['id'],
            ($_POST['decision'] ?? '') === 'aprobar',
            (string)($_POST['motivo'] ?? '')
        );
        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('coordinador/documentos');
    }

    /**
     * GET /coordinador/novedades — bandeja de actas de no-show por resolver (O-2).
     */
    public function novedades(): void
    {
        $service = new \App\Services\NoShowService();
        $this->view('coordinador/novedades', [
            'title'   => 'Novedades por Resolver',
            'actas'   => $service->abiertas(),
            'motivos' => \App\Services\NoShowService::motivos(),
        ], 'main');
    }

    /**
     * POST /coordinador/novedades/resolver
     */
    public function resolverNovedad(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::isValid($_POST['csrf_token'] ?? '')) {
            $this->redirect('/coordinador/novedades');
            return;
        }

        $usuario = \Core\Session::getUser();
        $result = (new \App\Services\NoShowService())->resolver(
            (int)($_POST['acta_id'] ?? 0),
            (int)$usuario['id'],
            (string)($_POST['responsable'] ?? ''),
            (string)($_POST['resolucion'] ?? ''),
            (string)($_POST['comentario'] ?? '')
        );

        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('coordinador/novedades');
    }

    /**
     * GET /coordinador/novedades/evidencia?id= — sirve la evidencia del acta.
     */
    public function evidenciaNovedad(): void
    {
        $actaId = (int)($_GET['id'] ?? 0);
        $db = \Core\Database::getInstance();
        $stmt = $db->prepare("SELECT evidencia_path, evidencia_mime FROM actas_no_show WHERE id = :id");
        $stmt->execute([':id' => $actaId]);
        $acta = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$acta || empty($acta['evidencia_path'])) {
            http_response_code(404);
            echo 'Evidencia no encontrada.';
            return;
        }

        $base = realpath(dirname(__DIR__, 2) . '/storage/novedades');
        $real = realpath(dirname(__DIR__, 2) . '/' . ltrim($acta['evidencia_path'], '/'));
        if ($base === false || $real === false || strpos($real, $base) !== 0 || !is_file($real)) {
            http_response_code(404);
            echo 'Evidencia no disponible.';
            return;
        }

        header('Content-Type: ' . ($acta['evidencia_mime'] ?: 'application/octet-stream'));
        header('Content-Length: ' . filesize($real));
        header('X-Content-Type-Options: nosniff');
        readfile($real);
        exit;
    }

    public function showAsignar(): void
    {
        $id = (int)$this->get('id');
        $usuario = \Core\Session::getUser();

        // O-5: con el flag D2 activo, el motor propone con score explicable;
        // sin flag, se conserva el ranking D1 del MCAI.
        $dispatch = new \App\Services\DispatchService();
        $propuesta = null;
        $candidatos = [];
        if ($dispatch->habilitado()) {
            $resultado = $dispatch->proponer($id, (int)$usuario['id']);
            $propuesta = $resultado['propuesta'];
            $candidatos = $resultado['ranking'];
            // El ranking D2 ya viene filtrado por agenda: todos pueden atender
            foreach ($candidatos as &$c) {
                $c['puede_atender'] = true;
            }
            unset($c);
        }
        if (empty($candidatos)) {
            $candidatos = $this->mcaiService->getRecommendedCandidates($id);
        }

        // P-2: aseguramiento declarado del paciente (solo vigentes) +
        // capacidad de marcarlo verificado (insurances.verify)
        $aseguramiento = new \App\Services\AseguramientoService();
        $pacienteId = (int)\Core\Database::getInstance()
            ->query("SELECT paciente_id FROM solicitudes WHERE id = " . $id)->fetchColumn();
        $afiliaciones = $pacienteId ? $aseguramiento->afiliaciones($pacienteId, true) : [];

        $this->view('coordinador/asignar', [
            'solicitud_id'    => $id,
            'candidatos'      => $candidatos,
            'propuesta'       => $propuesta,
            'afiliaciones'    => $afiliaciones,
            'puede_verificar' => (new \App\Services\AuthorizationService())->can((int)$usuario['id'], 'insurances.verify'),
        ], 'main');
    }

    /**
     * GET coordinador/fusion — P-4 (02 §7): fusión de duplicados
     */
    public function fusion(): void
    {
        $servicio = new \App\Services\FusionPacientesService();
        $q = trim((string)$this->get('q', ''));
        $idA = (int)$this->get('a', 0);
        $idB = (int)$this->get('b', 0);

        $previa = null;
        if ($idA && $idB) {
            $r = $servicio->previa($idA, $idB);
            $previa = $r['success'] ? $r['data'] : null;
            if (!$r['success']) {
                $this->flash('error', $r['message']);
            }
        }

        $this->view('coordinador/fusion', [
            'title'      => 'Fusión de pacientes duplicados',
            'q'          => $q,
            'resultados' => $q !== '' ? $servicio->buscar($q) : [],
            'a'          => $idA,
            'b'          => $idB,
            'previa'     => $previa,
        ], 'main');
    }

    /**
     * POST coordinador/fusion/ejecutar — P-4
     */
    public function postFusion(): void
    {
        $usuario = \Core\Session::getUser();
        $r = (new \App\Services\FusionPacientesService())->fusionar(
            (int)($_POST['superviviente_id'] ?? 0),
            (int)($_POST['absorbido_id'] ?? 0),
            (int)$usuario['id'],
            (string)($_POST['motivo'] ?? '')
        );
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('coordinador/fusion');
    }

    /**
     * POST coordinador/aseguramiento/verificar — P-2
     */
    public function postVerificarAseguramiento(): void
    {
        $usuario = \Core\Session::getUser();
        $res = (new \App\Services\AseguramientoService())
            ->verificar((int)($_POST['afiliacion_id'] ?? 0), (int)$usuario['id']);
        $this->flash($res['success'] ? 'success' : 'error', $res['message']);
        $this->redirect('coordinador/asignar?id=' . (int)($_POST['solicitud_id'] ?? 0));
    }

    public function validarPago(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::isValid($_POST['csrf_token'] ?? '')) {
            $this->redirect('/coordinador/bandeja');
            return;
        }

        $usuario = \Core\Session::getUser();
        $solicitudId = (int)$_POST['solicitud_id'];
        $esValido = (bool)$_POST['es_valido'];
        $motivo = $_POST['motivo'] ?? '';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        $res = $this->coordinadorService->validarPago($solicitudId, $esValido, $motivo, (int)$usuario['id'], $ip);
        if ($res['success']) {
            $this->flash('success', $res['message']);
        } else {
            $this->flash('error', $res['message']);
        }
        $this->redirect('/coordinador/bandeja');
    }

    public function asignar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::isValid($_POST['csrf_token'] ?? '')) {
            $this->redirect('/coordinador/bandeja');
            return;
        }

        $usuario = \Core\Session::getUser();
        $solicitudId = (int)$_POST['solicitud_id'];
        $profesionalId = (int)$_POST['profesional_id'];
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        $res = $this->coordinadorService->asignarProfesionalManual($solicitudId, $profesionalId, (int)$usuario['id'], $ip);

        if ($res['success']) {
            // O-5: cierra la propuesta D2 viva (confirmada o cambiada con motivo)
            try {
                (new \App\Services\DispatchService())->resolverTrasAsignacion(
                    $solicitudId, $profesionalId, (int)$usuario['id'],
                    (string)($_POST['motivo_cambio'] ?? '')
                );
            } catch (\Throwable $e) {
                error_log('Dispatch resolver: ' . $e->getMessage());
            }
            $this->flash('success', $res['message']);
        } else {
            $this->flash('error', $res['message']);
        }
        $this->redirect('/coordinador/bandeja');
    }

    public function reasignar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::isValid($_POST['csrf_token'] ?? '')) {
            $this->redirect('/coordinador/bandeja');
            return;
        }

        $usuario = \Core\Session::getUser();
        $solicitudId = (int)$_POST['solicitud_id'];
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        $res = $this->coordinadorService->reasignar($solicitudId, (int)$usuario['id'], $ip);

        if ($res['success']) {
            $this->flash('success', $res['message']);
        } else {
            $this->flash('error', $res['message']);
        }
        $this->redirect('/coordinador/bandeja');
    }

    /**
     * GET /coordinador/reembolsos — circuito de devoluciones (F-2).
     * El coordinador SOLICITA; autoriza y ejecuta el administrador.
     */
    public function reembolsos(): void
    {
        $service = new \App\Services\ReembolsoService();
        $this->view('coordinador/reembolsos', [
            'title'      => 'Reembolsos',
            'reembolsos' => $service->listar(),
            'casos'      => $service->casosReembolsables(),
            'origenes'   => \App\Services\ReembolsoService::ORIGENES,
        ], 'main');
    }

    /**
     * POST /coordinador/reembolsos/solicitar
     */
    public function solicitarReembolso(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::isValid($_POST['csrf_token'] ?? '')) {
            $this->redirect('/coordinador/reembolsos');
            return;
        }

        $usuario = \Core\Session::getUser();
        $result = (new \App\Services\ReembolsoService())->solicitar(
            (int)($_POST['solicitud_id'] ?? 0),
            (float)($_POST['monto'] ?? 0),
            (string)($_POST['motivo'] ?? ''),
            (string)($_POST['origen'] ?? ''),
            (int)$usuario['id'],
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
        );

        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('coordinador/reembolsos');
    }

    /**
     * GET /coordinador/reprogramaciones — peticiones de reprogramación
     * de citas asignadas cuyo profesional no tenía el nuevo slot (O-4).
     */
    public function reprogramaciones(): void
    {
        $this->view('coordinador/reprogramaciones', [
            'title'      => 'Reprogramaciones',
            'pendientes' => (new \App\Services\ReprogramacionService())->pendientes(),
        ], 'main');
    }

    /**
     * POST /coordinador/reprogramaciones/resolver — aprobar/reasignar/rechazar (O-4).
     */
    public function postResolverReprogramacion(): void
    {
        $usuario = \Core\Session::getUser();
        $result = (new \App\Services\ReprogramacionService())->resolver(
            (int)($_POST['reprogramacion_id'] ?? 0),
            (string)($_POST['accion'] ?? ''),
            (int)$usuario['id'],
            (string)($_POST['motivo'] ?? ''),
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
        );

        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('coordinador/reprogramaciones');
    }

    /**
     * GET /coordinador/ordenes — bandeja operativa de órdenes médicas (C-4).
     * Solo metadatos operativos, sin contenido clínico (04 §5).
     */
    public function ordenes(): void
    {
        $service = new \App\Services\OrdenMedicaService();
        $this->view('coordinador/ordenes', [
            'title'   => 'Órdenes médicas',
            'ordenes' => $service->bandejaOperativa(),
            'tipos'   => \App\Services\OrdenMedicaService::TIPOS,
        ], 'main');
    }

    /**
     * POST /coordinador/ordenes/estado — programar/ejecutar/cancelar (C-4).
     */
    public function postOrdenEstado(): void
    {
        $usuario = \Core\Session::getUser();
        $result = (new \App\Services\OrdenMedicaService())->cambiarEstado(
            (int)($_POST['orden_id'] ?? 0),
            (string)($_POST['estado'] ?? ''),
            (int)$usuario['id'],
            (string)($_POST['motivo'] ?? ''),
            $_FILES['resultado'] ?? null
        );

        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('coordinador/ordenes');
    }
}
