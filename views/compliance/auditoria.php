<?php
/**
 * Vista: Visor de auditoría (CO-1)
 * ============================================================
 * Audit trail unificado con filtros (usuario, entidad, acción,
 * rango). Solo lectura — Admin y Auditor.
 */
$resultado = $resultado ?? ['filas' => [], 'total' => 0, 'pagina' => 1, 'paginas' => 1];
$filtros = $filtros ?? [];
$catalogos = $catalogos ?? ['tablas' => [], 'acciones' => []];
$qs = http_build_query(array_filter($filtros));
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Visor de auditoría</h1>
        <p class="text-muted mt-1">Registro central de todo el sistema: actor, IP, dispositivo y valores antes/después. <?= number_format((int)$resultado['total'], 0, ',', '.') ?> evento(s) con los filtros actuales.</p>
    </div>

    <!-- Filtros -->
    <form method="GET" action="<?= \Core\View::url('') ?>" class="card p-4 mb-6">
        <input type="hidden" name="route" value="auditoria">
        <div class="d-grid gap-3" style="grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));">
            <div class="form-group mb-0">
                <label class="form-label text-xs">Usuario (nombre o email)</label>
                <input class="form-input" type="text" name="usuario" value="<?= \Core\View::eAttr($filtros['usuario'] ?? '') ?>" placeholder="Buscar actor…">
            </div>
            <div class="form-group mb-0">
                <label class="form-label text-xs">Entidad</label>
                <select class="form-select" name="tabla">
                    <option value="">Todas</option>
                    <?php foreach ($catalogos['tablas'] as $tabla): ?>
                        <option value="<?= \Core\View::eAttr($tabla) ?>" <?= ($filtros['tabla'] ?? '') === $tabla ? 'selected' : '' ?>><?= \Core\View::e($tabla) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group mb-0">
                <label class="form-label text-xs">Acción</label>
                <input class="form-input" type="text" name="accion" list="acciones-conocidas" value="<?= \Core\View::eAttr($filtros['accion'] ?? '') ?>" placeholder="Ej. firmar, aprobar…">
                <datalist id="acciones-conocidas">
                    <?php foreach (array_keys($catalogos['acciones']) as $accion): ?>
                        <option value="<?= \Core\View::eAttr($accion) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
            </div>
            <div class="form-group mb-0">
                <label class="form-label text-xs">Desde</label>
                <input class="form-input" type="date" name="desde" value="<?= \Core\View::eAttr($filtros['desde'] ?? '') ?>">
            </div>
            <div class="form-group mb-0">
                <label class="form-label text-xs">Hasta</label>
                <input class="form-input" type="date" name="hasta" value="<?= \Core\View::eAttr($filtros['hasta'] ?? '') ?>">
            </div>
        </div>
        <div class="d-flex gap-2 mt-3">
            <button type="submit" class="btn btn--primary btn--sm"><?= \Core\View::component('icon', ['name' => 'search', 'size' => 14]) ?> Filtrar</button>
            <a href="<?= \Core\View::url('auditoria') ?>" class="btn btn--secondary btn--sm">Limpiar</a>
        </div>
    </form>

    <?php if (empty($resultado['filas'])): ?>
        <div class="empty-state py-8">
            <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'search', 'size' => 30]) ?></span></div>
            <h3 class="empty-state__title">Sin eventos con esos filtros</h3>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="users-table" style="width:100%;">
                <thead>
                    <tr><th>#</th><th>Fecha</th><th>Actor</th><th>Acción</th><th>Entidad</th><th>IP</th><th>Detalle</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($resultado['filas'] as $a): ?>
                    <tr>
                        <td class="text-xs text-muted"><?= (int)$a['id'] ?></td>
                        <td class="text-sm" style="white-space:nowrap;"><?= \Core\View::e(substr((string)$a['fecha_creacion'], 0, 16)) ?></td>
                        <td class="text-sm">
                            <?= \Core\View::e($a['actor'] ?? 'Sistema') ?>
                            <?php if (!empty($a['actor_email'])): ?><div class="text-xs text-muted"><?= \Core\View::e($a['actor_email']) ?></div><?php endif; ?>
                        </td>
                        <td class="font-medium text-sm"><?= \Core\View::e($a['accion']) ?></td>
                        <td class="text-sm"><?= \Core\View::e($a['tabla_afectada'] ?? '—') ?><?= $a['registro_id'] ? ' #' . (int)$a['registro_id'] : '' ?></td>
                        <td class="text-xs"><?= \Core\View::e($a['ip'] ?? '—') ?></td>
                        <td>
                            <?php if ($a['datos_anteriores'] !== null || $a['datos_nuevos'] !== null): ?>
                                <details>
                                    <summary class="text-xs" style="cursor:pointer; color: var(--color-primary);">Ver cambios</summary>
                                    <div class="text-xs mt-1" style="max-width:340px; word-break:break-all;">
                                        <?php if ($a['datos_anteriores'] !== null): ?>
                                            <div><span class="text-muted">Antes:</span> <?= \Core\View::e(mb_substr((string)$a['datos_anteriores'], 0, 300)) ?></div>
                                        <?php endif; ?>
                                        <?php if ($a['datos_nuevos'] !== null): ?>
                                            <div class="mt-1"><span class="text-muted">Después:</span> <?= \Core\View::e(mb_substr((string)$a['datos_nuevos'], 0, 300)) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($a['user_agent'])): ?>
                                            <div class="mt-1 text-muted">Dispositivo: <?= \Core\View::e(mb_substr((string)$a['user_agent'], 0, 90)) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </details>
                            <?php else: ?>
                                <span class="text-xs text-muted">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ((int)$resultado['paginas'] > 1): ?>
            <div class="d-flex gap-2 mt-4" style="align-items:center; justify-content:center;">
                <?php if ((int)$resultado['pagina'] > 1): ?>
                    <a class="btn btn--secondary btn--sm" href="<?= \Core\View::url('auditoria') . '&' . $qs . '&pagina=' . ((int)$resultado['pagina'] - 1) ?>">
                        <?= \Core\View::component('icon', ['name' => 'arrow-left', 'size' => 14]) ?> Anterior
                    </a>
                <?php endif; ?>
                <span class="text-sm text-muted">Página <?= (int)$resultado['pagina'] ?> de <?= (int)$resultado['paginas'] ?></span>
                <?php if ((int)$resultado['pagina'] < (int)$resultado['paginas']): ?>
                    <a class="btn btn--secondary btn--sm" href="<?= \Core\View::url('auditoria') . '&' . $qs . '&pagina=' . ((int)$resultado['pagina'] + 1) ?>">
                        Siguiente <?= \Core\View::component('icon', ['name' => 'arrow-right', 'size' => 14]) ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
