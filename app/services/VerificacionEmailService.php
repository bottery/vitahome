<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Usuario;
use Core\Database;

/**
 * VitaHome — I-3: Verificación de email real (01 §4.2)
 * ============================================================
 * Cierra el hueco histórico: `email_verificado` bloqueaba el login
 * pero NUNCA existió el flujo para verificar — un auto-registrado
 * jamás podía entrar. Ahora:
 *
 *   registro → correo con enlace (token 72 h, un solo uso)
 *            → auth/verificar consume el token → puede entrar.
 *
 * "Reenviar" responde uniforme (no revela si el email existe) y
 * emite un token nuevo que invalida el anterior.
 */
class VerificacionEmailService
{
    private TokenIdentidadService $tokens;
    private MailService $mail;
    private Usuario $usuarioModel;

    public function __construct()
    {
        $this->tokens = new TokenIdentidadService();
        $this->mail = new MailService();
        $this->usuarioModel = new Usuario();
    }

    /** Emite el token y envía el correo de verificación. */
    public function enviar(int $usuarioId, string $email, string $nombre, ?string $ip = null): void
    {
        $token = $this->tokens->emitir($usuarioId, 'email_verification', $ip);
        $enlace = \Core\View::url('auth/verificar') . '&token=' . $token;
        $this->mail->enviar(
            $email,
            'Verifica tu correo — VitaHome',
            $this->plantilla($nombre !== '' ? $nombre : 'Usuario', $enlace),
            $usuarioId
        );
    }

    /** Consume el token y marca el email como verificado. */
    public function verificar(string $token, ?string $ip = null): array
    {
        $fila = $this->tokens->consumir($token, 'email_verification');
        if (!$fila) {
            return ['success' => false,
                'message' => 'El enlace de verificación es inválido o ya expiró. Solicita uno nuevo desde el inicio de sesión.',
                'data' => null];
        }

        $usuarioId = (int)$fila['usuario_id'];
        $this->usuarioModel->markEmailVerified($usuarioId);
        (new AccesoService())->registrar('login', $usuarioId, null, true, $ip);
        \Core\EventBus::dispatch('EmailVerified', ['usuario_id' => $usuarioId]);

        return ['success' => true,
            'message' => 'Tu correo quedó verificado. Ya puedes iniciar sesión.',
            'data' => ['usuario_id' => $usuarioId]];
    }

    /**
     * Reenvía el enlace. Respuesta UNIFORME: no revela si el email
     * existe ni su estado de verificación.
     */
    public function reenviar(string $email, ?string $ip = null): array
    {
        $uniforme = ['success' => true,
            'message' => 'Si el correo está registrado y pendiente de verificación, recibirás un nuevo enlace en unos minutos.',
            'data' => null];

        $email = strtolower(trim($email));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $uniforme;
        }

        $db = Database::getInstance();
        $stmt = $db->prepare(
            "SELECT id, nombre, apellido FROM usuarios
             WHERE email = :email AND email_verificado = 0 AND estado = 'activo' LIMIT 1"
        );
        $stmt->execute([':email' => $email]);
        $usuario = $stmt->fetch(\PDO::FETCH_ASSOC);
        if ($usuario) {
            try {
                $this->enviar((int)$usuario['id'], $email,
                    trim($usuario['nombre'] . ' ' . $usuario['apellido']), $ip);
            } catch (\Throwable $e) {
                error_log('VerificacionEmailService::reenviar: ' . $e->getMessage());
            }
        }
        return $uniforme;
    }

    private function plantilla(string $nombre, string $enlace): string
    {
        $nombreSafe = htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8');
        $enlaceSafe = htmlspecialchars($enlace, ENT_QUOTES, 'UTF-8');

        return <<<HTML
        <div style="font-family: system-ui, sans-serif; max-width: 560px; margin: 0 auto; padding: 24px;">
            <h2 style="color: #0F4C81;">VitaHome</h2>
            <p>Hola {$nombreSafe},</p>
            <p>Bienvenido a VitaHome. Confirma tu correo para activar tu cuenta:</p>
            <p style="text-align:center; margin: 28px 0;">
                <a href="{$enlaceSafe}" style="background:#0F4C81; color:#fff; padding: 12px 28px; border-radius: 8px; text-decoration:none;">
                    Verificar mi correo
                </a>
            </p>
            <p style="color:#666; font-size: 13px;">
                El enlace vence en 72 horas y solo puede usarse una vez.<br>
                Si no creaste esta cuenta, ignora este mensaje.
            </p>
        </div>
        HTML;
    }
}
