<?php
/**
 * VitaHome — I-3: Reenviar enlace de verificación de email
 * ============================================================
 * Layout: auth.php. Respuesta uniforme (no revela si el correo
 * existe ni su estado).
 */

$_csrf    = $_csrf ?? '';
$_flashes = $_flashes ?? [];
?>

<h1 class="auth__title">Verificar mi correo</h1>
<p class="auth__subtitle">Te reenviaremos el enlace de verificación si tu cuenta está pendiente</p>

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
    action="<?= \Core\View::url('auth/reenviar-verificacion') ?>"
    novalidate
>
    <?= $_csrf ?>

    <div class="form-group">
        <label class="form-label form-label--required" for="reenviar-email">
            Correo electrónico
        </label>
        <div class="input-group">
            <span class="input-group__icon input-group__icon--left" aria-hidden="true"><?= \Core\View::component('icon', ['name' => 'mail', 'size' => 18, 'class' => 'icon--muted']) ?></span>
            <input
                class="form-input form-input--icon-left"
                type="email"
                id="reenviar-email"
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
        Reenviar enlace de verificación
    </button>
</form>

<div class="auth__footer">
    ¿Ya verificaste tu correo?
    <a href="<?= \Core\View::url('auth/login') ?>">Inicia sesión</a>
</div>
