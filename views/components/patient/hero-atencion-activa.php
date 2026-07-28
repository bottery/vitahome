<?php
/**
 * Componente: Hero Atención Activa
 */
$atencion = $atencion ?? null;
if (!$atencion || !($atencion['existe'] ?? false)) return;

$estado = $atencion['estado'] ?? [];
$badgeColor = $estado['badge'] ?? 'primary';
$etaMinutos = $atencion['eta_minutos'] ?? null;
$proximoPaso = $atencion['proximo_paso_paciente'] ?? null;

$bgClass = "bg-{$badgeColor}-light";
$textClass = "text-{$badgeColor}-dark";
$borderClass = "border-{$badgeColor}";
?>
<section class="hero-atencion mb-6 overflow-hidden" aria-labelledby="hero-atencion-title">
    
    <!-- Encabezado de Estado -->
    <header class="p-5 hero-atencion__header <?= $bgClass ?> <?= $borderClass ?>">
        <div class="flex justify-between items-start">
            <div>
                <span class="text-xs font-bold uppercase hero-atencion__label <?= $textClass ?>">Estado Actual</span>
                <span class="text-xs font-bold uppercase ml-2 opacity-70 <?= $textClass ?>">| Ticket: <?= \Core\View::e($atencion['codigo'] ?? 'N/A') ?></span>
                <h2 id="hero-atencion-title" class="text-2xl font-bold m-0 hero-atencion__title <?= $textClass ?>"><?= \Core\View::e($estado['nombre'] ?? 'Atención en curso') ?></h2>
                <p class="text-sm mt-1 mb-0 opacity-90 <?= $textClass ?>"><?= \Core\View::e($atencion['servicio'] ?? '') ?></p>
            </div>
            
            <?php if ($etaMinutos !== null): ?>
            <div class="text-center hero-atencion__eta" aria-label="Tiempo estimado de llegada: <?= $etaMinutos ?> minutos">
                <span class="hero-atencion__eta-label text-muted">Llega en</span>
                <span class="text-xl font-bold text-primary hero-atencion__eta-value"><?= $etaMinutos ?> min</span>
            </div>
            <?php endif; ?>
        </div>
    </header>

    <!-- Cuerpo de la Atención -->
    <div class="p-5">
        
        <!-- Timeline -->
        <?php if (!empty($atencion['timeline'])): ?>
            <?= \Core\View::component('patient/timeline-tracker', ['timeline' => $atencion['timeline']]) ?>
        <?php endif; ?>

        <!-- Próximo Paso -->
        <?php if ($proximoPaso): ?>
            <div class="mt-4 p-4 flex items-center bg-warning-light text-warning-dark hero-atencion__action border-warning" role="alert">
                <div class="mr-3 text-warning">
                    <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true" role="img"><path d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <div class="flex-1">
                    <span class="font-bold uppercase hero-atencion__action-label">Acción Requerida</span>
                    <span class="text-sm font-medium text-primary-dark"><?= \Core\View::e($proximoPaso) ?></span>
                </div>
                <?php if (!empty($atencion['proximo_paso_url'])): ?>
                    <a href="<?= \Core\View::url($atencion['proximo_paso_url']) ?>" class="btn btn--primary btn--sm ml-3" style="white-space:nowrap;">
                        Pagar ahora
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Profesional -->
        <?php if (!empty($atencion['profesional'])): ?>
            <?= \Core\View::component('patient/profesional-card', ['profesional' => $atencion['profesional']]) ?>
        <?php endif; ?>

    </div>
</section>
