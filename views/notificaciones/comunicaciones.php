<?php
/**
 * Vista: Comunicaciones — envíos manuales y campañas (N-3)
 * ============================================================
 * 09 §1.2: mensaje a un usuario o a un segmento, con registro de
 * quién lo envió y a cuántos llegó. In-app siempre; email opcional
 * respetando las preferencias N-2 de cada destinatario.
 */
$segmentos = $segmentos ?? [];
$roles = $roles ?? [];
$historial = $historial ?? [];
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Comunicaciones</h1>
        <p class="text-muted mt-1">Envía un aviso a un usuario o a un segmento. Siempre llega dentro de la plataforma; el correo es opcional y respeta las preferencias de cada quien.</p>
    </div>

    <!-- Nuevo envío -->
    <div class="card p-4 mb-6">
        <h3 class="font-bold mb-3 d-flex" style="align-items:center; gap:.5rem;">
            <span class="icon-chip icon-chip--primary"><?= \Core\View::component('icon', ['name' => 'send-money', 'size' => 16]) ?></span>
            Nuevo aviso
        </h3>
        <form method="POST" action="<?= \Core\View::url('comunicaciones/enviar') ?>" id="form-campania"
              onsubmit="return confirm('Se enviará el aviso al segmento seleccionado. ¿Confirmas?');">
            <?= \Core\View::csrf() ?>
            <div class="d-grid gap-4" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                <div class="form-group">
                    <label class="form-label form-label--required">Segmento</label>
                    <select class="form-select" name="segmento" id="campo-segmento" required>
                        <?php foreach ($segmentos as $clave => $label): ?>
                            <option value="<?= \Core\View::eAttr($clave) ?>"><?= \Core\View::e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" id="grupo-usuario">
                    <label class="form-label">Usuario (ID o email)</label>
                    <input class="form-input" type="text" name="segmento_valor" id="campo-valor-usuario" placeholder="paciente@vitahome.com">
                </div>
                <div class="form-group" id="grupo-rol" style="display:none;">
                    <label class="form-label">Rol</label>
                    <select class="form-select" id="campo-valor-rol" disabled>
                        <?php foreach ($roles as $rol): ?>
                            <option value="<?= (int)$rol['id'] ?>"><?= \Core\View::e(ucfirst($rol['nombre'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Prioridad</label>
                    <select class="form-select" name="prioridad">
                        <option value="normal">Normal</option>
                        <option value="alta">Alta</option>
                    </select>
                </div>
            </div>

            <p class="text-sm mb-3" id="preview-segmento" aria-live="polite">
                <?= \Core\View::component('icon', ['name' => 'users', 'size' => 14, 'class' => 'icon--muted']) ?>
                <span class="text-muted">Selecciona el segmento para estimar los destinatarios.</span>
            </p>

            <div class="form-group">
                <label class="form-label form-label--required">Título</label>
                <input class="form-input" type="text" name="titulo" maxlength="150" required placeholder="Ej.: Mantenimiento programado este sábado">
            </div>
            <div class="form-group">
                <label class="form-label form-label--required">Mensaje</label>
                <textarea class="form-textarea" name="mensaje" rows="3" maxlength="500" required
                          placeholder="Texto del aviso (máximo 500 caracteres)."></textarea>
            </div>
            <div class="d-grid gap-4" style="grid-template-columns: 2fr 1fr; align-items:end;">
                <div class="form-group mb-0">
                    <label class="form-label">Enlace interno (opcional)</label>
                    <input class="form-input" type="text" name="url" maxlength="255" placeholder="paciente/solicitudes">
                </div>
                <label class="d-flex text-sm" style="align-items:center; gap:.5rem; cursor:pointer;">
                    <input type="checkbox" name="con_email" value="1" style="width:16px; height:16px; accent-color: var(--color-primary);">
                    También por correo
                </label>
            </div>
            <button type="submit" class="btn btn--primary mt-4">
                <?= \Core\View::component('icon', ['name' => 'send-money', 'size' => 15]) ?> Enviar aviso
            </button>
        </form>
    </div>

    <!-- Historial -->
    <h3 class="font-bold mb-3">Historial</h3>
    <?php if (empty($historial)): ?>
        <div class="empty-state py-6">
            <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'mail', 'size' => 30]) ?></span></div>
            <h3 class="empty-state__title">Sin envíos todavía</h3>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="users-table" style="width:100%;">
                <thead>
                    <tr><th>Código</th><th>Título</th><th>Segmento</th><th>Llegó a</th><th>Emails</th><th>Envió</th><th>Fecha</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($historial as $c): ?>
                    <tr>
                        <td class="font-medium"><?= \Core\View::e($c['codigo']) ?></td>
                        <td class="text-sm" style="max-width:240px;"><?= \Core\View::e($c['titulo']) ?></td>
                        <td class="text-sm">
                            <?= \Core\View::e($segmentos[$c['segmento']] ?? $c['segmento']) ?>
                            <?= $c['segmento_valor'] !== null ? '(' . \Core\View::e($c['segmento_valor']) . ')' : '' ?>
                        </td>
                        <td class="text-sm"><?= (int)$c['total_destinatarios'] ?></td>
                        <td class="text-sm"><?= (int)$c['con_email'] === 1 ? (int)$c['total_emails'] : '—' ?></td>
                        <td class="text-sm"><?= \Core\View::e($c['enviado_por_nombre']) ?></td>
                        <td class="text-sm"><?= \Core\View::e(substr((string)$c['fecha_envio'], 0, 16)) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
(function () {
    var segmento = document.getElementById('campo-segmento');
    var grupoUsuario = document.getElementById('grupo-usuario');
    var grupoRol = document.getElementById('grupo-rol');
    var valorUsuario = document.getElementById('campo-valor-usuario');
    var valorRol = document.getElementById('campo-valor-rol');
    var preview = document.getElementById('preview-segmento');
    var previewUrl = '<?= \Core\View::url('comunicaciones/previsualizar') ?>';

    function actualizarCampos() {
        var s = segmento.value;
        grupoUsuario.style.display = s === 'usuario' ? '' : 'none';
        grupoRol.style.display = s === 'rol' ? '' : 'none';
        // Un solo name=segmento_valor activo a la vez
        valorUsuario.disabled = s !== 'usuario';
        valorRol.disabled = s !== 'rol';
        valorUsuario.name = s === 'usuario' ? 'segmento_valor' : '';
        valorRol.name = s === 'rol' ? 'segmento_valor' : '';
        previsualizar();
    }

    var timer = null;
    function previsualizar() {
        clearTimeout(timer);
        timer = setTimeout(function () {
            var s = segmento.value;
            var valor = s === 'usuario' ? valorUsuario.value : (s === 'rol' ? valorRol.value : '');
            if ((s === 'usuario' && !valor)) {
                preview.querySelector('span').textContent = 'Indica el usuario para estimar.';
                return;
            }
            fetch(previewUrl + '&segmento=' + encodeURIComponent(s) + '&valor=' + encodeURIComponent(valor))
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    var texto = 'Llegará a ' + d.total + ' destinatario(s)';
                    if (d.muestra && d.muestra.length) { texto += ': ' + d.muestra.join(', ') + (d.total > d.muestra.length ? '…' : ''); }
                    preview.querySelector('span').textContent = texto + '.';
                })
                .catch(function () { preview.querySelector('span').textContent = 'No fue posible estimar el segmento.'; });
        }, 350);
    }

    segmento.addEventListener('change', actualizarCampos);
    valorUsuario.addEventListener('input', previsualizar);
    valorRol.addEventListener('change', previsualizar);
    actualizarCampos();
})();
</script>
