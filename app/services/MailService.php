<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;
use Throwable;

/**
 * VitaHome MVP 1.0 — Servicio de Correo Electrónico
 *
 * Envía correos HTML usando la función mail() de PHP (driver 'mail'
 * de config/mail.php) y registra cada intento en `notificaciones_email`.
 *
 * En entornos locales sin servidor de correo (XAMPP sin sendmail),
 * el envío real falla silenciosamente: el correo queda registrado en
 * `notificaciones_email` y en storage/logs/mail.log, lo que permite
 * probar los flujos (p.ej. recuperación de contraseña) leyendo el log.
 */
class MailService
{
    /** @var array<string,mixed> */
    private array $config;

    public function __construct()
    {
        $path = dirname(__DIR__, 2) . '/config/mail.php';
        $this->config = file_exists($path) ? require $path : [];
    }

    /**
     * Envía un correo HTML y registra el intento.
     *
     * Drivers (config/mail.php 'driver'):
     *   'smtp' → cliente SMTP nativo (SmtpClient) — producción (Fase N-1)
     *   'mail' → función mail() de PHP — hosting con sendmail
     *   'log'  → no envía; solo registra (desarrollo local)
     *
     * @return bool true si el envío se reportó exitoso
     */
    public function enviar(string $destinatario, string $asunto, string $cuerpoHtml, ?int $usuarioId = null): bool
    {
        $driver   = strtolower((string)($this->config['driver'] ?? 'mail'));
        $from     = $this->config['from'] ?? ['email' => 'no-reply@vitahome.com', 'name' => 'VitaHome'];
        $charset  = $this->config['charset'] ?? 'UTF-8';

        $enviado = false;
        $error   = null;

        try {
            switch ($driver) {
                case 'smtp':
                    (new SmtpClient((array)($this->config['smtp'] ?? [])))
                        ->enviar($from['email'], $from['name'], $destinatario, $asunto, $cuerpoHtml, $charset);
                    $enviado = true;
                    break;

                case 'log':
                    // Desarrollo: no envía, solo deja constancia
                    $enviado = false;
                    $error   = 'driver=log (envío deshabilitado en este entorno)';
                    break;

                case 'mail':
                default:
                    $headers  = "MIME-Version: 1.0\r\n";
                    $headers .= "Content-Type: text/html; charset={$charset}\r\n";
                    $headers .= "From: {$from['name']} <{$from['email']}>\r\n";
                    // @: en local sin SMTP, mail() emite warning; el fallo se registra abajo.
                    $enviado = @mail($destinatario, '=?UTF-8?B?' . base64_encode($asunto) . '?=', $cuerpoHtml, $headers);
                    if (!$enviado) {
                        $error = 'mail() retornó false (¿servidor de correo no configurado?)';
                    }
                    break;
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }

        $this->registrar($usuarioId, $destinatario, $asunto, $cuerpoHtml, $enviado, $error);
        $this->logLocal($destinatario, $asunto, $cuerpoHtml, $enviado);

        return $enviado;
    }

    /**
     * Envía usando una plantilla de `email_templates` (Fase N-1).
     *
     * Las variables se interpolan como {{nombre}} en asunto y cuerpo.
     * Si la plantilla no existe o está inactiva, no envía y registra el error.
     */
    public function enviarPlantilla(string $codigoPlantilla, string $destinatario, array $variables = [], ?int $usuarioId = null): bool
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare(
                "SELECT asunto, cuerpo_html FROM email_templates WHERE codigo = :codigo AND activo = 1 LIMIT 1"
            );
            $stmt->execute([':codigo' => $codigoPlantilla]);
            $plantilla = $stmt->fetch(\PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('MailService plantilla: ' . $e->getMessage());
            $plantilla = false;
        }

        if (!$plantilla) {
            $this->registrar($usuarioId, $destinatario, "[plantilla:{$codigoPlantilla}]", '', false, 'Plantilla no encontrada o inactiva');
            return false;
        }

        $asunto = $this->interpolar($plantilla['asunto'], $variables);
        $cuerpo = $this->interpolar($plantilla['cuerpo_html'], $variables);

        return $this->enviar($destinatario, $asunto, $cuerpo, $usuarioId);
    }

    /**
     * Reemplaza {{variable}} escapando HTML en los valores.
     */
    private function interpolar(string $texto, array $variables): string
    {
        foreach ($variables as $clave => $valor) {
            $texto = str_replace('{{' . $clave . '}}', htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8'), $texto);
        }
        return $texto;
    }

    /**
     * Registra el intento de envío en `notificaciones_email`.
     */
    private function registrar(?int $usuarioId, string $destinatario, string $asunto, string $cuerpo, bool $enviado, ?string $error): void
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare(
                "INSERT INTO notificaciones_email (usuario_id, destinatario, asunto, cuerpo, estado, error_mensaje)
                 VALUES (:usuario_id, :destinatario, :asunto, :cuerpo, :estado, :error)"
            );
            $stmt->execute([
                ':usuario_id'   => $usuarioId,
                ':destinatario' => $destinatario,
                ':asunto'       => $asunto,
                ':cuerpo'       => $cuerpo,
                ':estado'       => $enviado ? 'enviado' : 'fallido',
                ':error'        => $error
            ]);
        } catch (Throwable $e) {
            error_log('MailService registro fallido: ' . $e->getMessage());
        }
    }

    /**
     * Deja copia del correo en storage/logs/mail.log (útil en desarrollo).
     */
    private function logLocal(string $destinatario, string $asunto, string $cuerpo, bool $enviado): void
    {
        $logDir = dirname(__DIR__, 2) . '/storage/logs';
        if (!is_dir($logDir)) {
            return;
        }
        $linea = sprintf(
            "[%s] %s | to: %s | asunto: %s\n%s\n%s\n",
            date('Y-m-d H:i:s'),
            $enviado ? 'ENVIADO' : 'FALLIDO(local)',
            $destinatario,
            $asunto,
            $cuerpo,
            str_repeat('-', 70)
        );
        @file_put_contents($logDir . '/mail.log', $linea, FILE_APPEND);
    }
}
