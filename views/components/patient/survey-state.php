<?php
/**
 * Componente: Estado de Encuesta (Vacío, Completado, Expirado, Error)
 * CQTP-01
 */
$tipo = $tipo ?? 'empty'; // success, empty, expired, error
$titulo = $titulo ?? '';
$mensaje = $mensaje ?? '';
$accionUrl = $accionUrl ?? null;
$accionLabel = $accionLabel ?? 'Volver al inicio';

$icons = [
    'success' => '<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />',
    'empty' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />',
    'expired' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />',
    'error' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />'
];

$iconSvg = $icons[$tipo] ?? $icons['empty'];
$wrapperClass = "survey-state__icon-wrapper--{$tipo}";
?>
<section class="survey-state" aria-labelledby="survey-state-title">
    <div class="survey-state__icon-wrapper <?= $wrapperClass ?>">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" role="img">
            <?= $iconSvg ?>
        </svg>
    </div>
    <h2 id="survey-state-title" class="survey-state__title"><?= \Core\View::e($titulo) ?></h2>
    <p class="survey-state__text"><?= \Core\View::e($mensaje) ?></p>
    
    <?php if ($accionUrl): ?>
        <a href="<?= \Core\View::url($accionUrl) ?>" class="btn btn--primary btn--lg" style="border-radius: var(--radius-full);">
            <?= \Core\View::e($accionLabel) ?>
        </a>
    <?php endif; ?>
</section>
