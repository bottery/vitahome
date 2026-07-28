<?php
/**
 * Componente: Timeline Tracker
 */
$timeline = $timeline ?? ['paso_actual' => 1, 'total_pasos' => 5, 'descripcion_corta' => ''];
$pasoActual = (int)($timeline['paso_actual'] ?? 1);
$totalPasos = (int)($timeline['total_pasos'] ?? 5);
$descripcion = $timeline['descripcion_corta'] ?? '';

// Calcular porcentaje de progreso
$porcentaje = ($totalPasos > 1) ? (($pasoActual - 1) / ($totalPasos - 1)) * 100 : 0;
?>
<div class="timeline-tracker" aria-label="Progreso de la atención">
    <div class="timeline-tracker__header">
        <span class="text-sm font-semibold text-primary-dark"><?= \Core\View::e($descripcion) ?></span>
        <span class="text-xs font-medium text-secondary-dark" aria-label="Paso <?= $pasoActual ?> de <?= $totalPasos ?>">Paso <?= $pasoActual ?> de <?= $totalPasos ?></span>
    </div>
    
    <div class="timeline-tracker__bg" role="progressbar" aria-valuenow="<?= $porcentaje ?>" aria-valuemin="0" aria-valuemax="100">
        <!-- El ancho porcentual es dinámico y requiere inline CSS -->
        <div class="timeline-tracker__fill" style="width: <?= $porcentaje ?>%;"></div>
    </div>
    
    <div class="timeline-tracker__steps" aria-hidden="true">
        <?php for ($i = 1; $i <= $totalPasos; $i++): ?>
            <?php 
                $isCompleted = $i <= $pasoActual;
                $isCurrent = $i === $pasoActual;
                $stepClass = $isCurrent ? 'timeline-tracker__step--current' : ($isCompleted ? 'timeline-tracker__step--completed' : 'timeline-tracker__step--pending');
            ?>
            <div class="timeline-tracker__step <?= $stepClass ?>"></div>
        <?php endfor; ?>
    </div>
</div>
