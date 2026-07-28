<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * VitaHome — Cliente SMTP nativo (Fase N-1, dominio 09 §1)
 * ============================================================
 * Implementación por sockets sin dependencias externas (sin
 * Composer): apta para hosting compartido. Soporta:
 *   - SSL implícito (puerto 465, encryption 'ssl')
 *   - STARTTLS (puerto 587, encryption 'tls')
 *   - AUTH LOGIN
 *
 * Uso interno exclusivo de MailService.
 */
class SmtpClient
{
    /** @var resource|null */
    private $socket = null;
    private array $cfg;
    private string $ultimaRespuesta = '';

    public function __construct(array $smtpConfig)
    {
        $this->cfg = $smtpConfig;
    }

    /**
     * Envía un correo. Lanza RuntimeException con el detalle del
     * servidor ante cualquier fallo del diálogo SMTP.
     */
    public function enviar(string $fromEmail, string $fromName, string $destinatario, string $asunto, string $cuerpoHtml, string $charset = 'UTF-8'): void
    {
        $host = trim((string)($this->cfg['host'] ?? ''));
        $port = (int)($this->cfg['port'] ?? 587);
        if ($host === '') {
            throw new RuntimeException('SMTP no configurado (host vacío).');
        }

        $enc     = strtolower((string)($this->cfg['encryption'] ?? 'tls'));
        $timeout = (int)($this->cfg['timeout'] ?? 30);
        $remoto  = ($enc === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;

        $this->socket = @stream_socket_client($remoto, $errno, $errstr, $timeout);
        if (!$this->socket) {
            throw new RuntimeException("Conexión SMTP fallida a {$remoto}: {$errstr} ({$errno})");
        }
        stream_set_timeout($this->socket, $timeout);

        try {
            $this->esperar(220, 'saludo del servidor');
            $this->comando('EHLO ' . gethostname(), 250);

            if ($enc === 'tls') {
                $this->comando('STARTTLS', 220);
                if (!@stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('Negociación TLS fallida.');
                }
                $this->comando('EHLO ' . gethostname(), 250);
            }

            $usuario = (string)($this->cfg['username'] ?? '');
            if ($usuario !== '') {
                $this->comando('AUTH LOGIN', 334);
                $this->comando(base64_encode($usuario), 334);
                $this->comando(base64_encode((string)($this->cfg['password'] ?? '')), 235);
            }

            $this->comando('MAIL FROM:<' . $fromEmail . '>', 250);
            $this->comando('RCPT TO:<' . $destinatario . '>', 250);
            $this->comando('DATA', 354);

            $mensaje = $this->construirMensaje($fromEmail, $fromName, $destinatario, $asunto, $cuerpoHtml, $charset);
            // Dot-stuffing (RFC 5321 §4.5.2)
            $mensaje = preg_replace('/^\./m', '..', $mensaje);

            fwrite($this->socket, $mensaje . "\r\n.\r\n");
            $this->esperar(250, 'aceptación del mensaje');

            $this->comando('QUIT', 221);
        } finally {
            if ($this->socket) {
                fclose($this->socket);
                $this->socket = null;
            }
        }
    }

    // ================================================================

    private function construirMensaje(string $fromEmail, string $fromName, string $destinatario, string $asunto, string $cuerpoHtml, string $charset): string
    {
        $asuntoCodificado = '=?UTF-8?B?' . base64_encode($asunto) . '?=';
        $fromCodificado   = '=?UTF-8?B?' . base64_encode($fromName) . '?=';

        $headers = [
            'Date: ' . date('r'),
            "From: {$fromCodificado} <{$fromEmail}>",
            "To: <{$destinatario}>",
            "Subject: {$asuntoCodificado}",
            'MIME-Version: 1.0',
            "Content-Type: text/html; charset={$charset}",
            'Content-Transfer-Encoding: base64',
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@vitahome>',
        ];

        // Cuerpo en base64 con líneas de 76 chars (transporte seguro)
        $cuerpo = rtrim(chunk_split(base64_encode($cuerpoHtml), 76, "\r\n"));

        return implode("\r\n", $headers) . "\r\n\r\n" . $cuerpo;
    }

    private function comando(string $cmd, int $codigoEsperado): void
    {
        fwrite($this->socket, $cmd . "\r\n");
        $this->esperar($codigoEsperado, $cmd);
    }

    private function esperar(int $codigoEsperado, string $contexto): void
    {
        $respuesta = '';
        while (($linea = fgets($this->socket, 515)) !== false) {
            $respuesta .= $linea;
            // Última línea de una respuesta multilinea: "250 " (espacio, no guion)
            if (isset($linea[3]) && $linea[3] === ' ') {
                break;
            }
        }
        $this->ultimaRespuesta = trim($respuesta);

        $codigo = (int)substr($respuesta, 0, 3);
        if ($codigo !== $codigoEsperado) {
            throw new RuntimeException(
                "SMTP esperaba {$codigoEsperado} en [{$contexto}], recibió: " . ($this->ultimaRespuesta ?: 'sin respuesta')
            );
        }
    }
}
