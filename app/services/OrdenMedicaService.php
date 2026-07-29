<?php

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — Órdenes médicas con ciclo operativo (C-4, 04 §4)
 * ============================================================
 * Reglas:
 *   - La orden nace DENTRO del encuentro (evolución en borrador) y
 *     solo la emite el profesional de la atención.
 *   - Ciclo operativo: pendiente → programada → ejecutada, o
 *     cancelada (con motivo y actor) desde pendiente/programada.
 *     Lo clínico (detalle/justificación) es INMUTABLE tras emitir;
 *     lo que evoluciona es el estado operativo.
 *   - El coordinador gestiona el estado SIN acceso al contenido
 *     clínico completo (04 §5): ve la orden, no la evolución.
 *   - El resultado llega como adjunto tipado (adjuntos_clinicos,
 *     tipo 'examen') vinculado por resultado_adjunto_id.
 */
class OrdenMedicaService
{
    public const TIPOS = [
        'laboratorio'        => 'Laboratorio',
        'imagen_diagnostica' => 'Imagen diagnóstica',
        'procedimiento'      => 'Procedimiento',
        'terapia'            => 'Terapia',
        'remision'           => 'Remisión',
        'interconsulta'      => 'Interconsulta',
    ];

    /** Transiciones operativas válidas. */
    private const TRANSICIONES = [
        'pendiente'  => ['programada', 'ejecutada', 'cancelada'],
        'programada' => ['ejecutada', 'cancelada'],
        'ejecutada'  => [],
        'cancelada'  => [],
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Emite una orden médica dentro del encuentro.
     */
    public function emitir(int $evolucionId, array $data, int $usuarioId): array
    {
        $tipo = (string)($data['tipo'] ?? '');
        $detalle = trim((string)($data['detalle'] ?? ''));
        $justificacion = trim((string)($data['justificacion'] ?? ''));

        if (!isset(self::TIPOS[$tipo])) {
            return $this->fallo('Selecciona el tipo de orden.');
        }
        if (mb_strlen($detalle) < 5) {
            return $this->fallo('Describe qué se ordena (mínimo 5 caracteres).');
        }

        $evolucion = $this->evolucionDelProfesional($evolucionId, $usuarioId);
        if (!is_array($evolucion)) {
            return $this->fallo((string)$evolucion);
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "INSERT INTO ordenes_medicas (evolucion_id, tipo, detalle, justificacion, emitida_por)
                 VALUES (:eid, :tipo, :detalle, :just, :uid)"
            );
            $stmt->execute([
                ':eid' => $evolucionId, ':tipo' => $tipo,
                ':detalle' => mb_substr($detalle, 0, 500),
                ':just' => $justificacion !== '' ? mb_substr($justificacion, 0, 500) : null,
                ':uid' => $usuarioId,
            ]);
            $ordenId = (int)$this->db->lastInsertId();

            $codigo = 'OM-' . str_pad((string)$ordenId, 8, '0', STR_PAD_LEFT);
            $this->db->prepare("UPDATE ordenes_medicas SET codigo = :c WHERE id = :id")
                ->execute([':c' => $codigo, ':id' => $ordenId]);

            (new Auditoria())->log($usuarioId, 'emitir_orden_medica', 'ordenes_medicas', $ordenId, null,
                ['codigo' => $codigo, 'tipo' => $tipo, 'evolucion_id' => $evolucionId],
                $_SERVER['REMOTE_ADDR'] ?? null, null);

            $this->db->commit();
        } catch (\Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('OrdenMedicaService::emitir: ' . $e->getMessage());
            return $this->fallo('Error interno al emitir la orden.');
        }

        // Notificaciones (04 §10 MedicalOrderCreated) — fuera de la TX
        try {
            $ctx = $this->contexto($evolucionId);
            if ($ctx) {
                (new NotificationService())->notificar(
                    (int)$ctx['paciente_usuario_id'],
                    'orden_emitida',
                    'Tienes una orden médica nueva',
                    "El profesional te ordenó: " . self::TIPOS[$tipo] . " ({$codigo}). Consúltala en el detalle de tu solicitud.",
                    'paciente/solicitudes/detalle?id=' . (int)$ctx['solicitud_id']
                );
                (new NotificationService())->notificarRol(
                    3,
                    'orden_emitida',
                    'Orden médica por gestionar',
                    "Orden {$codigo} (" . self::TIPOS[$tipo] . ") emitida en la solicitud {$ctx['solicitud_codigo']}.",
                    'coordinador/ordenes'
                );
            }
            \Core\EventBus::dispatch('MedicalOrderCreated', ['orden_id' => $ordenId, 'tipo' => $tipo]);
        } catch (\Throwable $e) {
            error_log('Notificación orden médica: ' . $e->getMessage());
        }

        return $this->ok("Orden {$codigo} emitida.", ['orden_id' => $ordenId, 'codigo' => $codigo]);
    }

    /**
     * Cambia el estado operativo de una orden.
     * Actores: el profesional emisor o quien tenga medical_orders.update_status.
     * Al pasar a 'ejecutada' puede adjuntarse el resultado (JPG/PNG/PDF ≤ 5MB).
     */
    public function cambiarEstado(int $ordenId, string $nuevoEstado, int $usuarioId, string $motivo = '', ?array $archivo = null): array
    {
        $stmt = $this->db->prepare(
            "SELECT om.*, e.atencion_id
             FROM ordenes_medicas om
             INNER JOIN evoluciones e ON om.evolucion_id = e.id
             WHERE om.id = :id"
        );
        $stmt->execute([':id' => $ordenId]);
        $orden = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$orden) {
            return $this->fallo('La orden no existe.');
        }
        if (!in_array($nuevoEstado, self::TRANSICIONES[$orden['estado']] ?? [], true)) {
            return $this->fallo("Una orden {$orden['estado']} no puede pasar a {$nuevoEstado}.");
        }
        if ($nuevoEstado === 'cancelada' && mb_strlen(trim($motivo)) < 5) {
            return $this->fallo('La cancelación exige un motivo.');
        }

        // Resultado adjunto (opcional, solo al ejecutar)
        $adjuntoId = null;
        if ($nuevoEstado === 'ejecutada' && $archivo !== null && ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $resultado = $this->guardarResultado((int)$orden['atencion_id'], $orden['codigo'], $archivo, $usuarioId);
            if (!$resultado['success']) {
                return $resultado;
            }
            $adjuntoId = (int)$resultado['data']['adjunto_id'];
        }

        $stmt = $this->db->prepare(
            "UPDATE ordenes_medicas
             SET estado = :estado, cancelada_motivo = :motivo, estado_cambiado_por = :uid,
                 resultado_adjunto_id = COALESCE(:adj, resultado_adjunto_id)
             WHERE id = :id"
        );
        $stmt->execute([
            ':estado' => $nuevoEstado,
            ':motivo' => $nuevoEstado === 'cancelada' ? mb_substr(trim($motivo), 0, 255) : null,
            ':uid'    => $usuarioId,
            ':adj'    => $adjuntoId,
            ':id'     => $ordenId,
        ]);

        (new Auditoria())->log($usuarioId, 'orden_medica_estado', 'ordenes_medicas', $ordenId,
            ['estado' => $orden['estado']],
            ['estado' => $nuevoEstado, 'motivo' => $motivo ?: null, 'resultado_adjunto_id' => $adjuntoId],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        // Avisar al paciente el desenlace relevante
        try {
            $ctx = $this->contexto((int)$orden['evolucion_id']);
            if ($ctx && in_array($nuevoEstado, ['ejecutada', 'cancelada'], true)) {
                (new NotificationService())->notificar(
                    (int)$ctx['paciente_usuario_id'],
                    'orden_' . $nuevoEstado,
                    $nuevoEstado === 'ejecutada' ? 'Orden médica ejecutada' : 'Orden médica cancelada',
                    "La orden {$orden['codigo']} quedó {$nuevoEstado}."
                        . ($adjuntoId ? ' El resultado ya está disponible en el detalle de tu solicitud.' : ''),
                    'paciente/solicitudes/detalle?id=' . (int)$ctx['solicitud_id']
                );
            }
            \Core\EventBus::dispatch('MedicalOrderStatusChanged', ['orden_id' => $ordenId, 'estado' => $nuevoEstado]);
        } catch (\Throwable $e) {
            error_log('Notificación estado orden: ' . $e->getMessage());
        }

        return $this->ok("Orden {$orden['codigo']} → {$nuevoEstado}.");
    }

    /**
     * Órdenes de una evolución.
     */
    public function deEvolucion(int $evolucionId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM ordenes_medicas WHERE evolucion_id = :eid ORDER BY id DESC");
        $stmt->execute([':eid' => $evolucionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Órdenes de una solicitud (detalle del paciente).
     */
    public function deSolicitud(int $solicitudId): array
    {
        $stmt = $this->db->prepare(
            "SELECT om.id, om.codigo, om.tipo, om.detalle, om.estado, om.fecha_emision, om.resultado_adjunto_id
             FROM ordenes_medicas om
             INNER JOIN evoluciones e ON om.evolucion_id = e.id
             INNER JOIN atenciones a ON e.atencion_id = a.id
             WHERE a.solicitud_id = :sid
             ORDER BY om.id DESC"
        );
        $stmt->execute([':sid' => $solicitudId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Bandeja operativa del coordinador: órdenes activas SIN contenido
     * clínico (04 §5 — solo metadatos operativos).
     */
    public function bandejaOperativa(): array
    {
        $stmt = $this->db->query(
            "SELECT om.id, om.codigo, om.tipo, om.detalle, om.estado, om.fecha_emision,
                    s.codigo AS solicitud_codigo, s.id AS solicitud_id,
                    CONCAT(u_pac.nombre, ' ', u_pac.apellido) AS paciente,
                    CONCAT(u_pro.nombre, ' ', u_pro.apellido) AS profesional
             FROM ordenes_medicas om
             INNER JOIN evoluciones e ON om.evolucion_id = e.id
             INNER JOIN atenciones a ON e.atencion_id = a.id
             INNER JOIN solicitudes s ON a.solicitud_id = s.id
             INNER JOIN pacientes pac ON e.paciente_id = pac.id
             INNER JOIN usuarios u_pac ON pac.usuario_id = u_pac.id
             INNER JOIN profesionales prof ON e.profesional_id = prof.id
             INNER JOIN usuarios u_pro ON prof.usuario_id = u_pro.id
             WHERE om.estado IN ('pendiente','programada')
             ORDER BY om.fecha_emision ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * ¿Puede este usuario gestionar el estado de esta orden?
     * El emisor siempre; otros exigen el permiso (validado en la ruta).
     */
    public function esEmisor(int $ordenId, int $usuarioId): bool
    {
        $stmt = $this->db->prepare("SELECT emitida_por FROM ordenes_medicas WHERE id = :id");
        $stmt->execute([':id' => $ordenId]);
        return (int)$stmt->fetchColumn() === $usuarioId;
    }

    /**
     * Resultado adjunto de una orden, validando pertenencia
     * (paciente dueño, profesional emisor o rol interno).
     */
    public function rutaResultado(int $ordenId, int $usuarioId, int $rolId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT om.resultado_adjunto_id, om.emitida_por,
                    ad.ruta_archivo, ad.mime_type, ad.nombre_archivo,
                    pac.usuario_id AS paciente_usuario_id
             FROM ordenes_medicas om
             INNER JOIN adjuntos_clinicos ad ON om.resultado_adjunto_id = ad.id
             INNER JOIN evoluciones e ON om.evolucion_id = e.id
             INNER JOIN pacientes pac ON e.paciente_id = pac.id
             WHERE om.id = :id"
        );
        $stmt->execute([':id' => $ordenId]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$fila) {
            return null;
        }

        $permitido = (int)$fila['paciente_usuario_id'] === $usuarioId
            || (int)$fila['emitida_por'] === $usuarioId
            || in_array($rolId, [3, 4, 5, 6], true);
        if (!$permitido) {
            return null;
        }

        $jail = realpath(dirname(__DIR__, 2) . '/storage/adjuntos');
        $real = realpath(dirname(__DIR__, 2) . '/' . ltrim((string)$fila['ruta_archivo'], '/'));
        if ($jail === false || $real === false || strpos($real, $jail) !== 0) {
            return null;
        }

        return ['ruta' => $real, 'mime' => $fila['mime_type'], 'nombre' => $fila['nombre_archivo']];
    }

    // ── internos ────────────────────────────────────────────

    /**
     * Guarda el resultado en storage/adjuntos/ como adjunto clínico
     * tipado 'examen'.
     */
    private function guardarResultado(int $atencionId, string $codigoOrden, array $archivo, int $usuarioId): array
    {
        if ((int)$archivo['size'] > 5 * 1024 * 1024) {
            return $this->fallo('El resultado no puede superar 5 MB.');
        }
        $mime = (string)(mime_content_type($archivo['tmp_name']) ?: '');
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'][$mime] ?? null;
        if ($ext === null) {
            return $this->fallo('Formato de resultado no permitido: solo JPG, PNG o PDF.');
        }

        $dir = dirname(__DIR__, 2) . '/storage/adjuntos';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $nombre = 'res_' . strtolower(str_replace('-', '_', $codigoOrden)) . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $destino = $dir . '/' . $nombre;

        $movido = (PHP_SAPI === 'cli') ? copy($archivo['tmp_name'], $destino) : move_uploaded_file($archivo['tmp_name'], $destino);
        if (!$movido) {
            return $this->fallo('No fue posible guardar el resultado.');
        }

        $stmt = $this->db->prepare(
            "INSERT INTO adjuntos_clinicos (atencion_id, tipo, nombre_archivo, ruta_archivo, mime_type, tamano_bytes, descripcion, subido_por)
             VALUES (:aid, 'examen', :nombre, :ruta, :mime, :tam, :desc, :uid)"
        );
        $stmt->execute([
            ':aid' => $atencionId,
            ':nombre' => (string)$archivo['name'],
            ':ruta' => 'storage/adjuntos/' . $nombre,
            ':mime' => $mime,
            ':tam' => (int)$archivo['size'],
            ':desc' => 'Resultado de la orden ' . $codigoOrden,
            ':uid' => $usuarioId,
        ]);

        return $this->ok('Resultado guardado.', ['adjunto_id' => (int)$this->db->lastInsertId()]);
    }

    /**
     * Contexto de notificación de una evolución.
     */
    private function contexto(int $evolucionId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT pac.usuario_id AS paciente_usuario_id, a.solicitud_id, s.codigo AS solicitud_codigo
             FROM evoluciones e
             INNER JOIN pacientes pac ON e.paciente_id = pac.id
             INNER JOIN atenciones a ON e.atencion_id = a.id
             INNER JOIN solicitudes s ON a.solicitud_id = s.id
             WHERE e.id = :eid"
        );
        $stmt->execute([':eid' => $evolucionId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Evolución en borrador del profesional, o mensaje de error (string).
     * @return array|string
     */
    private function evolucionDelProfesional(int $evolucionId, int $usuarioId)
    {
        $stmt = $this->db->prepare(
            "SELECT e.id, e.estado, p.usuario_id AS prof_usuario_id
             FROM evoluciones e
             INNER JOIN profesionales p ON e.profesional_id = p.id
             WHERE e.id = :id"
        );
        $stmt->execute([':id' => $evolucionId]);
        $evolucion = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$evolucion) {
            return 'La evolución no existe.';
        }
        if ((int)$evolucion['prof_usuario_id'] !== $usuarioId) {
            return 'Solo el profesional de la atención puede ordenar.';
        }
        if ($evolucion['estado'] !== 'borrador') {
            return 'Las órdenes se emiten durante el encuentro (evolución en borrador).';
        }
        return $evolucion;
    }

    private function ok(string $mensaje, ?array $data = null): array
    {
        return ['success' => true, 'message' => $mensaje, 'data' => $data, 'errors' => null];
    }

    private function fallo(string $mensaje): array
    {
        return ['success' => false, 'message' => $mensaje, 'data' => null, 'errors' => null];
    }
}
