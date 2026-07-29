<?php
/**
 * Vista: Tablero de telemedicina del coordinador (TM-1)
 * ============================================================
 * SOLO metadatos: estados, presencia, conexiones, calidad —
 * jamás el contenido de la consulta (07 §4.5.5).
 */
$sesiones = $sesiones ?? [];
$sin_sala = $sin_sala ?? [];
$fecha = $fecha ?? date('Y-m-d');
$habilitado = $habilitado ?? false;
$estados = $estados ?? [];
$puede_resolver = $puede_resolver ?? false;

$estadoBadge = [
    'sala_creada'           => 'badge--info',
    'esperando_paciente'    => 'badge--warning',
    'esperando_profesional' => 'badge--warning',
    'en_curso'              => 'badge--success',
    'finalizada'            => 'badge--muted',
    'fallida'               => 'badge--danger',
    'cancelada'             => 'badge--muted',
];
?>

<div class="panel">
    <div class="panel__header mb-6 d-flex justify-between items-center flex-wrap gap-3">
        <div>
            <h1 class="text-2xl font-bold text-primary">Telemedicina — sesiones del día</h1>
            <p class="text-muted mt-1">Estados, presencia y conexiones. El contenido de la consulta nunca se ve aquí.</p>
        </div>
        <form method="GET" action="<?= \Core\View::url('') ?>" class="d-flex gap-2 items-center">
            <input type="hidden" name="route" value="coordinador/telemedicina">
            <input type="date" name="fecha" class="form-input form-input--sm" value="<?= \Core\View::e($fecha) ?>">
            <button type="submit" class="btn btn--secondary btn--sm">Ver</button>
        </form>
    </div>

    <?php if (!$habilitado): ?>
        <div class="alert alert--warning">La telemedicina está apagada (flag <code>telemedicine.enabled</code>).</div>
    <?php endif; ?>

    <?php if (!empty($sin_sala)): ?>
        <h2 class="text-lg font-semibold mb-2">Citas virtuales sin sala</h2>
        <div class="table-responsive mb-6">
            <table class="users-table" style="width:100%;">
                <thead><tr><th>Cita</th><th>Hora</th><th>Paciente</th><th>Consentimiento</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($sin_sala as $c): ?>
                    <tr>
                        <td class="font-medium"><?= \Core\View::e($c['codigo']) ?></td>
                        <td class="text-sm"><?= \Core\View::e(substr((string)$c['hora_inicio'], 0, 5)) ?></td>
                        <td class="text-sm"><?= \Core\View::e($c['paciente']) ?></td>
                        <td>
                            <?php if ((int)$c['con_consentimiento'] > 0): ?>
                                <span class="badge badge--success">Firmado</span>
                            <?php else: ?>
                                <span class="badge badge--warning" title="La sala no se crea sin consentimiento (07 §4.5.2)">Pendiente</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-right">
                            <?php if ((int)$c['con_consentimiento'] > 0): ?>
                            <form method="POST" action="<?= \Core\View::url('coordinador/telemedicina/crear') ?>" style="display:inline;">
                                <?= \Core\Csrf::tokenField() ?>
                                <input type="hidden" name="solicitud_id" value="<?= (int)$c['id'] ?>">
                                <button type="submit" class="btn btn--primary btn--sm">Crear sala</button>
                            </form>
                            <?php else: ?>
                                <span class="text-xs text-muted">Esperando firma del paciente</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <h2 class="text-lg font-semibold mb-2">Sesiones</h2>
    <?php if (empty($sesiones)): ?>
        <div class="empty-state py-8">
            <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'video', 'size' => 30]) ?></span></div>
            <h3 class="empty-state__title">Sin sesiones para esta fecha</h3>
            <p class="empty-state__text">Las salas se crean automáticamente el día de la cita (o con "Crear sala").</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="users-table" style="width:100%;">
                <thead>
                    <tr><th>Sesión</th><th>Cita</th><th>Hora</th><th>Paciente</th><th>Profesional</th><th>Estado</th><th>Conexiones</th><th>Calidad</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($sesiones as $s): ?>
                    <tr>
                        <td class="font-medium">
                            <a href="<?= \Core\View::url('telemedicina/sesion?id=' . (int)$s['id']) ?>" class="text-primary"><?= \Core\View::e($s['codigo']) ?></a>
                        </td>
                        <td class="text-sm"><?= \Core\View::e($s['solicitud_codigo']) ?></td>
                        <td class="text-sm"><?= \Core\View::e(substr((string)$s['hora_inicio'], 0, 5)) ?></td>
                        <td class="text-sm">
                            <?= \Core\View::e($s['paciente']) ?>
                            <?php if ((int)$s['paciente_presente']): ?><span class="badge badge--success" style="font-size:10px;">en sala</span><?php endif; ?>
                        </td>
                        <td class="text-sm">
                            <?= \Core\View::e($s['profesional'] ?? '—') ?>
                            <?php if ((int)$s['profesional_presente']): ?><span class="badge badge--success" style="font-size:10px;">en sala</span><?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= $estadoBadge[$s['estado']] ?? 'badge--info' ?>"><?= \Core\View::e($estados[$s['estado']] ?? $s['estado']) ?></span>
                            <?php if ($s['motivo_fallo']): ?><div class="text-xs text-muted mt-1"><?= \Core\View::e($s['motivo_fallo']) ?></div><?php endif; ?>
                        </td>
                        <td class="text-sm"><?= (int)$s['conexiones'] ?></td>
                        <td class="text-sm"><?= $s['calidad_puntuacion'] ? (int)$s['calidad_puntuacion'] . '/5' : '—' ?></td>
                        <td class="text-right">
                            <?php if ($puede_resolver && in_array($s['estado'], ['sala_creada','esperando_paciente','esperando_profesional','en_curso'], true)): ?>
                            <form method="POST" action="<?= \Core\View::url('coordinador/telemedicina/fallida') ?>" style="display:inline;"
                                  onsubmit="var m = prompt('Motivo del fallo (mínimo 10 caracteres):'); if (!m) return false; this.motivo.value = m; return true;">
                                <?= \Core\Csrf::tokenField() ?>
                                <input type="hidden" name="sesion_id" value="<?= (int)$s['id'] ?>">
                                <input type="hidden" name="motivo" value="">
                                <button type="submit" class="btn btn--outline-error btn--sm">Marcar fallida</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
