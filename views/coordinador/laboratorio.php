<?php
/**
 * Vista: Tablero de laboratorio del coordinador (LB-1)
 * ============================================================
 * Radar de órdenes clínicas tipo laboratorio sin proceso + tabla
 * de procesos con sus etapas. El resultado SIEMPRE entra como
 * adjunto clínico (04); aquí solo se ven metadatos del proceso.
 */
$procesos = $procesos ?? [];
$sin_proceso = $sin_proceso ?? [];
$laboratorios = $laboratorios ?? [];
$habilitado = $habilitado ?? false;
$estados = $estados ?? [];

$estadoBadge = [
    'programada'           => 'badge--info',
    'muestra_tomada'       => 'badge--warning',
    'en_procesamiento'     => 'badge--warning',
    'resultado_disponible' => 'badge--success',
    'revisado'             => 'badge--muted',
    'cancelada'            => 'badge--danger',
];
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Laboratorio — seguimiento</h1>
        <p class="text-muted mt-1">Orden clínica → toma → procesamiento → resultado → revisión. El resultado entra siempre como adjunto clínico.</p>
    </div>

    <?php if (!$habilitado): ?>
        <div class="alert alert--warning">El laboratorio está apagado (flag <code>laboratory.enabled</code>).</div>
    <?php endif; ?>

    <?php if (!empty($sin_proceso)): ?>
        <h2 class="text-lg font-semibold mb-2">Órdenes de laboratorio sin proceso</h2>
        <div class="table-responsive mb-6">
            <table class="users-table" style="width:100%;">
                <thead><tr><th>Orden</th><th>Paciente</th><th>Detalle</th><th>Emitida</th><th>Abrir proceso</th></tr></thead>
                <tbody>
                    <?php foreach ($sin_proceso as $o): ?>
                    <tr>
                        <td class="font-medium"><?= \Core\View::e($o['codigo']) ?></td>
                        <td class="text-sm"><?= \Core\View::e($o['paciente']) ?></td>
                        <td class="text-sm"><?= \Core\View::e(mb_substr((string)$o['detalle'], 0, 60)) ?></td>
                        <td class="text-sm"><?= \Core\View::e(substr((string)$o['fecha_emision'], 0, 10)) ?></td>
                        <td>
                            <form method="POST" action="<?= \Core\View::url('coordinador/laboratorio/abrir') ?>" class="d-flex gap-2 items-center">
                                <?= \Core\Csrf::tokenField() ?>
                                <input type="hidden" name="orden_medica_id" value="<?= (int)$o['id'] ?>">
                                <select name="laboratorio_id" class="form-select form-select--sm" required>
                                    <option value="">Laboratorio…</option>
                                    <?php foreach ($laboratorios as $l): ?>
                                        <option value="<?= (int)$l['id'] ?>"><?= \Core\View::e($l['nombre']) ?> (<?= (int)$l['tiempo_entrega_dias'] ?>d)</option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn--primary btn--sm">Abrir</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <h2 class="text-lg font-semibold mb-2">Procesos</h2>
    <?php if (empty($procesos)): ?>
        <div class="empty-state py-8">
            <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'flask', 'size' => 30]) ?></span></div>
            <h3 class="empty-state__title">Sin procesos de laboratorio</h3>
            <p class="empty-state__text">Cuando un profesional emita una orden de laboratorio, aparecerá arriba para abrir su proceso.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="users-table" style="width:100%;">
                <thead>
                    <tr><th>Proceso</th><th>Orden</th><th>Paciente</th><th>Laboratorio</th><th>Muestra</th><th>Estado</th><th>Acción</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($procesos as $p): ?>
                    <tr>
                        <td class="font-medium"><?= \Core\View::e($p['codigo']) ?></td>
                        <td class="text-sm">
                            <?= \Core\View::e($p['orden_codigo']) ?>
                            <div class="text-xs text-muted"><?= \Core\View::e(mb_substr((string)$p['orden_detalle'], 0, 40)) ?></div>
                        </td>
                        <td class="text-sm"><?= \Core\View::e($p['paciente']) ?></td>
                        <td class="text-sm"><?= \Core\View::e($p['laboratorio']) ?></td>
                        <td class="text-sm"><?= \Core\View::e($p['codigo_muestra'] ?? '—') ?></td>
                        <td>
                            <span class="badge <?= $estadoBadge[$p['estado']] ?? 'badge--info' ?>"><?= \Core\View::e($estados[$p['estado']] ?? $p['estado']) ?></span>
                            <?php if ($p['estado'] === 'revisado' && $p['revisado_en']): ?>
                                <div class="text-xs text-muted mt-1">por <?= \Core\View::e($p['profesional'] ?? '') ?></div>
                            <?php elseif ($p['estado'] === 'cancelada' && $p['cancelado_motivo']): ?>
                                <div class="text-xs text-muted mt-1"><?= \Core\View::e($p['cancelado_motivo']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td style="white-space:nowrap;">
                            <?php if ($p['estado'] === 'programada'): ?>
                                <form method="POST" action="<?= \Core\View::url('coordinador/laboratorio/muestra') ?>" style="display:inline;">
                                    <?= \Core\Csrf::tokenField() ?>
                                    <input type="hidden" name="proceso_id" value="<?= (int)$p['id'] ?>">
                                    <button type="submit" class="btn btn--primary btn--sm">Muestra tomada</button>
                                </form>
                                <form method="POST" action="<?= \Core\View::url('coordinador/laboratorio/cancelar') ?>" style="display:inline;"
                                      onsubmit="var m = prompt('Motivo de cancelación:'); if (!m) return false; this.motivo.value = m; return true;">
                                    <?= \Core\Csrf::tokenField() ?>
                                    <input type="hidden" name="proceso_id" value="<?= (int)$p['id'] ?>">
                                    <input type="hidden" name="motivo" value="">
                                    <button type="submit" class="btn btn--outline-error btn--sm">Cancelar</button>
                                </form>
                            <?php elseif ($p['estado'] === 'muestra_tomada'): ?>
                                <form method="POST" action="<?= \Core\View::url('coordinador/laboratorio/procesando') ?>" style="display:inline;">
                                    <?= \Core\Csrf::tokenField() ?>
                                    <input type="hidden" name="proceso_id" value="<?= (int)$p['id'] ?>">
                                    <button type="submit" class="btn btn--primary btn--sm">Enviar a procesamiento</button>
                                </form>
                            <?php elseif ($p['estado'] === 'en_procesamiento'): ?>
                                <form method="POST" action="<?= \Core\View::url('coordinador/laboratorio/resultado') ?>" enctype="multipart/form-data" class="d-flex gap-2 items-center">
                                    <?= \Core\Csrf::tokenField() ?>
                                    <input type="hidden" name="proceso_id" value="<?= (int)$p['id'] ?>">
                                    <input type="file" name="resultado" accept=".pdf,image/*" required class="form-input form-input--sm" style="max-width:200px;">
                                    <button type="submit" class="btn btn--primary btn--sm">Cargar resultado</button>
                                </form>
                            <?php elseif ($p['estado'] === 'resultado_disponible'): ?>
                                <span class="text-xs text-muted">Esperando revisión del profesional</span>
                            <?php else: ?>
                                <span class="text-xs text-muted">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
