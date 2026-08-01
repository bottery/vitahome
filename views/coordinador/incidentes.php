<?php
/**
 * VitaHome — OP-1: Centro de incidentes (09 §3)
 * ============================================================
 * Bandeja con filtro por estado, apertura manual, acciones por
 * ciclo (tomar → escalar/resolver → cerrar con evidencia) y
 * bitácora del incidente seleccionado.
 */
$incidentes = $incidentes ?? [];
$estado     = $estado ?? '';
$ver        = (int)($ver ?? 0);
$bitacora   = $bitacora ?? [];

$tipoLabels = [
    'profesional_ausente' => 'Profesional ausente', 'paciente_ausente' => 'Paciente ausente',
    'pago_inconsistente' => 'Pago inconsistente', 'direccion_erronea' => 'Dirección errónea',
    'falla_telemedicina' => 'Falla telemedicina', 'falla_laboratorio' => 'Falla laboratorio',
    'falla_farmacia' => 'Falla farmacia', 'falla_tecnica' => 'Falla técnica',
    'queja_servicio' => 'Queja de servicio', 'sla_incumplido' => 'SLA incumplido',
    'integridad_clinica' => 'Integridad clínica', 'otro' => 'Otro',
];
$estadoBadge = [
    'abierto' => 'badge--error', 'en_gestion' => 'badge--info', 'escalado' => 'badge--warning',
    'resuelto' => 'badge--success', 'cerrado' => 'badge--secondary',
];
$prioridadBadge = [
    'critica' => 'badge--error', 'alta' => 'badge--warning', 'media' => 'badge--info', 'baja' => 'badge--secondary',
];
$estados = ['abierto' => 'Abiertos', 'en_gestion' => 'En gestión', 'escalado' => 'Escalados', 'resuelto' => 'Resueltos', 'cerrado' => 'Cerrados'];
?>

<div class="dashboard-header mb-6">
    <h1 class="text-2xl font-bold text-primary">Centro de incidentes</h1>
    <p class="text-muted mt-1">La unidad de trabajo operativo: manuales y automáticos (SLA, integridad), con bitácora inmutable.</p>
</div>

<!-- Filtros -->
<div class="mb-6 d-flex gap-2" style="overflow-x:auto; padding-bottom:4px;">
    <a href="<?= \Core\View::url('coordinador/incidentes') ?>" class="badge badge--primary" style="<?= $estado === '' ? '' : 'opacity:.55;' ?>">Todos</a>
    <?php foreach ($estados as $clave => $label): ?>
        <a href="<?= \Core\View::url('coordinador/incidentes?estado=' . $clave) ?>" class="badge <?= $estadoBadge[$clave] ?>" style="<?= $estado === $clave ? '' : 'opacity:.55;' ?>"><?= $label ?></a>
    <?php endforeach; ?>
</div>

<div class="d-grid gap-4" style="grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); align-items: start;">

    <!-- Lista -->
    <div class="panel" style="grid-column: span 1;">
        <div class="panel__header"><h2 class="text-lg font-semibold text-primary">Incidentes</h2></div>
        <div class="panel__body" style="max-height: 640px; overflow-y: auto;">
            <?php if (empty($incidentes)): ?>
                <div class="empty-state py-8">
                    <div class="empty-state__icon"><span class="icon-chip icon-chip--success icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'sparkles', 'size' => 30]) ?></span></div>
                    <h3 class="empty-state__title">Sin incidentes</h3>
                    <p class="empty-state__desc">Nada pendiente con este filtro.</p>
                </div>
            <?php else: ?>
                <ul class="activity-feed">
                    <?php foreach ($incidentes as $inc): ?>
                        <li class="activity-feed__item" style="<?= $ver === (int)$inc['id'] ? 'background: var(--color-primary-light); border-radius: var(--radius-lg); padding-left: 8px; padding-right: 8px;' : '' ?>">
                            <div class="activity-feed__body">
                                <div class="activity-feed__title">
                                    <a href="<?= \Core\View::url('coordinador/incidentes?ver=' . (int)$inc['id'] . ($estado !== '' ? '&estado=' . $estado : '')) ?>" style="color: var(--color-primary);">
                                        <?= \Core\View::e($inc['codigo']) ?>
                                    </a>
                                    <span class="badge <?= $estadoBadge[$inc['estado']] ?? 'badge--info' ?>" style="font-size:10px;"><?= \Core\View::e($inc['estado']) ?></span>
                                    <span class="badge <?= $prioridadBadge[$inc['prioridad']] ?? '' ?>" style="font-size:10px;"><?= \Core\View::e($inc['prioridad']) ?></span>
                                    <?php if ($inc['origen'] === 'automatico'): ?>
                                        <span class="badge badge--secondary" style="font-size:10px;">Auto</span>
                                    <?php endif; ?>
                                </div>
                                <div class="activity-feed__desc">
                                    <?= \Core\View::e($tipoLabels[$inc['tipo']] ?? $inc['tipo']) ?> ·
                                    <?= \Core\View::e(mb_substr((string)$inc['descripcion'], 0, 90)) ?>
                                    <?php if ($inc['responsable']): ?> · Resp: <?= \Core\View::e($inc['responsable']) ?><?php endif; ?>
                                </div>
                            </div>
                            <span class="activity-feed__time"><?= \Core\View::e(substr((string)$inc['fecha_creacion'], 5, 11)) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <div style="display:flex; flex-direction:column; gap: var(--space-4);">

        <?php
        $sel = null;
        foreach ($incidentes as $inc) { if ((int)$inc['id'] === $ver) { $sel = $inc; break; } }
        ?>
        <?php if ($sel): ?>
        <!-- Detalle + acciones -->
        <div class="panel">
            <div class="panel__header d-flex justify-between items-center flex-wrap gap-2">
                <h2 class="text-lg font-semibold text-primary"><?= \Core\View::e($sel['codigo']) ?></h2>
                <span class="badge <?= $estadoBadge[$sel['estado']] ?? '' ?>"><?= \Core\View::e($sel['estado']) ?></span>
            </div>
            <div class="panel__body">
                <p class="text-sm mb-3"><?= \Core\View::e($sel['descripcion']) ?></p>
                <?php if ($sel['resolucion']): ?>
                    <p class="text-sm mb-3"><span class="font-semibold">Resolución:</span> <?= \Core\View::e($sel['resolucion']) ?></p>
                <?php endif; ?>
                <?php if ($sel['evidencia_cierre']): ?>
                    <p class="text-sm mb-3"><span class="font-semibold">Evidencia de cierre:</span> <?= \Core\View::e($sel['evidencia_cierre']) ?></p>
                <?php endif; ?>

                <?php if (!in_array($sel['estado'], ['cerrado'], true)): ?>
                <form method="POST" action="<?= \Core\View::url('coordinador/incidentes/accion') ?>" class="d-flex flex-col gap-2">
                    <?= \Core\Csrf::tokenField() ?>
                    <input type="hidden" name="incidente_id" value="<?= (int)$sel['id'] ?>">
                    <textarea name="texto" class="form-textarea" rows="2"
                              placeholder="Motivo / resolución / evidencia según la acción (mínimo 10 caracteres)"></textarea>
                    <div class="d-flex gap-2 flex-wrap">
                        <?php if (in_array($sel['estado'], ['abierto', 'escalado'], true)): ?>
                            <button type="submit" name="accion" value="tomar" class="btn btn--outline-primary btn--sm">Tomar gestión</button>
                        <?php endif; ?>
                        <?php if (in_array($sel['estado'], ['abierto', 'en_gestion'], true)): ?>
                            <button type="submit" name="accion" value="escalar" class="btn btn--outline-error btn--sm">Escalar</button>
                        <?php endif; ?>
                        <?php if ($sel['estado'] !== 'resuelto'): ?>
                            <button type="submit" name="accion" value="resolver" class="btn btn--primary btn--sm">Resolver</button>
                        <?php else: ?>
                            <button type="submit" name="accion" value="cerrar" class="btn btn--success btn--sm">Cerrar con evidencia</button>
                        <?php endif; ?>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Bitácora -->
        <div class="panel">
            <div class="panel__header"><h2 class="text-lg font-semibold text-primary">Bitácora</h2></div>
            <div class="panel__body">
                <ul class="activity-feed">
                    <?php foreach ($bitacora as $b): ?>
                        <li class="activity-feed__item">
                            <span class="activity-feed__dot" aria-hidden="true">
                                <?= \Core\View::component('icon', ['name' => $b['actor'] ? 'user' : 'clock', 'size' => 14]) ?>
                            </span>
                            <div class="activity-feed__body">
                                <div class="activity-feed__title"><?= \Core\View::e($b['actor'] ?? 'Sistema') ?></div>
                                <div class="activity-feed__desc"><?= \Core\View::e($b['entrada']) ?></div>
                            </div>
                            <span class="activity-feed__time"><?= \Core\View::e(substr((string)$b['fecha'], 0, 16)) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>

        <!-- Abrir incidente manual -->
        <div class="panel">
            <div class="panel__header"><h2 class="text-lg font-semibold text-primary">Abrir incidente</h2></div>
            <form class="panel__body d-flex flex-col gap-3" method="POST" action="<?= \Core\View::url('coordinador/incidentes/crear') ?>">
                <?= \Core\Csrf::tokenField() ?>
                <div class="form__row form__row--2">
                    <div class="form-group m-0">
                        <label class="form-label" for="inc-tipo">Tipo</label>
                        <select class="form-select" id="inc-tipo" name="tipo">
                            <?php foreach ($tipoLabels as $clave => $label): ?>
                                <?php if (in_array($clave, ['sla_incumplido', 'integridad_clinica'], true)) continue; // solo automáticos ?>
                                <option value="<?= $clave ?>"><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group m-0">
                        <label class="form-label" for="inc-prioridad">Prioridad</label>
                        <select class="form-select" id="inc-prioridad" name="prioridad">
                            <option value="media">Media</option>
                            <option value="baja">Baja</option>
                            <option value="alta">Alta</option>
                            <option value="critica">Crítica</option>
                        </select>
                    </div>
                </div>
                <div class="form-group m-0">
                    <label class="form-label" for="inc-desc">Descripción</label>
                    <textarea class="form-textarea" id="inc-desc" name="descripcion" rows="2" required minlength="10"
                              placeholder="Qué pasó, con quién y qué se necesita (mínimo 10 caracteres)"></textarea>
                </div>
                <div class="d-flex justify-end">
                    <button type="submit" class="btn btn--primary btn--sm">Abrir incidente</button>
                </div>
            </form>
        </div>
    </div>
</div>
