<?php
/**
 * VitaHome — I-2: Cambiar Contraseña desde el perfil (01 §5.1)
 * ============================================================
 * Exige la contraseña actual. Al cambiarla se invalidan todas
 * las demás sesiones activas (regla de negocio).
 */
?>

<div class="panel max-w-2xl mx-auto">
    <div class="panel__header">
        <h1 class="text-2xl font-bold text-primary">Cambiar Contraseña</h1>
        <p class="text-muted mt-2">
            Por seguridad, al cambiar tu contraseña se cerrarán todas tus
            sesiones en otros dispositivos.
        </p>
    </div>

    <form class="p-5" method="POST" action="<?= \Core\View::url('cuenta/password') ?>">
        <?= \Core\Csrf::tokenField() ?>

        <div class="form-group">
            <label class="form-label form-label--required" for="password_actual">Contraseña actual</label>
            <input type="password" class="form-input" id="password_actual" name="password_actual"
                   required autocomplete="current-password">
        </div>

        <div class="form__row form__row--2">
            <div class="form-group">
                <label class="form-label form-label--required" for="password">Nueva contraseña</label>
                <input type="password" class="form-input" id="password" name="password"
                       required autocomplete="new-password" minlength="8">
                <span class="form-help text-xs text-muted">Mínimo 8 caracteres, con mayúscula, minúscula y número.</span>
            </div>
            <div class="form-group">
                <label class="form-label form-label--required" for="password_confirm">Confirmar nueva contraseña</label>
                <input type="password" class="form-input" id="password_confirm" name="password_confirm"
                       required autocomplete="new-password" minlength="8">
            </div>
        </div>

        <div class="form-actions">
            <a href="<?= \Core\View::url('cuenta/sesiones') ?>" class="btn btn--outline-primary">Cancelar</a>
            <button type="submit" class="btn btn--primary">
                <?= \Core\View::component('icon', ['name' => 'lock', 'size' => 16]) ?> Cambiar contraseña
            </button>
        </div>
    </form>
</div>
