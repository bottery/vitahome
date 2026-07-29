<?php
/**
 * VitaHome MVP 1.0 — Vista: Asignación de Profesional (Coordinador)
 * ============================================================
 * Archivo:     views/coordinador/asignar.php
 * Layout:      main.php
 * Descripción: Muestra las recomendaciones del Motor MCAI y 
 *              permite al coordinador elegir el profesional.
 *
 * Variables recibidas del Controller:
 *   $solicitud_id → ID de la solicitud en proceso
 *   $candidatos   → Array de profesionales recomendados
 *
 * @package Views\Coordinador
 * @version 1.0.0
 * @author  Frontend PWA VitaHome
 */

$solicitud_id = $solicitud_id ?? 0;
$candidatos   = $candidatos ?? [];
$propuesta    = $propuesta ?? null; // O-5: propuesta D2 con score explicable
$esD2         = $propuesta !== null;
$propuestoId  = $esD2 ? (int)$propuesta['profesional_id'] : 0;
$factorLabels = ['icv' => 'Calificación', 'carga' => 'Carga del día', 'equidad' => 'Equidad semanal', 'experiencia' => 'Experiencia'];
$_csrf        = $_csrf ?? ''; // Si estuviera disponible
?>

<!-- Breadcrumb -->
<div class="mb-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb__item"><a href="<?= \Core\View::url('coordinador/dashboard') ?>" class="breadcrumb__link">Inicio</a></li>
            <li class="breadcrumb__item"><a href="<?= \Core\View::url('coordinador/bandeja') ?>" class="breadcrumb__link">Bandeja</a></li>
            <li class="breadcrumb__item breadcrumb__item--active" aria-current="page">Asignar Solicitud #<?= \Core\View::e((string)$solicitud_id) ?></li>
        </ol>
    </nav>
</div>

<!-- ==========================================
     SECCIÓN: Información de la Solicitud
     ========================================== -->
<div class="panel mb-6">
    <div class="panel__header">
        <h2 class="text-xl font-bold text-primary">Resumen de la Solicitud #<?= \Core\View::e((string)$solicitud_id) ?></h2>
    </div>
    <div class="panel__body">
        <div class="alert alert--info mb-0">
            <p class="text-sm">
                <strong>Atención:</strong> Estás a punto de asignar un profesional para esta solicitud. 
                Los profesionales listados a continuación han sido pre-filtrados por el Motor MCAI 
                basándose en proximidad, especialidad y disponibilidad.
            </p>
        </div>
        <!-- Nota: El backend en este sprint solo envía solicitud_id. 
             La data del paciente/servicio debe ser inyectada aquí en futuros sprints. -->
    </div>
</div>

<!-- ==========================================
     SECCIÓN: Recomendaciones MCAI
     ========================================== -->
<div class="panel">
    <div class="panel__header d-flex justify-between items-center">
        <div>
            <h2 class="text-xl font-bold text-primary"><?= $esD2 ? 'Propuesta del motor (Dispatch D2)' : 'Profesionales Recomendados (MCAI)' ?></h2>
            <p class="text-sm text-muted mt-1">
                <?= $esD2
                    ? 'El motor propone al mejor candidato con score explicable. Confirma con un clic o elige otro (el cambio pide motivo).'
                    : 'Selecciona un candidato para ejecutar la asignación.' ?>
            </p>
        </div>
        <div>
            <span class="badge badge--success"><?= $esD2 ? 'D2 · ' . \Core\View::e($propuesta['codigo']) : 'MCAI Activo' ?></span>
        </div>
    </div>
    
    <div class="panel__body">
        <?php if (empty($candidatos)): ?>
            <div class="empty-state py-6">
                <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'search', 'size' => 30]) ?></span></div>
                <h3 class="empty-state__title">No hay candidatos óptimos</h3>
                <p class="empty-state__desc">El motor MCAI no encontró profesionales que cumplan los criterios. Considera reasignar manualmente.</p>
            </div>
        <?php else: ?>
            <form method="POST" action="<?= \Core\View::url('coordinador/asignar') ?>" id="form-asignacion">
                <?= $_csrf ?>
                <input type="hidden" name="solicitud_id" value="<?= \Core\View::e((string)$solicitud_id) ?>">
                <input type="hidden" name="motivo_cambio" id="motivo_cambio" value="">
                
                <div class="d-grid md-gap-4 gap-3" style="grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));">
                    <?php foreach ($candidatos as $index => $candidato): ?>
                        <?php
                            $esPreferente = !empty($candidato['preferente']);
                            // El servicio MCAI expone el ID como 'profesional_id'
                            $candidatoId = $candidato['profesional_id'] ?? $candidato['id'] ?? '';
                            $radioId = "profesional_" . ($candidatoId !== '' ? $candidatoId : $index);
                            $esPropuesto = $esD2 && (int)$candidatoId === $propuestoId;
                        ?>
                        
                        <!-- Card tipo Radio -->
                        <label class="card card--clickable" for="<?= $radioId ?>" style="position: relative; display: block; cursor: pointer; border: 2px solid <?= $esPropuesto ? 'var(--color-primary)' : 'transparent' ?>;">
                            <div class="card__body">
                                
                                <div class="d-flex justify-between items-start mb-3">
                                    <div class="d-flex gap-3 items-center">
                                        <!-- Selector nativo oculto visualmente pero accesible -->
                                        <input
                                            type="radio"
                                            name="profesional_id"
                                            id="<?= $radioId ?>"
                                            value="<?= \Core\View::e((string)$candidatoId) ?>"
                                            required
                                            <?= $esPropuesto ? 'checked' : '' ?>
                                            style="width: 1.2rem; height: 1.2rem; margin-top: 2px;"
                                        >
                                        <div class="avatar avatar--md">
                                            <?= \Core\View::e(mb_strtoupper(mb_substr($candidato['nombre'] ?? 'P', 0, 1))) ?>
                                        </div>
                                        <div>
                                            <h3 class="font-bold text-md m-0"><?= \Core\View::e($candidato['nombre'] ?? 'Profesional') ?></h3>
                                            <p class="text-xs text-secondary mt-1"><?= \Core\View::e($candidato['especialidad'] ?? '') ?></p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="divider-h mb-3" style="height:1px; background-color:var(--border-color);"></div>
                                
                                <div class="d-flex justify-between items-center">
                                    <div class="text-sm">
                                        <?= \Core\View::component('icon', ['name' => 'star', 'size' => 14, 'class' => 'icon--warning']) ?>
                                        <span class="font-bold"><?= number_format((float)($candidato['icv'] ?? $candidato['calificacion'] ?? 0), 1) ?></span>
                                        <span class="text-muted text-xs">(<?= (int)($candidato['total_atenciones'] ?? 0) ?> atenciones)</span>
                                    </div>
                                    
                                    <?php if ($esPropuesto): ?>
                                        <span class="badge badge--info" style="font-size: 10px;">
                                            <?= \Core\View::component('icon', ['name' => 'sparkles', 'size' => 12]) ?> Propuesto
                                        </span>
                                    <?php elseif ($esPreferente): ?>
                                        <span class="badge" style="background-color: var(--color-primary-light); color: var(--color-primary); font-size: 10px;">
                                            <?= \Core\View::component('icon', ['name' => 'star', 'size' => 12]) ?> Preferente
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <?php if ($esD2 && isset($candidato['score'])): ?>
                                    <!-- O-5: score explicable -->
                                    <div class="mt-3 p-2 rounded-lg" style="background: var(--gray-50);">
                                        <div class="d-flex justify-between items-center mb-1">
                                            <span class="text-xs font-bold text-secondary">SCORE</span>
                                            <span class="font-bold text-primary money"><?= number_format((float)$candidato['score'], 1) ?> / 100</span>
                                        </div>
                                        <?php foreach (($candidato['desglose'] ?? []) as $d): ?>
                                            <div class="d-flex justify-between text-xs" style="gap:.5rem;">
                                                <span class="text-muted"><?= \Core\View::e($factorLabels[$d['factor']] ?? $d['factor']) ?> (<?= (int)$d['peso'] ?>%)</span>
                                                <span><?= number_format((float)$d['puntos'], 1) ?></span>
                                            </div>
                                        <?php endforeach; ?>
                                        <div class="text-xs text-muted mt-1">Hoy: <?= (int)($candidato['citas_dia'] ?? 0) ?> cita(s) · Semana: <?= (int)($candidato['citas_semana'] ?? 0) ?></div>
                                    </div>
                                <?php endif; ?>

                            </div>
                        </label>
                        
                    <?php endforeach; ?>
                </div>

                <div class="mt-6 d-flex justify-end gap-3 border-top pt-4" style="border-top: 1px solid var(--border-color);">
                    <a href="<?= \Core\View::url('coordinador/bandeja') ?>" class="btn btn--outline-primary">Cancelar</a>
                    <!-- Botón activo para asignar manualmente -->
                    <button type="submit" class="btn btn--primary">
                        Confirmar Asignación
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<style>
    /* Efecto visual al seleccionar un radio button dentro de la card */
    input[type="radio"]:checked + .avatar {
        box-shadow: 0 0 0 3px var(--color-primary-light);
    }
    input[type="radio"]:checked ~ * {
        /* Optional states inside checked card */
    }
</style>

<?php if ($esD2): ?>
<script>
    // O-5: si el coordinador elige a alguien distinto del propuesto,
    // el motor exige el motivo del cambio (insumo de re-entrenamiento).
    document.getElementById('form-asignacion').addEventListener('submit', function (e) {
        var propuesto = '<?= (int)$propuestoId ?>';
        var elegido = this.querySelector('input[name="profesional_id"]:checked');
        if (elegido && elegido.value !== propuesto) {
            var m = prompt('Elegiste a un profesional distinto del propuesto. ¿Por qué? (ayuda a mejorar el motor):');
            if (m === null || m.trim() === '') { e.preventDefault(); return; }
            document.getElementById('motivo_cambio').value = m.trim();
        }
    });
</script>
<?php endif; ?>
