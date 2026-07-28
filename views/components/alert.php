<?php
/**
 * VitaHome MVP 1.0 — Componente: Alert
 * ============================================================
 * Archivo:     views/components/alert.php
 * Descripción: Componente de alertas/flash messages reutilizable.
 *              Soporta 4 tipos: success, error, warning, info.
 *              Opcionalmente dismissible (botón cerrar).
 *
 * Variables recibidas (via View::component):
 *   $type        → Tipo de alerta: 'success'|'error'|'warning'|'info' (string)
 *   $message     → Mensaje a mostrar (string)
 *   $title       → Título opcional de la alerta (string, opcional)
 *   $dismissible → Si se puede cerrar con botón (bool, default: true)
 *
 * Uso:
 *   <?= \Core\View::component('alert', [
 *       'type'        => 'success',
 *       'message'     => 'Operación exitosa',
 *       'dismissible' => true,
 *   ]) ?>
 *
 * @package Views\Components
 * @version 1.0.0
 * @author  Frontend PWA VitaHome
 */

$type        = $type ?? 'info';
$message     = $message ?? '';
$title       = $title ?? '';
$dismissible = $dismissible ?? true;

// Validar tipo
$validTypes = ['success', 'error', 'warning', 'info'];
if (!in_array($type, $validTypes, true)) {
    $type = 'info';
}

// Mapeo de iconos por tipo
$icons = [
    'success' => '✅',
    'error'   => '❌',
    'warning' => '⚠️',
    'info'    => 'ℹ️',
];

// Mapeo de roles ARIA
$ariaRoles = [
    'success' => 'status',
    'error'   => 'alert',
    'warning' => 'alert',
    'info'    => 'status',
];

$icon     = $icons[$type];
$ariaRole = $ariaRoles[$type];
?>

<?php if (!empty($message)): ?>
<div
    class="alert alert--<?= $type ?>"
    role="<?= $ariaRole ?>"
    aria-live="<?= $type === 'error' || $type === 'warning' ? 'assertive' : 'polite' ?>"
>
    <!-- Icono -->
    <span class="alert__icon" aria-hidden="true"><?= $icon ?></span>

    <!-- Contenido -->
    <div class="alert__content">
        <?php if (!empty($title)): ?>
            <div class="alert__title"><?= \Core\View::e($title) ?></div>
        <?php endif; ?>
        <div><?= \Core\View::e($message) ?></div>
    </div>

    <!-- Botón cerrar -->
    <?php if ($dismissible): ?>
        <button
            type="button"
            class="alert__dismiss"
            aria-label="Cerrar alerta"
            onclick="this.closest('.alert').remove()"
        >
            ✕
        </button>
    <?php endif; ?>
</div>
<?php endif; ?>
