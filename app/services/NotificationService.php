<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;
use PDO;

/**
 * VitaHome — Notification Center (in-app)
 * ============================================================
 * Notification Platform (ARQUITECTURA.md §14). Futuro
 * `notification-service`: toda notificación dentro de la app
 * pasa por aquí. La campana del navbar consume este servicio.
 *
 * Contrato de una notificación:
 *   usuario_id  → destinatario
 *   tipo        → slug estable del evento de negocio
 *   titulo      → corto, para el dropdown
 *   mensaje     → una frase completa
 *   url         → ruta interna opcional ("paciente/solicitudes/detalle?id=5")
 *
 * El fallo al notificar NUNCA debe romper la operación de negocio:
 * los llamadores usan notificar() dentro de try/catch o después del commit.
 */
class NotificationService
{
    /**
     * Prioridad por tipo (09 §1.2). Sin entrada = 'normal'.
     * 'baja' es agrupable en el resumen diario (cron N-2).
     */
    public const TIPO_PRIORIDAD = [
        'servicio_cancelado'      => 'critica',
        'noshow_reportado'        => 'critica',
        'compliance_alerta'       => 'critica',
        'seguridad_alerta'        => 'alta',
        'incidente_abierto'       => 'alta',
        'incidente_escalado'      => 'critica',
        'profesional_suspendido'  => 'critica',
        'sla_incumplido'          => 'critica',
        'recordatorio_cita'       => 'alta',
        'profesional_asignado'    => 'alta',
        'servicio_asignado'       => 'alta',
        'solicitud_reprogramada'  => 'alta',
        'profesional_en_camino'   => 'alta',
        'profesional_llego'       => 'alta',
        'telemedicina_sala'       => 'alta',
        'pago_expirado'           => 'alta',
        'devolucion_requerida'    => 'alta',
        'reembolso_por_autorizar' => 'alta',
        'sla_advertencia'         => 'alta',
        'documento_rechazado'     => 'alta',
        'orden_cancelada'         => 'alta',
        'reprogramacion_por_resolver' => 'alta',
        'incapacidad_lista'       => 'alta',
        'resultado_laboratorio'   => 'alta',
        'consentimiento_pendiente' => 'alta',
        'encuesta_disponible'     => 'baja',
        'documento_subido'        => 'baja',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Crea una notificación para un usuario.
     */
    public function notificar(int $usuarioId, string $tipo, string $titulo, string $mensaje, ?string $url = null): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO notificaciones (usuario_id, tipo, prioridad, titulo, mensaje, url)
             VALUES (:uid, :tipo, :prioridad, :titulo, :mensaje, :url)"
        );
        $stmt->execute([
            ':uid'       => $usuarioId,
            ':tipo'      => $tipo,
            ':prioridad' => self::TIPO_PRIORIDAD[$tipo] ?? 'normal',
            ':titulo'    => mb_substr($titulo, 0, 150),
            ':mensaje'   => mb_substr($mensaje, 0, 500),
            ':url'       => $url,
        ]);
    }

    /**
     * Notifica a todos los usuarios activos de un rol (ej. coordinadores).
     */
    public function notificarRol(int $rolId, string $tipo, string $titulo, string $mensaje, ?string $url = null): void
    {
        $stmt = $this->db->prepare("SELECT id FROM usuarios WHERE rol_id = :rol AND activo = 1");
        $stmt->execute([':rol' => $rolId]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $usuarioId) {
            $this->notificar((int)$usuarioId, $tipo, $titulo, $mensaje, $url);
        }
    }

    /**
     * Últimas notificaciones del usuario (para el dropdown de la campana).
     */
    public function ultimas(int $usuarioId, int $limit = 8): array
    {
        $limit = max(1, min(20, $limit));
        $stmt = $this->db->prepare(
            "SELECT id, tipo, titulo, mensaje, url, leida, fecha_creacion
             FROM notificaciones
             WHERE usuario_id = :uid AND eliminada_en IS NULL
             ORDER BY id DESC
             LIMIT {$limit}"
        );
        $stmt->execute([':uid' => $usuarioId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function contarNoLeidas(int $usuarioId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM notificaciones WHERE usuario_id = :uid AND leida = 0 AND eliminada_en IS NULL"
        );
        $stmt->execute([':uid' => $usuarioId]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Marca una notificación como leída y devuelve su URL destino (si tiene).
     * Solo el dueño puede marcarla.
     */
    public function marcarLeida(int $notificacionId, int $usuarioId): ?string
    {
        $stmt = $this->db->prepare(
            "SELECT url FROM notificaciones WHERE id = :id AND usuario_id = :uid LIMIT 1"
        );
        $stmt->execute([':id' => $notificacionId, ':uid' => $usuarioId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        $upd = $this->db->prepare(
            "UPDATE notificaciones SET leida = 1, fecha_leida = NOW()
             WHERE id = :id AND usuario_id = :uid AND leida = 0"
        );
        $upd->execute([':id' => $notificacionId, ':uid' => $usuarioId]);

        return $row['url'] ?: null;
    }

    public function marcarTodasLeidas(int $usuarioId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE notificaciones SET leida = 1, fecha_leida = NOW()
             WHERE usuario_id = :uid AND leida = 0"
        );
        $stmt->execute([':uid' => $usuarioId]);
    }
}
