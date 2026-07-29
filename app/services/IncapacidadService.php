<?php

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — Incapacidades con certificado PDF (C-4, 04 §4)
 * ============================================================
 * Reglas:
 *   - Se emite DENTRO del encuentro (evolución en borrador), solo
 *     el profesional de la atención, y exige el diagnóstico
 *     principal CIE-10 ya registrado (la incapacidad se sustenta
 *     en él).
 *   - El certificado emitido es INMUTABLE: un error se ANULA con
 *     motivo y se emite otro (04 §9.9) — nunca se edita ni borra.
 *   - Cada emisión notifica al paciente (DisabilityIssued) y
 *     genera el certificado descargable en PDF (PdfWriter).
 */
class IncapacidadService
{
    public const TIPOS = [
        'ambulatoria'  => 'Ambulatoria',
        'hospitalaria' => 'Hospitalaria',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Emite un certificado de incapacidad.
     */
    public function emitir(int $evolucionId, array $data, int $usuarioId): array
    {
        $tipo = (string)($data['tipo'] ?? 'ambulatoria');
        $fechaInicio = trim((string)($data['fecha_inicio'] ?? ''));
        $dias = (int)($data['dias'] ?? 0);

        if (!isset(self::TIPOS[$tipo])) {
            return $this->fallo('Tipo de incapacidad inválido.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio) || strtotime($fechaInicio) === false) {
            return $this->fallo('La fecha de inicio no es válida.');
        }
        if ($dias < 1 || $dias > 180) {
            return $this->fallo('Los días de incapacidad deben estar entre 1 y 180.');
        }

        // Encuentro activo del profesional + dx principal que la sustenta
        $stmt = $this->db->prepare(
            "SELECT e.id, e.estado, e.paciente_id, p.usuario_id AS prof_usuario_id,
                    (SELECT d.cie10_codigo FROM diagnosticos d
                     WHERE d.evolucion_id = e.id AND d.tipo = 'principal' LIMIT 1) AS dx_codigo
             FROM evoluciones e
             INNER JOIN profesionales p ON e.profesional_id = p.id
             WHERE e.id = :id"
        );
        $stmt->execute([':id' => $evolucionId]);
        $evolucion = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$evolucion) {
            return $this->fallo('La evolución no existe.');
        }
        if ((int)$evolucion['prof_usuario_id'] !== $usuarioId) {
            return $this->fallo('Solo el profesional de la atención puede emitir incapacidades.');
        }
        if ($evolucion['estado'] !== 'borrador') {
            return $this->fallo('La incapacidad se emite durante el encuentro (evolución en borrador).');
        }
        if (empty($evolucion['dx_codigo'])) {
            return $this->fallo('Registra primero el diagnóstico principal CIE-10: la incapacidad se sustenta en él.');
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "INSERT INTO incapacidades (evolucion_id, tipo, fecha_inicio, dias, motivo_cie10, emitida_por)
                 VALUES (:eid, :tipo, :inicio, :dias, :cie10, :uid)"
            );
            $stmt->execute([
                ':eid' => $evolucionId, ':tipo' => $tipo, ':inicio' => $fechaInicio,
                ':dias' => $dias, ':cie10' => $evolucion['dx_codigo'], ':uid' => $usuarioId,
            ]);
            $incapacidadId = (int)$this->db->lastInsertId();

            $codigo = 'INC-' . str_pad((string)$incapacidadId, 8, '0', STR_PAD_LEFT);
            $this->db->prepare("UPDATE incapacidades SET codigo = :c WHERE id = :id")
                ->execute([':c' => $codigo, ':id' => $incapacidadId]);

            (new Auditoria())->log($usuarioId, 'emitir_incapacidad', 'incapacidades', $incapacidadId, null,
                ['codigo' => $codigo, 'dias' => $dias, 'tipo' => $tipo, 'evolucion_id' => $evolucionId],
                $_SERVER['REMOTE_ADDR'] ?? null, null);

            $this->db->commit();
        } catch (\Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('IncapacidadService::emitir: ' . $e->getMessage());
            return $this->fallo('Error interno al emitir la incapacidad.');
        }

        // Notificación al paciente (04 §10 DisabilityIssued) — fuera de la TX
        try {
            $stmt = $this->db->prepare(
                "SELECT pac.usuario_id, a.solicitud_id
                 FROM evoluciones e
                 INNER JOIN pacientes pac ON e.paciente_id = pac.id
                 INNER JOIN atenciones a ON e.atencion_id = a.id
                 WHERE e.id = :eid"
            );
            $stmt->execute([':eid' => $evolucionId]);
            $ctx = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($ctx) {
                (new NotificationService())->notificar(
                    (int)$ctx['usuario_id'],
                    'incapacidad_lista',
                    'Tu certificado de incapacidad está listo',
                    "Incapacidad {$codigo} por {$dias} día(s) desde " . date('d/m/Y', strtotime($fechaInicio)) . '. Descárgala desde el detalle de tu solicitud.',
                    'paciente/solicitudes/detalle?id=' . (int)$ctx['solicitud_id']
                );
            }
            \Core\EventBus::dispatch('DisabilityIssued', ['incapacidad_id' => $incapacidadId, 'dias' => $dias]);
        } catch (\Throwable $e) {
            error_log('Notificación incapacidad: ' . $e->getMessage());
        }

        return $this->ok("Incapacidad {$codigo} emitida por {$dias} día(s).", ['incapacidad_id' => $incapacidadId, 'codigo' => $codigo]);
    }

    /**
     * Anula un certificado emitido (inmutabilidad: nunca editar).
     */
    public function anular(int $incapacidadId, string $motivo, int $usuarioId): array
    {
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 5) {
            return $this->fallo('La anulación exige un motivo.');
        }

        $stmt = $this->db->prepare(
            "SELECT i.*, p.usuario_id AS prof_usuario_id
             FROM incapacidades i
             INNER JOIN evoluciones e ON i.evolucion_id = e.id
             INNER JOIN profesionales p ON e.profesional_id = p.id
             WHERE i.id = :id"
        );
        $stmt->execute([':id' => $incapacidadId]);
        $inc = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$inc) {
            return $this->fallo('La incapacidad no existe.');
        }
        if ((int)$inc['prof_usuario_id'] !== $usuarioId) {
            return $this->fallo('Solo el profesional que emitió puede anular.');
        }
        if ($inc['estado'] !== 'emitida') {
            return $this->fallo('La incapacidad ya está anulada.');
        }

        $stmt = $this->db->prepare(
            "UPDATE incapacidades SET estado = 'anulada', anulada_por = :uid, anulada_motivo = :m, fecha_anulacion = NOW() WHERE id = :id"
        );
        $stmt->execute([':uid' => $usuarioId, ':m' => $motivo, ':id' => $incapacidadId]);

        (new Auditoria())->log($usuarioId, 'anular_incapacidad', 'incapacidades', $incapacidadId,
            ['estado' => 'emitida'], ['estado' => 'anulada', 'motivo' => $motivo],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        return $this->ok("Incapacidad {$inc['codigo']} anulada. Emite otra si corresponde.");
    }

    /**
     * Incapacidades de una evolución.
     */
    public function deEvolucion(int $evolucionId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM incapacidades WHERE evolucion_id = :eid ORDER BY id DESC");
        $stmt->execute([':eid' => $evolucionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Incapacidades de una solicitud (detalle del paciente).
     */
    public function deSolicitud(int $solicitudId): array
    {
        $stmt = $this->db->prepare(
            "SELECT i.id, i.codigo, i.tipo, i.fecha_inicio, i.dias, i.estado, i.fecha_emision
             FROM incapacidades i
             INNER JOIN evoluciones e ON i.evolucion_id = e.id
             INNER JOIN atenciones a ON e.atencion_id = a.id
             WHERE a.solicitud_id = :sid
             ORDER BY i.id DESC"
        );
        $stmt->execute([':sid' => $solicitudId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Datos completos para el certificado PDF, validando pertenencia
     * (paciente dueño, profesional emisor o rol interno).
     */
    public function datosCertificado(int $incapacidadId, int $usuarioId, int $rolId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT i.*, e.firmada_en, e.hash_integridad,
                    s.codigo AS solicitud_codigo, s.fecha_solicitud,
                    esp.nombre AS especialidad,
                    CONCAT(u_pac.nombre, ' ', u_pac.apellido) AS paciente,
                    CONCAT(u_pac.documento_tipo, ' ', u_pac.documento_numero) AS paciente_documento,
                    pac.usuario_id AS paciente_usuario_id, pac.fecha_nacimiento,
                    CONCAT(u_pro.nombre, ' ', u_pro.apellido) AS profesional,
                    prof.usuario_id AS profesional_usuario_id,
                    prof.registro_medico, prof.titulo_profesional,
                    (SELECT c.descripcion FROM catalogo_cie10 c WHERE c.codigo = i.motivo_cie10 LIMIT 1) AS dx_descripcion
             FROM incapacidades i
             INNER JOIN evoluciones e ON i.evolucion_id = e.id
             INNER JOIN atenciones a ON e.atencion_id = a.id
             INNER JOIN solicitudes s ON a.solicitud_id = s.id
             INNER JOIN pacientes pac ON e.paciente_id = pac.id
             INNER JOIN usuarios u_pac ON pac.usuario_id = u_pac.id
             INNER JOIN profesionales prof ON e.profesional_id = prof.id
             INNER JOIN usuarios u_pro ON prof.usuario_id = u_pro.id
             LEFT JOIN especialidades esp ON e.especialidad_id = esp.id
             WHERE i.id = :id"
        );
        $stmt->execute([':id' => $incapacidadId]);
        $datos = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$datos) {
            return null;
        }

        $esDueno = (int)$datos['paciente_usuario_id'] === $usuarioId;
        $esEmisor = (int)$datos['profesional_usuario_id'] === $usuarioId;
        $esInterno = in_array($rolId, [3, 4, 5, 6], true);
        if (!$esDueno && !$esEmisor && !$esInterno) {
            return null;
        }
        return $datos;
    }

    /**
     * Certificado de incapacidad en PDF (04 §4).
     */
    public function generarPdf(array $i): string
    {
        $pdf = new PdfWriter();
        $azul = [0.059, 0.298, 0.506];
        $gris = [0.45, 0.45, 0.45];

        $pdf->rectFill(0, 0, $pdf->pageWidth(), 96, $azul);
        $pdf->text(54, 44, 22, 'VitaHome', true, [1, 1, 1]);
        $pdf->text(54, 62, 10, 'Salud domiciliaria', false, [0.85, 0.9, 0.95]);
        $pdf->textRight(558, 48, 14, 'CERTIFICADO DE INCAPACIDAD', true, [1, 1, 1]);
        $pdf->textRight(558, 66, 10, $i['codigo'], false, [0.85, 0.9, 0.95]);

        $y = 128;
        if ($i['estado'] === 'anulada') {
            $pdf->rectFill(54, $y - 14, 504, 24, [0.99, 0.87, 0.87]);
            $pdf->text(62, $y + 2, 9.5, 'CERTIFICADO ANULADO: ' . ($i['anulada_motivo'] ?? ''), true, [0.7, 0.1, 0.1]);
            $y += 34;
        }

        $edad = '';
        if (!empty($i['fecha_nacimiento'])) {
            $edad = ' · ' . (new \DateTime($i['fecha_nacimiento']))->diff(new \DateTime())->y . ' años';
        }
        $inicio = strtotime((string)$i['fecha_inicio']);
        $fin = strtotime('+' . ((int)$i['dias'] - 1) . ' days', $inicio);

        $filas = [
            ['Fecha de emisión', date('d/m/Y H:i', strtotime($i['fecha_emision']))],
            ['Paciente', $i['paciente'] . '  ·  ' . $i['paciente_documento'] . $edad],
            ['Profesional', $i['profesional'] . ($i['titulo_profesional'] ? ' — ' . $i['titulo_profesional'] : '')],
            ['Registro médico', $i['registro_medico'] ?: 'En trámite'],
            ['Especialidad', $i['especialidad'] ?: '—'],
            ['Diagnóstico', $i['motivo_cie10'] . ($i['dx_descripcion'] ? ' — ' . $i['dx_descripcion'] : '')],
            ['Atención', $i['solicitud_codigo'] . ' del ' . date('d/m/Y', strtotime($i['fecha_solicitud']))],
        ];
        foreach ($filas as [$label, $valor]) {
            $pdf->text(54, $y, 10, $label, false, $gris);
            $pdf->text(190, $y, 10, (string)$valor, true);
            $y += 20;
        }

        // Concepto de la incapacidad
        $y += 14;
        $pdf->line(54, $y - 8, 558, $y - 8);
        $pdf->text(54, $y + 10, 13, 'Concepto', true, $azul);
        $y += 34;

        $pdf->rectFill(54, $y - 16, 504, 56, [0.93, 0.96, 0.99]);
        $pdf->text(66, $y, 11, 'Incapacidad ' . (self::TIPOS[$i['tipo']] ?? $i['tipo']) . ' por ' . (int)$i['dias'] . ' día(s)', true, $azul);
        $pdf->text(66, $y + 20, 10.5,
            'Desde el ' . date('d/m/Y', $inicio) . ' hasta el ' . date('d/m/Y', $fin) . ' (inclusive).', true);
        $y += 60;

        $y = $pdf->paragraph(54, $y, 504, 9.5,
            'Se certifica que el paciente requiere incapacidad laboral por el período indicado, '
            . 'con fundamento en el diagnóstico registrado en la historia clínica del encuentro.');

        // Sello y pie
        $y = max($y + 40, 560);
        $pdf->line(54, $y, 260, $y);
        $pdf->text(54, $y + 14, 9.5, $i['profesional'], true);
        $pdf->text(54, $y + 28, 8.5, 'Registro médico: ' . ($i['registro_medico'] ?: 'En trámite'), false, $gris);
        if (!empty($i['hash_integridad'])) {
            $pdf->text(54, $y + 42, 8, 'Sello de integridad HC: ' . substr($i['hash_integridad'], 0, 24) . '…', false, $gris);
        }

        $pdf->line(54, 720, 558, 720);
        $pieY = $pdf->paragraph(
            54, 736, 504, 8.5,
            'Documento generado electrónicamente por VitaHome a partir de la historia clínica del encuentro. '
            . 'Válido sin firma manuscrita conforme al sello de integridad. Verifique el código ' . $i['codigo'] . ' con VitaHome.'
        );
        $pdf->text(54, $pieY + 4, 8, 'Generado el ' . date('d/m/Y H:i'), false, $gris);

        return $pdf->output();
    }

    // ── internos ────────────────────────────────────────────

    private function ok(string $mensaje, ?array $data = null): array
    {
        return ['success' => true, 'message' => $mensaje, 'data' => $data, 'errors' => null];
    }

    private function fallo(string $mensaje): array
    {
        return ['success' => false, 'message' => $mensaje, 'data' => null, 'errors' => null];
    }
}
