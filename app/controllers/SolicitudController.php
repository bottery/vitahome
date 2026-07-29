<?php

namespace App\Controllers;

use App\Services\SolicitudService;
use App\Models\Paciente;
use App\Helpers\SessionHelper;
use Core\Csrf;
use Core\Controller;

class SolicitudController extends Controller
{
    private SolicitudService $solicitudService;

    public function __construct()
    {
        parent::__construct();
        $this->solicitudService = new SolicitudService();
    }

    /**
     * Muestra el formulario para crear una nueva solicitud
     * GET /paciente/solicitar
     */
    public function showCreateForm(): void
    {
        // 1. Validar Rol
        $usuario = \Core\Session::getUser();
        if (!$usuario || (int)$usuario['rol_id'] !== 1) { // 1 = paciente
            $this->redirect('/auth/login');
            return;
        }

        // 2. Obtener paciente ID
        $pacienteModel = new Paciente();
        $pacienteData = $pacienteModel->findByUsuarioId((int)$usuario['id']);

        if (!$pacienteData) {
            $this->redirect('/auth/login');
            return;
        }

        // 3. Obtener catálogos reales mediante el servicio autorizado (Arquitectura MVC limpia)
        $catalogos = $this->solicitudService->getCatalogosParaSolicitud((int)$pacienteData['id']);

        // Datos para el frontend
        $data = [
            'title' => 'Solicitar Servicio',
            'breadcrumb' => [
                ['label' => 'Inicio', 'url' => 'paciente/dashboard'],
                ['label' => 'Solicitar Servicio']
            ],
            'especialidades' => $catalogos['especialidades'],
            'modalidades'    => $catalogos['modalidades'],
            'direcciones'    => $catalogos['direcciones'],
            'beneficiarios'  => $catalogos['beneficiarios'],
        ];

        $this->view('paciente/solicitar', $data, 'main');
    }

    /**
     * API: horarios disponibles + tarifa para una fecha/especialidad/modalidad.
     * GET /api/paciente/slots?especialidad_id=&modalidad_id=&fecha=YYYY-MM-DD
     *
     * Alimenta el selector de slots del formulario "Solicitar Servicio":
     * el paciente solo puede elegir horarios que algún profesional
     * realmente puede atender.
     */
    public function apiSlots(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $usuario = \Core\Session::getUser();
        if (!$usuario || (int)$usuario['rol_id'] !== 1) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'No autorizado.']);
            return;
        }

        $especialidadId = (int)($_GET['especialidad_id'] ?? 0);
        $modalidadId    = (int)($_GET['modalidad_id'] ?? 0);
        $fecha          = (string)($_GET['fecha'] ?? '');

        if ($especialidadId <= 0 || $modalidadId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Parámetros incompletos.']);
            return;
        }

        $availability = new \App\Services\AvailabilityService();
        $slots = $availability->getSlotsDisponibles($fecha, $especialidadId, $modalidadId);

        $tarifaModel = new \App\Models\Tarifa();
        $tarifa = $tarifaModel->getTarifaEstandar($especialidadId, $modalidadId);

        echo json_encode([
            'success' => true,
            'fecha'   => $fecha,
            'slots'   => $slots,
            'tarifa'  => $tarifa ? (float)$tarifa['monto'] : null,
        ]);
    }

    /**
     * Procesa la creación de una solicitud

     * POST /paciente/solicitudes/crear
     */
    public function create(): void
    {
        // 1. Validar método
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->respondOrRedirect(false, 'Método no permitido.', [], '/paciente/solicitudes', 405);
            return;
        }

        // 2. Validar CSRF
        $csrfToken = $_POST['csrf_token'] ?? '';
        if (!Csrf::isValid($csrfToken)) {
            $this->respondOrRedirect(false, 'Token de seguridad inválido.', [], '/paciente/solicitudes', 403);
            return;
        }

        // 3. Validar Rol (El router/middleware ya debería hacerlo, doble seguridad)
        $usuario = \Core\Session::getUser();
        if (!$usuario || (int)$usuario['rol_id'] !== 1) { // 1 = paciente
            $this->respondOrRedirect(false, 'Acceso denegado.', [], '/auth/login', 403);
            return;
        }

        // 4. Obtener ID interno del paciente
        $pacienteModel = new Paciente();
        $pacienteData = $pacienteModel->findByUsuarioId((int)$usuario['id']);
        
        if (!$pacienteData) {
            $this->respondOrRedirect(false, 'No se encontró el perfil de paciente.', [], '/auth/login', 404);
            return;
        }

        // 5. Ejecutar servicio
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

        $result = $this->solicitudService->createSolicitud(
            (int)$usuario['id'],
            (int)$pacienteData['id'],
            $_POST,
            $ip,
            $userAgent
        );

        // 6. Responder según resultado y tipo de petición
        if ($result['success']) {
            $msg = $result['message'] . ' Código de seguimiento: ' . ($result['data']['codigo'] ?? '');
            $this->flash('success', $msg);
            $this->respondOrRedirect(true, $msg, $result['data'] ?? [], '/pagos/checkout?id=' . $result['data']['pago_id']);
        } else {
            // Manejar errores como string para Flash
            $errorMsg = $result['message'];
            if (!empty($result['errors'])) {
                // Solo adjuntar los errores si es redirect, para JSON se devuelven en el campo errors
                $errorValues = [];
                foreach ($result['errors'] as $field => $messages) {
                    if (is_array($messages)) {
                        $errorValues = array_merge($errorValues, $messages);
                    } else {
                        $errorValues[] = $messages;
                    }
                }
                $errorMsg .= ' ' . implode(' ', $errorValues);
            }
            $this->flash('error', $errorMsg);
            
            // Retornar al formulario con los datos ingresados
            foreach ($_POST as $key => $value) {
                if ($key !== 'password' && $key !== 'csrf_token' && is_string($value)) {
                    $this->flash('old_' . $key, $value);
                }
            }
            
            $this->respondOrRedirect(false, $result['message'], ['errors' => $result['errors'] ?? []], '/paciente/solicitar', 400);
        }
    }

    /**
     * Lista las solicitudes del paciente
     * GET /paciente/solicitudes
     */
    public function index(): void
    {
        $usuario = \Core\Session::getUser();
        if (!$usuario || (int)$usuario['rol_id'] !== 1) { 
            $this->redirect('/auth/login');
            return;
        }

        $result = $this->solicitudService->getListByPaciente((int)$usuario['id']);

        if (!$result['success']) {
            $this->flash('error', $result['message']);
            $this->redirect('/paciente/dashboard');
            return;
        }

        $data = [
            'title' => 'Mis Solicitudes',
            'solicitudes' => $result['data'],
            'breadcrumb' => [
                ['label' => 'Inicio', 'url' => 'paciente/dashboard'],
                ['label' => 'Mis Solicitudes']
            ]
        ];

        $this->view('paciente/solicitudes/index', $data, 'main');
    }

    /**
     * Muestra el detalle de una solicitud
     * GET /paciente/solicitudes/detalle?id=X
     */
    public function show(): void
    {
        $usuario = \Core\Session::getUser();
        if (!$usuario || (int)$usuario['rol_id'] !== 1) { 
            $this->redirect('/auth/login');
            return;
        }

        $id = (int)$this->get('id');
        if ($id <= 0) {
            $this->redirect('/paciente/solicitudes');
            return;
        }

        $result = $this->solicitudService->getDetalleByPaciente($id, (int)$usuario['id']);

        if (!$result['success']) {
            $this->flash('error', $result['message']);
            $this->redirect('/paciente/solicitudes');
            return;
        }

        $data = [
            'title' => 'Detalle de Solicitud',
            'solicitud' => $result['data'],
            'reembolso' => (new \App\Services\ReembolsoService())->deSolicitud($id),
            'formulas' => (new \App\Services\PrescripcionService())->deSolicitud($id),
            'ordenes' => (new \App\Services\OrdenMedicaService())->deSolicitud($id),
            'incapacidades' => (new \App\Services\IncapacidadService())->deSolicitud($id),
            'reprogramacion' => (new \App\Services\ReprogramacionService())->deSolicitud($id),
            'consentimientos' => (new \App\Services\ConsentimientoService())->deSolicitud($id),
            'sesion_telemedicina' => (new \App\Services\TelemedicinaService())->porSolicitud($id),
            'farmacia_habilitada' => ($farmaciaSrv = new \App\Services\FarmaciaService())->habilitado(),
            'farmacias' => $farmaciaSrv->habilitado() ? $farmaciaSrv->farmacias() : [],
            'pedidos_farmacia' => $farmaciaSrv->pedidosDeSolicitud($id),
            'direcciones_entrega' => \Core\Database::getInstance()
                ->query("SELECT d.id, d.etiqueta, d.direccion FROM direcciones d
                         INNER JOIN pacientes p ON d.paciente_id = p.id
                         WHERE p.usuario_id = " . (int)\Core\Session::getUser()['id'] . " AND d.activo = 1
                         ORDER BY d.principal DESC")->fetchAll(\PDO::FETCH_ASSOC),
            'motivos_cancelacion' => $result['data']['puede_cancelar']
                ? $this->solicitudService->getMotivosCancelacionPaciente()
                : [],
            'breadcrumb' => [
                ['label' => 'Inicio', 'url' => 'paciente/dashboard'],
                ['label' => 'Mis Solicitudes', 'url' => 'paciente/solicitudes'],
                ['label' => 'Detalle ' . $result['data']['codigo']]
            ]
        ];

        $this->view('paciente/solicitudes/detalle', $data, 'main');
    }

    /**
     * Cancela una solicitud del paciente (con motivo).
     * POST /paciente/solicitudes/cancelar
     */
    public function cancelar(): void
    {
        $usuario = \Core\Session::getUser();
        if (!$usuario || (int)$usuario['rol_id'] !== 1) {
            $this->redirect('/auth/login');
            return;
        }

        $solicitudId = (int)($_POST['solicitud_id'] ?? 0);
        $motivoId    = (int)($_POST['motivo_id'] ?? 0);
        $comentario  = trim((string)($_POST['comentario'] ?? ''));

        $result = $this->solicitudService->cancelar(
            $solicitudId,
            (int)$usuario['id'],
            $motivoId,
            $comentario,
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
        );

        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('paciente/solicitudes/detalle?id=' . $solicitudId);
    }

    /**
     * Formulario de reprogramación (selector de slots).
     * GET /paciente/solicitudes/reprogramar?id=X
     */
    public function showReprogramar(): void
    {
        $usuario = \Core\Session::getUser();
        if (!$usuario || (int)$usuario['rol_id'] !== 1) {
            $this->redirect('/auth/login');
            return;
        }

        $id = (int)$this->get('id');
        $result = $this->solicitudService->getDetalleByPaciente($id, (int)$usuario['id']);

        if (!$result['success']) {
            $this->flash('error', $result['message']);
            $this->redirect('/paciente/solicitudes');
            return;
        }

        if (empty($result['data']['puede_reprogramar']) && empty($result['data']['puede_solicitar_reprogramacion'])) {
            $this->flash('error', 'Esta solicitud ya no se puede reprogramar (está en curso o finalizada).');
            $this->redirect('paciente/solicitudes/detalle?id=' . $id);
            return;
        }

        $this->view('paciente/solicitudes/reprogramar', [
            'title'     => 'Reprogramar Solicitud',
            'solicitud' => $result['data'],
            'es_solicitud_asignada' => !empty($result['data']['puede_solicitar_reprogramacion']),
            'breadcrumb' => [
                ['label' => 'Inicio', 'url' => 'paciente/dashboard'],
                ['label' => 'Mis Solicitudes', 'url' => 'paciente/solicitudes'],
                ['label' => 'Reprogramar ' . $result['data']['codigo']]
            ]
        ], 'main');
    }

    /**
     * Ejecuta la reprogramación.
     * POST /paciente/solicitudes/reprogramar
     */
    public function reprogramar(): void
    {
        $usuario = \Core\Session::getUser();
        if (!$usuario || (int)$usuario['rol_id'] !== 1) {
            $this->redirect('/auth/login');
            return;
        }

        $solicitudId = (int)($_POST['solicitud_id'] ?? 0);
        $fecha       = (string)($_POST['fecha_solicitud'] ?? '');
        $horaInicio  = substr((string)($_POST['hora_inicio'] ?? ''), 0, 5);

        if (!empty($_POST['asignada'])) {
            // O-4 (05 §6): cita con profesional asignado — se SOLICITA
            $result = (new \App\Services\ReprogramacionService())->solicitar(
                $solicitudId,
                (int)$usuario['id'],
                $fecha,
                $horaInicio,
                (string)($_POST['motivo'] ?? ''),
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            );
        } else {
            $result = $this->solicitudService->reprogramar(
                $solicitudId,
                (int)$usuario['id'],
                $fecha,
                $horaInicio,
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            );
        }

        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        if ($result['success']) {
            $this->redirect('paciente/solicitudes/detalle?id=' . $solicitudId);
        } else {
            $this->redirect('paciente/solicitudes/reprogramar?id=' . $solicitudId);
        }
    }

    /**
     * GET /paciente/consentimientos/ver?id= — revisión y firma (C-5).
     */
    public function verConsentimiento(): void
    {
        $usuario = \Core\Session::getUser();
        $service = new \App\Services\ConsentimientoService();
        $con = $service->detalle((int)($_GET['id'] ?? 0), (int)$usuario['id'], (int)$usuario['rol_id']);

        if (!$con) {
            $this->flash('error', 'El consentimiento no existe o no tienes acceso a él.');
            $this->redirect('paciente/solicitudes');
            return;
        }

        $this->view('paciente/consentimientos/ver', [
            'title' => 'Consentimiento ' . $con['codigo'],
            'consentimiento' => $con,
            'tipos' => \App\Services\ConsentimientoService::TIPOS,
        ]);
    }

    /**
     * POST /paciente/consentimientos/firmar (C-5)
     */
    public function firmarConsentimiento(): void
    {
        $usuario = \Core\Session::getUser();
        $consentimientoId = (int)($_POST['consentimiento_id'] ?? 0);

        $firma = (string)($_POST['firma_png'] ?? '');
        $result = (new \App\Services\ConsentimientoService())->firmar(
            $consentimientoId,
            (int)$usuario['id'],
            $firma !== '' ? $firma : null,
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
        );

        $this->flash($result['success'] ? 'success' : 'error', $result['message']);
        $this->redirect('paciente/consentimientos/ver?id=' . $consentimientoId);
    }

    /**
     * Helpers para manejar la respuesta dual (AJAX JSON vs Redirección MVC)
     */
    private function isAjaxRequest(): bool
    {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    private function respondOrRedirect(bool $success, string $message, array $data = [], string $redirectUrl = '/', int $statusCode = 200): void
    {
        if ($this->isAjaxRequest()) {
            http_response_code($statusCode);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => $success,
                'message' => $message,
                'data'    => $data['data'] ?? $data, // Flatten data si es necesario
                'errors'  => $data['errors'] ?? null
            ]);
            exit;
        }

        $this->redirect($redirectUrl);
    }
}
