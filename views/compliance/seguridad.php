<?php
/**
 * VitaHome — I-2: Accesos y seguridad (01 §9)
 * ============================================================
 * Visor de solo lectura para admin y auditor: historial de
 * accesos (incluye intentos contra emails inexistentes) y los
 * eventos de seguridad (reglas de anomalía disparadas).
 */
$accesos = $accesos ?? [];
$eventos = $eventos ?? [];

$tipoLabels = [
    'login' => 'Login', 'logout' => 'Logout',
    'reset_solicitado' => 'Reset solicitado', 'reset_completado' => 'Reset completado',
    'cambio_password' => 'Cambio de contraseña', 'sesion_revocada' => 'Sesión revocada',
    'desbloqueo' => 'Desbloqueo',
];
$reglaLabels = [
    'intentos_fallidos'    => 'Intentos fallidos',
    'bloqueo_por_fallos'   => 'Bloqueo por fallos',
    'dispositivo_nuevo'    => 'Dispositivo nuevo',
    'sesiones_simultaneas' => 'Sesiones simultáneas',
    'resets_repetidos'     => 'Resets repetidos',
];
$reglaSeveridad = [
    'bloqueo_por_fallos' => 'badge--error',
    'resets_repetidos'   => 'badge--warning',
    'intentos_fallidos'  => 'badge--warning',
];
?>

<div class="dashboard-header mb-6">
    <h1 class="text-2xl font-bold text-primary">Accesos y seguridad</h1>
    <p class="text-muted mt-1">Historial de accesos de la plataforma y reglas de anomalía disparadas (01 §9).</p>
</div>

<div class="panel mb-6">
    <div class="panel__header">
        <h2 class="text-lg font-semibold text-primary">Eventos de seguridad</h2>
    </div>
    <div class="panel__body">
        <?php if (empty($eventos)): ?>
            <p class="text-sm text-muted">Ninguna regla de anomalía se ha disparado.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="users-table">
                    <thead>
                        <tr><th>Fecha</th><th>Regla</th><th>Usuario</th><th>Detalle</th><th>IP</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($eventos as $e): ?>
                            <tr>
                                <td class="text-xs"><?= \Core\View::e(substr((string)$e['fecha'], 0, 16)) ?></td>
                                <td>
                                    <span class="badge <?= $reglaSeveridad[$e['regla']] ?? 'badge--info' ?>" style="font-size:10px;">
                                        <?= \Core\View::e($reglaLabels[$e['regla']] ?? $e['regla']) ?>
                                    </span>
                                </td>
                                <td class="text-sm"><?= \Core\View::e($e['usuario'] ?? '—') ?></td>
                                <td class="text-xs"><?= \Core\View::e((string)($e['detalle'] ?? '')) ?></td>
                                <td class="text-xs"><?= \Core\View::e((string)($e['ip'] ?? '—')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="panel">
    <div class="panel__header">
        <h2 class="text-lg font-semibold text-primary">Historial de accesos</h2>
    </div>
    <div class="panel__body">
        <div class="table-responsive">
            <table class="users-table">
                <thead>
                    <tr><th>Fecha</th><th>Evento</th><th>Usuario / email</th><th>Resultado</th><th>Dispositivo</th><th>IP</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($accesos as $a): ?>
                        <tr>
                            <td class="text-xs"><?= \Core\View::e(substr((string)$a['fecha'], 0, 16)) ?></td>
                            <td class="text-sm"><?= \Core\View::e($tipoLabels[$a['tipo']] ?? $a['tipo']) ?></td>
                            <td class="text-sm">
                                <?= \Core\View::e($a['usuario'] ?? '') ?>
                                <?php if (empty($a['usuario'])): ?>
                                    <span class="text-xs text-muted"><?= \Core\View::e((string)($a['email_intentado'] ?? '—')) ?> (no existe)</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ((int)$a['exito']): ?>
                                    <span class="badge badge--success" style="font-size:10px;">Exitoso</span>
                                <?php else: ?>
                                    <span class="badge badge--error" style="font-size:10px;">Fallido</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-xs"><?= \Core\View::e(($a['navegador'] ?? '—') . ' · ' . ($a['so'] ?? '—') . ' · ' . ($a['dispositivo'] ?? '—')) ?></td>
                            <td class="text-xs"><?= \Core\View::e((string)($a['ip'] ?? '—')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.users-table { width: 100%; border-collapse: collapse; }
.users-table th, .users-table td { padding: .65rem .9rem; text-align: left; border-bottom: 1px solid var(--border-color); }
.users-table th { background: var(--gray-50); font-weight: 600; font-size: .8rem; }
.table-responsive { overflow-x: auto; }
</style>
