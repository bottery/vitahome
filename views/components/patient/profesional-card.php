<?php
/**
 * Componente: Profesional Card
 */
$profesional = $profesional ?? [];
if (empty($profesional)) return;

$nombre = $profesional['nombre'] ?? 'Profesional Médico';
$especialidad = $profesional['especialidad'] ?? '';
$registro = $profesional['registro_medico'] ?? '';
$calificacion = number_format((float)($profesional['calificacion'] ?? 0), 1);
$fotoUrl = !empty($profesional['foto_url']) ? \Core\View::asset($profesional['foto_url']) : null;
?>
<article class="profesional-card flex items-center p-4 mt-4" aria-label="Información del profesional asignado">
    <div class="profesional-card__avatar-wrapper">
        <?php if ($fotoUrl): ?>
            <img src="<?= $fotoUrl ?>" alt="Foto de <?= \Core\View::eAttr($nombre) ?>" class="profesional-card__img">
        <?php else: ?>
            <div class="profesional-card__initial" aria-hidden="true">
                <?= mb_substr($nombre, 0, 1) ?>
            </div>
        <?php endif; ?>
        <!-- Badge de verificado -->
        <div class="profesional-card__badge" aria-label="Profesional verificado" title="Profesional verificado">
            <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true" role="img"><path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </div>
    </div>
    
    <div class="flex-1">
        <h3 class="text-md font-bold text-primary m-0 mb-1"><?= \Core\View::e($nombre) ?></h3>
        <p class="text-sm text-secondary m-0 mb-1"><?= \Core\View::e($especialidad) ?></p>
        <div class="flex items-center text-xs text-muted gap-2">
            <span class="bg-gray-100 rounded px-2 py-1"><?= \Core\View::e($registro) ?></span>
            
            <?php if ($calificacion > 0): ?>
            <span class="flex items-center profesional-card__rating" aria-label="Calificación: <?= $calificacion ?> estrellas">
                <svg width="14" height="14" fill="currentColor" viewBox="0 0 20 20" class="mr-1" aria-hidden="true" role="img">
                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                </svg>
                <?= $calificacion ?>
            </span>
            <?php endif; ?>
        </div>
    </div>
</article>
