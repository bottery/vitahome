<?php
/**
 * VitaHome MVP 1.0 — Vista: Centro de Alertas (Coordinador)
 * ============================================================
 * Archivo:     views/coordinador/alertas.php
 * Layout:      main.php
 * Descripción: Muestra notificaciones críticas, altas, medias y
 *              bajas sobre la operación del sistema.
 *
 * Variables recibidas del Controller:
 *   $alertas → Array de alertas provisto por el backend
 *
 * @package Views\Coordinador
 * @version 1.0.0
 * @author  Frontend PWA VitaHome
 */

$alertas = $alertas ?? [];

// Helper interno para colorizar la alerta basado en su prioridad
if (!function_exists('getAlertColorClass')) {
    function getAlertColorClass(string $prioridad): string {
        $p = strtolower(trim($prioridad));
        if ($p === 'crítica' || $p === 'critica') return 'border-error';
        if ($p === 'alta') return 'border-warning';
        if ($p === 'media') return 'border-info';
        return 'border-gray-300';
    }
}
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Centro de Alertas</h1>
        <p class="text-muted mt-1">Notificaciones operativas organizadas por prioridad.</p>
    </div>

    <div class="panel__body">
        <?php if (empty($alertas)): ?>
            <div class="empty-state py-8">
                <div class="empty-state__icon"><span class="icon-chip icon-chip--success icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'shield', 'size' => 30]) ?></span></div>
                <h3 class="empty-state__title">Todo bajo control</h3>
                <p class="empty-state__desc">No existen alertas activas en el sistema en este momento.</p>
            </div>
        <?php else: ?>
            <div class="d-flex flex-col gap-4">
                <?php foreach ($alertas as $alerta): ?>
                    <?php 
                        $prioridad = $alerta['prioridad'] ?? 'Baja';
                        $colorClass = getAlertColorClass($prioridad);
                    ?>
                    <div class="card" style="border-left: 4px solid var(--<?= str_replace('border-', 'color-', $colorClass) ?>); padding: var(--space-4);">
                        <div class="d-flex justify-between items-start gap-3">
                            <!-- Icono o Checkbox (simulado) -->
                            <div class="pt-1" aria-hidden="true">
                                <?php
                                    $iconAlerta = match ($colorClass) {
                                        'border-error'   => ['alert-circle',   'icon-chip--danger'],
                                        'border-warning' => ['alert-triangle', 'icon-chip--warning'],
                                        'border-info'    => ['info',           'icon-chip--info'],
                                        default          => ['bell',           'icon-chip--neutral'],
                                    };
                                ?>
                                <span class="icon-chip <?= $iconAlerta[1] ?>" style="width:36px; height:36px;">
                                    <?= \Core\View::component('icon', ['name' => $iconAlerta[0], 'size' => 19]) ?>
                                </span>
                            </div>

                            <!-- Contenido Principal -->
                            <div class="flex-1 min-w-0">
                                <div class="d-flex flex-wrap items-center gap-2 mb-1">
                                    <h3 class="font-bold text-md text-primary m-0">
                                        <?= \Core\View::e($alerta['tipo'] ?? 'Notificación') ?>
                                    </h3>
                                    <span class="badge" style="background-color: var(--gray-100); color: var(--text-secondary); font-size: 10px;">
                                        Prioridad: <?= \Core\View::e($prioridad) ?>
                                    </span>
                                </div>
                                <p class="text-sm text-secondary mb-2" style="line-height: 1.4;">
                                    <?= \Core\View::e($alerta['descripcion'] ?? '') ?>
                                </p>
                                
                                <div class="d-flex flex-wrap gap-4 items-center">
                                    <!-- Solicitud Relacionada -->
                                    <?php if (!empty($alerta['solicitud_id'])): ?>
                                        <a href="<?= \Core\View::url('coordinador/bandeja') ?>" class="text-sm font-medium" style="color: var(--color-primary); text-decoration: none; display:inline-flex; align-items:center; gap:4px;">
                                            <?= \Core\View::component('icon', ['name' => 'chevron-right', 'size' => 14]) ?> Solicitud #<?= \Core\View::e($alerta['solicitud_codigo'] ?? $alerta['solicitud_id']) ?>
                                        </a>
                                    <?php endif; ?>
                                    
                                    <!-- Fecha -->
                                    <span class="text-xs text-muted" style="display:inline-flex; align-items:center; gap:4px;">
                                        <?= \Core\View::component('icon', ['name' => 'clock', 'size' => 13]) ?> <?= \Core\View::e($alerta['fecha'] ?? date('Y-m-d H:i')) ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Acciones (Marcar leída) -->
                            <div>
                                <button type="button" class="btn btn--icon" title="Marcar como leída" onclick="this.closest('.card').style.display='none';">
                                    <?= \Core\View::component('icon', ['name' => 'x', 'size' => 18, 'class' => 'icon--muted']) ?>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
