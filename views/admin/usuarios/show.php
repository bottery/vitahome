<div class="dashboard-header" style="display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h1 class="dashboard-title">Detalle de Usuario</h1>
        <p class="dashboard-subtitle">Vista de perfil (solo lectura).</p>
    </div>
    <a href="?route=admin/usuarios" class="btn-action" style="background-color: var(--color-text-muted, #64748b);">&laquo; Volver al Listado</a>
</div>

<?php 
// Renderizar posibles mensajes de error o éxito
if (\Core\Session::hasFlash('success')): ?>
    <div class="alert alert-success">
        <?= \Core\Session::getFlash('success') ?>
    </div>
<?php endif; ?>

<?php if (\Core\Session::hasFlash('error')): ?>
    <div class="alert alert-error">
        <?= \Core\Session::getFlash('error') ?>
    </div>
<?php endif; ?>

<div class="user-drawer">
    <div class="drawer-grid">
        <!-- Bloque Información Personal -->
        <div class="drawer-card">
            <h3 class="drawer-card-title">Información Personal</h3>
            <ul class="info-list">
                <li><span class="info-label">ID Sistema:</span> <span class="info-value">#<?= htmlspecialchars((string)$usuario['id']) ?></span></li>
                <li><span class="info-label">Nombre Completo:</span> <span class="info-value"><?= htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellido']) ?></span></li>
                <li><span class="info-label">Email:</span> <span class="info-value"><?= htmlspecialchars($usuario['email']) ?></span></li>
                <li><span class="info-label">Documento:</span> <span class="info-value"><?= htmlspecialchars($usuario['documento_tipo'] . ' ' . $usuario['documento_numero']) ?></span></li>
                <li><span class="info-label">Teléfono:</span> <span class="info-value"><?= htmlspecialchars((string)$usuario['telefono']) ?: 'No registrado' ?></span></li>
            </ul>
        </div>

        <!-- Bloque Información del Sistema -->
        <div class="drawer-card">
            <h3 class="drawer-card-title">Datos del Sistema</h3>
            <ul class="info-list">
                <li>
                    <span class="info-label">Rol:</span> 
                    <span class="role-badge role-<?= strtolower($usuario['rol_nombre']) ?>">
                        <?= htmlspecialchars(ucfirst($usuario['rol_nombre'])) ?>
                    </span>
                </li>
                <li>
                    <span class="info-label">Estado:</span> 
                    <?php if ($usuario['activo']): ?>
                        <span class="status-badge status-active">Activo</span>
                    <?php else: ?>
                        <span class="status-badge status-inactive">Inactivo</span>
                    <?php endif; ?>
                </li>
                <li><span class="info-label">Fecha de Registro:</span> <span class="info-value"><?= htmlspecialchars((string)$usuario['fecha_creacion']) ?></span></li>
                <li><span class="info-label">Último Login:</span> <span class="info-value"><?= htmlspecialchars((string)$usuario['ultimo_login']) ?: 'Nunca ha iniciado sesión' ?></span></li>
            </ul>
        </div>
    </div>

    <!-- Acciones Administrativas -->
    <div class="drawer-card mt-2">
        <h3 class="drawer-card-title">Acciones Administrativas</h3>
        <p class="drawer-help-text">Las acciones realizadas son registradas obligatoriamente en el log de auditoría del sistema.</p>
        
        <div class="action-buttons">
            <!-- Formulario Activar / Desactivar -->
            <form action="?route=admin/usuarios/toggle" method="POST" onsubmit="return confirm('¿Está seguro de cambiar el estado operativo de este usuario? Si es un profesional o paciente con solicitudes activas, el sistema bloqueará la acción.');">
                <?= \Core\Csrf::tokenField() ?>
                <input type="hidden" name="id" value="<?= htmlspecialchars((string)$usuario['id']) ?>">
                <?php if ($usuario['activo']): ?>
                    <button type="submit" class="btn-action btn-danger">Desactivar Usuario</button>
                <?php else: ?>
                    <button type="submit" class="btn-action btn-success">Activar Usuario</button>
                <?php endif; ?>
            </form>

            <!-- Formulario Restablecer Contraseña -->
            <form action="?route=admin/usuarios/reset" method="POST" onsubmit="return confirm('¿Está seguro de restablecer la contraseña? Se generará una contraseña criptográficamente segura de forma automática. La contraseña actual se perderá para siempre.');">
                <?= \Core\Csrf::tokenField() ?>
                <input type="hidden" name="id" value="<?= htmlspecialchars((string)$usuario['id']) ?>">
                <button type="submit" class="btn-action btn-warning">Restablecer Contraseña</button>
            </form>
        </div>
    </div>

    <?php
    // I-2 (01 §7): estado de la CUENTA (máquina de estados de identidad)
    $estado_cuenta = $estado_cuenta ?? null;
    $sesiones_vivas = $sesiones_vivas ?? 0;
    $puede_bloquear = $puede_bloquear ?? false;
    $puede_desbloquear = $puede_desbloquear ?? false;
    $puede_revocar_sesiones = $puede_revocar_sesiones ?? false;
    $cuentaLabels = [
        'activo' => 'Activa', 'suspendido' => 'Suspendida', 'bloqueado' => 'Bloqueada',
        'eliminado' => 'Eliminada', 'pendiente' => 'Pendiente', 'verificacion_pendiente' => 'Verificación pendiente',
    ];
    ?>
    <?php if ($estado_cuenta): ?>
    <div class="drawer-card mt-2">
        <h3 class="drawer-card-title">Cuenta y sesiones</h3>
        <p class="drawer-help-text">
            Estado de la cuenta (identidad): <strong><?= \Core\View::e($cuentaLabels[$estado_cuenta] ?? $estado_cuenta) ?></strong>
            · Sesiones activas: <strong><?= (int)$sesiones_vivas ?></strong>.
            Bloquear expulsa al usuario de inmediato; el desbloqueo queda registrado.
        </p>
        <div class="action-buttons">
            <?php if ($estado_cuenta === 'activo' && $puede_bloquear): ?>
                <form action="?route=admin/usuarios/estado-cuenta" method="POST"
                      onsubmit="var m = prompt('Motivo del bloqueo de la cuenta:'); if (m === null || m.trim().length < 5) { alert('El motivo es obligatorio (mínimo 5 caracteres).'); return false; } this.querySelector('input[name=motivo]').value = m.trim(); return true;">
                    <?= \Core\Csrf::tokenField() ?>
                    <input type="hidden" name="usuario_id" value="<?= (int)$usuario['id'] ?>">
                    <input type="hidden" name="estado" value="bloqueado">
                    <input type="hidden" name="motivo" value="">
                    <button type="submit" class="btn-action btn-danger">Bloquear cuenta</button>
                </form>
            <?php elseif ($estado_cuenta === 'bloqueado' && $puede_desbloquear): ?>
                <form action="?route=admin/usuarios/estado-cuenta" method="POST"
                      onsubmit="var m = prompt('Motivo del desbloqueo:'); if (m === null || m.trim().length < 5) { alert('El motivo es obligatorio (mínimo 5 caracteres).'); return false; } this.querySelector('input[name=motivo]').value = m.trim(); return true;">
                    <?= \Core\Csrf::tokenField() ?>
                    <input type="hidden" name="usuario_id" value="<?= (int)$usuario['id'] ?>">
                    <input type="hidden" name="estado" value="activo">
                    <input type="hidden" name="motivo" value="">
                    <button type="submit" class="btn-action btn-success">Desbloquear cuenta</button>
                </form>
            <?php endif; ?>

            <?php if ($sesiones_vivas > 0 && $puede_revocar_sesiones): ?>
                <form action="?route=admin/usuarios/revocar-sesiones" method="POST"
                      onsubmit="return confirm('¿Cerrar TODAS las sesiones activas de este usuario? Tendrá que iniciar sesión de nuevo.');">
                    <?= \Core\Csrf::tokenField() ?>
                    <input type="hidden" name="usuario_id" value="<?= (int)$usuario['id'] ?>">
                    <button type="submit" class="btn-action btn-warning">Cerrar sus sesiones (<?= (int)$sesiones_vivas ?>)</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php
    // P-3 (02 §6): estado ADMINISTRATIVO del paciente — independiente de la cuenta
    $estado_paciente = $estado_paciente ?? null;
    $paciente_id = $paciente_id ?? null;
    $puede_suspender_paciente = $puede_suspender_paciente ?? false;
    $puede_eliminar_paciente = $puede_eliminar_paciente ?? false;
    ?>
    <?php if ($estado_paciente && $paciente_id): ?>
    <div class="detail-card mt-2">
        <h2 class="detail-card-title">Estado administrativo del paciente</h2>
        <p class="drawer-help-text">Independiente del estado de la cuenta: suspendido no crea solicitudes nuevas pero sigue viendo su historial. La eliminación es lógica (historia clínica y trazas intocables).</p>
        <p class="text-sm mb-3">
            Estado actual: <strong><?= \Core\View::e(\App\Services\PacienteEstadoService::ESTADOS[$estado_paciente['estado']] ?? $estado_paciente['estado']) ?></strong>
            <?php if ($estado_paciente['estado_motivo']): ?>
                — <?= \Core\View::e($estado_paciente['estado_motivo']) ?>
                <span class="text-xs" style="color: var(--color-text-muted, #64748b);">(<?= \Core\View::e($estado_paciente['cambiado_por'] ?? '') ?>, <?= \Core\View::e(substr((string)$estado_paciente['estado_cambiado_en'], 0, 16)) ?>)</span>
            <?php endif; ?>
        </p>
        <?php if ($estado_paciente['estado'] !== 'eliminado'): ?>
        <div class="action-buttons">
            <?php if ($estado_paciente['estado'] === 'activo' && $puede_suspender_paciente): ?>
            <form method="POST" action="<?= \Core\View::url('admin/pacientes/estado') ?>"
                  onsubmit="var m = prompt('Motivo de la suspensión administrativa:'); if (!m) return false; this.motivo.value = m; return true;">
                <?= \Core\Csrf::tokenField() ?>
                <input type="hidden" name="paciente_id" value="<?= (int)$paciente_id ?>">
                <input type="hidden" name="usuario_id" value="<?= (int)$usuario['id'] ?>">
                <input type="hidden" name="estado" value="suspendido">
                <input type="hidden" name="motivo" value="">
                <button type="submit" class="btn-action btn-warning">Suspender paciente</button>
            </form>
            <?php elseif ($estado_paciente['estado'] === 'suspendido' && $puede_suspender_paciente): ?>
            <form method="POST" action="<?= \Core\View::url('admin/pacientes/estado') ?>"
                  onsubmit="var m = prompt('Motivo de la reactivación:'); if (!m) return false; this.motivo.value = m; return true;">
                <?= \Core\Csrf::tokenField() ?>
                <input type="hidden" name="paciente_id" value="<?= (int)$paciente_id ?>">
                <input type="hidden" name="usuario_id" value="<?= (int)$usuario['id'] ?>">
                <input type="hidden" name="estado" value="activo">
                <input type="hidden" name="motivo" value="">
                <button type="submit" class="btn-action btn-success">Reactivar paciente</button>
            </form>
            <?php endif; ?>
            <?php if ($puede_eliminar_paciente): ?>
            <form method="POST" action="<?= \Core\View::url('admin/pacientes/estado') ?>"
                  onsubmit="var m = prompt('ELIMINACIÓN LÓGICA — motivo (la historia clínica queda intacta):'); if (!m) return false; this.motivo.value = m; return confirm('¿Confirmas la eliminación lógica de este paciente?');">
                <?= \Core\Csrf::tokenField() ?>
                <input type="hidden" name="paciente_id" value="<?= (int)$paciente_id ?>">
                <input type="hidden" name="usuario_id" value="<?= (int)$usuario['id'] ?>">
                <input type="hidden" name="estado" value="eliminado">
                <input type="hidden" name="motivo" value="">
                <button type="submit" class="btn-action btn-danger">Eliminación lógica</button>
            </form>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- P-5: export administrativo + observaciones internas -->
        <div class="action-buttons mt-3">
            <a href="?route=admin/pacientes/exportar&id=<?= (int)$paciente_id ?>" class="btn-action btn-warning">
                Exportar datos (auditado)
            </a>
        </div>
        <form method="POST" action="?route=admin/pacientes/observaciones" class="mt-3">
            <?= \Core\Csrf::tokenField() ?>
            <input type="hidden" name="paciente_id" value="<?= (int)$paciente_id ?>">
            <input type="hidden" name="usuario_id" value="<?= (int)$usuario['id'] ?>">
            <label class="drawer-help-text" for="obs-admin" style="display:block; margin-bottom:6px;">
                Observaciones administrativas (internas — jamás contenido clínico):
            </label>
            <textarea id="obs-admin" name="observaciones" rows="2" maxlength="2000"
                      style="width:100%; border:1px solid var(--color-border, #e2e8f0); border-radius:8px; padding:8px; font:inherit;"><?= \Core\View::e($estado_paciente['observaciones_administrativas'] ?? '') ?></textarea>
            <button type="submit" class="btn-action btn-success mt-2" style="margin-top:8px;">Guardar observaciones</button>
        </form>
    </div>
    <?php endif; ?>
</div>

<style>
/* Reutilizamos variables del layout principal y agregamos específicas */
.dashboard-header {
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid var(--color-border, #e2e8f0);
}
.dashboard-title { font-size: 1.8rem; color: var(--color-primary, #0F4C81); margin: 0; }
.dashboard-subtitle { color: var(--color-text-muted, #64748b); margin-top: 0.5rem; }

.alert {
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 2rem;
    font-size: 0.95rem;
}
.alert-success { background-color: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
.alert-error { background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

.user-drawer {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}
.drawer-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
}
.drawer-card {
    background: #fff;
    border: 1px solid var(--color-border, #e2e8f0);
    border-radius: 8px;
    padding: 1.5rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}
.drawer-card-title {
    margin-top: 0;
    margin-bottom: 1rem;
    font-size: 1.2rem;
    color: var(--color-text-dark, #334155);
    border-bottom: 1px solid #f1f5f9;
    padding-bottom: 0.5rem;
}
.info-list {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 0.8rem;
}
.info-list li {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px dashed #e2e8f0;
    padding-bottom: 0.5rem;
}
.info-list li:last-child {
    border-bottom: none;
}
.info-label {
    font-weight: 600;
    color: var(--color-text-muted, #64748b);
}
.info-value {
    color: var(--color-text-dark, #334155);
    font-weight: 500;
}

.role-badge { padding: 0.25rem 0.5rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; }
.role-paciente { background: #e0e7ff; color: #4338ca; }
.role-profesional { background: #dcfce7; color: #15803d; }
.role-coordinador { background: #fef9c3; color: #a16207; }
.role-admin { background: #fee2e2; color: #b91c1c; }
.role-superadministrador { background: #fce7f3; color: #9d174d; }
.role-auditor { background: #e2e8f0; color: #334155; }
.role-contabilidad { background: #cffafe; color: #0e7490; }

.status-badge { padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.8rem; font-weight: bold; }
.status-active { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
.status-inactive { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }

.drawer-help-text {
    font-size: 0.9rem;
    color: var(--color-text-muted, #64748b);
    margin-bottom: 1.5rem;
}
.action-buttons {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}
.btn-action {
    display: inline-block;
    padding: 0.6rem 1.2rem;
    color: #fff;
    text-decoration: none;
    border-radius: 4px;
    font-size: 0.9rem;
    font-weight: 600;
    cursor: pointer;
    border: none;
    transition: background 0.2s;
}
.btn-danger { background-color: #ef4444; }
.btn-danger:hover { background-color: #dc2626; }
.btn-success { background-color: #10b981; }
.btn-success:hover { background-color: #059669; }
.btn-warning { background-color: #f59e0b; color: #fff; }
.btn-warning:hover { background-color: #d97706; }
.mt-2 { margin-top: 1.5rem; }
</style>
