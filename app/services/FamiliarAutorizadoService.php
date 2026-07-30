<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — P-4: Familiares autorizados (dominio 02 §3)
 * ============================================================
 * Persona autorizada a recibir información administrativa,
 * gestionar citas o acompañar servicios — DISTINTA del
 * beneficiario (que recibe servicios; un registro puede ser
 * ambas cosas). Autorizaciones revocables y temporales:
 * revocar cierra la vigencia, nunca borra (historial).
 */
class FamiliarAutorizadoService
{
    public const AUTORIZACIONES = [
        'recibir_informacion' => 'Recibir información administrativa',
        'gestionar_citas'     => 'Gestionar citas en su nombre',
        'acompanar'           => 'Acompañar los servicios',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Familiares del paciente (vigentes primero, luego historial). */
    public function listar(int $pacienteId, bool $soloVigentes = false): array
    {
        $filtro = $soloVigentes ? 'AND (vigente_hasta IS NULL OR vigente_hasta >= CURDATE())' : '';
        $stmt = $this->db->prepare(
            "SELECT *, (vigente_hasta IS NULL OR vigente_hasta >= CURDATE()) AS vigente
             FROM familiares_autorizados
             WHERE paciente_id = :pid {$filtro}
             ORDER BY (vigente_hasta IS NULL OR vigente_hasta >= CURDATE()) DESC, id DESC"
        );
        $stmt->execute([':pid' => $pacienteId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Autoriza a un familiar (el paciente titular, desde su perfil).
     */
    public function autorizar(int $pacienteId, array $datos, int $actorUsuarioId): array
    {
        $nombre = trim((string)($datos['nombre'] ?? ''));
        $documento = trim((string)($datos['documento'] ?? ''));
        $telefono = trim((string)($datos['telefono'] ?? ''));
        $parentesco = trim((string)($datos['parentesco'] ?? ''));
        $autorizaciones = (array)($datos['autorizado_para'] ?? []);
        $hasta = trim((string)($datos['vigente_hasta'] ?? ''));

        if (mb_strlen($nombre) < 3 || mb_strlen($documento) < 5 || mb_strlen($telefono) < 7) {
            return $this->fallo('Nombre, documento y teléfono del familiar son obligatorios.');
        }
        $autorizaciones = array_values(array_intersect($autorizaciones, array_keys(self::AUTORIZACIONES)));
        if (empty($autorizaciones)) {
            return $this->fallo('Selecciona al menos una autorización (información, citas o acompañar).');
        }
        $hasta = preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta) ? $hasta : null;
        if ($hasta !== null && $hasta < date('Y-m-d')) {
            return $this->fallo('La vigencia no puede terminar en el pasado.');
        }

        // Sin duplicado vigente del mismo documento
        $stmt = $this->db->prepare(
            "SELECT id FROM familiares_autorizados
             WHERE paciente_id = :pid AND documento = :doc
               AND (vigente_hasta IS NULL OR vigente_hasta >= CURDATE())"
        );
        $stmt->execute([':pid' => $pacienteId, ':doc' => $documento]);
        if ($stmt->fetch()) {
            return $this->fallo('Esa persona ya tiene una autorización vigente. Revócala primero si quieres cambiarla.');
        }

        $this->db->prepare(
            "INSERT INTO familiares_autorizados
                (paciente_id, nombre, documento, parentesco, telefono, autorizado_para, vigente_desde, vigente_hasta)
             VALUES (:pid, :nombre, :doc, :parentesco, :tel, :autorizado, CURDATE(), :hasta)"
        )->execute([
            ':pid' => $pacienteId, ':nombre' => mb_substr($nombre, 0, 120), ':doc' => mb_substr($documento, 0, 30),
            ':parentesco' => $parentesco !== '' ? mb_substr($parentesco, 0, 50) : null,
            ':tel' => mb_substr($telefono, 0, 20), ':autorizado' => implode(',', $autorizaciones), ':hasta' => $hasta,
        ]);
        $familiarId = (int)$this->db->lastInsertId();

        (new Auditoria())->log($actorUsuarioId, 'autorizar_familiar', 'familiares_autorizados', $familiarId,
            null, ['nombre' => $nombre, 'autorizado_para' => $autorizaciones],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        return $this->ok("{$nombre} autorizado" . ($hasta ? " hasta {$hasta}" : '') . '.', ['familiar_id' => $familiarId]);
    }

    /** Revoca (cierra vigencia — historial, no borrado). */
    public function revocar(int $pacienteId, int $familiarId, int $actorUsuarioId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM familiares_autorizados WHERE id = :id AND paciente_id = :pid"
        );
        $stmt->execute([':id' => $familiarId, ':pid' => $pacienteId]);
        $familiar = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$familiar) {
            return $this->fallo('La autorización no existe o no es tuya.');
        }
        if ($familiar['vigente_hasta'] !== null && $familiar['vigente_hasta'] < date('Y-m-d')) {
            return $this->fallo('Esa autorización ya no está vigente.');
        }

        $this->db->prepare(
            "UPDATE familiares_autorizados SET vigente_hasta = DATE_SUB(CURDATE(), INTERVAL 1 DAY) WHERE id = :id"
        )->execute([':id' => $familiarId]);

        (new Auditoria())->log($actorUsuarioId, 'revocar_familiar', 'familiares_autorizados', $familiarId,
            ['vigente' => true], ['vigente' => false, 'nombre' => $familiar['nombre']],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        return $this->ok("Autorización de {$familiar['nombre']} revocada (queda en el historial).");
    }

    // ================================================================

    private function ok(string $mensaje, ?array $data = null): array
    {
        return ['success' => true, 'message' => $mensaje, 'data' => $data];
    }

    private function fallo(string $mensaje): array
    {
        return ['success' => false, 'message' => $mensaje];
    }
}
