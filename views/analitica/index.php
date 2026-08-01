<?php
/**
 * VitaHome — A-1: Panel analítico (09 §2)
 * ============================================================
 * Lee EXCLUSIVAMENTE de agregados_diarios. Tarjetas del día +
 * serie de los últimos 14 días por métrica.
 */
$series = $series ?? [];
$puede_refrescar = $puede_refrescar ?? false;

$labels = [
    'solicitudes_creadas'    => 'Solicitudes creadas',
    'atenciones_completadas' => 'Atenciones completadas',
    'cancelaciones'          => 'Cancelaciones',
    'no_shows'               => 'No-shows',
    'reprogramaciones'       => 'Reprogramaciones',
    'ingresos_verificados'   => 'Ingresos verificados (COP)',
    'pagos_aprobados'        => 'Pagos aprobados',
    'reembolsos_ejecutados'  => 'Reembolsos ejecutados',
    'encuestas_respondidas'  => 'Encuestas respondidas',
    'calificacion_promedio'  => 'Calificación promedio',
    'logins_exitosos'        => 'Ingresos a la plataforma',
    'alertas_seguridad'      => 'Alertas de seguridad',
    'incidentes_abiertos'    => 'Incidentes abiertos',
    'eventos_dominio'        => 'Eventos de dominio',
];
$esDinero = fn(string $m) => $m === 'ingresos_verificados';
$hoy = date('Y-m-d');

// Últimos 14 días como columnas (viejo → hoy)
$dias = [];
for ($i = 13; $i >= 0; $i--) {
    $dias[] = date('Y-m-d', strtotime("-{$i} day"));
}
?>

<div class="dashboard-header mb-6 d-flex justify-between items-center flex-wrap gap-4">
    <div>
        <h1 class="text-2xl font-bold text-primary">Analítica</h1>
        <p class="text-muted mt-1">Métricas diarias servidas desde agregados — el detalle vive en cada dominio.</p>
    </div>
    <?php if ($puede_refrescar): ?>
        <form method="POST" action="<?= \Core\View::url('analitica/refrescar') ?>">
            <?= \Core\Csrf::tokenField() ?>
            <button type="submit" class="btn btn--outline-primary">
                <?= \Core\View::component('icon', ['name' => 'repeat', 'size' => 16]) ?> Recalcular hoy
            </button>
        </form>
    <?php endif; ?>
</div>

<?php if (empty($series)): ?>
    <div class="panel"><div class="panel__body">
        <div class="empty-state py-8">
            <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'inbox', 'size' => 30]) ?></span></div>
            <h3 class="empty-state__title">Aún no hay agregados calculados</h3>
            <p class="empty-state__desc">Usa "Recalcular hoy" o espera la corrida nocturna del cron.</p>
        </div>
    </div></div>
<?php else: ?>

    <!-- Tarjetas del día -->
    <div class="d-grid md-gap-6 gap-4 mb-6" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
        <?php foreach (['solicitudes_creadas', 'atenciones_completadas', 'ingresos_verificados', 'incidentes_abiertos'] as $m): ?>
            <?php if (!isset($series[$m])) continue; ?>
            <div class="stat-card">
                <div class="stat-card__content">
                    <div class="stat-card__label"><?= \Core\View::e($labels[$m] ?? $m) ?> (hoy)</div>
                    <div class="stat-card__value money">
                        <?= $esDinero($m)
                            ? '$' . number_format($series[$m][$hoy] ?? 0, 0, ',', '.')
                            : number_format($series[$m][$hoy] ?? 0, $m === 'calificacion_promedio' ? 1 : 0, ',', '.') ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Serie de 14 días -->
    <div class="panel">
        <div class="panel__header">
            <h2 class="text-lg font-semibold text-primary">Últimos 14 días</h2>
        </div>
        <div class="panel__body">
            <div class="table-responsive">
                <table class="users-table" style="font-variant-numeric: tabular-nums;">
                    <thead>
                        <tr>
                            <th>Métrica</th>
                            <?php foreach ($dias as $d): ?>
                                <th class="text-xs" style="text-align:right;"><?= substr($d, 8, 2) ?>/<?= substr($d, 5, 2) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($labels as $metrica => $label): ?>
                            <?php if (!isset($series[$metrica])) continue; ?>
                            <tr>
                                <td class="text-sm font-medium"><?= \Core\View::e($label) ?></td>
                                <?php foreach ($dias as $d): ?>
                                    <?php $v = $series[$metrica][$d] ?? null; ?>
                                    <td class="text-xs" style="text-align:right; <?= $v === null ? 'color: var(--gray-300);' : '' ?>">
                                        <?php if ($v === null): ?>—
                                        <?php elseif ($esDinero($metrica)): ?><?= '$' . number_format($v, 0, ',', '.') ?>
                                        <?php elseif ($metrica === 'calificacion_promedio'): ?><?= number_format($v, 1, ',', '.') ?>
                                        <?php else: ?><?= number_format($v, 0, ',', '.') ?>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="text-xs text-muted mt-3">
                Fuente: <code>agregados_diarios</code> (regla A-1: los KPIs nuevos jamás consultan tablas funcionales).
            </p>
        </div>
    </div>
<?php endif; ?>

<style>
.users-table { width: 100%; border-collapse: collapse; }
.users-table th, .users-table td { padding: .5rem .6rem; text-align: left; border-bottom: 1px solid var(--border-color); }
.users-table th { background: var(--gray-50); font-weight: 600; }
.table-responsive { overflow-x: auto; }
</style>
