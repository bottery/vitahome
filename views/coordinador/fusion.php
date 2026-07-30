<?php
/**
 * Vista: Fusión de pacientes duplicados (P-4, 02 §7)
 * ============================================================
 * 1) Buscar y elegir el par → 2) expedientes lado a lado con el
 * superviviente PROPUESTO (mayor actividad) → 3) fusionar con
 * motivo (transacción atómica). La historia clínica jamás se
 * mezcla: conserva su paciente de origen.
 */
$q = $q ?? '';
$resultados = $resultados ?? [];
$a = (int)($a ?? 0);
$b = (int)($b ?? 0);
$previa = $previa ?? null;
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Fusión de pacientes duplicados</h1>
        <p class="text-muted mt-1">Reasignación en bloque y atómica al superviviente. El absorbido pasa a Eliminado con traza — nunca se borra. La historia clínica conserva su paciente de origen.</p>
    </div>

    <!-- Paso 1: buscar y elegir el par -->
    <form method="GET" action="<?= \Core\View::url('') ?>" class="d-flex gap-2 items-end mb-4 flex-wrap">
        <input type="hidden" name="route" value="coordinador/fusion">
        <?php if ($a): ?><input type="hidden" name="a" value="<?= $a ?>"><?php endif; ?>
        <?php if ($b): ?><input type="hidden" name="b" value="<?= $b ?>"><?php endif; ?>
        <div class="form-group" style="min-width:260px;">
            <label class="form-label">Buscar paciente (documento, nombre o email)</label>
            <input class="form-input" type="text" name="q" value="<?= \Core\View::e($q) ?>" minlength="3" placeholder="ej. 1032456789 o María">
        </div>
        <button type="submit" class="btn btn--secondary">Buscar</button>
    </form>

    <?php if (!empty($resultados)): ?>
        <div class="table-responsive mb-6">
            <table class="users-table" style="width:100%;">
                <thead><tr><th>ID</th><th>Nombre</th><th>Documento</th><th>Email</th><th>Estado</th><th>Elegir como</th></tr></thead>
                <tbody>
                    <?php foreach ($resultados as $r): ?>
                    <tr>
                        <td class="font-medium">#<?= (int)$r['id'] ?></td>
                        <td class="text-sm"><?= \Core\View::e($r['nombre']) ?></td>
                        <td class="text-sm"><?= \Core\View::e($r['documento']) ?></td>
                        <td class="text-xs"><?= \Core\View::e($r['email']) ?></td>
                        <td><span class="badge <?= $r['estado'] === 'activo' ? 'badge--success' : 'badge--muted' ?>"><?= \Core\View::e($r['estado']) ?></span></td>
                        <td>
                            <a class="btn btn--outline-primary btn--sm" href="<?= \Core\View::url('coordinador/fusion?a=' . (int)$r['id'] . ($b ? '&b=' . $b : '') . '&q=' . urlencode($q)) ?>">A</a>
                            <a class="btn btn--outline-primary btn--sm" href="<?= \Core\View::url('coordinador/fusion?b=' . (int)$r['id'] . ($a ? '&a=' . $a : '') . '&q=' . urlencode($q)) ?>">B</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <!-- Paso 2: expedientes lado a lado -->
    <?php if ($previa): ?>
        <?php $prop = (int)$previa['superviviente_propuesto']; ?>
        <h2 class="text-lg font-semibold mb-3">Expedientes lado a lado</h2>
        <div class="d-grid gap-4 mb-4" style="grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));">
            <?php foreach (['a', 'b'] as $lado): ?>
                <?php $exp = $previa[$lado]; $esPropuesto = (int)$exp['id'] === $prop; ?>
                <div class="card p-4" <?= $esPropuesto ? 'style="border: 2px solid var(--color-secondary);"' : '' ?>>
                    <div class="d-flex justify-between items-start gap-2 mb-2">
                        <h3 class="font-semibold">#<?= (int)$exp['id'] ?> — <?= \Core\View::e($exp['nombre']) ?></h3>
                        <?php if ($esPropuesto): ?>
                            <span class="badge badge--success">Superviviente propuesto</span>
                        <?php endif; ?>
                    </div>
                    <div class="text-sm text-muted mb-2">
                        <?= \Core\View::e($exp['documento']) ?> · <?= \Core\View::e($exp['email']) ?><br>
                        Registrado: <?= \Core\View::e(substr((string)$exp['registrado_en'], 0, 10)) ?> · Estado: <?= \Core\View::e($exp['estado']) ?>
                    </div>
                    <ul class="text-xs text-muted" style="list-style:none; padding:0;">
                        <?php foreach ($exp['conteos'] as $tabla => $n): ?>
                            <li><?= \Core\View::e(str_replace('_', ' ', $tabla)) ?>: <strong><?= (int)$n ?></strong></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Paso 3: fusionar -->
        <div class="card p-4" style="border: 1px solid var(--color-warning);">
            <h3 class="font-semibold mb-2">Confirmar fusión</h3>
            <p class="text-sm text-muted mb-3">Se reasignará TODO lo administrativo al superviviente en una transacción atómica. La historia clínica de ambos conserva su paciente de origen (jamás se mezcla). Esta operación no se puede deshacer.</p>
            <form method="POST" action="<?= \Core\View::url('coordinador/fusion/ejecutar') ?>" class="d-flex gap-3 items-end flex-wrap"
                  onsubmit="return confirm('¿Confirmas la fusión? El absorbido pasará a Eliminado con traza.');">
                <?= \Core\Csrf::tokenField() ?>
                <div class="form-group">
                    <label class="form-label form-label--required">Superviviente</label>
                    <select class="form-select" name="superviviente_id" required>
                        <option value="<?= (int)$previa['a']['id'] ?>" <?= $prop === (int)$previa['a']['id'] ? 'selected' : '' ?>>#<?= (int)$previa['a']['id'] ?> — <?= \Core\View::e($previa['a']['nombre']) ?></option>
                        <option value="<?= (int)$previa['b']['id'] ?>" <?= $prop === (int)$previa['b']['id'] ? 'selected' : '' ?>>#<?= (int)$previa['b']['id'] ?> — <?= \Core\View::e($previa['b']['nombre']) ?></option>
                    </select>
                </div>
                <input type="hidden" name="absorbido_id" id="absorbido-id" value="<?= $prop === (int)$previa['a']['id'] ? (int)$previa['b']['id'] : (int)$previa['a']['id'] ?>">
                <div class="form-group" style="min-width:280px;">
                    <label class="form-label form-label--required">Motivo</label>
                    <input class="form-input" type="text" name="motivo" required minlength="10" maxlength="200" placeholder="ej. Beneficiario registrado también como titular">
                </div>
                <button type="submit" class="btn btn--primary">Fusionar</button>
            </form>
            <script>
                // El absorbido siempre es "el otro" respecto al superviviente elegido
                (function () {
                    var sel = document.querySelector('select[name="superviviente_id"]');
                    var abs = document.getElementById('absorbido-id');
                    var ids = [<?= (int)$previa['a']['id'] ?>, <?= (int)$previa['b']['id'] ?>];
                    sel.addEventListener('change', function () {
                        abs.value = ids[0] === parseInt(sel.value, 10) ? ids[1] : ids[0];
                    });
                })();
            </script>
        </div>
    <?php elseif ($a || $b): ?>
        <div class="alert alert--info">Elegido <?= $a ? 'A = #' . $a : '' ?> <?= $b ? 'B = #' . $b : '' ?> — busca y elige el otro paciente del par.</div>
    <?php endif; ?>
</div>
