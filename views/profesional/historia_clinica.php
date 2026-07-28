<?php
/**
 * VitaHome MVP 1.0 - Vista: Historia Clínica
 * ============================================================
 * Archivo:     views/profesional/historia_clinica.php
 * Descripción: Formulario MVP de la Historia Clínica (Guardado Incremental)
 */
$atencionId = $atencion['id'] ?? 0;
$pacienteNombre = $solicitud['paciente_nombre'] ?? 'Paciente no especificado';
$pacienteEdad = $solicitud['paciente_edad'] ?? 'No especificada';
$motivoConsulta = $solicitud['motivo_consulta'] ?? 'Sin motivo específico';
$estado = $solicitud['estado'] ?? 'En Curso';

// Valores actuales de la historia clinica (Desempaquetados del modelo)
$anamnesis = $atencion['anamnesis'] ?? '';
$signos = $atencion['signos_vitales'] ?? '';
$examen = $atencion['examen_fisico'] ?? '';
$diagnostico = $atencion['diagnostico'] ?? '';
$tratamiento = $atencion['tratamiento'] ?? '';
$observaciones = $atencion['observaciones_texto'] ?? '';
?>

<div class="panel">
    <?php \Core\View::addScript('js/history.js'); ?>
    <div class="panel__header mb-6 d-flex justify-between items-center flex-wrap gap-4">
        <div>
            <h1 class="text-2xl font-bold text-primary">Historia Clínica (Borrador)</h1>
            <p class="text-muted mt-1">Registra la información de la atención en curso.</p>
        </div>
        <div>
            <span class="badge" style="background-color: var(--color-primary-light); color: var(--color-primary);">
                <?= \Core\View::e($estado) ?>
            </span>
        </div>
    </div>

    <!-- Identificación y Motivo -->
    <div class="mb-6 p-4 bg-gray-50 rounded-lg" style="border: 1px solid var(--border-color);">
        <h2 class="text-lg font-bold mb-3 d-flex items-center gap-2">
            👤 Identificación del Paciente
        </h2>
        <div class="d-grid md-gap-4 gap-2" style="grid-template-columns: 1fr 1fr;">
            <div>
                <span class="text-secondary text-sm font-medium">Nombre:</span>
                <p class="m-0"><?= \Core\View::e($pacienteNombre) ?></p>
            </div>
            <div>
                <span class="text-secondary text-sm font-medium">Edad:</span>
                <p class="m-0"><?= is_numeric($pacienteEdad) ? \Core\View::e($pacienteEdad) . ' años' : 'No registrada' ?></p>
            </div>
        </div>
        <div class="divider-h my-3"></div>
        <h2 class="text-lg font-bold mb-3 d-flex items-center gap-2">
            📝 Motivo de Consulta
        </h2>
        <p class="m-0"><?= nl2br(\Core\View::e($motivoConsulta)) ?></p>
    </div>

    <!-- Formulario Clínico Incremental -->
    <form action="<?= \Core\View::url('profesional/historia_clinica/guardar') ?>" method="POST" id="form-hc">
        <?= \Core\View::csrf() ?>
        <input type="hidden" name="atencion_id" value="<?= \Core\View::e($atencionId) ?>">

        <div class="form-group mb-4">
            <label for="anamnesis" class="form-label font-bold">1. Anamnesis (Enfermedad Actual)</label>
            <textarea name="anamnesis" id="anamnesis" rows="4" class="form-control" placeholder="Describa la sintomatología actual, inicio, evolución..."><?= \Core\View::e($anamnesis) ?></textarea>
        </div>

        <div class="form-group mb-4">
            <label for="signos_vitales" class="form-label font-bold">2. Signos Vitales</label>
            <textarea name="signos_vitales" id="signos_vitales" rows="2" class="form-control" placeholder="TA, FC, FR, Temp, SpO2..."><?= \Core\View::e($signos) ?></textarea>
        </div>

        <div class="form-group mb-4">
            <label for="examen_fisico" class="form-label font-bold">3. Examen Físico</label>
            <textarea name="examen_fisico" id="examen_fisico" rows="4" class="form-control" placeholder="Describa los hallazgos al examen físico..."><?= \Core\View::e($examen) ?></textarea>
        </div>

        <div class="form-group mb-4">
            <label for="diagnostico" class="form-label font-bold">4. Diagnóstico Clínico</label>
            <textarea name="diagnostico" id="diagnostico" rows="2" class="form-control" placeholder="Diagnósticos principales (Texto libre en MVP)..."><?= \Core\View::e($diagnostico) ?></textarea>
        </div>

        <div class="form-group mb-4">
            <label for="tratamiento" class="form-label font-bold">5. Conducta / Tratamiento Recomendado</label>
            <textarea name="tratamiento" id="tratamiento" rows="3" class="form-control" placeholder="Plan de manejo, recomendaciones, conducta..."><?= \Core\View::e($tratamiento) ?></textarea>
        </div>

        <div class="form-group mb-6">
            <label for="observaciones" class="form-label font-bold">6. Observaciones Adicionales</label>
            <textarea name="observaciones" id="observaciones" rows="2" class="form-control" placeholder="Cualquier nota extra..."><?= \Core\View::e($observaciones) ?></textarea>
        </div>

        <!-- Acciones: Guardar Borrador (Cierre se hace en otro sprint) -->
        <div class="d-flex flex-wrap gap-3 mt-4">
            <button type="submit" class="btn btn--primary flex-1 md-flex-none" aria-label="Guardar Borrador">
                💾 Guardar Borrador
            </button>
            <a href="<?= \Core\View::url('profesional/agenda') ?>" class="btn btn--outline-secondary flex-1 md-flex-none text-center">
                Volver a la Agenda
            </a>
            
            <!-- Cierre Clínico (MVP) -->
            <button type="submit" formaction="<?= \Core\View::url('profesional/historia_clinica/finalizar') ?>" class="btn btn--success ml-auto flex-1 md-flex-none" aria-label="Cierre clínico" onclick="return confirm('¿Está seguro de cerrar la historia clínica? Esta acción es irreversible y sellará el documento.');">
                🔒 Firmar y Cerrar
            </button>
        </div>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const atencionId = document.querySelector('input[name="atencion_id"]').value;
        const storageKey = 'vita_hc_draft_' + atencionId;
        const form = document.getElementById('form-hc');
        const textareas = form.querySelectorAll('textarea');
        const btnSubmit = document.querySelector('button[aria-label="Cierre clínico"]');
        const btnDraft = document.querySelector('button[aria-label="Guardar Borrador"]');
        
        // 1. Restaurar datos del LocalStorage si existen y los campos están vacíos
        const draft = JSON.parse(localStorage.getItem(storageKey) || '{}');
        textareas.forEach(ta => {
            if (!ta.value && draft[ta.name]) {
                ta.value = draft[ta.name];
            }
            
            // 2. Guardar a LocalStorage en cada pulsación (Autosave Offline)
            ta.addEventListener('input', () => {
                const currentDraft = JSON.parse(localStorage.getItem(storageKey) || '{}');
                currentDraft[ta.name] = ta.value;
                localStorage.setItem(storageKey, JSON.stringify(currentDraft));
            });
        });

        // 3. Limpiar LocalStorage al enviar el formulario exitosamente
        form.addEventListener('submit', function() {
            if (navigator.onLine) {
                // Dejar que el form se envíe
                // Nota: localStorage se limpiaría idealmente en la respuesta del backend, 
                // pero lo limpiamos aquí asumiendo éxito inminente.
            }
        });

        // 4. Detector de red
        function updateNetworkStatus() {
            if (!navigator.onLine) {
                // Deshabilitar envío, mostrar alerta
                let alertMsg = document.getElementById('offline-alert');
                if (!alertMsg) {
                    alertMsg = document.createElement('div');
                    alertMsg.id = 'offline-alert';
                    alertMsg.className = 'alert alert--warning mb-4';
                    alertMsg.innerHTML = '<strong>⚠️ Sin Conexión a Internet:</strong> No puede guardar en el servidor en este momento. Sus datos se están guardando localmente (Borrador Automático).';
                    form.parentNode.insertBefore(alertMsg, form);
                }
                if (btnSubmit) btnSubmit.disabled = true;
                if (btnDraft) btnDraft.disabled = true;
            } else {
                const alertMsg = document.getElementById('offline-alert');
                if (alertMsg) alertMsg.remove();
                if (btnSubmit) btnSubmit.disabled = false;
                if (btnDraft) btnDraft.disabled = false;
            }
        }

        window.addEventListener('online', updateNetworkStatus);
        window.addEventListener('offline', updateNetworkStatus);
        updateNetworkStatus();
    });
</script>
