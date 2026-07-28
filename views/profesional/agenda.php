<?php
/**
 * VitaHome MVP 1.0 — Vista: Agenda (Profesional)
 * ============================================================
 * Archivo:     views/profesional/agenda.php
 * Descripción: Centro de trabajo para el profesional. Muestra
 *              la agenda dividida en Hoy y Próximos.
 *
 * Variables recibidas del Controller:
 *   $agenda → Array con claves 'hoy' y 'proximos'
 *   $title  → Título de la vista
 *
 * @package Views\Profesional
 * @version 1.0.0
 */

$agenda = $agenda ?? ['hoy' => [], 'proximos' => []];

// Si el backend envía un listado plano, lo organizamos de forma segura
if (isset($agenda[0])) {
    $hoy = [];
    $proximos = [];
    $todayStr = date('Y-m-d');
    foreach ($agenda as $cita) {
        if (($cita['fecha'] ?? $cita['fecha_solicitud'] ?? '') === $todayStr) {
            $hoy[] = $cita;
        } else {
            $proximos[] = $cita;
        }
    }
} else {
    $hoy = $agenda['hoy'] ?? [];
    $proximos = $agenda['proximos'] ?? [];
}

/**
 * Función para renderizar una tarjeta de cita (DRY)
 */
if (!function_exists('renderCitaCard')) {
    function renderCitaCard($cita) {
        $id = $cita['id'] ?? 0;
        $codigo = $cita['codigo'] ?? 'N/A';
        $paciente = $cita['paciente_nombre'] ?? 'Paciente sin nombre';
        $especialidad = $cita['especialidad'] ?? '';
        $modalidad = $cita['modalidad'] ?? '';
        $direccion = $cita['direccion'] ?? '';
        $fecha = $cita['fecha'] ?? $cita['fecha_solicitud'] ?? '';
        $hora = substr($cita['hora_inicio'] ?? '', 0, 5);
        $duracion = $cita['duracion_estimada'] ?? '60 min';
        $estado = $cita['estado'] ?? 'Programado';
        
        $esPreferente = !empty($cita['es_preferente']);
        $esPrimeraAten = !empty($cita['es_primera_atencion']);
        $esReasignado = !empty($cita['es_reasignado']);
        
        // Determinar si es domicilio (Modalidad ID 1 suele ser Domicilio, 
        // pero verificamos también por string por seguridad).
        $esDomicilio = (strpos(strtolower($modalidad), 'domicilio') !== false || ($cita['modalidad_id'] ?? 0) == 1);

        ob_start();
        ?>
        <div class="card card--status" style="border-left-color: var(--color-primary);">
            <?php \Core\View::addScript('js/dashboard.js'); \Core\View::addScript('js/professional.js'); ?>
<div class="agenda-header">
                <div>
                    <span class="font-bold text-md text-primary">#<?= \Core\View::e($codigo) ?></span>
                    <div class="d-flex flex-wrap gap-1 mt-1">
                        <?php if ($esPreferente): ?>
                            <span class="badge" style="background-color: var(--color-warning-light); color: var(--color-warning); font-size: 10px;"><?= \Core\View::component('icon', ['name' => 'star', 'size' => 12]) ?> Preferente</span>
                        <?php endif; ?>
                        <?php if ($esPrimeraAten): ?>
                            <span class="badge" style="background-color: var(--color-success-light); color: var(--color-success); font-size: 10px;"><span class="badge__dot"></span> 1ra Atención</span>
                        <?php endif; ?>
                        <?php if ($esReasignado): ?>
                            <span class="badge" style="background-color: var(--gray-200); color: var(--text-secondary); font-size: 10px;"><?= \Core\View::component('icon', ['name' => 'repeat', 'size' => 12]) ?> Reasignado</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="d-flex flex-col items-end gap-1">
                    <span class="badge" style="background-color: var(--gray-100); color: var(--text-primary); font-size: 11px;">
                        <?= \Core\View::e($estado) ?>
                    </span>
                </div>
            </div>

            <div class="card__body d-flex flex-col gap-2">
                <div class="d-flex items-center gap-3 mb-2">
                    <div class="avatar avatar--md bg-primary text-white">
                        <?= \Core\View::e(mb_strtoupper(mb_substr($paciente, 0, 1))) ?>
                    </div>
                    <div>
                        <h3 class="font-bold text-md m-0"><?= \Core\View::e($paciente) ?></h3>
                        <p class="text-xs text-secondary mt-1"><?= \Core\View::e($especialidad) ?> &bull; <?= \Core\View::e($modalidad) ?></p>
                    </div>
                </div>

                <div class="divider-h my-1" style="height:1px; background-color:var(--border-color);"></div>

                <div class="d-flex justify-between items-center text-sm">
                    <span class="text-secondary">Fecha y Hora:</span>
                    <span class="font-medium"><?= \Core\View::e($fecha) ?> &bull; <?= \Core\View::e($hora) ?></span>
                </div>
                
                <div class="d-flex justify-between items-center text-sm">
                    <span class="text-secondary">Duración:</span>
                    <span class="font-medium" style="display:inline-flex; align-items:center; gap:4px;"><?= \Core\View::component('icon', ['name' => 'clock', 'size' => 14, 'class' => 'icon--muted']) ?> <?= \Core\View::e($duracion) ?></span>
                </div>

                <?php if ($esDomicilio && $direccion): ?>
                    <div class="d-flex justify-between items-center text-sm">
                        <span class="text-secondary">Dirección:</span>
                        <span class="font-medium text-right" style="max-width: 60%; line-height: 1.2;">
                            <?= \Core\View::component('icon', ['name' => 'map-pin', 'size' => 14, 'class' => 'icon--muted']) ?> <?= \Core\View::e($direccion) ?>
                        </span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card__footer justify-end">
                <a href="<?= \Core\View::url('profesional/cita/detalle?id=' . $id) ?>" class="btn btn--primary btn--sm" aria-label="Ver detalle de cita con <?= \Core\View::e($paciente) ?>">
                    Ver Detalle
                </a>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary"><?= \Core\View::e($title ?? 'Centro de Trabajo') ?></h1>
        <p class="text-muted mt-1">Gestiona tus atenciones programadas.</p>
    </div>

    <!-- BLOQUE 1: HOY -->
    <div class="mb-8">
        <h2 class="text-xl font-bold mb-4 d-flex items-center gap-2">
            <?= \Core\View::component('icon', ['name' => 'sun', 'size' => 20, 'class' => 'icon--warning']) ?> Agenda para Hoy
            <span class="badge badge--primary"><?= count($hoy) ?></span>
        </h2>
        
        <?php if (empty($hoy)): ?>
            <div class="empty-state py-6 bg-gray-50 rounded-lg">
                <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'sun', 'size' => 30]) ?></span></div>
                <h3 class="empty-state__title">Día libre</h3>
                <p class="empty-state__desc">No tienes servicios programados para hoy.</p>
            </div>
        <?php else: ?>
            <div class="d-grid md-gap-6 gap-4" style="grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));">
                <?php foreach ($hoy as $cita) { echo renderCitaCard($cita); } ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- BLOQUE 2: PRÓXIMOS -->
    <div>
        <h2 class="text-xl font-bold mb-4 d-flex items-center gap-2">
            <?= \Core\View::component('icon', ['name' => 'calendar', 'size' => 20, 'class' => 'icon--primary']) ?> Próximos Servicios
            <span class="badge" style="background-color: var(--gray-200); color: var(--text-secondary);"><?= count($proximos) ?></span>
        </h2>
        
        <?php if (empty($proximos)): ?>
            <div class="empty-state py-6 bg-gray-50 rounded-lg">
                <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'calendar', 'size' => 30]) ?></span></div>
                <h3 class="empty-state__title">Agenda despejada</h3>
                <p class="empty-state__desc">No hay servicios programados para los próximos días.</p>
            </div>
        <?php else: ?>
            <div class="d-grid md-gap-6 gap-4" style="grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));">
                <?php foreach ($proximos as $cita) { echo renderCitaCard($cita); } ?>
            </div>
        <?php endif; ?>
    </div>
</div>
