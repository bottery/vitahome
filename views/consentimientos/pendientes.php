<?php
/**
 * Vista: Re-aceptación de consentimientos generales (P-3, 02 §9.8)
 * ============================================================
 * Compuerta al ingreso: cuando hay una nueva versión vigente de
 * términos o tratamiento de datos, el paciente la revisa y acepta
 * antes de continuar. Comunicaciones es opcional.
 */
$pendientes = $pendientes ?? [];
?>

<div class="panel" style="max-width: 720px; margin: 0 auto;">
    <div class="panel__header mb-4">
        <h1 class="text-2xl font-bold text-primary">Actualizamos nuestros términos</h1>
        <p class="text-muted mt-1">Para seguir usando VitaHome, revisa y acepta las versiones vigentes. Tu aceptación queda registrada con fecha y versión.</p>
    </div>

    <form method="POST" action="<?= \Core\View::url('consentimientos/aceptar') ?>">
        <?= \Core\Csrf::tokenField() ?>

        <?php foreach ($pendientes as $p): ?>
        <div class="card p-4 mb-3">
            <h2 class="font-semibold mb-1"><?= \Core\View::e($p['titulo']) ?> <span class="text-xs text-muted">v<?= (int)$p['version'] ?></span></h2>
            <div class="text-sm text-muted" style="max-height: 180px; overflow-y: auto;">
                <?= nl2br(\Core\View::e($p['contenido'])) ?>
            </div>
        </div>
        <?php endforeach; ?>

        <label class="d-flex items-center gap-2 text-sm mb-4" style="cursor:pointer;">
            <input type="checkbox" name="comunicaciones" value="1">
            También acepto recibir comunicaciones sobre programas de bienestar y novedades (opcional, retirable).
        </label>

        <button type="submit" class="btn btn--primary btn--lg btn--block">
            Acepto las versiones vigentes
        </button>
        <p class="text-xs text-muted text-center mt-2">Los consentimientos son inmutables: cada versión aceptada queda en tu expediente.</p>
    </form>
</div>
