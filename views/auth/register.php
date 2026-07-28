<?php
/**
 * VitaHome MVP 1.0 — Vista: Registro de Paciente
 * ============================================================
 * Archivo:     views/auth/register.php
 * Layout:      auth.php
 * Descripción: Formulario de registro para nuevos pacientes.
 *              Solo campos esenciales para MVP.
 *
 * Campos del formulario (mapeo a tabla usuarios):
 *   nombre            → usuarios.nombre
 *   apellido          → usuarios.apellido
 *   documento_tipo    → usuarios.documento_tipo
 *   documento_numero  → usuarios.documento_numero
 *   email             → usuarios.email
 *   telefono          → usuarios.telefono
 *   password          → usuarios.password_hash (bcrypt)
 *   password_confirm  → Validación frontend/backend
 *   terms             → Validación (no se guarda en BD)
 *
 * Variables recibidas del Controller:
 *   $_csrf      → Campo hidden CSRF
 *   $_flashes   → Flash messages
 *   $errors     → Errores de validación por campo
 *   $old        → Datos previos del formulario para repoblar
 *
 * Renderizado:
 *   View::render('auth/register', $data, 'auth');
 *
 * @package Views\Auth
 * @version 1.0.0
 * @author  Frontend PWA VitaHome
 */

$_csrf   = $_csrf ?? '';
$_flashes = $_flashes ?? [];
$errors  = $errors ?? [];
$old     = $old ?? [];

$title = 'Crear Cuenta';

// Tipos de documento disponibles (mapeo ENUM de la BD)
$documentTypes = [
    'CC'  => 'Cédula de Ciudadanía',
    'CE'  => 'Cédula de Extranjería',
    'TI'  => 'Tarjeta de Identidad',
    'PP'  => 'Pasaporte',
    'RC'  => 'Registro Civil',
    'PA'  => 'Permiso Especial',
];
?>

<!-- ============================================
     TÍTULO
     ============================================ -->
<h1 class="auth__title"><?= \Core\View::e($title) ?></h1>
<p class="auth__subtitle">Regístrate como paciente para solicitar servicios médicos a domicilio</p>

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
     ERROR GENERAL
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
     FORMULARIO DE REGISTRO
     ============================================ -->
<form
    class="form"
    id="register-form"
    method="POST"
    action="<?= \Core\View::url('auth/registro') ?>"
    novalidate
    autocomplete="on"
>
    <!-- CSRF Token -->
    <?= $_csrf ?>


    <!-- ==========================================
         SECCIÓN: Datos Personales
         ========================================== -->
    <div class="form__section">
        <h2 class="form__section-title">Datos Personales</h2>

        <!-- Nombre + Apellido (2 columnas en desktop) -->
        <div class="form__row form__row--2">

            <!-- Nombre -->
            <div class="form-group<?= !empty($errors['nombre']) ? ' form-group--error' : '' ?>">
                <label class="form-label form-label--required" for="reg-nombre">
                    Nombre
                </label>
                <input
                    class="form-input"
                    type="text"
                    id="reg-nombre"
                    name="nombre"
                    value="<?= \Core\View::eAttr($old['nombre'] ?? '') ?>"
                    placeholder="Ej: Juan Carlos"
                    required
                    maxlength="100"
                    autocomplete="given-name"
                    autofocus
                    aria-describedby="<?= !empty($errors['nombre']) ? 'reg-nombre-error' : '' ?>"
                >
                <?php if (!empty($errors['nombre'])): ?>
                    <span class="form-error" id="reg-nombre-error" role="alert">
                        <?= \Core\View::e($errors['nombre']) ?>
                    </span>
                <?php endif; ?>
            </div>

            <!-- Apellido -->
            <div class="form-group<?= !empty($errors['apellido']) ? ' form-group--error' : '' ?>">
                <label class="form-label form-label--required" for="reg-apellido">
                    Apellido
                </label>
                <input
                    class="form-input"
                    type="text"
                    id="reg-apellido"
                    name="apellido"
                    value="<?= \Core\View::eAttr($old['apellido'] ?? '') ?>"
                    placeholder="Ej: Rodríguez López"
                    required
                    maxlength="100"
                    autocomplete="family-name"
                    aria-describedby="<?= !empty($errors['apellido']) ? 'reg-apellido-error' : '' ?>"
                >
                <?php if (!empty($errors['apellido'])): ?>
                    <span class="form-error" id="reg-apellido-error" role="alert">
                        <?= \Core\View::e($errors['apellido']) ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Documento: Tipo + Número (2 columnas) -->
        <div class="form__row form__row--2">

            <!-- Tipo de documento -->
            <div class="form-group<?= !empty($errors['documento_tipo']) ? ' form-group--error' : '' ?>">
                <label class="form-label form-label--required" for="reg-doc-tipo">
                    Tipo de Documento
                </label>
                <select
                    class="form-select"
                    id="reg-doc-tipo"
                    name="documento_tipo"
                    required
                    aria-describedby="<?= !empty($errors['documento_tipo']) ? 'reg-doc-tipo-error' : '' ?>"
                >
                    <option value="">Seleccionar...</option>
                    <?php foreach ($documentTypes as $code => $label): ?>
                        <option
                            value="<?= \Core\View::eAttr($code) ?>"
                            <?= ($old['documento_tipo'] ?? '') === $code ? 'selected' : '' ?>
                        >
                            <?= \Core\View::e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['documento_tipo'])): ?>
                    <span class="form-error" id="reg-doc-tipo-error" role="alert">
                        <?= \Core\View::e($errors['documento_tipo']) ?>
                    </span>
                <?php endif; ?>
            </div>

            <!-- Número de documento -->
            <div class="form-group<?= !empty($errors['documento_numero']) ? ' form-group--error' : '' ?>">
                <label class="form-label form-label--required" for="reg-doc-numero">
                    Número de Documento
                </label>
                <input
                    class="form-input"
                    type="text"
                    id="reg-doc-numero"
                    name="documento_numero"
                    value="<?= \Core\View::eAttr($old['documento_numero'] ?? '') ?>"
                    placeholder="Ej: 1234567890"
                    required
                    maxlength="20"
                    inputmode="numeric"
                    pattern="[0-9A-Za-z]+"
                    autocomplete="off"
                    aria-describedby="<?= !empty($errors['documento_numero']) ? 'reg-doc-numero-error' : '' ?>"
                >
                <?php if (!empty($errors['documento_numero'])): ?>
                    <span class="form-error" id="reg-doc-numero-error" role="alert">
                        <?= \Core\View::e($errors['documento_numero']) ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Teléfono -->
        <div class="form-group<?= !empty($errors['telefono']) ? ' form-group--error' : '' ?>">
            <label class="form-label" for="reg-telefono">
                Teléfono
                <span class="text-muted text-xs font-normal">(opcional)</span>
            </label>
            <div class="input-group">
                <span class="input-group__addon">+57</span>
                <input
                    class="form-input"
                    type="tel"
                    id="reg-telefono"
                    name="telefono"
                    value="<?= \Core\View::eAttr($old['telefono'] ?? '') ?>"
                    placeholder="3001234567"
                    maxlength="20"
                    inputmode="tel"
                    autocomplete="tel-national"
                    aria-describedby="<?= !empty($errors['telefono']) ? 'reg-telefono-error' : '' ?>"
                >
            </div>
            <?php if (!empty($errors['telefono'])): ?>
                <span class="form-error" id="reg-telefono-error" role="alert">
                    <?= \Core\View::e($errors['telefono']) ?>
                </span>
            <?php endif; ?>
        </div>
    </div>

    <!-- ==========================================
         SECCIÓN: Credenciales
         ========================================== -->
    <div class="form__section">
        <h2 class="form__section-title">Credenciales de Acceso</h2>

        <!-- Email -->
        <div class="form-group<?= !empty($errors['email']) ? ' form-group--error' : '' ?>">
            <label class="form-label form-label--required" for="reg-email">
                Correo electrónico
            </label>
            <div class="input-group">
                <span class="input-group__icon input-group__icon--left" aria-hidden="true">
                    <?= \Core\View::component('icon', ['name' => 'mail', 'size' => 18, 'class' => 'icon--muted']) ?>
                </span>
                <input
                    class="form-input form-input--icon-left"
                    type="email"
                    id="reg-email"
                    name="email"
                    value="<?= \Core\View::eAttr($old['email'] ?? '') ?>"
                    placeholder="tu@correo.com"
                    required
                    maxlength="255"
                    autocomplete="email"
                    inputmode="email"
                    aria-describedby="reg-email-hint<?= !empty($errors['email']) ? ' reg-email-error' : '' ?>"
                >
            </div>
            <span class="form-hint" id="reg-email-hint">
                Se enviará un correo de verificación a esta dirección.
            </span>
            <?php if (!empty($errors['email'])): ?>
                <span class="form-error" id="reg-email-error" role="alert">
                    <?= \Core\View::e($errors['email']) ?>
                </span>
            <?php endif; ?>
        </div>

        <!-- Contraseña -->
        <div class="form-group<?= !empty($errors['password']) ? ' form-group--error' : '' ?>">
            <label class="form-label form-label--required" for="reg-password">
                Contraseña
            </label>
            <div class="input-group">
                <span class="input-group__icon input-group__icon--left" aria-hidden="true">
                    <?= \Core\View::component('icon', ['name' => 'lock', 'size' => 18, 'class' => 'icon--muted']) ?>
                </span>
                <input
                    class="form-input form-input--icon-left"
                    type="password"
                    id="reg-password"
                    name="password"
                    placeholder="Mínimo 8 caracteres"
                    required
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
                    aria-describedby="reg-password-hint<?= !empty($errors['password']) ? ' reg-password-error' : '' ?>"
                    style="padding-right: 3rem;"
                >
                <button
                    type="button"
                    class="input-group__btn"
                    id="toggle-reg-password"
                    aria-label="Mostrar contraseña"
                    onclick="
                        var inp = document.getElementById('reg-password');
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
            <span class="form-hint" id="reg-password-hint">
                Mínimo 8 caracteres. Se recomienda combinar letras, números y símbolos.
            </span>
            <?php if (!empty($errors['password'])): ?>
                <span class="form-error" id="reg-password-error" role="alert">
                    <?= \Core\View::e($errors['password']) ?>
                </span>
            <?php endif; ?>
        </div>

        <!-- Confirmar contraseña -->
        <div class="form-group<?= !empty($errors['password_confirm']) ? ' form-group--error' : '' ?>">
            <label class="form-label form-label--required" for="reg-password-confirm">
                Confirmar Contraseña
            </label>
            <div class="input-group">
                <span class="input-group__icon input-group__icon--left" aria-hidden="true">
                    <?= \Core\View::component('icon', ['name' => 'lock', 'size' => 18, 'class' => 'icon--muted']) ?>
                </span>
                <input
                    class="form-input form-input--icon-left"
                    type="password"
                    id="reg-password-confirm"
                    name="password_confirm"
                    placeholder="Repite tu contraseña"
                    required
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
                    aria-describedby="<?= !empty($errors['password_confirm']) ? 'reg-password-confirm-error' : '' ?>"
                    style="padding-right: 3rem;"
                >
                <button
                    type="button"
                    class="input-group__btn"
                    id="toggle-reg-password-confirm"
                    aria-label="Mostrar confirmación de contraseña"
                    onclick="
                        var inp = document.getElementById('reg-password-confirm');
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
            <?php if (!empty($errors['password_confirm'])): ?>
                <span class="form-error" id="reg-password-confirm-error" role="alert">
                    <?= \Core\View::e($errors['password_confirm']) ?>
                </span>
            <?php endif; ?>
        </div>
    </div>

    <!-- ==========================================
         TÉRMINOS Y CONDICIONES
         ========================================== -->
    <div class="form-group<?= !empty($errors['terms']) ? ' form-group--error' : '' ?> mb-6">
        <label class="form-checkbox">
            <input
                class="form-checkbox__input"
                type="checkbox"
                id="reg-terms"
                name="terms"
                value="1"
                required
                <?= !empty($old['terms']) ? 'checked' : '' ?>
                aria-describedby="<?= !empty($errors['terms']) ? 'reg-terms-error' : '' ?>"
            >
            <span class="form-checkbox__text text-sm">
                Acepto los
                <a href="<?= \Core\View::url('terminos') ?>" target="_blank" rel="noopener">
                    Términos y Condiciones
                </a>
                y la
                <a href="<?= \Core\View::url('privacidad') ?>" target="_blank" rel="noopener">
                    Política de Privacidad
                </a>
            </span>
        </label>
        <?php if (!empty($errors['terms'])): ?>
            <span class="form-error" id="reg-terms-error" role="alert">
                <?= \Core\View::e($errors['terms']) ?>
            </span>
        <?php endif; ?>
    </div>

    <!-- ==========================================
         BOTÓN: Submit
         ========================================== -->
    <button
        type="submit"
        class="btn btn--primary btn--block btn--lg"
        id="register-submit"
    >
        Crear Mi Cuenta
    </button>

</form>

<!-- ============================================
     FOOTER: Link a login
     ============================================ -->
<div class="auth__footer">
    ¿Ya tienes una cuenta?
    <a href="<?= \Core\View::url('auth/login') ?>">Inicia sesión</a>
</div>
