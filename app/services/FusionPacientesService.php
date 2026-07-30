<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — P-4: Fusión de pacientes duplicados (dominio 02 §7)
 * ============================================================
 * Proceso de coordinación (patients.merge, crítico):
 *
 *   1. El coordinador elige el par y el sistema propone el
 *      SUPERVIVIENTE (el de mayor actividad).
 *   2. Reasignación EN BLOQUE y ATÓMICA: solicitudes (los pagos y
 *      encuestas viajan con ellas), calificaciones, beneficiarios,
 *      direcciones, contactos, aseguramiento, familiares,
 *      consentimientos clínicos y pedidos de farmacia.
 *   3. LA HISTORIA CLÍNICA JAMÁS SE MEZCLA (02 §7.6): evoluciones,
 *      antecedentes y accesos conservan su paciente de ORIGEN —
 *      además sus sellos de integridad incluyen el paciente_id y
 *      tocarlos los rompería (el verificador CO-2 lo detectaría).
 *   4. El absorbido pasa a Eliminado con fusionado_en_paciente_id —
 *      NUNCA se borra. Auditado con el detalle de lo reasignado.
 *      Emite PatientMerged.
 */
class FusionPacientesService
{
    /** Tablas administrativas que se reasignan (tabla => columna). */
    private const REASIGNABLES = [
        'solicitudes'             => 'paciente_id',
        'calificaciones'          => 'paciente_id',
        'beneficiarios'           => 'paciente_id',
        'direcciones'             => 'paciente_id',
        'contactos_emergencia'    => 'paciente_id',
        'paciente_aseguramiento'  => 'paciente_id',
        'familiares_autorizados'  => 'paciente_id',
        'consentimientos_clinicos' => 'paciente_id',
        'pedidos_farmacia'        => 'paciente_id',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Búsqueda de pacientes por documento o nombre (para elegir el par). */
    public function buscar(string $termino): array
    {
        $termino = trim($termino);
        if (mb_strlen($termino) < 3) {
            return [];
        }
        $stmt = $this->db->prepare(
            "SELECT p.id, p.estado, CONCAT(u.nombre, ' ', u.apellido) AS nombre,
                    CONCAT(u.documento_tipo, ' ', u.documento_numero) AS documento, u.email
             FROM pacientes p
             INNER JOIN usuarios u ON p.usuario_id = u.id
             WHERE u.documento_numero LIKE :t1 OR CONCAT(u.nombre, ' ', u.apellido) LIKE :t2 OR u.email LIKE :t3
             ORDER BY p.id LIMIT 10"
        );
        $like = '%' . $termino . '%';
        $stmt->execute([':t1' => $like, ':t2' => $like, ':t3' => $like]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Expediente resumido de un paciente (para la vista lado a lado). */
    public function expediente(int $pacienteId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT p.id, p.estado, p.fusionado_en_paciente_id, p.fecha_nacimiento,
                    CONCAT(u.nombre, ' ', u.apellido) AS nombre,
                    CONCAT(u.documento_tipo, ' ', u.documento_numero) AS documento,
                    u.email, u.telefono, u.fecha_creacion AS registrado_en
             FROM pacientes p
             INNER JOIN usuarios u ON p.usuario_id = u.id
             WHERE p.id = :id"
        );
        $stmt->execute([':id' => $pacienteId]);
        $exp = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$exp) {
            return null;
        }

        foreach (self::REASIGNABLES as $tabla => $col) {
            $exp['conteos'][$tabla] = (int)$this->db
                ->query("SELECT COUNT(*) FROM {$tabla} WHERE {$col} = " . (int)$pacienteId)->fetchColumn();
        }
        $exp['conteos']['evoluciones (clínico, no se mueve)'] = (int)$this->db
            ->query("SELECT COUNT(*) FROM evoluciones WHERE paciente_id = " . (int)$pacienteId)->fetchColumn();
        $exp['actividad'] = $exp['conteos']['solicitudes'] + $exp['conteos']['calificaciones'];
        return $exp;
    }

    /**
     * Vista previa del par: ambos expedientes + superviviente
     * propuesto (el de mayor actividad).
     */
    public function previa(int $idA, int $idB): array
    {
        if ($idA === $idB) {
            return $this->fallo('Elige dos pacientes distintos.');
        }
        $a = $this->expediente($idA);
        $b = $this->expediente($idB);
        if (!$a || !$b) {
            return $this->fallo('Alguno de los pacientes no existe.');
        }

        $propuesto = $a['actividad'] >= $b['actividad'] ? $idA : $idB;
        return $this->ok('Vista previa lista.', [
            'a' => $a, 'b' => $b, 'superviviente_propuesto' => $propuesto,
        ]);
    }

    /**
     * FUSIÓN: transacción atómica, auditada con el detalle, emite
     * PatientMerged. La historia clínica no se toca.
     */
    public function fusionar(int $supervivienteId, int $absorbidoId, int $actorId, string $motivo): array
    {
        if (!(new AuthorizationService())->can($actorId, 'patients.merge')) {
            return $this->fallo('Fusionar pacientes exige el permiso patients.merge.');
        }
        if ($supervivienteId === $absorbidoId) {
            return $this->fallo('El superviviente y el absorbido deben ser distintos.');
        }
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 10) {
            return $this->fallo('La fusión exige un motivo detallado (mínimo 10 caracteres).');
        }

        $superviviente = $this->expediente($supervivienteId);
        $absorbido = $this->expediente($absorbidoId);
        if (!$superviviente || !$absorbido) {
            return $this->fallo('Alguno de los pacientes no existe.');
        }
        if ($superviviente['estado'] === 'eliminado') {
            return $this->fallo('El superviviente no puede ser un paciente eliminado.');
        }
        if ($absorbido['estado'] === 'eliminado' || $absorbido['fusionado_en_paciente_id']) {
            return $this->fallo('El absorbido ya fue eliminado o fusionado antes.');
        }

        try {
            $this->db->beginTransaction();

            $reasignados = [];
            foreach (self::REASIGNABLES as $tabla => $col) {
                $stmt = $this->db->prepare("UPDATE {$tabla} SET {$col} = :superv WHERE {$col} = :abs");
                $stmt->execute([':superv' => $supervivienteId, ':abs' => $absorbidoId]);
                if ($stmt->rowCount() > 0) {
                    $reasignados[$tabla] = $stmt->rowCount();
                }
            }

            // El absorbido pasa a Eliminado con la traza de fusión — nunca se borra
            $this->db->prepare(
                "UPDATE pacientes
                 SET estado = 'eliminado',
                     estado_motivo = :motivo,
                     estado_cambiado_por = :actor, estado_cambiado_en = NOW(),
                     fusionado_en_paciente_id = :superv
                 WHERE id = :abs"
            )->execute([
                ':motivo' => mb_substr('Fusionado: ' . $motivo, 0, 255),
                ':actor' => $actorId, ':superv' => $supervivienteId, ':abs' => $absorbidoId,
            ]);

            $this->db->commit();
        } catch (\Exception $e) {
            $this->db->rollBack();
            error_log('FusionPacientesService::fusionar: ' . $e->getMessage());
            return $this->fallo('Error interno: la fusión se revirtió por completo (atómica).');
        }

        (new Auditoria())->log($actorId, 'fusionar_pacientes', 'pacientes', $absorbidoId,
            ['absorbido' => $absorbido['nombre'], 'documento' => $absorbido['documento']],
            ['superviviente_id' => $supervivienteId, 'superviviente' => $superviviente['nombre'],
             'motivo' => $motivo, 'reasignados' => $reasignados,
             'nota_clinica' => 'La historia clínica conserva su paciente de origen (02 §7.6)'],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        \Core\EventBus::dispatch('PatientMerged', [
            'superviviente_id' => $supervivienteId, 'absorbido_id' => $absorbidoId,
        ]);

        $total = array_sum($reasignados);
        return $this->ok(
            "Fusión completa: {$total} registro(s) reasignados a {$superviviente['nombre']}. " .
            "{$absorbido['nombre']} quedó eliminado con traza de fusión; su historia clínica conserva el origen.",
            ['reasignados' => $reasignados]
        );
    }

    // ================================================================

    private function ok(string $mensaje, ?array $data = null): array
    {
        return ['success' => true, 'message' => $mensaje, 'data' => $data];
    }

    private function fallo(string $mensaje): array
    {
        return ['success' => false, 'message' => $mensaje, 'data' => null];
    }
}
