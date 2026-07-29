<?php
/**
 * Vista: Órdenes médicas (Coordinador) — C-4
 * ============================================================
 * Bandeja OPERATIVA: el coordinador programa/ejecuta/cancela
 * órdenes viendo solo metadatos — nunca el contenido clínico
 * completo (04 §5).
 */
$ordenes = $ordenes ?? [];
$tipos = $tipos ?? [];
$badge = ['pendiente' => 'badge--warning', 'programada' => 'badge--info'];
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Órdenes médicas</h1>
        <p class="text-muted mt-1">Gestión operativa de las órdenes emitidas por los profesionales: programar, registrar la ejecución (con resultado) o cancelar con motivo.</p>
    </div>

    <?php if (empty($ordenes)): ?>
        <div class="empty-state py-8">
            <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'clipboard', 'size' => 30]) ?></span></div>
            <h3 class="empty-state__title">Sin órdenes activas</h3>
            <p class="empty-state__desc">Cuando un profesional emita una orden médica, aparecerá aquí para su gestión.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="users-table" style="width:100%;">
                <thead>
                    <tr><th>Orden</th><th>Tipo</th><th>Detalle</th><th>Solicitud</th><th>Paciente</th><th>Profesional</th><th>Estado</th><th>Acciones</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($ordenes as $om): ?>
                    <tr>
                        <td class="font-medium"><?= \Core\View::e($om['codigo']) ?></td>
                        <td class="text-sm"><?= \Core\View::e($tipos[$om['tipo']] ?? $om['tipo']) ?></td>
                        <td class="text-sm" style="max-width:260px;"><?= \Core\View::e($om['detalle']) ?></td>
                        <td class="text-sm"><?= \Core\View::e($om['solicitud_codigo']) ?></td>
                        <td class="text-sm"><?= \Core\View::e($om['paciente']) ?></td>
                        <td class="text-sm"><?= \Core\View::e($om['profesional']) ?></td>
                        <td><span class="badge <?= $badge[$om['estado']] ?? 'badge--info' ?>"><?= ucfirst(\Core\View::e($om['estado'])) ?></span></td>
                        <td>
                            <div class="d-flex gap-2 flex-wrap">
                                <?php if ($om['estado'] === 'pendiente'): ?>
                                    <form method="POST" action="<?= \Core\View::url('coordinador/ordenes/estado') ?>" style="display:inline;">
                                        <?= \Core\View::csrf() ?>
                                        <input type="hidden" name="orden_id" value="<?= (int)$om['id'] ?>">
                                        <input type="hidden" name="estado" value="programada">
                                        <button type="submit" class="btn btn--secondary btn--xs"><?= \Core\View::component('icon', ['name' => 'calendar', 'size' => 13]) ?> Programar</button>
                                    </form>
                                <?php endif; ?>
                                <form method="POST" action="<?= \Core\View::url('coordinador/ordenes/estado') ?>" enctype="multipart/form-data" style="display:inline-flex; gap:.35rem; align-items:center;">
                                    <?= \Core\View::csrf() ?>
                                    <input type="hidden" name="orden_id" value="<?= (int)$om['id'] ?>">
                                    <input type="hidden" name="estado" value="ejecutada">
                                    <input type="file" name="resultado" class="form-control text-xs" style="max-width:160px;" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf">
                                    <button type="submit" class="btn btn--outline-primary btn--xs"><?= \Core\View::component('icon', ['name' => 'check', 'size' => 13]) ?> Ejecutada</button>
                                </form>
                                <form method="POST" action="<?= \Core\View::url('coordinador/ordenes/estado') ?>" style="display:inline;"
                                      onsubmit="var m = prompt('Motivo de la cancelación:'); if (m === null || m.trim() === '') { return false; } this.querySelector('input[name=motivo]').value = m.trim(); return true;">
                                    <?= \Core\View::csrf() ?>
                                    <input type="hidden" name="orden_id" value="<?= (int)$om['id'] ?>">
                                    <input type="hidden" name="estado" value="cancelada">
                                    <input type="hidden" name="motivo" value="">
                                    <button type="submit" class="btn btn--outline-error btn--xs"><?= \Core\View::component('icon', ['name' => 'ban', 'size' => 13]) ?> Cancelar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
