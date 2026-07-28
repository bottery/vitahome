<?php
/**
 * Vista: Documentos por Verificar (Coordinador) — PR-2
 * ============================================================
 * Cola de verificación: aprobar o rechazar (con motivo) los
 * documentos subidos por los profesionales.
 */
$documentos = $documentos ?? [];
$tipos = $tipos ?? [];
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Documentos por Verificar</h1>
        <p class="text-muted mt-1">Aprueba o rechaza (con motivo) los soportes subidos por los profesionales.</p>
    </div>

    <div class="panel__body">
        <?php if (empty($documentos)): ?>
            <div class="empty-state py-8">
                <div class="empty-state__icon"><span class="icon-chip icon-chip--success icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'check-circle', 'size' => 30]) ?></span></div>
                <h3 class="empty-state__title">Cola vacía</h3>
                <p class="empty-state__desc">No hay documentos pendientes de verificación.</p>
            </div>
        <?php else: ?>
            <div class="d-flex flex-col gap-4">
                <?php foreach ($documentos as $doc): ?>
                <div class="card" style="border-left: 4px solid var(--color-info); padding: var(--space-4);">
                    <div class="d-flex justify-between flex-wrap gap-2 mb-2">
                        <div>
                            <span class="font-bold text-primary"><?= \Core\View::e($doc['profesional_nombre']) ?></span>
                            <span class="badge badge--info ml-2"><?= \Core\View::e($tipos[$doc['tipo_documento']] ?? $doc['tipo_documento']) ?></span>
                            <?php if ((int)($doc['vencido'] ?? 0) === 1): ?>
                                <span class="badge badge--error ml-1"><?= \Core\View::component('icon', ['name' => 'alert-triangle', 'size' => 13]) ?> Fecha vencida</span>
                            <?php endif; ?>
                        </div>
                        <span class="text-xs text-muted">Subido: <?= \Core\View::e(substr((string)$doc['fecha_creacion'], 0, 16)) ?></span>
                    </div>

                    <div class="d-flex flex-wrap gap-4 mb-3 text-sm">
                        <a href="<?= \Core\View::url('profesional/documentos/archivo?id=' . (int)$doc['id']) ?>" target="_blank" rel="noopener"
                           class="font-medium" style="color: var(--color-primary);">
                            <?= \Core\View::component('icon', ['name' => 'paperclip', 'size' => 14]) ?> Ver documento (<?= \Core\View::e($doc['nombre_archivo']) ?>)
                        </a>
                        <span class="text-secondary">Expedición: <?= \Core\View::e($doc['fecha_expedicion'] ?? '—') ?></span>
                        <span class="text-secondary">Vencimiento: <?= \Core\View::e($doc['fecha_vencimiento'] ?? '—') ?></span>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <form method="POST" action="<?= \Core\View::url('coordinador/documentos/decidir') ?>" style="display:inline;"
                              onsubmit="return confirm('¿Aprobar este documento?');">
                            <?= \Core\View::csrf() ?>
                            <input type="hidden" name="documento_id" value="<?= (int)$doc['id'] ?>">
                            <input type="hidden" name="decision" value="aprobar">
                            <button type="submit" class="btn btn--success btn--sm"><?= \Core\View::component('icon', ['name' => 'check', 'size' => 16]) ?> Aprobar</button>
                        </form>
                        <form method="POST" action="<?= \Core\View::url('coordinador/documentos/decidir') ?>" style="display:inline;"
                              onsubmit="var m = prompt('Motivo del rechazo (se notificará al profesional):'); if (m === null || m.trim() === '') { return false; } this.querySelector('input[name=motivo]').value = m.trim(); return true;">
                            <?= \Core\View::csrf() ?>
                            <input type="hidden" name="documento_id" value="<?= (int)$doc['id'] ?>">
                            <input type="hidden" name="decision" value="rechazar">
                            <input type="hidden" name="motivo" value="">
                            <button type="submit" class="btn btn--outline-error btn--sm">Rechazar</button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
