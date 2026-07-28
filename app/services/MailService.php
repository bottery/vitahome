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
     * @param string   $destinatario Email destino
     * @param string   $asunto       Asunto
     * @param string   $cuerpoHtml   Cuerpo HTML
     * @param int|null $usuarioId    Usuario asociado (para trazabilidad)
     *
     * @return bool true si mail() reportó éxito
     */
    public function enviar(string $destinatario, string $asunto, string $cuerpoHtml, ?int $usuarioId = null): bool
    {
        $from     = $this->config['from'] ?? ['email' => 'no-reply@vitahome.com', 'name' => 'VitaHome'];
        $charset  = $this->config['charset'] ?? 'UTF-8';

        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset={$charset}\r\n";
        $headers .= "From: {$from['name']} <{$from['email']}>\r\n";

        $enviado = false;
        $error   = null;

        try {
            // @: en local sin SMTP, mail() emite warning; el fallo se registra abajo.
            $enviado = @mail($destinatario, '=?UTF-8?B?' . base64_encode($asunto) . '?=', $cuerpoHtml, $headers);
            if (!$enviado) {
                $error = 'mail() retornó false (¿servidor de correo no configurado?)';
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }

        $this->registrar($usuarioId, $destinatario, $asunto, $cuerpoHtml, $enviado, $error);
        $this->logLocal($destinatario, $asunto, $cuerpoHtml, $enviado);

        return $enviado;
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
