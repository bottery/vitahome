<?php
/**
 * VitaHome — I-2: Mis Sesiones (01 §5.2)
 * ============================================================
 * Dispositivos con sesión abierta, cierre remoto por sesión,
 * "cerrar todas las demás" y los últimos accesos de la cuenta.
 */
$sesiones = $sesiones ?? [];
$accesos  = $accesos ?? [];

$tipoLabels = [
    'login' => 'Inicio de sesión', 'logout' => 'Cierre de sesión',
    'reset_solicitado' => 'Recuperación solicitada', 'reset_completado' => 'Contraseña restablecida',
    'cambio_password' => 'Cambio de contraseña', 'sesion_revocada' => 'Sesión revocada',
    'desbloqueo' => 'Cuenta desbloqueada',
];
$cierreLabels = [
    'logout' => 'Cerraste sesión', 'expiracion' => 'Expiró por inactividad',
    'invalidada_por_cambio_password' => 'Invalidada al cambiar la contraseña',
    'revocada_por_usuario' => 'La cerraste remotamente',
    'revocada_por_admin' => 'Cerrada por un administrador',
    'seguridad' => 'Cerrada por seguridad',
];
$hayOtrasVivas = count(array_filter($sesiones, fn($s) => $s['cerrada_en'] === null && !(int)$s['es_actual'])) > 0;
?>

<?php $tiene_foto = $tiene_foto ?? false; ?>

<div class="dashboard-header mb-6 d-flex justify-between items-center flex-wrap gap-4">
    <div>
        <h1 class="text-2xl font-bold text-primary">Mi Cuenta</h1>
        <p class="text-muted mt-1">Seguridad, sesiones y foto de perfil de tu cuenta.</p>
    </div>
    <a href="<?= \Core\View::url('cuenta/password') ?>" class="btn btn--outline-primary">
        <?= \Core\View::component('icon', ['name' => 'lock', 'size' => 16]) ?> Cambiar contraseña
    </a>
</div>

<!-- PWA: instalar la app (visible solo si el navegador lo ofrece) -->
<div class="panel mb-6" id="card-instalar-app" style="display:none;">
    <div class="panel__body d-flex items-center gap-4 flex-wrap">
        <span class="icon-chip icon-chip--info icon-chip--lg" aria-hidden="true">
            <?= \Core\View::component('icon', ['name' => 'phone', 'size' => 24]) ?>
        </span>
        <div style="flex:1; min-width:220px;">
            <div class="font-semibold text-primary">Instala VitaHome en tu dispositivo</div>
            <div class="text-sm text-muted mt-1">Acceso directo desde tu pantalla de inicio, con pantalla completa y arranque instantáneo.</div>
        </div>
        <button type="button" class="btn btn--primary" id="btn-instalar-app">Instalar app</button>
    </div>
</div>

<!-- I-3: foto de perfil para todos los roles -->
<div class="panel mb-6">
    <div class="panel__header">
        <h2 class="text-lg font-semibold text-primary">Foto de perfil</h2>
    </div>
    <div class="panel__body d-flex items-center gap-4 flex-wrap">
        <?php if ($tiene_foto): ?>
            <div class="avatar avatar--lg" style="width:64px; height:64px; border-radius:9999px; overflow:hidden; flex:none;">
                <img src="<?= \Core\View::url('perfil/foto') ?>" alt="Tu foto de perfil" style="width:100%; height:100%; object-fit:cover;">
            </div>
        <?php else: ?>
            <span class="icon-chip icon-chip--neutral icon-chip--lg" aria-hidden="true">
                <?= \Core\View::component('icon', ['name' => 'user', 'size' => 26]) ?>
            </span>
        <?php endif; ?>
        <form method="POST" action="<?= \Core\View::url('cuenta/foto') ?>" enctype="multipart/form-data"
              class="d-flex items-center gap-2 flex-wrap">
            <?= \Core\Csrf::tokenField() ?>
            <input type="file" name="foto" accept="image/jpeg,image/png" required class="form-input" style="max-width:260px;">
            <button type="submit" class="btn btn--primary btn--sm"><?= $tiene_foto ? 'Cambiar foto' : 'Subir foto' ?></button>
        </form>
        <span class="text-xs text-muted">JPG o PNG, máximo 2 MB. Visible solo dentro de la plataforma.</span>
    </div>
</div>

<div class="panel mb-6">
    <div class="panel__header d-flex justify-between items-center flex-wrap gap-2">
        <h2 class="text-lg font-semibold text-primary">Dispositivos conectados</h2>
        <?php if ($hayOtrasVivas): ?>
            <form method="POST" action="<?= \Core\View::url('cuenta/sesiones/cerrar-otras') ?>"
                  onsubmit="return confirm('¿Cerrar todas las sesiones excepto esta?');">
                <?= \Core\Csrf::tokenField() ?>
                <button type="submit" class="btn btn--outline-error btn--sm">Cerrar todas las demás</button>
            </form>
        <?php endif; ?>
    </div>
    <div class="panel__body">
        <?php if (empty($sesiones)): ?>
            <p class="text-sm text-muted">Sin sesiones registradas todavía.</p>
        <?php else: ?>
            <ul class="activity-feed">
                <?php foreach ($sesiones as $s): ?>
                    <?php $viva = $s['cerrada_en'] === null; ?>
                    <li class="activity-feed__item">
                        <span class="activity-feed__dot" aria-hidden="true"
                              <?= $viva ? 'style="background: var(--color-secondary-light); color: var(--color-secondary-dark);"' : 'style="background: var(--gray-100); color: var(--gray-500);"' ?>>
                            <?= \Core\View::component('icon', ['name' => $s['dispositivo'] === 'Móvil' ? 'phone' : 'monitor', 'size' => 16]) ?>
                        </span>
                        <div class="activity-feed__body">
                            <div class="activity-feed__title">
                                <?= \Core\View::e(($s['navegador'] ?? '—') . ' en ' . ($s['so'] ?? '—')) ?>
                                <?php if ((int)$s['es_actual']): ?>
                                    <span class="badge badge--info" style="font-size:10px;">Esta sesión</span>
                                <?php elseif ($viva): ?>
                                    <span class="badge badge--success" style="font-size:10px;"><span class="badge__dot"></span> Activa</span>
                                <?php endif; ?>
                            </div>
                            <div class="activity-feed__desc">
                                IP <?= \Core\View::e((string)($s['ip'] ?? '—')) ?> ·
                                <?= \Core\View::e((string)($s['dispositivo'] ?? '')) ?> ·
                                inició <?= \Core\View::e(substr((string)$s['creada_en'], 0, 16)) ?>
                                <?php if (!$viva): ?>
                                    · <?= \Core\View::e($cierreLabels[$s['motivo_cierre']] ?? 'Cerrada') ?>
                                <?php else: ?>
                                    · última actividad <?= \Core\View::e(substr((string)$s['ultima_actividad'], 0, 16)) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if ($viva && !(int)$s['es_actual']): ?>
                            <form method="POST" action="<?= \Core\View::url('cuenta/sesiones/revocar') ?>"
                                  onsubmit="return confirm('¿Cerrar la sesión de este dispositivo?');">
                                <?= \Core\Csrf::tokenField() ?>
                                <input type="hidden" name="sesion_id" value="<?= (int)$s['id'] ?>">
                                <button type="submit" class="btn btn--outline-error btn--sm">Cerrar</button>
                            </form>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<div class="panel">
    <div class="panel__header">
        <h2 class="text-lg font-semibold text-primary">Actividad reciente de la cuenta</h2>
    </div>
    <div class="panel__body">
        <?php if (empty($accesos)): ?>
            <p class="text-sm text-muted">Sin actividad registrada todavía.</p>
        <?php else: ?>
            <ul class="activity-feed">
                <?php foreach ($accesos as $a): ?>
                    <li class="activity-feed__item">
                        <span class="activity-feed__dot" aria-hidden="true"
                              <?= (int)$a['exito'] ? '' : 'style="background: var(--color-error-light); color: var(--color-error-dark);"' ?>>
                            <?= \Core\View::component('icon', ['name' => (int)$a['exito'] ? 'check-circle' : 'alert-triangle', 'size' => 16]) ?>
                        </span>
                        <div class="activity-feed__body">
                            <div class="activity-feed__title">
                                <?= \Core\View::e($tipoLabels[$a['tipo']] ?? $a['tipo']) ?><?= (int)$a['exito'] ? '' : ' (fallido)' ?>
                            </div>
                            <div class="activity-feed__desc">
                                <?= \Core\View::e(($a['navegador'] ?? '—') . ' en ' . ($a['so'] ?? '—')) ?> · IP <?= \Core\View::e((string)($a['ip'] ?? '—')) ?>
                            </div>
                        </div>
                        <span class="activity-feed__time"><?= \Core\View::e(substr((string)$a['fecha'], 0, 16)) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
