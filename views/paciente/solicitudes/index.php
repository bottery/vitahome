<?php
/**
 * VitaHome MVP 1.0 — Vista: Listado de Solicitudes (Paciente)
 * ============================================================
 * Archivo:     views/paciente/solicitar/index.php (wait, it's solicitudes/index.php)
 * Layout:      main.php
 * Descripción: Centro de Seguimiento. Muestra las solicitudes
 *              del paciente en un layout de Cards responsive.
 *
 * Variables recibidas del Controller:
 *   $solicitudes → Array de solicitudes con la información del Backend
 *   $title       → Título de la vista
 *
 * @package Views\Paciente
 * @version 1.0.0
 * @author  Frontend PWA VitaHome
 */

$solicitudes = $solicitudes ?? [];

/**
 * Función auxiliar para formatear la clase CSS del badge de estado.
 * Transforma ej: "Pago Pendiente" en "pago-pendiente".
 */
if (!function_exists('getBadgeClass')) {
    function getBadgeClass(string $estado): string {
        $slug = strtolower(str_replace(' ', '-', trim($estado)));
        return 'badge--' . $slug;
    }
}
?>

<div class="panel">
    <div class="panel__header d-flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-primary"><?= \Core\View::e($title ?? 'Mis Solicitudes') ?></h1>
            <p class="text-muted mt-1">Centro de seguimiento de tus atenciones y videoconsultas.</p>
        </div>
        <a href="<?= \Core\View::url('paciente/solicitar') ?>" class="btn btn--primary hidden-mobile">
            + Nueva Solicitud
        </a>
    </div>

    <div class="panel__body">
        <!-- Mostrar Empty State si no hay solicitudes -->
        <?php if (empty($solicitudes)): ?>
            <div class="empty-state">
                <div class="empty-state__icon" aria-hidden="true"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'clipboard', 'size' => 30]) ?></span></div>
                <h3 class="empty-state__title">Aún no tienes solicitudes</h3>
                <p class="empty-state__desc">Cuando programes una atención domiciliaria o videoconsulta, aparecerá aquí.</p>
                <div class="mt-4">
                    <a href="<?= \Core\View::url('paciente/solicitar') ?>" class="btn btn--primary">
                        Solicitar mi primer servicio
                    </a>
                </div>
            </div>
        <?php else: ?>
            <!-- Botón de nueva solicitud visible solo en móvil (porque el de arriba está hidden) -->
            <div class="mb-4 visible-mobile">
                <a href="<?= \Core\View::url('paciente/solicitar') ?>" class="btn btn--primary btn--block">
                    + Nueva Solicitud
                </a>
            </div>

            <!-- Grid de Cards Responsive -->
            <div class="d-grid md-gap-6 gap-4" style="grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));">
                
                <?php foreach ($solicitudes as $solicitud): ?>
                    <?php 
                        // Cálculos financieros seguros
                        $valorTotal = (float)($solicitud['valor_total'] ?? 0);
                        $valorPagado = (float)($solicitud['valor_pagado'] ?? 0);
                        $saldoPendiente = max(0, $valorTotal - $valorPagado);
                        
                        $estadoNom = $solicitud['estado'] ?? 'Desconocido';
                        $estadoPagoNom = $solicitud['estado_pago'] ?? 'Pendiente';
                        $id = $solicitud['id'] ?? 0;
                    ?>
                    
                    <div class="card card--status card--status-<?= getBadgeClass($estadoNom) ?>">
                        <!-- Header de la Card -->
                        <div class="card__header">
                            <div>
                                <span class="font-bold text-md text-primary">#<?= \Core\View::e($solicitud['codigo'] ?? 'N/A') ?></span>
                                <div class="text-xs text-muted mt-1">
                                    <?= \Core\View::e($solicitud['fecha_solicitud'] ?? '') ?> 
                                    a las <?= \Core\View::e(substr($solicitud['hora_inicio'] ?? '', 0, 5)) ?>
                                </div>
                            </div>
                            <span class="badge <?= getBadgeClass($estadoNom) ?>">
                                <?= \Core\View::e($estadoNom) ?>
                            </span>
                        </div>

                        <!-- Body de la Card -->
                        <div class="card__body">
                            <div class="d-flex flex-col gap-2">
                                <div class="d-flex justify-between">
                                    <span class="text-secondary text-sm">Especialidad:</span>
                                    <span class="font-medium text-sm"><?= \Core\View::e($solicitud['especialidad'] ?? 'No definida') ?></span>
                                </div>
                                <div class="d-flex justify-between">
                                    <span class="text-secondary text-sm">Modalidad:</span>
                                    <span class="font-medium text-sm"><?= \Core\View::e($solicitud['modalidad'] ?? 'No definida') ?></span>
                                </div>
                                <div class="d-flex justify-between">
                                    <span class="text-secondary text-sm">Profesional:</span>
                                    <span class="font-medium text-sm text-right"><?= \Core\View::e($solicitud['profesional_nombre'] ?? 'Pendiente de asignación') ?></span>
                                </div>
                                
                                <div class="divider-h my-2" style="height:1px; background-color:var(--border-color);"></div>
                                
                                <!-- Información Financiera -->
                                <div class="d-flex justify-between items-center mb-1">
                                    <span class="text-secondary text-sm font-semibold">Estado Pago:</span>
                                    <span class="badge <?= getBadgeClass($estadoPagoNom) ?>">
                                        <?= \Core\View::e($estadoPagoNom) ?>
                                    </span>
                                </div>
                                <div class="d-flex justify-between">
                                    <span class="text-secondary text-sm">Valor Total:</span>
                                    <span class="text-sm">$<?= number_format($valorTotal, 2) ?></span>
                                </div>
                                <div class="d-flex justify-between">
                                    <span class="text-secondary text-sm">Pagado:</span>
                                    <span class="text-sm text-success">$<?= number_format($valorPagado, 2) ?></span>
                                </div>
                                <?php if ($saldoPendiente > 0): ?>
                                    <div class="d-flex justify-between mt-1">
                                        <span class="text-secondary text-sm font-bold text-error">Saldo Pendiente:</span>
                                        <span class="text-sm font-bold text-error">$<?= number_format($saldoPendiente, 2) ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Footer de la Card con acciones -->
                        <div class="card__footer">
                            <?php if (!empty($solicitud['puede_cancelar'])): ?>
                                <a href="<?= \Core\View::url('paciente/solicitudes/detalle?id=' . $id) ?>" class="btn btn--outline-error btn--sm">
                                    Cancelar
                                </a>
                            <?php endif; ?>
                            <a href="<?= \Core\View::url('paciente/solicitudes/detalle?id=' . $id) ?>" class="btn btn--primary btn--sm">
                                Ver Detalle
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
