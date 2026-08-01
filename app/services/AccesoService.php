<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;
use PDO;

/**
 * VitaHome — I-2: Historial de accesos + reglas de anomalía (01 §9)
 * ============================================================
 * Todo evento de acceso queda registrado (también los intentos
 * contra emails inexistentes, con usuario_id NULL). Sobre ese
 * historial se evalúan las reglas de anomalía:
 *
 *   · intentos_fallidos:    al llegar al tope de la ventana se
 *     avisa al usuario (si existe) y queda evento de seguridad.
 *   · bloqueo_por_fallos:   N fallos en 24h (≈3 ventanas) →
 *     la CUENTA pasa a Bloqueado + alerta a administradores.
 *   · dispositivo_nuevo:    login desde navegador/so/dispositivo
 *     nunca visto → notificación al usuario.
 *   · sesiones_simultaneas: más sesiones vivas que el umbral →
 *     notificación al usuario (visible en "Mis sesiones").
 *   · resets_repetidos:     ≥N solicitudes de reset en 24h →
 *     alerta a administradores.
 *
 * El parseo de user-agent es local y básico — sin servicios externos.
 */
class AccesoService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Parseo básico de user-agent (local, sin dependencias). */
    public static function parseUserAgent(string $ua): array
    {
        $so = 'Desconocido';
        if (stripos($ua, 'android') !== false) $so = 'Android';
        elseif (stripos($ua, 'iphone') !== false || stripos($ua, 'ipad') !== false) $so = 'iOS';
        elseif (stripos($ua, 'windows') !== false) $so = 'Windows';
        elseif (stripos($ua, 'mac os') !== false || stripos($ua, 'macintosh') !== false) $so = 'macOS';
        elseif (stripos($ua, 'linux') !== false) $so = 'Linux';

        $navegador = 'Desconocido';
        if (stripos($ua, 'edg/') !== false) $navegador = 'Edge';
        elseif (stripos($ua, 'opr/') !== false || stripos($ua, 'opera') !== false) $navegador = 'Opera';
        elseif (stripos($ua, 'chrome') !== false) $navegador = 'Chrome';
        elseif (stripos($ua, 'firefox') !== false) $navegador = 'Firefox';
        elseif (stripos($ua, 'safari') !== false) $navegador = 'Safari';

        $dispositivo = (stripos($ua, 'mobile') !== false || $so === 'Android' || $so === 'iOS')
            ? 'Móvil' : 'Escritorio';

        return ['so' => $so, 'navegador' => $navegador, 'dispositivo' => $dispositivo];
    }

    /** Registra un evento en el historial de accesos. */
    public function registrar(
        string $tipo,
        ?int $usuarioId,
        ?string $email,
        bool $exito,
        ?string $ip = null,
        ?string $userAgent = null
    ): void {
        $ip = $ip ?? ($_SERVER['REMOTE_ADDR'] ?? null);
        $userAgent = $userAgent ?? ($_SERVER['HTTP_USER_AGENT'] ?? null);
        $ua = self::parseUserAgent((string)$userAgent);
        $this->db->prepare(
            "INSERT INTO historial_accesos
                (usuario_id, email_intentado, exito, tipo, ip, user_agent, dispositivo, navegador, so)
             VALUES (:uid, :email, :exito, :tipo, :ip, :ua, :disp, :nav, :so)"
        )->execute([
            ':uid' => $usuarioId, ':email' => $email !== null ? mb_substr($email, 0, 255) : null,
            ':exito' => $exito ? 1 : 0, ':tipo' => $tipo, ':ip' => $ip,
            ':ua' => $userAgent !== null ? mb_substr($userAgent, 0, 255) : null,
            ':disp' => $ua['dispositivo'], ':nav' => $ua['navegador'], ':so' => $ua['so'],
        ]);
    }

    /** Historial de un usuario (para el visor y "mis accesos"). */
    public function deUsuario(int $usuarioId, int $limite = 30): array
    {
        $stmt = $this->db->prepare(
            "SELECT tipo, exito, ip, dispositivo, navegador, so, fecha
             FROM historial_accesos WHERE usuario_id = :uid
             ORDER BY fecha DESC, id DESC LIMIT " . (int)$limite
        );
        $stmt->execute([':uid' => $usuarioId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Visor admin/auditor: últimos accesos + eventos de seguridad. */
    public function visor(int $limite = 60): array
    {
        $accesos = $this->db->query(
            "SELECT h.*, CONCAT(u.nombre, ' ', u.apellido) AS usuario
             FROM historial_accesos h LEFT JOIN usuarios u ON u.id = h.usuario_id
             ORDER BY h.fecha DESC, h.id DESC LIMIT " . (int)$limite
        )->fetchAll(PDO::FETCH_ASSOC);
        $eventos = $this->db->query(
            "SELECT e.*, CONCAT(u.nombre, ' ', u.apellido) AS usuario
             FROM eventos_seguridad e LEFT JOIN usuarios u ON u.id = e.usuario_id
             ORDER BY e.fecha DESC, e.id DESC LIMIT " . (int)$limite
        )->fetchAll(PDO::FETCH_ASSOC);
        return ['accesos' => $accesos, 'eventos' => $eventos];
    }

    /** Deja rastro de una regla disparada. */
    public function eventoSeguridad(?int $usuarioId, string $regla, string $detalle, ?string $ip = null): void
    {
        $this->db->prepare(
            "INSERT INTO eventos_seguridad (usuario_id, regla, detalle, ip)
             VALUES (:uid, :regla, :detalle, :ip)"
        )->execute([
            ':uid' => $usuarioId, ':regla' => $regla,
            ':detalle' => mb_substr($detalle, 0, 255),
            ':ip' => $ip ?? ($_SERVER['REMOTE_ADDR'] ?? null),
        ]);
        \Core\EventBus::dispatch('SecurityAlertRaised', ['usuario_id' => $usuarioId, 'regla' => $regla]);
    }

    // ================================================================
    // Reglas de anomalía
    // ================================================================

    /**
     * Tras un login FALLIDO contra una cuenta existente: aviso al
     * llegar al tope de la ventana y bloqueo de la CUENTA si los
     * fallos de 24h superan el umbral (≈3 ventanas de rate limit).
     */
    public function evaluarFallo(int $usuarioId, string $email, string $ip): void
    {
        $config = new ConfigService();
        $maxVentana = 5;

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM historial_accesos
             WHERE usuario_id = :uid AND tipo = 'login' AND exito = 0
               AND fecha > DATE_SUB(NOW(), INTERVAL 24 HOUR)"
        );
        $stmt->execute([':uid' => $usuarioId]);
        $fallos24h = (int)$stmt->fetchColumn();

        // Aviso al usuario al completar una ventana de intentos
        if ($fallos24h > 0 && $fallos24h % $maxVentana === 0) {
            $this->eventoSeguridad($usuarioId, 'intentos_fallidos',
                "{$fallos24h} intentos fallidos en 24h sobre {$email}", $ip);
            (new NotificationService())->notificar($usuarioId, 'seguridad_alerta',
                'Intentos fallidos en tu cuenta',
                "Registramos varios intentos fallidos de inicio de sesión. Si no fuiste tú, cambia tu contraseña.");
        }

        // Bloqueo de cuenta por fallos acumulados
        $topeBloqueo = $config->getInt('seguridad_fallos_bloqueo_24h', 15);
        if ($fallos24h >= $topeBloqueo) {
            $bloqueo = (new CuentaEstadoService())->bloquearPorSistema(
                $usuarioId, "Bloqueo automático: {$fallos24h} intentos fallidos en 24 horas"
            );
            if ($bloqueo) {
                $this->eventoSeguridad($usuarioId, 'bloqueo_por_fallos',
                    "Cuenta bloqueada: {$fallos24h} fallos en 24h", $ip);
                (new NotificationService())->notificarRol(4, 'seguridad_alerta',
                    'Cuenta bloqueada por seguridad',
                    "La cuenta {$email} fue bloqueada automáticamente por intentos fallidos repetidos. Requiere desbloqueo administrativo.");
            }
        }
    }

    /**
     * Tras un login EXITOSO: dispositivo nuevo y sesiones simultáneas.
     * Se llama DESPUÉS de registrar el acceso exitoso.
     */
    public function evaluarLoginExitoso(int $usuarioId, string $ip, ?string $userAgent): void
    {
        $ua = self::parseUserAgent((string)$userAgent);

        // ¿Dispositivo nunca visto? (contra los logins exitosos previos)
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM historial_accesos
             WHERE usuario_id = :uid AND tipo = 'login' AND exito = 1
               AND navegador = :nav AND so = :so AND dispositivo = :disp"
        );
        $stmt->execute([':uid' => $usuarioId, ':nav' => $ua['navegador'], ':so' => $ua['so'], ':disp' => $ua['dispositivo']]);
        // 1 = solo el login que acabamos de registrar
        if ((int)$stmt->fetchColumn() <= 1) {
            $this->eventoSeguridad($usuarioId, 'dispositivo_nuevo',
                "Ingreso desde {$ua['navegador']} en {$ua['so']} ({$ua['dispositivo']})", $ip);
            (new NotificationService())->notificar($usuarioId, 'seguridad_alerta',
                'Nuevo dispositivo en tu cuenta',
                "Ingresaste desde {$ua['navegador']} en {$ua['so']} ({$ua['dispositivo']}, IP {$ip}). Si no fuiste tú, cierra las sesiones desde Mi Cuenta → Sesiones y cambia tu contraseña.",
                'cuenta/sesiones');
        }

        // ¿Sesiones simultáneas por encima del umbral?
        $umbral = (new ConfigService())->getInt('seguridad_sesiones_umbral', 3);
        $vivas = (new SesionService())->contarVigentes($usuarioId);
        if ($vivas > $umbral) {
            $this->eventoSeguridad($usuarioId, 'sesiones_simultaneas',
                "{$vivas} sesiones activas (umbral {$umbral})", $ip);
            (new NotificationService())->notificar($usuarioId, 'seguridad_alerta',
                'Varias sesiones abiertas',
                "Tu cuenta tiene {$vivas} sesiones activas al tiempo. Revísalas y cierra las que no reconozcas.",
                'cuenta/sesiones');
        }
    }

    /** Tras solicitar un reset: alerta a administradores si se repite. */
    public function evaluarResetSolicitado(int $usuarioId, string $email, string $ip): void
    {
        $tope = (new ConfigService())->getInt('seguridad_resets_alerta_24h', 3);
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM historial_accesos
             WHERE usuario_id = :uid AND tipo = 'reset_solicitado'
               AND fecha > DATE_SUB(NOW(), INTERVAL 24 HOUR)"
        );
        $stmt->execute([':uid' => $usuarioId]);
        $resets = (int)$stmt->fetchColumn();
        if ($resets >= $tope) {
            $this->eventoSeguridad($usuarioId, 'resets_repetidos',
                "{$resets} solicitudes de recuperación en 24h para {$email}", $ip);
            (new NotificationService())->notificarRol(4, 'seguridad_alerta',
                'Recuperaciones de contraseña repetidas',
                "La cuenta {$email} acumula {$resets} solicitudes de recuperación en 24 horas.");
        }
    }
}
