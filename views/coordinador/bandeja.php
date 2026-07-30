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

    <!-- Filtros rápidos (client-side) -->
    <div class="mb-6 d-flex gap-2" style="overflow-x: auto; padding-bottom: 4px;" role="group" aria-label="Filtrar solicitudes">
        <button type="button" class="badge badge--primary cursor-pointer bandeja-filtro" data-filtro="todas" style="border:none;" aria-pressed="true">Todas</button>
        <button type="button" class="badge badge--warning cursor-pointer bandeja-filtro" data-filtro="pago" style="border:none;" aria-pressed="false">Pendientes de Pago</button>
        <button type="button" class="badge badge--error cursor-pointer bandeja-filtro" data-filtro="asignar" style="border:none;" aria-pressed="false">Sin Asignar</button>
    </div>

    <div class="panel__body">
        <?php if (empty($solicitudes)): ?>
            <div class="empty-state py-8">
                <div class="empty-state__icon"><span class="icon-chip icon-chip--success icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'sparkles', 'size' => 30]) ?></span></div>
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
                    
                    <?php
                        $cardPagoPendiente = (int)($solicitud['pago_estado_id'] ?? 0) === 10;
                        $cardSinAsignar = strtolower($estadoNom) === 'pendiente' && (int)($solicitud['pago_estado_id'] ?? 0) === 11;
                    ?>
                    <div class="card card--status card--status-<?= getBadgeClass($estadoNom) ?> bandeja-card"
                         data-pago="<?= $cardPagoPendiente ? '1' : '0' ?>"
                         data-asignar="<?= $cardSinAsignar ? '1' : '0' ?>">

                        <!-- Header -->
                        <div class="card__header">
                            <div>
                                <span class="font-bold text-md text-primary">#<?= \Core\View::e($solicitud['codigo'] ?? 'N/A') ?></span>
                                <?php $prio = $solicitud['prioridad'] ?? 'programada'; ?>
                                <?php if ($prio !== 'programada'): ?>
                                    <span class="badge <?= $prio === 'urgente' ? 'badge--error' : 'badge--warning' ?>" style="font-size:10px;">
                                        <span class="badge__dot"></span> <?= $prio === 'urgente' ? 'Urgente' : 'Prioritaria' ?>
                                    </span>
                                <?php endif; ?>
                                <div class="text-xs text-muted mt-1">
                                    <?= \Core\View::e($solicitud['fecha_solicitud'] ?? '') ?>
                                    a las <?= \Core\View::e(substr($solicitud['hora_inicio'] ?? '', 0, 5)) ?>
                                </div>
                                <?php $slaInfo = $solicitud['sla'] ?? ['aplica' => false]; ?>
                                <?php if (!empty($slaInfo['aplica'])): ?>
                                    <?php
                                        $slaColores = [
                                            'verde' => 'background: var(--color-success-light); color: var(--color-success-dark);',
                                            'ambar' => 'background: var(--color-warning-light); color: var(--color-warning-dark);',
                                            'rojo'  => 'background: var(--color-error-light); color: var(--color-error-dark);',
                                        ];
                                        $slaMetricas = ['verificacion_pago' => 'Verificación de pago', 'asignacion' => 'Asignación'];
                                    ?>
                                    <span class="badge mt-1" style="font-size:10px; <?= $slaColores[$slaInfo['nivel']] ?>"
                                          title="SLA <?= \Core\View::eAttr($slaMetricas[$slaInfo['metrica']] ?? $slaInfo['metrica']) ?>: <?= (int)$slaInfo['consumido_pct'] ?>% consumido">
                                        <span class="badge__dot"></span> SLA <?= (int)$slaInfo['consumido_pct'] ?>% · <?= \Core\View::e($slaInfo['restante_texto']) ?>
                                    </span>
                                <?php endif; ?>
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

                        <!-- Prioridad (O-3) -->
                        <div class="px-4 pb-2 d-flex items-center gap-2">
                            <form method="POST" action="<?= \Core\View::url('coordinador/solicitudes/prioridad') ?>" class="d-flex items-center gap-1">
                                <?= \Core\View::csrf() ?>
                                <input type="hidden" name="solicitud_id" value="<?= $id ?>">
                                <label class="text-xs text-muted">Prioridad:</label>
                                <select name="prioridad" class="form-select" style="font-size:11px; padding:2px 6px; height:auto;" onchange="this.form.submit()">
                                    <option value="programada" <?= ($solicitud['prioridad'] ?? '') === 'programada' ? 'selected' : '' ?>>Programada</option>
                                    <option value="prioritaria" <?= ($solicitud['prioridad'] ?? '') === 'prioritaria' ? 'selected' : '' ?>>Prioritaria</option>
                                    <option value="urgente" <?= ($solicitud['prioridad'] ?? '') === 'urgente' ? 'selected' : '' ?>>Urgente</option>
                                </select>
                            </form>
                        </div>

                        <!-- Footer / Acciones -->
                        <div class="card__footer" style="flex-wrap: wrap; justify-content: flex-end;">
                            <?php
                                $slugEstado = strtolower($estadoNom);
                                $pagoPendiente = (int)($solicitud['pago_estado_id'] ?? 0) === 10;
                            ?>

                            <!-- Acciones de Pago (solo si hay un pago por verificar) -->
                            <?php if ($pagoPendiente): ?>
                                <?php
                                    $tieneComprobante = !empty($solicitud['pago_comprobante']);
                                    $esImagen = strpos((string)($solicitud['pago_comprobante_mime'] ?? ''), 'image/') === 0;
                                    $pagoIdRef = (int)($solicitud['pago_id'] ?? 0);
                                ?>
                                <!-- Evidencia de la transferencia -->
                                <div class="w-full mb-2 p-3 rounded-lg" style="background: var(--gray-50); border: 1px dashed var(--border-color); flex-basis: 100%;">
                                    <div class="d-flex justify-between text-sm mb-1">
                                        <span class="text-secondary">Monto esperado:</span>
                                        <span class="font-bold">$<?= number_format((float)($solicitud['pago_monto'] ?? 0), 0, ',', '.') ?></span>
                                    </div>
                                    <div class="d-flex justify-between text-sm mb-1">
                                        <span class="text-secondary">Referencia:</span>
                                        <span class="font-medium"><?= \Core\View::e($solicitud['pago_referencia'] ?? '—') ?></span>
                                    </div>
                                    <?php if ($tieneComprobante): ?>
                                        <div class="d-flex justify-between items-center text-sm">
                                            <span class="text-secondary">Comprobante:</span>
                                            <a href="<?= \Core\View::url('pagos/comprobante?id=' . $pagoIdRef) ?>" target="_blank" rel="noopener"
                                               class="font-medium" style="color: var(--color-primary); display:inline-flex; align-items:center; gap:4px;">
                                                <?= \Core\View::component('icon', ['name' => $esImagen ? 'image' : 'file-text', 'size' => 14]) ?> <?= $esImagen ? 'Ver imagen' : 'Ver PDF' ?>
                                            </a>
                                        </div>
                                        <?php if (!empty($solicitud['pago_actualizado_en'])): ?>
                                        <div class="text-xs text-muted mt-1 text-right">
                                            Subido: <?= \Core\View::e($solicitud['pago_actualizado_en']) ?>
                                        </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <div class="text-sm text-warning font-medium" style="display:flex; align-items:center; gap:6px;">
                                            <?= \Core\View::component('icon', ['name' => 'hourglass', 'size' => 14, 'class' => 'icon--warning']) ?> El paciente aún no sube el comprobante de transferencia.
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <form method="POST" action="<?= \Core\View::url('coordinador/pagos/validar') ?>" style="display:inline;"
                                      onsubmit="var m = prompt('Motivo del rechazo (se notificará al paciente):', 'El comprobante no corresponde a la transferencia esperada.'); if (m === null || m.trim() === '') { return false; } this.querySelector('input[name=motivo]').value = m.trim(); return true;">
                                    <?= \Core\View::csrf() ?>
                                    <input type="hidden" name="solicitud_id" value="<?= $id ?>">
                                    <input type="hidden" name="es_valido" value="0">
                                    <input type="hidden" name="motivo" value="">
                                    <button type="submit" class="btn btn--outline-error btn--sm">Rechazar</button>
                                </form>
                                <form method="POST" action="<?= \Core\View::url('coordinador/pagos/validar') ?>" style="display:inline;"
                                      onsubmit="return confirm('¿Aprobar el pago y autorizar el servicio <?= \Core\View::eAttr($solicitud['codigo'] ?? '') ?>?<?= $tieneComprobante ? '' : '\n\nOJO: el paciente aún no ha subido comprobante.' ?>');">
                                    <?= \Core\View::csrf() ?>
                                    <input type="hidden" name="solicitud_id" value="<?= $id ?>">
                                    <input type="hidden" name="es_valido" value="1">
                                    <input type="hidden" name="motivo" value="Transferencia verificada por el coordinador">
                                    <button type="submit" class="btn btn--success btn--sm"><?= \Core\View::component('icon', ['name' => 'check-circle', 'size' => 16]) ?> Aprobar pago y servicio</button>
                                </form>
                            <?php endif; ?>

                            <!-- Acciones Operativas -->
                            <?php $pagoVerificado = (int)($solicitud['pago_estado_id'] ?? 0) === 11; ?>
                            <?php if ($slugEstado === 'pendiente' && $pagoVerificado): ?>
                                <a href="<?= \Core\View::url('coordinador/asignar?id=' . $id) ?>" class="btn btn--primary btn--sm">
                                    Asignar Profesional
                                </a>
                            <?php elseif ($slugEstado === 'pendiente' && !$pagoPendiente): ?>
                                <!-- Sin pago aprobado no se puede asignar: regla de negocio -->
                                <span class="badge badge--warning" style="font-size: 11px;">
                                    <?= \Core\View::component('icon', ['name' => 'hourglass', 'size' => 14, 'class' => 'icon--warning']) ?> Esperando pago del paciente
                                </span>
                            <?php elseif (!$pagoPendiente && $pagoVerificado): ?>
                                <a href="<?= \Core\View::url('coordinador/asignar?id=' . $id) ?>" class="btn btn--outline-primary btn--sm">
                                    Reasignar
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="empty-state py-8" id="bandeja-filtro-vacio" style="display:none;">
                <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'inbox', 'size' => 30]) ?></span></div>
                <h3 class="empty-state__title">Nada con este filtro</h3>
                <p class="empty-state__desc">No hay solicitudes que coincidan con el filtro seleccionado.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    // Filtros rápidos de la bandeja (solo visual, no recarga)
    (function () {
        var botones = document.querySelectorAll('.bandeja-filtro');
        var cards = document.querySelectorAll('.bandeja-card');
        var vacio = document.getElementById('bandeja-filtro-vacio');
        if (!botones.length || !cards.length) return;

        botones.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var filtro = btn.dataset.filtro;
                botones.forEach(function (b) {
                    var activo = b === btn;
                    b.setAttribute('aria-pressed', activo ? 'true' : 'false');
                    b.style.opacity = activo ? '1' : '0.55';
                });
                var visibles = 0;
                cards.forEach(function (card) {
                    var mostrar = filtro === 'todas' ||
                        (filtro === 'pago' && card.dataset.pago === '1') ||
                        (filtro === 'asignar' && card.dataset.asignar === '1');
                    card.style.display = mostrar ? '' : 'none';
                    if (mostrar) visibles++;
                });
                if (vacio) vacio.style.display = visibles === 0 ? '' : 'none';
            });
        });
    })();
</script>
