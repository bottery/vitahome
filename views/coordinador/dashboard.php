<?php
/**
 * VitaHome MVP 1.0 — Vista: Dashboard (Coordinador)
 * ============================================================
 * Archivo:     views/coordinador/dashboard.php
 * Layout:      main.php
 * Descripción: Panel principal del Coordinador con KPIs de
 *              operación y actividad reciente.
 *
 * Variables recibidas del Controller:
 *   $metrics → Array con los datos de KPIs y actividad
 *
 * @package Views\Coordinador
 * @version 1.0.0
 * @author  Frontend PWA VitaHome
 */

$metrics = $metrics ?? [];

// Extracción segura de KPIs
$kpiPagosPendientes = $metrics['kpi_pagos_pendientes'] ?? 0;
$kpiPendientesAsignacion = $metrics['kpi_pendientes_asignacion'] ?? 0;
$kpiProfesionalesAtendiendo = $metrics['kpi_profesionales_atendiendo'] ?? 0;
$kpiServiciosHoy = $metrics['kpi_servicios_hoy'] ?? 0;

$actividadReciente = $metrics['actividad_reciente'] ?? [];
$icv = $metrics['icv'] ?? null;
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Centro Operativo</h1>
        <p class="text-muted mt-1">Resumen en tiempo real de la operación general de VitaHome.</p>
    </div>

    <!-- ==========================================
         SECCIÓN: KPIs Principales
         ========================================== -->
    <div class="d-grid md-gap-6 gap-4 mb-8" style="grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));">
        
        <!-- KPI 1: Pagos Pendientes -->
        <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--warning">
                <?= \Core\View::component('icon', ['name' => 'money', 'size' => 24]) ?>
            </div>
            <div class="stat-card__content">
                <div class="stat-card__label">Pagos Pendientes</div>
                <div class="stat-card__value"><?= \Core\View::e((string)$kpiPagosPendientes) ?></div>
            </div>
        </div>

        <!-- KPI 2: Pendientes de Asignación -->
        <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--error">
                <?= \Core\View::component('icon', ['name' => 'alert-triangle', 'size' => 24]) ?>
            </div>
            <div class="stat-card__content">
                <div class="stat-card__label">Sin Asignar</div>
                <div class="stat-card__value"><?= \Core\View::e((string)$kpiPendientesAsignacion) ?></div>
            </div>
        </div>

        <!-- KPI 3: Profesionales Atendiendo -->
        <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--info">
                <?= \Core\View::component('icon', ['name' => 'stethoscope', 'size' => 24]) ?>
            </div>
            <div class="stat-card__content">
                <div class="stat-card__label">En Atención</div>
                <div class="stat-card__value"><?= \Core\View::e((string)$kpiProfesionalesAtendiendo) ?></div>
            </div>
        </div>

        <!-- KPI 4: Servicios Hoy -->
        <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--success">
                <?= \Core\View::component('icon', ['name' => 'calendar', 'size' => 24]) ?>
            </div>
            <div class="stat-card__content">
                <div class="stat-card__label">Programados Hoy</div>
                <div class="stat-card__value"><?= \Core\View::e((string)$kpiServiciosHoy) ?></div>
            </div>
        </div>

        <!-- KPI 5: ICV Global (Épica 07) -->
        <?php if (is_array($icv)): ?>
        <div class="stat-card">
            <div class="stat-card__icon stat-card__icon--info">
                <?= \Core\View::component('icon', ['name' => 'star', 'size' => 24]) ?>
            </div>
            <div class="stat-card__content">
                <div class="stat-card__label">ICV Global</div>
                <div class="stat-card__value">
                    <?= $icv['icv_global'] !== null ? \Core\View::e((string)$icv['icv_global']) : '—' ?>
                </div>
                <div class="text-xs text-muted">
                    <?= \Core\View::e((string)$icv['respondidas']) ?> encuestas ·
                    <?= \Core\View::e((string)$icv['tasa_respuesta']) ?>% respuesta
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- ==========================================
         SECCIÓN: Actividad Reciente
         ========================================== -->
    <div class="panel mt-6">
        <?php \Core\View::addScript('js/dashboard.js'); \Core\View::addScript('js/coordinator.js'); ?>
<div class="dashboard-header">
            <h2 class="text-xl font-semibold text-primary">Actividad Reciente</h2>
        </div>
        <div class="panel__body">
            <?php if (empty($actividadReciente)): ?>
                <div class="empty-state py-8">
                    <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'inbox', 'size' => 30]) ?></span></div>
                    <h3 class="empty-state__title">No hay actividad reciente</h3>
                    <p class="empty-state__desc">El registro de operaciones aparecerá aquí.</p>
                </div>
            <?php else: ?>
                <ul class="steps" style="flex-direction: column; gap: var(--space-4);">
                    <?php foreach ($actividadReciente as $actividad): ?>
                        <li class="steps__item steps__item--completed" style="display: flex; gap: var(--space-3); flex: none; align-items: flex-start;">
                            <div class="steps__number"></div>
                            <div class="steps__label text-left w-full">
                                <div class="d-flex justify-between w-full">
                                    <span class="font-semibold text-sm"><?= \Core\View::e($actividad['titulo'] ?? 'Evento del sistema') ?></span>
                                    <span class="text-xs text-muted"><?= \Core\View::e($actividad['hora'] ?? '') ?></span>
                                </div>
                                <div class="text-xs text-secondary mt-1">
                                    <?= \Core\View::e($actividad['descripcion'] ?? '') ?>
                                </div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
