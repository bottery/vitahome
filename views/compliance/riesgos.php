<?php
/**
 * Vista: Registro de riesgos (CO-3)
 * ============================================================
 * Matriz por bandas de severidad + tabla con dueño, controles y
 * revisión periódica. Auditor: solo lectura; manage_risks gestiona.
 */
$riesgos = $riesgos ?? [];
$matriz = $matriz ?? [];
$duenos = $duenos ?? [];
$dominios = $dominios ?? [];
$estados = $estados ?? [];
$puede_gestionar = $puede_gestionar ?? false;

$bandaBadge = ['critica' => 'badge--danger', 'alta' => 'badge--warning', 'media' => 'badge--info', 'baja' => 'badge--muted'];
$bandaDe = fn(int $sev) => $sev >= 15 ? 'critica' : ($sev >= 9 ? 'alta' : ($sev >= 4 ? 'media' : 'baja'));
$estadoBadge = ['abierto' => 'badge--danger', 'mitigado' => 'badge--info', 'aceptado' => 'badge--warning', 'cerrado' => 'badge--muted'];
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Registro de riesgos</h1>
        <p class="text-muted mt-1">La base del gobierno de datos: cada riesgo con dueño, severidad (probabilidad × impacto), controles y revisión periódica.</p>
    </div>

    <div class="d-grid gap-3 mb-6" style="grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));">
        <?php foreach (['critica' => 'Críticos (≥15)', 'alta' => 'Altos (9-14)', 'media' => 'Medios (4-8)', 'baja' => 'Bajos (<4)'] as $banda => $label): ?>
            <div class="card p-3 text-center">
                <div class="text-2xl font-bold"><?= (int)($matriz[$banda] ?? 0) ?></div>
                <div class="text-xs text-muted"><?= $label ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="table-responsive mb-6">
        <table class="users-table" style="width:100%;">
            <thead>
                <tr><th>Riesgo</th><th>Dominio</th><th>Severidad</th><th>Dueño</th><th>Controles</th><th>Revisión</th><th>Estado</th><?= $puede_gestionar ? '<th></th>' : '' ?></tr>
            </thead>
            <tbody>
                <?php foreach ($riesgos as $r): ?>
                <?php $banda = $bandaDe((int)$r['severidad']); ?>
                <tr>
                    <td>
                        <div class="font-medium"><?= \Core\View::e($r['codigo']) ?> — <?= \Core\View::e($r['titulo']) ?></div>
                        <div class="text-xs text-muted"><?= \Core\View::e(mb_substr((string)$r['descripcion'], 0, 90)) ?></div>
                    </td>
                    <td class="text-sm"><?= \Core\View::e($r['dominio']) ?></td>
                    <td>
                        <span class="badge <?= $bandaBadge[$banda] ?>"><?= (int)$r['severidad'] ?> (P<?= (int)$r['probabilidad'] ?>×I<?= (int)$r['impacto'] ?>)</span>
                    </td>
                    <td class="text-sm"><?= \Core\View::e($r['dueno']) ?></td>
                    <td class="text-xs" style="max-width:220px;"><?= \Core\View::e(mb_substr((string)($r['controles'] ?? '—'), 0, 100)) ?></td>
                    <td class="text-sm">
                        <?= $r['proxima_revision'] ? \Core\View::e($r['proxima_revision']) : '—' ?>
                        <?php if (!empty($r['revision_vencida'])): ?>
                            <span class="badge badge--danger" style="font-size:10px;">Vencida</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge <?= $estadoBadge[$r['estado']] ?>"><?= \Core\View::e($estados[$r['estado']] ?? $r['estado']) ?></span>
                        <?php if ($r['estado_nota']): ?><div class="text-xs text-muted mt-1"><?= \Core\View::e($r['estado_nota']) ?></div><?php endif; ?>
                    </td>
                    <?php if ($puede_gestionar): ?>
                    <td style="white-space:nowrap;">
                        <?php if (in_array($r['estado'], ['abierto', 'mitigado'], true)): ?>
                        <form method="POST" action="<?= \Core\View::url('auditoria/riesgos/estado') ?>" style="display:inline;"
                              onsubmit="var m = prompt('Nota del cambio de estado:'); if (!m) return false; this.nota.value = m; return true;">
                            <?= \Core\Csrf::tokenField() ?>
                            <input type="hidden" name="riesgo_id" value="<?= (int)$r['id'] ?>">
                            <input type="hidden" name="estado" value="<?= $r['estado'] === 'abierto' ? 'mitigado' : 'cerrado' ?>">
                            <input type="hidden" name="nota" value="">
                            <button type="submit" class="btn btn--outline-primary btn--sm"><?= $r['estado'] === 'abierto' ? 'Mitigar' : 'Cerrar' ?></button>
                        </form>
                        <?php endif; ?>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($puede_gestionar): ?>
    <details>
        <summary class="btn btn--secondary" style="display:inline-flex; cursor:pointer;">
            <?= \Core\View::component('icon', ['name' => 'plus', 'size' => 16]) ?> Registrar riesgo
        </summary>
        <form class="form mt-4" method="POST" action="<?= \Core\View::url('auditoria/riesgos/crear') ?>">
            <?= \Core\Csrf::tokenField() ?>
            <div class="d-grid gap-4" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                <div class="form-group">
                    <label class="form-label form-label--required">Título</label>
                    <input class="form-input" type="text" name="titulo" required maxlength="150">
                </div>
                <div class="form-group">
                    <label class="form-label form-label--required">Dominio</label>
                    <select class="form-select" name="dominio" required>
                        <?php foreach ($dominios as $d): ?><option value="<?= \Core\View::e($d) ?>"><?= \Core\View::e(ucfirst($d)) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label form-label--required">Probabilidad (1-5)</label>
                    <input class="form-input" type="number" name="probabilidad" min="1" max="5" required>
                </div>
                <div class="form-group">
                    <label class="form-label form-label--required">Impacto (1-5)</label>
                    <input class="form-input" type="number" name="impacto" min="1" max="5" required>
                </div>
                <div class="form-group">
                    <label class="form-label form-label--required">Dueño</label>
                    <select class="form-select" name="dueno_usuario_id" required>
                        <?php foreach ($duenos as $d): ?><option value="<?= (int)$d['id'] ?>"><?= \Core\View::e($d['nombre']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Próxima revisión</label>
                    <input class="form-input" type="date" name="proxima_revision">
                </div>
            </div>
            <div class="form-group mt-2">
                <label class="form-label form-label--required">Descripción</label>
                <textarea class="form-textarea" name="descripcion" rows="2" required minlength="20" maxlength="500"></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Controles que lo mitigan</label>
                <textarea class="form-textarea" name="controles" rows="2" maxlength="500"></textarea>
            </div>
            <button type="submit" class="btn btn--primary mt-2">Registrar riesgo</button>
        </form>
    </details>
    <?php endif; ?>
</div>
