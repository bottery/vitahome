<?php
/**
 * Vista: Principal de Encuesta (CQTP-01)
 */
$encuesta = $encuesta ?? null;
$estado = $estado ?? null; // Si existe, prioriza mostrar un estado (ej. 'success', 'error', 'expired')

$title = 'Evaluación de Calidad';
?>

<div class="pb-6" style="max-width: 600px; margin: 0 auto;">
    <header class="mb-6">
        <h1 class="text-2xl font-bold text-primary mb-1">Tu opinión importa</h1>
        <p class="text-muted text-sm m-0">Ayúdanos a mejorar nuestros servicios de salud.</p>
    </header>

    <?php if ($estado === 'success'): ?>
        <?= \Core\View::component('patient/survey-state', [
            'tipo' => 'success',
            'titulo' => '¡Gracias por tu feedback!',
            'mensaje' => 'Tu evaluación ha sido guardada. Nos ayuda a mantener los más altos estándares de calidad.',
            'accionUrl' => 'paciente/dashboard',
            'accionLabel' => 'Volver al inicio'
        ]) ?>
    
    <?php elseif ($estado === 'expired'): ?>
        <?= \Core\View::component('patient/survey-state', [
            'tipo' => 'expired',
            'titulo' => 'Encuesta expirada',
            'mensaje' => 'El tiempo para evaluar esta atención ha finalizado. Agradecemos tu intención.',
            'accionUrl' => 'paciente/dashboard',
            'accionLabel' => 'Volver al inicio'
        ]) ?>

    <?php elseif ($estado === 'error'): ?>
        <?= \Core\View::component('patient/survey-state', [
            'tipo' => 'error',
            'titulo' => 'Error al guardar',
            'mensaje' => 'Hubo un problema al procesar tu calificación. Por favor intenta de nuevo más tarde.',
            'accionUrl' => 'paciente/dashboard',
            'accionLabel' => 'Volver al inicio'
        ]) ?>

    <?php elseif (!$encuesta): ?>
        <?= \Core\View::component('patient/survey-state', [
            'tipo' => 'empty',
            'titulo' => 'Sin encuestas pendientes',
            'mensaje' => 'No tienes evaluaciones de calidad pendientes en este momento.',
            'accionUrl' => 'paciente/dashboard',
            'accionLabel' => 'Volver al inicio'
        ]) ?>

    <?php else: ?>
        <!-- Formulario de Evaluación Activa -->
<?php \Core\View::addScript('js/survey.js'); ?>
        <form action="<?= \Core\View::url('paciente/encuestas/responder') ?>" method="POST" class="card p-5">

            <?= \Core\View::csrf() ?>
            <input type="hidden" name="encuesta_id" value="<?= \Core\View::eAttr($encuesta['encuesta_id'] ?? '') ?>">

            <div class="mb-6 text-center">
                <h2 class="text-md font-bold text-primary mb-1">¿Cómo calificarías tu atención con <?= \Core\View::e($encuesta['evaluado_nombre'] ?? 'el profesional') ?>?</h2>
                <p class="text-xs text-muted mb-4">
                    Servicio <?= \Core\View::e($encuesta['solicitud_codigo'] ?? '') ?>
                    del <?= \Core\View::e($encuesta['fecha_servicio'] ?? date('Y-m-d')) ?>
                </p>
                
                <!-- Sistema de Calificación Reutilizable -->
                <?= \Core\View::component('patient/star-rating', ['name' => 'puntuacion', 'required' => true]) ?>
            </div>

            <div class="mb-6">
                <label for="comentario" class="block text-sm font-bold text-primary mb-2">Cuéntanos más sobre tu experiencia (Opcional)</label>
                <!-- Campo de Comentarios Reutilizable -->
                <textarea name="comentario" id="comentario" class="survey-textarea" placeholder="¿Qué salió bien? ¿Qué podemos mejorar?"></textarea>
            </div>

            <button type="submit" class="btn btn--primary btn--block btn--lg" style="border-radius: var(--radius-full);">
                Enviar Calificación
            </button>
        </form>
    <?php endif; ?>
</div>

<?php \Core\View::addScript('js/survey.js'); ?>
