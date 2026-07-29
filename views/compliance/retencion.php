<?php
/**
 * Vista: Políticas de retención (CO-2)
 * ============================================================
 * Presets legales Colombia: qué se retiene, cuánto tiempo y qué
 * pasa al vencer. Las políticas clínicas y de auditoría están
 * protegidas por diseño (nunca se eliminan). Con
 * compliance.manage_retention se puede ajustar periodo/acción de
 * las políticas editables, sin bajar del piso legal.
 */
$politicas = $politicas ?? [];
$corridas = $corridas ?? [];
$puede_editar = $puede_editar ?? false;
$puede_ejecutar = $puede_ejecutar ?? false;

$accionLabel = [
    'retener_siempre' => 'Retener siempre',
    'archivar'        => 'Archivar al vencer',
    'eliminar_logico' => 'Eliminación lógica',
];
$accionBadge = [
    'retener_siempre' => 'badge--success',
    'archivar'        => 'badge--info',
    'eliminar_logico' => 'badge--warning',
];
?>

<div class="panel">
    <div class="panel__header mb-6 d-flex justify-between items-center flex-wrap gap-3">
        <div>
            <h1 class="text-2xl font-bold text-primary">Políticas de retención</h1>
            <p class="text-muted mt-1">Qué se retiene, por cuánto tiempo y qué pasa al vencer. La historia clínica y la auditoría nunca se eliminan.</p>
        </div>
        <?php if ($puede_ejecutar): ?>
        <form method="POST" action="<?= \Core\View::url('auditoria/verificar') ?>">
            <?= \Core\Csrf::tokenField() ?>
            <button type="submit" class="btn btn--outline-primary btn--sm">
                <?= \Core\View::component('icon', ['name' => 'repeat', 'size' => 14]) ?>
                Correr motor y verificador
            </button>
        </form>
        <?php endif; ?>
    </div>

    <div class="d-grid gap-4 mb-6" style="grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));">
        <?php foreach ($politicas as $p): ?>
        <div class="card p-4">
            <div class="d-flex justify-between items-start gap-2 mb-2">
                <h3 class="font-semibold"><?= \Core\View::e($p['nombre']) ?></h3>
                <span class="badge <?= $accionBadge[$p['accion']] ?? 'badge--info' ?>"><?= $accionLabel[$p['accion']] ?? $p['accion'] ?></span>
            </div>
            <p class="text-sm text-muted mb-2"><?= \Core\View::e($p['descripcion']) ?></p>
            <div class="text-xs text-muted mb-1"><strong>Cubre:</strong> <?= \Core\View::e($p['artefactos']) ?></div>
            <div class="text-xs text-muted mb-3"><strong>Base legal:</strong> <?= \Core\View::e($p['base_legal']) ?></div>

            <div class="d-flex gap-4 items-center flex-wrap">
                <div>
                    <div class="text-lg font-bold">
                        <?= $p['periodo_anios'] === null ? 'Siempre' : (int)$p['periodo_anios'] . ' años' ?>
                    </div>
                    <div class="text-xs text-muted">Periodo<?= $p['minimo_anios'] !== null ? ' (piso legal: ' . (int)$p['minimo_anios'] . ')' : '' ?></div>
                </div>
                <div>
                    <div class="text-lg font-bold"><?= number_format((int)$p['conteo']['total'], 0, ',', '.') ?></div>
                    <div class="text-xs text-muted">Artefactos cubiertos</div>
                </div>
                <div>
                    <div class="text-lg font-bold"><?= number_format((int)$p['conteo']['vencidos'], 0, ',', '.') ?></div>
                    <div class="text-xs text-muted">Vencidos</div>
                </div>
            </div>

            <?php if (!(int)$p['editable']): ?>
                <div class="d-flex items-center gap-2 mt-3 text-xs text-muted">
                    <?= \Core\View::component('icon', ['name' => 'lock', 'size' => 14]) ?>
                    Protegida por ley — no editable
                </div>
            <?php elseif ($puede_editar): ?>
                <form method="POST" action="<?= \Core\View::url('auditoria/retencion/guardar') ?>" class="d-flex gap-2 items-end mt-3 flex-wrap">
                    <?= \Core\Csrf::tokenField() ?>
                    <input type="hidden" name="politica_id" value="<?= (int)$p['id'] ?>">
                    <div>
                        <label class="form-label text-xs">Años</label>
                        <input type="number" name="periodo_anios" class="form-input form-input--sm" style="width:80px;"
                               min="<?= (int)($p['minimo_anios'] ?? 1) ?>" max="50" value="<?= (int)$p['periodo_anios'] ?>" required>
                    </div>
                    <div>
                        <label class="form-label text-xs">Acción al vencer</label>
                        <select name="accion" class="form-select form-select--sm">
                            <option value="archivar" <?= $p['accion'] === 'archivar' ? 'selected' : '' ?>>Archivar</option>
                            <?php if ($p['proteccion'] === 'ninguna'): ?>
                            <option value="eliminar_logico" <?= $p['accion'] === 'eliminar_logico' ? 'selected' : '' ?>>Eliminación lógica</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn--primary btn--sm">Guardar</button>
                </form>
                <?php if (!empty($p['actualizado_en'])): ?>
                    <div class="text-xs text-muted mt-2">Última edición: <?= \Core\View::e(substr((string)$p['actualizado_en'], 0, 16)) ?> por <?= \Core\View::e($p['actualizado_por_nombre'] ?? '—') ?></div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>

    <h2 class="text-lg font-semibold mb-3">Corridas del motor</h2>
    <?php if (empty($corridas)): ?>
        <p class="text-sm text-muted">El motor aún no ha corrido. Corre con el cron diario<?= $puede_ejecutar ? ' o bajo demanda con el botón de arriba' : '' ?>.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="users-table" style="width:100%;">
                <thead>
                    <tr><th>#</th><th>Fecha</th><th>Origen</th><th>Cubiertos</th><th>Tocados</th><th>Detalle</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($corridas as $c): ?>
                    <?php $detalle = json_decode((string)$c['detalle_json'], true) ?: []; ?>
                    <?php $tocados = array_sum(array_column($detalle, 'tocados')); ?>
                    <tr>
                        <td class="font-medium"><?= (int)$c['id'] ?></td>
                        <td class="text-sm"><?= \Core\View::e(substr((string)$c['ejecutada_en'], 0, 16)) ?></td>
                        <td class="text-sm"><?= $c['ejecutada_por'] ? \Core\View::e($c['ejecutor']) : 'Programada (cron)' ?></td>
                        <td class="text-sm"><?= number_format((int)$c['total_verificados'], 0, ',', '.') ?></td>
                        <td class="text-sm"><?= number_format($tocados, 0, ',', '.') ?></td>
                        <td class="text-xs">
                            <details>
                                <summary class="text-muted" style="cursor:pointer;">Por política</summary>
                                <ul class="mt-1" style="list-style:none; padding:0;">
                                    <?php foreach ($detalle as $clave => $d): ?>
                                        <li><?= \Core\View::e($clave) ?>: <?= (int)($d['vencidos'] ?? 0) ?> vencidos, <?= (int)($d['tocados'] ?? 0) ?> tocados</li>
                                    <?php endforeach; ?>
                                </ul>
                            </details>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
