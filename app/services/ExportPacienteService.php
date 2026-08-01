<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — P-5: Export auditado del paciente (02 §8)
 * ============================================================
 * Dos vías, ambas auditadas con alcance:
 *
 *   · patients.export_own — el PACIENTE descarga sus propios
 *     datos (habeas data): identidad, perfil, direcciones,
 *     contactos, familiares, aseguramiento, resumen de servicios
 *     y consentimientos.
 *   · patients.export (crítico) — el ADMIN exporta el expediente
 *     administrativo de cualquier paciente.
 *
 * La HISTORIA CLÍNICA no viaja en este export: se incluye solo el
 * RESUMEN de conteos. El contenido clínico se consulta por las
 * pantallas clínicas, que registran acceso con motivo (C-2).
 */
class ExportPacienteService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Export de los datos PROPIOS (valida pertenencia + permiso). */
    public function exportarPropio(int $usuarioId): array
    {
        if (!(new AuthorizationService())->can($usuarioId, 'patients.export_own')) {
            return $this->fallo('Exportar tus datos exige el permiso patients.export_own.');
        }
        $pacienteId = (int)$this->db->query(
            "SELECT id FROM pacientes WHERE usuario_id = " . $usuarioId . " LIMIT 1")->fetchColumn();
        if ($pacienteId <= 0) {
            return $this->fallo('Tu cuenta no tiene un perfil de paciente.');
        }
        return $this->exportar($pacienteId, $usuarioId, 'propio');
    }

    /** Export administrativo de CUALQUIER paciente (crítico). */
    public function exportarComoAdmin(int $pacienteId, int $actorId): array
    {
        if (!(new AuthorizationService())->can($actorId, 'patients.export')) {
            return $this->fallo('Exportar datos de pacientes exige el permiso patients.export.');
        }
        return $this->exportar($pacienteId, $actorId, 'administrativo');
    }

    // ================================================================

    private function exportar(int $pacienteId, int $actorId, string $alcance): array
    {
        $q = function (string $sql, array $p = []) {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($p);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        };

        $identidad = $q(
            "SELECT p.uuid_publico, u.nombre, u.apellido, u.email, u.telefono,
                    u.documento_tipo, u.documento_numero,
                    p.fecha_nacimiento, p.genero, p.sexo_biologico, p.estado_civil,
                    p.nacionalidad, p.tipo_sangre, p.estado AS estado_administrativo,
                    u.fecha_creacion AS registrado_en
             FROM pacientes p INNER JOIN usuarios u ON u.id = p.usuario_id
             WHERE p.id = :id", [':id' => $pacienteId]
        );
        if (!$identidad) {
            return $this->fallo('El paciente no existe.');
        }

        $datos = [
            'formato'   => 'VitaHome export v1',
            'alcance'   => $alcance,
            'identidad' => $identidad[0],
            'direcciones' => $q(
                "SELECT etiqueta, direccion, indicaciones, principal, activo
                 FROM direcciones WHERE paciente_id = :id", [':id' => $pacienteId]),
            'contactos_emergencia' => $q(
                "SELECT nombre, telefono, parentesco, es_principal
                 FROM contactos_emergencia WHERE paciente_id = :id", [':id' => $pacienteId]),
            'familiares_autorizados' => $q(
                "SELECT nombre, documento, parentesco, autorizado_para, vigente_desde, vigente_hasta
                 FROM familiares_autorizados WHERE paciente_id = :id", [':id' => $pacienteId]),
            'aseguramiento' => $q(
                "SELECT a.nombre AS aseguradora, pa.tipo, pa.numero_afiliacion,
                        pa.vigente_desde, pa.vigente_hasta, pa.verificado
                 FROM paciente_aseguramiento pa INNER JOIN aseguradoras a ON a.id = pa.aseguradora_id
                 WHERE pa.paciente_id = :id", [':id' => $pacienteId]),
            'servicios' => $q(
                "SELECT s.codigo, s.fecha_solicitud, s.hora_inicio, e.nombre AS estado,
                        esp.nombre AS especialidad, m.nombre AS modalidad
                 FROM solicitudes s
                 INNER JOIN tabla_estados e ON e.id = s.estado_id
                 LEFT JOIN especialidades esp ON esp.id = s.especialidad_id
                 LEFT JOIN modalidades m ON m.id = s.modalidad_id
                 WHERE s.paciente_id = :id ORDER BY s.id", [':id' => $pacienteId]),
            'consentimientos_generales' => $q(
                "SELECT cg.tipo, cg.version, cg.canal, cg.aceptado_en
                 FROM consentimientos_generales cg
                 INNER JOIN pacientes p ON p.usuario_id = cg.usuario_id
                 WHERE p.id = :id", [':id' => $pacienteId]),
            'resumen_clinico' => [
                'nota' => 'La historia clínica no viaja en este export: se consulta en la plataforma con acceso registrado.',
                'evoluciones'    => (int)$this->db->query("SELECT COUNT(*) FROM evoluciones WHERE paciente_id = {$pacienteId}")->fetchColumn(),
                'prescripciones' => (int)$this->db->query(
                    "SELECT COUNT(*) FROM prescripciones pr
                     INNER JOIN evoluciones ev ON ev.id = pr.evolucion_id
                     WHERE ev.paciente_id = {$pacienteId}")->fetchColumn(),
                'consentimientos_clinicos' => (int)$this->db->query("SELECT COUNT(*) FROM consentimientos_clinicos WHERE paciente_id = {$pacienteId}")->fetchColumn(),
            ],
            'generado_en' => date('Y-m-d H:i:s'),
        ];

        (new Auditoria())->log($actorId, 'exportar_paciente', 'pacientes', $pacienteId,
            null, ['alcance' => $alcance, 'secciones' => array_keys($datos)],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        return ['success' => true, 'message' => 'Export generado.', 'data' => $datos];
    }

    private function fallo(string $m): array
    {
        return ['success' => false, 'message' => $m, 'data' => null];
    }
}
