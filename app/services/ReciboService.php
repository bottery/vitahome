<?php

namespace App\Services;

use Core\Database;
use PDO;

/**
 * VitaHome — Recibos de pago (F-1, dominio 06 §3.5)
 * ============================================================
 * Todo pago Aprobado (11) —o Reembolsado (25), como constancia
 * histórica— genera un recibo PDF descargable: código de pago,
 * solicitud, valores (base/descuento/impuestos/total), método y
 * fecha de aprobación.
 *
 * Es una CONSTANCIA de pago, no una factura (la factura formal es
 * del Billing Service, 06 §6). Billing emite documentos a partir
 * de hechos de Payment: este servicio solo LEE, jamás altera valores.
 */
class ReciboService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Datos del recibo validando pertenencia según el rol.
     * $usuarioId + $esPaciente: un paciente solo descarga recibos
     * de sus propias solicitudes; los roles internos con
     * payments.view_all pasan sin filtro de dueño.
     */
    public function datosRecibo(int $solicitudId, int $usuarioId, bool $soloPropio): ?array
    {
        $sql = "SELECT p.id AS pago_id, p.codigo, p.monto, p.descuento, p.impuestos,
                       p.estado_id AS pago_estado_id, p.fecha_verificacion, p.referencia_pago,
                       s.codigo AS solicitud_codigo, s.fecha_solicitud, s.hora_inicio,
                       e.nombre AS especialidad, m.nombre AS modalidad,
                       mp.nombre AS metodo,
                       CONCAT(u_pac.nombre, ' ', u_pac.apellido) AS paciente,
                       u_pac.email AS paciente_email,
                       CONCAT(u_pac.documento_tipo, ' ', u_pac.documento_numero) AS paciente_documento,
                       CONCAT(u_ver.nombre, ' ', u_ver.apellido) AS verificado_por
                FROM pagos p
                INNER JOIN solicitudes s ON p.solicitud_id = s.id
                INNER JOIN especialidades e ON s.especialidad_id = e.id
                INNER JOIN modalidades m ON s.modalidad_id = m.id
                INNER JOIN pacientes pac ON s.paciente_id = pac.id
                INNER JOIN usuarios u_pac ON pac.usuario_id = u_pac.id
                LEFT JOIN metodos_pago mp ON p.metodo_pago_id = mp.id
                LEFT JOIN usuarios u_ver ON p.verificado_por = u_ver.id
                WHERE p.solicitud_id = :sid"
                . ($soloPropio ? " AND pac.usuario_id = :uid" : "")
                . " ORDER BY p.id DESC LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $params = [':sid' => $solicitudId];
        if ($soloPropio) {
            $params[':uid'] = $usuarioId;
        }
        $stmt->execute($params);
        $recibo = $stmt->fetch(PDO::FETCH_ASSOC);

        // Recibo solo para pagos Verificados (11) o Reembolsados (25)
        if (!$recibo || !in_array((int)$recibo['pago_estado_id'], [11, 25], true)) {
            return null;
        }
        return $recibo;
    }

    /**
     * Genera el PDF del recibo. Devuelve el binario.
     */
    public function generarPdf(array $r): string
    {
        $pdf = new PdfWriter();
        $azul = [0.059, 0.298, 0.506]; // #0F4C81 (marca)
        $gris = [0.45, 0.45, 0.45];

        // Encabezado de marca
        $pdf->rectFill(0, 0, $pdf->pageWidth(), 96, $azul);
        $pdf->text(54, 44, 22, 'VitaHome', true, [1, 1, 1]);
        $pdf->text(54, 62, 10, 'Salud domiciliaria', false, [0.85, 0.9, 0.95]);
        $pdf->textRight(558, 48, 15, 'RECIBO DE PAGO', true, [1, 1, 1]);
        $pdf->textRight(558, 66, 10, $r['codigo'], false, [0.85, 0.9, 0.95]);

        $esReembolsado = (int)$r['pago_estado_id'] === 25;
        $y = 132;

        if ($esReembolsado) {
            $pdf->rectFill(54, $y - 14, 504, 24, [0.99, 0.91, 0.83]);
            $pdf->text(62, $y + 2, 9.5, 'Este pago fue posteriormente REEMBOLSADO. El recibo se conserva como constancia histórica.', true, [0.6, 0.3, 0.05]);
            $y += 34;
        }

        // Datos generales
        $fechaAprob = $r['fecha_verificacion'] ? date('d/m/Y H:i', strtotime($r['fecha_verificacion'])) : '—';
        $filas = [
            ['Fecha de aprobación', $fechaAprob],
            ['Paciente', $r['paciente'] . ($r['paciente_documento'] ? '  ·  ' . $r['paciente_documento'] : '')],
            ['Solicitud', $r['solicitud_codigo']],
            ['Servicio', $r['especialidad'] . ' — ' . $r['modalidad']],
            ['Fecha del servicio', date('d/m/Y', strtotime($r['fecha_solicitud'])) . ($r['hora_inicio'] ? ' ' . substr($r['hora_inicio'], 0, 5) : '')],
            ['Método de pago', $r['metodo'] ?: 'Transferencia bancaria'],
            ['Referencia de transferencia', $r['referencia_pago'] ?: '—'],
            ['Verificado por', $r['verificado_por'] ?: 'Equipo VitaHome'],
        ];

        foreach ($filas as [$label, $valor]) {
            $pdf->text(54, $y, 10, $label, false, $gris);
            $pdf->text(240, $y, 10, (string)$valor, true);
            $y += 22;
        }

        // Valores (snapshot 06 §3.2: base − descuento + impuestos = total)
        $y += 14;
        $pdf->line(54, $y - 10, 558, $y - 10);
        $monto = (float)$r['monto'];
        $descuento = (float)$r['descuento'];
        $impuestos = (float)$r['impuestos'];
        $base = $monto + $descuento - $impuestos;

        $fmt = fn(float $v): string => '$' . number_format($v, 0, ',', '.');
        $valores = [['Valor del servicio', $fmt($base)]];
        if ($descuento > 0) {
            $valores[] = ['Descuento', '-' . $fmt($descuento)];
        }
        if ($impuestos > 0) {
            $valores[] = ['Impuestos', $fmt($impuestos)];
        }
        foreach ($valores as [$label, $valor]) {
            $pdf->text(300, $y, 10, $label, false, $gris);
            $pdf->textRight(558, $y, 10, $valor);
            $y += 20;
        }

        $pdf->rectFill(290, $y - 12, 268, 28, [0.93, 0.96, 0.99]);
        $pdf->text(300, $y + 6, 12, 'TOTAL PAGADO', true, $azul);
        $pdf->textRight(548, $y + 6, 14, $fmt($monto), true, $azul);
        $y += 52;

        // Pie legal
        $pdf->line(54, $y, 558, $y);
        $y += 18;
        $y = $pdf->paragraph(
            54, $y, 504, 8.5,
            'Este documento es una constancia del pago recibido por VitaHome y no constituye factura de venta. '
            . 'Verificación manual de transferencia bancaria conforme a la política de pagos de la plataforma. '
            . 'Documento generado electrónicamente — no requiere firma.'
        );
        $pdf->text(54, $y + 8, 8.5, 'Generado el ' . date('d/m/Y H:i'), false, $gris);

        return $pdf->output();
    }
}
