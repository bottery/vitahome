<?php
/**
 * VitaHome MVP 1.0 — Vista: Panel Financiero (Admin)
 * ============================================================
 * Archivo:     views/admin/finanzas.php
 * Layout:      main.php
 * Descripción: Fiscalización financiera de la plataforma.
 *              100% Solo Lectura (principio de Inmutabilidad).
 *
 * Variables:
 *   $resumen → KPIs globales de dinero
 *   $listado → ['rows' => [...], 'total', 'page', 'pages']
 */

$resumen = $resumen ?? [];
$listado = $listado ?? ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1];

$money = fn($v) => '$' . number_format((float)$v, 0, ',', '.');
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Panel Financiero</h1>
        <p class="text-muted mt-1">Recaudo, liquidaciones y margen de la plataforma. Desde aquí se dispersan los honorarios a los profesionales.</p>
    </div>

    <!-- KPIs de dinero -->
    <div class="d-grid gap-4 mb-8" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
        <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--success"><?= \Core\View::component('icon', ['name' => 'money', 'size' => 24]) ?></div>
            <div class="stat-card__content">
                <div class="stat-card__label">Recaudado (verificado)</div>
                <div class="stat-card__value"><?= $money($resumen['recaudado'] ?? 0) ?></div>
                <div class="text-xs text-muted"><?= (int)($resumen['pagos_verificados'] ?? 0) ?> pagos</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--warning"><?= \Core\View::component('icon', ['name' => 'hourglass', 'size' => 24]) ?></div>
            <div class="stat-card__content">
                <div class="stat-card__label">Por Cobrar</div>
                <div class="stat-card__value"><?= $money($resumen['por_cobrar'] ?? 0) ?></div>
                <div class="text-xs text-muted"><?= (int)($resumen['pagos_pendientes'] ?? 0) ?> pagos pendientes</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--info"><?= \Core\View::component('icon', ['name' => 'wallet', 'size' => 24]) ?></div>
            <div class="stat-card__content">
                <div class="stat-card__label">Margen VitaHome</div>
                <div class="stat-card__value"><?= $money($resumen['margen_vitahome'] ?? 0) ?></div>
                <div class="text-xs text-muted">sobre <?= $money($resumen['facturado'] ?? 0) ?> facturado</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--error"><?= \Core\View::component('icon', ['name' => 'stethoscope', 'size' => 24]) ?></div>
            <div class="stat-card__content">
                <div class="stat-card__label">Honorarios por Pagar</div>
                <div class="stat-card__value"><?= $money($resumen['honorarios_por_pagar'] ?? 0) ?></div>
                <div class="text-xs text-muted"><?= $money($resumen['honorarios_pagados'] ?? 0) ?> ya pagados</div>
            </div>
        </div>
    </div>

    <!-- Tabla por solicitud -->
    <div class="panel">
        <h2 class="text-xl font-semibold text-primary mb-4">Detalle por Solicitud</h2>

        <?php if (empty($listado['rows'])): ?>
            <div class="empty-state py-8">
                <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'inbox', 'size' => 30]) ?></span></div>
                <p class="empty-state__desc">Aún no hay movimientos financieros registrados.</p>
            </div>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table class="finanzas-table">
                    <thead>
                        <tr>
                            <th>Solicitud</th>
                            <th>Fecha</th>
                            <th>Paciente</th>
                            <th>Profesional</th>
                            <th class="num">Tarifa</th>
                            <th class="num">Pagado</th>
                            <th>Estado Pago</th>
                            <th class="num">Honorario</th>
                            <th class="num">Margen VH</th>
                            <th>Liquidación</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($listado['rows'] as $r): ?>
                        <tr>
                            <td>
                                <a href="<?= \Core\View::url('admin/solicitudes/ver?id=' . (int)$r['id']) ?>" class="font-medium text-primary">
                                    <?= \Core\View::e($r['codigo']) ?>
                                </a>
                                <div class="text-xs text-muted"><?= \Core\View::e($r['estado_solicitud']) ?></div>
                            </td>
                            <td><?= \Core\View::e($r['fecha_solicitud']) ?></td>
                            <td><?= \Core\View::e($r['paciente']) ?></td>
                            <td><?= \Core\View::e($r['profesional'] ?? '—') ?></td>
                            <td class="num"><?= $money($r['tarifa']) ?></td>
                            <td class="num"><?= $money($r['pagado']) ?></td>
                            <td>
                                <span class="badge <?= ($r['estado_pago'] ?? '') === 'Verificado' ? 'badge--success' : 'badge--warning' ?>">
                                    <?= \Core\View::e($r['estado_pago'] ?? 'Sin pago') ?>
                                </span>
                            </td>
                            <td class="num"><?= $r['liq_honorario'] !== null ? $money($r['liq_honorario']) : '—' ?></td>
                            <td class="num"><?= $r['liq_margen'] !== null ? $money($r['liq_margen']) : '—' ?></td>
                            <td>
                                <?php if ($r['estado_liquidacion'] === 'pendiente' && !empty($r['liquidacion_id'])): ?>
                                    <form method="POST" action="<?= \Core\View::url('admin/finanzas/liquidacion/pagar') ?>" style="display:inline;"
                                          onsubmit="var ref = prompt('Referencia de la transferencia al profesional (banco / número de transacción):'); if (ref === null || ref.trim() === '') { return false; } this.querySelector('input[name=referencia]').value = ref.trim(); return true;">
                                        <?= \Core\View::csrf() ?>
                                        <input type="hidden" name="liquidacion_id" value="<?= (int)$r['liquidacion_id'] ?>">
                                        <input type="hidden" name="referencia" value="">
                                        <button type="submit" class="btn btn--success btn--sm">Marcar pagada</button>
                                    </form>
                                <?php elseif ($r['estado_liquidacion'] === 'pagada'): ?>
                                    <span class="badge badge--success">Pagada</span>
                                    <?php if (!empty($r['liq_referencia'])): ?>
                                        <div class="text-xs text-muted mt-1">Ref: <?= \Core\View::e($r['liq_referencia']) ?></div>
                                    <?php endif; ?>
                                <?php elseif ($r['estado_liquidacion']): ?>
                                    <span class="badge badge--info"><?= \Core\View::e(ucfirst($r['estado_liquidacion'])) ?></span>
                                <?php else: ?>
                                    <span class="text-muted text-xs">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Paginación -->
            <?php if (($listado['pages'] ?? 1) > 1): ?>
            <div class="d-flex gap-2 mt-4 justify-center">
                <?php for ($p = 1; $p <= $listado['pages']; $p++): ?>
                    <?php if ($p === (int)$listado['page']): ?>
                        <span class="badge badge--primary"><?= $p ?></span>
                    <?php else: ?>
                        <a href="<?= \Core\View::url('admin/finanzas?page=' . $p) ?>" class="badge"><?= $p ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<style>
.finanzas-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.85rem;
}
.finanzas-table th, .finanzas-table td {
    padding: 0.55rem 0.8rem;
    text-align: left;
    border-bottom: 1px solid var(--color-border, #e2e8f0);
    white-space: nowrap;
}
.finanzas-table th {
    color: var(--color-text-muted, #64748b);
    font-size: 0.72rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    background-color: var(--color-bg-light, #f8fafc);
}
.finanzas-table th.num, .finanzas-table td.num { text-align: right; }
.badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 0.72rem;
    font-weight: 600;
}
.badge--success { background: #dcfce7; color: #166534; }
.badge--warning { background: #fef9c3; color: #854d0e; }
.badge--info    { background: #e0f2fe; color: #075985; }
.badge--primary { background: #0F4C81; color: #fff; }
</style>
