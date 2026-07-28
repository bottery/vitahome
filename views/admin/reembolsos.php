<?php
/**
 * Vista: Reembolsos — Administración (F-2, dominio 06 §3.3)
 * ============================================================
 * Doble control: aquí el administrador AUTORIZA/NIEGA lo que
 * coordinación solicitó y EJECUTA la transferencia registrando
 * evidencia. Quien solicita jamás autoriza (regla de servidor).
 */
$reembolsos = $reembolsos ?? [];

$badgeEstado = [
    'solicitado' => ['badge--warning',         'hourglass',    'Solicitado'],
    'autorizado' => ['badge--info',            'check-circle', 'Autorizado'],
    'ejecutado'  => ['badge--pago-verificado', 'send-money',   'Ejecutado'],
    'negado'     => ['badge--danger',          'x-circle',     'Negado'],
];
$labelOrigen = [
    'cancelacion'     => 'Cancelación',
    'no_show'         => 'No show',
    'error_operativo' => 'Error operativo',
    'garantia'        => 'Garantía',
];

$pendientes  = array_filter($reembolsos, fn($r) => $r['estado'] === 'solicitado');
$autorizados = array_filter($reembolsos, fn($r) => $r['estado'] === 'autorizado');
$historial   = array_filter($reembolsos, fn($r) => in_array($r['estado'], ['ejecutado', 'negado'], true));
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Reembolsos</h1>
        <p class="text-muted mt-1">Doble control de devoluciones: autoriza lo solicitado por coordinación y ejecuta la transferencia con evidencia.</p>
    </div>

    <div class="panel__body d-flex flex-col gap-6">

        <!-- ============ Por autorizar ============ -->
        <div>
            <h2 class="text-lg font-bold mb-3">Por autorizar (<?= count($pendientes) ?>)</h2>
            <?php if (empty($pendientes)): ?>
                <p class="text-muted text-sm">No hay reembolsos pendientes de autorización.</p>
            <?php else: ?>
                <div class="d-flex flex-col gap-4">
                    <?php foreach ($pendientes as $r): ?>
                    <div class="card" style="border-left: 4px solid var(--color-warning); padding: var(--space-4);">
                        <div class="d-flex justify-between flex-wrap gap-2 mb-2">
                            <div>
                                <span class="font-bold text-md text-primary">#<?= \Core\View::e($r['solicitud_codigo']) ?></span>
                                <span class="badge badge--warning ml-2"><?= \Core\View::e($labelOrigen[$r['origen']] ?? $r['origen']) ?></span>
                            </div>
                            <span class="font-bold text-lg">$<?= number_format((float)$r['monto'], 0, ',', '.') ?></span>
                        </div>
                        <div class="d-grid gap-2 mb-2 text-sm" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
                            <div><span class="text-secondary">Paciente:</span> <?= \Core\View::e($r['paciente']) ?></div>
                            <div><span class="text-secondary">Pago:</span> <?= \Core\View::e($r['pago_codigo']) ?> ($<?= number_format((float)$r['pago_monto'], 0, ',', '.') ?>)</div>
                            <div><span class="text-secondary">Solicitó:</span> <?= \Core\View::e($r['solicitante']) ?> · <?= \Core\View::e(substr((string)$r['fecha_solicitud'], 0, 16)) ?></div>
                        </div>
                        <p class="text-sm mb-3 p-2 rounded" style="background: var(--gray-50);"><?= nl2br(\Core\View::e($r['motivo'])) ?></p>

                        <div class="d-flex flex-wrap gap-2 items-end">
                            <form method="POST" action="<?= \Core\View::url('admin/reembolsos/decidir') ?>"
                                  onsubmit="return confirm('¿Autorizar este reembolso? Luego deberás ejecutar la transferencia y registrar la evidencia.');">
                                <?= \Core\View::csrf() ?>
                                <input type="hidden" name="reembolso_id" value="<?= (int)$r['id'] ?>">
                                <input type="hidden" name="decision" value="autorizar">
                                <button type="submit" class="btn btn--primary btn--sm"><?= \Core\View::component('icon', ['name' => 'check', 'size' => 16]) ?> Autorizar</button>
                            </form>
                            <form method="POST" action="<?= \Core\View::url('admin/reembolsos/decidir') ?>"
                                  class="d-flex gap-2 items-end"
                                  onsubmit="return confirm('¿Negar este reembolso? Se notificará a coordinación con tu motivo.');">
                                <?= \Core\View::csrf() ?>
                                <input type="hidden" name="reembolso_id" value="<?= (int)$r['id'] ?>">
                                <input type="hidden" name="decision" value="negar">
                                <input type="text" name="motivo" class="form-input" required minlength="5" maxlength="500"
                                       placeholder="Motivo de la negación" style="min-width: 220px;">
                                <button type="submit" class="btn btn--danger btn--sm"><?= \Core\View::component('icon', ['name' => 'x', 'size' => 16]) ?> Negar</button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- ============ Por ejecutar ============ -->
        <div>
            <h2 class="text-lg font-bold mb-3">Autorizados — por ejecutar (<?= count($autorizados) ?>)</h2>
            <?php if (empty($autorizados)): ?>
                <p class="text-muted text-sm">No hay reembolsos autorizados en espera de transferencia.</p>
            <?php else: ?>
                <div class="d-flex flex-col gap-4">
                    <?php foreach ($autorizados as $r): ?>
                    <div class="card" style="border-left: 4px solid var(--color-info, #2563eb); padding: var(--space-4);">
                        <div class="d-flex justify-between flex-wrap gap-2 mb-2">
                            <div>
                                <span class="font-bold text-md text-primary">#<?= \Core\View::e($r['solicitud_codigo']) ?></span>
                                <span class="badge badge--info ml-2">Autorizado por <?= \Core\View::e($r['autorizador']) ?></span>
                            </div>
                            <span class="font-bold text-lg">$<?= number_format((float)$r['monto'], 0, ',', '.') ?></span>
                        </div>
                        <div class="text-sm mb-3"><span class="text-secondary">Paciente:</span> <?= \Core\View::e($r['paciente']) ?> · <span class="text-secondary">Pago:</span> <?= \Core\View::e($r['pago_codigo']) ?></div>

                        <form method="POST" action="<?= \Core\View::url('admin/reembolsos/ejecutar') ?>" enctype="multipart/form-data"
                              class="d-flex flex-wrap gap-2 items-end p-3 rounded-lg" style="background: var(--gray-50); border: 1px dashed var(--border-color);"
                              onsubmit="return confirm('¿Confirmas que realizaste la transferencia de devolución? El pago quedará como Reembolsado.');">
                            <?= \Core\View::csrf() ?>
                            <input type="hidden" name="reembolso_id" value="<?= (int)$r['id'] ?>">
                            <div>
                                <label class="form-label text-xs">Referencia de la transferencia</label>
                                <input type="text" name="referencia" class="form-input" required maxlength="100" placeholder="Ej.: TRX-84920" style="min-width: 180px;">
                            </div>
                            <div>
                                <label class="form-label text-xs">Comprobante (JPG, PNG o PDF)</label>
                                <input type="file" name="evidencia" class="form-input" required accept=".jpg,.jpeg,.png,.pdf">
                            </div>
                            <button type="submit" class="btn btn--primary btn--sm"><?= \Core\View::component('icon', ['name' => 'send-money', 'size' => 16]) ?> Registrar ejecución</button>
                        </form>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- ============ Historial ============ -->
        <div>
            <h2 class="text-lg font-bold mb-3">Historial</h2>
            <?php if (empty($historial)): ?>
                <p class="text-muted text-sm">Aún no hay reembolsos ejecutados ni negados.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Solicitud</th>
                                <th>Paciente</th>
                                <th>Monto</th>
                                <th>Estado</th>
                                <th>Decidió</th>
                                <th>Referencia</th>
                                <th>Evidencia</th>
                                <th>Fecha</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historial as $r): ?>
                            <?php [$claseBadge, $iconBadge, $textoBadge] = $badgeEstado[$r['estado']] ?? ['badge--secondary', 'info', $r['estado']]; ?>
                            <tr>
                                <td class="font-medium"><?= \Core\View::e($r['solicitud_codigo']) ?></td>
                                <td><?= \Core\View::e($r['paciente']) ?></td>
                                <td class="font-bold">$<?= number_format((float)$r['monto'], 0, ',', '.') ?></td>
                                <td><span class="badge <?= $claseBadge ?>"><?= \Core\View::component('icon', ['name' => $iconBadge, 'size' => 13]) ?> <?= $textoBadge ?></span></td>
                                <td class="text-sm"><?= \Core\View::e($r['autorizador'] ?? '—') ?></td>
                                <td class="text-sm"><?= \Core\View::e($r['referencia_transferencia'] ?? ($r['negado_motivo'] ?? '—')) ?></td>
                                <td class="text-sm">
                                    <?php if (!empty($r['evidencia'])): ?>
                                        <a href="<?= \Core\View::url('admin/reembolsos/evidencia?id=' . (int)$r['id']) ?>" target="_blank" rel="noopener" style="color: var(--color-primary); display:inline-flex; align-items:center; gap:4px;"><?= \Core\View::component('icon', ['name' => 'paperclip', 'size' => 14]) ?> Ver</a>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                                <td class="text-xs text-muted"><?= \Core\View::e(substr((string)($r['fecha_ejecucion'] ?? $r['fecha_autorizacion'] ?? $r['fecha_solicitud']), 0, 16)) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>
