<?php
/**
 * VitaHome MVP 1.0 — Vista: Detalle de Solicitud (Paciente)
 * ============================================================
 * Archivo:     views/paciente/solicitudes/detalle.php
 * Layout:      main.php
 * Descripción: Muestra toda la información de una solicitud
 *              específica.
 *
 * Variables recibidas del Controller:
 *   $solicitud → Array con toda la info de la solicitud y relaciones
 *   $title     → Título de la vista
 *
 * @package Views\Paciente
 * @version 1.0.0
 * @author  Frontend PWA VitaHome
 */

$solicitud = $solicitud ?? [];

if (empty($solicitud)) {
    echo '<div class="alert alert--error">No se encontró la información de la solicitud.</div>';
    return;
}

/**
 * Helper para badge
 */
if (!function_exists('getBadgeClass')) {
    function getBadgeClass(string $estado): string {
        $slug = strtolower(str_replace(' ', '-', trim($estado)));
        return 'badge--' . $slug;
    }
}

$estadoNom = $solicitud['estado'] ?? 'Desconocido';
$estadoPagoNom = $solicitud['estado_pago'] ?? 'Pendiente';
$valorTotal = (float)($solicitud['valor_total'] ?? 0);
$valorPagado = (float)($solicitud['valor_pagado'] ?? 0);
$saldoPendiente = max(0, $valorTotal - $valorPagado);

// Asumimos que el backend provee un array 'historial_estados' para el timeline
$historial = $solicitud['historial_estados'] ?? [];
?>

<!-- Header / Titulo de página y Acciones -->
<div class="d-flex justify-between items-center mb-6">
    <div>
        <h1 class="text-2xl font-bold text-primary">Solicitud #<?= \Core\View::e($solicitud['codigo'] ?? '') ?></h1>
        <div class="mt-2 d-flex items-center gap-2">
            <span class="badge <?= getBadgeClass($estadoNom) ?>"><?= \Core\View::e($estadoNom) ?></span>
            <span class="text-muted text-sm"><?= \Core\View::e($solicitud['fecha_solicitud'] ?? '') ?> a las <?= \Core\View::e(substr($solicitud['hora_inicio'] ?? '', 0, 5)) ?></span>
        </div>
    </div>
    
    <?php
        // O-4: con profesional asignado se SOLICITA; si hay petición pendiente no se acumulan
        $reprogramacion = $reprogramacion ?? null;
        $reprogPendiente = $reprogramacion && $reprogramacion['estado'] === 'pendiente';
        $puedeIrAReprogramar = (!empty($solicitud['puede_reprogramar']) || !empty($solicitud['puede_solicitar_reprogramacion'])) && !$reprogPendiente;
    ?>
    <div class="d-flex gap-2 hidden-mobile">
        <?php if ($puedeIrAReprogramar): ?>
            <a href="<?= \Core\View::url('paciente/solicitudes/reprogramar?id=' . (int)$solicitud['id']) ?>" class="btn btn--outline-primary">
                <?= \Core\View::component('icon', ['name' => 'calendar', 'size' => 16]) ?> Reprogramar
            </a>
        <?php endif; ?>
        <?php if (!empty($solicitud['puede_cancelar'])): ?>
            <button type="button" class="btn btn--outline-error" onclick="abrirModalCancelar()">
                Cancelar Solicitud
            </button>
        <?php endif; ?>
    </div>
</div>

<!-- Layout Principal: 2 columnas en Desktop, 1 en Mobile -->
<div class="d-grid md-gap-6 gap-4" style="grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));">
    
    <!-- Columna Izquierda: Información General & Timeline -->
    <div class="d-flex flex-col gap-4 md-gap-6">
        
        <!-- Información General -->
        <div class="panel">
            <div class="panel__header">
                <h2 class="text-lg font-semibold text-primary">Información General</h2>
            </div>
            <div class="panel__body d-flex flex-col gap-3">
                <div class="d-flex justify-between">
                    <span class="text-secondary font-medium">Especialidad:</span>
                    <span class="text-primary text-right"><?= \Core\View::e($solicitud['especialidad'] ?? 'N/A') ?></span>
                </div>
                <div class="d-flex justify-between">
                    <span class="text-secondary font-medium">Modalidad:</span>
                    <span class="text-primary text-right"><?= \Core\View::e($solicitud['modalidad'] ?? 'N/A') ?></span>
                </div>
                <?php if (!empty($solicitud['direccion'])): ?>
                    <div class="d-flex justify-between">
                        <span class="text-secondary font-medium">Dirección:</span>
                        <span class="text-primary text-right"><?= \Core\View::e($solicitud['direccion']) ?></span>
                    </div>
                <?php endif; ?>
                <?php if (!empty($solicitud['beneficiario_nombre'])): ?>
                    <div class="d-flex justify-between">
                        <span class="text-secondary font-medium">Beneficiario:</span>
                        <span class="text-primary text-right"><?= \Core\View::e($solicitud['beneficiario_nombre']) ?></span>
                    </div>
                <?php else: ?>
                    <div class="d-flex justify-between">
                        <span class="text-secondary font-medium">Paciente:</span>
                        <span class="text-primary text-right">Titular (Yo)</span>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($solicitud['motivo_consulta'])): ?>
                    <div class="mt-2">
                        <span class="text-secondary font-medium d-block mb-1">Motivo de Consulta:</span>
                        <p class="text-sm text-muted bg-gray-50 p-3 rounded-md"><?= \Core\View::e($solicitud['motivo_consulta']) ?></p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($solicitud['notas_paciente'])): ?>
                    <div class="mt-2">
                        <span class="text-secondary font-medium d-block mb-1">Observaciones adicionales:</span>
                        <p class="text-sm text-muted bg-gray-50 p-3 rounded-md"><?= \Core\View::e($solicitud['notas_paciente']) ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Información del Profesional -->
        <div class="panel">
            <div class="panel__header">
                <h2 class="text-lg font-semibold text-primary">Profesional Asignado</h2>
            </div>
            <div class="panel__body">
                <?php if (!empty($solicitud['profesional_nombre'])): ?>
                    <div class="d-flex items-center gap-4">
                        <div class="avatar avatar--lg">
                            <?= \Core\View::e(mb_strtoupper(mb_substr($solicitud['profesional_nombre'], 0, 1))) ?>
                        </div>
                        <div>
                            <h3 class="font-bold text-md"><?= \Core\View::e($solicitud['profesional_nombre']) ?></h3>
                            <p class="text-sm text-secondary"><?= \Core\View::e($solicitud['especialidad'] ?? '') ?></p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="empty-state py-4">
                        <p class="text-sm text-muted">Aún no se ha asignado un profesional a esta solicitud.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- Columna Derecha: Finanzas & Historial -->
    <div class="d-flex flex-col gap-4 md-gap-6">

        <!-- Información Financiera -->
        <div class="panel">
            <div class="panel__header">
                <h2 class="text-lg font-semibold text-primary">Información Financiera</h2>
            </div>
            <div class="panel__body d-flex flex-col gap-3">
                <div class="d-flex justify-between items-center mb-2">
                    <span class="text-secondary font-medium">Estado del Pago:</span>
                    <span class="badge <?= getBadgeClass($estadoPagoNom) ?>"><?= \Core\View::e($estadoPagoNom) ?></span>
                </div>
                
                <div class="d-flex justify-between">
                    <span class="text-secondary font-medium">Valor Total:</span>
                    <span class="font-semibold text-md">$<?= number_format($valorTotal, 2) ?></span>
                </div>
                
                <div class="d-flex justify-between">
                    <span class="text-secondary font-medium">Valor Pagado:</span>
                    <span class="font-semibold text-success">$<?= number_format($valorPagado, 2) ?></span>
                </div>
                
                <div class="divider-h my-1" style="height:1px; background-color:var(--border-color);"></div>

                <div class="d-flex justify-between">
                    <span class="font-bold text-primary">Saldo Pendiente:</span>
                    <span class="font-bold text-lg <?= $saldoPendiente > 0 ? 'text-error' : 'text-success' ?>">
                        $<?= number_format($saldoPendiente, 2) ?>
                    </span>
                </div>

                <?php if ($saldoPendiente > 0): ?>
                    <div class="mt-4">
                        <button class="btn btn--primary btn--block">Pagar Saldo</button>
                    </div>
                <?php endif; ?>

                <?php
                $formulas = $formulas ?? [];
                $farmacia_habilitada = $farmacia_habilitada ?? false;
                $farmacias = $farmacias ?? [];
                $direcciones_entrega = $direcciones_entrega ?? [];
                $pedidos_farmacia = $pedidos_farmacia ?? [];
                $pedidosPorFormula = [];
                foreach ($pedidos_farmacia as $ped) {
                    $pedidosPorFormula[(int)$ped['prescripcion_id']][] = $ped;
                }
                $estadosPedido = class_exists('\App\Services\FarmaciaService') ? \App\Services\FarmaciaService::ESTADOS : [];
                ?>
                <?php foreach ($formulas as $formula): ?>
                    <?php if ($formula['estado'] === 'emitida'): ?>
                    <!-- C-3: fórmula médica descargable -->
                    <div class="mt-2">
                        <a href="<?= \Core\View::url('clinica/formula?id=' . (int)$formula['id']) ?>"
                           target="_blank" rel="noopener" class="btn btn--outline-primary btn--block text-center">
                            <?= \Core\View::component('icon', ['name' => 'file-text', 'size' => 16]) ?>
                            Fórmula médica <?= \Core\View::e($formula['codigo']) ?> (PDF)
                        </a>
                    </div>

                    <?php
                    // PH-1: pedido a domicilio de esta fórmula
                    $pedidosDeEsta = $pedidosPorFormula[(int)$formula['id']] ?? [];
                    $pedidoVivo = null;
                    foreach ($pedidosDeEsta as $ped) {
                        if (!in_array($ped['estado'], ['cancelada','rechazada','entregada'], true)) { $pedidoVivo = $ped; }
                    }
                    ?>
                    <?php if ($pedidoVivo): ?>
                        <div class="mt-2 p-3 rounded-lg" style="background: var(--gray-50); border: 1px solid var(--border-color);">
                            <div class="d-flex items-center gap-2 text-sm">
                                <?= \Core\View::component('icon', ['name' => 'pill', 'size' => 16]) ?>
                                <strong><?= \Core\View::e($pedidoVivo['codigo']) ?></strong> — <?= \Core\View::e($estadosPedido[$pedidoVivo['estado']] ?? $pedidoVivo['estado']) ?>
                                (<?= \Core\View::e($pedidoVivo['farmacia']) ?>)
                            </div>
                            <?php if ($pedidoVivo['costo_medicamentos'] !== null): ?>
                                <div class="text-xs text-muted mt-1">Total contra entrega: $<?= number_format((float)$pedidoVivo['costo_medicamentos'] + (float)$pedidoVivo['costo_domicilio'], 0, ',', '.') ?></div>
                            <?php endif; ?>
                            <div class="d-flex gap-2 mt-2">
                                <?php if ($pedidoVivo['estado'] === 'en_despacho'): ?>
                                <form method="POST" action="<?= \Core\View::url('paciente/farmacia/confirmar') ?>">
                                    <?= \Core\View::csrf() ?>
                                    <input type="hidden" name="pedido_id" value="<?= (int)$pedidoVivo['id'] ?>">
                                    <input type="hidden" name="solicitud_id" value="<?= (int)$solicitud['id'] ?>">
                                    <button type="submit" class="btn btn--success btn--sm">Recibí mi pedido</button>
                                </form>
                                <?php elseif ($pedidoVivo['estado'] === 'pendiente'): ?>
                                <form method="POST" action="<?= \Core\View::url('paciente/farmacia/cancelar') ?>"
                                      onsubmit="return confirm('¿Cancelar este pedido?');">
                                    <?= \Core\View::csrf() ?>
                                    <input type="hidden" name="pedido_id" value="<?= (int)$pedidoVivo['id'] ?>">
                                    <input type="hidden" name="solicitud_id" value="<?= (int)$solicitud['id'] ?>">
                                    <input type="hidden" name="motivo" value="Cancelado por el paciente">
                                    <button type="submit" class="btn btn--outline-error btn--sm">Cancelar pedido</button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php elseif ($farmacia_habilitada && !empty($farmacias) && !empty($direcciones_entrega)): ?>
                        <details class="mt-2">
                            <summary class="btn btn--secondary btn--sm" style="display:inline-flex; cursor:pointer;">
                                <?= \Core\View::component('icon', ['name' => 'pill', 'size' => 14]) ?> Pedir a domicilio
                            </summary>
                            <form method="POST" action="<?= \Core\View::url('paciente/farmacia/pedir') ?>" class="mt-2 d-flex gap-2 flex-wrap items-end">
                                <?= \Core\View::csrf() ?>
                                <input type="hidden" name="prescripcion_id" value="<?= (int)$formula['id'] ?>">
                                <input type="hidden" name="solicitud_id" value="<?= (int)$solicitud['id'] ?>">
                                <div>
                                    <label class="form-label text-xs">Farmacia</label>
                                    <select name="farmacia_id" class="form-select form-select--sm" required>
                                        <?php foreach ($farmacias as $far): ?>
                                            <option value="<?= (int)$far['id'] ?>"><?= \Core\View::e($far['nombre']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label text-xs">Entregar en</label>
                                    <select name="direccion_id" class="form-select form-select--sm" required>
                                        <?php foreach ($direcciones_entrega as $dir): ?>
                                            <option value="<?= (int)$dir['id'] ?>"><?= \Core\View::e(($dir['etiqueta'] ? $dir['etiqueta'] . ' — ' : '') . $dir['direccion']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn--primary btn--sm">Pedir</button>
                            </form>
                            <p class="text-xs text-muted mt-1">El cobro es contra entrega, separado del pago del servicio médico.</p>
                        </details>
                    <?php endif; ?>
                    <?php endif; ?>
                <?php endforeach; ?>

                <?php $incapacidades = $incapacidades ?? []; ?>
                <?php foreach ($incapacidades as $inc): ?>
                    <?php if ($inc['estado'] === 'emitida'): ?>
                    <!-- C-4: certificado de incapacidad descargable -->
                    <div class="mt-2">
                        <a href="<?= \Core\View::url('clinica/incapacidad?id=' . (int)$inc['id']) ?>"
                           target="_blank" rel="noopener" class="btn btn--outline-primary btn--block text-center">
                            <?= \Core\View::component('icon', ['name' => 'file-text', 'size' => 16]) ?>
                            Incapacidad <?= \Core\View::e($inc['codigo']) ?> — <?= (int)$inc['dias'] ?> día(s) (PDF)
                        </a>
                    </div>
                    <?php endif; ?>
                <?php endforeach; ?>

                <?php $sesion_telemedicina = $sesion_telemedicina ?? null; ?>
                <?php if ($sesion_telemedicina && !in_array($sesion_telemedicina['estado'], ['cancelada'], true)): ?>
                    <!-- TM-1: sala de consulta virtual -->
                    <div class="mt-3">
                        <a href="<?= \Core\View::url('telemedicina/sesion?id=' . (int)$sesion_telemedicina['id']) ?>"
                           class="btn btn--primary btn--block text-center">
                            <?= \Core\View::component('icon', ['name' => 'video', 'size' => 16]) ?>
                            Consulta virtual <?= \Core\View::e($sesion_telemedicina['codigo']) ?> — entrar a la sala
                        </a>
                    </div>
                <?php endif; ?>

                <?php if (!empty($reprogPendiente)): ?>
                    <!-- O-4: petición de reprogramación en revisión -->
                    <div class="mt-3 p-3 rounded-lg d-flex gap-2" style="background: var(--gray-50); border: 1px solid var(--border-color); align-items:flex-start;">
                        <?= \Core\View::component('icon', ['name' => 'hourglass', 'size' => 16, 'class' => 'icon--warning']) ?>
                        <span class="text-sm">
                            Pediste mover esta cita a
                            <strong><?= \Core\View::e(date('d/m/Y', strtotime($reprogramacion['fecha_propuesta']))) ?>
                            <?= \Core\View::e(substr((string)$reprogramacion['hora_propuesta_inicio'], 0, 5)) ?></strong>.
                            La coordinación está revisando tu solicitud; te avisaremos.
                        </span>
                    </div>
                <?php endif; ?>

                <?php $consentimientos = $consentimientos ?? []; ?>
                <?php foreach ($consentimientos as $con): ?>
                    <?php if ($con['estado'] === 'pendiente'): ?>
                    <!-- C-5: consentimiento por firmar -->
                    <div class="mt-2">
                        <a href="<?= \Core\View::url('paciente/consentimientos/ver?id=' . (int)$con['id']) ?>"
                           class="btn btn--primary btn--block text-center">
                            <?= \Core\View::component('icon', ['name' => 'shield', 'size' => 16]) ?>
                            Revisar y firmar consentimiento <?= \Core\View::e($con['codigo']) ?>
                        </a>
                    </div>
                    <?php elseif ($con['estado'] === 'aceptado'): ?>
                    <div class="mt-2">
                        <a href="<?= \Core\View::url('clinica/consentimiento?id=' . (int)$con['id']) ?>"
                           target="_blank" rel="noopener" class="btn btn--outline-primary btn--block text-center">
                            <?= \Core\View::component('icon', ['name' => 'shield', 'size' => 16]) ?>
                            Consentimiento <?= \Core\View::e($con['codigo']) ?> firmado (PDF)
                        </a>
                    </div>
                    <?php endif; ?>
                <?php endforeach; ?>

                <?php $ordenes = $ordenes ?? []; ?>
                <?php if (!empty($ordenes)): ?>
                    <!-- C-4: órdenes médicas con su estado -->
                    <div class="mt-3 p-3 rounded-lg" style="background: var(--gray-50); border: 1px solid var(--border-color);">
                        <div class="font-medium text-sm mb-2 d-flex" style="align-items:center; gap:.4rem;">
                            <?= \Core\View::component('icon', ['name' => 'clipboard', 'size' => 15, 'class' => 'icon--primary']) ?> Órdenes médicas
                        </div>
                        <?php $badgeOrdenPac = ['pendiente' => 'badge--warning', 'programada' => 'badge--info', 'ejecutada' => 'badge--success', 'cancelada' => 'badge--danger']; ?>
                        <?php foreach ($ordenes as $om): ?>
                            <div class="d-flex justify-between items-center gap-2 text-sm mb-1" style="flex-wrap:wrap;">
                                <span><?= \Core\View::e($om['codigo']) ?> · <?= \Core\View::e($om['detalle']) ?></span>
                                <span class="d-flex gap-2" style="align-items:center;">
                                    <span class="badge <?= $badgeOrdenPac[$om['estado']] ?? 'badge--info' ?>"><?= ucfirst(\Core\View::e($om['estado'])) ?></span>
                                    <?php if (!empty($om['resultado_adjunto_id'])): ?>
                                        <a href="<?= \Core\View::url('clinica/orden/resultado?id=' . (int)$om['id']) ?>" target="_blank" rel="noopener" class="btn btn--outline-primary btn--xs">
                                            <?= \Core\View::component('icon', ['name' => 'paperclip', 'size' => 12]) ?> Resultado
                                        </a>
                                    <?php endif; ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php // El servicio expone 'Pagado' (saldo 0); si hay reembolso, hubo pago verificado ?>
                <?php if ($estadoPagoNom === 'Pagado' || !empty($reembolso)): ?>
                    <!-- F-1 (06 §3.5): todo pago aprobado tiene recibo descargable -->
                    <div class="mt-2">
                        <a href="<?= \Core\View::url('pagos/recibo?solicitud_id=' . (int)$solicitud['id']) ?>"
                           target="_blank" rel="noopener" class="btn btn--outline-primary btn--block text-center">
                            <?= \Core\View::component('icon', ['name' => 'receipt', 'size' => 16]) ?> Descargar recibo de pago (PDF)
                        </a>
                    </div>
                <?php endif; ?>

                <?php if (!empty($reembolso)): ?>
                    <!-- F-2 (06 §3.3): estado de la devolución visible para el paciente -->
                    <?php
                        $reembolsoTexto = [
                            'solicitado' => 'Devolución en trámite: tu reembolso está en revisión.',
                            'autorizado' => 'Devolución autorizada: pronto recibirás la transferencia.',
                            'ejecutado'  => 'Devolución realizada' . (!empty($reembolso['referencia_transferencia']) ? ' (ref. ' . $reembolso['referencia_transferencia'] . ')' : '') . '. Puede tardar hasta 2 días hábiles en reflejarse.',
                        ];
                        $reembolsoIcono = [
                            'solicitado' => ['hourglass', 'icon--warning'],
                            'autorizado' => ['check-circle', 'icon--info'],
                            'ejecutado'  => ['send-money', 'icon--success'],
                        ][$reembolso['estado']] ?? ['info', 'icon--muted'];
                    ?>
                    <div class="mt-2 p-3 rounded-lg text-sm" style="background: var(--gray-50); border: 1px solid var(--border-color);">
                        <div class="font-semibold mb-1" style="display:flex; align-items:center; gap:6px;">
                            <?= \Core\View::component('icon', ['name' => $reembolsoIcono[0], 'size' => 15, 'class' => $reembolsoIcono[1]]) ?>
                            Reembolso: $<?= number_format((float)$reembolso['monto'], 0, ',', '.') ?>
                        </div>
                        <?= \Core\View::e($reembolsoTexto[$reembolso['estado']] ?? $reembolso['estado']) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Timeline Historial de Estados -->
        <div class="panel">
            <div class="panel__header">
                <h2 class="text-lg font-semibold text-primary">Historial de Estados</h2>
            </div>
            <div class="panel__body">
                <?php if (!empty($historial)): ?>
                    <ul class="steps" style="flex-direction: column; gap: var(--space-4);">
                        <?php foreach ($historial as $index => $hito): ?>
                            <?php 
                                // El primer elemento es el más reciente en lógica descendente, pero asumimos orden cronológico (más viejo primero).
                                // Simularemos "completed" para todos excepto el último (activo).
                                $isLast = $index === count($historial) - 1;
                                $stepClass = $isLast ? 'steps__item--active' : 'steps__item--completed';
                            ?>
                            <li class="steps__item <?= $stepClass ?>" style="display: flex; gap: var(--space-3); flex: none; align-items: flex-start;">
                                <div class="steps__number"></div>
                                <div class="steps__label text-left">
                                    <div class="font-semibold text-sm"><?= \Core\View::e($hito['estado_nuevo'] ?? 'Cambio de Estado') ?></div>
                                    <div class="text-xs text-muted mt-1">
                                        <?= \Core\View::e($hito['fecha'] ?? '') ?> 
                                        <?php if (!empty($hito['motivo'])): ?>
                                            - <?= \Core\View::e($hito['motivo']) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-sm text-muted">No hay historial disponible.</p>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<!-- Acciones Mobile -->
<div class="mt-6 visible-mobile d-flex flex-col gap-2">
    <?php if (!empty($puedeIrAReprogramar)): ?>
        <a href="<?= \Core\View::url('paciente/solicitudes/reprogramar?id=' . (int)$solicitud['id']) ?>" class="btn btn--outline-primary btn--block text-center">
            <?= \Core\View::component('icon', ['name' => 'calendar', 'size' => 16]) ?> Reprogramar
        </a>
    <?php endif; ?>
    <?php if (!empty($solicitud['puede_cancelar'])): ?>
        <button type="button" class="btn btn--outline-error btn--block" onclick="abrirModalCancelar()">
            Cancelar Solicitud
        </button>
    <?php endif; ?>
</div>

<!-- Modal de Cancelación -->
<?php if (!empty($solicitud['puede_cancelar'])): ?>
<?php $motivos_cancelacion = $motivos_cancelacion ?? []; ?>
<div id="modal-cancelar" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,.5); z-index:1000; align-items:center; justify-content:center; padding:16px;">
    <div style="background:var(--bg-surface); border-radius:var(--radius-lg); max-width:480px; width:100%; padding:var(--space-6); box-shadow:var(--shadow-xl);">
        <h2 class="text-xl font-bold text-error mb-2">Cancelar solicitud <?= \Core\View::e($solicitud['codigo'] ?? '') ?></h2>
        <p class="text-sm text-muted mb-4">
            Esta acción no se puede deshacer.
            <?php if (($solicitud['estado_pago'] ?? '') === 'Pagado'): ?>
                Como tu pago ya fue verificado, un coordinador gestionará la devolución.
            <?php endif; ?>
        </p>

        <form method="POST" action="<?= \Core\View::url('paciente/solicitudes/cancelar') ?>">
            <?= \Core\Csrf::tokenField() ?>
            <input type="hidden" name="solicitud_id" value="<?= (int)$solicitud['id'] ?>">

            <div class="form-group mb-4">
                <label class="form-label form-label--required" for="motivo_id">Motivo de la cancelación</label>
                <select class="form-select" id="motivo_id" name="motivo_id" required>
                    <option value="">Selecciona un motivo</option>
                    <?php foreach ($motivos_cancelacion as $motivo): ?>
                        <option value="<?= (int)$motivo['id'] ?>"><?= \Core\View::e($motivo['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group mb-4">
                <label class="form-label" for="comentario">Comentario <span class="text-muted">(opcional)</span></label>
                <textarea class="form-textarea" id="comentario" name="comentario" rows="2" maxlength="200" placeholder="Cuéntanos brevemente qué pasó"></textarea>
            </div>

            <div class="d-flex justify-end gap-2">
                <button type="button" class="btn btn--outline-primary" onclick="cerrarModalCancelar()">Volver</button>
                <button type="submit" class="btn btn--outline-error" onclick="return confirm('¿Confirmas la cancelación de esta solicitud?');">Confirmar cancelación</button>
            </div>
        </form>
    </div>
</div>

<script>
    function abrirModalCancelar() {
        document.getElementById('modal-cancelar').style.display = 'flex';
    }
    function cerrarModalCancelar() {
        document.getElementById('modal-cancelar').style.display = 'none';
    }
    document.getElementById('modal-cancelar').addEventListener('click', function (e) {
        if (e.target === this) cerrarModalCancelar();
    });
</script>
<?php endif; ?>
