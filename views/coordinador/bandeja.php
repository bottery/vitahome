<?php
/**
 * VitaHome MVP 1.0 — Vista: Bandeja de Trabajo (Coordinador)
 * ============================================================
 * Archivo:     views/coordinador/bandeja.php
 * Layout:      main.php
 * Descripción: Lista de solicitudes que requieren la acción
 *              del coordinador (validar pago, asignar, etc).
 *
 * Variables recibidas del Controller:
 *   $solicitudes → Array con solicitudes
 *
 * @package Views\Coordinador
 * @version 1.0.0
 * @author  Frontend PWA VitaHome
 */

$solicitudes = $solicitudes ?? [];

if (!function_exists('getBadgeClass')) {
    function getBadgeClass(string $estado): string {
        $slug = strtolower(str_replace(' ', '-', trim($estado)));
        return 'badge--' . $slug;
    }
}
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Bandeja de Trabajo</h1>
        <p class="text-muted mt-1">Gestión operativa: Validaciones de pago y asignaciones pendientes.</p>
    </div>

    <!-- Filtros Básicos (UI placeholder por ahora) -->
    <div class="mb-6 d-flex gap-2" style="overflow-x: auto; padding-bottom: 4px;">
        <span class="badge badge--primary cursor-pointer">Todas</span>
        <span class="badge badge--warning cursor-pointer">Pendientes de Pago</span>
        <span class="badge badge--error cursor-pointer">Sin Asignar</span>
    </div>

    <div class="panel__body">
        <?php if (empty($solicitudes)): ?>
            <div class="empty-state py-8">
                <div class="empty-state__icon">✨</div>
                <h3 class="empty-state__title">Bandeja al día</h3>
                <p class="empty-state__desc">No hay solicitudes pendientes que requieran tu acción en este momento.</p>
            </div>
        <?php else: ?>
            <div class="d-grid md-gap-6 gap-4" style="grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));">
                <?php foreach ($solicitudes as $solicitud): ?>
                    <?php 
                        $estadoNom = $solicitud['estado'] ?? 'Desconocido';
                        $estadoPagoNom = $solicitud['estado_pago'] ?? 'Sin pago';
                        $id = $solicitud['id'] ?? 0;
                    ?>
                    
                    <div class="card card--status card--status-<?= getBadgeClass($estadoNom) ?>">
                        
                        <!-- Header -->
                        <div class="card__header">
                            <div>
                                <span class="font-bold text-md text-primary">#<?= \Core\View::e($solicitud['codigo'] ?? 'N/A') ?></span>
                                <div class="text-xs text-muted mt-1">
                                    <?= \Core\View::e($solicitud['fecha_solicitud'] ?? '') ?> 
                                    a las <?= \Core\View::e(substr($solicitud['hora_inicio'] ?? '', 0, 5)) ?>
                                </div>
                            </div>
                            <div class="d-flex flex-col items-end gap-1">
                                <span class="badge <?= getBadgeClass($estadoNom) ?>" style="font-size: 10px;">
                                    Estado: <?= \Core\View::e($estadoNom) ?>
                                </span>
                                <span class="badge <?= getBadgeClass($estadoPagoNom) ?>" style="font-size: 10px;">
                                    Pago: <?= \Core\View::e($estadoPagoNom) ?>
                                </span>
                                <?php if (isset($solicitud['estado_administrativo']) && $solicitud['estado_administrativo'] === 'CERRADO'): ?>
                                <span class="badge badge--success" style="font-size: 10px; background-color: #1e293b; color: white;">
                                    ACE: Cerrado
                                </span>
                                <?php elseif ($estadoNom === 'Cerrada Administrativamente' || $estadoNom === 'Cerrado Administrativamente'): ?>
                                <span class="badge badge--success" style="font-size: 10px; background-color: #1e293b; color: white;">
                                    ACE: Cerrado
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Body -->
                        <div class="card__body d-flex flex-col gap-2">
                            <div class="d-flex justify-between">
                                <span class="text-secondary text-sm">Paciente:</span>
                                <span class="font-medium text-sm text-right"><?= \Core\View::e($solicitud['paciente_nombre'] ?? 'No especificado') ?></span>
                            </div>
                            <div class="d-flex justify-between">
                                <span class="text-secondary text-sm">Especialidad:</span>
                                <span class="font-medium text-sm text-right"><?= \Core\View::e($solicitud['especialidad'] ?? 'N/A') ?></span>
                            </div>
                            <div class="d-flex justify-between">
                                <span class="text-secondary text-sm">Modalidad:</span>
                                <span class="font-medium text-sm text-right"><?= \Core\View::e($solicitud['modalidad'] ?? 'N/A') ?></span>
                            </div>
                        </div>

                        <!-- Footer / Acciones -->
                        <div class="card__footer" style="flex-wrap: wrap; justify-content: flex-end;">
                            <?php
                                $slugEstado = strtolower($estadoNom);
                                $pagoPendiente = (int)($solicitud['pago_estado_id'] ?? 0) === 10;
                            ?>

                            <!-- Acciones de Pago (solo si hay un pago por verificar) -->
                            <?php if ($pagoPendiente): ?>
                                <form method="POST" action="<?= \Core\View::url('coordinador/pagos/validar') ?>" style="display:inline;"
                                      onsubmit="return confirm('¿Rechazar el pago de la solicitud <?= \Core\View::eAttr($solicitud['codigo'] ?? '') ?>?');">
                                    <?= \Core\View::csrf() ?>
                                    <input type="hidden" name="solicitud_id" value="<?= $id ?>">
                                    <input type="hidden" name="es_valido" value="0">
                                    <input type="hidden" name="motivo" value="Comprobante rechazado por el coordinador">
                                    <button type="submit" class="btn btn--outline-error btn--sm">Rechazar Pago</button>
                                </form>
                                <form method="POST" action="<?= \Core\View::url('coordinador/pagos/validar') ?>" style="display:inline;"
                                      onsubmit="return confirm('¿Validar el pago de la solicitud <?= \Core\View::eAttr($solicitud['codigo'] ?? '') ?>?');">
                                    <?= \Core\View::csrf() ?>
                                    <input type="hidden" name="solicitud_id" value="<?= $id ?>">
                                    <input type="hidden" name="es_valido" value="1">
                                    <input type="hidden" name="motivo" value="Pago verificado por el coordinador">
                                    <button type="submit" class="btn btn--success btn--sm">Validar Pago</button>
                                </form>
                            <?php endif; ?>

                            <!-- Acciones Operativas -->
                            <?php if ($slugEstado === 'pendiente' && !$pagoPendiente): ?>
                                <a href="<?= \Core\View::url('coordinador/asignar?id=' . $id) ?>" class="btn btn--primary btn--sm">
                                    Asignar Prof.
                                </a>
                            <?php elseif (!$pagoPendiente): ?>
                                <a href="<?= \Core\View::url('coordinador/asignar?id=' . $id) ?>" class="btn btn--outline-primary btn--sm">
                                    Reasignar
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
