<?php
/**
 * Vista: Nómina consolidada — lotes de dispersión (F-3)
 * ============================================================
 * Segregación de funciones (06 §4.2): Contabilidad ARMA el lote;
 * el Admin lo APRUEBA y DISPERSA (nunca quien lo armó). Los
 * botones se muestran por permiso; el doble control vive en el
 * servidor.
 */
$lotes = $lotes ?? [];
$detalles = $detalles ?? [];
$puedeCrear = !empty($puede_crear);
$puedeAprobar = !empty($puede_aprobar);
$badgeLote = ['borrador' => 'badge--warning', 'aprobado' => 'badge--info', 'dispersado' => 'badge--success', 'anulado' => 'badge--danger'];
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Nómina consolidada</h1>
        <p class="text-muted mt-1">Lotes de dispersión por período: Contabilidad los arma, el administrador los aprueba y dispersa. La dispersión individual sigue disponible para casos sueltos.</p>
    </div>

    <?php if ($puedeCrear): ?>
    <div class="card p-4 mb-6">
        <h3 class="font-bold mb-3 d-flex" style="align-items:center; gap:.5rem;">
            <span class="icon-chip icon-chip--primary"><?= \Core\View::component('icon', ['name' => 'wallet', 'size' => 16]) ?></span>
            Armar lote del período
        </h3>
        <form method="POST" action="<?= \Core\View::url('contabilidad/lotes/crear') ?>" class="d-flex gap-3" style="align-items:flex-end; flex-wrap:wrap;">
            <?= \Core\View::csrf() ?>
            <div class="form-group mb-0">
                <label class="form-label form-label--required">Desde</label>
                <input class="form-input" type="date" name="periodo_inicio" required value="<?= date('Y-m-01') ?>">
            </div>
            <div class="form-group mb-0">
                <label class="form-label form-label--required">Hasta</label>
                <input class="form-input" type="date" name="periodo_fin" required value="<?= date('Y-m-d') ?>">
            </div>
            <button type="submit" class="btn btn--primary">
                <?= \Core\View::component('icon', ['name' => 'plus', 'size' => 15]) ?> Armar lote (borrador)
            </button>
        </form>
        <p class="text-xs text-muted mt-2 mb-0">Agrupa las liquidaciones pendientes del período que no pertenezcan a otro lote.</p>
    </div>
    <?php endif; ?>

    <?php if (empty($lotes)): ?>
        <div class="empty-state py-8">
            <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'wallet', 'size' => 30]) ?></span></div>
            <h3 class="empty-state__title">Sin lotes</h3>
            <p class="empty-state__desc">Arma el primer lote del período para consolidar la nómina.</p>
        </div>
    <?php else: ?>
        <?php foreach ($lotes as $lote): ?>
        <div class="card p-4 mb-4">
            <div class="d-flex justify-between items-center flex-wrap gap-2">
                <div>
                    <span class="font-bold text-lg"><?= \Core\View::e($lote['codigo']) ?></span>
                    <span class="badge <?= $badgeLote[$lote['estado']] ?? 'badge--info' ?> ml-2"><?= ucfirst(\Core\View::e($lote['estado'])) ?></span>
                    <div class="text-sm text-secondary mt-1">
                        <?= \Core\View::e(date('d/m/Y', strtotime($lote['periodo_inicio']))) ?> – <?= \Core\View::e(date('d/m/Y', strtotime($lote['periodo_fin']))) ?>
                        · <?= (int)$lote['total_liquidaciones'] ?> liquidación(es) · <?= (int)$lote['total_profesionales'] ?> profesional(es)
                        · Armó: <?= \Core\View::e($lote['creado_por_nombre']) ?>
                        <?= $lote['aprobado_por_nombre'] ? '· Aprobó: ' . \Core\View::e($lote['aprobado_por_nombre']) : '' ?>
                    </div>
                </div>
                <div class="text-right">
                    <div class="text-xl font-bold money">$<?= number_format((float)$lote['total'], 0, ',', '.') ?></div>
                    <?php if ($lote['estado'] === 'dispersado'): ?>
                        <div class="text-xs text-muted">Ref: <?= \Core\View::e($lote['referencia'] ?? '') ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!empty($detalles[(int)$lote['id']])): ?>
                <div class="mt-3 p-3 rounded-lg" style="background: var(--gray-50);">
                    <?php foreach ($detalles[(int)$lote['id']] as $fila): ?>
                        <div class="d-flex justify-between text-sm">
                            <span><?= \Core\View::e($fila['profesional']) ?> <span class="text-muted">(<?= (int)$fila['atenciones'] ?> at.)</span></span>
                            <span class="font-medium money">$<?= number_format((float)$fila['total'], 0, ',', '.') ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($puedeAprobar && $lote['estado'] === 'borrador'): ?>
                <form method="POST" action="<?= \Core\View::url('contabilidad/lotes/aprobar') ?>" class="mt-3"
                      onsubmit="return confirm('Aprobar el lote <?= \Core\View::eAttr($lote['codigo']) ?> por $<?= number_format((float)$lote['total'], 0, ',', '.') ?>?');">
                    <?= \Core\View::csrf() ?>
                    <input type="hidden" name="lote_id" value="<?= (int)$lote['id'] ?>">
                    <button type="submit" class="btn btn--primary btn--sm">
                        <?= \Core\View::component('icon', ['name' => 'check', 'size' => 14]) ?> Aprobar lote
                    </button>
                </form>
            <?php elseif ($puedeAprobar && $lote['estado'] === 'aprobado'): ?>
                <form method="POST" action="<?= \Core\View::url('contabilidad/lotes/dispersar') ?>" class="mt-3 d-flex gap-2" style="align-items:flex-end; flex-wrap:wrap;"
                      onsubmit="return confirm('Dispersar el lote: todas sus liquidaciones quedarán PAGADAS. ¿Confirmas el giro?');">
                    <?= \Core\View::csrf() ?>
                    <input type="hidden" name="lote_id" value="<?= (int)$lote['id'] ?>">
                    <div class="form-group mb-0">
                        <label class="form-label text-xs">Referencia bancaria del giro</label>
                        <input class="form-input" type="text" name="referencia" maxlength="100" required placeholder="TRF-2026-...">
                    </div>
                    <button type="submit" class="btn btn--primary btn--sm">
                        <?= \Core\View::component('icon', ['name' => 'send-money', 'size' => 14]) ?> Dispersar
                    </button>
                </form>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
