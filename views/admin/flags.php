<?php
/**
 * Vista: Feature Flags + Estado del Cron (Superadministración)
 * ============================================================
 * Dominio 10 §4.1-4.2. Requiere el permiso crítico
 * feature_flags.manage (rol superadministrador).
 */
$flags = $flags ?? [];
$cron  = $cron ?? [];
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Feature Flags</h1>
        <p class="text-muted mt-1">
            Activa capacidades sin desplegar. Un flag activo nunca salta el RBAC:
            gobierna disponibilidad, no permisos.
        </p>
    </div>

    <div class="table-responsive mb-8">
        <table class="users-table" style="width:100%;">
            <thead>
                <tr>
                    <th>Flag</th>
                    <th>Descripción</th>
                    <th>Estado</th>
                    <th>Última modificación</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($flags as $flag): ?>
                <tr>
                    <td><code class="font-medium"><?= \Core\View::e($flag['clave']) ?></code></td>
                    <td class="text-sm text-secondary"><?= \Core\View::e($flag['descripcion']) ?></td>
                    <td>
                        <?php if ((int)$flag['activo'] === 1): ?>
                            <span class="badge badge--success">Activo</span>
                        <?php else: ?>
                            <span class="badge" style="background: var(--gray-200); color: var(--text-secondary);">Apagado</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-xs text-muted"><?= \Core\View::e(substr((string)($flag['fecha_actualizacion'] ?? ''), 0, 16)) ?></td>
                    <td>
                        <form method="POST" action="<?= \Core\View::url('admin/flags/toggle') ?>" style="display:inline;"
                              onsubmit="return confirm('¿<?= (int)$flag['activo'] === 1 ? 'Desactivar' : 'Activar' ?> el flag <?= \Core\View::eAttr($flag['clave']) ?>?');">
                            <?= \Core\View::csrf() ?>
                            <input type="hidden" name="clave" value="<?= \Core\View::eAttr($flag['clave']) ?>">
                            <input type="hidden" name="activo" value="<?= (int)$flag['activo'] === 1 ? '0' : '1' ?>">
                            <?php if ((int)$flag['activo'] === 1): ?>
                                <button type="submit" class="btn btn--outline-error btn--sm">Desactivar</button>
                            <?php else: ?>
                                <button type="submit" class="btn btn--success btn--sm">Activar</button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="panel__header mb-4">
        <h2 class="text-xl font-bold text-primary">Estado del Cron</h2>
        <p class="text-muted mt-1 text-sm">
            Heartbeat de los trabajos programados. Programa
            <code>php scripts/cron.php</code> cada 15 minutos en el servidor.
        </p>
    </div>

    <?php if (empty($cron)): ?>
        <div class="alert alert--warning">
            El cron aún no se ha ejecutado nunca. Sin cron no operan: expiración de
            pagos, recordatorios de cita ni los futuros radares de vencimiento.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="users-table" style="width:100%;">
                <thead>
                    <tr>
                        <th>Job</th>
                        <th>Última corrida</th>
                        <th>Estado</th>
                        <th>Detalle</th>
                        <th>Duración</th>
                        <th>Corridas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cron as $job): ?>
                    <tr>
                        <td class="font-medium"><?= \Core\View::e($job['job']) ?></td>
                        <td class="text-sm"><?= \Core\View::e((string)$job['ultima_corrida']) ?></td>
                        <td>
                            <?php $st = $job['ultimo_estado']; ?>
                            <span class="badge <?= $st === 'ok' ? 'badge--success' : ($st === 'error' ? 'badge--error' : '') ?>"
                                  <?= $st === 'omitido' ? 'style="background: var(--gray-200); color: var(--text-secondary);"' : '' ?>>
                                <?= \Core\View::e(strtoupper((string)$st)) ?>
                            </span>
                        </td>
                        <td class="text-xs text-secondary" style="max-width:300px; overflow:hidden; text-overflow:ellipsis;"><?= \Core\View::e((string)$job['ultimo_detalle']) ?></td>
                        <td class="text-sm"><?= (int)$job['duracion_ms'] ?> ms</td>
                        <td class="text-sm"><?= (int)$job['corridas_total'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
