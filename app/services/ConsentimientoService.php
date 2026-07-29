<?php

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — Consentimientos clínicos (C-5, 04 §4)
 * ============================================================
 * Distintos de los consentimientos generales del dominio 02.
 * Reglas:
 *   - El profesional SOLICITA (clinical_consents.request) sobre una
 *     solicitud propia; el texto se congela en `contenido_render`
 *     con la versión exacta de la plantilla (editar la plantilla
 *     jamás reescribe lo emitido).
 *   - El paciente FIRMA (clinical_consents.sign_own): trazo en
 *     pantalla (firma_en_pantalla) o clic autenticado
 *     (aceptacion_registrada). Siempre con IP, momento y sello
 *     SHA-256 de integridad.
 *   - Aceptado = INMUTABLE. Solo un consentimiento PENDIENTE puede
 *     anularse (con motivo); lo firmado nunca se borra.
 *   - Puede solicitarse antes del encuentro (evolucion_id NULL).
 */
class ConsentimientoService
{
    public const TIPOS = [
        'informado_procedimiento' => 'Informado de procedimiento',
        'tratamiento'             => 'Plan de tratamiento',
        'telemedicina'            => 'Telemedicina',
        'uso_imagenes'            => 'Uso de imágenes clínicas',
        'especial'                => 'Especial',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * El profesional solicita un consentimiento al paciente de una
     * solicitud propia. Congela el render de la plantilla activa.
     */
    public function solicitar(int $solicitudId, string $tipo, int $usuarioId, ?int $evolucionId = null): array
    {
        if (!isset(self::TIPOS[$tipo])) {
            return $this->fallo('Tipo de consentimiento inválido.');
        }

        // La solicitud debe estar asignada a este profesional y activa
        $stmt = $this->db->prepare(
            "SELECT s.id, s.codigo, s.paciente_id, s.beneficiario_id, s.estado_id,
                    CONCAT(u_pac.nombre, ' ', u_pac.apellido) AS paciente,
                    CONCAT(u_pac.documento_tipo, ' ', u_pac.documento_numero) AS documento,
                    u_pac.id AS paciente_usuario_id,
                    CONCAT(u_pro.nombre, ' ', u_pro.apellido) AS profesional,
                    u_pro.id AS prof_usuario_id
             FROM solicitudes s
             INNER JOIN pacientes pac ON s.paciente_id = pac.id
             INNER JOIN usuarios u_pac ON pac.usuario_id = u_pac.id
             INNER JOIN profesionales p ON s.profesional_id = p.id
             INNER JOIN usuarios u_pro ON p.usuario_id = u_pro.id
             WHERE s.id = :id"
        );
        $stmt->execute([':id' => $solicitudId]);
        $sol = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$sol) {
            return $this->fallo('La solicitud no existe o no tiene profesional asignado.');
        }
        if ((int)$sol['prof_usuario_id'] !== $usuarioId) {
            return $this->fallo('Solo el profesional de la atención puede solicitar consentimientos.');
        }
        if (in_array((int)$sol['estado_id'], [9, 21, 24, 26, 27], true)) {
            return $this->fallo('El servicio ya no está activo.');
        }

        // Sin duplicados vivos del mismo tipo en la misma solicitud
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM consentimientos_clinicos
             WHERE solicitud_id = :sid AND tipo = :tipo AND estado IN ('pendiente','aceptado')"
        );
        $stmt->execute([':sid' => $solicitudId, ':tipo' => $tipo]);
        if ((int)$stmt->fetchColumn() > 0) {
            return $this->fallo('Ya existe un consentimiento de este tipo pendiente o aceptado en esta solicitud.');
        }

        // Plantilla activa más reciente del tipo
        $stmt = $this->db->prepare(
            "SELECT id, version, titulo, contenido FROM plantillas_consentimiento
             WHERE tipo = :tipo AND activa = 1 ORDER BY version DESC LIMIT 1"
        );
        $stmt->execute([':tipo' => $tipo]);
        $plantilla = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$plantilla) {
            return $this->fallo('No hay plantilla activa para este tipo de consentimiento.');
        }

        // Render congelado (el texto exacto que verá el paciente)
        $render = str_replace(
            ['{{paciente}}', '{{documento}}', '{{profesional}}', '{{fecha}}'],
            [$sol['paciente'], $sol['documento'], $sol['profesional'], date('d/m/Y')],
            (string)$plantilla['contenido']
        );

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "INSERT INTO consentimientos_clinicos
                    (paciente_id, beneficiario_id, solicitud_id, evolucion_id, solicitado_por,
                     tipo, plantilla_id, plantilla_version, contenido_render)
                 VALUES (:pac, :ben, :sid, :evo, :uid, :tipo, :pla, :ver, :render)"
            );
            $stmt->execute([
                ':pac' => (int)$sol['paciente_id'],
                ':ben' => $sol['beneficiario_id'] !== null ? (int)$sol['beneficiario_id'] : null,
                ':sid' => $solicitudId,
                ':evo' => $evolucionId ?: null,
                ':uid' => $usuarioId,
                ':tipo' => $tipo,
                ':pla' => (int)$plantilla['id'],
                ':ver' => (int)$plantilla['version'],
                ':render' => $render,
            ]);
            $consentimientoId = (int)$this->db->lastInsertId();

            $codigo = 'CON-' . str_pad((string)$consentimientoId, 8, '0', STR_PAD_LEFT);
            $this->db->prepare("UPDATE consentimientos_clinicos SET codigo = :c WHERE id = :id")
                ->execute([':c' => $codigo, ':id' => $consentimientoId]);

            (new Auditoria())->log($usuarioId, 'solicitar_consentimiento', 'consentimientos_clinicos', $consentimientoId,
                null, ['codigo' => $codigo, 'tipo' => $tipo, 'solicitud_id' => $solicitudId, 'plantilla_version' => (int)$plantilla['version']],
                $_SERVER['REMOTE_ADDR'] ?? null, null);

            $this->db->commit();
        } catch (\Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('ConsentimientoService::solicitar: ' . $e->getMessage());
            return $this->fallo('Error interno al solicitar el consentimiento.');
        }

        // Notificar al paciente — fuera de la TX
        try {
            (new NotificationService())->notificar(
                (int)$sol['paciente_usuario_id'],
                'consentimiento_pendiente',
                'Tienes un consentimiento por firmar',
                'Tu profesional te pide revisar y firmar: ' . self::TIPOS[$tipo] . " ({$codigo}).",
                'paciente/consentimientos/ver?id=' . $consentimientoId
            );
        } catch (\Throwable $e) {
            error_log('Notificación consentimiento: ' . $e->getMessage());
        }

        return $this->ok("Consentimiento {$codigo} enviado al paciente para su firma.", ['consentimiento_id' => $consentimientoId, 'codigo' => $codigo]);
    }

    /**
     * El paciente firma su consentimiento (04 §4).
     *
     * @param string|null $firmaPngDataUrl trazo del canvas (data:image/png;base64,…) o null
     */
    public function firmar(int $consentimientoId, int $usuarioId, ?string $firmaPngDataUrl, string $ip): array
    {
        $con = $this->conPertenencia($consentimientoId);
        if (!$con) {
            return $this->fallo('El consentimiento no existe.');
        }
        if ((int)$con['paciente_usuario_id'] !== $usuarioId) {
            return $this->fallo('Solo el paciente titular puede firmar este consentimiento.');
        }
        if ($con['estado'] !== 'pendiente') {
            return $this->fallo('Este consentimiento ya fue ' . ($con['estado'] === 'aceptado' ? 'firmado' : 'anulado') . '.');
        }

        // Trazo opcional: firma_en_pantalla; sin trazo: aceptación registrada
        $metodo = 'aceptacion_registrada';
        $archivoFirma = null;
        if ($firmaPngDataUrl !== null && str_starts_with($firmaPngDataUrl, 'data:image/png;base64,')) {
            $binario = base64_decode(substr($firmaPngDataUrl, 22), true);
            // Trazo real: PNG válido y de tamaño razonable (≤ 200 KB)
            if ($binario !== false && strlen($binario) > 200 && strlen($binario) <= 200 * 1024
                && str_starts_with($binario, "\x89PNG")) {
                $dir = dirname(__DIR__, 2) . '/storage/consentimientos';
                if (!is_dir($dir)) {
                    @mkdir($dir, 0775, true);
                }
                $archivoFirma = 'firma_' . $consentimientoId . '_' . bin2hex(random_bytes(4)) . '.png';
                if (@file_put_contents($dir . '/' . $archivoFirma, $binario) !== false) {
                    $metodo = 'firma_en_pantalla';
                } else {
                    $archivoFirma = null;
                }
            }
        }

        $momento = date('Y-m-d H:i:s');
        $sello = hash('sha256', implode('|', [
            $con['codigo'], $con['contenido_render'], $usuarioId, $momento, $metodo, (string)$archivoFirma,
        ]));

        $stmt = $this->db->prepare(
            "UPDATE consentimientos_clinicos
             SET estado = 'aceptado', metodo_firma = :metodo, firma_imagen = :img,
                 aceptado_en = :momento, aceptado_ip = :ip, sello_integridad = :sello
             WHERE id = :id AND estado = 'pendiente'"
        );
        $stmt->execute([
            ':metodo' => $metodo, ':img' => $archivoFirma, ':momento' => $momento,
            ':ip' => $ip, ':sello' => $sello, ':id' => $consentimientoId,
        ]);

        (new Auditoria())->log($usuarioId, 'firmar_consentimiento', 'consentimientos_clinicos', $consentimientoId,
            ['estado' => 'pendiente'], ['estado' => 'aceptado', 'metodo' => $metodo],
            $ip, null);

        // Avisar al profesional + evento (04 §10) — el payload NUNCA lleva contenido
        try {
            (new NotificationService())->notificar(
                (int)$con['solicitado_por'],
                'consentimiento_firmado',
                'Consentimiento firmado',
                "El paciente firmó el consentimiento {$con['codigo']} (" . self::TIPOS[$con['tipo']] . ').',
                'profesional/cita/detalle?id=' . (int)$con['solicitud_id']
            );
            \Core\EventBus::dispatch('ConsentSigned', [
                'consentimiento_id' => $consentimientoId, 'tipo' => $con['tipo'], 'version' => (int)$con['plantilla_version'],
            ]);
        } catch (\Throwable $e) {
            error_log('Notificación firma consentimiento: ' . $e->getMessage());
        }

        return $this->ok('Consentimiento firmado. Gracias — queda guardado en tu expediente.');
    }

    /**
     * Anula un consentimiento PENDIENTE (lo aceptado es inmutable).
     */
    public function anular(int $consentimientoId, string $motivo, int $usuarioId): array
    {
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 5) {
            return $this->fallo('La anulación exige un motivo.');
        }

        $con = $this->conPertenencia($consentimientoId);
        if (!$con) {
            return $this->fallo('El consentimiento no existe.');
        }
        if ((int)$con['solicitado_por'] !== $usuarioId) {
            return $this->fallo('Solo el profesional que lo solicitó puede anularlo.');
        }
        if ($con['estado'] !== 'pendiente') {
            return $this->fallo('Solo un consentimiento pendiente puede anularse; lo firmado es inmutable.');
        }

        $this->db->prepare(
            "UPDATE consentimientos_clinicos
             SET estado = 'anulado', anulado_por = :uid, anulado_motivo = :m
             WHERE id = :id AND estado = 'pendiente'"
        )->execute([':uid' => $usuarioId, ':m' => $motivo, ':id' => $consentimientoId]);

        (new Auditoria())->log($usuarioId, 'anular_consentimiento', 'consentimientos_clinicos', $consentimientoId,
            ['estado' => 'pendiente'], ['estado' => 'anulado', 'motivo' => $motivo],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        return $this->ok("Consentimiento {$con['codigo']} anulado.");
    }

    /**
     * Consentimientos de una solicitud.
     */
    public function deSolicitud(int $solicitudId): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, codigo, tipo, estado, metodo_firma, aceptado_en, fecha_creacion
             FROM consentimientos_clinicos WHERE solicitud_id = :sid ORDER BY id DESC"
        );
        $stmt->execute([':sid' => $solicitudId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Detalle con validación de pertenencia: paciente dueño,
     * profesional solicitante o rol interno con view.
     */
    public function detalle(int $consentimientoId, int $usuarioId, int $rolId): ?array
    {
        $con = $this->conPertenencia($consentimientoId);
        if (!$con) {
            return null;
        }
        $esDueno = (int)$con['paciente_usuario_id'] === $usuarioId;
        $esSolicitante = (int)$con['solicitado_por'] === $usuarioId;
        $esInterno = in_array($rolId, [4, 5, 6], true);
        if (!$esDueno && !$esSolicitante && !$esInterno) {
            return null;
        }
        return $con;
    }

    /**
     * Documento PDF del consentimiento (04 §4).
     */
    public function generarPdf(array $c): string
    {
        $pdf = new PdfWriter();
        $azul = [0.059, 0.298, 0.506];
        $gris = [0.45, 0.45, 0.45];

        $pdf->rectFill(0, 0, $pdf->pageWidth(), 96, $azul);
        $pdf->text(54, 44, 22, 'VitaHome', true, [1, 1, 1]);
        $pdf->text(54, 62, 10, 'Salud domiciliaria', false, [0.85, 0.9, 0.95]);
        $pdf->textRight(558, 48, 14, 'CONSENTIMIENTO CLINICO', true, [1, 1, 1]);
        $pdf->textRight(558, 66, 10, $c['codigo'], false, [0.85, 0.9, 0.95]);

        $y = 126;
        $filas = [
            ['Tipo', self::TIPOS[$c['tipo']] ?? $c['tipo']],
            ['Versión de plantilla', 'v' . (int)$c['plantilla_version']],
            ['Paciente', $c['paciente'] . '  ·  ' . $c['documento']],
            ['Profesional', $c['profesional']],
            ['Solicitud', $c['solicitud_codigo']],
        ];
        foreach ($filas as [$label, $valor]) {
            $pdf->text(54, $y, 10, $label, false, $gris);
            $pdf->text(190, $y, 10, (string)$valor, true);
            $y += 19;
        }

        $y += 8;
        $pdf->line(54, $y - 6, 558, $y - 6);
        $y += 12;

        // Texto congelado, párrafo por párrafo
        foreach (preg_split('/\r?\n\r?\n/', (string)$c['contenido_render']) as $parrafo) {
            $parrafo = trim(str_replace(["\r", "\n"], ' ', $parrafo));
            if ($parrafo === '') {
                continue;
            }
            $y = $pdf->paragraph(54, $y, 504, 10, $parrafo) + 8;
        }

        // Bloque de firma
        $y = max($y + 20, 560);
        if ($c['estado'] === 'aceptado') {
            $pdf->rectFill(54, $y - 14, 504, 64, [0.92, 0.97, 0.93]);
            $pdf->text(62, $y + 2, 10.5, 'FIRMADO por el paciente', true, [0.1, 0.45, 0.2]);
            $metodo = $c['metodo_firma'] === 'firma_en_pantalla' ? 'Firma en pantalla (trazo registrado)' : 'Aceptación registrada (clic autenticado)';
            $pdf->text(62, $y + 18, 9, 'Método: ' . $metodo . '  ·  Fecha: ' . date('d/m/Y H:i', strtotime($c['aceptado_en'])) . '  ·  IP: ' . $c['aceptado_ip'], false, $gris);
            $pdf->text(62, $y + 32, 8, 'Sello de integridad: ' . substr((string)$c['sello_integridad'], 0, 40) . '…', false, $gris);
            $y += 64;
        } elseif ($c['estado'] === 'anulado') {
            $pdf->rectFill(54, $y - 14, 504, 26, [0.99, 0.87, 0.87]);
            $pdf->text(62, $y + 2, 9.5, 'ANULADO: ' . ($c['anulado_motivo'] ?? ''), true, [0.7, 0.1, 0.1]);
            $y += 34;
        } else {
            $pdf->text(54, $y, 10, 'PENDIENTE de firma por el paciente.', true, [0.7, 0.5, 0.1]);
            $y += 20;
        }

        $pdf->line(54, 720, 558, 720);
        $pieY = $pdf->paragraph(
            54, 736, 504, 8.5,
            'Documento generado electrónicamente por VitaHome. El texto corresponde exactamente a la versión '
            . 'que el paciente vio al firmar. Verifique el código ' . $c['codigo'] . ' con VitaHome.'
        );
        $pdf->text(54, $pieY + 4, 8, 'Generado el ' . date('d/m/Y H:i'), false, $gris);

        return $pdf->output();
    }

    /**
     * Ruta del trazo de firma (solo dueño, solicitante o interno).
     */
    public function rutaFirma(int $consentimientoId, int $usuarioId, int $rolId): ?string
    {
        $con = $this->detalle($consentimientoId, $usuarioId, $rolId);
        if (!$con || empty($con['firma_imagen'])) {
            return null;
        }
        $jail = realpath(dirname(__DIR__, 2) . '/storage/consentimientos');
        $real = realpath(dirname(__DIR__, 2) . '/storage/consentimientos/' . $con['firma_imagen']);
        if ($jail === false || $real === false || strpos($real, $jail) !== 0) {
            return null;
        }
        return $real;
    }

    // ── internos ────────────────────────────────────────────

    private function conPertenencia(int $consentimientoId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT c.*, s.codigo AS solicitud_codigo,
                    pac.usuario_id AS paciente_usuario_id,
                    CONCAT(u_pac.nombre, ' ', u_pac.apellido) AS paciente,
                    CONCAT(u_pac.documento_tipo, ' ', u_pac.documento_numero) AS documento,
                    CONCAT(u_pro.nombre, ' ', u_pro.apellido) AS profesional
             FROM consentimientos_clinicos c
             INNER JOIN solicitudes s ON c.solicitud_id = s.id
             INNER JOIN pacientes pac ON c.paciente_id = pac.id
             INNER JOIN usuarios u_pac ON pac.usuario_id = u_pac.id
             INNER JOIN usuarios u_pro ON c.solicitado_por = u_pro.id
             WHERE c.id = :id"
        );
        $stmt->execute([':id' => $consentimientoId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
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
