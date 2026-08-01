<?php

declare(strict_types=1);

namespace App\Services;

use Core\Database;
use PDO;

/**
 * VitaHome — A-1: Analytics orientado a eventos (09 §2)
 * ============================================================
 * Dos piezas:
 *
 *   1. `eventos_analiticos` — el hecho crudo. Lo puebla el
 *      listener COMODÍN del EventBus (app/events.php): todo
 *      evento de dominio queda como fila append-only, con
 *      dimensiones planas y JAMÁS contenido clínico ni datos
 *      personales (solo IDs y categorías).
 *
 *   2. `agregados_diarios` — la métrica servida. La calcula el
 *      cron nocturno (o el refresco bajo demanda) y es la ÚNICA
 *      fuente de los KPIs nuevos: prohibido crear un KPI nuevo
 *      con query directa a tablas funcionales (09 §2.3).
 */
class AnalyticsService
{
    /** Evento de dominio → dominio analítico. */
    private const DOMINIO_POR_PREFIJO = [
        'Solicitud' => 'operaciones', 'Appointment' => 'operaciones', 'Dispatch' => 'operaciones',
        'Clinical'  => 'clinico',     'Consent' => 'clinico',
        'Payment'   => 'financiero',  'Settlement' => 'financiero', 'Refund' => 'financiero',
        'User'      => 'identidad',   'Login' => 'identidad', 'Password' => 'identidad', 'Email' => 'identidad',
        'Security'  => 'seguridad',   'Integrity' => 'seguridad', 'Compliance' => 'seguridad',
        'Patient'   => 'paciente',
        'Feature'   => 'plataforma',
        'Incident'  => 'operaciones',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Registra un hecho analítico. Nunca lanza: el pipeline
     * analítico JAMÁS rompe el flujo de negocio.
     */
    public function registrar(string $evento, array $payload = []): void
    {
        try {
            $dominio = 'general';
            foreach (self::DOMINIO_POR_PREFIJO as $prefijo => $dom) {
                if (str_starts_with($evento, $prefijo)) {
                    $dominio = $dom;
                    break;
                }
            }

            // Solo dimensiones planas y seguras: IDs y escalares cortos.
            // Nada de contenido libre (motivos, textos, nombres).
            $entidadId = null;
            $dimensiones = [];
            foreach ($payload as $k => $v) {
                if (!is_scalar($v)) {
                    continue;
                }
                if ($entidadId === null && str_ends_with((string)$k, '_id') && is_numeric($v)) {
                    $entidadId = (int)$v;
                }
                if (is_numeric($v) || (is_string($v) && mb_strlen($v) <= 40 && !str_contains($k, 'motivo'))) {
                    $dimensiones[$k] = $v;
                }
            }

            $this->db->prepare(
                "INSERT INTO eventos_analiticos (evento, dominio, entidad_id, dimensiones)
                 VALUES (:evento, :dominio, :entidad, :dim)"
            )->execute([
                ':evento' => mb_substr($evento, 0, 60),
                ':dominio' => $dominio,
                ':entidad' => $entidadId,
                ':dim' => $dimensiones ? json_encode($dimensiones, JSON_UNESCAPED_UNICODE) : null,
            ]);
        } catch (\Throwable $e) {
            error_log('AnalyticsService::registrar: ' . $e->getMessage());
        }
    }

    /**
     * Calcula (o recalcula) los agregados de UN día. Idempotente:
     * UPSERT por (metrica, dimension, fecha). Catálogo inicial 09 §2.2.
     */
    public function agregarDia(?string $fecha = null): array
    {
        $fecha = $fecha ?: date('Y-m-d');
        $metricas = [];

        // ---- Operativas (desde las tablas dueñas, congeladas por día) ----
        $metricas['solicitudes_creadas'] = $this->escalar(
            "SELECT COUNT(*) FROM solicitudes WHERE DATE(fecha_creacion) = :f", $fecha);
        $metricas['atenciones_completadas'] = $this->escalar(
            "SELECT COUNT(*) FROM solicitud_estados WHERE estado_nuevo_id = 8 AND DATE(fecha_creacion) = :f", $fecha);
        $metricas['cancelaciones'] = $this->escalar(
            "SELECT COUNT(*) FROM solicitud_estados WHERE estado_nuevo_id = 9 AND DATE(fecha_creacion) = :f", $fecha);
        $metricas['no_shows'] = $this->escalar(
            "SELECT COUNT(*) FROM actas_no_show WHERE DATE(reportado_en) = :f", $fecha);
        $metricas['reprogramaciones'] = $this->escalar(
            "SELECT COUNT(*) FROM reprogramacion_solicitudes WHERE DATE(fecha_creacion) = :f", $fecha);

        // ---- Financieras (agregadas — el detalle vive en 06) ----
        $metricas['ingresos_verificados'] = $this->escalar(
            "SELECT COALESCE(SUM(monto), 0) FROM pagos WHERE estado_id = 11 AND DATE(fecha_verificacion) = :f", $fecha);
        $metricas['pagos_aprobados'] = $this->escalar(
            "SELECT COUNT(*) FROM pagos WHERE estado_id = 11 AND DATE(fecha_verificacion) = :f", $fecha);
        $metricas['reembolsos_ejecutados'] = $this->escalar(
            "SELECT COUNT(*) FROM reembolsos WHERE estado = 'ejecutado' AND DATE(fecha_ejecucion) = :f", $fecha);

        // ---- Calidad ----
        $metricas['encuestas_respondidas'] = $this->escalar(
            "SELECT COUNT(*) FROM encuestas WHERE estado = 'respondida' AND DATE(fecha_actualizacion) = :f", $fecha);
        $metricas['calificacion_promedio'] = $this->escalar(
            "SELECT COALESCE(AVG(puntuacion_promedio), 0) FROM encuestas WHERE estado = 'respondida' AND DATE(fecha_actualizacion) = :f", $fecha);

        // ---- Identidad / plataforma (desde el hecho analítico crudo) ----
        $metricas['logins_exitosos'] = $this->escalar(
            "SELECT COUNT(*) FROM historial_accesos WHERE tipo = 'login' AND exito = 1 AND DATE(fecha) = :f", $fecha);
        $metricas['alertas_seguridad'] = $this->escalar(
            "SELECT COUNT(*) FROM eventos_seguridad WHERE DATE(fecha) = :f", $fecha);
        $metricas['incidentes_abiertos'] = $this->escalar(
            "SELECT COUNT(*) FROM incidentes WHERE DATE(fecha_creacion) = :f", $fecha);
        $metricas['eventos_dominio'] = $this->escalar(
            "SELECT COUNT(*) FROM eventos_analiticos WHERE DATE(fecha) = :f", $fecha);

        $stmt = $this->db->prepare(
            "INSERT INTO agregados_diarios (metrica, dimension, fecha, valor)
             VALUES (:metrica, '', :fecha, :valor)
             ON DUPLICATE KEY UPDATE valor = VALUES(valor)"
        );
        foreach ($metricas as $metrica => $valor) {
            $stmt->execute([':metrica' => $metrica, ':fecha' => $fecha, ':valor' => $valor]);
        }

        return $metricas;
    }

    /**
     * Serie de los últimos N días POR MÉTRICA — leída SOLO de
     * agregados_diarios (la regla A-1 en acción).
     */
    public function panel(int $dias = 14): array
    {
        $stmt = $this->db->prepare(
            "SELECT metrica, fecha, valor FROM agregados_diarios
             WHERE dimension = '' AND fecha > DATE_SUB(CURDATE(), INTERVAL :dias DAY)
             ORDER BY metrica, fecha"
        );
        $stmt->execute([':dias' => $dias]);

        $series = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $series[$fila['metrica']][$fila['fecha']] = (float)$fila['valor'];
        }
        return $series;
    }

    private function escalar(string $sql, string $fecha): float
    {
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':f' => $fecha]);
            return (float)$stmt->fetchColumn();
        } catch (\Throwable $e) {
            error_log('AnalyticsService::agregarDia métrica falló: ' . $e->getMessage());
            return 0.0;
        }
    }
}
