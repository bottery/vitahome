<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;
use PDO;

/**
 * VitaHome — I-2: Sesiones activas visibles y revocables (01 §5.2)
 * ============================================================
 * Una fila por sesión PHP autenticada. El identificador es un
 * SHA-256 del session_id — el ID en claro jamás se persiste.
 *
 * Habilita: "Mis sesiones" (ver y cerrar remotas), invalidación
 * masiva al cambiar contraseña, revocación administrativa y la
 * alerta de sesiones simultáneas. La vigencia se refuerza en
 * AuthMiddleware: una sesión revocada muere en el siguiente request.
 */
class SesionService
{
    /** Cada cuántos segundos se refresca ultima_actividad (throttle). */
    private const TOQUE_SEGUNDOS = 60;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Override para pruebas CLI: session_id() no es fijable una vez
     * el SAPI envió salida — los tests inyectan aquí su huella.
     */
    public static ?string $fingerprintOverride = null;

    /** Huella de la sesión PHP actual (nunca el ID en claro). */
    public static function fingerprintActual(): ?string
    {
        if (self::$fingerprintOverride !== null) {
            return self::$fingerprintOverride;
        }
        $sid = session_id();
        return $sid ? hash('sha256', $sid) : null;
    }

    /**
     * Registra (o revive) la sesión actual para el usuario.
     * Idempotente por fingerprint — un re-login sobre el mismo
     * session_id regenerado crea una fila nueva.
     */
    public function registrar(int $usuarioId, ?string $ip, ?string $userAgent): void
    {
        $fp = self::fingerprintActual();
        if (!$fp) {
            return;
        }
        $ua = AccesoService::parseUserAgent((string)$userAgent);
        $stmt = $this->db->prepare(
            "INSERT INTO sesiones_activas
                (usuario_id, session_fingerprint, ip, user_agent, dispositivo, navegador, so)
             VALUES (:uid, :fp, :ip, :ua, :disp, :nav, :so)
             ON DUPLICATE KEY UPDATE
                usuario_id = VALUES(usuario_id), ip = VALUES(ip),
                ultima_actividad = NOW(), cerrada_en = NULL, motivo_cierre = NULL"
        );
        $stmt->execute([
            ':uid' => $usuarioId, ':fp' => $fp, ':ip' => $ip,
            ':ua' => mb_substr((string)$userAgent, 0, 255),
            ':disp' => $ua['dispositivo'], ':nav' => $ua['navegador'], ':so' => $ua['so'],
        ]);
    }

    /**
     * Vigencia de la sesión actual. Si no hay fila (sesión previa a
     * I-2) se auto-registra — el despliegue no expulsa a nadie.
     * Devuelve false SOLO si la fila existe y fue cerrada/revocada.
     */
    public function sesionVigente(int $usuarioId, ?string $ip, ?string $userAgent): bool
    {
        $fp = self::fingerprintActual();
        if (!$fp) {
            return true;
        }
        $stmt = $this->db->prepare(
            "SELECT id, cerrada_en, ultima_actividad FROM sesiones_activas WHERE session_fingerprint = :fp"
        );
        $stmt->execute([':fp' => $fp]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fila) {
            $this->registrar($usuarioId, $ip, $userAgent);
            return true;
        }
        if ($fila['cerrada_en'] !== null) {
            return false;
        }

        // Toque de actividad con throttle (evita un UPDATE por request)
        if (strtotime((string)$fila['ultima_actividad']) < time() - self::TOQUE_SEGUNDOS) {
            $this->db->prepare("UPDATE sesiones_activas SET ultima_actividad = NOW() WHERE id = :id")
                ->execute([':id' => $fila['id']]);
        }
        return true;
    }

    /** Sesiones del usuario (vigentes primero), marcando la actual. */
    public function listar(int $usuarioId): array
    {
        $fp = self::fingerprintActual();
        $stmt = $this->db->prepare(
            "SELECT id, ip, dispositivo, navegador, so, creada_en, ultima_actividad,
                    cerrada_en, motivo_cierre,
                    (session_fingerprint = :fp) AS es_actual
             FROM sesiones_activas
             WHERE usuario_id = :uid
             ORDER BY (cerrada_en IS NULL) DESC, ultima_actividad DESC
             LIMIT 20"
        );
        $stmt->execute([':uid' => $usuarioId, ':fp' => (string)$fp]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function contarVigentes(int $usuarioId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM sesiones_activas WHERE usuario_id = :uid AND cerrada_en IS NULL"
        );
        $stmt->execute([':uid' => $usuarioId]);
        return (int)$stmt->fetchColumn();
    }

    /** Cierra la sesión PHP actual (logout normal). */
    public function cerrarActual(string $motivo = 'logout'): void
    {
        $fp = self::fingerprintActual();
        if (!$fp) {
            return;
        }
        $this->db->prepare(
            "UPDATE sesiones_activas SET cerrada_en = NOW(), motivo_cierre = :motivo
             WHERE session_fingerprint = :fp AND cerrada_en IS NULL"
        )->execute([':motivo' => $motivo, ':fp' => $fp]);
    }

    /**
     * Revoca UNA sesión del propio usuario ("Mis sesiones").
     * La sesión actual no se revoca por aquí (para eso está logout).
     */
    public function revocarPropia(int $usuarioId, int $sesionId): array
    {
        $fp = (string)self::fingerprintActual();
        $stmt = $this->db->prepare(
            "UPDATE sesiones_activas SET cerrada_en = NOW(), motivo_cierre = 'revocada_por_usuario'
             WHERE id = :id AND usuario_id = :uid AND cerrada_en IS NULL AND session_fingerprint <> :fp"
        );
        $stmt->execute([':id' => $sesionId, ':uid' => $usuarioId, ':fp' => $fp]);
        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'message' => 'Esa sesión no existe, ya está cerrada o es la sesión actual.', 'data' => null];
        }
        (new AccesoService())->registrar('sesion_revocada', $usuarioId, null, true);
        return ['success' => true, 'message' => 'Sesión cerrada. El dispositivo quedará fuera en su siguiente acción.', 'data' => null];
    }

    /**
     * Cierra TODAS las sesiones del usuario menos la actual.
     * Usada por "cerrar las demás" y por el cambio de contraseña.
     */
    public function cerrarOtras(int $usuarioId, string $motivo = 'revocada_por_usuario'): int
    {
        $fp = (string)self::fingerprintActual();
        $stmt = $this->db->prepare(
            "UPDATE sesiones_activas SET cerrada_en = NOW(), motivo_cierre = :motivo
             WHERE usuario_id = :uid AND cerrada_en IS NULL AND session_fingerprint <> :fp"
        );
        $stmt->execute([':motivo' => $motivo, ':uid' => $usuarioId, ':fp' => $fp]);
        return $stmt->rowCount();
    }

    /**
     * Revocación administrativa: TODAS las sesiones del usuario.
     * El permiso sessions.revoke_any se valida EN el servicio.
     */
    public function revocarTodasDe(int $usuarioId, int $actorId): array
    {
        if (!(new AuthorizationService())->can($actorId, 'sessions.revoke_any')) {
            return ['success' => false, 'message' => 'Revocar sesiones de otros exige el permiso sessions.revoke_any.', 'data' => null];
        }
        $stmt = $this->db->prepare(
            "UPDATE sesiones_activas SET cerrada_en = NOW(), motivo_cierre = 'revocada_por_admin'
             WHERE usuario_id = :uid AND cerrada_en IS NULL"
        );
        $stmt->execute([':uid' => $usuarioId]);
        $n = $stmt->rowCount();

        (new \App\Models\Auditoria())->log($actorId, 'revocar_sesiones', 'sesiones_activas', $usuarioId,
            null, ['sesiones_cerradas' => $n], $_SERVER['REMOTE_ADDR'] ?? null, null);
        if ($n > 0) {
            (new NotificationService())->notificar($usuarioId, 'seguridad_alerta',
                'Tus sesiones fueron cerradas',
                'Un administrador cerró todas tus sesiones activas por seguridad. Vuelve a iniciar sesión.');
        }
        return ['success' => true, 'message' => "{$n} sesión(es) revocadas.", 'data' => ['cerradas' => $n]];
    }

    /**
     * Cron: expira sesiones sin actividad más allá de la vida útil
     * de la sesión PHP (higiene del listado "Mis sesiones").
     */
    public function expirarInactivas(int $minutosVida = 120): int
    {
        $stmt = $this->db->prepare(
            "UPDATE sesiones_activas SET cerrada_en = NOW(), motivo_cierre = 'expiracion'
             WHERE cerrada_en IS NULL AND ultima_actividad < DATE_SUB(NOW(), INTERVAL :min MINUTE)"
        );
        $stmt->execute([':min' => $minutosVida]);
        return $stmt->rowCount();
    }
}
