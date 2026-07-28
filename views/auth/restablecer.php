<?php
/**
 * VitaHome MVP 1.0 — Vista: Restablecer Contraseña
 * ============================================================
 * Archivo:     views/auth/restablecer.php
 * Layout:      auth.php
 * Descripción: Formulario de nueva contraseña. Requiere token
 *              vigente de password_reset_tokens.
 *
 * Variables:
 *   $token → Token de recuperación validado por el controller
 */

$_csrf    = $_csrf ?? '';
$_flashes = $_flashes ?? [];
$token    = $token ?? '';
?>

<h1 class="auth__title">Nueva Contraseña</h1>
<p class="auth__subtitle">Define tu nueva contraseña (mínimo 8 caracteres)</p>

<?php if (!empty($_flashes)): ?>
    <div class="mb-4">
        <?php foreach ($_flashes as $type => $message): ?>
            <?= \Core\View::component('alert', [
                'type'        => $type,
                'message'     => $message,
                'dismissible' => true,
            ]) ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form
    class="form"
    method="POST"
    action="<?= \Core\View::url('auth/restablecer') ?>"
    novalidate
>
    <?= $_csrf ?>
    <input type="hidden" name="token" value="<?= \Core\View::eAttr($token) ?>">

    <div class="form-group">
        <label class="form-label form-label--required" for="reset-password">
            Nueva contraseña
        </label>
        <div class="input-group">
            <span class="input-group__icon input-group__icon--left" aria-hidden="true"><?= \Core\View::component('icon', ['name' => 'lock', 'size' => 18, 'class' => 'icon--muted']) ?></span>
            <input
                class="form-input form-input--icon-left"
                type="password"
                id="reset-password"
                name="password"
                placeholder="Mínimo 8 caracteres"
                required
                minlength="8"
                autocomplete="new-password"
                autofocus
            >
        </div>
    </div>

    <div class="form-group">
        <label class="form-label form-label--required" for="reset-password-confirm">
            Confirmar contraseña
        </label>
        <div class="input-group">
            <span class="input-group__icon input-group__icon--left" aria-hidden="true"><?= \Core\View::component('icon', ['name' => 'lock', 'size' => 18, 'class' => 'icon--muted']) ?></span>
            <input
                class="form-input form-input--icon-left"
                type="password"
                id="reset-password-confirm"
                name="password_confirm"
                placeholder="Repite la contraseña"
                required
                minlength="8"
                autocomplete="new-password"
            >
        </div>
    </div>

    <button type="submit" class="btn btn--primary btn--block btn--lg">
        Guardar nueva contraseña
    </button>
</form>

<div class="auth__footer">
    <a href="<?= \Core\View::url('auth/login') ?>">Volver al inicio de sesión</a>
</div>
