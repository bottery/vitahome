<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — OP-1/OP-2: Centro de incidentes (09 §3)
 * ============================================================
 * El incidente es la unidad de trabajo del centro operativo:
 *
 *   abierto → en_gestion → (escalado) → resuelto → cerrado
 *
 * Reglas:
 *   · Bitácora cronológica INMUTABLE (quién, cuándo, qué).
 *   · Escalar exige motivo y notifica a administradores.
 *   · Resolver exige resolución; CERRAR exige evidencia (≥10).
 *   · Automáticos (§3.3): SlaBreached y ComplianceAlertCreated
 *     abren incidente sin intervención — con DEDUPE: un solo
 *     incidente vivo por (tipo, entidad).
 *   · Permisos validados EN el servicio (patrón de la casa).
 */
class IncidenteService
{
    private const TRANSICIONES = [
        'abierto'    => ['en_gestion', 'escalado', 'resuelto'],
        'en_gestion' => ['escalado', 'resuelto'],
        'escalado'   => ['en_gestion', 'resuelto'],
        'resuelto'   => ['cerrado', 'en_gestion'],
        'cerrado'    => [],
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Incidentes con filtro por estado (para el centro operativo). */
    public function listar(?string $estado = null): array
    {
        $where = $estado !== null && $estado !== ''
            ? "WHERE i.estado = " . $this->db->quote($estado) : '';
        return $this->db->query(
            "SELECT i.*, CONCAT(u.nombre, ' ', u.apellido) AS responsable,
                    CONCAT(uc.nombre, ' ', uc.apellido) AS creador
             FROM incidentes i
             LEFT JOIN usuarios u ON u.id = i.responsable_id
             LEFT JOIN usuarios uc ON uc.id = i.creado_por
             {$where}
             ORDER BY (i.estado IN ('abierto','escalado')) DESC,
                      FIELD(i.prioridad, 'critica','alta','media','baja'),
                      i.fecha_creacion DESC
             LIMIT 100"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function bitacora(int $incidenteId): array
    {
        $stmt = $this->db->prepare(
            "SELECT b.*, CONCAT(u.nombre, ' ', u.apellido) AS actor
             FROM incidente_bitacora b LEFT JOIN usuarios u ON u.id = b.actor_id
             WHERE b.incidente_id = :id ORDER BY b.fecha, b.id"
        );
        $stmt->execute([':id' => $incidenteId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Apertura MANUAL (permiso incidents.create validado aquí). */
    public function crear(array $datos, int $actorId): array
    {
        if (!(new AuthorizationService())->can($actorId, 'incidents.create')) {
            return $this->fallo('Abrir incidentes exige el permiso incidents.create.');
        }
        $descripcion = trim((string)($datos['descripcion'] ?? ''));
        if (mb_strlen($descripcion) < 10) {
            return $this->fallo('Describe el incidente (mínimo 10 caracteres).');
        }
        $tipo = (string)($datos['tipo'] ?? 'otro');
        $prioridad = in_array($datos['prioridad'] ?? '', ['baja', 'media', 'alta', 'critica'], true)
            ? $datos['prioridad'] : 'media';

        $id = $this->insertar($tipo, 'manual', $descripcion, $prioridad,
            $datos['entidad_tipo'] ?? null,
            isset($datos['entidad_id']) && (int)$datos['entidad_id'] > 0 ? (int)$datos['entidad_id'] : null,
            $actorId);

        return $this->ok('Incidente abierto.', ['incidente_id' => $id]);
    }

    /**
     * Apertura AUTOMÁTICA (§3.3) con dedupe: si ya hay un incidente
     * VIVO del mismo tipo y entidad, solo se anota en su bitácora.
     */
    public function abrirAutomatico(
        string $tipo,
        string $descripcion,
        string $prioridad = 'alta',
        ?string $entidadTipo = null,
        ?int $entidadId = null
    ): ?int {
        try {
            $stmt = $this->db->prepare(
                "SELECT id FROM incidentes
                 WHERE tipo = :tipo AND estado NOT IN ('resuelto', 'cerrado')
                   AND ((:et IS NULL AND entidad_tipo IS NULL) OR entidad_tipo = :et2)
                   AND ((:ei IS NULL AND entidad_id IS NULL) OR entidad_id = :ei2)
                 LIMIT 1"
            );
            $stmt->execute([':tipo' => $tipo, ':et' => $entidadTipo, ':et2' => $entidadTipo,
                            ':ei' => $entidadId, ':ei2' => $entidadId]);
            $vivo = (int)$stmt->fetchColumn();
            if ($vivo > 0) {
                $this->anotar($vivo, null, 'Detonante repetido: ' . mb_substr($descripcion, 0, 400));
                return $vivo;
            }

            return $this->insertar($tipo, 'automatico', $descripcion, $prioridad, $entidadTipo, $entidadId, null);
        } catch (\Throwable $e) {
            error_log('IncidenteService::abrirAutomatico: ' . $e->getMessage());
            return null;
        }
    }

    /** Tomar la gestión (responsable = actor). */
    public function tomar(int $incidenteId, int $actorId): array
    {
        return $this->transicion($incidenteId, $actorId, 'en_gestion', 'incidents.manage',
            'Tomó la gestión del incidente',
            fn() => $this->db->prepare("UPDATE incidentes SET responsable_id = :a WHERE id = :id")
                ->execute([':a' => $actorId, ':id' => $incidenteId]));
    }

    /** Escalar (motivo obligatorio; notifica a administradores). */
    public function escalar(int $incidenteId, int $actorId, string $motivo): array
    {
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 10) {
            return $this->fallo('Escalar exige un motivo detallado (mínimo 10 caracteres).');
        }
        $r = $this->transicion($incidenteId, $actorId, 'escalado', 'incidents.escalate',
            'Escaló: ' . $motivo);
        if ($r['success']) {
            $codigo = $this->codigoDe($incidenteId);
            (new NotificationService())->notificarRol(4, 'incidente_escalado',
                "Incidente {$codigo} escalado",
                mb_substr($motivo, 0, 200), 'coordinador/incidentes');
            \Core\EventBus::dispatch('IncidentEscalated', ['incidente_id' => $incidenteId]);
        }
        return $r;
    }

    /** Resolver (resolución obligatoria). */
    public function resolver(int $incidenteId, int $actorId, string $resolucion): array
    {
        $resolucion = trim($resolucion);
        if (mb_strlen($resolucion) < 10) {
            return $this->fallo('Describe la resolución (mínimo 10 caracteres).');
        }
        $r = $this->transicion($incidenteId, $actorId, 'resuelto', 'incidents.resolve',
            'Resolvió: ' . $resolucion,
            fn() => $this->db->prepare(
                "UPDATE incidentes SET resolucion = :res, resuelto_en = NOW() WHERE id = :id"
            )->execute([':res' => mb_substr($resolucion, 0, 500), ':id' => $incidenteId]));
        if ($r['success']) {
            \Core\EventBus::dispatch('IncidentResolved', ['incidente_id' => $incidenteId]);
        }
        return $r;
    }

    /** Cerrar (evidencia OBLIGATORIA — 09 §3.2). */
    public function cerrar(int $incidenteId, int $actorId, string $evidencia): array
    {
        $evidencia = trim($evidencia);
        if (mb_strlen($evidencia) < 10) {
            return $this->fallo('El cierre exige evidencia de lo actuado (mínimo 10 caracteres).');
        }
        $r = $this->transicion($incidenteId, $actorId, 'cerrado', 'incidents.resolve',
            'Cerró con evidencia: ' . $evidencia,
            fn() => $this->db->prepare(
                "UPDATE incidentes SET evidencia_cierre = :ev, cerrado_en = NOW() WHERE id = :id"
            )->execute([':ev' => mb_substr($evidencia, 0, 500), ':id' => $incidenteId]));
        if ($r['success']) {
            \Core\EventBus::dispatch('IncidentClosed', ['incidente_id' => $incidenteId]);
        }
        return $r;
    }

    // ================================================================

    private function insertar(
        string $tipo, string $origen, string $descripcion, string $prioridad,
        ?string $entidadTipo, ?int $entidadId, ?int $creadoPor
    ): int {
        $this->db->prepare(
            "INSERT INTO incidentes (codigo, tipo, origen, entidad_tipo, entidad_id, descripcion, prioridad, creado_por)
             VALUES ('PEND', :tipo, :origen, :et, :ei, :desc, :prio, :actor)"
        )->execute([
            ':tipo' => $tipo, ':origen' => $origen, ':et' => $entidadTipo, ':ei' => $entidadId,
            ':desc' => mb_substr($descripcion, 0, 500), ':prio' => $prioridad, ':actor' => $creadoPor,
        ]);
        $id = (int)$this->db->lastInsertId();
        $codigo = 'OPS-' . str_pad((string)$id, 8, '0', STR_PAD_LEFT);
        $this->db->prepare("UPDATE incidentes SET codigo = :c WHERE id = :id")
            ->execute([':c' => $codigo, ':id' => $id]);

        $this->anotar($id, $creadoPor, ($origen === 'automatico' ? 'Abierto por el SISTEMA: ' : 'Abierto: ')
            . mb_substr($descripcion, 0, 400));

        if (in_array($prioridad, ['alta', 'critica'], true)) {
            (new NotificationService())->notificarRol(3, 'incidente_abierto',
                "Incidente {$codigo} ({$prioridad})",
                mb_substr($descripcion, 0, 200), 'coordinador/incidentes');
        }
        (new Auditoria())->log($creadoPor, 'crear_incidente', 'incidentes', $id,
            null, ['codigo' => $codigo, 'tipo' => $tipo, 'origen' => $origen, 'prioridad' => $prioridad],
            $_SERVER['REMOTE_ADDR'] ?? null, null);
        \Core\EventBus::dispatch('IncidentCreated', ['incidente_id' => $id, 'tipo' => $tipo, 'origen' => $origen]);

        return $id;
    }

    private function transicion(
        int $incidenteId, int $actorId, string $destino, string $permiso,
        string $entrada, ?callable $extra = null
    ): array {
        if (!(new AuthorizationService())->can($actorId, $permiso)) {
            return $this->fallo("Esta acción exige el permiso {$permiso}.");
        }
        $stmt = $this->db->prepare("SELECT estado FROM incidentes WHERE id = :id");
        $stmt->execute([':id' => $incidenteId]);
        $actual = $stmt->fetchColumn();
        if ($actual === false) {
            return $this->fallo('El incidente no existe.');
        }
        if (!in_array($destino, self::TRANSICIONES[$actual] ?? [], true)) {
            return $this->fallo("Un incidente '{$actual}' no puede pasar a '{$destino}'.");
        }

        $this->db->prepare("UPDATE incidentes SET estado = :e WHERE id = :id")
            ->execute([':e' => $destino, ':id' => $incidenteId]);
        if ($extra !== null) {
            $extra();
        }
        $this->anotar($incidenteId, $actorId, $entrada);

        return $this->ok("Incidente en estado '{$destino}'.");
    }

    private function anotar(int $incidenteId, ?int $actorId, string $entrada): void
    {
        $this->db->prepare(
            "INSERT INTO incidente_bitacora (incidente_id, actor_id, entrada) VALUES (:id, :actor, :entrada)"
        )->execute([':id' => $incidenteId, ':actor' => $actorId, ':entrada' => mb_substr($entrada, 0, 500)]);
    }

    private function codigoDe(int $incidenteId): string
    {
        $stmt = $this->db->prepare("SELECT codigo FROM incidentes WHERE id = :id");
        $stmt->execute([':id' => $incidenteId]);
        return (string)$stmt->fetchColumn();
    }

    private function ok(string $m, ?array $data = null): array
    {
        return ['success' => true, 'message' => $m, 'data' => $data];
    }

    private function fallo(string $m): array
    {
        return ['success' => false, 'message' => $m, 'data' => null];
    }
}
