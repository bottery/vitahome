<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Session;
use App\Services\ConsentimientoGeneralService;

/**
 * VitaHome — P-3: Consentimientos generales (02 §3/§9.8)
 *
 * Rutas:
 *   consentimientos/pendientes  [auth]  Compuerta de re-aceptación al ingreso
 *   consentimientos/aceptar     [auth]  Acepta las versiones vigentes
 */
class ConsentimientoGeneralController extends Controller
{
    private ConsentimientoGeneralService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new ConsentimientoGeneralService();
    }

    /**
     * GET consentimientos/pendientes
     */
    public function pendientes(): void
    {
        $usuario = Session::getUser();
        $pendientes = $this->service->pendientesDe((int)$usuario['id']);

        if (empty($pendientes)) {
            $this->redirect('');
            return;
        }

        $this->view('consentimientos/pendientes', [
            'title'      => 'Actualizamos nuestros términos',
            'pendientes' => $pendientes,
        ]);
    }

    /**
     * POST consentimientos/aceptar — acepta TODOS los obligatorios
     * vigentes pendientes (y comunicaciones si vino marcado).
     */
    public function aceptar(): void
    {
        $usuario = Session::getUser();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';

        foreach ($this->service->pendientesDe((int)$usuario['id']) as $p) {
            $this->service->aceptar((int)$usuario['id'], (string)$p['tipo'], $ip, 'ingreso');
        }
        if (!empty($_POST['comunicaciones'])) {
            $this->service->aceptar((int)$usuario['id'], 'comunicaciones', $ip, 'ingreso');
        }

        $this->flash('success', 'Gracias — quedó registrada tu aceptación.');
        $this->redirect('');
    }
}
