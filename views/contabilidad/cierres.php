<?php
/**
 * Vista: Cierres contables (F-4)
 * ============================================================
 * Cierre mensual con congelamiento y firma. La reapertura es
 * excepcional y exclusiva del Superadmin (closings.reopen).
 */
$cierres = $cierres ?? [];
$mesAnterior = $mes_anterior ?? date('Y-m', strtotime('first day of last month'));
$preview = $preview ?? [];
$puedeReabrir = !empty($puede_reabrir);
$fmt = fn($v) => '$' . number_format((float)$v, 0, ',', '.');
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Cierres contables</h1>
        <p class="text-muted mt-1">El cierre congela el mes: el resumen queda sellado con firma de integridad y ningún hecho del período se reescribe — las correcciones van hacia adelante (reembolsos, notas).</p>
    </div>

    <!-- Cerrar el mes anterior -->
    <div class="card p-4 mb-6">
        <h3 class="font-bold mb-3 d-flex" style="align-items:center; gap:.5rem;">
            <span class="icon-chip icon-chip--primary"><?= \Core\View::component('icon', ['name' => 'lock', 'size' => 16]) ?></span>
            Cerrar período
        </h3>
        <?php if (!empty($preview)): ?>
        <div class="d-grid gap-3 mb-4" style="grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));">
            <div class="p-3 rounded-lg" style="background: var(--gray-50);">
                <div class="text-xs text-muted">Ingresos (<?= (int)$preview['ingresos_pagos'] ?> pagos)</div>
                <div class="text-lg font-bold money"><?= $fmt($preview['ingresos_total']) ?></div>
            </div>
            <div class="p-3 rounded-lg" style="background: var(--gray-50);">
                <div class="text-xs text-muted">Comisiones</div>
                <div class="text-lg font-bold money"><?= $fmt($preview['comisiones']) ?></div>
            </div>
            <div class="p-3 rounded-lg" style="background: var(--gray-50);">
                <div class="text-xs text-muted">Honorarios</div>
                <div class="text-lg font-bold money"><?= $fmt($preview['honorarios']) ?></div>
            </div>
            <div class="p-3 rounded-lg" style="background: var(--gray-50);">
                <div class="text-xs text-muted">Reembolsos (<?= (int)$preview['reembolsos'] ?>)</div>
                <div class="text-lg font-bold money"><?= $fmt($preview['reembolsos_total']) ?></div>
            </div>
        </div>
        <?php endif; ?>
        <form method="POST" action="<?= \Core\View::url('contabilidad/cierres/cerrar') ?>" class="d-flex gap-3" style="align-items:flex-end; flex-wrap:wrap;"
              onsubmit="return confirm('Cerrar el período ' + this.querySelector('input[name=periodo]').value + ': queda CONGELADO y sellado. ¿Confirmas?');">
            <?= \Core\View::csrf() ?>
            <div class="form-group mb-0">
                <label class="form-label form-label--required">Período (AAAA-MM)</label>
                <input class="form-input" type="month" name="periodo" required value="<?= \Core\View::eAttr($mesAnterior) ?>" max="<?= date('Y-m', strtotime('first day of last month')) ?>">
            </div>
            <button type="submit" class="btn btn--primary">
                <?= \Core\View::component('icon', ['name' => 'lock', 'size' => 15]) ?> Cerrar y sellar
            </button>
        </form>
        <p class="text-xs text-muted mt-2 mb-0">Solo meses ya terminados. La vista previa corresponde a <?= \Core\View::e($mesAnterior) ?>.</p>
    </div>

    <!-- Historial de cierres -->
    <?php if (empty($cierres)): ?>
        <div class="empty-state py-8">
            <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'lock', 'size' => 30]) ?></span></div>
            <h3 class="empty-state__title">Sin cierres registrados</h3>
        </div>
    <?php else: ?>
        <?php foreach ($cierres as $c): $r = $c['resumen']; ?>
        <div class="card p-4 mb-4">
            <div class="d-flex justify-between items-center flex-wrap gap-2">
                <div>
                    <span class="font-bold text-lg"><?= \Core\View::e($c['periodo']) ?></span>
                    <?php if ($c['estado'] === 'cerrado'): ?>
                        <span class="badge badge--success ml-2"><?= \Core\View::component('icon', ['name' => 'lock', 'size' => 12]) ?> Cerrado</span>
                    <?php else: ?>
                        <span class="badge badge--warning ml-2"><?= \Core\View::component('icon', ['name' => 'alert-triangle', 'size' => 12]) ?> Reabierto</span>
                    <?php endif; ?>
                    <div class="text-xs text-muted mt-1">
                        Cerró: <?= \Core\View::e($c['cerrado_por_nombre']) ?> · <?= \Core\View::e(substr((string)$c['fecha_cierre'], 0, 16)) ?>
                        · Firma: <span style="font-family:monospace;"><?= \Core\View::e(substr((string)$c['firma_hash'], 0, 20)) ?>…</span>
                    </div>
                    <?php if ($c['estado'] === 'reabierto'): ?>
                        <div class="text-xs mt-1" style="color: var(--color-warning-dark);">Reapertura: <?= \Core\View::e($c['reapertura_motivo'] ?? '') ?></div>
                    <?php endif; ?>
                </div>
                <div class="text-right text-sm">
                    <div>Ingresos: <span class="font-bold money"><?= $fmt($r['ingresos_total'] ?? 0) ?></span></div>
                    <div class="text-muted">Honorarios: <?= $fmt($r['honorarios'] ?? 0) ?> · Comisión: <?= $fmt($r['comisiones'] ?? 0) ?> · Reembolsos: <?= $fmt($r['reembolsos_total'] ?? 0) ?></div>
                </div>
            </div>

            <?php if ($puedeReabrir && $c['estado'] === 'cerrado'): ?>
                <form method="POST" action="<?= \Core\View::url('contabilidad/cierres/reabrir') ?>" class="mt-3"
                      onsubmit="var m = prompt('REAPERTURA EXCEPCIONAL — motivo detallado (queda auditado):'); if (m === null || m.trim().length < 10) { alert('El motivo es obligatorio (mínimo 10 caracteres).'); return false; } this.querySelector('input[name=motivo]').value = m.trim(); return true;">
                    <?= \Core\View::csrf() ?>
                    <input type="hidden" name="cierre_id" value="<?= (int)$c['id'] ?>">
                    <input type="hidden" name="motivo" value="">
                    <button type="submit" class="btn btn--outline-error btn--xs">
                        <?= \Core\View::component('icon', ['name' => 'key', 'size' => 13]) ?> Reabrir (excepcional)
                    </button>
                </form>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
