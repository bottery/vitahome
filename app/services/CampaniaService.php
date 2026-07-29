<?php

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — Envíos manuales y campañas segmentadas (N-3, 09 §1.2)
 * ============================================================
 * Reglas:
 *   - Segmentos: un usuario, un rol completo, pacientes con cita
 *     mañana, o todos los usuarios activos.
 *   - In-app SIEMPRE (es el registro). Email opcional y solo si la
 *     preferencia N-2 del destinatario lo permite (el aviso manual
 *     es categoría 'operativo': silenciable — 09 §1.2, el
 *     consentimiento se respeta para lo no operativo).
 *   - Todo envío queda registrado: quién, a cuántos llegó in-app y
 *     cuántos emails se despacharon tras preferencias.
 */
class CampaniaService
{
    public const SEGMENTOS = [
        'usuario'     => 'Un usuario específico',
        'rol'         => 'Todos los usuarios de un rol',
        'cita_manana' => 'Pacientes con cita mañana',
        'activos'     => 'Todos los usuarios activos',
    ];

    /** Tipo de notificación in-app para los envíos manuales. */
    public const TIPO_NOTIFICACION = 'aviso_manual';

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Resuelve los destinatarios de un segmento.
     *
     * @return array<int, array{id:int, nombre:string, email:string}>
     */
    public function resolverSegmento(string $segmento, ?string $valor): array
    {
        switch ($segmento) {
            case 'usuario':
                $stmt = $this->db->prepare(
                    "SELECT id, CONCAT(nombre, ' ', apellido) AS nombre, email
                     FROM usuarios WHERE activo = 1 AND (id = :v OR email = :v2) LIMIT 1"
                );
                $stmt->execute([':v' => (int)$valor, ':v2' => (string)$valor]);
                break;

            case 'rol':
                $stmt = $this->db->prepare(
                    "SELECT id, CONCAT(nombre, ' ', apellido) AS nombre, email
                     FROM usuarios WHERE activo = 1 AND rol_id = :v ORDER BY id"
                );
                $stmt->execute([':v' => (int)$valor]);
                break;

            case 'cita_manana':
                $stmt = $this->db->query(
                    "SELECT DISTINCT u.id, CONCAT(u.nombre, ' ', u.apellido) AS nombre, u.email
                     FROM solicitudes s
                     INNER JOIN pacientes pac ON s.paciente_id = pac.id
                     INNER JOIN usuarios u ON pac.usuario_id = u.id
                     WHERE u.activo = 1
                       AND s.fecha_solicitud = DATE_ADD(CURDATE(), INTERVAL 1 DAY)
                       AND s.estado_id IN (1, 2, 4)"
                );
                break;

            case 'activos':
                $stmt = $this->db->query(
                    "SELECT id, CONCAT(nombre, ' ', apellido) AS nombre, email
                     FROM usuarios WHERE activo = 1 ORDER BY id"
                );
                break;

            default:
                return [];
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Envía un aviso manual / campaña.
     *
     * @param array $datos {titulo, mensaje, url?, segmento, segmento_valor?, prioridad?, con_email?}
     */
    public function enviar(array $datos, int $actorId): array
    {
        $titulo = trim((string)($datos['titulo'] ?? ''));
        $mensaje = trim((string)($datos['mensaje'] ?? ''));
        $url = trim((string)($datos['url'] ?? ''));
        $segmento = (string)($datos['segmento'] ?? '');
        $valor = isset($datos['segmento_valor']) ? trim((string)$datos['segmento_valor']) : null;
        $prioridad = (string)($datos['prioridad'] ?? 'normal');
        if (!in_array($prioridad, ['normal', 'alta'], true)) {
            $prioridad = 'normal';
        }
        $conEmail = !empty($datos['con_email']);

        if (mb_strlen($titulo) < 5 || mb_strlen($mensaje) < 10) {
            return $this->fallo('El aviso exige un título (mínimo 5) y un mensaje (mínimo 10 caracteres).');
        }
        if (!isset(self::SEGMENTOS[$segmento])) {
            return $this->fallo('Selecciona un segmento válido.');
        }
        if (in_array($segmento, ['usuario', 'rol'], true) && ($valor === null || $valor === '')) {
            return $this->fallo('Indica el destinatario del segmento (usuario o rol).');
        }
        // Solo rutas internas en el enlace del aviso
        if ($url !== '' && preg_match('#^https?://#i', $url)) {
            return $this->fallo('El enlace debe ser una ruta interna de VitaHome (ej. paciente/solicitudes).');
        }

        $destinatarios = $this->resolverSegmento($segmento, $valor);
        if (empty($destinatarios)) {
            return $this->fallo('El segmento no tiene destinatarios. Revisa el criterio.');
        }

        // Registro de la campaña ANTES del despacho (queda constancia aun si algo falla a mitad)
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO campanias_notificacion
                    (titulo, mensaje, url, segmento, segmento_valor, prioridad, con_email, enviado_por)
                 VALUES (:titulo, :mensaje, :url, :segmento, :valor, :prioridad, :email, :uid)"
            );
            $stmt->execute([
                ':titulo' => mb_substr($titulo, 0, 150),
                ':mensaje' => mb_substr($mensaje, 0, 500),
                ':url' => $url !== '' ? mb_substr($url, 0, 255) : null,
                ':segmento' => $segmento,
                ':valor' => $valor !== '' ? $valor : null,
                ':prioridad' => $prioridad,
                ':email' => $conEmail ? 1 : 0,
                ':uid' => $actorId,
            ]);
            $campaniaId = (int)$this->db->lastInsertId();
            $codigo = 'CAM-' . str_pad((string)$campaniaId, 8, '0', STR_PAD_LEFT);
            $this->db->prepare("UPDATE campanias_notificacion SET codigo = :c WHERE id = :id")
                ->execute([':c' => $codigo, ':id' => $campaniaId]);
        } catch (\Exception $e) {
            error_log('CampaniaService::enviar registro: ' . $e->getMessage());
            return $this->fallo('Error interno al registrar la campaña.');
        }

        // Despacho: in-app siempre; email según preferencia N-2
        $notif = new NotificationService();
        $prefs = new NotificacionPreferenciaService();
        $mail = $conEmail ? new MailService() : null;

        $enviados = 0;
        $emails = 0;
        foreach ($destinatarios as $dest) {
            try {
                $this->db->prepare(
                    "INSERT INTO notificaciones (usuario_id, tipo, prioridad, titulo, mensaje, url)
                     VALUES (:uid, :tipo, :prio, :titulo, :mensaje, :url)"
                )->execute([
                    ':uid' => (int)$dest['id'],
                    ':tipo' => self::TIPO_NOTIFICACION,
                    ':prio' => $prioridad,
                    ':titulo' => mb_substr($titulo, 0, 150),
                    ':mensaje' => mb_substr($mensaje, 0, 500),
                    ':url' => $url !== '' ? $url : null,
                ]);
                $enviados++;

                if ($mail !== null && !empty($dest['email'])
                    && $prefs->emailPermitido((int)$dest['id'], self::TIPO_NOTIFICACION)) {
                    $cuerpo = '<p>Hola ' . htmlspecialchars(explode(' ', (string)$dest['nombre'])[0], ENT_QUOTES, 'UTF-8') . ',</p>'
                        . '<p>' . nl2br(htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8')) . '</p>'
                        . '<p>— Equipo VitaHome</p>';
                    if ($mail->enviar((string)$dest['email'], $titulo . ' — VitaHome', $cuerpo, (int)$dest['id'])) {
                        $emails++;
                    }
                }
            } catch (\Throwable $e) {
                error_log('CampaniaService destinatario ' . $dest['id'] . ': ' . $e->getMessage());
            }
        }

        $this->db->prepare(
            "UPDATE campanias_notificacion SET total_destinatarios = :t, total_emails = :e WHERE id = :id"
        )->execute([':t' => $enviados, ':e' => $emails, ':id' => $campaniaId]);

        (new Auditoria())->log($actorId, 'enviar_campania', 'campanias_notificacion', $campaniaId, null,
            ['codigo' => $codigo, 'segmento' => $segmento, 'valor' => $valor, 'destinatarios' => $enviados, 'emails' => $emails],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        return $this->ok(
            "Aviso {$codigo} enviado a {$enviados} destinatario(s)" . ($conEmail ? " ({$emails} email(s) tras preferencias)" : '') . '.',
            ['campania_id' => $campaniaId, 'codigo' => $codigo, 'destinatarios' => $enviados, 'emails' => $emails]
        );
    }

    /**
     * Historial de campañas (más recientes primero).
     */
    public function historial(int $limit = 30): array
    {
        $limit = max(1, min(100, $limit));
        $stmt = $this->db->query(
            "SELECT c.*, CONCAT(u.nombre, ' ', u.apellido) AS enviado_por_nombre
             FROM campanias_notificacion c
             INNER JOIN usuarios u ON c.enviado_por = u.id
             ORDER BY c.id DESC LIMIT {$limit}"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── internos ────────────────────────────────────────────

    private function ok(string $mensaje, ?array $data = null): array
    {
        return ['success' => true, 'message' => $mensaje, 'data' => $data, 'errors' => null];
    }

    private function fallo(string $mensaje): array
    {
        return ['success' => false, 'message' => $mensaje, 'data' => null, 'errors' => null];
    }
}
