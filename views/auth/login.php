<?php
/**
 * VitaHome MVP 1.0 — Vista: Login
 * ============================================================
 * Archivo:     views/auth/login.php
 * Layout:      auth.php
 * Descripción: Formulario de inicio de sesión para todos los roles.
 *
 * Variables recibidas del Controller:
 *   $_csrf      → Campo hidden CSRF (string HTML)
 *   $_flashes   → Flash messages ['type' => 'message'] (opcional)
 *   $errors     → Array de errores de validación (opcional)
 *   $old        → Datos previos del formulario para repoblar (opcional)
 *
 * Renderizado:
 *   View::render('auth/login', $data, 'auth');
 *
 * @package Views\Auth
 * @version 1.0.0
 * @author  Frontend PWA VitaHome
 */

$_csrf   = $_csrf ?? '';
$_flashes = $_flashes ?? [];
$errors  = $errors ?? [];
$old     = $old ?? [];

$title = 'Iniciar Sesión';
?>

<!-- ============================================
     TÍTULO
     ============================================ -->
<h1 class="auth__title"><?= \Core\View::e($title) ?></h1>
<p class="auth__subtitle">Ingresa tus credenciales para acceder a tu cuenta</p>

<!-- ============================================
     FLASH MESSAGES
     ============================================ -->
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

<!-- ============================================
     ERROR GENERAL (ej: credenciales inválidas)
     ============================================ -->
<?php if (!empty($errors['general'])): ?>
    <div class="mb-4">
        <?= \Core\View::component('alert', [
            'type'    => 'error',
            'message' => $errors['general'],
        ]) ?>
    </div>
<?php endif; ?>

<!-- ============================================
     FORMULARIO DE LOGIN
     ============================================ -->
<form
    class="form"
    id="login-form"
    method="POST"
    action="<?= \Core\View::url('auth/login') ?>"
    novalidate
    autocomplete="on"
>
    <!-- CSRF Token -->
    <?= $_csrf ?>

    <!-- ==========================================
         CAMPO: Email
         ========================================== -->
    <div class="form-group<?= !empty($errors['email']) ? ' form-group--error' : '' ?>">
        <label class="form-label form-label--required" for="login-email">
            Correo electrónico
        </label>
        <div class="input-group">
            <span class="input-group__icon input-group__icon--left" aria-hidden="true">
                <?= \Core\View::component('icon', ['name' => 'mail', 'size' => 18, 'class' => 'icon--muted']) ?>
            </span>
            <input
                class="form-input form-input--icon-left"
                type="email"
                id="login-email"
                name="email"
                value="<?= \Core\View::eAttr($old['email'] ?? '') ?>"
                placeholder="tu@correo.com"
                required
                autocomplete="email"
                inputmode="email"
                aria-describedby="<?= !empty($errors['email']) ? 'login-email-error' : '' ?>"
                autofocus
            >
        </div>
        <?php if (!empty($errors['email'])): ?>
            <span class="form-error" id="login-email-error" role="alert">
                <?= \Core\View::e($errors['email']) ?>
            </span>
        <?php endif; ?>
    </div>

    <!-- ==========================================
         CAMPO: Contraseña
         ========================================== -->
    <div class="form-group<?= !empty($errors['password']) ? ' form-group--error' : '' ?>">
        <label class="form-label form-label--required" for="login-password">
            Contraseña
        </label>
        <div class="input-group">
            <span class="input-group__icon input-group__icon--left" aria-hidden="true">
                <?= \Core\View::component('icon', ['name' => 'lock', 'size' => 18, 'class' => 'icon--muted']) ?>
            </span>
            <input
                class="form-input form-input--icon-left"
                type="password"
                id="login-password"
                name="password"
                placeholder="Tu contraseña"
                required
                autocomplete="current-password"
                minlength="8"
                aria-describedby="<?= !empty($errors['password']) ? 'login-password-error' : '' ?>"
                style="padding-right: 3rem;"
            >
            <button
                type="button"
                class="input-group__btn"
                id="toggle-password"
                aria-label="Mostrar contraseña"
                onclick="
                    var inp = document.getElementById('login-password');
                    var isPassword = inp.type === 'password';
                    inp.type = isPassword ? 'text' : 'password';
                    this.querySelector('.icon-eye').style.display = isPassword ? 'none' : '';
                    this.querySelector('.icon-eye-off').style.display = isPassword ? '' : 'none';
                    this.setAttribute('aria-label', isPassword ? 'Ocultar contraseña' : 'Mostrar contraseña');
                "
            >
                <span class="icon-eye"><?= \Core\View::component('icon', ['name' => 'eye', 'size' => 18, 'class' => 'icon--muted']) ?></span>
                <span class="icon-eye-off" style="display:none;"><?= \Core\View::component('icon', ['name' => 'eye-off', 'size' => 18, 'class' => 'icon--muted']) ?></span>
            </button>
        </div>
        <?php if (!empty($errors['password'])): ?>
            <span class="form-error" id="login-password-error" role="alert">
                <?= \Core\View::e($errors['password']) ?>
            </span>
        <?php endif; ?>
    </div>

    <!-- ==========================================
         OPCIONES: Recordarme + Olvidé contraseña
         ========================================== -->
    <div class="d-flex justify-between items-center mb-6">
        <label class="form-checkbox">
            <input
                class="form-checkbox__input"
                type="checkbox"
                id="remember"
                name="remember"
                value="1"
                <?= !empty($old['remember']) ? 'checked' : '' ?>
            >
            <span class="form-checkbox__text text-sm">Recordarme</span>
        </label>

        <a
            href="<?= \Core\View::url('auth/recuperar') ?>"
            class="text-sm font-medium"
        >
            ¿Olvidaste tu contraseña?
        </a>
    </div>

    <!-- ==========================================
         BOTÓN: Submit
         ========================================== -->
    <button
        type="submit"
        class="btn btn--primary btn--block btn--lg"
        id="login-submit"
    >
        Iniciar Sesión
    </button>

</form>

<!-- ============================================
     FOOTER: Link a registro
     ============================================ -->
<div class="auth__footer">
    ¿No tienes una cuenta?
    <a href="<?= \Core\View::url('auth/registro') ?>">Regístrate aquí</a>
    <br>
    <span class="text-xs">¿No verificaste tu correo?
    <a href="<?= \Core\View::url('auth/reenviar-verificacion') ?>">Reenviar enlace</a></span>
</div>
