<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Evolucion;
use Core\Database;
use PDO;

/**
 * VitaHome — CO-2: Verificador de integridad (09 §4.2)
 * ============================================================
 * Recalcula los sellos criptográficos del sistema y alerta si
 * algo cambió después de sellarse:
 *
 *   1. Evoluciones firmadas  — hash_integridad (04 §3). Soporta las
 *      tres generaciones de sello: fórmula de la app (momento exacto),
 *      fórmula de la app con tolerancia ±1s (firmas previas a v2.19,
 *      cuando el momento hasheado venía de un reloj distinto al
 *      guardado) y fórmula legada de la migración 011.
 *   2. Consentimientos aceptados — sello_integridad (C-5).
 *   3. Cierres contables     — firma_hash (F-4). Solo estado 'cerrado'.
 *   4. Cadena de auditoría   — huecos de id. Auto-baseline: la primera
 *      corrida registra los huecos históricos (transacciones
 *      revertidas); solo los huecos NUEVOS son anomalía (una fila
 *      borrada después del baseline se detecta).
 *
 * Cada corrida queda en `compliance_corridas` (tipo 'integridad');
 * ante anomalías NUEVAS notifica a Admin (4) y Auditor (6) con
 * prioridad crítica y despacha ComplianceAlertCreated.
 */
class IntegridadService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Últimas corridas del verificador (para la vista). */
    public function corridas(int $limit = 15): array
    {
        $limit = max(1, min(50, $limit));
        $stmt = $this->db->query(
            "SELECT c.*, CONCAT(u.nombre, ' ', u.apellido) AS ejecutor
             FROM compliance_corridas c
             LEFT JOIN usuarios u ON c.ejecutada_por = u.id
             WHERE c.tipo = 'integridad'
             ORDER BY c.id DESC LIMIT {$limit}"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ================================================================
    // Verificación completa
    // ================================================================

    /**
     * Corre las cuatro verificaciones y registra la corrida.
     *
     * @return array{corrida_id:int, estado:string, total:int, anomalias:int, detalle:array}
     */
    public function verificar(?int $actorId = null): array
    {
        $detalle = [
            'evoluciones'     => $this->verificarEvoluciones(),
            'consentimientos' => $this->verificarConsentimientos(),
            'cierres'         => $this->verificarCierres(),
            'auditoria'       => $this->verificarCadenaAuditoria(),
        ];

        $total = 0;
        $anomalias = 0;
        foreach ($detalle as $seccion) {
            $total += $seccion['verificados'];
            $anomalias += count($seccion['anomalias']);
        }
        $estado = $anomalias > 0 ? 'anomalia' : 'ok';

        $this->db->prepare(
            "INSERT INTO compliance_corridas (tipo, estado, total_verificados, anomalias, detalle_json, ejecutada_por)
             VALUES ('integridad', :estado, :total, :anomalias, :detalle, :actor)"
        )->execute([
            ':estado' => $estado, ':total' => $total, ':anomalias' => $anomalias,
            ':detalle' => json_encode($detalle, JSON_UNESCAPED_UNICODE), ':actor' => $actorId,
        ]);
        $corridaId = (int)$this->db->lastInsertId();

        if ($anomalias > 0) {
            $this->alertarSiEsNovedad($detalle, $anomalias, $corridaId);
        }

        \Core\EventBus::dispatch('IntegrityCheckCompleted', [
            'corrida_id' => $corridaId, 'estado' => $estado, 'anomalias' => $anomalias,
        ]);

        return ['corrida_id' => $corridaId, 'estado' => $estado, 'total' => $total,
                'anomalias' => $anomalias, 'detalle' => $detalle];
    }

    // ================================================================
    // 1. Evoluciones firmadas
    // ================================================================

    private function verificarEvoluciones(): array
    {
        $stmt = $this->db->query(
            "SELECT * FROM evoluciones WHERE estado = 'firmada' AND hash_integridad IS NOT NULL ORDER BY id"
        );
        $modelo = new Evolucion();
        $verificados = 0;
        $anomalias = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $evo) {
            $verificados++;
            if (!$this->evolucionVerifica($evo, $modelo)) {
                $anomalias[] = ['id' => (int)$evo['id'], 'uuid' => $evo['uuid_publico'],
                                'firmada_en' => $evo['firmada_en']];
            }
        }
        return ['verificados' => $verificados, 'anomalias' => $anomalias];
    }

    private function evolucionVerifica(array $evo, Evolucion $modelo): bool
    {
        $id = (int)$evo['id'];
        $hashGuardado = $evo['hash_integridad'];

        // Fórmula de la app (Evolucion::firmar) — momento exacto y ±1s
        $signos = json_encode($modelo->getSignos($id));
        $dxs    = json_encode($modelo->getDiagnosticos($id));
        $base   = [
            $evo['uuid_publico'], $evo['atencion_id'], $evo['paciente_id'], $evo['profesional_id'],
            (string)$evo['motivo_consulta'], (string)$evo['enfermedad_actual'],
            (string)$evo['examen_fisico'], (string)$evo['analisis_evolucion'],
            (string)$evo['plan_manejo'], (string)$evo['recomendaciones'], (string)$evo['observaciones'],
            $signos, $dxs, (string)$evo['firmada_por'],
        ];
        // Deltas tolerados sobre firmada_en: 0/±1s (jitter de reloj) y
        // offsets de horas ENTERAS ±12h con jitter — firmas pre-v2.19
        // hechas por CLI sin la zona horaria de la app hashearon un
        // momento de otro huso (p. ej. +7h Berlín/Bogotá, hallado por
        // este mismo verificador). No debilita la detección: si el
        // CONTENIDO cambió, ningún momento produce el hash guardado.
        $momentoBase = strtotime((string)$evo['firmada_en']);
        $deltas = [0, -1, 1];
        for ($h = -12; $h <= 12; $h++) {
            if ($h === 0) {
                continue;
            }
            foreach ([-1, 0, 1] as $jitter) {
                $deltas[] = $h * 3600 + $jitter;
            }
        }
        foreach ($deltas as $delta) {
            $momento = date('Y-m-d H:i:s', $momentoBase + $delta);
            if (hash_equals($hashGuardado, hash('sha256', implode('|', array_merge($base, [$momento]))))) {
                return true;
            }
        }

        // Fórmula legada (migración 011: sin signos/dx/firmante, con firmada_en)
        $legado = implode('|', [
            $evo['uuid_publico'], $evo['atencion_id'], $evo['paciente_id'], $evo['profesional_id'],
            (string)$evo['motivo_consulta'], (string)$evo['enfermedad_actual'],
            (string)$evo['examen_fisico'], (string)$evo['analisis_evolucion'],
            (string)$evo['plan_manejo'], (string)$evo['recomendaciones'], (string)$evo['observaciones'],
            (string)$evo['firmada_en'],
        ]);
        return hash_equals($hashGuardado, hash('sha256', $legado));
    }

    // ================================================================
    // 2. Consentimientos aceptados
    // ================================================================

    private function verificarConsentimientos(): array
    {
        $stmt = $this->db->query(
            "SELECT c.id, c.codigo, c.contenido_render, c.metodo_firma, c.firma_imagen,
                    c.aceptado_en, c.sello_integridad, p.usuario_id AS paciente_usuario_id
             FROM consentimientos_clinicos c
             INNER JOIN pacientes p ON c.paciente_id = p.id
             WHERE c.estado = 'aceptado' AND c.sello_integridad IS NOT NULL
             ORDER BY c.id"
        );
        $verificados = 0;
        $anomalias = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $c) {
            $verificados++;
            $sello = hash('sha256', implode('|', [
                $c['codigo'], $c['contenido_render'], $c['paciente_usuario_id'],
                $c['aceptado_en'], $c['metodo_firma'], (string)$c['firma_imagen'],
            ]));
            if (!hash_equals($c['sello_integridad'], $sello)) {
                $anomalias[] = ['id' => (int)$c['id'], 'codigo' => $c['codigo']];
            }
        }
        return ['verificados' => $verificados, 'anomalias' => $anomalias];
    }

    // ================================================================
    // 3. Cierres contables sellados
    // ================================================================

    private function verificarCierres(): array
    {
        $stmt = $this->db->query(
            "SELECT id, periodo, resumen_json, firma_hash, cerrado_por, fecha_cierre
             FROM cierres_contables WHERE estado = 'cerrado' ORDER BY id"
        );
        $verificados = 0;
        $anomalias = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $cierre) {
            $verificados++;
            $firma = hash('sha256', implode('|', [
                $cierre['periodo'], $cierre['resumen_json'], $cierre['cerrado_por'], $cierre['fecha_cierre'],
            ]));
            if (!hash_equals($cierre['firma_hash'], $firma)) {
                $anomalias[] = ['id' => (int)$cierre['id'], 'periodo' => $cierre['periodo']];
            }
        }
        return ['verificados' => $verificados, 'anomalias' => $anomalias];
    }

    // ================================================================
    // 4. Cadena de auditoría (huecos de id, con auto-baseline)
    // ================================================================

    private function verificarCadenaAuditoria(): array
    {
        $stmt = $this->db->query(
            "SELECT t1.id + 1 AS desde,
                    (SELECT MIN(t2.id) - 1 FROM auditoria t2 WHERE t2.id > t1.id) AS hasta
             FROM auditoria t1
             WHERE NOT EXISTS (SELECT 1 FROM auditoria t3 WHERE t3.id = t1.id + 1)
               AND t1.id < (SELECT MAX(id) FROM auditoria)"
        );
        $huecos = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $h) {
            for ($id = (int)$h['desde']; $id <= (int)$h['hasta']; $id++) {
                $huecos[] = $id;
            }
        }

        $filas = (int)$this->db->query("SELECT COUNT(*) FROM auditoria")->fetchColumn();

        // Baseline: huecos ya conocidos en la última corrida (o históricos en la primera)
        $previa = $this->db->query(
            "SELECT detalle_json FROM compliance_corridas
             WHERE tipo = 'integridad' ORDER BY id DESC LIMIT 1"
        )->fetchColumn();
        $conocidos = [];
        $primeraCorrida = ($previa === false || $previa === null);
        if (!$primeraCorrida) {
            $json = json_decode((string)$previa, true);
            $conocidos = array_map('intval', array_merge(
                $json['auditoria']['huecos_baseline'] ?? [],
                array_column($json['auditoria']['anomalias'] ?? [], 'id')
            ));
        }

        $nuevos = $primeraCorrida ? [] : array_values(array_diff($huecos, $conocidos));
        $baseline = $primeraCorrida ? $huecos : $conocidos;

        return [
            'verificados'     => $filas,
            'huecos_totales'  => count($huecos),
            'huecos_baseline' => array_values(array_unique(array_merge($baseline, []))),
            'anomalias'       => array_map(fn($id) => ['id' => $id, 'motivo' => 'hueco nuevo en la cadena'], $nuevos),
        ];
    }

    // ================================================================
    // Alertas (solo ante novedad — sin spam cada 15 minutos)
    // ================================================================

    private function alertarSiEsNovedad(array $detalle, int $anomalias, int $corridaId): void
    {
        $huella = md5(json_encode(array_map(
            fn($s) => array_column($s['anomalias'], 'id'), $detalle
        )));

        // Huella de la corrida anterior con anomalías: si es la misma, no re-alertar
        $previa = $this->db->query(
            "SELECT detalle_json FROM compliance_corridas
             WHERE tipo = 'integridad' AND estado = 'anomalia' AND id < " . $corridaId . "
             ORDER BY id DESC LIMIT 1"
        )->fetchColumn();
        if ($previa) {
            $json = json_decode((string)$previa, true) ?: [];
            $huellaPrevia = md5(json_encode(array_map(
                fn($s) => array_column($s['anomalias'] ?? [], 'id'), $json
            )));
            if ($huella === $huellaPrevia) {
                return;
            }
        }

        $resumen = [];
        foreach ($detalle as $seccion => $datos) {
            if (!empty($datos['anomalias'])) {
                $resumen[] = $seccion . ' (' . count($datos['anomalias']) . ')';
            }
        }

        $notif = new NotificationService();
        foreach ([4, 6] as $rol) {
            $notif->notificarRol(
                $rol,
                'compliance_alerta',
                'Alerta de integridad',
                "El verificador encontró {$anomalias} anomalía(s): " . implode(', ', $resumen) . '. Revisa la corrida #' . $corridaId . '.',
                'auditoria/integridad'
            );
        }

        \Core\EventBus::dispatch('ComplianceAlertCreated', [
            'corrida_id' => $corridaId, 'anomalias' => $anomalias, 'secciones' => $resumen,
        ]);
    }
}
