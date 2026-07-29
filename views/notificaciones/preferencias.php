<?php
/**
 * Vista: Preferencias de notificación — N-2
 * ============================================================
 * 09 §1.2: el usuario activa/desactiva el canal EMAIL por
 * categoría. In-app siempre activo (es el registro). Las
 * categorías obligatorias (seguridad, citas, clínico) no se
 * pueden silenciar y se muestran bloqueadas.
 */
$preferencias = $preferencias ?? [];
?>

<div class="panel" style="max-width: 720px;">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Preferencias de notificación</h1>
        <p class="text-muted mt-1">Elige qué avisos quieres recibir por correo electrónico. Las notificaciones dentro de la plataforma siempre estarán activas: son tu registro.</p>
    </div>

    <form method="POST" action="<?= \Core\View::url('notificaciones/preferencias/guardar') ?>">
        <?= \Core\View::csrf() ?>

        <div class="card" style="overflow:hidden;">
            <div class="d-grid text-xs font-bold text-secondary p-3"
                 style="grid-template-columns: 1fr 90px 90px; border-bottom: 1px solid var(--border-color); text-transform:uppercase; letter-spacing:.03em;">
                <span>Categoría</span>
                <span class="text-center">En la app</span>
                <span class="text-center">Correo</span>
            </div>

            <?php foreach ($preferencias as $categoria => $pref): ?>
            <div class="d-grid p-3" style="grid-template-columns: 1fr 90px 90px; align-items:center; border-bottom: 1px solid var(--border-color);">
                <div>
                    <div class="font-medium"><?= \Core\View::e($pref['label']) ?></div>
                    <div class="text-xs text-muted"><?= \Core\View::e($pref['descripcion']) ?></div>
                </div>
                <div class="text-center" title="Siempre activo: es el registro">
                    <?= \Core\View::component('icon', ['name' => 'check-circle', 'size' => 18, 'class' => 'icon--success']) ?>
                </div>
                <div class="text-center">
                    <?php if ($pref['silenciable']): ?>
                        <input type="checkbox" name="email[<?= \Core\View::eAttr($categoria) ?>]" value="1"
                               <?= $pref['email'] ? 'checked' : '' ?>
                               style="width:18px; height:18px; accent-color: var(--color-primary); cursor:pointer;"
                               aria-label="Correo para <?= \Core\View::eAttr($pref['label']) ?>">
                    <?php else: ?>
                        <span title="Obligatoria: no se puede silenciar" class="d-flex" style="justify-content:center; gap:.25rem; align-items:center;">
                            <?= \Core\View::component('icon', ['name' => 'lock', 'size' => 14, 'class' => 'icon--muted']) ?>
                            <?= \Core\View::component('icon', ['name' => 'check-circle', 'size' => 18, 'class' => 'icon--success']) ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="d-flex mt-4" style="align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap;">
            <p class="text-xs text-muted" style="max-width:420px;">
                <?= \Core\View::component('icon', ['name' => 'info', 'size' => 13, 'class' => 'icon--info']) ?>
                Las categorías con candado son obligatorias: seguridad de tu cuenta, cambios de cita y avisos clínicos siempre te llegarán.
            </p>
            <button type="submit" class="btn btn--primary">Guardar preferencias</button>
        </div>
    </form>
</div>
