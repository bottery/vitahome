<?php
/**
 * Vista: Reprogramar Solicitud (Paciente)
 * ============================================================
 * Appointment Platform — Ola 1. Permite mover la fecha/hora de
 * una solicitud aún sin profesional asignado, eligiendo entre
 * los slots reales de disponibilidad (misma API del formulario
 * de solicitar).
 */
$solicitud = $solicitud ?? [];
$esAsignada = !empty($es_solicitud_asignada); // O-4: con profesional asignado se SOLICITA
?>

<div class="panel max-w-2xl mx-auto">
    <div class="panel__header">
        <h1 class="text-2xl font-bold text-primary">Reprogramar Solicitud</h1>
        <p class="text-muted mt-2">
            <?= \Core\View::e($solicitud['codigo'] ?? '') ?> —
            <?= \Core\View::e($solicitud['especialidad'] ?? '') ?> ·
            <?= \Core\View::e(ucfirst($solicitud['modalidad'] ?? '')) ?>
        </p>
    </div>

    <div class="p-5">
        <div class="mb-4 p-3 rounded-lg" style="background: var(--gray-50); border: 1px solid var(--border-color);">
            <span class="text-sm text-secondary">Horario actual:</span>
            <span class="font-bold">
                <?= \Core\View::e($solicitud['fecha_solicitud'] ?? '') ?>
                a las <?= \Core\View::e(substr($solicitud['hora_inicio'] ?? '', 0, 5)) ?>
            </span>
        </div>

        <?php if ($esAsignada): ?>
            <div class="alert alert--info mb-4 text-sm">
                <?= \Core\View::component('icon', ['name' => 'info', 'size' => 15, 'class' => 'icon--info']) ?>
                Tu cita ya tiene profesional asignado. Si tu profesional está disponible en el nuevo
                horario, el cambio será inmediato; si no, la coordinación revisará tu solicitud.
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= \Core\View::url('paciente/solicitudes/reprogramar') ?>" id="form-reprogramar">
            <?= \Core\Csrf::tokenField() ?>
            <input type="hidden" name="solicitud_id" value="<?= (int)($solicitud['id'] ?? 0) ?>">
            <input type="hidden" name="hora_inicio" id="hora_inicio" value="">
            <?php if ($esAsignada): ?>
                <input type="hidden" name="asignada" value="1">
            <?php endif; ?>

            <div class="form-group mb-4">
                <label class="form-label form-label--required" for="fecha_solicitud">Nueva fecha</label>
                <input type="date" class="form-input" id="fecha_solicitud" name="fecha_solicitud"
                       min="<?= date('Y-m-d') ?>" required>
            </div>

            <div class="form-group mb-6">
                <label class="form-label form-label--required">Horarios disponibles</label>
                <div id="slots-container" aria-live="polite">
                    <p class="text-sm text-muted m-0">Selecciona una fecha para ver los horarios.</p>
                </div>
            </div>

            <?php if ($esAsignada): ?>
            <div class="form-group mb-6">
                <label class="form-label form-label--required" for="motivo">Motivo del cambio</label>
                <input type="text" class="form-input" id="motivo" name="motivo" maxlength="255" required
                       placeholder="Cuéntanos brevemente por qué necesitas mover la cita">
            </div>
            <?php endif; ?>

            <div class="form-actions flex gap-4">
                <a href="<?= \Core\View::url('paciente/solicitudes/detalle?id=' . (int)($solicitud['id'] ?? 0)) ?>" class="btn btn--outline-primary w-1/3 text-center">
                    Volver
                </a>
                <button type="submit" class="btn btn--primary w-2/3">Confirmar nueva fecha</button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        var slotsUrl = '<?= \Core\View::url('api/paciente/slots') ?>';
        var especialidadId = <?= (int)($solicitud['especialidad_id'] ?? 0) ?>;
        var modalidadId = <?= (int)($solicitud['modalidad_id'] ?? 0) ?>;

        function cargarSlots() {
            var fecha = document.getElementById('fecha_solicitud').value;
            var cont = document.getElementById('slots-container');
            document.getElementById('hora_inicio').value = '';

            if (!fecha) {
                cont.innerHTML = '<p class="text-sm text-muted m-0">Selecciona una fecha para ver los horarios.</p>';
                return;
            }

            cont.innerHTML = '<p class="text-sm text-muted m-0">Buscando horarios disponibles…</p>';

            fetch(slotsUrl + '&especialidad_id=' + especialidadId + '&modalidad_id=' + modalidadId + '&fecha=' + encodeURIComponent(fecha))
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (!data.success || !data.slots || data.slots.length === 0) {
                        cont.innerHTML = '<p class="text-sm m-0" style="color: var(--color-warning-dark);">No hay profesionales disponibles ese día. Prueba con otra fecha.</p>';
                        return;
                    }
                    var html = '<div class="d-flex flex-wrap gap-2">';
                    data.slots.forEach(function (s) {
                        html += '<button type="button" class="btn btn--outline-primary btn--sm js-slot" data-inicio="' + s.hora_inicio + '">'
                              + s.hora_inicio + ' – ' + s.hora_fin + '</button>';
                    });
                    html += '</div>';
                    cont.innerHTML = html;

                    cont.querySelectorAll('.js-slot').forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            cont.querySelectorAll('.js-slot').forEach(function (b) {
                                b.classList.remove('btn--primary');
                                b.classList.add('btn--outline-primary');
                            });
                            btn.classList.remove('btn--outline-primary');
                            btn.classList.add('btn--primary');
                            document.getElementById('hora_inicio').value = btn.getAttribute('data-inicio');
                        });
                    });
                })
                .catch(function () {
                    cont.innerHTML = '<p class="text-sm text-error m-0">Error de conexión al consultar horarios.</p>';
                });
        }

        document.getElementById('fecha_solicitud').addEventListener('change', cargarSlots);

        document.getElementById('form-reprogramar').addEventListener('submit', function (e) {
            if (!document.getElementById('hora_inicio').value) {
                e.preventDefault();
                alert('Selecciona un horario disponible antes de confirmar.');
            }
        });
    })();
</script>
