<?php
/**
 * Vista: Reembolsos — Coordinación (F-2, dominio 06 §3.3)
 * ============================================================
 * El coordinador SOLICITA el reembolso de casos con pago verificado
 * (cancelaciones, no-show, error operativo, garantía). El circuito
 * de doble control lo completa el administrador (autoriza + ejecuta).
 */
$reembolsos = $reembolsos ?? [];
$casos      = $casos ?? [];
$origenes   = $origenes ?? [];

$badgeEstado = [
    'solicitado' => ['badge--warning',         'hourglass',    'Solicitado'],
    'autorizado' => ['badge--info',            'check-circle', 'Autorizado'],
    'ejecutado'  => ['badge--pago-verificado', 'send-money',   'Ejecutado'],
    'negado'     => ['badge--danger',          'x-circle',     'Negado'],
];
$labelOrigen = [
    'cancelacion'      => 'Cancelación',
    'no_show'          => 'No show',
    'error_operativo'  => 'Error operativo',
    'garantia'         => 'Garantía',
];
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Reembolsos</h1>
        <p class="text-muted mt-1">Solicita la devolución de pagos verificados. Un administrador la autoriza y ejecuta la transferencia (doble control).</p>
    </div>

    <div class="panel__body d-flex flex-col gap-6">

        <!-- ============ Casos por reembolsar ============ -->
        <div>
            <h2 class="text-lg font-bold mb-3">Casos con devolución por gestionar</h2>
            <?php if (empty($casos)): ?>
                <div class="empty-state py-6">
                    <div class="empty-state__icon"><span class="icon-chip icon-chip--success icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'check-circle', 'size' => 30]) ?></span></div>
                    <h3 class="empty-state__title">Sin devoluciones pendientes</h3>
                    <p class="empty-state__desc">No hay solicitudes canceladas o cerradas con pago verificado sin reembolso en curso.</p>
                </div>
            <?php else: ?>
                <div class="d-flex flex-col gap-4">
                    <?php foreach ($casos as $caso): ?>
                    <div class="card" style="border-left: 4px solid var(--color-warning); padding: var(--space-4);">
                        <div class="d-flex justify-between flex-wrap gap-2 mb-2">
                            <div>
                                <span class="font-bold text-md text-primary">#<?= \Core\View::e($caso['codigo']) ?></span>
                                <span class="badge badge--cancelada ml-2"><?= \Core\View::e($caso['estado']) ?></span>
                            </div>
                            <span class="font-bold">$<?= number_format((float)$caso['monto'], 0, ',', '.') ?></span>
                        </div>
                        <div class="d-grid gap-2 mb-3 text-sm" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
                            <div><span class="text-secondary">Paciente:</span> <?= \Core\View::e($caso['paciente']) ?></div>
                            <div><span class="text-secondary">Fecha del servicio:</span> <?= \Core\View::e($caso['fecha_solicitud']) ?></div>
                            <div><span class="text-secondary">Pago:</span> <?= \Core\View::e($caso['pago_codigo']) ?></div>
                        </div>

                        <form method="POST" action="<?= \Core\View::url('coordinador/reembolsos/solicitar') ?>"
                              class="d-flex flex-wrap gap-2 items-end p-3 rounded-lg" style="background: var(--gray-50); border: 1px dashed var(--border-color);"
                              onsubmit="return confirm('¿Solicitar este reembolso? Quedará pendiente de autorización del administrador.');">
                            <?= \Core\View::csrf() ?>
                            <input type="hidden" name="solicitud_id" value="<?= (int)$caso['id'] ?>">

                            <div>
                                <label class="form-label text-xs">Monto a devolver</label>
                                <input type="number" name="monto" class="form-input" required min="1" step="1"
                                       max="<?= (float)$caso['monto'] ?>" value="<?= (float)$caso['monto'] ?>" style="width: 140px;">
                            </div>
                            <div>
                                <label class="form-label text-xs">Origen</label>
                                <select name="origen" class="form-select" required>
                                    <?php foreach ($origenes as $origen): ?>
                                        <option value="<?= \Core\View::e($origen) ?>"><?= \Core\View::e($labelOrigen[$origen] ?? $origen) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="flex-1" style="min-width: 220px;">
                                <label class="form-label text-xs">Motivo</label>
                                <input type="text" name="motivo" class="form-input" required minlength="10" maxlength="500"
                                       placeholder="Ej.: Cancelación con pago verificado, procede devolución total">
                            </div>
                            <button type="submit" class="btn btn--primary btn--sm"><?= \Core\View::component('icon', ['name' => 'refund', 'size' => 16]) ?> Solicitar reembolso</button>
                        </form>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- ============ Historial del circuito ============ -->
        <div>
            <h2 class="text-lg font-bold mb-3">Circuito de reembolsos</h2>
            <?php if (empty($reembolsos)): ?>
                <p class="text-muted text-sm">Aún no se han solicitado reembolsos.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Solicitud</th>
                                <th>Paciente</th>
                                <th>Monto</th>
                                <th>Origen</th>
                                <th>Estado</th>
                                <th>Solicitó</th>
                                <th>Decidió</th>
                                <th>Detalle</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reembolsos as $r): ?>
                            <?php [$claseBadge, $iconBadge, $textoBadge] = $badgeEstado[$r['estado']] ?? ['badge--secondary', 'info', $r['estado']]; ?>
                            <tr>
                                <td class="font-medium"><?= \Core\View::e($r['solicitud_codigo']) ?></td>
                                <td><?= \Core\View::e($r['paciente']) ?></td>
                                <td class="font-bold">$<?= number_format((float)$r['monto'], 0, ',', '.') ?></td>
                                <td><?= \Core\View::e($labelOrigen[$r['origen']] ?? $r['origen']) ?></td>
                                <td><span class="badge <?= $claseBadge ?>"><?= \Core\View::component('icon', ['name' => $iconBadge, 'size' => 13]) ?> <?= $textoBadge ?></span></td>
                                <td class="text-sm"><?= \Core\View::e($r['solicitante']) ?></td>
                                <td class="text-sm"><?= \Core\View::e($r['autorizador'] ?? '—') ?></td>
                                <td class="text-sm">
                                    <?php if ($r['estado'] === 'negado' && !empty($r['negado_motivo'])): ?>
                                        <?= \Core\View::e($r['negado_motivo']) ?>
                                    <?php elseif ($r['estado'] === 'ejecutado'): ?>
                                        Ref. <?= \Core\View::e($r['referencia_transferencia'] ?? '—') ?>
                                    <?php else: ?>
                                        <?= \Core\View::e($r['motivo']) ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>
