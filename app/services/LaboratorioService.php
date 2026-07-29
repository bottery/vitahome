<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — LB-1: Laboratorio, ciclo manual (dominio 07 §3)
 * ============================================================
 * Extiende OPERATIVAMENTE la orden clínica tipo laboratorio (C-4):
 * programación de toma → muestra → procesamiento → resultado →
 * revisión del profesional. Reglas duras:
 *
 *   1. Todo tras el flag `laboratory.enabled`.
 *   2. Una sola verdad clínica (04): Programada sincroniza la orden
 *      a 'programada'; el resultado entra SIEMPRE como adjunto
 *      clínico vía OrdenMedicaService (orden → 'ejecutada').
 *      Este dominio guarda referencias y proceso, jamás contenido.
 *   3. La toma domiciliaria ES una cita (especialidad "Laboratorio
 *      Clínico", motor 05) — aquí solo se liga.
 *   4. La revisión del profesional emisor cierra el ciclo; si hay
 *      que anotar, el camino es la adenda clínica (04), nunca
 *      editar el resultado.
 */
class LaboratorioService
{
    public const ESTADOS = [
        'programada'           => 'Programada',
        'muestra_tomada'       => 'Muestra tomada',
        'en_procesamiento'     => 'En procesamiento',
        'resultado_disponible' => 'Resultado disponible',
        'revisado'             => 'Revisado',
        'cancelada'            => 'Cancelada',
    ];

    /** Transiciones válidas del proceso. */
    private const TRANSICIONES = [
        'programada'           => ['muestra_tomada', 'cancelada'],
        'muestra_tomada'       => ['en_procesamiento'],
        'en_procesamiento'     => ['resultado_disponible'],
        'resultado_disponible' => ['revisado'],
        'revisado'             => [],
        'cancelada'            => [],
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Flag maestro LB-1. */
    public function habilitado(): bool
    {
        return (new FeatureFlagService())->isEnabled('laboratory.enabled');
    }

    /** Catálogo activo de laboratorios aliados. */
    public function laboratorios(): array
    {
        return $this->db->query(
            "SELECT * FROM laboratorios WHERE activo = 1 ORDER BY nombre"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    // ================================================================
    // Apertura del proceso
    // ================================================================

    /**
     * Abre el proceso de una orden clínica tipo laboratorio (1:1) y
     * sincroniza la orden a 'programada' (04). Opcionalmente liga la
     * cita de toma domiciliaria (§3.2).
     */
    public function abrirProceso(int $ordenMedicaId, int $laboratorioId, int $actorId, ?int $solicitudTomaId = null): array
    {
        if (!$this->habilitado()) {
            return $this->fallo('El laboratorio no está habilitado.', 'FLAG_OFF');
        }

        $orden = $this->ordenClinica($ordenMedicaId);
        if (!$orden) {
            return $this->fallo('La orden médica no existe.');
        }
        if ($orden['tipo'] !== 'laboratorio') {
            return $this->fallo('Solo las órdenes tipo laboratorio abren proceso aquí.');
        }
        if ($orden['estado'] !== 'pendiente') {
            return $this->fallo("La orden está {$orden['estado']} — solo las pendientes abren proceso.");
        }

        $stmt = $this->db->prepare("SELECT id, codigo FROM ordenes_laboratorio_proceso WHERE orden_medica_id = :id");
        $stmt->execute([':id' => $ordenMedicaId]);
        if ($existente = $stmt->fetch(PDO::FETCH_ASSOC)) {
            return $this->fallo("Esta orden ya tiene su proceso ({$existente['codigo']}).", 'ALREADY_EXISTS');
        }

        $stmt = $this->db->prepare("SELECT id, nombre FROM laboratorios WHERE id = :id AND activo = 1");
        $stmt->execute([':id' => $laboratorioId]);
        $laboratorio = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$laboratorio) {
            return $this->fallo('El laboratorio seleccionado no existe o no está activo.');
        }

        if ($solicitudTomaId !== null) {
            $stmt = $this->db->prepare("SELECT id FROM solicitudes WHERE id = :id");
            $stmt->execute([':id' => $solicitudTomaId]);
            if (!$stmt->fetch()) {
                return $this->fallo('La cita de toma indicada no existe.');
            }
        }

        try {
            $this->db->prepare(
                "INSERT INTO ordenes_laboratorio_proceso
                    (orden_medica_id, solicitud_toma_id, laboratorio_id, creado_por)
                 VALUES (:orden, :toma, :lab, :actor)"
            )->execute([':orden' => $ordenMedicaId, ':toma' => $solicitudTomaId,
                        ':lab' => $laboratorioId, ':actor' => $actorId]);
            $procesoId = (int)$this->db->lastInsertId();
            $codigo = 'LAB-' . str_pad((string)$procesoId, 8, '0', STR_PAD_LEFT);
            $this->db->prepare("UPDATE ordenes_laboratorio_proceso SET codigo = :c WHERE id = :id")
                ->execute([':c' => $codigo, ':id' => $procesoId]);
        } catch (\Exception $e) {
            error_log('LaboratorioService::abrirProceso: ' . $e->getMessage());
            return $this->fallo('Error interno al abrir el proceso.');
        }

        // Una sola verdad clínica: la orden pasa a 'programada' (04)
        (new OrdenMedicaService())->cambiarEstado($ordenMedicaId, 'programada', $actorId);

        (new Auditoria())->log($actorId, 'abrir_proceso_laboratorio', 'ordenes_laboratorio_proceso', $procesoId,
            null, ['codigo' => $codigo, 'orden' => $orden['codigo'], 'laboratorio' => $laboratorio['nombre']],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        \Core\EventBus::dispatch('LabOrderScheduled', ['proceso_id' => $procesoId, 'orden_id' => $ordenMedicaId]);

        return $this->ok("Proceso {$codigo} abierto con {$laboratorio['nombre']}. La orden clínica quedó programada.",
            ['proceso_id' => $procesoId, 'codigo' => $codigo]);
    }

    // ================================================================
    // Etapas del proceso
    // ================================================================

    /**
     * Muestra tomada: nace el código de trazabilidad de la muestra.
     */
    public function marcarMuestraTomada(int $procesoId, int $actorId): array
    {
        $proceso = $this->porId($procesoId);
        if (!$proceso) {
            return $this->fallo('El proceso no existe.');
        }
        if (!in_array('muestra_tomada', self::TRANSICIONES[$proceso['estado']], true)) {
            return $this->fallo("Un proceso {$proceso['estado']} no registra toma de muestra.");
        }

        $codigoMuestra = 'MU-' . strtoupper(bin2hex(random_bytes(4)));
        $this->db->prepare(
            "UPDATE ordenes_laboratorio_proceso
             SET estado = 'muestra_tomada', codigo_muestra = :muestra WHERE id = :id"
        )->execute([':muestra' => $codigoMuestra, ':id' => $procesoId]);

        \Core\EventBus::dispatch('SampleCollected', ['proceso_id' => $procesoId, 'codigo_muestra' => $codigoMuestra]);

        return $this->ok("Muestra {$codigoMuestra} registrada para el proceso {$proceso['codigo']}.",
            ['codigo_muestra' => $codigoMuestra]);
    }

    /** La muestra viaja al laboratorio procesador. */
    public function marcarEnProcesamiento(int $procesoId, int $actorId): array
    {
        $proceso = $this->porId($procesoId);
        if (!$proceso) {
            return $this->fallo('El proceso no existe.');
        }
        if (!in_array('en_procesamiento', self::TRANSICIONES[$proceso['estado']], true)) {
            return $this->fallo("Un proceso {$proceso['estado']} no pasa a procesamiento.");
        }

        $this->db->prepare(
            "UPDATE ordenes_laboratorio_proceso SET estado = 'en_procesamiento' WHERE id = :id"
        )->execute([':id' => $procesoId]);

        \Core\EventBus::dispatch('SampleInProcessing', ['proceso_id' => $procesoId]);

        return $this->ok("Proceso {$proceso['codigo']} en manos del laboratorio.");
    }

    /**
     * Carga del resultado (LB-1 manual, lab.upload_result): entra
     * SIEMPRE como adjunto clínico vía la orden (04 → 'ejecutada')
     * y notifica a paciente y profesional.
     */
    public function cargarResultado(int $procesoId, array $archivo, int $actorId): array
    {
        $proceso = $this->porId($procesoId);
        if (!$proceso) {
            return $this->fallo('El proceso no existe.');
        }
        if (!in_array('resultado_disponible', self::TRANSICIONES[$proceso['estado']], true)) {
            return $this->fallo("Un proceso {$proceso['estado']} no recibe resultado (etapas: muestra → procesamiento → resultado).");
        }

        // Una sola verdad clínica: la orden se ejecuta CON el adjunto (04)
        $r = (new OrdenMedicaService())->cambiarEstado((int)$proceso['orden_medica_id'], 'ejecutada', $actorId, '', $archivo);
        if (!$r['success']) {
            return $r;
        }

        $adjuntoId = (int)$this->db->query(
            "SELECT resultado_adjunto_id FROM ordenes_medicas WHERE id = " . (int)$proceso['orden_medica_id']
        )->fetchColumn();

        $this->db->prepare(
            "UPDATE ordenes_laboratorio_proceso
             SET estado = 'resultado_disponible', resultado_adjunto_id = :adj WHERE id = :id"
        )->execute([':adj' => $adjuntoId ?: null, ':id' => $procesoId]);

        // Notificación al paciente + profesional (la orden ya avisó al
        // paciente si aplica; aquí va el aviso del ciclo de laboratorio)
        $partes = $this->partesDelProceso($procesoId);
        $notif = new NotificationService();
        if ($partes) {
            $notif->notificar((int)$partes['paciente_usuario_id'], 'resultado_laboratorio',
                'Tu resultado de laboratorio está listo',
                "El resultado del proceso {$proceso['codigo']} ya está disponible en tu solicitud.",
                'paciente/solicitudes/detalle?id=' . (int)$partes['solicitud_id']);
            $notif->notificar((int)$partes['profesional_usuario_id'], 'resultado_laboratorio',
                'Resultado de laboratorio por revisar',
                "El resultado del proceso {$proceso['codigo']} ({$partes['paciente']}) espera tu revisión.",
                'profesional/cita/detalle?id=' . (int)$partes['solicitud_id']);
        }

        \Core\EventBus::dispatch('ResultUploaded', ['proceso_id' => $procesoId, 'adjunto_id' => $adjuntoId]);

        return $this->ok("Resultado cargado: la orden clínica quedó ejecutada y ambas partes fueron notificadas.");
    }

    /**
     * La revisión del profesional EMISOR cierra el ciclo. Si hay que
     * anotar algo clínico, el camino es la adenda (04).
     */
    public function marcarRevisado(int $procesoId, int $usuarioId): array
    {
        $proceso = $this->porId($procesoId);
        if (!$proceso) {
            return $this->fallo('El proceso no existe.');
        }
        if (!in_array('revisado', self::TRANSICIONES[$proceso['estado']], true)) {
            return $this->fallo('Solo se revisa un resultado disponible.');
        }

        $partes = $this->partesDelProceso($procesoId);
        if (!$partes || (int)$partes['profesional_usuario_id'] !== $usuarioId) {
            return $this->fallo('Solo el profesional emisor de la orden revisa el resultado.');
        }

        $this->db->prepare(
            "UPDATE ordenes_laboratorio_proceso
             SET estado = 'revisado', resultado_revisado_por = :uid, revisado_en = NOW()
             WHERE id = :id"
        )->execute([':uid' => $usuarioId, ':id' => $procesoId]);

        \Core\EventBus::dispatch('ResultReviewed', ['proceso_id' => $procesoId]);

        return $this->ok("Resultado del proceso {$proceso['codigo']} revisado. Si necesitas anotar, usa una adenda clínica.");
    }

    /** Cancelación (solo programada) — sincroniza la orden clínica. */
    public function cancelar(int $procesoId, int $actorId, string $motivo): array
    {
        if (!(new AuthorizationService())->can($actorId, 'lab.resolve_incidents')) {
            return $this->fallo('No tienes permiso para resolver incidencias de laboratorio.');
        }
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 5) {
            return $this->fallo('La cancelación exige un motivo.');
        }

        $proceso = $this->porId($procesoId);
        if (!$proceso) {
            return $this->fallo('El proceso no existe.');
        }
        if (!in_array('cancelada', self::TRANSICIONES[$proceso['estado']], true)) {
            return $this->fallo("Un proceso {$proceso['estado']} ya no se cancela (la historia no se reescribe).");
        }

        $this->db->prepare(
            "UPDATE ordenes_laboratorio_proceso
             SET estado = 'cancelada', cancelado_motivo = :motivo WHERE id = :id"
        )->execute([':motivo' => mb_substr($motivo, 0, 255), ':id' => $procesoId]);

        (new OrdenMedicaService())->cambiarEstado((int)$proceso['orden_medica_id'], 'cancelada', $actorId, $motivo);

        \Core\EventBus::dispatch('LabProcessCancelled', ['proceso_id' => $procesoId]);

        return $this->ok("Proceso {$proceso['codigo']} cancelado (la orden clínica también).");
    }

    // ================================================================
    // Consultas
    // ================================================================

    public function porId(int $procesoId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM ordenes_laboratorio_proceso WHERE id = :id");
        $stmt->execute([':id' => $procesoId]);
        $p = $stmt->fetch(PDO::FETCH_ASSOC);
        return $p ?: null;
    }

    /** Tablero del coordinador: procesos con contexto (sin contenido clínico). */
    public function tablero(): array
    {
        return $this->db->query(
            "SELECT p.*, l.nombre AS laboratorio, l.tiempo_entrega_dias,
                    om.codigo AS orden_codigo, om.detalle AS orden_detalle,
                    s.codigo AS solicitud_codigo,
                    CONCAT(u_pac.nombre, ' ', u_pac.apellido) AS paciente,
                    CONCAT(u_pro.nombre, ' ', u_pro.apellido) AS profesional,
                    st.codigo AS toma_codigo
             FROM ordenes_laboratorio_proceso p
             INNER JOIN laboratorios l ON p.laboratorio_id = l.id
             INNER JOIN ordenes_medicas om ON p.orden_medica_id = om.id
             INNER JOIN evoluciones e ON om.evolucion_id = e.id
             INNER JOIN pacientes pac ON e.paciente_id = pac.id
             INNER JOIN usuarios u_pac ON pac.usuario_id = u_pac.id
             INNER JOIN atenciones a ON e.atencion_id = a.id
             INNER JOIN solicitudes s ON a.solicitud_id = s.id
             LEFT JOIN profesionales pro ON e.profesional_id = pro.id
             LEFT JOIN usuarios u_pro ON pro.usuario_id = u_pro.id
             LEFT JOIN solicitudes st ON p.solicitud_toma_id = st.id
             ORDER BY FIELD(p.estado, 'resultado_disponible','en_procesamiento','muestra_tomada','programada','revisado','cancelada'), p.id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Órdenes clínicas tipo laboratorio PENDIENTES sin proceso (radar). */
    public function ordenesSinProceso(): array
    {
        return $this->db->query(
            "SELECT om.id, om.codigo, om.detalle, om.fecha_emision,
                    CONCAT(u_pac.nombre, ' ', u_pac.apellido) AS paciente
             FROM ordenes_medicas om
             INNER JOIN evoluciones e ON om.evolucion_id = e.id
             INNER JOIN pacientes pac ON e.paciente_id = pac.id
             INNER JOIN usuarios u_pac ON pac.usuario_id = u_pac.id
             WHERE om.tipo = 'laboratorio' AND om.estado = 'pendiente'
               AND NOT EXISTS (SELECT 1 FROM ordenes_laboratorio_proceso p WHERE p.orden_medica_id = om.id)
             ORDER BY om.fecha_emision"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Proceso (si existe) de una orden médica. */
    public function porOrdenMedica(int $ordenMedicaId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT p.*, l.nombre AS laboratorio FROM ordenes_laboratorio_proceso p
             INNER JOIN laboratorios l ON p.laboratorio_id = l.id
             WHERE p.orden_medica_id = :id"
        );
        $stmt->execute([':id' => $ordenMedicaId]);
        $p = $stmt->fetch(PDO::FETCH_ASSOC);
        return $p ?: null;
    }

    // ================================================================

    private function ordenClinica(int $ordenMedicaId): ?array
    {
        $stmt = $this->db->prepare("SELECT id, codigo, tipo, estado FROM ordenes_medicas WHERE id = :id");
        $stmt->execute([':id' => $ordenMedicaId]);
        $o = $stmt->fetch(PDO::FETCH_ASSOC);
        return $o ?: null;
    }

    /** Paciente y profesional del proceso (para notificar/validar). */
    private function partesDelProceso(int $procesoId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT pac.usuario_id AS paciente_usuario_id,
                    CONCAT(u_pac.nombre, ' ', u_pac.apellido) AS paciente,
                    u_pro.id AS profesional_usuario_id,
                    s.id AS solicitud_id
             FROM ordenes_laboratorio_proceso p
             INNER JOIN ordenes_medicas om ON p.orden_medica_id = om.id
             INNER JOIN evoluciones e ON om.evolucion_id = e.id
             INNER JOIN pacientes pac ON e.paciente_id = pac.id
             INNER JOIN usuarios u_pac ON pac.usuario_id = u_pac.id
             INNER JOIN atenciones a ON e.atencion_id = a.id
             INNER JOIN solicitudes s ON a.solicitud_id = s.id
             INNER JOIN profesionales pro ON e.profesional_id = pro.id
             INNER JOIN usuarios u_pro ON pro.usuario_id = u_pro.id
             WHERE p.id = :id"
        );
        $stmt->execute([':id' => $procesoId]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    private function ok(string $mensaje, ?array $data = null): array
    {
        return ['success' => true, 'message' => $mensaje, 'data' => $data];
    }

    private function fallo(string $mensaje, ?string $code = null): array
    {
        return ['success' => false, 'message' => $mensaje, 'data' => null,
                'errors' => $code ? ['code' => $code] : null];
    }
}
