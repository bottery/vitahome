<?php
/**
 * Vista: Inventario de consentimientos (CO-1)
 * ============================================================
 * Consolidado de consentimientos clínicos (C-5): qué aceptó cada
 * paciente, qué versión de plantilla, cuándo y con qué método.
 * (Los consentimientos generales del dominio 02 se suman cuando
 * esa fase se implemente.)
 */
$inventario = $inventario ?? ['filas' => [], 'resumen' => []];
$tipos = $tipos ?? [];
$generales = $generales ?? ['filas' => [], 'vigentes' => []];
$tipos_generales = $tipos_generales ?? [];
$badge = ['pendiente' => 'badge--warning', 'aceptado' => 'badge--success', 'anulado' => 'badge--danger'];
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Inventario de consentimientos</h1>
        <p class="text-muted mt-1">Qué aceptó cada paciente, con qué versión de plantilla y qué método de firma.</p>
    </div>

    <!-- P-3: consentimientos GENERALES (términos, datos, comunicaciones) -->
    <h2 class="text-lg font-semibold mb-2">Generales (términos, datos, comunicaciones)</h2>
    <div class="table-responsive mb-6">
        <table class="users-table" style="width:100%;">
            <thead><tr><th>Tipo</th><th>Versión</th><th>Aceptaciones</th><th>Vigencia</th></tr></thead>
            <tbody>
                <?php foreach (($generales['filas'] ?? []) as $g): ?>
                <tr>
                    <td class="text-sm"><?= \Core\View::e($tipos_generales[$g['tipo']] ?? $g['tipo']) ?></td>
                    <td class="text-sm">v<?= (int)$g['version'] ?></td>
                    <td class="text-sm"><?= (int)$g['aceptaciones'] ?></td>
                    <td>
                        <?php if ((int)($generales['vigentes'][$g['tipo']] ?? 0) === (int)$g['version']): ?>
                            <span class="badge badge--success">Vigente</span>
                        <?php else: ?>
                            <span class="badge badge--muted">Histórica</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <h2 class="text-lg font-semibold mb-2">Clínicos (C-5)</h2>

    <div class="d-grid gap-3 mb-6" style="grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));">
        <?php foreach (['aceptado' => 'Aceptados', 'pendiente' => 'Pendientes', 'anulado' => 'Anulados'] as $estado => $label): ?>
            <div class="card p-3 text-center">
                <div class="text-2xl font-bold"><?= (int)($inventario['resumen'][$estado] ?? 0) ?></div>
                <div class="text-xs text-muted"><?= $label ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if (empty($inventario['filas'])): ?>
        <div class="empty-state py-8">
            <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'shield', 'size' => 30]) ?></span></div>
            <h3 class="empty-state__title">Sin consentimientos registrados</h3>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="users-table" style="width:100%;">
                <thead>
                    <tr><th>Código</th><th>Paciente</th><th>Tipo</th><th>Versión</th><th>Estado</th><th>Método</th><th>Firmado</th><th>PDF</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($inventario['filas'] as $c): ?>
                    <tr>
                        <td class="font-medium"><?= \Core\View::e($c['codigo']) ?></td>
                        <td class="text-sm"><?= \Core\View::e($c['paciente']) ?></td>
                        <td class="text-sm"><?= \Core\View::e($tipos[$c['tipo']] ?? $c['tipo']) ?></td>
                        <td class="text-sm">v<?= (int)$c['plantilla_version'] ?></td>
                        <td><span class="badge <?= $badge[$c['estado']] ?? 'badge--info' ?>"><?= ucfirst(\Core\View::e($c['estado'])) ?></span></td>
                        <td class="text-xs"><?= $c['metodo_firma'] ? ($c['metodo_firma'] === 'firma_en_pantalla' ? 'Trazo' : 'Clic autenticado') : '—' ?></td>
                        <td class="text-sm"><?= $c['aceptado_en'] ? \Core\View::e(substr((string)$c['aceptado_en'], 0, 16)) : '—' ?></td>
                        <td>
                            <a href="<?= \Core\View::url('clinica/consentimiento?id=' . (int)($c['id'] ?? 0)) ?>" target="_blank" rel="noopener" class="btn btn--outline-primary btn--xs">
                                <?= \Core\View::component('icon', ['name' => 'file-text', 'size' => 12]) ?>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
