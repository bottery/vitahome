<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;
use PDO;

/**
 * VitaHome — I-3: Tokens de identidad unificados (01 §4)
 * ============================================================
 * Un solo mecanismo para todos los tokens de la plataforma:
 * recuperación de contraseña, verificación de email, OTP e
 * invitaciones. Reglas:
 *
 *   · Se almacena el SHA-256 — el token en claro solo viaja en el
 *     enlace del correo y no puede reconstruirse desde la BD.
 *   · Un solo uso: consumir marca usado_en y nunca se reusa.
 *   · Emitir invalida los tokens previos del mismo tipo.
 *   · Expiración por tipo: reset 60 min · verificación 72 h ·
 *     OTP 10 min · invitación 7 días.
 *   · OTP: 5 validaciones fallidas queman el token (intentos).
 */
class TokenIdentidadService
{
    /** Minutos de vigencia por tipo (01 §4). */
    private const VIGENCIA_MINUTOS = [
        'password_reset'     => 60,
        'email_verification' => 72 * 60,
        'otp_email'          => 10,
        'invitation'         => 7 * 24 * 60,
    ];

    private const MAX_INTENTOS_OTP = 5;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Emite un token nuevo del tipo dado (invalida los previos del
     * mismo tipo). Devuelve el token EN CLARO — única vez que existe.
     */
    public function emitir(int $usuarioId, string $tipo, ?string $ip = null): string
    {
        if (!isset(self::VIGENCIA_MINUTOS[$tipo])) {
            throw new \InvalidArgumentException("Tipo de token inválido: {$tipo}");
        }

        // Los tokens previos vivos del mismo tipo quedan quemados
        $this->db->prepare(
            "UPDATE tokens_identidad SET usado_en = NOW()
             WHERE usuario_id = :uid AND tipo = :tipo AND usado_en IS NULL"
        )->execute([':uid' => $usuarioId, ':tipo' => $tipo]);

        $token = $tipo === 'otp_email'
            ? str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT)
            : bin2hex(random_bytes(32));

        $this->db->prepare(
            "INSERT INTO tokens_identidad (usuario_id, tipo, token_hash, expira_en, ip_solicitud)
             VALUES (:uid, :tipo, :hash, DATE_ADD(NOW(), INTERVAL :min MINUTE), :ip)"
        )->execute([
            ':uid' => $usuarioId, ':tipo' => $tipo,
            ':hash' => hash('sha256', $token),
            ':min' => self::VIGENCIA_MINUTOS[$tipo],
            ':ip' => $ip,
        ]);

        return $token;
    }

    /**
     * Valida un token SIN consumirlo. Devuelve la fila (con
     * usuario_id) o null si no existe, expiró o ya fue usado.
     */
    public function validar(string $token, string $tipo): ?array
    {
        if ($token === '') {
            return null;
        }
        $stmt = $this->db->prepare(
            "SELECT * FROM tokens_identidad
             WHERE token_hash = :hash AND tipo = :tipo
               AND usado_en IS NULL AND expira_en > NOW()
               AND intentos < :max
             LIMIT 1"
        );
        $stmt->execute([
            ':hash' => hash('sha256', $token), ':tipo' => $tipo,
            ':max' => self::MAX_INTENTOS_OTP,
        ]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila ?: null;
    }

    /**
     * Valida Y consume el token (un solo uso). Devuelve la fila o null.
     */
    public function consumir(string $token, string $tipo): ?array
    {
        $fila = $this->validar($token, $tipo);
        if (!$fila) {
            return null;
        }
        $this->db->prepare("UPDATE tokens_identidad SET usado_en = NOW() WHERE id = :id")
            ->execute([':id' => $fila['id']]);
        return $fila;
    }

    /** Registra un intento fallido de OTP (5 fallos queman el token). */
    public function registrarIntentoFallido(int $tokenId): void
    {
        $this->db->prepare(
            "UPDATE tokens_identidad SET intentos = intentos + 1 WHERE id = :id"
        )->execute([':id' => $tokenId]);
    }
}
