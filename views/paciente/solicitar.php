<?php
/**
 * VitaHome MVP 1.0 — Vista: Solicitar Servicio (Paciente)
 * ============================================================
 * Archivo:     views/paciente/solicitar.php
 * Layout:      main.php
 * Descripción: Formulario para crear una nueva solicitud de
 *              atención domiciliaria o videoconsulta.
 *
 * Variables recibidas del Controller:
 *   $_csrf      → Campo hidden CSRF
 *   $errors     → Errores de validación
 *   $old        → Datos previos del formulario
 *   $title      → Título de la vista
 *
 * @package Views\Paciente
 * @version 1.0.0
 * @author  Frontend PWA VitaHome
 */

$_csrf   = $_csrf ?? '';
$errors  = $errors ?? [];
$old     = $old ?? [];

$especialidades = $especialidades ?? [];
$modalidades    = $modalidades ?? [];
$direcciones    = $direcciones ?? [];
$beneficiarios  = $beneficiarios ?? [];
?>

<div class="panel">
    <div class="panel__header">
        <h1 class="text-2xl font-bold text-primary"><?= \Core\View::e($title ?? 'Solicitar Servicio') ?></h1>
        <p class="text-muted mt-2">Complete el formulario para programar una nueva atención.</p>
    </div>

    <!-- Error general / Resumen de errores -->
    <?php if (!empty($errors) && empty($errors['general'])): ?>
        <div class="mb-6">
            <?= \Core\View::component('alert', [
                'type'    => 'error',
                'message' => 'Por favor, revise los errores en el formulario y vuelva a intentarlo.',
                'title'   => 'Errores de validación'
            ]) ?>
        </div>
    <?php endif; ?>

<?php \Core\View::addScript('js/patient.js'); ?>
    <form data-ajax="true" data-redirect="<?= \Core\View::url('paciente/dashboard') ?>"
        class="form"
        id="form-solicitar"
        method="POST"
        action="<?= \Core\View::url('paciente/solicitudes/crear') ?>"
        novalidate
    >
        <?= $_csrf ?>

        <!-- ==========================================
             SECCIÓN 1: Detalles del Servicio
             ========================================== -->
        <div class="form__section">
            <h2 class="form__section-title">Detalles del Servicio</h2>

            <div class="form__row form__row--2">
                <!-- Especialidad -->
                <div class="form-group<?= !empty($errors['especialidad_id']) ? ' form-group--error' : '' ?>">
                    <label class="form-label form-label--required" for="especialidad_id">
                        Especialidad
                    </label>
                    <select
                        class="form-select"
                        id="especialidad_id"
                        name="especialidad_id"
                        required
                        aria-describedby="<?= !empty($errors['especialidad_id']) ? 'especialidad_id-error' : '' ?>"
                    >
                        <option value="">Seleccione una especialidad</option>
                        <?php foreach ($especialidades as $esp): ?>
                            <option
                                value="<?= $esp['id'] ?>"
                                <?= ($old['especialidad_id'] ?? '') == $esp['id'] ? 'selected' : '' ?>
                            >
                                <?= \Core\View::e($esp['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($errors['especialidad_id'])): ?>
                        <span class="form-error" id="especialidad_id-error" role="alert">
                            <?= \Core\View::e($errors['especialidad_id']) ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form__row form__row--2">
                <!-- Modalidad -->
                <div class="form-group<?= !empty($errors['modalidad_id']) ? ' form-group--error' : '' ?>">
                    <label class="form-label form-label--required" for="modalidad_id">
                        Modalidad
                    </label>
                    <select
                        class="form-select"
                        id="modalidad_id"
                        name="modalidad_id"
                        required
                        aria-describedby="<?= !empty($errors['modalidad_id']) ? 'modalidad_id-error' : '' ?>"
                        onchange="toggleDireccionVisibility(this.value)"
                    >
                        <option value="">Seleccione una modalidad</option>
                        <?php foreach ($modalidades as $mod): ?>
                            <option
                                value="<?= $mod['id'] ?>"
                                <?= ($old['modalidad_id'] ?? '') == $mod['id'] ? 'selected' : '' ?>
                            >
                                <?= \Core\View::e($mod['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($errors['modalidad_id'])): ?>
                        <span class="form-error" id="modalidad_id-error" role="alert">
                            <?= \Core\View::e($errors['modalidad_id']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Dirección (Condicional: Domiciliaria id=1) -->
                <div id="direccion-container" class="form-group<?= !empty($errors['direccion_id']) ? ' form-group--error' : '' ?>" style="<?= ($old['modalidad_id'] ?? '') == 1 ? '' : 'display: none;' ?>">
                    <label class="form-label form-label--required" for="direccion_id">
                        Dirección de Atención
                    </label>
                    <select
                        class="form-select"
                        id="direccion_id"
                        name="direccion_id"
                        aria-describedby="<?= !empty($errors['direccion_id']) ? 'direccion_id-error' : '' ?>"
                    >
                        <option value="">Seleccione una dirección registrada</option>
                        <?php foreach ($direcciones as $dir): ?>
                            <option
                                value="<?= $dir['id'] ?>"
                                <?= ($old['direccion_id'] ?? '') == $dir['id'] ? 'selected' : '' ?>
                            >
                                <?= \Core\View::e($dir['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($errors['direccion_id'])): ?>
                        <span class="form-error" id="direccion_id-error" role="alert">
                            <?= \Core\View::e($errors['direccion_id']) ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Beneficiario (Opcional) -->
            <div class="form-group<?= !empty($errors['beneficiario_id']) ? ' form-group--error' : '' ?>">
                <label class="form-label" for="beneficiario_id">
                    ¿Para quién es la atención?
                </label>
                <select
                    class="form-select"
                    id="beneficiario_id"
                    name="beneficiario_id"
                    aria-describedby="<?= !empty($errors['beneficiario_id']) ? 'beneficiario_id-error' : '' ?>"
                >
                    <option value="">Para mí (Titular de la cuenta)</option>
                    <?php foreach ($beneficiarios as $ben): ?>
                        <option
                            value="<?= $ben['id'] ?>"
                            <?= ($old['beneficiario_id'] ?? '') == $ben['id'] ? 'selected' : '' ?>
                        >
                            <?= \Core\View::e($ben['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['beneficiario_id'])): ?>
                    <span class="form-error" id="beneficiario_id-error" role="alert">
                        <?= \Core\View::e($errors['beneficiario_id']) ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <!-- ==========================================
             SECCIÓN 2: Programación (slots reales)
             ========================================== -->
        <div class="form__section">
            <h2 class="form__section-title">Programación</h2>
            <p class="text-sm text-muted mb-4">
                Elige la fecha y te mostraremos únicamente los horarios con profesionales disponibles.
            </p>

            <div class="form__row form__row--2">
                <!-- Fecha -->
                <div class="form-group<?= !empty($errors['fecha_solicitud']) ? ' form-group--error' : '' ?>">
                    <label class="form-label form-label--required" for="fecha_solicitud">
                        Fecha
                    </label>
                    <input
                        type="date"
                        class="form-input"
                        id="fecha_solicitud"
                        name="fecha_solicitud"
                        value="<?= \Core\View::eAttr($old['fecha_solicitud'] ?? '') ?>"
                        min="<?= date('Y-m-d') ?>"
                        required
                        aria-describedby="<?= !empty($errors['fecha_solicitud']) ? 'fecha_solicitud-error' : '' ?>"
                    >
                    <?php if (!empty($errors['fecha_solicitud'])): ?>
                        <span class="form-error" id="fecha_solicitud-error" role="alert">
                            <?= \Core\View::e($errors['fecha_solicitud']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Precio del servicio (se llena vía API) -->
                <div class="form-group">
                    <label class="form-label">Valor del servicio</label>
                    <div id="precio-servicio" class="form-input d-flex items-center font-bold text-primary" style="background: var(--color-primary-light); border-color: var(--color-primary-light);" aria-live="polite">
                        Selecciona especialidad y modalidad
                    </div>
                </div>
            </div>

            <!-- Selector de horarios disponibles -->
            <div class="form-group<?= (!empty($errors['hora_inicio']) || !empty($errors['hora_fin'])) ? ' form-group--error' : '' ?>">
                <label class="form-label form-label--required">Horarios disponibles</label>

                <div id="slots-container" aria-live="polite">
                    <p class="text-sm text-muted m-0" id="slots-placeholder">
                        Selecciona especialidad, modalidad y fecha para ver los horarios.
                    </p>
                </div>

                <input type="hidden" name="hora_inicio" id="hora_inicio" value="<?= \Core\View::eAttr($old['hora_inicio'] ?? '') ?>" required>
                <input type="hidden" name="hora_fin" id="hora_fin" value="<?= \Core\View::eAttr($old['hora_fin'] ?? '') ?>">

                <?php if (!empty($errors['hora_inicio'])): ?>
                    <span class="form-error" role="alert"><?= \Core\View::e($errors['hora_inicio']) ?></span>
                <?php endif; ?>
            </div>
        </div>

        <!-- ==========================================
             SECCIÓN 3: Información Adicional
             ========================================== -->
        <div class="form__section">
            <h2 class="form__section-title">Información Adicional</h2>

            <!-- Motivo de consulta -->
            <div class="form-group<?= !empty($errors['motivo_consulta']) ? ' form-group--error' : '' ?>">
                <label class="form-label" for="motivo_consulta">
                    Motivo de Consulta
                    <span class="text-muted text-xs font-normal">(opcional)</span>
                </label>
                <textarea
                    class="form-textarea"
                    id="motivo_consulta"
                    name="motivo_consulta"
                    rows="3"
                    placeholder="Describa brevemente los síntomas o motivo principal de la solicitud"
                    aria-describedby="<?= !empty($errors['motivo_consulta']) ? 'motivo_consulta-error' : '' ?>"
                ><?= \Core\View::e($old['motivo_consulta'] ?? '') ?></textarea>
                <?php if (!empty($errors['motivo_consulta'])): ?>
                    <span class="form-error" id="motivo_consulta-error" role="alert">
                        <?= \Core\View::e($errors['motivo_consulta']) ?>
                    </span>
                <?php endif; ?>
            </div>
            
            <!-- Notas paciente -->
            <div class="form-group<?= !empty($errors['notas_paciente']) ? ' form-group--error' : '' ?>">
                <label class="form-label" for="notas_paciente">
                    Notas adicionales para el profesional
                    <span class="text-muted text-xs font-normal">(opcional)</span>
                </label>
                <textarea
                    class="form-textarea"
                    id="notas_paciente"
                    name="notas_paciente"
                    rows="2"
                    placeholder="Instrucciones para llegar, piso, recomendaciones..."
                    aria-describedby="<?= !empty($errors['notas_paciente']) ? 'notas_paciente-error' : '' ?>"
                ><?= \Core\View::e($old['notas_paciente'] ?? '') ?></textarea>
                <?php if (!empty($errors['notas_paciente'])): ?>
                    <span class="form-error" id="notas_paciente-error" role="alert">
                        <?= \Core\View::e($errors['notas_paciente']) ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <!-- ==========================================
             BOTONES DE ACCIÓN
             ========================================== -->
        <div class="form-actions">
            <a href="<?= \Core\View::url('paciente/dashboard') ?>" class="btn btn--outline-primary">
                Cancelar
            </a>
            <button type="submit" class="btn btn--primary" id="btn-submit-solicitud">
                Confirmar Solicitud
            </button>
        </div>
    </form>
</div>

<!-- Modal de Triage (Red Flags) -->
<div id="triage-modal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div class="modal-content" style="background: white; padding: 2rem; border-radius: 8px; max-width: 500px; width: 90%;">
        <h2 class="text-xl font-bold text-error mb-4">Atención Médica Inmediata</h2>
        <p class="mb-4">Por su seguridad, responda las siguientes preguntas. ¿Presenta alguno de estos síntomas en este momento?</p>
        
        <div class="form-group mb-2">
            <label class="flex items-center">
                <input type="checkbox" class="triage-checkbox" value="pecho"> 
                <span class="ml-2">Dolor opresivo en el pecho</span>
            </label>
        </div>
        <div class="form-group mb-2">
            <label class="flex items-center">
                <input type="checkbox" class="triage-checkbox" value="respirar"> 
                <span class="ml-2">Dificultad severa para respirar</span>
            </label>
        </div>
        <div class="form-group mb-4">
            <label class="flex items-center">
                <input type="checkbox" class="triage-checkbox" value="conciencia"> 
                <span class="ml-2">Pérdida de conciencia o parálisis repentina</span>
            </label>
        </div>
        
        <div id="triage-alert" class="alert alert--error mb-4" style="display: none;">
            <strong>ALERTA DE EMERGENCIA:</strong> Estos síntomas requieren atención hospitalaria inmediata. Por favor, <strong>LLAME AL 123</strong> de inmediato o diríjase a urgencias. VitaHome no atiende urgencias vitales a domicilio.
        </div>
        
        <div class="flex justify-end mt-4">
            <button type="button" class="btn btn--outline-primary mr-2" onclick="closeTriageModal()">Cancelar</button>
            <button type="button" class="btn btn--primary" id="btn-triage-continue">Continuar</button>
        </div>
    </div>
</div>

<!-- Scripts de Interfaz (Validación visual de Modalidad) -->
<script>
    function toggleDireccionVisibility(modalidadId) {
        var direccionContainer = document.getElementById('direccion-container');
        var direccionInput = document.getElementById('direccion_id');
        
        // 1 = Atención Domiciliaria (Requiere dirección)
        if (modalidadId == '1') {
            direccionContainer.style.display = 'block';
            direccionInput.setAttribute('required', 'required');
        } else {
            direccionContainer.style.display = 'none';
            direccionInput.removeAttribute('required');
        }
    }

    var triageModal = document.getElementById('triage-modal');
    var isTriagePassed = false;

    function openTriageModal() {
        triageModal.style.display = 'flex';
        document.getElementById('triage-alert').style.display = 'none';
        document.querySelectorAll('.triage-checkbox').forEach(cb => cb.checked = false);
    }

    function closeTriageModal() {
        triageModal.style.display = 'none';
        var btn = document.getElementById('btn-submit-solicitud');
        btn.classList.remove('btn--loading');
        btn.disabled = false;
    }

    document.getElementById('btn-triage-continue').addEventListener('click', function() {
        var checkboxes = document.querySelectorAll('.triage-checkbox');
        var hasRedFlag = Array.from(checkboxes).some(cb => cb.checked);
        
        if (hasRedFlag) {
            document.getElementById('triage-alert').style.display = 'block';
            isTriagePassed = false;
        } else {
            isTriagePassed = true;
            closeTriageModal();
            document.getElementById('form-solicitar').submit();
        }
    });

    // ==========================================
    // Selector de slots reales de disponibilidad
    // ==========================================
    var slotsUrl = '<?= \Core\View::url('api/paciente/slots') ?>';

    function formatearPrecio(valor) {
        return '$' + Number(valor).toLocaleString('es-CO', { maximumFractionDigits: 0 });
    }

    function limpiarSeleccionHoras() {
        document.getElementById('hora_inicio').value = '';
        document.getElementById('hora_fin').value = '';
    }

    function cargarSlots() {
        var esp = document.getElementById('especialidad_id').value;
        var mod = document.getElementById('modalidad_id').value;
        var fecha = document.getElementById('fecha_solicitud').value;
        var cont = document.getElementById('slots-container');
        var precio = document.getElementById('precio-servicio');

        limpiarSeleccionHoras();

        if (!esp || !mod || !fecha) {
            cont.innerHTML = '<p class="text-sm text-muted m-0">Selecciona especialidad, modalidad y fecha para ver los horarios.</p>';
            return;
        }

        cont.innerHTML = '<p class="text-sm text-muted m-0">Buscando horarios disponibles…</p>';

        fetch(slotsUrl + '&especialidad_id=' + encodeURIComponent(esp) + '&modalidad_id=' + encodeURIComponent(mod) + '&fecha=' + encodeURIComponent(fecha))
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!data.success) {
                    cont.innerHTML = '<p class="text-sm text-error m-0">No fue posible consultar la disponibilidad. Intenta de nuevo.</p>';
                    return;
                }

                if (data.tarifa !== null && data.tarifa !== undefined) {
                    precio.textContent = formatearPrecio(data.tarifa);
                } else {
                    precio.textContent = 'No disponible para esta combinación';
                }

                if (!data.slots || data.slots.length === 0) {
                    cont.innerHTML = '<p class="text-sm m-0" style="color: var(--color-warning-dark);">😕 No hay profesionales disponibles ese día. Prueba con otra fecha.</p>';
                    return;
                }

                var html = '<div class="d-flex flex-wrap gap-2">';
                data.slots.forEach(function (s) {
                    html += '<button type="button" class="btn btn--outline-primary btn--sm js-slot" data-inicio="' + s.hora_inicio + '" data-fin="' + s.hora_fin + '">'
                          + s.hora_inicio + ' – ' + s.hora_fin
                          + '</button>';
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
                        document.getElementById('hora_fin').value = btn.getAttribute('data-fin');
                    });
                });
            })
            .catch(function () {
                cont.innerHTML = '<p class="text-sm text-error m-0">Error de conexión al consultar horarios.</p>';
            });
    }

    // Inicializar al cargar en caso de que haya old data
    document.addEventListener('DOMContentLoaded', function() {
        ['especialidad_id', 'modalidad_id', 'fecha_solicitud'].forEach(function (id) {
            document.getElementById(id).addEventListener('change', cargarSlots);
        });
        if (document.getElementById('especialidad_id').value && document.getElementById('modalidad_id').value && document.getElementById('fecha_solicitud').value) {
            cargarSlots();
        }

        var modalidadSelect = document.getElementById('modalidad_id');
        if (modalidadSelect.value) {
            toggleDireccionVisibility(modalidadSelect.value);
        }
        
        // Prevenir doble envío y agregar loader + Triage
        var form = document.getElementById('form-solicitar');
        if (form) {
            form.addEventListener('submit', function(e) {
                // Los inputs hidden no participan en checkValidity: validar slot a mano
                if (!document.getElementById('hora_inicio').value) {
                    e.preventDefault();
                    var cont = document.getElementById('slots-container');
                    cont.insertAdjacentHTML('afterend', '');
                    if (typeof Toast !== 'undefined' && Toast.show) {
                        Toast.show('Selecciona un horario disponible antes de confirmar.', 'error');
                    } else {
                        alert('Selecciona un horario disponible antes de confirmar.');
                    }
                    cont.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }
                if (!isTriagePassed && form.checkValidity()) {
                    e.preventDefault();
                    var btn = document.getElementById('btn-submit-solicitud');
                    btn.classList.add('btn--loading');
                    btn.disabled = true;
                    openTriageModal();
                } else if (form.checkValidity()) {
                    var btn = document.getElementById('btn-submit-solicitud');
                    btn.classList.add('btn--loading');
                    setTimeout(function() { btn.disabled = true; }, 50);
                }
            });
        }
    });
</script>

<?php \Core\View::addScript('js/patient.js'); ?>
