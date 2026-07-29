<?php

namespace App\Controllers;

use App\Services\ProfesionalService;
use Core\Controller;
use Core\Session;

class ProfesionalController extends Controller
{
    private ProfesionalService $profesionalService;

    public function __construct()
    {
        parent::__construct();
        $this->profesionalService = new ProfesionalService();
    }

    /**
     * GET /profesional/agenda
     */
    public function agenda()
    {
        $user = Session::getUser();
        if (!$user || !isset($user['id'])) {
            Session::flash('error', 'Sesión no válida.');
            $this->redirect('auth/login');
        }
        $usuarioId = (int)$user['id'];
        $result = $this->profesionalService->getAgenda($usuarioId);

        if (!$result['success']) {
            Session::flash('error', $result['message']);
            // Redirigir a login o mostrar 403. Por defecto vamos al home/login.
            $this->redirect('auth/login');
        }

        $this->view('profesional/agenda', [
            'title' => 'Mi Agenda',
            'agenda' => $result['data']
        ]);
    }

    /**
     * GET /profesional/cita/detalle
     */
    public function detalleCita()
    {
        $user = Session::getUser();
        if (!$user || !isset($user['id'])) {
            Session::flash('error', 'Sesión no válida.');
            $this->redirect('auth/login');
        }
        $usuarioId = (int)$user['id'];
        $solicitudId = (int)($_GET['id'] ?? 0);

        if ($solicitudId <= 0) {
            Session::flash('error', 'Solicitud inválida.');
            $this->redirect('profesional/agenda');
        }

        $result = $this->profesionalService->getDetalleCita($solicitudId, $usuarioId);

        if (!$result['success']) {
            Session::flash('error', $result['message']);
            $this->redirect('profesional/agenda');
        }

        $this->view('profesional/detalle', [
            'title' => 'Detalle de Cita',
            'cita' => $result['data']
        ]);
    }

    /**
     * POST /profesional/cita/aceptar
     */
    public function postAceptar()
    {
        $user = Session::getUser();
        if (!$user || !isset($user['id'])) {
            Session::flash('error', 'Sesión no válida.');
            $this->redirect('auth/login');
        }
        $usuarioId = (int)$user['id'];
        $solicitudId = (int)($_POST['id'] ?? 0);

        if ($solicitudId <= 0) {
            Session::flash('error', 'Solicitud inválida.');
            $this->redirect('profesional/agenda');
        }

        $result = $this->profesionalService->procesarDecision($solicitudId, $usuarioId, 'ACEPTAR');

        if ($result['success']) {
            Session::flash('success', $result['message']);
        } else {
            Session::flash('error', $result['message']);
        }

        $this->redirect('profesional/agenda');
    }

    /**
     * POST /profesional/cita/rechazar
     */
    public function postRechazar()
    {
        $user = Session::getUser();
        if (!$user || !isset($user['id'])) {
            Session::flash('error', 'Sesión no válida.');
            $this->redirect('auth/login');
        }
        $usuarioId = (int)$user['id'];
        $solicitudId = (int)($_POST['id'] ?? 0);
        $motivo = $_POST['motivo'] ?? '';

        if ($solicitudId <= 0) {
            Session::flash('error', 'Solicitud inválida.');
            $this->redirect('profesional/agenda');
        }

        $result = $this->profesionalService->procesarDecision($solicitudId, $usuarioId, 'RECHAZAR', $motivo);

        if ($result['success']) {
            Session::flash('success', $result['message']);
        } else {
            Session::flash('error', $result['message']);
        }

        $this->redirect('profesional/agenda');
    }

    /**
     * POST /profesional/cita/iniciar
     */
    /**
     * GET /profesional/documentos — Mis Documentos (PR-2).
     */
    public function documentos()
    {
        $user = Session::getUser();
        if (!$user) {
            $this->redirect('auth/login');
        }
        $service = new \App\Services\DocumentosProfesionalService();
        $this->view('profesional/documentos', [
            'title' => 'Mis Documentos',
            'documentos' => $service->propios((int)$user['id']),
            'tipos' => \App\Services\DocumentosProfesionalService::TIPOS,
        ]);
    }

    /**
     * POST /profesional/documentos/subir
     */
    public function postDocumentoSubir()
    {
        $user = Session::getUser();
        if (!$user) {
            $this->redirect('auth/login');
        }
        $result = (new \App\Services\DocumentosProfesionalService())->subir(
            (int)$user['id'],
            (string)($_POST['tipo'] ?? ''),
            (string)($_POST['fecha_expedicion'] ?? '') ?: null,
            (string)($_POST['fecha_vencimiento'] ?? '') ?: null,
            $_FILES['archivo'] ?? []
        );
        Session::flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('profesional/documentos');
    }

    /**
     * GET /profesional/documentos/archivo?id= — sirve el archivo
     * (dueño, coordinador o admin).
     */
    public function documentoArchivo()
    {
        $user = Session::getUser();
        if (!$user) {
            $this->redirect('auth/login');
        }
        $doc = (new \App\Services\DocumentosProfesionalService())->archivo((int)($_GET['id'] ?? 0));
        $rolId = (int)$user['rol_id'];

        if (!$doc || (!in_array($rolId, [3, 4], true) && (int)$doc['dueno_usuario_id'] !== (int)$user['id'])) {
            http_response_code(404);
            echo 'Documento no encontrado.';
            return;
        }

        $base = realpath(dirname(__DIR__, 2) . '/storage/documentos_profesional');
        $real = realpath(dirname(__DIR__, 2) . '/' . ltrim($doc['ruta_archivo'], '/'));
        if ($base === false || $real === false || strpos($real, $base) !== 0 || !is_file($real)) {
            http_response_code(404);
            echo 'Archivo no disponible.';
            return;
        }

        header('Content-Type: ' . ($doc['mime_type'] ?: 'application/octet-stream'));
        header('Content-Length: ' . filesize($real));
        header('Content-Disposition: inline; filename="' . basename($doc['nombre_archivo'] ?: $real) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($real);
        exit;
    }

    /**
     * POST /profesional/cita/despacho — marca "en camino" o "llegada" (O-1).
     */
    public function postDespacho()
    {
        $user = Session::getUser();
        if (!$user || !isset($user['id'])) {
            Session::flash('error', 'Sesión no válida.');
            $this->redirect('auth/login');
        }

        $solicitudId = (int)($_POST['id'] ?? 0);
        $hito        = (string)($_POST['hito'] ?? '');

        if ($solicitudId <= 0) {
            Session::flash('error', 'Solicitud inválida.');
            $this->redirect('profesional/agenda');
        }

        $result = $this->profesionalService->marcarDespacho($solicitudId, (int)$user['id'], $hito);
        Session::flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('profesional/cita/detalle?id=' . $solicitudId);
    }

    /**
     * POST /profesional/cita/noshow — reporta acta de novedad (O-2).
     */
    public function postNoShow()
    {
        $user = Session::getUser();
        if (!$user || !isset($user['id'])) {
            Session::flash('error', 'Sesión no válida.');
            $this->redirect('auth/login');
        }

        $solicitudId = (int)($_POST['id'] ?? 0);
        $motivo      = (string)($_POST['motivo'] ?? '');
        $obs         = (string)($_POST['observaciones'] ?? '');

        $result = (new \App\Services\NoShowService())->reportar(
            $solicitudId,
            (int)$user['id'],
            'profesional',
            $motivo,
            $obs,
            $_FILES['evidencia'] ?? null
        );

        Session::flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect($result['success'] ? 'profesional/agenda' : 'profesional/cita/detalle?id=' . $solicitudId);
    }

    public function postIniciar()
    {
        $user = Session::getUser();
        if (!$user || !isset($user['id'])) {
            Session::flash('error', 'Sesión no válida.');
            $this->redirect('auth/login');
        }
        $usuarioId = (int)$user['id'];
        $solicitudId = (int)($_POST['id'] ?? 0);

        if ($solicitudId <= 0) {
            Session::flash('error', 'Solicitud inválida.');
            $this->redirect('profesional/agenda');
        }

        $result = $this->profesionalService->iniciarAtencion($solicitudId, $usuarioId);

        if ($result['success']) {
            Session::flash('success', $result['message']);
            // Redirigir a la historia clínica
            $atencionId = $result['data']['atencion_id'] ?? 0;
            $this->redirect('profesional/historia_clinica?solicitud_id=' . $solicitudId . '&atencion_id=' . $atencionId);
        } else {
            Session::flash('error', $result['message']);
            $this->redirect('profesional/agenda');
        }
    }

    /**
     * GET /profesional/historia_clinica
     * Vista de la Historia Clínica MVP
     */
    public function historiaClinica()
    {
        $user = Session::getUser();
        if (!$user || !isset($user['id'])) {
            $this->redirect('auth/login');
        }
        $usuarioId = (int)$user['id'];
        $atencionId = (int)($_GET['atencion_id'] ?? 0);

        if ($atencionId <= 0) {
            Session::flash('error', 'Falta el ID de atención.');
            $this->redirect('profesional/agenda');
        }

        $result = $this->profesionalService->getHistoriaClinica($atencionId, $usuarioId);
        
        if (!$result['success']) {
            Session::flash('error', $result['message']);
            $this->redirect('profesional/agenda');
        }

        // Evolución estructurada (C-1)
        $evolucionModel = new \App\Models\Evolucion();
        $atencionId = (int)$result['data']['atencion']['id'];
        $evolucion = $evolucionModel->findByAtencion($atencionId);
        if (!$evolucion) {
            $evolucionModel->crearDesdeAtencion($atencionId);
            $evolucion = $evolucionModel->findByAtencion($atencionId);
        }

        // Registro de lectura clínica (C-2, 04 §1.3)
        if ($evolucion) {
            $evolucionModel->registrarAcceso(
                $usuarioId,
                'profesional',
                (int)$evolucion['paciente_id'],
                (int)$evolucion['id'],
                $evolucion['estado'] === 'firmada' ? 'autoria' : 'atencion_activa'
            );
        }

        // C-3: expediente longitudinal + formulación del encuentro
        $antecedenteService = new \App\Services\AntecedenteService();
        $prescripcionService = new \App\Services\PrescripcionService();

        $this->view('profesional/historia_clinica', [
            'title' => 'Historia Clínica',
            'atencion' => $result['data']['atencion'],
            'solicitud' => $result['data']['solicitud'],
            'evolucion' => $evolucion,
            'signos' => $evolucion ? $evolucionModel->getSignos((int)$evolucion['id']) : null,
            'diagnosticos' => $evolucion ? $evolucionModel->getDiagnosticos((int)$evolucion['id']) : [],
            'adendas' => $evolucion ? $evolucionModel->getAdendas((int)$evolucion['id']) : [],
            'antecedentes' => $evolucion ? $antecedenteService->delPaciente(
                (int)$evolucion['paciente_id'],
                $evolucion['beneficiario_id'] !== null ? (int)$evolucion['beneficiario_id'] : null
            ) : [],
            'revision_antecedentes' => $evolucion ? $antecedenteService->revisionDe((int)$evolucion['id']) : null,
            'tipos_antecedente' => \App\Services\AntecedenteService::TIPOS,
            'prescripciones' => $evolucion ? $prescripcionService->deEvolucion((int)$evolucion['id']) : [],
            'vias_prescripcion' => \App\Services\PrescripcionService::VIAS,
            'ordenes' => $evolucion ? (new \App\Services\OrdenMedicaService())->deEvolucion((int)$evolucion['id']) : [],
            'tipos_orden' => \App\Services\OrdenMedicaService::TIPOS,
            'incapacidades' => $evolucion ? (new \App\Services\IncapacidadService())->deEvolucion((int)$evolucion['id']) : [],
            'tipos_incapacidad' => \App\Services\IncapacidadService::TIPOS,
            'consentimientos' => (new \App\Services\ConsentimientoService())->deSolicitud((int)$result['data']['solicitud']['id']),
            'tipos_consentimiento' => \App\Services\ConsentimientoService::TIPOS,
        ]);
    }

    /**
     * POST /profesional/ordenes/crear — emitir orden médica (C-4)
     */
    public function postOrden()
    {
        $user = Session::getUser();
        if (!$user) {
            $this->redirect('auth/login');
        }
        $atencionId = (int)($_POST['atencion_id'] ?? 0);
        $result = (new \App\Services\OrdenMedicaService())->emitir(
            (int)($_POST['evolucion_id'] ?? 0),
            $_POST,
            (int)$user['id']
        );
        Session::flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('profesional/historia_clinica?atencion_id=' . $atencionId);
    }

    /**
     * POST /profesional/ordenes/estado — ciclo operativo desde la HC (C-4).
     * El emisor gestiona sus propias órdenes; el resultado puede
     * adjuntarse al marcar 'ejecutada'.
     */
    public function postOrdenEstado()
    {
        $user = Session::getUser();
        if (!$user) {
            $this->redirect('auth/login');
        }
        $atencionId = (int)($_POST['atencion_id'] ?? 0);
        $ordenId = (int)($_POST['orden_id'] ?? 0);

        $service = new \App\Services\OrdenMedicaService();
        if (!$service->esEmisor($ordenId, (int)$user['id'])) {
            Session::flash('error', 'Solo el profesional que emitió la orden puede gestionarla aquí.');
            $this->redirect('profesional/historia_clinica?atencion_id=' . $atencionId);
            return;
        }

        $result = $service->cambiarEstado(
            $ordenId,
            (string)($_POST['estado'] ?? ''),
            (int)$user['id'],
            (string)($_POST['motivo'] ?? ''),
            $_FILES['resultado'] ?? null
        );
        Session::flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('profesional/historia_clinica?atencion_id=' . $atencionId);
    }

    /**
     * POST /profesional/incapacidades/crear — emitir certificado (C-4)
     */
    public function postIncapacidad()
    {
        $user = Session::getUser();
        if (!$user) {
            $this->redirect('auth/login');
        }
        $atencionId = (int)($_POST['atencion_id'] ?? 0);
        $result = (new \App\Services\IncapacidadService())->emitir(
            (int)($_POST['evolucion_id'] ?? 0),
            $_POST,
            (int)$user['id']
        );
        Session::flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('profesional/historia_clinica?atencion_id=' . $atencionId);
    }

    /**
     * POST /profesional/incapacidades/anular (C-4, inmutabilidad 04 §9.9)
     */
    public function postIncapacidadAnular()
    {
        $user = Session::getUser();
        if (!$user) {
            $this->redirect('auth/login');
        }
        $atencionId = (int)($_POST['atencion_id'] ?? 0);
        $result = (new \App\Services\IncapacidadService())->anular(
            (int)($_POST['incapacidad_id'] ?? 0),
            (string)($_POST['motivo'] ?? ''),
            (int)$user['id']
        );
        Session::flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('profesional/historia_clinica?atencion_id=' . $atencionId);
    }

    /**
     * GET /clinica/incapacidad?id= — certificado en PDF (C-4).
     * Pertenencia validada en el servicio.
     */
    public function incapacidad()
    {
        $user = Session::getUser();
        if (!$user) {
            $this->redirect('auth/login');
        }

        $service = new \App\Services\IncapacidadService();
        $datos = $service->datosCertificado((int)($_GET['id'] ?? 0), (int)$user['id'], (int)$user['rol_id']);

        if (!$datos) {
            http_response_code(404);
            Session::flash('error', 'La incapacidad no existe o no tienes acceso a ella.');
            $this->redirect((int)$user['rol_id'] === 1 ? 'paciente/solicitudes' : 'profesional/agenda');
            return;
        }

        $pdf = $service->generarPdf($datos);

        header('Content-Type: application/pdf');
        header('Content-Length: ' . strlen($pdf));
        header('Content-Disposition: inline; filename="incapacidad-' . $datos['codigo'] . '.pdf"');
        header('X-Content-Type-Options: nosniff');
        echo $pdf;
        exit;
    }

    /**
     * POST /profesional/consentimientos/solicitar (C-5)
     */
    public function postConsentimiento()
    {
        $user = Session::getUser();
        if (!$user) {
            $this->redirect('auth/login');
        }
        $atencionId = (int)($_POST['atencion_id'] ?? 0);
        $result = (new \App\Services\ConsentimientoService())->solicitar(
            (int)($_POST['solicitud_id'] ?? 0),
            (string)($_POST['tipo'] ?? ''),
            (int)$user['id'],
            (int)($_POST['evolucion_id'] ?? 0) ?: null
        );
        Session::flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect($atencionId > 0
            ? 'profesional/historia_clinica?atencion_id=' . $atencionId
            : 'profesional/cita/detalle?id=' . (int)($_POST['solicitud_id'] ?? 0));
    }

    /**
     * POST /profesional/consentimientos/anular — solo pendientes (C-5)
     */
    public function postConsentimientoAnular()
    {
        $user = Session::getUser();
        if (!$user) {
            $this->redirect('auth/login');
        }
        $atencionId = (int)($_POST['atencion_id'] ?? 0);
        $result = (new \App\Services\ConsentimientoService())->anular(
            (int)($_POST['consentimiento_id'] ?? 0),
            (string)($_POST['motivo'] ?? ''),
            (int)$user['id']
        );
        Session::flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect($atencionId > 0
            ? 'profesional/historia_clinica?atencion_id=' . $atencionId
            : 'profesional/cita/detalle?id=' . (int)($_POST['solicitud_id'] ?? 0));
    }

    /**
     * GET /clinica/consentimiento?id= — documento PDF (C-5).
     * Pertenencia validada en el servicio.
     */
    public function consentimientoPdf()
    {
        $user = Session::getUser();
        if (!$user) {
            $this->redirect('auth/login');
        }

        $service = new \App\Services\ConsentimientoService();
        $datos = $service->detalle((int)($_GET['id'] ?? 0), (int)$user['id'], (int)$user['rol_id']);

        if (!$datos) {
            http_response_code(404);
            Session::flash('error', 'El consentimiento no existe o no tienes acceso a él.');
            $this->redirect((int)$user['rol_id'] === 1 ? 'paciente/solicitudes' : 'profesional/agenda');
            return;
        }

        $pdf = $service->generarPdf($datos);

        header('Content-Type: application/pdf');
        header('Content-Length: ' . strlen($pdf));
        header('Content-Disposition: inline; filename="consentimiento-' . $datos['codigo'] . '.pdf"');
        header('X-Content-Type-Options: nosniff');
        echo $pdf;
        exit;
    }

    /**
     * GET /clinica/consentimiento/firma?id= — trazo de la firma (C-5).
     */
    public function consentimientoFirma()
    {
        $user = Session::getUser();
        if (!$user) {
            $this->redirect('auth/login');
        }

        $ruta = (new \App\Services\ConsentimientoService())
            ->rutaFirma((int)($_GET['id'] ?? 0), (int)$user['id'], (int)$user['rol_id']);

        if ($ruta === null) {
            http_response_code(404);
            exit;
        }

        header('Content-Type: image/png');
        header('Content-Length: ' . (string)filesize($ruta));
        readfile($ruta);
        exit;
    }

    /**
     * GET /clinica/orden/resultado?id= — resultado adjunto de una orden (C-4).
     */
    public function ordenResultado()
    {
        $user = Session::getUser();
        if (!$user) {
            $this->redirect('auth/login');
        }

        $archivo = (new \App\Services\OrdenMedicaService())
            ->rutaResultado((int)($_GET['id'] ?? 0), (int)$user['id'], (int)$user['rol_id']);

        if ($archivo === null) {
            http_response_code(404);
            exit;
        }

        header('Content-Type: ' . $archivo['mime']);
        header('Content-Length: ' . (string)filesize($archivo['ruta']));
        header('Content-Disposition: inline; filename="' . basename($archivo['nombre']) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($archivo['ruta']);
        exit;
    }

    /**
     * POST /profesional/antecedentes/crear (C-3)
     */
    public function postAntecedente()
    {
        $user = Session::getUser();
        if (!$user) {
            $this->redirect('auth/login');
        }
        $atencionId = (int)($_POST['atencion_id'] ?? 0);
        $result = (new \App\Services\AntecedenteService())->crear(
            (int)($_POST['evolucion_id'] ?? 0),
            (string)($_POST['tipo'] ?? ''),
            (string)($_POST['descripcion'] ?? ''),
            (int)$user['id']
        );
        Session::flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('profesional/historia_clinica?atencion_id=' . $atencionId);
    }

    /**
     * POST /profesional/antecedentes/estado — resolver/descartar/reactivar (C-3)
     */
    public function postAntecedenteEstado()
    {
        $user = Session::getUser();
        if (!$user) {
            $this->redirect('auth/login');
        }
        $atencionId = (int)($_POST['atencion_id'] ?? 0);
        $result = (new \App\Services\AntecedenteService())->cambiarEstado(
            (int)($_POST['antecedente_id'] ?? 0),
            (string)($_POST['estado'] ?? ''),
            (int)($_POST['evolucion_id'] ?? 0),
            (int)$user['id']
        );
        Session::flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('profesional/historia_clinica?atencion_id=' . $atencionId);
    }

    /**
     * POST /profesional/antecedentes/revision — constancia del encuentro (C-3)
     */
    public function postRevisionAntecedentes()
    {
        $user = Session::getUser();
        if (!$user) {
            $this->redirect('auth/login');
        }
        $atencionId = (int)($_POST['atencion_id'] ?? 0);
        $result = (new \App\Services\AntecedenteService())->registrarRevision(
            (int)($_POST['evolucion_id'] ?? 0),
            (string)($_POST['resultado'] ?? ''),
            (int)$user['id']
        );
        Session::flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('profesional/historia_clinica?atencion_id=' . $atencionId);
    }

    /**
     * POST /profesional/prescripciones/crear — emitir fórmula (C-3)
     */
    public function postPrescripcion()
    {
        $user = Session::getUser();
        if (!$user) {
            $this->redirect('auth/login');
        }
        $atencionId = (int)($_POST['atencion_id'] ?? 0);

        // El formulario envía arreglos paralelos por campo
        $items = [];
        $nombres = (array)($_POST['medicamento_nombre'] ?? []);
        foreach ($nombres as $i => $nombre) {
            $items[] = [
                'medicamento_nombre' => $nombre,
                'concentracion'      => $_POST['concentracion'][$i] ?? '',
                'forma_farmaceutica' => $_POST['forma_farmaceutica'][$i] ?? '',
                'dosis'              => $_POST['dosis'][$i] ?? '',
                'via'                => $_POST['via'][$i] ?? 'oral',
                'frecuencia'         => $_POST['frecuencia'][$i] ?? '',
                'duracion'           => $_POST['duracion'][$i] ?? '',
                'indicaciones'       => $_POST['indicaciones'][$i] ?? '',
            ];
        }

        $result = (new \App\Services\PrescripcionService())->emitir(
            (int)($_POST['evolucion_id'] ?? 0),
            $items,
            (int)$user['id']
        );
        Session::flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('profesional/historia_clinica?atencion_id=' . $atencionId);
    }

    /**
     * POST /profesional/prescripciones/anular (C-3, inmutabilidad 04 §9.9)
     */
    public function postPrescripcionAnular()
    {
        $user = Session::getUser();
        if (!$user) {
            $this->redirect('auth/login');
        }
        $atencionId = (int)($_POST['atencion_id'] ?? 0);
        $result = (new \App\Services\PrescripcionService())->anular(
            (int)($_POST['prescripcion_id'] ?? 0),
            (string)($_POST['motivo'] ?? ''),
            (int)$user['id']
        );
        Session::flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('profesional/historia_clinica?atencion_id=' . $atencionId);
    }

    /**
     * GET /clinica/formula?id= — fórmula médica en PDF (C-3).
     * Pertenencia validada en el servicio: paciente dueño, profesional
     * emisor o rol interno.
     */
    public function formula()
    {
        $user = Session::getUser();
        if (!$user) {
            $this->redirect('auth/login');
        }

        $service = new \App\Services\PrescripcionService();
        $datos = $service->datosFormula((int)($_GET['id'] ?? 0), (int)$user['id'], (int)$user['rol_id']);

        if (!$datos) {
            http_response_code(404);
            Session::flash('error', 'La fórmula no existe o no tienes acceso a ella.');
            $this->redirect((int)$user['rol_id'] === 1 ? 'paciente/solicitudes' : 'profesional/agenda');
            return;
        }

        $pdf = $service->generarPdf($datos);

        header('Content-Type: application/pdf');
        header('Content-Length: ' . strlen($pdf));
        header('Content-Disposition: inline; filename="formula-' . $datos['codigo'] . '.pdf"');
        header('X-Content-Type-Options: nosniff');
        echo $pdf;
        exit;
    }

    /**
     * POST /profesional/historia_clinica/adenda — adenda sobre evolución firmada (C-2).
     */
    public function postAdenda()
    {
        $user = Session::getUser();
        if (!$user || !isset($user['id'])) {
            $this->redirect('auth/login');
        }
        $atencionId = (int)($_POST['atencion_id'] ?? 0);
        $tipo = (string)($_POST['tipo'] ?? '');
        $contenido = (string)($_POST['contenido'] ?? '');

        $evolucionModel = new \App\Models\Evolucion();
        $evolucion = $evolucionModel->findByAtencion($atencionId);

        if ($evolucion && $evolucionModel->agregarAdenda((int)$evolucion['id'], (int)$user['id'], $tipo, $contenido)) {
            (new \App\Models\Auditoria())->log(
                (int)$user['id'], 'adenda_hc', 'evolucion_adendas', (int)$evolucion['id'],
                null, ['tipo' => $tipo], $_SERVER['REMOTE_ADDR'] ?? null, null
            );
            Session::flash('success', 'Adenda firmada y agregada a la historia clínica.');
        } else {
            Session::flash('error', 'No fue posible agregar la adenda (solo el firmante puede adendar evoluciones firmadas).');
        }
        $this->redirect('profesional/historia_clinica?atencion_id=' . $atencionId);
    }

    /**
     * GET /api/profesional/cie10?q= — búsqueda type-ahead del catálogo.
     */
    public function apiCie10()
    {
        header('Content-Type: application/json; charset=utf-8');
        $q = trim((string)($_GET['q'] ?? ''));
        if (mb_strlen($q) < 2) {
            echo json_encode(['success' => true, 'resultados' => []]);
            return;
        }
        $resultados = (new \App\Models\Evolucion())->buscarCie10($q);
        echo json_encode(['success' => true, 'resultados' => $resultados], JSON_UNESCAPED_UNICODE);
    }

    /**
     * POST /profesional/historia_clinica/guardar
     * Guarda borrador de la historia clínica
     */
    public function postGuardarHistoriaClinica()
    {
        $user = Session::getUser();
        if (!$user || !isset($user['id'])) {
            $this->redirect('auth/login');
        }
        $usuarioId = (int)$user['id'];
        $atencionId = (int)($_POST['atencion_id'] ?? 0);

        if ($atencionId <= 0) {
            Session::flash('error', 'Atención inválida.');
            $this->redirect('profesional/agenda');
        }

        // Evolución estructurada (C-1)
        $data = [
            'enfermedad_actual'  => $_POST['enfermedad_actual'] ?? '',
            'examen_fisico'      => $_POST['examen_fisico'] ?? '',
            'analisis_evolucion' => $_POST['analisis_evolucion'] ?? '',
            'plan_manejo'        => $_POST['plan_manejo'] ?? '',
            'recomendaciones'    => $_POST['recomendaciones'] ?? '',
            'observaciones'      => $_POST['observaciones'] ?? '',
            'signos'             => $_POST['signos'] ?? [],
            'diagnosticos_json'  => $_POST['diagnosticos_json'] ?? '[]',
        ];

        $result = $this->profesionalService->guardarBorradorHistoriaClinica($atencionId, $usuarioId, $data);

        if ($result['success']) {
            Session::flash('success', $result['message']);
        } else {
            Session::flash('error', $result['message']);
        }

        $this->redirect('profesional/historia_clinica?atencion_id=' . $atencionId);
    }

    /**
     * POST /profesional/historia_clinica/finalizar
     * Cierre clínico definitivo (MVP)
     */
    public function postFinalizarHistoriaClinica()
    {
        $user = Session::getUser();
        if (!$user || !isset($user['id'])) {
            $this->redirect('auth/login');
        }
        $usuarioId = (int)$user['id'];
        $atencionId = (int)($_POST['atencion_id'] ?? 0);

        if ($atencionId <= 0) {
            Session::flash('error', 'Atención inválida.');
            $this->redirect('profesional/agenda');
        }

        $result = $this->profesionalService->finalizarAtencion($atencionId, $usuarioId);

        if ($result['success']) {
            Session::flash('success', $result['message']);
            // Se redirige a la agenda porque la atención ya cerr
            $this->redirect('profesional/agenda');
        } else {
            Session::flash('error', $result['message']);
            $this->redirect('profesional/historia_clinica?atencion_id=' . $atencionId);
        }
    }

    /**
     * POST /profesional/cita/finalizar
     *
     * Ruta legacy: resuelve la atención activa de la solicitud y delega en el
     * cierre clínico oficial (el flujo principal es la Historia Clínica).
     */
    public function postFinalizar()
    {
        $user = Session::getUser();
        if (!$user || !isset($user['id'])) {
            Session::flash('error', 'Sesión no válida.');
            $this->redirect('auth/login');
        }
        $usuarioId = (int)$user['id'];
        $solicitudId = (int)($_POST['id'] ?? 0);

        if ($solicitudId <= 0) {
            Session::flash('error', 'Solicitud inválida.');
            $this->redirect('profesional/agenda');
        }

        $atencion = (new \App\Models\Atencion())->findUltimaBySolicitud($solicitudId);
        if (!$atencion) {
            Session::flash('error', 'La solicitud no tiene una atención iniciada.');
            $this->redirect('profesional/agenda');
        }

        $result = $this->profesionalService->finalizarAtencion((int)$atencion['id'], $usuarioId);

        if ($result['success']) {
            Session::flash('success', $result['message']);
        } else {
            Session::flash('error', $result['message']);
        }

        $this->redirect('profesional/agenda');
    }
}
