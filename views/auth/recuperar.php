<?php
/**
 * VitaHome MVP 1.0 — Vista: Recuperar Contraseña
 * ============================================================
 * Archivo:     views/auth/recuperar.php
 * Layout:      auth.php
 * Descripción: Solicita el email para enviar el enlace de
 *              recuperación de contraseña.
 */

$_csrf    = $_csrf ?? '';
$_flashes = $_flashes ?? [];
?>

<h1 class="auth__title">Recuperar Contraseña</h1>
<p class="auth__subtitle">Ingresa tu correo y te enviaremos un enlace para restablecerla</p>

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
    action="<?= \Core\View::url('auth/recuperar') ?>"
    novalidate
>
    <?= $_csrf ?>

    <div class="form-group">
        <label class="form-label form-label--required" for="recuperar-email">
            Correo electrónico
        </label>
        <div class="input-group">
            <span class="input-group__icon input-group__icon--left" aria-hidden="true"><?= \Core\View::component('icon', ['name' => 'mail', 'size' => 18, 'class' => 'icon--muted']) ?></span>
            <input
                class="form-input form-input--icon-left"
                type="email"
                id="recuperar-email"
                name="email"
                placeholder="tu@correo.com"
                required
                autocomplete="email"
                inputmode="email"
                autofocus
            >
        </div>
    </div>

    <button type="submit" class="btn btn--primary btn--block btn--lg">
        Enviar enlace de recuperación
    </button>
</form>

<div class="auth__footer">
    ¿Recordaste tu contraseña?
    <a href="<?= \Core\View::url('auth/login') ?>">Inicia sesión</a>
</div>
