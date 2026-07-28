<?php
/**
 * Vista: Novedades por Resolver — Actas de No Show (Dominio 05 §7, O-2)
 * ============================================================
 * El coordinador determina responsable y desenlace de cada acta.
 * Sin acta resuelta, la cita no puede cerrarse.
 */
$actas = $actas ?? [];
$motivos = $motivos ?? [];
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Novedades por Resolver</h1>
        <p class="text-muted mt-1">Actas de no-show reportadas. Determina el responsable y la resolución de cada caso.</p>
    </div>

    <div class="panel__body">
        <?php if (empty($actas)): ?>
            <div class="empty-state py-8">
                <div class="empty-state__icon"><span class="icon-chip icon-chip--success icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'check-circle', 'size' => 30]) ?></span></div>
                <h3 class="empty-state__title">Sin novedades pendientes</h3>
                <p class="empty-state__desc">Todas las actas de no-show están resueltas.</p>
            </div>
        <?php else: ?>
            <div class="d-flex flex-col gap-4">
                <?php foreach ($actas as $acta): ?>
                <div class="card" style="border-left: 4px solid var(--color-warning); padding: var(--space-4);">
                    <div class="d-flex justify-between flex-wrap gap-2 mb-2">
                        <div>
                            <span class="font-bold text-md text-primary">#<?= \Core\View::e($acta['codigo']) ?></span>
                            <span class="badge badge--no-show ml-2"><?= \Core\View::e($motivos[$acta['motivo']] ?? $acta['motivo']) ?></span>
                            <?php if ($acta['resolucion'] === 'en_disputa'): ?>
                                <span class="badge badge--warning ml-1">En disputa</span>
                            <?php endif; ?>
                        </div>
                        <span class="text-xs text-muted">Reportada: <?= \Core\View::e(substr((string)$acta['reportado_en'], 0, 16)) ?></span>
                    </div>

                    <div class="d-grid gap-2 mb-3 text-sm" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
                        <div><span class="text-secondary">Cita:</span> <?= \Core\View::e($acta['fecha_solicitud']) ?> <?= \Core\View::e(substr((string)$acta['hora_inicio'], 0, 5)) ?> · <?= \Core\View::e($acta['especialidad']) ?></div>
                        <div><span class="text-secondary">Paciente:</span> <?= \Core\View::e($acta['paciente']) ?></div>
                        <div><span class="text-secondary">Profesional:</span> <?= \Core\View::e($acta['profesional'] ?? '—') ?></div>
                        <div><span class="text-secondary">Reportó:</span> <?= \Core\View::e($acta['reportante']) ?> (<?= \Core\View::e($acta['rol_reportante']) ?>)</div>
                    </div>

                    <?php if (!empty($acta['observaciones'])): ?>
                        <p class="text-sm mb-2 p-2 rounded" style="background: var(--gray-50);"><?= nl2br(\Core\View::e($acta['observaciones'])) ?></p>
                    <?php endif; ?>

                    <div class="d-flex flex-wrap items-center gap-3 mb-3 text-sm">
                        <?php if (!empty($acta['evidencia_path'])): ?>
                            <a href="<?= \Core\View::url('coordinador/novedades/evidencia?id=' . (int)$acta['id']) ?>" target="_blank" rel="noopener" class="font-medium" style="color: var(--color-primary); display:inline-flex; align-items:center; gap:4px;">
                                <?= \Core\View::component('icon', ['name' => 'paperclip', 'size' => 14]) ?> Ver evidencia
                            </a>
                        <?php else: ?>
                            <span class="text-muted">Sin evidencia adjunta</span>
                        <?php endif; ?>
                        <?php if ((int)($acta['pago_estado_id'] ?? 0) === 11): ?>
                            <span class="badge badge--pago-verificado">Pago verificado — considerar devolución</span>
                        <?php endif; ?>
                    </div>

                    <!-- Resolución -->
                    <form method="POST" action="<?= \Core\View::url('coordinador/novedades/resolver') ?>"
                          class="d-flex flex-wrap gap-2 items-end p-3 rounded-lg" style="background: var(--gray-50); border: 1px dashed var(--border-color);"
                          onsubmit="return confirm('¿Confirmas la resolución de esta acta? La decisión afecta el estado de la cita.');">
                        <?= \Core\View::csrf() ?>
                        <input type="hidden" name="acta_id" value="<?= (int)$acta['id'] ?>">

                        <div>
                            <label class="form-label text-xs">Responsable</label>
                            <select name="responsable" class="form-select" required>
                                <option value="">Seleccionar…</option>
                                <option value="paciente">Paciente</option>
                                <option value="profesional">Profesional</option>
                                <option value="plataforma">Plataforma</option>
                                <option value="fuerza_mayor">Fuerza mayor</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label text-xs">Resolución</label>
                            <select name="resolucion" class="form-select" required>
                                <option value="">Seleccionar…</option>
                                <option value="reagendada">Reagendar (libera profesional)</option>
                                <option value="cerrada_con_devolucion">Cerrar con devolución</option>
                                <option value="cerrada_sin_devolucion">Cerrar sin devolución</option>
                                <option value="en_disputa">Dejar en disputa</option>
                            </select>
                        </div>
                        <div class="flex-1" style="min-width: 200px;">
                            <label class="form-label text-xs">Comentario</label>
                            <input type="text" name="comentario" class="form-input" maxlength="500" placeholder="Detalle de la decisión (opcional)">
                        </div>
                        <button type="submit" class="btn btn--primary btn--sm">Resolver</button>
                    </form>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
