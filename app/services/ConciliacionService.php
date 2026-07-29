<?php

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — Conciliación bancaria (F-4, 06 §4.1)
 * ============================================================
 * MVP: carga manual del extracto en CSV y cruce contra los pagos
 * aprobados (estados 11 Verificado / 25 Reembolsado):
 *
 *   - Match por referencia (código PAY- del pago o la referencia
 *     bancaria que reportó el paciente) y monto exacto.
 *   - Línea con referencia conocida pero monto distinto → partida
 *     en INVESTIGACIÓN con la diferencia calculada.
 *   - Línea sin pago conocido → partida en INVESTIGACIÓN.
 *   - Las partidas se resuelven con responsable y constancia.
 *
 * Formato CSV esperado (una línea por movimiento):
 *   referencia,monto[,fecha]     — separador coma o punto y coma.
 */
class ConciliacionService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Procesa un extracto CSV y registra la corrida con su cruce.
     */
    public function procesarExtracto(string $nombreArchivo, string $contenidoCsv, int $actorId): array
    {
        $lineas = preg_split('/\r?\n/', trim($contenidoCsv));
        $movimientos = [];
        foreach ($lineas as $i => $linea) {
            $linea = trim($linea);
            if ($linea === '') {
                continue;
            }
            $campos = array_map('trim', preg_split('/[;,]/', $linea));
            // Encabezado opcional
            if ($i === 0 && !is_numeric(str_replace(['.', ',', '$', ' '], '', $campos[1] ?? ''))) {
                continue;
            }
            $referencia = (string)($campos[0] ?? '');
            $monto = (float)str_replace(['$', ' ', ','], '', (string)($campos[1] ?? '0'));
            if ($referencia === '' || $monto <= 0) {
                continue;
            }
            $fecha = isset($campos[2]) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $campos[2]) ? $campos[2] : null;
            $movimientos[] = ['referencia' => mb_substr($referencia, 0, 100), 'monto' => $monto, 'fecha' => $fecha];
        }

        if (empty($movimientos)) {
            return $this->fallo('El extracto no tiene movimientos legibles (formato: referencia,monto[,fecha]).');
        }
        if (count($movimientos) > 2000) {
            return $this->fallo('El extracto supera las 2000 líneas — divídelo por períodos.');
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "INSERT INTO conciliaciones (extracto_nombre, total_lineas, cargado_por) VALUES (:n, :t, :uid)"
            );
            $stmt->execute([':n' => mb_substr($nombreArchivo, 0, 150), ':t' => count($movimientos), ':uid' => $actorId]);
            $conciliacionId = (int)$this->db->lastInsertId();
            $codigo = 'CNC-' . str_pad((string)$conciliacionId, 8, '0', STR_PAD_LEFT);
            $this->db->prepare("UPDATE conciliaciones SET codigo = :c WHERE id = :id")
                ->execute([':c' => $codigo, ':id' => $conciliacionId]);

            $buscarPago = $this->db->prepare(
                "SELECT id, monto, descuento FROM pagos
                 WHERE estado_id IN (11, 25) AND (codigo = :ref OR referencia_pago = :ref2)
                 LIMIT 1"
            );
            $insertar = $this->db->prepare(
                "INSERT INTO conciliacion_partidas
                    (conciliacion_id, referencia, monto, fecha_movimiento, estado, pago_id, diferencia)
                 VALUES (:cid, :ref, :monto, :fecha, :estado, :pago, :dif)"
            );

            $cruzadas = 0;
            $partidas = 0;
            foreach ($movimientos as $mov) {
                $buscarPago->execute([':ref' => $mov['referencia'], ':ref2' => $mov['referencia']]);
                $pago = $buscarPago->fetch(PDO::FETCH_ASSOC);

                $estado = 'investigacion';
                $pagoId = null;
                $diferencia = null;

                if ($pago) {
                    $esperado = (float)$pago['monto'] - (float)$pago['descuento'];
                    $pagoId = (int)$pago['id'];
                    if (abs($esperado - $mov['monto']) < 0.01) {
                        $estado = 'cruzada';
                        $cruzadas++;
                    } else {
                        $diferencia = round($mov['monto'] - $esperado, 2);
                        $partidas++;
                    }
                } else {
                    $partidas++;
                }

                $insertar->execute([
                    ':cid' => $conciliacionId, ':ref' => $mov['referencia'], ':monto' => $mov['monto'],
                    ':fecha' => $mov['fecha'], ':estado' => $estado, ':pago' => $pagoId, ':dif' => $diferencia,
                ]);
            }

            $this->db->prepare(
                "UPDATE conciliaciones SET total_cruzadas = :c, total_partidas = :p WHERE id = :id"
            )->execute([':c' => $cruzadas, ':p' => $partidas, ':id' => $conciliacionId]);

            (new Auditoria())->log($actorId, 'conciliar_extracto', 'conciliaciones', $conciliacionId, null,
                ['codigo' => $codigo, 'lineas' => count($movimientos), 'cruzadas' => $cruzadas, 'partidas' => $partidas],
                $_SERVER['REMOTE_ADDR'] ?? null, null);

            $this->db->commit();
        } catch (\Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('ConciliacionService::procesarExtracto: ' . $e->getMessage());
            return $this->fallo('Error interno al procesar el extracto.');
        }

        return $this->ok(
            "Conciliación {$codigo}: {$cruzadas} cruzada(s), {$partidas} partida(s) en investigación.",
            ['conciliacion_id' => $conciliacionId, 'codigo' => $codigo, 'cruzadas' => $cruzadas, 'partidas' => $partidas]
        );
    }

    /**
     * Resuelve una partida en investigación (con responsable y constancia).
     */
    public function resolverPartida(int $partidaId, string $resolucion, int $actorId): array
    {
        $resolucion = trim($resolucion);
        if (mb_strlen($resolucion) < 10) {
            return $this->fallo('Explica la resolución de la partida (mínimo 10 caracteres).');
        }

        $stmt = $this->db->prepare("SELECT estado, referencia FROM conciliacion_partidas WHERE id = :id");
        $stmt->execute([':id' => $partidaId]);
        $partida = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$partida) {
            return $this->fallo('La partida no existe.');
        }
        if ($partida['estado'] !== 'investigacion') {
            return $this->fallo('Solo las partidas en investigación se resuelven.');
        }

        $this->db->prepare(
            "UPDATE conciliacion_partidas
             SET estado = 'resuelta', responsable_id = :uid, resolucion = :res, fecha_resolucion = NOW()
             WHERE id = :id AND estado = 'investigacion'"
        )->execute([':uid' => $actorId, ':res' => $resolucion, ':id' => $partidaId]);

        (new Auditoria())->log($actorId, 'resolver_partida', 'conciliacion_partidas', $partidaId,
            ['estado' => 'investigacion'], ['estado' => 'resuelta', 'resolucion' => $resolucion],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        return $this->ok("Partida {$partida['referencia']} resuelta.");
    }

    /**
     * Corridas recientes.
     */
    public function listar(int $limit = 20): array
    {
        $limit = max(1, min(60, $limit));
        $stmt = $this->db->query(
            "SELECT c.*, CONCAT(u.nombre, ' ', u.apellido) AS cargado_por_nombre
             FROM conciliaciones c
             INNER JOIN usuarios u ON c.cargado_por = u.id
             ORDER BY c.id DESC LIMIT {$limit}"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Partidas en investigación (todas las corridas).
     */
    public function partidasEnInvestigacion(): array
    {
        $stmt = $this->db->query(
            "SELECT p.*, c.codigo AS conciliacion_codigo, pg.codigo AS pago_codigo
             FROM conciliacion_partidas p
             INNER JOIN conciliaciones c ON p.conciliacion_id = c.id
             LEFT JOIN pagos pg ON p.pago_id = pg.id
             WHERE p.estado = 'investigacion'
             ORDER BY p.id ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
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
