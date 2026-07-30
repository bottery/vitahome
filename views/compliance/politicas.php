<?php
/**
 * Vista: Políticas versionadas (CO-3)
 * ============================================================
 * Vigentes con aprobador + borradores con doble control (quien
 * crea no aprueba) + sección de consentimientos generales (P-3):
 * publicar una versión nueva exige re-aceptación al ingreso.
 */
$vigentes = $vigentes ?? [];
$borradores = $borradores ?? [];
$ambitos = $ambitos ?? [];
$usuario_id = $usuario_id ?? 0;
$puede_gestionar = $puede_gestionar ?? false;
$puede_versionar_consentimientos = $puede_versionar_consentimientos ?? false;
$consentimientos_vigentes = $consentimientos_vigentes ?? [];
$tipos_consentimiento = $tipos_consentimiento ?? [];
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Políticas versionadas</h1>
        <p class="text-muted mt-1">Toda política vive versionada con vigencia y aprobador. Doble control: quien crea el borrador no lo aprueba. Las versiones aprobadas son inmutables.</p>
    </div>

    <?php if (!empty($borradores)): ?>
        <h2 class="text-lg font-semibold mb-2">Borradores por aprobar</h2>
        <div class="table-responsive mb-6">
            <table class="users-table" style="width:100%;">
                <thead><tr><th>Código</th><th>Clave</th><th>Título</th><th>Creador</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($borradores as $b): ?>
                    <tr>
                        <td class="font-medium"><?= \Core\View::e($b['codigo']) ?> <span class="text-xs text-muted">v<?= (int)$b['version'] ?></span></td>
                        <td class="text-sm"><code><?= \Core\View::e($b['clave']) ?></code></td>
                        <td class="text-sm"><?= \Core\View::e($b['titulo']) ?></td>
                        <td class="text-sm"><?= \Core\View::e($b['creador']) ?></td>
                        <td style="white-space:nowrap;">
                            <?php if ($puede_gestionar): ?>
                                <?php if ((int)$b['creado_por'] !== $usuario_id): ?>
                                <form method="POST" action="<?= \Core\View::url('auditoria/politicas/aprobar') ?>" style="display:inline;"
                                      onsubmit="return confirm('¿Aprobar esta versión? La vigente anterior pasará a histórica.');">
                                    <?= \Core\Csrf::tokenField() ?>
                                    <input type="hidden" name="politica_id" value="<?= (int)$b['id'] ?>">
                                    <button type="submit" class="btn btn--primary btn--sm">Aprobar</button>
                                </form>
                                <?php else: ?>
                                    <span class="text-xs text-muted">Esperando otro aprobador (doble control)</span>
                                <?php endif; ?>
                                <form method="POST" action="<?= \Core\View::url('auditoria/politicas/descartar') ?>" style="display:inline;"
                                      onsubmit="return confirm('¿Descartar este borrador?');">
                                    <?= \Core\Csrf::tokenField() ?>
                                    <input type="hidden" name="politica_id" value="<?= (int)$b['id'] ?>">
                                    <button type="submit" class="btn btn--outline-error btn--sm">Descartar</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <h2 class="text-lg font-semibold mb-2">Vigentes</h2>
    <div class="d-grid gap-4 mb-6" style="grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));">
        <?php foreach ($vigentes as $p): ?>
        <div class="card p-4">
            <div class="d-flex justify-between items-start gap-2 mb-2">
                <h3 class="font-semibold"><?= \Core\View::e($p['titulo']) ?></h3>
                <span class="badge badge--success">v<?= (int)$p['version'] ?> vigente</span>
            </div>
            <div class="text-xs text-muted mb-2">
                <code><?= \Core\View::e($p['clave']) ?></code> · <?= \Core\View::e($ambitos[$p['ambito']] ?? $p['ambito']) ?>
                · <?= (int)$p['versiones'] ?> versión(es)
            </div>
            <details>
                <summary class="text-sm text-muted" style="cursor:pointer;">Ver contenido</summary>
                <p class="text-sm mt-2" style="max-height:160px; overflow-y:auto;"><?= nl2br(\Core\View::e($p['contenido'])) ?></p>
            </details>
            <div class="text-xs text-muted mt-2">
                Aprobada por <?= \Core\View::e($p['aprobador'] ?? '—') ?> · <?= \Core\View::e(substr((string)$p['aprobado_en'], 0, 16)) ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if ($puede_gestionar): ?>
    <details class="mb-6">
        <summary class="btn btn--secondary" style="display:inline-flex; cursor:pointer;">
            <?= \Core\View::component('icon', ['name' => 'plus', 'size' => 16]) ?> Crear borrador (nueva política o nueva versión)
        </summary>
        <form class="form mt-4" method="POST" action="<?= \Core\View::url('auditoria/politicas/crear') ?>">
            <?= \Core\Csrf::tokenField() ?>
            <div class="d-grid gap-4" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                <div class="form-group">
                    <label class="form-label form-label--required">Clave</label>
                    <input class="form-input" type="text" name="clave" required maxlength="60" placeholder="ej. respaldos_bd">
                    <p class="text-xs text-muted mt-1">Usar la clave de una política existente crea su siguiente versión.</p>
                </div>
                <div class="form-group">
                    <label class="form-label form-label--required">Ámbito</label>
                    <select class="form-select" name="ambito" required>
                        <?php foreach ($ambitos as $k => $label): ?><option value="<?= \Core\View::e($k) ?>"><?= \Core\View::e($label) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label form-label--required">Título</label>
                    <input class="form-input" type="text" name="titulo" required maxlength="150">
                </div>
            </div>
            <div class="form-group mt-2">
                <label class="form-label form-label--required">Contenido</label>
                <textarea class="form-textarea" name="contenido" rows="4" required minlength="50"></textarea>
            </div>
            <button type="submit" class="btn btn--primary mt-2">Crear borrador</button>
            <p class="text-xs text-muted mt-1">Otro usuario con el permiso deberá aprobarlo (doble control).</p>
        </form>
    </details>
    <?php endif; ?>

    <!-- P-3 → CO-3: publicación de versiones de consentimientos generales -->
    <h2 class="text-lg font-semibold mb-2">Consentimientos generales (términos, datos, comunicaciones)</h2>
    <div class="table-responsive mb-4">
        <table class="users-table" style="width:100%;">
            <thead><tr><th>Tipo</th><th>Versión vigente</th><th>Título</th><th>Obligatorio</th></tr></thead>
            <tbody>
                <?php foreach ($consentimientos_vigentes as $c): ?>
                <tr>
                    <td class="text-sm"><?= \Core\View::e($tipos_consentimiento[$c['tipo']] ?? $c['tipo']) ?></td>
                    <td><span class="badge badge--success">v<?= (int)$c['version'] ?></span></td>
                    <td class="text-sm"><?= \Core\View::e($c['titulo']) ?></td>
                    <td class="text-sm"><?= (int)$c['obligatorio'] ? 'Sí — bloquea el ingreso hasta aceptar' : 'Opcional' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($puede_versionar_consentimientos): ?>
    <details>
        <summary class="btn btn--secondary" style="display:inline-flex; cursor:pointer;">
            <?= \Core\View::component('icon', ['name' => 'plus', 'size' => 16]) ?> Publicar nueva versión de un consentimiento
        </summary>
        <form class="form mt-4" method="POST" action="<?= \Core\View::url('auditoria/consentimientos-version') ?>"
              onsubmit="return confirm('Publicar una nueva versión exigirá re-aceptación a todos los pacientes en su siguiente ingreso. ¿Continuar?');">
            <?= \Core\Csrf::tokenField() ?>
            <div class="d-grid gap-4" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
                <div class="form-group">
                    <label class="form-label form-label--required">Tipo</label>
                    <select class="form-select" name="tipo" required>
                        <?php foreach ($tipos_consentimiento as $k => $label): ?><option value="<?= \Core\View::e($k) ?>"><?= \Core\View::e($label) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label form-label--required">Título</label>
                    <input class="form-input" type="text" name="titulo" required maxlength="150">
                </div>
            </div>
            <div class="form-group mt-2">
                <label class="form-label form-label--required">Contenido</label>
                <textarea class="form-textarea" name="contenido" rows="4" required minlength="50"></textarea>
            </div>
            <button type="submit" class="btn btn--primary mt-2">Publicar versión</button>
        </form>
    </details>
    <?php endif; ?>
</div>
