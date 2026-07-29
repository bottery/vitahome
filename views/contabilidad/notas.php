<?php
/**
 * Vista: Notas de ajuste crédito/débito (F-3)
 * ============================================================
 * Doble control (06 §4.1): crea Contabilidad, decide el Admin
 * (nunca la misma persona). Al aprobar, el ajuste entra al ledger
 * como movimiento NUEVO referenciando al original.
 */
$notas = $notas ?? [];
$puedeCrear = !empty($puede_crear);
$puedeDecidir = !empty($puede_decidir);
$badgeNota = ['pendiente' => 'badge--warning', 'aprobada' => 'badge--success', 'rechazada' => 'badge--danger'];
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Notas de ajuste</h1>
        <p class="text-muted mt-1">Créditos y débitos sobre liquidaciones, con doble control: quien crea no decide. El asiento original nunca se toca — el ajuste entra al ledger como movimiento nuevo.</p>
    </div>

    <?php if ($puedeCrear): ?>
    <div class="card p-4 mb-6">
        <h3 class="font-bold mb-3 d-flex" style="align-items:center; gap:.5rem;">
            <span class="icon-chip icon-chip--primary"><?= \Core\View::component('icon', ['name' => 'file-text', 'size' => 16]) ?></span>
            Nueva nota
        </h3>
        <form method="POST" action="<?= \Core\View::url('contabilidad/notas/crear') ?>">
            <?= \Core\View::csrf() ?>
            <div class="d-grid gap-3" style="grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));">
                <div class="form-group mb-0">
                    <label class="form-label form-label--required">Liquidación (ID)</label>
                    <input class="form-input" type="number" name="liquidacion_id" min="1" required placeholder="Ej. 12">
                </div>
                <div class="form-group mb-0">
                    <label class="form-label form-label--required">Tipo</label>
                    <select class="form-select" name="tipo" required>
                        <option value="credito">Crédito (a favor del profesional)</option>
                        <option value="debito">Débito (a cargo del profesional)</option>
                    </select>
                </div>
                <div class="form-group mb-0">
                    <label class="form-label form-label--required">Monto</label>
                    <input class="form-input" type="number" name="monto" min="1" step="0.01" required placeholder="50000">
                </div>
            </div>
            <div class="form-group mt-3">
                <label class="form-label form-label--required">Motivo del ajuste</label>
                <input class="form-input" type="text" name="motivo" maxlength="255" required placeholder="Ej. Reintegro por insumos asumidos por el profesional">
            </div>
            <button type="submit" class="btn btn--primary btn--sm mt-2">
                <?= \Core\View::component('icon', ['name' => 'plus', 'size' => 14]) ?> Crear nota (queda pendiente)
            </button>
        </form>
    </div>
    <?php endif; ?>

    <?php if (empty($notas)): ?>
        <div class="empty-state py-8">
            <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'file-text', 'size' => 30]) ?></span></div>
            <h3 class="empty-state__title">Sin notas de ajuste</h3>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="users-table" style="width:100%;">
                <thead>
                    <tr><th>Nota</th><th>Tipo</th><th>Liquidación</th><th>Monto</th><th>Motivo</th><th>Estado</th><th>Creó / Decidió</th><th>Acciones</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($notas as $n): ?>
                    <tr>
                        <td class="font-medium"><?= \Core\View::e($n['codigo']) ?></td>
                        <td><span class="badge <?= $n['tipo'] === 'credito' ? 'badge--success' : 'badge--warning' ?>"><?= ucfirst(\Core\View::e($n['tipo'])) ?></span></td>
                        <td class="text-sm">#<?= (int)$n['liquidacion_id'] ?> <span class="text-muted">($<?= number_format((float)$n['liquidacion_monto'], 0, ',', '.') ?>)</span></td>
                        <td class="font-medium money">$<?= number_format((float)$n['monto'], 0, ',', '.') ?></td>
                        <td class="text-sm" style="max-width:220px;"><?= \Core\View::e($n['motivo']) ?></td>
                        <td><span class="badge <?= $badgeNota[$n['estado']] ?? 'badge--info' ?>"><?= ucfirst(\Core\View::e($n['estado'])) ?></span></td>
                        <td class="text-xs text-secondary">
                            <?= \Core\View::e($n['creada_por_nombre']) ?>
                            <?= $n['decidida_por_nombre'] ? ' / ' . \Core\View::e($n['decidida_por_nombre']) : '' ?>
                        </td>
                        <td>
                            <?php if ($puedeDecidir && $n['estado'] === 'pendiente'): ?>
                                <div class="d-flex gap-2">
                                    <form method="POST" action="<?= \Core\View::url('contabilidad/notas/decidir') ?>" style="display:inline;"
                                          onsubmit="return confirm('Aprobar la nota: el ajuste entrará al ledger. ¿Confirmas?');">
                                        <?= \Core\View::csrf() ?>
                                        <input type="hidden" name="nota_id" value="<?= (int)$n['id'] ?>">
                                        <input type="hidden" name="decision" value="aprobar">
                                        <button type="submit" class="btn btn--secondary btn--xs"><?= \Core\View::component('icon', ['name' => 'check', 'size' => 13]) ?> Aprobar</button>
                                    </form>
                                    <form method="POST" action="<?= \Core\View::url('contabilidad/notas/decidir') ?>" style="display:inline;"
                                          onsubmit="var m = prompt('Motivo del rechazo:'); if (m === null || m.trim() === '') { return false; } this.querySelector('input[name=motivo]').value = m.trim(); return true;">
                                        <?= \Core\View::csrf() ?>
                                        <input type="hidden" name="nota_id" value="<?= (int)$n['id'] ?>">
                                        <input type="hidden" name="decision" value="rechazar">
                                        <input type="hidden" name="motivo" value="">
                                        <button type="submit" class="btn btn--outline-error btn--xs"><?= \Core\View::component('icon', ['name' => 'x', 'size' => 13]) ?> Rechazar</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
