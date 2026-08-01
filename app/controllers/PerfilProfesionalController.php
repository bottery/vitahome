<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Session;
use App\Services\PerfilProfesionalService;

/**
 * VitaHome — Portal del profesional "Mi Perfil" (Fase PR-1)
 *
 * Acciones:
 *   index()        → GET  profesional/perfil       [can:professionals.view_own]
 *   postDatos()    → POST profesional/perfil/datos  [can:professionals.edit_own]
 *   postIdiomas()  → POST profesional/perfil/idiomas
 *   postVehiculo() → POST profesional/perfil/vehiculo
 *   postFoto()     → POST profesional/perfil/foto
 *   foto()         → GET  perfil/foto[?u=ID]        [auth] — sirve la imagen
 */
class PerfilProfesionalController extends Controller
{
    private PerfilProfesionalService $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new PerfilProfesionalService();
    }

    /**
     * GET profesional/perfil
     */
    public function index(): void
    {
        $usuario = Session::getUser();
        $perfil = $this->service->getPerfil((int)$usuario['id']);

        if (!$perfil) {
            $this->flash('error', 'No se encontró tu perfil profesional.');
            $this->redirect('profesional/agenda');
            return;
        }

        $this->view('profesional/perfil', [
            'title'          => 'Mi Perfil',
            'perfil'         => $perfil,
            'niveles_idioma' => PerfilProfesionalService::IDIOMAS_NIVELES,
            'tipos_vehiculo' => PerfilProfesionalService::VEHICULO_TIPOS,
        ]);
    }

    /**
     * POST profesional/perfil/datos
     */
    public function postDatos(): void
    {
        $usuario = Session::getUser();
        $resultado = $this->service->actualizarDatos((int)$usuario['id'], $_POST);
        $this->flash($resultado['success'] ? 'success' : 'error', $resultado['message']);
        $this->redirect('profesional/perfil');
    }

    /**
     * POST profesional/perfil/idiomas — filas paralelas idioma[]/nivel[]
     */
    public function postIdiomas(): void
    {
        $usuario = Session::getUser();

        $idiomas = [];
        $nombres = (array)($_POST['idioma'] ?? []);
        $niveles = (array)($_POST['nivel'] ?? []);
        foreach ($nombres as $i => $nombre) {
            $idiomas[] = ['idioma' => (string)$nombre, 'nivel' => (string)($niveles[$i] ?? 'intermedio')];
        }

        $resultado = $this->service->guardarIdiomas((int)$usuario['id'], $idiomas);
        $this->flash($resultado['success'] ? 'success' : 'error', $resultado['message']);
        $this->redirect('profesional/perfil');
    }

    /**
     * POST profesional/perfil/vehiculo
     */
    public function postVehiculo(): void
    {
        $usuario = Session::getUser();
        $resultado = $this->service->guardarVehiculo((int)$usuario['id'], $_POST);
        $this->flash($resultado['success'] ? 'success' : 'error', $resultado['message']);
        $this->redirect('profesional/perfil');
    }

    /**
     * POST profesional/perfil/foto
     */
    public function postFoto(): void
    {
        $usuario = Session::getUser();
        $resultado = $this->service->subirFoto((int)$usuario['id'], $_FILES['foto'] ?? []);

        if ($resultado['success']) {
            // La sesión cachea el avatar para el navbar (updateUser: sin
            // regenerar el ID — la huella I-2 debe conservarse)
            $usuario['avatar'] = $resultado['avatar'];
            Session::updateUser($usuario);
        }

        $this->flash($resultado['success'] ? 'success' : 'error', $resultado['message']);
        $this->redirect('profesional/perfil');
    }

    /**
     * GET perfil/foto[?u=ID] — sirve la foto autenticada.
     * Sin ?u sirve la propia; con ?u la de otro usuario (los pacientes
     * ven la foto de su profesional; siempre exige sesión).
     */
    public function foto(): void
    {
        $usuario = Session::getUser();
        $objetivo = (int)($_GET['u'] ?? 0) ?: (int)$usuario['id'];

        $foto = $this->service->rutaFoto($objetivo);
        if ($foto === null) {
            http_response_code(404);
            exit;
        }

        header('Content-Type: ' . $foto['mime']);
        header('Content-Length: ' . (string)filesize($foto['ruta']));
        header('Cache-Control: private, max-age=300');
        readfile($foto['ruta']);
        exit;
    }
}
