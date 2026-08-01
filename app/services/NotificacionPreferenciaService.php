<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;
use PDO;

/**
 * VitaHome — Preferencias de notificación (Fase N-2)
 * ============================================================
 * 09-transversales.md §1.2: el usuario activa/desactiva canales
 * POR CATEGORÍA (ej. "pagos solo in-app"). Reglas:
 *
 *   - In-app SIEMPRE activo: es el registro. Las preferencias solo
 *     gobiernan los canales adicionales (hoy: email; N-4 sumará
 *     sms/whatsapp/push sobre esta misma tabla).
 *   - Categorías OBLIGATORIAS no silenciables: seguridad de cuenta,
 *     cambios de cita inminentes y alertas clínicas.
 *   - Sin fila en `notificacion_preferencias` = canal habilitado
 *     (opt-out, nunca opt-in: lo operativo llega por defecto).
 *
 * Todo envío de email de negocio debe pasar por emailPermitido()
 * antes de llamar a MailService (los de seguridad NO consultan aquí).
 */
class NotificacionPreferenciaService
{
    /**
     * Categorías de notificación. 'silenciable' = false ⇒ el usuario
     * no puede apagar el canal email para esa categoría.
     */
    public const CATEGORIAS = [
        'citas' => [
            'label'       => 'Citas y visitas',
            'descripcion' => 'Asignaciones, reprogramaciones, recordatorios y avisos de llegada.',
            'silenciable' => false, // cambios de cita inminentes (09 §1.2)
        ],
        'pagos' => [
            'label'       => 'Pagos y reembolsos',
            'descripcion' => 'Confirmaciones de pago, recibos, expiraciones y reembolsos.',
            'silenciable' => true,
        ],
        'clinico' => [
            'label'       => 'Información clínica',
            'descripcion' => 'Fórmulas médicas listas y avisos del expediente.',
            'silenciable' => false, // alertas clínicas (09 §1.2)
        ],
        'documentos' => [
            'label'       => 'Documentos y certificaciones',
            'descripcion' => 'Resultado de la verificación documental y vencimientos.',
            'silenciable' => true,
        ],
        'operativo' => [
            'label'       => 'Operación interna',
            'descripcion' => 'Liquidaciones, novedades, SLA y encuestas.',
            'silenciable' => true,
        ],
        'seguridad' => [
            'label'       => 'Seguridad de la cuenta',
            'descripcion' => 'Recuperación de contraseña y accesos. Siempre activas.',
            'silenciable' => false,
        ],
    ];

    /** Mapa tipo de notificación → categoría. */
    public const TIPO_CATEGORIA = [
        'profesional_asignado'    => 'citas',
        'servicio_asignado'       => 'citas',
        'solicitud_reprogramada'  => 'citas',
        'servicio_cancelado'      => 'citas',
        'recordatorio_cita'       => 'citas',
        'profesional_en_camino'   => 'citas',
        'profesional_llego'       => 'citas',
        'telemedicina_sala'       => 'citas',
        'comprobante_recibido'    => 'pagos',
        'pago_aprobado'           => 'pagos',
        'pago_en_revision'        => 'pagos',
        'pago_expirado'           => 'pagos',
        'pago_anulado'            => 'pagos',
        'devolucion_requerida'    => 'pagos',
        'reembolso_por_autorizar' => 'pagos',
        'reembolso_autorizado'    => 'pagos',
        'reembolso_ejecutado'     => 'pagos',
        'reembolso_negado'        => 'pagos',
        'formula_lista'           => 'clinico',
        'orden_emitida'           => 'clinico',
        'orden_ejecutada'         => 'clinico',
        'orden_cancelada'         => 'clinico',
        'incapacidad_lista'       => 'clinico',
        'consentimiento_pendiente' => 'clinico',
        'consentimiento_firmado'  => 'clinico',
        'resultado_laboratorio'   => 'clinico',
        'documento_subido'        => 'documentos',
        'documento_aprobado'      => 'documentos',
        'documento_rechazado'     => 'documentos',
        'profesional_suspendido'  => 'documentos',
        'liquidacion_generada'    => 'operativo',
        'encuesta_disponible'     => 'operativo',
        'aviso_manual'            => 'operativo',
        'reprogramacion_por_resolver' => 'operativo',
        'noshow_reportado'        => 'operativo',
        'noshow_resuelto'         => 'operativo',
        'sla_advertencia'         => 'operativo',
        'sla_incumplido'          => 'operativo',
        'pedido_farmacia'         => 'operativo',
        'compliance_alerta'       => 'seguridad',
        'seguridad_alerta'        => 'seguridad',
        'incidente_abierto'       => 'operativo',
        'incidente_escalado'      => 'operativo',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public static function categoriaDeTipo(string $tipo): string
    {
        return self::TIPO_CATEGORIA[$tipo] ?? 'operativo';
    }

    /**
     * Matriz de preferencias del usuario para la vista:
     * categoria => [label, descripcion, silenciable, email(bool)].
     */
    public function obtener(int $usuarioId): array
    {
        $stmt = $this->db->prepare(
            "SELECT categoria, habilitado FROM notificacion_preferencias
             WHERE usuario_id = :uid AND canal = 'email'"
        );
        $stmt->execute([':uid' => $usuarioId]);
        $guardadas = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $matriz = [];
        foreach (self::CATEGORIAS as $categoria => $meta) {
            $matriz[$categoria] = $meta + [
                'email' => $meta['silenciable']
                    ? (bool)($guardadas[$categoria] ?? 1)
                    : true, // no silenciable: siempre activo
            ];
        }
        return $matriz;
    }

    /**
     * Guarda las preferencias del canal email.
     *
     * @param array<string,mixed> $habilitadas categoria => truthy si el
     *        usuario dejó el canal activo (checkboxes del formulario).
     */
    public function guardar(int $usuarioId, array $habilitadas): array
    {
        $stmt = $this->db->prepare(
            "INSERT INTO notificacion_preferencias (usuario_id, categoria, canal, habilitado)
             VALUES (:uid, :categoria, 'email', :habilitado)
             ON DUPLICATE KEY UPDATE habilitado = VALUES(habilitado)"
        );

        foreach (self::CATEGORIAS as $categoria => $meta) {
            if (!$meta['silenciable']) {
                continue; // las obligatorias no se persisten apagadas jamás
            }
            $stmt->execute([
                ':uid'        => $usuarioId,
                ':categoria'  => $categoria,
                ':habilitado' => !empty($habilitadas[$categoria]) ? 1 : 0,
            ]);
        }

        return ['success' => true, 'message' => 'Preferencias de notificación guardadas.'];
    }

    /**
     * ¿Puede enviarse un EMAIL de este tipo de notificación al usuario?
     * Compuerta que consultan los servicios de negocio antes de
     * MailService. Las categorías no silenciables siempre pasan.
     */
    public function emailPermitido(int $usuarioId, string $tipo): bool
    {
        $categoria = self::categoriaDeTipo($tipo);
        if (!(self::CATEGORIAS[$categoria]['silenciable'] ?? true)) {
            return true;
        }

        $stmt = $this->db->prepare(
            "SELECT habilitado FROM notificacion_preferencias
             WHERE usuario_id = :uid AND categoria = :categoria AND canal = 'email' LIMIT 1"
        );
        $stmt->execute([':uid' => $usuarioId, ':categoria' => $categoria]);
        $fila = $stmt->fetchColumn();

        return $fila === false || (int)$fila === 1; // sin fila = habilitado
    }
}
