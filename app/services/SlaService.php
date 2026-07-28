<?php

declare(strict_types=1);

namespace App\Services;

/**
 * VitaHome — SLA Monitoring (Dominio 05 §8, Fase O-3)
 * ============================================================
 * Convierte los timestamps del historial en semáforos operativos.
 * Métricas de esta fase (las accionables en la bandeja):
 *   - verificacion_pago: comprobante subido → decisión del coordinador
 *   - asignacion:        pago aprobado → profesional asignado
 *
 * Las citas prioritarias/urgentes corren con SLA reducido
 * (sla_factor_prioritaria / sla_factor_urgente, % del estándar).
 *
 * Niveles: verde (<60%), ambar (60–99%), rojo (>=100% = incumplido).
 */
class SlaService
{
    private ConfigService $config;

    public function __construct()
    {
        $this->config = new ConfigService();
    }

    /**
     * Evalúa el SLA activo de una fila de bandeja.
     *
     * Espera: estado (nombre), pago_estado_id, pago_comprobante,
     * pago_actualizado_en, pendiente_desde, prioridad.
     *
     * @return array{aplica: bool, metrica?: string, consumido_pct?: int, nivel?: string, restante_texto?: string}
     */
    public function evaluar(array $fila): array
    {
        $estado = strtolower((string)($fila['estado'] ?? ''));
        $prioridad = (string)($fila['prioridad'] ?? 'programada');

        // Métrica 1: verificación de pago (comprobante subido, sin decidir)
        if ($estado === 'pago pendiente'
            && (int)($fila['pago_estado_id'] ?? 0) === 10
            && !empty($fila['pago_comprobante'])
            && !empty($fila['pago_actualizado_en'])) {
            $horasSla = $this->horasSla('sla_verificacion_pago_horas', 4, $prioridad);
            return $this->calcular('verificacion_pago', (string)$fila['pago_actualizado_en'], $horasSla);
        }

        // Métrica 2: asignación (pago aprobado, sin profesional)
        if ($estado === 'pendiente' && !empty($fila['pendiente_desde'])) {
            $horasSla = $this->horasSla('sla_asignacion_horas', 8, $prioridad);
            return $this->calcular('asignacion', (string)$fila['pendiente_desde'], $horasSla);
        }

        return ['aplica' => false];
    }

    // ================================================================

    private function horasSla(string $claveConfig, int $default, string $prioridad): float
    {
        $horas = (float)$this->config->getInt($claveConfig, $default);

        if ($prioridad === 'prioritaria') {
            $factor = $this->config->getInt('sla_factor_prioritaria', 50);
            $horas = $horas * $factor / 100;
        } elseif ($prioridad === 'urgente') {
            $factor = $this->config->getInt('sla_factor_urgente', 25);
            $horas = $horas * $factor / 100;
        }

        return max(0.25, $horas);
    }

    private function calcular(string $metrica, string $desde, float $horasSla): array
    {
        $inicio = strtotime($desde);
        if ($inicio === false) {
            return ['aplica' => false];
        }

        $transcurridoH = (time() - $inicio) / 3600;
        $pct = (int)round($transcurridoH / $horasSla * 100);

        $nivel = 'verde';
        if ($pct >= 100) {
            $nivel = 'rojo';
        } elseif ($pct >= 60) {
            $nivel = 'ambar';
        }

        $restanteH = $horasSla - $transcurridoH;
        if ($restanteH >= 0) {
            $restanteTexto = $restanteH >= 1
                ? 'vence en ' . round($restanteH, 1) . ' h'
                : 'vence en ' . max(1, (int)round($restanteH * 60)) . ' min';
        } else {
            $vencidoH = abs($restanteH);
            $restanteTexto = 'vencido hace ' . ($vencidoH >= 1 ? round($vencidoH, 1) . ' h' : (int)round($vencidoH * 60) . ' min');
        }

        return [
            'aplica'         => true,
            'metrica'        => $metrica,
            'consumido_pct'  => max(0, $pct),
            'nivel'          => $nivel,
            'restante_texto' => $restanteTexto,
        ];
    }
}
