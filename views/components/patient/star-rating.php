<?php
/**
 * Componente: Sistema de Calificación (Estrellas)
 * CQTP-01
 */
$name = $name ?? 'puntuacion';
$required = $required ?? true;
?>
<fieldset class="border-0 p-0 m-0 text-center" aria-labelledby="rating-label">
    <legend id="rating-label" class="sr-only" style="position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); border: 0;">Califique su experiencia del 1 al 5</legend>
    <div class="star-rating">
        <?php for ($i = 5; $i >= 1; $i--): ?>
            <input type="radio" 
                   name="<?= \Core\View::eAttr($name) ?>" 
                   id="rating_<?= $i ?>" 
                   value="<?= $i ?>" 
                   class="star-rating__input" 
                   <?= $required ? 'required' : '' ?>
                   aria-label="<?= $i ?> estrellas">
            <label for="rating_<?= $i ?>" class="star-rating__label" title="<?= $i ?> estrellas">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" role="img">
                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                </svg>
            </label>
        <?php endfor; ?>
    </div>
</fieldset>
