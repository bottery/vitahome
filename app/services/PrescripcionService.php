<?php

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — Prescripciones estructuradas + fórmula PDF (C-3, 04 §4)
 * ============================================================
 * Reglas:
 *   - Se formula DENTRO del encuentro (evolución en borrador) y solo
 *     el profesional de la atención (permiso prescriptions.create).
 *   - La prescripción emitida es INMUTABLE: un error se ANULA con
 *     motivo y se emite una nueva (04 §9.9) — nunca se edita.
 *   - Cada emisión notifica al paciente ("tu fórmula está lista") y
 *     genera la fórmula médica descargable en PDF (PdfWriter propio).
 *   - Medicamento en texto libre en C-3; el catálogo entra gradual
 *     sin bloquear (medicamento_catalogo_id nullable).
 */
class PrescripcionService
{
    public const VIAS = [
        'oral' => 'Oral', 'intravenosa' => 'Intravenosa (IV)', 'intramuscular' => 'Intramuscular (IM)',
        'subcutanea' => 'Subcutánea (SC)', 'topica' => 'Tópica', 'inhalada' => 'Inhalada',
        'oftalmica' => 'Oftálmica', 'otica' => 'Ótica', 'rectal' => 'Rectal',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Emite una prescripción con sus ítems (todo o nada).
     * $items: [['medicamento_nombre','concentracion','forma_farmaceutica',
     *           'dosis','via','frecuencia','duracion','indicaciones'], …]
     */
    public function emitir(int $evolucionId, array $items, int $usuarioId): array
    {
        // Validación de ítems antes de tocar la BD
        $limpios = [];
        foreach ($items as $i => $item) {
            $med = trim((string)($item['medicamento_nombre'] ?? ''));
            $dosis = trim((string)($item['dosis'] ?? ''));
            $frecuencia = trim((string)($item['frecuencia'] ?? ''));
            $via = (string)($item['via'] ?? 'oral');
            if ($med === '' && $dosis === '' && $frecuencia === '') {
                continue; // fila vacía del formulario
            }
            if ($med === '' || $dosis === '' || $frecuencia === '') {
                return $this->fallo('Cada medicamento exige nombre, dosis y frecuencia (revisa la fila ' . ($i + 1) . ').');
            }
            if (!isset(self::VIAS[$via])) {
                return $this->fallo('Vía de administración inválida en la fila ' . ($i + 1) . '.');
            }
            $limpios[] = [
                'medicamento_nombre' => mb_substr($med, 0, 200),
                'concentracion'      => mb_substr(trim((string)($item['concentracion'] ?? '')), 0, 80) ?: null,
                'forma_farmaceutica' => mb_substr(trim((string)($item['forma_farmaceutica'] ?? '')), 0, 80) ?: null,
                'dosis'              => mb_substr($dosis, 0, 120),
                'via'                => $via,
                'frecuencia'         => mb_substr($frecuencia, 0, 120),
                'duracion'           => mb_substr(trim((string)($item['duracion'] ?? '')), 0, 120) ?: null,
                'indicaciones'       => mb_substr(trim((string)($item['indicaciones'] ?? '')), 0, 500) ?: null,
            ];
        }
        if (empty($limpios)) {
            return $this->fallo('Agrega al menos un medicamento a la fórmula.');
        }

        // El encuentro debe estar activo y ser del profesional
        $stmt = $this->db->prepare(
            "SELECT e.id, e.estado, e.paciente_id, e.profesional_id, p.usuario_id AS prof_usuario_id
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
            return $this->fallo('Solo el profesional de la atención puede formular.');
        }
        if ($evolucion['estado'] !== 'borrador') {
            return $this->fallo('La formulación se hace durante el encuentro. Sobre una historia firmada emite una nueva atención o adenda.');
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "INSERT INTO prescripciones (codigo, evolucion_id, emitida_por) VALUES ('PENDIENTE', :eid, :uid)"
            );
            $stmt->execute([':eid' => $evolucionId, ':uid' => $usuarioId]);
            $prescripcionId = (int)$this->db->lastInsertId();

            $codigo = 'RX-' . str_pad((string)$prescripcionId, 8, '0', STR_PAD_LEFT);
            $this->db->prepare("UPDATE prescripciones SET codigo = :c WHERE id = :id")
                ->execute([':c' => $codigo, ':id' => $prescripcionId]);

            $stmtItem = $this->db->prepare(
                "INSERT INTO prescripcion_items
                    (prescripcion_id, medicamento_nombre, concentracion, forma_farmaceutica, dosis, via, frecuencia, duracion, indicaciones)
                 VALUES (:pid, :med, :conc, :forma, :dosis, :via, :frec, :dur, :ind)"
            );
            foreach ($limpios as $item) {
                $stmtItem->execute([
                    ':pid' => $prescripcionId, ':med' => $item['medicamento_nombre'],
                    ':conc' => $item['concentracion'], ':forma' => $item['forma_farmaceutica'],
                    ':dosis' => $item['dosis'], ':via' => $item['via'], ':frec' => $item['frecuencia'],
                    ':dur' => $item['duracion'], ':ind' => $item['indicaciones'],
                ]);
            }

            (new Auditoria())->log($usuarioId, 'emitir_prescripcion', 'prescripciones', $prescripcionId, null,
                ['codigo' => $codigo, 'evolucion_id' => $evolucionId, 'items' => count($limpios)],
                $_SERVER['REMOTE_ADDR'] ?? null, null);

            $this->db->commit();
        } catch (\Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('PrescripcionService::emitir: ' . $e->getMessage());
            return $this->fallo('Error interno al emitir la fórmula.');
        }

        // Notificar al paciente (04 §10 PrescriptionCreated) — fuera de la TX
        try {
            $stmt = $this->db->prepare(
                "SELECT u.id FROM pacientes pac INNER JOIN usuarios u ON pac.usuario_id = u.id WHERE pac.id = :pid"
            );
            $stmt->execute([':pid' => (int)$evolucion['paciente_id']]);
            $pacienteUsuarioId = (int)$stmt->fetchColumn();
            if ($pacienteUsuarioId > 0) {
                $stmt = $this->db->prepare("SELECT a.solicitud_id FROM evoluciones e INNER JOIN atenciones a ON e.atencion_id = a.id WHERE e.id = :eid");
                $stmt->execute([':eid' => $evolucionId]);
                $solicitudId = (int)$stmt->fetchColumn();
                (new NotificationService())->notificar(
                    $pacienteUsuarioId,
                    'formula_lista',
                    'Tu fórmula médica está lista',
                    "El profesional emitió tu fórmula {$codigo} con " . count($limpios) . " medicamento(s). Descárgala desde el detalle de tu solicitud.",
                    $solicitudId > 0 ? 'paciente/solicitudes/detalle?id=' . $solicitudId : null
                );
            }
            \Core\EventBus::dispatch('PrescriptionCreated', ['prescripcion_id' => $prescripcionId]);
        } catch (\Throwable $e) {
            error_log('Notificación prescripción: ' . $e->getMessage());
        }

        return $this->ok("Fórmula {$codigo} emitida con " . count($limpios) . ' medicamento(s).', ['prescripcion_id' => $prescripcionId, 'codigo' => $codigo]);
    }

    /**
     * Anula una prescripción emitida (inmutabilidad: nunca editar).
     */
    public function anular(int $prescripcionId, string $motivo, int $usuarioId): array
    {
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 5) {
            return $this->fallo('La anulación exige un motivo.');
        }

        $stmt = $this->db->prepare(
            "SELECT pr.*, p.usuario_id AS prof_usuario_id
             FROM prescripciones pr
             INNER JOIN evoluciones e ON pr.evolucion_id = e.id
             INNER JOIN profesionales p ON e.profesional_id = p.id
             WHERE pr.id = :id"
        );
        $stmt->execute([':id' => $prescripcionId]);
        $pr = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$pr) {
            return $this->fallo('La prescripción no existe.');
        }
        if ((int)$pr['prof_usuario_id'] !== $usuarioId) {
            return $this->fallo('Solo el profesional que formuló puede anular.');
        }
        if ($pr['estado'] !== 'emitida') {
            return $this->fallo('La prescripción ya está anulada.');
        }

        $stmt = $this->db->prepare(
            "UPDATE prescripciones SET estado = 'anulada', anulada_por = :uid, anulada_motivo = :m, fecha_anulacion = NOW() WHERE id = :id"
        );
        $stmt->execute([':uid' => $usuarioId, ':m' => $motivo, ':id' => $prescripcionId]);

        (new Auditoria())->log($usuarioId, 'anular_prescripcion', 'prescripciones', $prescripcionId,
            ['estado' => 'emitida'], ['estado' => 'anulada', 'motivo' => $motivo],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        return $this->ok("Fórmula {$pr['codigo']} anulada. Emite una nueva si corresponde.");
    }

    /**
     * Prescripciones de una evolución (con ítems).
     */
    public function deEvolucion(int $evolucionId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM prescripciones WHERE evolucion_id = :eid ORDER BY id DESC"
        );
        $stmt->execute([':eid' => $evolucionId]);
        $prescripciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($prescripciones as &$pr) {
            $pr['items'] = $this->items((int)$pr['id']);
        }
        unset($pr);
        return $prescripciones;
    }

    /**
     * Prescripciones de una solicitud (para el detalle del paciente).
     */
    public function deSolicitud(int $solicitudId): array
    {
        $stmt = $this->db->prepare(
            "SELECT pr.id, pr.codigo, pr.estado, pr.fecha_emision,
                    (SELECT COUNT(*) FROM prescripcion_items pi WHERE pi.prescripcion_id = pr.id) AS total_items
             FROM prescripciones pr
             INNER JOIN evoluciones e ON pr.evolucion_id = e.id
             INNER JOIN atenciones a ON e.atencion_id = a.id
             WHERE a.solicitud_id = :sid
             ORDER BY pr.id DESC"
        );
        $stmt->execute([':sid' => $solicitudId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Datos completos para la fórmula PDF, validando pertenencia:
     * el paciente dueño, el profesional emisor o un rol interno.
     */
    public function datosFormula(int $prescripcionId, int $usuarioId, int $rolId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT pr.*, e.paciente_id, e.beneficiario_id, e.firmada_en, e.hash_integridad, e.estado AS evolucion_estado,
                    a.solicitud_id,
                    s.codigo AS solicitud_codigo, s.fecha_solicitud,
                    esp.nombre AS especialidad,
                    CONCAT(u_pac.nombre, ' ', u_pac.apellido) AS paciente,
                    CONCAT(u_pac.documento_tipo, ' ', u_pac.documento_numero) AS paciente_documento,
                    pac.usuario_id AS paciente_usuario_id,
                    pac.fecha_nacimiento,
                    CONCAT(u_pro.nombre, ' ', u_pro.apellido) AS profesional,
                    u_pro.id AS profesional_usuario_id,
                    prof.registro_medico, prof.titulo_profesional,
                    (SELECT c.descripcion FROM diagnosticos d
                        INNER JOIN catalogo_cie10 c ON d.cie10_codigo = c.codigo
                        WHERE d.evolucion_id = e.id AND d.tipo = 'principal' LIMIT 1) AS dx_principal,
                    (SELECT d.cie10_codigo FROM diagnosticos d
                        WHERE d.evolucion_id = e.id AND d.tipo = 'principal' LIMIT 1) AS dx_codigo
             FROM prescripciones pr
             INNER JOIN evoluciones e ON pr.evolucion_id = e.id
             INNER JOIN atenciones a ON e.atencion_id = a.id
             INNER JOIN solicitudes s ON a.solicitud_id = s.id
             INNER JOIN pacientes pac ON e.paciente_id = pac.id
             INNER JOIN usuarios u_pac ON pac.usuario_id = u_pac.id
             INNER JOIN profesionales prof ON e.profesional_id = prof.id
             INNER JOIN usuarios u_pro ON prof.usuario_id = u_pro.id
             LEFT JOIN especialidades esp ON e.especialidad_id = esp.id
             WHERE pr.id = :id"
        );
        $stmt->execute([':id' => $prescripcionId]);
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

        $datos['items'] = $this->items($prescripcionId);
        return $datos;
    }

    /**
     * Fórmula médica en PDF (04 §4): datos del profesional con registro
     * médico, paciente, Rx estructurada y sello de integridad. La firma
     * digitalizada (imagen) llega con 03 PR-5; mientras tanto el
     * documento sella con el hash de la evolución firmada.
     */
    public function generarPdf(array $f): string
    {
        $pdf = new PdfWriter();
        $azul = [0.059, 0.298, 0.506];
        $gris = [0.45, 0.45, 0.45];

        // Encabezado
        $pdf->rectFill(0, 0, $pdf->pageWidth(), 96, $azul);
        $pdf->text(54, 44, 22, 'VitaHome', true, [1, 1, 1]);
        $pdf->text(54, 62, 10, 'Salud domiciliaria', false, [0.85, 0.9, 0.95]);
        $pdf->textRight(558, 48, 15, 'FORMULA MEDICA', true, [1, 1, 1]);
        $pdf->textRight(558, 66, 10, $f['codigo'], false, [0.85, 0.9, 0.95]);

        $y = 128;
        if ($f['estado'] === 'anulada') {
            $pdf->rectFill(54, $y - 14, 504, 24, [0.99, 0.87, 0.87]);
            $pdf->text(62, $y + 2, 9.5, 'FORMULA ANULADA: ' . ($f['anulada_motivo'] ?? ''), true, [0.7, 0.1, 0.1]);
            $y += 34;
        }

        // Profesional y paciente
        $edad = '';
        if (!empty($f['fecha_nacimiento'])) {
            $edad = ' · ' . (new \DateTime($f['fecha_nacimiento']))->diff(new \DateTime())->y . ' años';
        }
        $filas = [
            ['Fecha de emisión', date('d/m/Y H:i', strtotime($f['fecha_emision']))],
            ['Paciente', $f['paciente'] . '  ·  ' . $f['paciente_documento'] . $edad],
            ['Profesional', $f['profesional'] . ($f['titulo_profesional'] ? ' — ' . $f['titulo_profesional'] : '')],
            ['Registro médico', $f['registro_medico'] ?: 'En trámite'],
            ['Especialidad', $f['especialidad'] ?: '—'],
            ['Diagnóstico', ($f['dx_codigo'] ? $f['dx_codigo'] . ' — ' : '') . ($f['dx_principal'] ?: 'En evolución')],
            ['Atención', $f['solicitud_codigo'] . ' del ' . date('d/m/Y', strtotime($f['fecha_solicitud']))],
        ];
        foreach ($filas as [$label, $valor]) {
            $pdf->text(54, $y, 10, $label, false, $gris);
            $pdf->text(190, $y, 10, (string)$valor, true);
            $y += 20;
        }

        // Rx
        $y += 10;
        $pdf->line(54, $y - 8, 558, $y - 8);
        $pdf->text(54, $y + 8, 13, 'Rx', true, $azul);
        $y += 26;

        foreach ($f['items'] as $n => $item) {
            $titulo = ($n + 1) . '. ' . $item['medicamento_nombre']
                . ($item['concentracion'] ? ' ' . $item['concentracion'] : '')
                . ($item['forma_farmaceutica'] ? ' — ' . $item['forma_farmaceutica'] : '');
            $pdf->text(54, $y, 11, $titulo, true);
            $y += 17;

            $detalle = 'Dosis: ' . $item['dosis']
                . '  ·  Vía: ' . (self::VIAS[$item['via']] ?? $item['via'])
                . '  ·  Frecuencia: ' . $item['frecuencia']
                . ($item['duracion'] ? '  ·  Duración: ' . $item['duracion'] : '');
            $y = $pdf->paragraph(66, $y, 480, 9.5, $detalle);

            if (!empty($item['indicaciones'])) {
                $y = $pdf->paragraph(66, $y, 480, 9, 'Indicaciones: ' . $item['indicaciones']);
            }
            $y += 8;
        }

        // Sello y pie
        $y = max($y + 16, 600);
        $pdf->line(54, $y, 260, $y);
        $pdf->text(54, $y + 14, 9.5, $f['profesional'], true);
        $pdf->text(54, $y + 28, 8.5, 'Registro médico: ' . ($f['registro_medico'] ?: 'En trámite'), false, $gris);
        if (!empty($f['hash_integridad'])) {
            $pdf->text(54, $y + 42, 8, 'Sello de integridad HC: ' . substr($f['hash_integridad'], 0, 24) . '…', false, $gris);
        }

        $pdf->line(54, 720, 558, 720);
        $pieY = $pdf->paragraph(
            54, 736, 504, 8.5,
            'Documento generado electrónicamente por VitaHome a partir de la historia clínica del encuentro. '
            . 'Válido sin firma manuscrita conforme al sello de integridad. Verifique el código ' . $f['codigo'] . ' con VitaHome.'
        );
        $pdf->text(54, $pieY + 4, 8, 'Generado el ' . date('d/m/Y H:i'), false, $gris);

        return $pdf->output();
    }

    // ── internos ────────────────────────────────────────────

    private function items(int $prescripcionId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM prescripcion_items WHERE prescripcion_id = :id ORDER BY id");
        $stmt->execute([':id' => $prescripcionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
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
