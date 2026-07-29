<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Session;
use App\Services\AuthorizationService;
use App\Services\TelemedicinaService;

/**
 * VitaHome — TM-1: Telemedicina, sala gestionada (07 §4)
 *
 * Rutas:
 *   telemedicina/sesion       [auth]  Sala de la sesión (paciente/profesional/monitor)
 *   telemedicina/entrar       [auth]  Registra entrada (pertenencia validada en el servicio)
 *   telemedicina/salir        [auth]  Registra salida
 *   telemedicina/finalizar    [can:telemedicine.host]
 *   coordinador/telemedicina  [can:telemedicine.monitor]  Tablero del día
 *   coordinador/telemedicina/crear   [can:telemedicine.monitor]
 *   coordinador/telemedicina/fallida [can:telemedicine.resolve_incidents]
 */
class TelemedicinaController extends Controller
{
    private TelemedicinaService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new TelemedicinaService();
    }

    /**
     * GET telemedicina/sesion — la sala (compartida por ambas partes)
     */
    public function sesion(): void
    {
        $usuario = Session::getUser();
        $sesion = $this->service->sesionParaUsuario((int)$this->get('id'), (int)$usuario['id']);

        if (!$sesion) {
            $this->flash('error', 'La sesión no existe o no tienes acceso a ella.');
            $this->redirect('');
            return;
        }

        $this->view('telemedicina/sesion', [
            'title'      => 'Consulta virtual ' . $sesion['codigo'],
            'sesion'     => $sesion,
            'conexiones' => $this->service->conexiones((int)$sesion['id']),
            'estados'    => TelemedicinaService::ESTADOS,
        ]);
    }

    /**
     * POST telemedicina/entrar
     */
    public function entrar(): void
    {
        $usuario = Session::getUser();
        $sesionId = (int)($_POST['sesion_id'] ?? 0);
        $r = $this->service->registrarEntrada($sesionId, (int)$usuario['id'],
            $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? null);
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('telemedicina/sesion?id=' . $sesionId);
    }

    /**
     * POST telemedicina/salir
     */
    public function salir(): void
    {
        $usuario = Session::getUser();
        $sesionId = (int)($_POST['sesion_id'] ?? 0);
        $r = $this->service->registrarSalida($sesionId, (int)$usuario['id'], $_SERVER['REMOTE_ADDR'] ?? '');
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('telemedicina/sesion?id=' . $sesionId);
    }

    /**
     * POST telemedicina/finalizar — solo el profesional (host)
     */
    public function finalizar(): void
    {
        $usuario = Session::getUser();
        $sesionId = (int)($_POST['sesion_id'] ?? 0);
        $calidad = ($_POST['calidad'] ?? '') !== '' ? (int)$_POST['calidad'] : null;
        $r = $this->service->finalizar($sesionId, (int)$usuario['id'], $calidad);
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('telemedicina/sesion?id=' . $sesionId);
    }

    // ================================================================
    // Coordinador
    // ================================================================

    /**
     * GET coordinador/telemedicina — tablero del día (solo metadatos)
     */
    public function tablero(): void
    {
        $usuario = Session::getUser();
        $fecha = (string)($this->get('fecha') ?: date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            $fecha = date('Y-m-d');
        }

        $this->view('coordinador/telemedicina', [
            'title'          => 'Telemedicina — sesiones del día',
            'fecha'          => $fecha,
            'sesiones'       => $this->service->tablero($fecha),
            'sin_sala'       => $this->service->citasVirtualesSinSala($fecha),
            'habilitado'     => $this->service->habilitado(),
            'estados'        => TelemedicinaService::ESTADOS,
            'puede_resolver' => (new AuthorizationService())->can((int)$usuario['id'], 'telemedicine.resolve_incidents'),
        ]);
    }

    /**
     * POST coordinador/telemedicina/crear — sala bajo demanda
     */
    public function crearSala(): void
    {
        $usuario = Session::getUser();
        $r = $this->service->crearSala((int)($_POST['solicitud_id'] ?? 0), (int)$usuario['id']);
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('coordinador/telemedicina');
    }

    /**
     * POST coordinador/telemedicina/fallida
     */
    public function marcarFallida(): void
    {
        $usuario = Session::getUser();
        $r = $this->service->marcarFallida((int)($_POST['sesion_id'] ?? 0), (int)$usuario['id'],
            (string)($_POST['motivo'] ?? ''));
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('coordinador/telemedicina');
    }
}
