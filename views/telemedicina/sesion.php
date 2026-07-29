<?php
/**
 * Vista: Sala de consulta virtual (TM-1)
 * ============================================================
 * Compartida por paciente y profesional (y monitor solo-lectura).
 * El enlace de la sala es ÚNICO por sesión: se muestra únicamente
 * tras registrar la entrada. Finalizar NO cierra la cita — la
 * cierra la firma de la evolución clínica (04).
 */
$sesion = $sesion ?? null;
$conexiones = $conexiones ?? [];
$estados = $estados ?? [];
if (!$sesion) { return; }

$rol = $sesion['rol_en_sesion'];
$estado = $sesion['estado'];
$activa = in_array($estado, ['sala_creada', 'esperando_paciente', 'esperando_profesional', 'en_curso'], true);
$presente = $rol === 'paciente' ? (int)$sesion['paciente_presente'] === 1
          : ($rol === 'profesional' ? (int)$sesion['profesional_presente'] === 1 : false);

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

<div class="panel" style="max-width: 780px; margin: 0 auto;">
    <div class="panel__header mb-4 d-flex justify-between items-center flex-wrap gap-2">
        <div>
            <h1 class="text-2xl font-bold text-primary">Consulta virtual <?= \Core\View::e($sesion['codigo']) ?></h1>
            <p class="text-muted mt-1">
                Cita <?= \Core\View::e($sesion['solicitud_codigo']) ?> ·
                <?= \Core\View::e(date('d/m/Y', strtotime($sesion['fecha_solicitud']))) ?>
                <?= \Core\View::e(substr((string)$sesion['hora_inicio'], 0, 5)) ?>–<?= \Core\View::e(substr((string)$sesion['hora_fin'], 0, 5)) ?>
                · <?= \Core\View::e($sesion['especialidad'] ?? '') ?>
            </p>
        </div>
        <span class="badge <?= $estadoBadge[$estado] ?? 'badge--info' ?>"><?= \Core\View::e($estados[$estado] ?? $estado) ?></span>
    </div>

    <div class="d-grid gap-3 mb-4" style="grid-template-columns: 1fr 1fr;">
        <div class="card p-3 text-center">
            <div class="text-sm text-muted">Paciente</div>
            <div class="font-medium"><?= \Core\View::e($sesion['paciente']) ?></div>
            <span class="badge <?= (int)$sesion['paciente_presente'] ? 'badge--success' : 'badge--muted' ?> mt-1">
                <?= (int)$sesion['paciente_presente'] ? 'En sala' : 'Fuera' ?>
            </span>
        </div>
        <div class="card p-3 text-center">
            <div class="text-sm text-muted">Profesional</div>
            <div class="font-medium"><?= \Core\View::e($sesion['profesional']) ?></div>
            <span class="badge <?= (int)$sesion['profesional_presente'] ? 'badge--success' : 'badge--muted' ?> mt-1">
                <?= (int)$sesion['profesional_presente'] ? 'En sala' : 'Fuera' ?>
            </span>
        </div>
    </div>

    <?php if ($activa && $rol !== 'monitor'): ?>
        <?php if (!$presente): ?>
            <form method="POST" action="<?= \Core\View::url('telemedicina/entrar') ?>" class="text-center mb-4">
                <?= \Core\Csrf::tokenField() ?>
                <input type="hidden" name="sesion_id" value="<?= (int)$sesion['id'] ?>">
                <button type="submit" class="btn btn--primary btn--lg">
                    <?= \Core\View::component('icon', ['name' => 'video', 'size' => 18]) ?>
                    Entrar a la consulta
                </button>
                <p class="text-xs text-muted mt-2">Tu entrada queda registrada (quién estuvo y cuándo).</p>
            </form>
        <?php else: ?>
            <div class="card p-4 text-center mb-4">
                <p class="text-sm mb-3">Estás en la sala. Abre el video en una pestaña nueva:</p>
                <a href="<?= \Core\View::e($sesion['enlace_sala']) ?>" target="_blank" rel="noopener"
                   class="btn btn--primary btn--lg">
                    <?= \Core\View::component('icon', ['name' => 'video', 'size' => 18]) ?>
                    Abrir la sala de video
                </a>
                <p class="text-xs text-muted mt-3">Enlace único de esta sesión — no lo compartas.</p>
                <div class="d-flex gap-2 justify-center mt-4 flex-wrap">
                    <form method="POST" action="<?= \Core\View::url('telemedicina/salir') ?>">
                        <?= \Core\Csrf::tokenField() ?>
                        <input type="hidden" name="sesion_id" value="<?= (int)$sesion['id'] ?>">
                        <button type="submit" class="btn btn--secondary btn--sm">Salir de la sala</button>
                    </form>
                    <?php if ($rol === 'profesional'): ?>
                    <form method="POST" action="<?= \Core\View::url('telemedicina/finalizar') ?>" class="d-flex gap-2 items-center">
                        <?= \Core\Csrf::tokenField() ?>
                        <input type="hidden" name="sesion_id" value="<?= (int)$sesion['id'] ?>">
                        <select name="calidad" class="form-select form-select--sm" style="width:auto;">
                            <option value="">Calidad…</option>
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <option value="<?= $i ?>"><?= $i ?>/5</option>
                            <?php endfor; ?>
                        </select>
                        <button type="submit" class="btn btn--outline-error btn--sm">Finalizar sesión</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php elseif ($estado === 'fallida'): ?>
        <div class="alert alert--error mb-4">Sesión fallida: <?= \Core\View::e($sesion['motivo_fallo'] ?? 'sin detalle') ?>. Se resuelve por el circuito de novedades.</div>
    <?php elseif ($estado === 'finalizada'): ?>
        <div class="alert alert--info mb-4">
            Sesión finalizada<?= $sesion['calidad_puntuacion'] ? ' (calidad ' . (int)$sesion['calidad_puntuacion'] . '/5)' : '' ?>.
            <?= $rol === 'profesional' ? 'La cita se cierra con la firma de la evolución clínica.' : '' ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($conexiones)): ?>
    <details class="mt-2">
        <summary class="text-sm text-muted" style="cursor:pointer;">Registro de conexiones (<?= count($conexiones) ?>)</summary>
        <ul class="text-xs text-muted mt-2" style="list-style:none; padding:0;">
            <?php foreach ($conexiones as $c): ?>
                <li><?= \Core\View::e(substr((string)$c['momento'], 11, 5)) ?> — <?= \Core\View::e($c['quien']) ?> (<?= \Core\View::e($c['rol_en_sesion']) ?>) <?= $c['evento'] === 'entra' ? 'entró' : 'salió' ?></li>
            <?php endforeach; ?>
        </ul>
    </details>
    <?php endif; ?>
</div>
