<?php

/**
 * VitaHome — Runner de trabajos programados
 * ============================================================
 * Dominio 10 §4.1 (heartbeat del Health Check) + jobs de la
 * ruta crítica. Idempotente: puede ejecutarse cada 5-15 minutos.
 *
 * Programación recomendada:
 *   - Hosting compartido (cPanel), cada 15 min:
 *       [asterisco]/15 en el campo de minutos -> php /ruta/scripts/cron.php
 *   - Windows local (Task Scheduler o manual):
 *       C:\xampp\php\php.exe C:\xampp\htdocs\VitaHome\scripts\cron.php
 *
 * Cada job registra su corrida en `cron_jobs` (estado, detalle,
 * duración) — la fuente del heartbeat para el Health Check.
 */

if (!defined('ROOT_PATH')) define('ROOT_PATH', dirname(__DIR__));
if (!defined('CONFIG_PATH')) define('CONFIG_PATH', ROOT_PATH . '/config');
if (!defined('VIEWS_PATH')) define('VIEWS_PATH', ROOT_PATH . '/views');

require_once ROOT_PATH . '/core/Autoloader.php';
\Core\Autoloader::register();
require_once ROOT_PATH . '/app/events.php';

// Zona horaria de la app: los CLI no pasan por Core\App y sin esto PHP
// usa la del php.ini — si difiere de la de MySQL, date() y CURDATE()
// caen en días distintos cerca de medianoche (recordatorios/expiraciones
// dispararían el día equivocado).
date_default_timezone_set((require CONFIG_PATH . '/app.php')['timezone'] ?? 'America/Bogota');

use App\Services\CronJobsService;
use App\Services\FeatureFlagService;

$db = \Core\Database::getInstance();

/**
 * Ejecuta un job registrando resultado y duración en cron_jobs.
 */
function runJob(string $nombre, callable $fn): void
{
    global $db;
    $inicio = microtime(true);

    try {
        $resultado = $fn();
        $estado = $resultado === null ? 'omitido' : 'ok';
        $detalle = $resultado === null ? 'Deshabilitado por feature flag' : json_encode($resultado, JSON_UNESCAPED_UNICODE);
    } catch (\Throwable $e) {
        $estado = 'error';
        $detalle = substr($e->getMessage(), 0, 480);
        error_log("Cron [{$nombre}]: " . $e->getMessage());
    }

    $duracionMs = (int) round((microtime(true) - $inicio) * 1000);

    $stmt = $db->prepare(
        "INSERT INTO cron_jobs (job, ultima_corrida, ultimo_estado, ultimo_detalle, duracion_ms, corridas_total)
         VALUES (:job, NOW(), :estado, :detalle, :dur, 1)
         ON DUPLICATE KEY UPDATE
            ultima_corrida = NOW(), ultimo_estado = VALUES(ultimo_estado),
            ultimo_detalle = VALUES(ultimo_detalle), duracion_ms = VALUES(duracion_ms),
            corridas_total = corridas_total + 1"
    );
    $stmt->execute([':job' => $nombre, ':estado' => $estado, ':detalle' => $detalle, ':dur' => $duracionMs]);

    echo sprintf("[%s] %-22s %-8s %s (%d ms)\n", date('H:i:s'), $nombre, strtoupper($estado), $detalle, $duracionMs);
}

echo "VitaHome cron — " . date('Y-m-d H:i:s') . "\n";

$jobs = new CronJobsService();
$flags = new FeatureFlagService();

// Heartbeat global (para el Health Check)
runJob('heartbeat', fn() => ['vivo' => true]);

// Expiración de pagos sin comprobante (06 §3.4) — gobernado por flag
runJob('pagos.expiracion', function () use ($jobs, $flags) {
    if (!$flags->isEnabled('payments.expiracion')) {
        return null;
    }
    return $jobs->expirarPagos();
});

// Recordatorios de citas de mañana (09 N-4)
runJob('citas.recordatorios', fn() => $jobs->recordatoriosCitas());

// Radar de vencimientos documentales + suspensión automática (PR-3)
runJob('documentos.vencimientos', fn() => $jobs->vencimientosDocumentales());

// Alertas SLA al 80% y 100% (O-3)
runJob('sla.alertas', fn() => $jobs->alertasSla());

// Resumen diario de notificaciones de baja prioridad (N-2)
runJob('notificaciones.resumen', fn() => $jobs->resumenDiarioBajaPrioridad());

/**
 * CO-2: las corridas programadas de compliance van UNA vez al día
 * (el cron corre cada 15 min; cada corrida queda registrada en
 * compliance_corridas y no tiene sentido acumular 96 al día).
 */
function complianceCorrioHoy(string $tipo): bool
{
    global $db;
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM compliance_corridas
         WHERE tipo = :tipo AND ejecutada_por IS NULL AND DATE(ejecutada_en) = CURDATE()"
    );
    $stmt->execute([':tipo' => $tipo]);
    return (int)$stmt->fetchColumn() > 0;
}

// Salas de telemedicina del día (TM-1) — gobernado por flag
runJob('telemedicina.salas', function () use ($flags) {
    if (!$flags->isEnabled('telemedicine.enabled')) {
        return null;
    }
    return (new \App\Services\TelemedicinaService())->sincronizarSalasDelDia();
});

// Cierre automático de entregas de farmacia a las 24h (PH-1) — por flag
runJob('farmacia.entregas', function () use ($flags) {
    if (!$flags->isEnabled('pharmacy.enabled')) {
        return null;
    }
    return (new \App\Services\FarmaciaService())->cierreAutomaticoEntregas();
});

// Agregados analíticos (A-1): hoy siempre fresco + ayer congelado
// (UPSERT idempotente — recalcular no duplica)
runJob('analytics.agregados', function () {
    $srv = new \App\Services\AnalyticsService();
    $srv->agregarDia(date('Y-m-d', strtotime('-1 day')));
    $hoy = $srv->agregarDia();
    return ['metricas' => count($hoy)];
});

// Sesiones inactivas (I-2): higiene del listado "Mis sesiones" —
// una sesión sin actividad más allá de la vida útil queda expirada
runJob('sesiones.expiradas', function () {
    $expiradas = (new \App\Services\SesionService())->expirarInactivas(120);
    return ['expiradas' => $expiradas];
});

// Motor de retención (CO-2) — nunca toca artefactos clínicos ni de auditoría
runJob('compliance.retencion', function () {
    if (complianceCorrioHoy('retencion')) {
        return ['omitido' => 'ya corrió hoy'];
    }
    $r = (new \App\Services\RetencionService())->ejecutar();
    return ['corrida_id' => $r['corrida_id'], 'tocados' => $r['tocados']];
});

// Verificador de integridad (CO-2) — sellos clínicos, consentimientos,
// cierres contables y cadena de auditoría
runJob('compliance.integridad', function () {
    if (complianceCorrioHoy('integridad')) {
        return ['omitido' => 'ya corrió hoy'];
    }
    $r = (new \App\Services\IntegridadService())->verificar();
    return ['corrida_id' => $r['corrida_id'], 'estado' => $r['estado'],
            'verificados' => $r['total'], 'anomalias' => $r['anomalias']];
});

echo "Fin.\n";
exit(0);
