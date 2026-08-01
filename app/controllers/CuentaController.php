<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Session;
use App\Services\AccesoService;
use App\Services\SesionService;

/**
 * VitaHome — I-2: Mi Cuenta (todas los roles)
 * ============================================================
 * - Mis sesiones: ver dispositivos con sesión abierta y cerrarlos
 *   remotamente ("no reconozco este dispositivo").
 * - Cambiar contraseña: exige la actual; invalida las DEMÁS
 *   sesiones (regla de negocio 01 §5.1) y deja rastro.
 */
class CuentaController extends Controller
{
    /** GET cuenta/sesiones */
    public function sesiones(): void
    {
        $usuarioId = (int) Session::getUserId();
        $stmt = \Core\Database::getInstance()->prepare("SELECT avatar FROM usuarios WHERE id = :id");
        $stmt->execute([':id' => $usuarioId]);
        $avatar = (string)($stmt->fetchColumn() ?: '');

        $this->view('cuenta/sesiones', [
            'title'      => 'Mi Cuenta',
            'sesiones'   => (new SesionService())->listar($usuarioId),
            'accesos'    => (new AccesoService())->deUsuario($usuarioId, 15),
            'tiene_foto' => (bool) preg_match('/^av_\d+_[a-f0-9]+\.(jpg|png)$/', $avatar),
        ], 'main');
    }

    /**
     * POST cuenta/foto — I-3: foto de perfil para TODOS los roles
     * (reutiliza el almacenamiento autenticado de PR-1).
     */
    public function postFoto(): void
    {
        $usuarioId = (int) Session::getUserId();
        $r = (new \App\Services\PerfilProfesionalService())
            ->subirFoto($usuarioId, $_FILES['foto'] ?? []);
        if ($r['success']) {
            // La sesión cachea el avatar para el navbar (sin regenerar
            // el ID: la huella I-2 debe conservarse)
            $usuario = Session::getUser();
            $usuario['avatar'] = $r['avatar'];
            Session::updateUser($usuario);
        }
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('cuenta/sesiones');
    }

    /** POST cuenta/sesiones/revocar */
    public function revocarSesion(): void
    {
        $usuarioId = (int) Session::getUserId();
        $r = (new SesionService())->revocarPropia($usuarioId, (int)($_POST['sesion_id'] ?? 0));
        $this->flash($r['success'] ? 'success' : 'error', $r['message']);
        $this->redirect('cuenta/sesiones');
    }

    /** POST cuenta/sesiones/cerrar-otras */
    public function cerrarOtras(): void
    {
        $usuarioId = (int) Session::getUserId();
        $n = (new SesionService())->cerrarOtras($usuarioId);
        (new AccesoService())->registrar('sesion_revocada', $usuarioId, null, true);
        $this->flash('success', $n > 0
            ? "{$n} sesión(es) cerradas. Solo este dispositivo sigue conectado."
            : 'No había otras sesiones abiertas.');
        $this->redirect('cuenta/sesiones');
    }

    /** GET cuenta/password */
    public function showPassword(): void
    {
        $this->view('cuenta/password', ['title' => 'Cambiar Contraseña'], 'main');
    }

    /** POST cuenta/password */
    public function postPassword(): void
    {
        $usuarioId = (int) Session::getUserId();
        $actual    = (string) $this->post('password_actual', '');
        $nueva     = (string) $this->post('password', '');
        $confirmar = (string) $this->post('password_confirm', '');

        $errores = \App\Helpers\ValidationHelper::validate(
            ['password' => $nueva, 'password_confirm' => $confirmar],
            ['password' => 'required|passwordStrength', 'password_confirm' => 'required|match:password'],
            ['password' => 'nueva contraseña', 'password_confirm' => 'confirmación']
        );
        $planos = \App\Helpers\ValidationHelper::flatten($errores);
        if (!empty($planos)) {
            $this->flash('error', $planos[0]);
            $this->redirect('cuenta/password');
            return;
        }

        $db = \Core\Database::getInstance();
        $stmt = $db->prepare("SELECT password_hash FROM usuarios WHERE id = :id");
        $stmt->execute([':id' => $usuarioId]);
        $hash = (string) $stmt->fetchColumn();

        if (!password_verify($actual, $hash)) {
            (new AccesoService())->registrar('cambio_password', $usuarioId, null, false);
            $this->flash('error', 'La contraseña actual no es correcta.');
            $this->redirect('cuenta/password');
            return;
        }
        if (password_verify($nueva, $hash)) {
            $this->flash('error', 'La nueva contraseña debe ser distinta de la actual.');
            $this->redirect('cuenta/password');
            return;
        }

        $costo = \Core\App::config('bcrypt_cost', 12);
        $db->prepare("UPDATE usuarios SET password_hash = :hash WHERE id = :id")
            ->execute([':hash' => password_hash($nueva, PASSWORD_BCRYPT, ['cost' => $costo]), ':id' => $usuarioId]);

        // Regla 01 §5.1: invalidar todas las DEMÁS sesiones
        $cerradas = (new SesionService())->cerrarOtras($usuarioId, 'invalidada_por_cambio_password');
        (new AccesoService())->registrar('cambio_password', $usuarioId, null, true);
        (new \App\Services\NotificationService())->notificar($usuarioId, 'seguridad_alerta',
            'Tu contraseña fue cambiada',
            'Cambiaste tu contraseña desde tu perfil. Si no fuiste tú, recupérala de inmediato y contacta a soporte.');
        \Core\EventBus::dispatch('PasswordChanged', ['usuario_id' => $usuarioId, 'origen' => 'perfil']);

        $this->flash('success', 'Contraseña actualizada.' .
            ($cerradas > 0 ? " Se cerraron {$cerradas} sesión(es) en otros dispositivos." : ''));
        $this->redirect('cuenta/sesiones');
    }
}
