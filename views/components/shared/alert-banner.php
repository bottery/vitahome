<?php
/**
 * Componente: Alerta Global (Banner)
 */
$alerta = $alerta ?? [];
if (empty($alerta)) return;

$prioridad = $alerta['prioridad'] ?? 'info';
$bgClass = 'bg-info-light border-info text-info-dark';
$iconColor = 'text-info';
$iconSvg = '<path d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />';

if ($prioridad === 'high' || ($alerta['tipo'] ?? '') === 'pago_requerido') {
    $bgClass = 'bg-error-light border-error text-error-dark';
    $iconColor = 'text-error';
    $iconSvg = '<path d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />';
} elseif ($prioridad === 'medium' || $prioridad === 'warning') {
    $bgClass = 'bg-warning-light border-warning text-warning-dark';
    $iconColor = 'text-warning';
    $iconSvg = '<path d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />';
}
?>
<aside class="panel p-4 mb-4 flex items-start alert-banner <?= $bgClass ?>" role="alert" aria-live="polite">
    <div class="mr-3 mt-1 <?= $iconColor ?>" aria-hidden="true">
        <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true" role="img">
            <?= $iconSvg ?>
        </svg>
    </div>
    <div class="flex-1">
        <p class="font-semibold text-sm mb-1 m-0"><?= \Core\View::e($alerta['mensaje'] ?? 'Alerta importante') ?></p>
        <?php if (!empty($alerta['accion'])): ?>
            <a href="<?= \Core\View::url($alerta['accion']) ?>" class="text-xs font-bold inline-block mt-2 alert-banner__link" aria-label="Resolver alerta: <?= \Core\View::e($alerta['mensaje'] ?? '') ?>">
                Resolver ahora
            </a>
        <?php endif; ?>
    </div>
</aside>
