<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Auditoria;
use Core\Database;
use PDO;

/**
 * VitaHome — CO-2: Motor de retención (09 §4.2)
 * ============================================================
 * Aplica las políticas de `politicas_retencion` con presets
 * legales Colombia. Reglas duras, por diseño:
 *
 *   - Los artefactos con proteccion 'clinico' o 'auditoria' JAMÁS
 *     se eliminan (ni lógica ni físicamente), sin importar cómo
 *     esté configurada la política.
 *   - 'archivar' cuenta candidatos vencidos (el archivado físico
 *     a almacenamiento frío es fase futura) — nunca destruye.
 *   - 'eliminar_logico' solo aplica a logs técnicos: notificaciones
 *     in-app leídas (se marca eliminada_en) y correos enviados
 *     (se purga el cuerpo, el rastro queda).
 *
 * Cada corrida queda en `compliance_corridas` (tipo 'retencion').
 */
class RetencionService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ================================================================
    // Consulta
    // ================================================================

    /** Políticas con el conteo vivo de artefactos cubiertos y vencidos. */
    public function politicas(): array
    {
        $stmt = $this->db->query(
            "SELECT p.*, CONCAT(u.nombre, ' ', u.apellido) AS actualizado_por_nombre
             FROM politicas_retencion p
             LEFT JOIN usuarios u ON p.actualizado_por = u.id
             ORDER BY p.id"
        );
        $politicas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($politicas as &$p) {
            $p['conteo'] = $this->conteoPolitica($p);
        }
        return $politicas;
    }

    /** Últimas corridas del motor (para la vista). */
    public function corridas(int $limit = 10): array
    {
        $limit = max(1, min(50, $limit));
        $stmt = $this->db->query(
            "SELECT c.*, CONCAT(u.nombre, ' ', u.apellido) AS ejecutor
             FROM compliance_corridas c
             LEFT JOIN usuarios u ON c.ejecutada_por = u.id
             WHERE c.tipo = 'retencion'
             ORDER BY c.id DESC LIMIT {$limit}"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Conteo de artefactos cubiertos/vencidos por política.
     * Vencido = más antiguo que el periodo (para retener_siempre no existe).
     */
    private function conteoPolitica(array $p): array
    {
        $anios = $p['periodo_anios'] !== null ? (int)$p['periodo_anios'] : null;

        $fuentes = match ($p['clave']) {
            'historia_clinica' => [
                ['evoluciones', 'creada_en', "estado = 'firmada'"],
                ['prescripciones', 'fecha_emision', '1=1'],
                ['ordenes_medicas', 'fecha_emision', '1=1'],
                ['incapacidades', 'fecha_emision', '1=1'],
            ],
            'consentimientos' => [['consentimientos_clinicos', 'fecha_creacion', "estado = 'aceptado'"]],
            'financieros' => [
                ['pagos', 'fecha_creacion', '1=1'],
                ['liquidaciones', 'fecha_creacion', '1=1'],
                ['reembolsos', 'fecha_solicitud', '1=1'],
            ],
            'auditoria' => [
                ['auditoria', 'fecha_creacion', '1=1'],
                ['accesos_clinicos', 'fecha', '1=1'],
            ],
            'logs_tecnicos' => [
                ['notificaciones', 'fecha_creacion', 'eliminada_en IS NULL'],
                ['notificaciones_email', 'fecha_creacion', 'eliminada_en IS NULL'],
            ],
            default => [],
        };

        $total = 0;
        $vencidos = 0;
        foreach ($fuentes as [$tabla, $columna, $where]) {
            try {
                $total += (int)$this->db->query("SELECT COUNT(*) FROM {$tabla} WHERE {$where}")->fetchColumn();
                if ($anios !== null) {
                    $vencidos += (int)$this->db->query(
                        "SELECT COUNT(*) FROM {$tabla} WHERE {$where}
                         AND {$columna} < DATE_SUB(NOW(), INTERVAL {$anios} YEAR)"
                    )->fetchColumn();
                }
            } catch (\Exception $e) {
                error_log("RetencionService::conteoPolitica [{$tabla}]: " . $e->getMessage());
            }
        }
        return ['total' => $total, 'vencidos' => $vencidos];
    }

    // ================================================================
    // Edición (compliance.manage_retention)
    // ================================================================

    /**
     * Edita periodo/acción de una política editable, respetando el piso
     * legal (minimo_anios) y las protecciones clínico/auditoría.
     */
    public function editar(int $politicaId, ?int $periodoAnios, string $accion, int $actorId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM politicas_retencion WHERE id = :id");
        $stmt->execute([':id' => $politicaId]);
        $p = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$p) {
            return $this->fallo('La política no existe.');
        }
        if (!(int)$p['editable']) {
            return $this->fallo("La política \"{$p['nombre']}\" está protegida por ley y no se puede editar.");
        }
        if (!in_array($accion, ['archivar', 'eliminar_logico'], true)) {
            return $this->fallo('Acción inválida.');
        }
        if ($p['proteccion'] !== 'ninguna' && $accion === 'eliminar_logico') {
            return $this->fallo('Los artefactos clínicos y de auditoría nunca se eliminan.');
        }
        $minimo = $p['minimo_anios'] !== null ? (int)$p['minimo_anios'] : 1;
        if ($periodoAnios === null || $periodoAnios < $minimo) {
            return $this->fallo("El periodo no puede bajar del piso legal de {$minimo} año(s).");
        }
        if ($periodoAnios > 50) {
            return $this->fallo('El periodo máximo configurable es de 50 años.');
        }

        $this->db->prepare(
            "UPDATE politicas_retencion
             SET periodo_anios = :anios, accion = :accion, actualizado_por = :actor, actualizado_en = NOW()
             WHERE id = :id"
        )->execute([':anios' => $periodoAnios, ':accion' => $accion, ':actor' => $actorId, ':id' => $politicaId]);

        (new Auditoria())->log($actorId, 'editar_politica_retencion', 'politicas_retencion', $politicaId,
            ['periodo_anios' => $p['periodo_anios'], 'accion' => $p['accion']],
            ['periodo_anios' => $periodoAnios, 'accion' => $accion],
            $_SERVER['REMOTE_ADDR'] ?? null, null);

        \Core\EventBus::dispatch('PolicyChanged', ['politica' => $p['clave'], 'periodo_anios' => $periodoAnios, 'accion' => $accion]);

        return $this->ok("Política \"{$p['nombre']}\" actualizada: {$periodoAnios} años, acción {$accion}.");
    }

    // ================================================================
    // Motor (cron o compliance.run_checks)
    // ================================================================

    /**
     * Corre el motor: por política, cuenta candidatos vencidos y aplica
     * la acción permitida. Idempotente — puede correr cada 15 minutos.
     *
     * @return array{corrida_id:int, politicas:array<string,mixed>}
     */
    public function ejecutar(?int $actorId = null): array
    {
        $detalle = [];

        $stmt = $this->db->query("SELECT * FROM politicas_retencion ORDER BY id");
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
            $conteo = $this->conteoPolitica($p);
            $resultado = [
                'accion'     => $p['accion'],
                'cubiertos'  => $conteo['total'],
                'vencidos'   => $conteo['vencidos'],
                'tocados'    => 0,
            ];

            // Protección dura: clínico/auditoría jamás se tocan
            if ($p['proteccion'] !== 'ninguna' || $p['accion'] !== 'eliminar_logico') {
                $detalle[$p['clave']] = $resultado;
                continue;
            }

            // eliminar_logico (solo logs técnicos)
            if ($p['clave'] === 'logs_tecnicos' && $p['periodo_anios'] !== null) {
                $anios = (int)$p['periodo_anios'];

                // Notificaciones in-app: solo las YA leídas vencidas
                $n1 = $this->db->prepare(
                    "UPDATE notificaciones SET eliminada_en = NOW()
                     WHERE eliminada_en IS NULL AND leida = 1
                       AND fecha_creacion < DATE_SUB(NOW(), INTERVAL :anios YEAR)"
                );
                $n1->execute([':anios' => $anios]);
                $resultado['tocados'] += $n1->rowCount();

                // Correos: se purga el cuerpo, el rastro queda
                $n2 = $this->db->prepare(
                    "UPDATE notificaciones_email
                     SET cuerpo = '[purgado por política de retención]', eliminada_en = NOW()
                     WHERE eliminada_en IS NULL
                       AND fecha_creacion < DATE_SUB(NOW(), INTERVAL :anios YEAR)"
                );
                $n2->execute([':anios' => $anios]);
                $resultado['tocados'] += $n2->rowCount();
            }

            $detalle[$p['clave']] = $resultado;
        }

        $totalTocados = array_sum(array_column($detalle, 'tocados'));
        $this->db->prepare(
            "INSERT INTO compliance_corridas (tipo, estado, total_verificados, anomalias, detalle_json, ejecutada_por)
             VALUES ('retencion', 'ok', :total, 0, :detalle, :actor)"
        )->execute([
            ':total'   => array_sum(array_column($detalle, 'cubiertos')),
            ':detalle' => json_encode($detalle, JSON_UNESCAPED_UNICODE),
            ':actor'   => $actorId,
        ]);
        $corridaId = (int)$this->db->lastInsertId();

        return ['corrida_id' => $corridaId, 'tocados' => $totalTocados, 'politicas' => $detalle];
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
