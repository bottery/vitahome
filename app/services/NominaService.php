<?php

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — Nómina consolidada + notas de ajuste + certificados (F-3, 06 §4)
 * ============================================================
 * Segregación de funciones (06 §4.2), aplicada en SERVIDOR:
 *   - Contabilidad ARMA el lote (borrador) y CREA notas de ajuste.
 *   - Admin APRUEBA y DISPERSA el lote, y DECIDE las notas —
 *     nunca la misma persona que creó (doble control).
 * La dispersión individual vigente (AdminFinanzasService) se
 * mantiene para casos sueltos; el lote la consolida por período.
 */
class NominaService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ================================================================
    // Lotes de dispersión (nómina consolidada)
    // ================================================================

    /**
     * Arma un lote BORRADOR con las liquidaciones pendientes del
     * período que aún no pertenecen a otro lote activo.
     */
    public function crearLote(string $periodoInicio, string $periodoFin, int $actorId): array
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $periodoInicio) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $periodoFin)
            || $periodoFin < $periodoInicio) {
            return $this->fallo('El período no es válido.');
        }

        $stmt = $this->db->prepare(
            "SELECT id, profesional_id, monto_profesional
             FROM liquidaciones
             WHERE estado = 'pendiente' AND lote_id IS NULL
               AND DATE(fecha_creacion) BETWEEN :ini AND :fin"
        );
        $stmt->execute([':ini' => $periodoInicio, ':fin' => $periodoFin]);
        $liquidaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($liquidaciones)) {
            return $this->fallo('No hay liquidaciones pendientes sin lote en ese período.');
        }

        $total = 0.0;
        $profesionales = [];
        foreach ($liquidaciones as $liq) {
            $total += (float)$liq['monto_profesional'];
            $profesionales[(int)$liq['profesional_id']] = true;
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "INSERT INTO lotes_dispersion
                    (periodo_inicio, periodo_fin, total, total_liquidaciones, total_profesionales, creado_por)
                 VALUES (:ini, :fin, :total, :nliq, :nprof, :uid)"
            );
            $stmt->execute([
                ':ini' => $periodoInicio, ':fin' => $periodoFin, ':total' => $total,
                ':nliq' => count($liquidaciones), ':nprof' => count($profesionales), ':uid' => $actorId,
            ]);
            $loteId = (int)$this->db->lastInsertId();

            $codigo = 'LOT-' . str_pad((string)$loteId, 8, '0', STR_PAD_LEFT);
            $this->db->prepare("UPDATE lotes_dispersion SET codigo = :c WHERE id = :id")
                ->execute([':c' => $codigo, ':id' => $loteId]);

            $marcar = $this->db->prepare("UPDATE liquidaciones SET lote_id = :lote WHERE id = :id AND estado = 'pendiente' AND lote_id IS NULL");
            foreach ($liquidaciones as $liq) {
                $marcar->execute([':lote' => $loteId, ':id' => (int)$liq['id']]);
            }

            (new Auditoria())->log($actorId, 'crear_lote_dispersion', 'lotes_dispersion', $loteId, null,
                ['codigo' => $codigo, 'total' => $total, 'liquidaciones' => count($liquidaciones)],
                $_SERVER['REMOTE_ADDR'] ?? null, null);

            $this->db->commit();
        } catch (\Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('NominaService::crearLote: ' . $e->getMessage());
            return $this->fallo('Error interno al armar el lote.');
        }

        return $this->ok("Lote {$codigo} armado: " . count($liquidaciones) . ' liquidación(es), $' . number_format($total, 0, ',', '.') . '. Queda en borrador para aprobación del administrador.',
            ['lote_id' => $loteId, 'codigo' => $codigo, 'total' => $total]);
    }

    /**
     * Aprueba un lote (Admin, doble control: aprobador ≠ creador).
     */
    public function aprobarLote(int $loteId, int $adminId): array
    {
        $lote = $this->lotePorId($loteId);
        if (!$lote) {
            return $this->fallo('El lote no existe.');
        }
        if ($lote['estado'] !== 'borrador') {
            return $this->fallo("Solo un lote en borrador puede aprobarse (actual: {$lote['estado']}).");
        }
        if ((int)$lote['creado_por'] === $adminId) {
            return $this->fallo('Doble control: quien armó el lote no puede aprobarlo.');
        }

        $this->db->prepare(
            "UPDATE lotes_dispersion SET estado = 'aprobado', aprobado_por = :uid, fecha_aprobacion = NOW()
             WHERE id = :id AND estado = 'borrador'"
        )->execute([':uid' => $adminId, ':id' => $loteId]);

        (new Auditoria())->log($adminId, 'aprobar_lote_dispersion', 'lotes_dispersion', $loteId,
            ['estado' => 'borrador'], ['estado' => 'aprobado'], $_SERVER['REMOTE_ADDR'] ?? null, null);

        return $this->ok("Lote {$lote['codigo']} aprobado. Ya puede dispersarse.");
    }

    /**
     * Dispersa un lote aprobado: todas sus liquidaciones pendientes
     * pasan a pagadas con la referencia bancaria del giro.
     */
    public function dispersarLote(int $loteId, int $adminId, string $referencia): array
    {
        $referencia = trim($referencia);
        if ($referencia === '') {
            return $this->fallo('Registra la referencia bancaria de la dispersión.');
        }

        $lote = $this->lotePorId($loteId);
        if (!$lote) {
            return $this->fallo('El lote no existe.');
        }
        if ($lote['estado'] !== 'aprobado') {
            return $this->fallo("Solo un lote aprobado puede dispersarse (actual: {$lote['estado']}).");
        }

        try {
            $this->db->beginTransaction();

            $this->db->prepare(
                "UPDATE liquidaciones
                 SET estado = 'pagada', metodo_pago = 'transferencia_bancaria',
                     transaccion_referencia = :ref, fecha_pago = NOW(), fecha_estado_cambio = NOW()
                 WHERE lote_id = :lote AND estado = 'pendiente'"
            )->execute([':ref' => $referencia . ' (' . $lote['codigo'] . ')', ':lote' => $loteId]);

            $this->db->prepare(
                "UPDATE lotes_dispersion SET estado = 'dispersado', dispersado_por = :uid, referencia = :ref, fecha_dispersion = NOW()
                 WHERE id = :id AND estado = 'aprobado'"
            )->execute([':uid' => $adminId, ':ref' => $referencia, ':id' => $loteId]);

            (new Auditoria())->log($adminId, 'dispersar_lote', 'lotes_dispersion', $loteId,
                ['estado' => 'aprobado'], ['estado' => 'dispersado', 'referencia' => $referencia, 'total' => $lote['total']],
                $_SERVER['REMOTE_ADDR'] ?? null, null);

            $this->db->commit();
        } catch (\Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('NominaService::dispersarLote: ' . $e->getMessage());
            return $this->fallo('Error interno al dispersar el lote.');
        }

        // Notificar a cada profesional del giro — fuera de la TX
        try {
            $stmt = $this->db->prepare(
                "SELECT p.usuario_id, SUM(l.monto_profesional) AS total, COUNT(*) AS n
                 FROM liquidaciones l
                 INNER JOIN profesionales p ON l.profesional_id = p.id
                 WHERE l.lote_id = :lote
                 GROUP BY p.usuario_id"
            );
            $stmt->execute([':lote' => $loteId]);
            $notif = new NotificationService();
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
                $notif->notificar(
                    (int)$fila['usuario_id'],
                    'liquidacion_pagada',
                    'Honorarios dispersados',
                    'Te giramos $' . number_format((float)$fila['total'], 0, ',', '.') . " por {$fila['n']} atención(es). Referencia: {$referencia}.",
                    null
                );
            }
            \Core\EventBus::dispatch('SettlementBatchDispersed', ['lote_id' => $loteId, 'total' => (float)$lote['total']]);
        } catch (\Throwable $e) {
            error_log('Notificación dispersión lote: ' . $e->getMessage());
        }

        return $this->ok("Lote {$lote['codigo']} dispersado: \$" . number_format((float)$lote['total'], 0, ',', '.') . " a {$lote['total_profesionales']} profesional(es).");
    }

    /**
     * Lotes con su creador/aprobador para la vista.
     */
    public function listarLotes(int $limit = 30): array
    {
        $limit = max(1, min(100, $limit));
        $stmt = $this->db->query(
            "SELECT lo.*, CONCAT(uc.nombre, ' ', uc.apellido) AS creado_por_nombre,
                    CONCAT(ua.nombre, ' ', ua.apellido) AS aprobado_por_nombre
             FROM lotes_dispersion lo
             INNER JOIN usuarios uc ON lo.creado_por = uc.id
             LEFT JOIN usuarios ua ON lo.aprobado_por = ua.id
             ORDER BY lo.id DESC LIMIT {$limit}"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Detalle por profesional de un lote.
     */
    public function detalleLote(int $loteId): array
    {
        $stmt = $this->db->prepare(
            "SELECT CONCAT(u.nombre, ' ', u.apellido) AS profesional,
                    COUNT(*) AS atenciones, SUM(l.monto_profesional) AS total
             FROM liquidaciones l
             INNER JOIN profesionales p ON l.profesional_id = p.id
             INNER JOIN usuarios u ON p.usuario_id = u.id
             WHERE l.lote_id = :lote
             GROUP BY p.id, u.nombre, u.apellido
             ORDER BY total DESC"
        );
        $stmt->execute([':lote' => $loteId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ================================================================
    // Notas crédito/débito (doble control)
    // ================================================================

    /**
     * Contabilidad crea la nota; queda PENDIENTE hasta la decisión
     * del administrador.
     */
    public function crearNota(int $liquidacionId, string $tipo, float $monto, string $motivo, int $actorId): array
    {
        if (!in_array($tipo, ['credito', 'debito'], true)) {
            return $this->fallo('Tipo de nota inválido (crédito o débito).');
        }
        if ($monto <= 0) {
            return $this->fallo('El monto de la nota debe ser mayor a cero.');
        }
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 10) {
            return $this->fallo('Explica el motivo del ajuste (mínimo 10 caracteres).');
        }

        $stmt = $this->db->prepare("SELECT id, monto_profesional, estado FROM liquidaciones WHERE id = :id");
        $stmt->execute([':id' => $liquidacionId]);
        $liq = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$liq) {
            return $this->fallo('La liquidación a ajustar no existe.');
        }
        if ($monto > (float)$liq['monto_profesional'] * 2) {
            return $this->fallo('El ajuste no puede superar el doble del movimiento original.');
        }

        try {
            $stmt = $this->db->prepare(
                "INSERT INTO notas_ajuste (tipo, liquidacion_id, monto, motivo, creada_por)
                 VALUES (:tipo, :liq, :monto, :motivo, :uid)"
            );
            $stmt->execute([':tipo' => $tipo, ':liq' => $liquidacionId, ':monto' => $monto, ':motivo' => $motivo, ':uid' => $actorId]);
            $notaId = (int)$this->db->lastInsertId();

            $codigo = 'NA-' . str_pad((string)$notaId, 8, '0', STR_PAD_LEFT);
            $this->db->prepare("UPDATE notas_ajuste SET codigo = :c WHERE id = :id")->execute([':c' => $codigo, ':id' => $notaId]);

            (new Auditoria())->log($actorId, 'crear_nota_ajuste', 'notas_ajuste', $notaId, null,
                ['codigo' => $codigo, 'tipo' => $tipo, 'monto' => $monto, 'liquidacion_id' => $liquidacionId],
                $_SERVER['REMOTE_ADDR'] ?? null, null);
        } catch (\Exception $e) {
            error_log('NominaService::crearNota: ' . $e->getMessage());
            return $this->fallo('Error interno al crear la nota.');
        }

        return $this->ok("Nota {$codigo} creada. Pendiente de aprobación del administrador.", ['nota_id' => $notaId, 'codigo' => $codigo]);
    }

    /**
     * Admin decide la nota (doble control: decisor ≠ creador). Al
     * aprobar, el ajuste entra al LEDGER como movimiento NUEVO
     * referenciando al original (nunca se toca el asiento previo).
     */
    public function decidirNota(int $notaId, bool $aprobar, int $adminId, string $motivo = ''): array
    {
        $stmt = $this->db->prepare("SELECT * FROM notas_ajuste WHERE id = :id");
        $stmt->execute([':id' => $notaId]);
        $nota = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$nota) {
            return $this->fallo('La nota no existe.');
        }
        if ($nota['estado'] !== 'pendiente') {
            return $this->fallo('La nota ya fue decidida.');
        }
        if ((int)$nota['creada_por'] === $adminId) {
            return $this->fallo('Doble control: quien creó la nota no puede decidirla.');
        }
        $motivo = trim($motivo);
        if (!$aprobar && mb_strlen($motivo) < 5) {
            return $this->fallo('El rechazo exige un motivo.');
        }

        try {
            $this->db->beginTransaction();

            $this->db->prepare(
                "UPDATE notas_ajuste SET estado = :estado, decidida_por = :uid, decision_motivo = :motivo, fecha_decision = NOW()
                 WHERE id = :id AND estado = 'pendiente'"
            )->execute([
                ':estado' => $aprobar ? 'aprobada' : 'rechazada',
                ':uid' => $adminId, ':motivo' => $motivo !== '' ? $motivo : null, ':id' => $notaId,
            ]);

            if ($aprobar) {
                // Movimiento NUEVO en el ledger referenciando al original (06 §4.1)
                $this->db->prepare(
                    "INSERT INTO ledger (liquidacion_id, tipo_movimiento, monto, descripcion)
                     VALUES (:liq, :tipo, :monto, :desc)"
                )->execute([
                    ':liq' => (int)$nota['liquidacion_id'],
                    ':tipo' => $nota['tipo'] === 'credito' ? 'CREDITO' : 'DEBITO',
                    ':monto' => (float)$nota['monto'],
                    ':desc' => "Nota de ajuste {$nota['codigo']} ({$nota['tipo']}): {$nota['motivo']}",
                ]);
            }

            (new Auditoria())->log($adminId, $aprobar ? 'aprobar_nota_ajuste' : 'rechazar_nota_ajuste', 'notas_ajuste', $notaId,
                ['estado' => 'pendiente'], ['estado' => $aprobar ? 'aprobada' : 'rechazada', 'motivo' => $motivo ?: null],
                $_SERVER['REMOTE_ADDR'] ?? null, null);

            $this->db->commit();
        } catch (\Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('NominaService::decidirNota: ' . $e->getMessage());
            return $this->fallo('Error interno al decidir la nota.');
        }

        \Core\EventBus::dispatch('AdjustmentNoteCreated', ['nota_id' => $notaId, 'tipo' => $nota['tipo'], 'monto' => (float)$nota['monto']]);

        return $this->ok("Nota {$nota['codigo']} " . ($aprobar ? 'aprobada: el ajuste quedó en el ledger.' : 'rechazada.'));
    }

    /**
     * Notas para la vista (pendientes primero).
     */
    public function listarNotas(int $limit = 30): array
    {
        $limit = max(1, min(100, $limit));
        $stmt = $this->db->query(
            "SELECT n.*, CONCAT(uc.nombre, ' ', uc.apellido) AS creada_por_nombre,
                    CONCAT(ud.nombre, ' ', ud.apellido) AS decidida_por_nombre,
                    l.monto_profesional AS liquidacion_monto
             FROM notas_ajuste n
             INNER JOIN usuarios uc ON n.creada_por = uc.id
             LEFT JOIN usuarios ud ON n.decidida_por = ud.id
             INNER JOIN liquidaciones l ON n.liquidacion_id = l.id
             ORDER BY (n.estado = 'pendiente') DESC, n.id DESC LIMIT {$limit}"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ================================================================
    // Certificado de ingresos del profesional (06 §4.1)
    // ================================================================

    /**
     * Datos del certificado: liquidaciones PAGADAS del período.
     */
    public function datosCertificado(int $usuarioId, string $desde, string $hasta): ?array
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta) || $hasta < $desde) {
            return null;
        }

        $stmt = $this->db->prepare(
            "SELECT p.id AS profesional_id, p.registro_medico, p.titulo_profesional,
                    CONCAT(u.nombre, ' ', u.apellido) AS profesional,
                    CONCAT(u.documento_tipo, ' ', u.documento_numero) AS documento
             FROM profesionales p
             INNER JOIN usuarios u ON p.usuario_id = u.id
             WHERE p.usuario_id = :uid"
        );
        $stmt->execute([':uid' => $usuarioId]);
        $prof = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$prof) {
            return null;
        }

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS atenciones,
                    COALESCE(SUM(monto_profesional), 0) AS total_honorarios,
                    COALESCE(SUM(monto_total), 0) AS total_facturado,
                    COALESCE(SUM(comision_plataforma), 0) AS total_comision
             FROM liquidaciones
             WHERE profesional_id = :pid AND estado = 'pagada'
               AND DATE(COALESCE(fecha_pago, fecha_creacion)) BETWEEN :desde AND :hasta"
        );
        $stmt->execute([':pid' => (int)$prof['profesional_id'], ':desde' => $desde, ':hasta' => $hasta]);
        $totales = $stmt->fetch(PDO::FETCH_ASSOC);

        return $prof + $totales + ['desde' => $desde, 'hasta' => $hasta];
    }

    /**
     * Certificado de ingresos en PDF (PdfWriter).
     */
    public function generarCertificadoPdf(array $c): string
    {
        $pdf = new PdfWriter();
        $azul = [0.059, 0.298, 0.506];
        $gris = [0.45, 0.45, 0.45];

        $pdf->rectFill(0, 0, $pdf->pageWidth(), 96, $azul);
        $pdf->text(54, 44, 22, 'VitaHome', true, [1, 1, 1]);
        $pdf->text(54, 62, 10, 'Salud domiciliaria', false, [0.85, 0.9, 0.95]);
        $pdf->textRight(558, 48, 14, 'CERTIFICADO DE INGRESOS', true, [1, 1, 1]);
        $pdf->textRight(558, 66, 10, date('d/m/Y'), false, [0.85, 0.9, 0.95]);

        $y = 140;
        $y = $pdf->paragraph(54, $y, 504, 10.5,
            'VitaHome certifica que ' . $c['profesional'] . ', identificado(a) con ' . $c['documento']
            . ($c['registro_medico'] ? ', registro profesional ' . $c['registro_medico'] : '')
            . ', prestó servicios profesionales de salud a través de la plataforma en el período comprendido entre el '
            . date('d/m/Y', strtotime($c['desde'])) . ' y el ' . date('d/m/Y', strtotime($c['hasta'])) . ', con el siguiente resumen:') + 24;

        $filas = [
            ['Atenciones liquidadas y pagadas', (string)(int)$c['atenciones']],
            ['Valor facturado a pacientes', '$' . number_format((float)$c['total_facturado'], 0, ',', '.')],
            ['Comisión de plataforma', '$' . number_format((float)$c['total_comision'], 0, ',', '.')],
            ['Honorarios netos girados', '$' . number_format((float)$c['total_honorarios'], 0, ',', '.')],
        ];
        $pdf->rectFill(54, $y - 14, 504, 20 * count($filas) + 16, [0.93, 0.96, 0.99]);
        foreach ($filas as $i => [$label, $valor]) {
            $pdf->text(66, $y + $i * 20, 10, $label, $i === count($filas) - 1, $i === count($filas) - 1 ? $azul : [0.2, 0.2, 0.2]);
            $pdf->textRight(546, $y + $i * 20, 10, $valor, true);
        }
        $y += 20 * count($filas) + 26;

        $y = $pdf->paragraph(54, $y, 504, 9.5,
            'Este certificado se expide a solicitud del interesado como constancia de los honorarios efectivamente '
            . 'dispersados en el período, con destino a trámites tributarios o comerciales. Los valores provienen del '
            . 'libro de liquidaciones de la plataforma.');

        $pdf->line(54, 720, 558, 720);
        $pieY = $pdf->paragraph(54, 736, 504, 8.5,
            'Documento generado electrónicamente por VitaHome a partir del registro de liquidaciones. '
            . 'Verifique su autenticidad con VitaHome.');
        $pdf->text(54, $pieY + 4, 8, 'Generado el ' . date('d/m/Y H:i'), false, $gris);

        return $pdf->output();
    }

    // ── internos ────────────────────────────────────────────

    private function lotePorId(int $loteId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM lotes_dispersion WHERE id = :id");
        $stmt->execute([':id' => $loteId]);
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
