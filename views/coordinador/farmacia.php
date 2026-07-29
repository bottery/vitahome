<?php
/**
 * Vista: Tablero de farmacia del coordinador (PH-1)
 * ============================================================
 * Pedido → validación (fija costos) → preparación → despacho →
 * entrega confirmada. El cobro es contra entrega (el pago tipo
 * farmacia por pasarela es fase futura).
 */
$pedidos = $pedidos ?? [];
$habilitado = $habilitado ?? false;
$estados = $estados ?? [];

$estadoBadge = [
    'pendiente'      => 'badge--warning',
    'validada'       => 'badge--info',
    'en_preparacion' => 'badge--info',
    'en_despacho'    => 'badge--success',
    'entregada'      => 'badge--muted',
    'cancelada'      => 'badge--muted',
    'rechazada'      => 'badge--danger',
];
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Farmacia — pedidos</h1>
        <p class="text-muted mt-1">Pedidos nacidos de fórmulas firmadas. Validar fija los costos; el cobro es contra entrega.</p>
    </div>

    <?php if (!$habilitado): ?>
        <div class="alert alert--warning">La farmacia está apagada (flag <code>pharmacy.enabled</code>).</div>
    <?php endif; ?>

    <?php if (empty($pedidos)): ?>
        <div class="empty-state py-8">
            <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'pill', 'size' => 30]) ?></span></div>
            <h3 class="empty-state__title">Sin pedidos de farmacia</h3>
            <p class="empty-state__text">Cuando un paciente convierta su fórmula en pedido, aparecerá aquí para validación.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="users-table" style="width:100%;">
                <thead>
                    <tr><th>Pedido</th><th>Fórmula</th><th>Paciente</th><th>Farmacia</th><th>Entrega</th><th>Total</th><th>Estado</th><th>Acción</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($pedidos as $p): ?>
                    <tr>
                        <td class="font-medium">
                            <?= \Core\View::e($p['codigo']) ?>
                            <div class="text-xs text-muted"><?= (int)$p['items'] ?> ítem(s)</div>
                        </td>
                        <td class="text-sm"><?= \Core\View::e($p['formula_codigo']) ?></td>
                        <td class="text-sm"><?= \Core\View::e($p['paciente']) ?></td>
                        <td class="text-sm"><?= \Core\View::e($p['farmacia']) ?></td>
                        <td class="text-xs"><?= \Core\View::e(mb_substr((string)$p['direccion_entrega'], 0, 40)) ?></td>
                        <td class="text-sm" style="font-variant-numeric: tabular-nums;">
                            <?= $p['costo_medicamentos'] !== null
                                ? '$' . number_format((float)$p['costo_medicamentos'] + (float)$p['costo_domicilio'], 0, ',', '.')
                                : '—' ?>
                        </td>
                        <td>
                            <span class="badge <?= $estadoBadge[$p['estado']] ?? 'badge--info' ?>"><?= \Core\View::e($estados[$p['estado']] ?? $p['estado']) ?></span>
                            <?php if ($p['estado'] === 'rechazada' && $p['rechazo_motivo']): ?>
                                <div class="text-xs text-muted mt-1"><?= \Core\View::e($p['rechazo_motivo']) ?></div>
                            <?php elseif ($p['estado'] === 'entregada' && $p['confirmada_por']): ?>
                                <div class="text-xs text-muted mt-1">Confirmó: <?= \Core\View::e($p['confirmada_por']) ?></div>
                            <?php elseif ($p['estado'] === 'en_despacho' && $p['responsable_entrega']): ?>
                                <div class="text-xs text-muted mt-1">Con <?= \Core\View::e($p['responsable_entrega']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td style="white-space:nowrap;">
                            <?php if ($p['estado'] === 'pendiente'): ?>
                                <form method="POST" action="<?= \Core\View::url('coordinador/farmacia/validar') ?>" class="d-flex gap-1 items-center">
                                    <?= \Core\Csrf::tokenField() ?>
                                    <input type="hidden" name="pedido_id" value="<?= (int)$p['id'] ?>">
                                    <input type="number" name="costo_medicamentos" class="form-input form-input--sm" style="width:90px;" placeholder="Medic." min="0" step="100" required>
                                    <input type="number" name="costo_domicilio" class="form-input form-input--sm" style="width:80px;" placeholder="Domic." min="0" step="100" required>
                                    <button type="submit" class="btn btn--primary btn--sm">Validar</button>
                                </form>
                                <form method="POST" action="<?= \Core\View::url('coordinador/farmacia/rechazar') ?>" style="display:inline;"
                                      onsubmit="var m = prompt('Motivo del rechazo (orienta al paciente):'); if (!m) return false; this.motivo.value = m; return true;">
                                    <?= \Core\Csrf::tokenField() ?>
                                    <input type="hidden" name="pedido_id" value="<?= (int)$p['id'] ?>">
                                    <input type="hidden" name="motivo" value="">
                                    <button type="submit" class="btn btn--outline-error btn--sm mt-1">Rechazar</button>
                                </form>
                            <?php elseif ($p['estado'] === 'validada'): ?>
                                <form method="POST" action="<?= \Core\View::url('coordinador/farmacia/preparar') ?>" style="display:inline;">
                                    <?= \Core\Csrf::tokenField() ?>
                                    <input type="hidden" name="pedido_id" value="<?= (int)$p['id'] ?>">
                                    <button type="submit" class="btn btn--primary btn--sm">A preparación</button>
                                </form>
                            <?php elseif ($p['estado'] === 'en_preparacion'): ?>
                                <form method="POST" action="<?= \Core\View::url('coordinador/farmacia/despachar') ?>" class="d-flex gap-1 items-center">
                                    <?= \Core\Csrf::tokenField() ?>
                                    <input type="hidden" name="pedido_id" value="<?= (int)$p['id'] ?>">
                                    <input type="text" name="responsable" class="form-input form-input--sm" style="width:130px;" placeholder="Repartidor" required>
                                    <button type="submit" class="btn btn--primary btn--sm">Despachar</button>
                                </form>
                            <?php elseif ($p['estado'] === 'en_despacho'): ?>
                                <form method="POST" action="<?= \Core\View::url('coordinador/farmacia/entregar') ?>" style="display:inline;">
                                    <?= \Core\Csrf::tokenField() ?>
                                    <input type="hidden" name="pedido_id" value="<?= (int)$p['id'] ?>">
                                    <button type="submit" class="btn btn--success btn--sm">Marcar entregado</button>
                                </form>
                            <?php else: ?>
                                <span class="text-xs text-muted">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
