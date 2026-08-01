<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Usuario;
use Core\Database;
use Throwable;

/**
 * VitaHome MVP 1.0 — Recuperación de Contraseña
 *
 * Flujo:
 *   1. solicitar(email, ip)          → genera token en password_reset_tokens
 *                                      y envía el enlace por correo.
 *   2. validarToken(token)           → verifica vigencia y no-uso.
 *   3. restablecer(token, password)  → cambia el hash y quema el token.
 *
 * Seguridad:
 *   - Respuesta uniforme: nunca revela si el email existe.
 *   - Token aleatorio de 64 hex chars, vigencia 1 hora, un solo uso.
 *   - Tokens previos del usuario se invalidan al generar uno nuevo.
 */
class PasswordResetService
{
    private const TOKEN_VIGENCIA_MINUTOS = 60;

    private Usuario $usuarioModel;
    private MailService $mailService;

    public function __construct()
    {
        $this->usuarioModel = new Usuario();
        $this->mailService  = new MailService();
    }

    /**
     * Genera el token y envía el correo de recuperación.
     * Siempre responde success=true (no filtra existencia de cuentas).
     */
    public function solicitar(string $email, string $ip): array
    {
        $respuestaUniforme = [
            'success' => true,
            'message' => 'Si el correo está registrado, recibirás un enlace de recuperación en unos minutos.'
        ];

        $email = strtolower(trim($email));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $respuestaUniforme;
        }

        $usuario = $this->usuarioModel->findActiveByEmail($email);
        if (!$usuario) {
            return $respuestaUniforme;
        }

        try {
            $db = Database::getInstance();

            // Invalidar tokens anteriores no usados
            $stmt = $db->prepare("UPDATE password_reset_tokens SET usado = 1 WHERE usuario_id = :uid AND usado = 0");
            $stmt->execute([':uid' => $usuario['id']]);

            $token = bin2hex(random_bytes(32));
            $stmt = $db->prepare(
                "INSERT INTO password_reset_tokens (usuario_id, token, expira_en, usado, ip)
                 VALUES (:uid, :token, DATE_ADD(NOW(), INTERVAL :min MINUTE), 0, :ip)"
            );
            $stmt->execute([
                ':uid'   => $usuario['id'],
                ':token' => $token,
                ':min'   => self::TOKEN_VIGENCIA_MINUTOS,
                ':ip'    => $ip
            ]);

            $enlace = \Core\View::url('auth/restablecer') . '&token=' . $token;
            $nombre = trim(($usuario['nombre'] ?? '') . ' ' . ($usuario['apellido'] ?? ''));

            $cuerpo = $this->plantillaCorreo($nombre !== '' ? $nombre : 'Usuario', $enlace);
            $this->mailService->enviar($email, 'Recuperación de contraseña — VitaHome', $cuerpo, (int)$usuario['id']);

            // I-2 (01 §9): rastro + alerta a admins si se repite
            $accesos = new \App\Services\AccesoService();
            $accesos->registrar('reset_solicitado', (int)$usuario['id'], $email, true, $ip);
            $accesos->evaluarResetSolicitado((int)$usuario['id'], $email, $ip);
        } catch (Throwable $e) {
            error_log('PasswordResetService::solicitar error: ' . $e->getMessage());
        }

        return $respuestaUniforme;
    }

    /**
     * Valida que el token exista, no esté usado y no haya expirado.
     * Retorna la fila del token (con usuario_id) o null.
     */
    public function validarToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        $db = Database::getInstance();
        $stmt = $db->prepare(
            "SELECT * FROM password_reset_tokens
             WHERE token = :token AND usado = 0 AND expira_en > NOW()
             LIMIT 1"
        );
        $stmt->execute([':token' => $token]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Cambia la contraseña del usuario dueño del token y quema el token.
     */
    public function restablecer(string $token, string $password, string $passwordConfirm): array
    {
        if (strlen($password) < 8) {
            return ['success' => false, 'message' => 'La contraseña debe tener al menos 8 caracteres.'];
        }
        if ($password !== $passwordConfirm) {
            return ['success' => false, 'message' => 'Las contraseñas no coinciden.'];
        }

        $tokenRow = $this->validarToken($token);
        if (!$tokenRow) {
            return ['success' => false, 'message' => 'El enlace de recuperación es inválido o ha expirado. Solicita uno nuevo.'];
        }

        $db = Database::getInstance();
        try {
            $db->beginTransaction();

            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $this->usuarioModel->updatePasswordHash((int)$tokenRow['usuario_id'], $hash);

            $stmt = $db->prepare("UPDATE password_reset_tokens SET usado = 1 WHERE id = :id");
            $stmt->execute([':id' => $tokenRow['id']]);

            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('PasswordResetService::restablecer error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error interno. Intenta nuevamente.'];
        }

        // I-2 (01 §5.1): un cambio de contraseña INVALIDA todas las
        // sesiones vivas del usuario + rastro + aviso
        try {
            $usuarioId = (int)$tokenRow['usuario_id'];
            $db->prepare(
                "UPDATE sesiones_activas SET cerrada_en = NOW(), motivo_cierre = 'invalidada_por_cambio_password'
                 WHERE usuario_id = :uid AND cerrada_en IS NULL"
            )->execute([':uid' => $usuarioId]);
            (new \App\Services\AccesoService())->registrar('reset_completado', $usuarioId, null, true);
            \Core\EventBus::dispatch('PasswordChanged', ['usuario_id' => $usuarioId, 'origen' => 'reset']);
        } catch (Throwable $e) {
            error_log('PasswordResetService: post-restablecer I-2 falló: ' . $e->getMessage());
        }

        return ['success' => true, 'message' => 'Tu contraseña fue actualizada. Ya puedes iniciar sesión.'];
    }

    /**
     * Plantilla HTML simple del correo de recuperación.
     */
    private function plantillaCorreo(string $nombre, string $enlace): string
    {
        $nombreSafe = htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8');
        $enlaceSafe = htmlspecialchars($enlace, ENT_QUOTES, 'UTF-8');
        $minutos = self::TOKEN_VIGENCIA_MINUTOS;

        return <<<HTML
        <div style="font-family: system-ui, sans-serif; max-width: 560px; margin: 0 auto; padding: 24px;">
            <h2 style="color: #1a7f6b;">VitaHome</h2>
            <p>Hola {$nombreSafe},</p>
            <p>Recibimos una solicitud para restablecer tu contraseña. Haz clic en el botón para continuar:</p>
            <p style="text-align:center; margin: 28px 0;">
                <a href="{$enlaceSafe}" style="background:#1a7f6b; color:#fff; padding: 12px 28px; border-radius: 8px; text-decoration:none;">
                    Restablecer contraseña
                </a>
            </p>
            <p style="color:#666; font-size: 13px;">
                El enlace vence en {$minutos} minutos y solo puede usarse una vez.<br>
                Si no solicitaste este cambio, ignora este correo: tu contraseña actual seguirá funcionando.
            </p>
        </div>
        HTML;
    }
}
