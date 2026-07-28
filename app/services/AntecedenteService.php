<?php

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — Antecedentes longitudinales (C-3, 04 §6)
 * ============================================================
 * Los antecedentes son del PACIENTE, no de la consulta: la anamnesis
 * de cada encuentro los CONFIRMA o ACTUALIZA, nunca los re-digita.
 *
 * Reglas:
 *   - Todo antecedente nace dentro de un encuentro (evolución) y
 *     registra quién y dónde lo consignó.
 *   - Resolver/descartar no borra: cambia el estado dejando rastro
 *     del encuentro donde se resolvió.
 *   - Cada encuentro deja constancia de "antecedentes interrogados"
 *     (sin_cambios/actualizados) — exigida para firmar la evolución.
 *   - Cortesía hacia el dominio 02: el resumen de antecedentes
 *     alérgicos activos se refleja en pacientes.alergias.
 */
class AntecedenteService
{
    public const TIPOS = [
        'patologico'       => 'Patológico',
        'quirurgico'       => 'Quirúrgico',
        'alergico'         => 'Alérgico',
        'farmacologico'    => 'Farmacológico',
        'familiar'         => 'Familiar',
        'traumatico'       => 'Traumático',
        'gineco_obstetrico'=> 'Gineco-obstétrico',
        'habito'           => 'Hábito',
        'personal'         => 'Personal',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Expediente longitudinal del paciente (activos primero).
     */
    public function delPaciente(int $pacienteId, ?int $beneficiarioId = null): array
    {
        $sql = "SELECT a.*, CONCAT(u.nombre, ' ', u.apellido) AS registrado_por_nombre
                FROM antecedentes a
                INNER JOIN usuarios u ON a.registrado_por = u.id
                WHERE a.paciente_id = :pid AND " .
                ($beneficiarioId ? "a.beneficiario_id = :bid" : "a.beneficiario_id IS NULL") .
               " ORDER BY FIELD(a.estado, 'activo', 'resuelto', 'descartado'), a.tipo, a.id DESC";
        $stmt = $this->db->prepare($sql);
        $params = [':pid' => $pacienteId];
        if ($beneficiarioId) {
            $params[':bid'] = $beneficiarioId;
        }
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Registra un antecedente dentro del encuentro (evolución en borrador).
     */
    public function crear(int $evolucionId, string $tipo, string $descripcion, int $usuarioId): array
    {
        $descripcion = trim($descripcion);
        if (!isset(self::TIPOS[$tipo])) {
            return $this->fallo('Tipo de antecedente inválido.');
        }
        if (mb_strlen($descripcion) < 3) {
            return $this->fallo('Describe el antecedente (mínimo 3 caracteres).');
        }

        $evolucion = $this->evolucion($evolucionId);
        if (!$evolucion) {
            return $this->fallo('La evolución no existe.');
        }
        if ($evolucion['estado'] !== 'borrador') {
            return $this->fallo('Los antecedentes se registran durante el encuentro (evolución en borrador). Sobre una historia firmada usa adendas.');
        }

        $stmt = $this->db->prepare(
            "INSERT INTO antecedentes (paciente_id, beneficiario_id, tipo, descripcion, registrado_por, registrado_en_evolucion_id)
             VALUES (:pid, :bid, :tipo, :desc, :uid, :eid)"
        );
        $stmt->execute([
            ':pid' => (int)$evolucion['paciente_id'],
            ':bid' => $evolucion['beneficiario_id'] !== null ? (int)$evolucion['beneficiario_id'] : null,
            ':tipo' => $tipo, ':desc' => $descripcion,
            ':uid' => $usuarioId, ':eid' => $evolucionId,
        ]);
        $antecedenteId = (int)$this->db->lastInsertId();

        (new Auditoria())->log($usuarioId, 'crear_antecedente', 'antecedentes', $antecedenteId, null,
            ['tipo' => $tipo, 'evolucion_id' => $evolucionId], $_SERVER['REMOTE_ADDR'] ?? null, null);

        // El registro cuenta como actualización del interrogatorio
        $this->registrarRevision($evolucionId, 'actualizados', $usuarioId);

        // Cortesía 02: sincronizar el resumen de alergias del paciente
        if ($tipo === 'alergico') {
            $this->sincronizarAlergias((int)$evolucion['paciente_id']);
        }

        \Core\EventBus::dispatch('AntecedenteRegistrado', ['antecedente_id' => $antecedenteId, 'tipo' => $tipo]);

        return $this->ok('Antecedente registrado en el expediente.', ['antecedente_id' => $antecedenteId]);
    }

    /**
     * Cambia el estado (resolver/descartar/reactivar) dejando rastro.
     */
    public function cambiarEstado(int $antecedenteId, string $estado, int $evolucionId, int $usuarioId): array
    {
        if (!in_array($estado, ['activo', 'resuelto', 'descartado'], true)) {
            return $this->fallo('Estado inválido.');
        }

        $evolucion = $this->evolucion($evolucionId);
        if (!$evolucion || $evolucion['estado'] !== 'borrador') {
            return $this->fallo('Los antecedentes se actualizan durante un encuentro activo.');
        }

        $stmt = $this->db->prepare("SELECT * FROM antecedentes WHERE id = :id");
        $stmt->execute([':id' => $antecedenteId]);
        $antecedente = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$antecedente || (int)$antecedente['paciente_id'] !== (int)$evolucion['paciente_id']) {
            return $this->fallo('El antecedente no pertenece a este expediente.');
        }

        $stmt = $this->db->prepare(
            "UPDATE antecedentes SET estado = :e, resuelto_por = :uid, resuelto_en_evolucion_id = :eid WHERE id = :id"
        );
        $stmt->execute([':e' => $estado, ':uid' => $usuarioId, ':eid' => $evolucionId, ':id' => $antecedenteId]);

        (new Auditoria())->log($usuarioId, 'estado_antecedente', 'antecedentes', $antecedenteId,
            ['estado' => $antecedente['estado']], ['estado' => $estado, 'evolucion_id' => $evolucionId],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        $this->registrarRevision($evolucionId, 'actualizados', $usuarioId);

        if ($antecedente['tipo'] === 'alergico') {
            $this->sincronizarAlergias((int)$antecedente['paciente_id']);
        }

        return $this->ok('Antecedente actualizado.');
    }

    /**
     * Constancia de "antecedentes interrogados" del encuentro.
     * Idempotente: 'actualizados' pisa a 'sin_cambios', nunca al revés.
     */
    public function registrarRevision(int $evolucionId, string $resultado, int $usuarioId): array
    {
        if (!in_array($resultado, ['sin_cambios', 'actualizados'], true)) {
            return $this->fallo('Resultado de revisión inválido.');
        }

        $stmt = $this->db->prepare(
            "INSERT INTO evolucion_antecedentes_revision (evolucion_id, resultado, revisado_por)
             VALUES (:eid, :res, :uid)
             ON DUPLICATE KEY UPDATE
                resultado = IF(VALUES(resultado) = 'actualizados', 'actualizados', resultado),
                revisado_por = VALUES(revisado_por), fecha = NOW()"
        );
        $stmt->execute([':eid' => $evolucionId, ':res' => $resultado, ':uid' => $usuarioId]);

        return $this->ok('Revisión de antecedentes registrada.');
    }

    /**
     * ¿El encuentro dejó constancia de revisión? (compuerta de firma C-3)
     */
    public function revisionDe(int $evolucionId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM evolucion_antecedentes_revision WHERE evolucion_id = :eid");
        $stmt->execute([':eid' => $evolucionId]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    // ── internos ────────────────────────────────────────────

    /**
     * Cortesía hacia Patient (04 §6): pacientes.alergias refleja los
     * antecedentes alérgicos ACTIVOS del titular. La verdad clínica
     * vive en `antecedentes`.
     */
    private function sincronizarAlergias(int $pacienteId): void
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT descripcion FROM antecedentes
                 WHERE paciente_id = :pid AND beneficiario_id IS NULL
                   AND tipo = 'alergico' AND estado = 'activo'
                 ORDER BY id"
            );
            $stmt->execute([':pid' => $pacienteId]);
            $alergias = $stmt->fetchAll(PDO::FETCH_COLUMN);

            $stmt = $this->db->prepare("UPDATE pacientes SET alergias = :a WHERE id = :pid");
            $stmt->execute([':a' => $alergias ? implode('; ', $alergias) : null, ':pid' => $pacienteId]);
        } catch (\Throwable $e) {
            error_log('sincronizarAlergias: ' . $e->getMessage());
        }
    }

    private function evolucion(int $evolucionId): ?array
    {
        $stmt = $this->db->prepare("SELECT id, paciente_id, beneficiario_id, estado FROM evoluciones WHERE id = :id");
        $stmt->execute([':id' => $evolucionId]);
        $e = $stmt->fetch(PDO::FETCH_ASSOC);
        return $e ?: null;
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
