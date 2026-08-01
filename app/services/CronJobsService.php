<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;
use PDO;

/**
 * VitaHome — Trabajos programados (lógica de los jobs de cron)
 * ============================================================
 * Orquestados por scripts/cron.php. Cada job es idempotente y
 * tolerante a re-ejecución (puede correr cada 5 minutos sin
 * duplicar efectos).
 *
 * Jobs de esta fase (ruta crítica, paso 2):
 *   - expirarPagos():       06 §3.4 — pagos pendientes sin comprobante
 *   - recordatoriosCitas(): 09 §1.5 N-4 — recordatorio a paciente y profesional
 */
class CronJobsService
{
    private PDO $db;
    private ConfigService $config;
    private NotificationService $notif;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->config = new ConfigService();
        $this->notif = new NotificationService();
    }

    // ================================================================
    // JOB: Expiración de pagos (06 §3.4)
    // ================================================================

    /**
     * - Aviso previo: pagos pendientes SIN comprobante a 1 día de expirar.
     * - Expiración: pago → 27 (Expirado) y solicitud → 9 (Cancelada) con el
     *   motivo de sistema "Incumplimiento de pago".
     * Con comprobante cargado un pago NUNCA expira (espera decisión humana).
     *
     * @return array{avisados: int, expirados: int}
     */
    public function expirarPagos(): array
    {
        $dias = max(1, $this->config->getInt('pago_expiracion_dias', 5));
        $avisados = 0;
        $expirados = 0;

        // ── Aviso previo (a falta de 1 día) ─────────────────────
        $stmt = $this->db->prepare(
            "SELECT p.id AS pago_id, p.monto, s.id AS solicitud_id, s.codigo,
                    u.id AS usuario_id
             FROM pagos p
             INNER JOIN solicitudes s ON p.solicitud_id = s.id
             INNER JOIN pacientes pa ON s.paciente_id = pa.id
             INNER JOIN usuarios u ON pa.usuario_id = u.id
             WHERE p.estado_id = 10
               AND p.comprobante IS NULL
               AND s.estado_id = 4
               AND p.fecha_creacion <= DATE_SUB(NOW(), INTERVAL :d1 DAY)
               AND p.fecha_creacion >  DATE_SUB(NOW(), INTERVAL :d2 DAY)"
        );
        $stmt->execute([':d1' => $dias - 1, ':d2' => $dias]);

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if ($this->yaNotificado((int)$row['usuario_id'], 'pago_por_expirar', $row['codigo'])) {
                continue;
            }
            $montoFmt = number_format((float)$row['monto'], 0, ',', '.');
            $this->notif->notificar(
                (int)$row['usuario_id'],
                'pago_por_expirar',
                'Tu solicitud expira mañana ⏳',
                "No hemos recibido el comprobante de \${$montoFmt} de la solicitud {$row['codigo']}. Súbelo antes de mañana o la solicitud se cancelará automáticamente.",
                'pagos/checkout?id=' . (int)$row['pago_id']
            );
            $avisados++;
        }

        // ── Expiración ──────────────────────────────────────────
        $stmt = $this->db->prepare(
            "SELECT p.id AS pago_id, p.monto, s.id AS solicitud_id, s.codigo, s.estado_id,
                    u.id AS usuario_id
             FROM pagos p
             INNER JOIN solicitudes s ON p.solicitud_id = s.id
             INNER JOIN pacientes pa ON s.paciente_id = pa.id
             INNER JOIN usuarios u ON pa.usuario_id = u.id
             WHERE p.estado_id = 10
               AND p.comprobante IS NULL
               AND s.estado_id = 4
               AND p.fecha_creacion <= DATE_SUB(NOW(), INTERVAL :dias DAY)"
        );
        $stmt->execute([':dias' => $dias]);

        // Motivo de sistema "Incumplimiento de pago" (catálogo seed, id 10)
        $motivoId = (int)($this->db
            ->query("SELECT id FROM motivos_cancelacion WHERE nombre = 'Incumplimiento de pago' LIMIT 1")
            ->fetchColumn() ?: 0);

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            try {
                $this->db->beginTransaction();

                $upd = $this->db->prepare(
                    "UPDATE pagos SET estado_id = 27,
                            notas_verificacion = 'Expirado automáticamente: sin comprobante tras {$dias} días'
                     WHERE id = :id AND estado_id = 10"
                );
                $upd->execute([':id' => (int)$row['pago_id']]);
                if ($upd->rowCount() === 0) {
                    $this->db->rollBack();
                    continue; // otro proceso lo tomó
                }

                $this->db->prepare(
                    "UPDATE solicitudes SET estado_id = 9, motivo_cancelacion_id = :motivo
                     WHERE id = :id AND estado_id = 4"
                )->execute([':motivo' => $motivoId ?: null, ':id' => (int)$row['solicitud_id']]);

                $this->db->prepare(
                    "INSERT INTO solicitud_estados (solicitud_id, estado_anterior_id, estado_nuevo_id, cambiado_por, motivo, ip)
                     VALUES (:sid, 4, 9, NULL, :motivo, 'sistema')"
                )->execute([
                    ':sid' => (int)$row['solicitud_id'],
                    ':motivo' => 'Cancelación automática: pago expirado sin comprobante (' . $dias . ' días).'
                ]);

                $this->db->commit();
                $expirados++;
            } catch (\Throwable $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                error_log('Cron expirarPagos ' . $row['codigo'] . ': ' . $e->getMessage());
                continue;
            }

            // Notificación fuera de la transacción
            try {
                $this->notif->notificar(
                    (int)$row['usuario_id'],
                    'pago_expirado',
                    'Solicitud cancelada por falta de pago',
                    "La solicitud {$row['codigo']} se canceló automáticamente porque no recibimos el comprobante de transferencia. Puedes crear una nueva cuando quieras.",
                    'paciente/solicitudes/detalle?id=' . (int)$row['solicitud_id']
                );
            } catch (\Throwable $e) {
                error_log('Cron expirarPagos notif: ' . $e->getMessage());
            }
        }

        return ['avisados' => $avisados, 'expirados' => $expirados];
    }

    // ================================================================
    // JOB: Recordatorios de cita (09 N-4)
    // ================================================================

    /**
     * Recuerda a paciente y profesional las citas asignadas de mañana.
     *
     * @return array{recordatorios: int}
     */
    public function recordatoriosCitas(): array
    {
        $enviados = 0;

        $stmt = $this->db->query(
            "SELECT s.id, s.codigo, s.fecha_solicitud, s.hora_inicio,
                    e.nombre AS especialidad, m.nombre AS modalidad,
                    u_pac.id AS paciente_usuario_id,
                    u_pro.id AS profesional_usuario_id,
                    CONCAT(u_pro.nombre, ' ', u_pro.apellido) AS profesional_nombre
             FROM solicitudes s
             INNER JOIN especialidades e ON s.especialidad_id = e.id
             INNER JOIN modalidades m ON s.modalidad_id = m.id
             INNER JOIN pacientes pac ON s.paciente_id = pac.id
             INNER JOIN usuarios u_pac ON pac.usuario_id = u_pac.id
             INNER JOIN profesionales pro ON s.profesional_id = pro.id
             INNER JOIN usuarios u_pro ON pro.usuario_id = u_pro.id
             WHERE s.estado_id = 2
               AND s.fecha_solicitud = DATE_ADD(CURDATE(), INTERVAL 1 DAY)"
        );

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $hora = substr((string)$row['hora_inicio'], 0, 5);

            if (!$this->yaNotificado((int)$row['paciente_usuario_id'], 'recordatorio_cita', $row['codigo'])) {
                $this->notif->notificar(
                    (int)$row['paciente_usuario_id'],
                    'recordatorio_cita',
                    'Tu cita es mañana',
                    "Mañana a las {$hora}: {$row['especialidad']} ({$row['modalidad']}) con {$row['profesional_nombre']} — solicitud {$row['codigo']}.",
                    'paciente/solicitudes/detalle?id=' . (int)$row['id']
                );
                $enviados++;
            }

            if (!$this->yaNotificado((int)$row['profesional_usuario_id'], 'recordatorio_cita', $row['codigo'])) {
                $this->notif->notificar(
                    (int)$row['profesional_usuario_id'],
                    'recordatorio_cita',
                    'Servicio programado mañana',
                    "Mañana a las {$hora}: {$row['especialidad']} ({$row['modalidad']}) — solicitud {$row['codigo']}. Revisa tu agenda.",
                    'profesional/cita/detalle?id=' . (int)$row['id']
                );
                $enviados++;
            }
        }

        return ['recordatorios' => $enviados];
    }

    // ================================================================
    // JOB: Radar de vencimientos documentales (PR-3, 03 §5)
    // ================================================================

    /**
     * - Avisa al profesional a 30/15/5 días del vencimiento de un documento.
     * - Al vencer la ÚLTIMA licencia vigente (tarjeta profesional/RETHUS),
     *   suspende automáticamente (origen documental, reversible al re-aprobar)
     *   y alerta a los coordinadores.
     *
     * @return array{avisos: int, suspendidos: int}
     */
    public function vencimientosDocumentales(): array
    {
        $avisos = 0;
        $suspendidos = 0;

        // ── Avisos 30/15/5 ──────────────────────────────────────
        foreach ([30, 15, 5] as $dias) {
            $stmt = $this->db->prepare(
                "SELECT d.id, d.tipo_documento, d.fecha_vencimiento, u.id AS usuario_id
                 FROM documentos_profesional d
                 INNER JOIN profesionales p ON d.profesional_id = p.id
                 INNER JOIN usuarios u ON p.usuario_id = u.id
                 WHERE d.estado = 'aprobado'
                   AND d.fecha_vencimiento = DATE_ADD(CURDATE(), INTERVAL :dias DAY)"
            );
            $stmt->execute([':dias' => $dias]);

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $doc) {
                $marca = "doc#{$doc['id']} d{$dias}";
                if ($this->yaNotificado((int)$doc['usuario_id'], 'documento_por_vencer', $marca)) {
                    continue;
                }
                $tipo = \App\Services\DocumentosProfesionalService::TIPOS[$doc['tipo_documento']] ?? $doc['tipo_documento'];
                $this->notif->notificar(
                    (int)$doc['usuario_id'],
                    'documento_por_vencer',
                    "Documento por vencer ⏳ ({$dias} días)",
                    "Tu {$tipo} vence el {$doc['fecha_vencimiento']} ({$marca}). Renuévalo y súbelo para no perder elegibilidad.",
                    'profesional/documentos'
                );
                $avisos++;
            }
        }

        // ── Suspensión automática por licencia vencida ──────────
        $aptitud = new AptitudService();
        if ($aptitud->gateActiva()) {
            // Profesionales activos cuya licencia venció (tuvieron una y ya no está vigente)
            $stmt = $this->db->query(
                "SELECT p.id, u.id AS usuario_id, CONCAT(u.nombre, ' ', u.apellido) AS nombre
                 FROM profesionales p
                 INNER JOIN usuarios u ON p.usuario_id = u.id
                 WHERE p.estado_contractual = 'activo'
                   AND EXISTS (SELECT 1 FROM documentos_profesional d
                               WHERE d.profesional_id = p.id AND d.estado = 'aprobado'
                                 AND d.tipo_documento IN ('tarjeta_profesional','rethus')
                                 AND d.fecha_vencimiento IS NOT NULL AND d.fecha_vencimiento < CURDATE())
                   AND NOT EXISTS (SELECT 1 FROM documentos_profesional d2
                                   WHERE d2.profesional_id = p.id AND d2.estado = 'aprobado'
                                     AND d2.tipo_documento IN ('tarjeta_profesional','rethus')
                                     AND (d2.fecha_vencimiento IS NULL OR d2.fecha_vencimiento >= CURDATE()))"
            );

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $prof) {
                $aptitud->suspenderPorDocumentacion((int)$prof['id'], '[documentacion] Licencia profesional vencida (suspensión automática)');
                $suspendidos++;

                $this->notif->notificar(
                    (int)$prof['usuario_id'],
                    'profesional_suspendido',
                    'Suspensión por documentación',
                    'Tu licencia profesional venció y tu estado pasó a Suspendido. Sube el documento renovado para reactivarte automáticamente.',
                    'profesional/documentos'
                );
                $this->notif->notificarRol(
                    \App\Helpers\BusinessConstants::ROL_COORDINADOR,
                    'profesional_suspendido',
                    'Profesional suspendido por documentación',
                    "{$prof['nombre']} quedó suspendido: licencia vencida. Sus citas futuras requieren revisión.",
                    'coordinador/documentos'
                );
            }
        }

        return ['avisos' => $avisos, 'suspendidos' => $suspendidos];
    }

    // ================================================================
    // JOB: Alertas SLA (O-3, 05 §8)
    // ================================================================

    /**
     * Evalúa los SLA de la bandeja y alerta a los coordinadores al 80%
     * (advertencia) y al 100% (incumplimiento). Deduplicado por
     * solicitud + métrica + umbral.
     *
     * @return array{advertencias: int, incumplimientos: int}
     */
    public function alertasSla(): array
    {
        $advertencias = 0;
        $incumplimientos = 0;

        $filas = (new \App\Models\Solicitud())->findBandejaCoordinador();
        $sla = new SlaService();
        $metricas = ['verificacion_pago' => 'verificación de pago', 'asignacion' => 'asignación'];

        // Coordinadores activos (para dedupe basta verificar contra uno)
        $stmt = $this->db->prepare("SELECT id FROM usuarios WHERE rol_id = :rol AND activo = 1 LIMIT 1");
        $stmt->execute([':rol' => \App\Helpers\BusinessConstants::ROL_COORDINADOR]);
        $unCoordinador = (int)$stmt->fetchColumn();
        if ($unCoordinador === 0) {
            return ['advertencias' => 0, 'incumplimientos' => 0];
        }

        foreach ($filas as $fila) {
            $e = $sla->evaluar($fila);
            if (empty($e['aplica'])) {
                continue;
            }

            $metricaLabel = $metricas[$e['metrica']] ?? $e['metrica'];

            if ($e['consumido_pct'] >= 100) {
                $marca = "sla100 {$fila['codigo']} {$e['metrica']}";
                if (!$this->yaNotificado($unCoordinador, 'sla_incumplido', $marca)) {
                    $this->notif->notificarRol(
                        \App\Helpers\BusinessConstants::ROL_COORDINADOR,
                        'sla_incumplido',
                        'SLA incumplido',
                        "La {$metricaLabel} de {$fila['codigo']} superó su SLA ({$marca}). Atiéndela de inmediato.",
                        'coordinador/bandeja'
                    );
                    $incumplimientos++;
                    // OP-2 (09 §3.3): el incumplimiento abre incidente automático
                    \Core\EventBus::dispatch('SlaBreached', [
                        'solicitud_id' => (int)$fila['id'],
                        'codigo'       => (string)$fila['codigo'],
                        'metrica'      => (string)$e['metrica'],
                    ]);
                }
            } elseif ($e['consumido_pct'] >= 80) {
                $marca = "sla80 {$fila['codigo']} {$e['metrica']}";
                if (!$this->yaNotificado($unCoordinador, 'sla_advertencia', $marca)) {
                    $this->notif->notificarRol(
                        \App\Helpers\BusinessConstants::ROL_COORDINADOR,
                        'sla_advertencia',
                        'SLA por vencer',
                        "La {$metricaLabel} de {$fila['codigo']} lleva {$e['consumido_pct']}% del SLA ({$marca}). {$e['restante_texto']}.",
                        'coordinador/bandeja'
                    );
                    $advertencias++;
                }
            }
        }

        return ['advertencias' => $advertencias, 'incumplimientos' => $incumplimientos];
    }

    // ================================================================
    // JOB: Resumen diario de notificaciones de baja prioridad (N-2)
    // ================================================================

    /**
     * 09 §1.2: las notificaciones 'baja' son agrupables — en vez de un
     * correo por cada una, el usuario recibe UN resumen diario con las
     * no leídas de las últimas 24 h. Respeta la preferencia de la
     * categoría 'operativo' y se envía máximo una vez al día por
     * usuario (deduplicado contra `notificaciones_email`).
     *
     * @return array{resumenes: int}
     */
    public function resumenDiarioBajaPrioridad(): array
    {
        $enviados = 0;

        $stmt = $this->db->query(
            "SELECT n.usuario_id, u.email, u.nombre,
                    COUNT(*) AS pendientes,
                    GROUP_CONCAT(n.titulo ORDER BY n.id DESC SEPARATOR '||') AS titulos
             FROM notificaciones n
             INNER JOIN usuarios u ON n.usuario_id = u.id
             WHERE n.prioridad = 'baja' AND n.leida = 0
               AND n.fecha_creacion >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
               AND u.activo = 1 AND u.email <> ''
             GROUP BY n.usuario_id, u.email, u.nombre"
        );

        $prefs = new NotificacionPreferenciaService();
        $mail  = new MailService();
        $dedup = $this->db->prepare(
            "SELECT COUNT(*) FROM notificaciones_email
             WHERE usuario_id = :uid AND asunto LIKE 'Resumen de tus notificaciones%'
               AND DATE(fecha_creacion) = CURDATE()"
        );

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $usuarioId = (int)$row['usuario_id'];

            if (!$prefs->emailPermitido($usuarioId, 'encuesta_disponible')) {
                continue; // categoría 'operativo' silenciada por el usuario
            }

            $dedup->execute([':uid' => $usuarioId]);
            if ((int)$dedup->fetchColumn() > 0) {
                continue; // ya recibió su resumen de hoy
            }

            $items = '';
            foreach (array_slice(explode('||', (string)$row['titulos']), 0, 10) as $titulo) {
                $items .= '<li>' . htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') . '</li>';
            }

            $cuerpo = '<p>Hola ' . htmlspecialchars((string)$row['nombre'], ENT_QUOTES, 'UTF-8') . ',</p>'
                . '<p>Tienes <strong>' . (int)$row['pendientes'] . '</strong> notificación(es) pendiente(s) '
                . 'de baja prioridad en VitaHome:</p><ul>' . $items . '</ul>'
                . '<p>Ingresa a la plataforma para revisarlas.</p>'
                . '<p>— Equipo VitaHome</p>';

            if ($mail->enviar((string)$row['email'], 'Resumen de tus notificaciones — VitaHome', $cuerpo, $usuarioId)) {
                $enviados++;
            }
        }

        return ['resumenes' => $enviados];
    }

    // ================================================================

    /**
     * Deduplicación simple: ¿ya existe una notificación de este tipo
     * mencionando este código para este usuario?
     */
    private function yaNotificado(int $usuarioId, string $tipo, string $codigo): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM notificaciones
             WHERE usuario_id = :uid AND tipo = :tipo AND mensaje LIKE :cod"
        );
        $stmt->execute([':uid' => $usuarioId, ':tipo' => $tipo, ':cod' => '%' . $codigo . '%']);
        return (int)$stmt->fetchColumn() > 0;
    }
}
