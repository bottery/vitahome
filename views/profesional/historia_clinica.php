<?php
/**
 * VitaHome — Vista: Historia Clínica Estructurada (Dominio 04, Fase C-1)
 * ============================================================
 * Evolución con: enfermedad actual, signos vitales estructurados
 * (IMC calculado), examen físico, diagnósticos CIE-10 con buscador
 * (exactamente 1 principal para firmar), análisis, plan y observaciones.
 * El borrador se autoguarda offline (localStorage) como antes.
 */
$atencionId = $atencion['id'] ?? 0;
$pacienteNombre = $solicitud['paciente_nombre'] ?? 'Paciente no especificado';
$pacienteEdad = $solicitud['paciente_edad'] ?? 'No especificada';
$motivoConsulta = $solicitud['motivo_consulta'] ?? 'Sin motivo específico';
$estado = $solicitud['estado'] ?? 'En Curso';

$evolucion = $evolucion ?? [];
$signos = $signos ?? [];
$diagnosticos = $diagnosticos ?? [];

$v = fn($k) => \Core\View::e($evolucion[$k] ?? '');
$sv = fn($k) => \Core\View::eAttr((string)($signos[$k] ?? ''));
?>

<div class="panel">
    <div class="panel__header mb-6 d-flex justify-between items-center flex-wrap gap-4">
        <div>
            <h1 class="text-2xl font-bold text-primary">Historia Clínica (Borrador)</h1>
            <p class="text-muted mt-1">Evolución estructurada de la atención en curso.</p>
        </div>
        <div>
            <span class="badge" style="background-color: var(--color-primary-light); color: var(--color-primary);">
                <?= \Core\View::e($estado) ?>
            </span>
        </div>
    </div>

    <!-- Identificación y Motivo -->
    <div class="mb-6 p-4 bg-gray-50 rounded-lg" style="border: 1px solid var(--border-color);">
        <h2 class="text-lg font-bold mb-3">👤 Identificación del Paciente</h2>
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
        <h2 class="text-lg font-bold mb-2">📝 Motivo de Consulta</h2>
        <p class="m-0"><?= nl2br(\Core\View::e($motivoConsulta)) ?></p>
    </div>

    <form action="<?= \Core\View::url('profesional/historia_clinica/guardar') ?>" method="POST" id="form-hc">
        <?= \Core\View::csrf() ?>
        <input type="hidden" name="atencion_id" value="<?= \Core\View::e($atencionId) ?>">
        <input type="hidden" name="diagnosticos_json" id="diagnosticos_json" value="">

        <!-- 1. Enfermedad Actual -->
        <div class="form-group mb-4">
            <label for="enfermedad_actual" class="form-label font-bold">1. Enfermedad Actual (Anamnesis)</label>
            <textarea name="enfermedad_actual" id="enfermedad_actual" rows="4" class="form-control"
                placeholder="Sintomatología actual, inicio, evolución, factores agravantes..."><?= $v('enfermedad_actual') ?></textarea>
        </div>

        <!-- 2. Signos Vitales estructurados -->
        <div class="form-group mb-4 p-4 rounded-lg" style="border: 1px solid var(--border-color);">
            <label class="form-label font-bold mb-3 d-block">2. Signos Vitales</label>
            <div class="d-grid gap-3" style="grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));">
                <div>
                    <label class="form-label text-xs" for="sv-peso">Peso (kg)</label>
                    <input type="number" step="0.1" min="0" max="400" class="form-input" id="sv-peso" name="signos[peso_kg]" value="<?= $sv('peso_kg') ?>">
                </div>
                <div>
                    <label class="form-label text-xs" for="sv-talla">Talla (cm)</label>
                    <input type="number" step="0.1" min="0" max="250" class="form-input" id="sv-talla" name="signos[talla_cm]" value="<?= $sv('talla_cm') ?>">
                </div>
                <div>
                    <label class="form-label text-xs">IMC (calculado)</label>
                    <input type="text" class="form-input" id="sv-imc" value="<?= $sv('imc') ?>" readonly style="background: var(--gray-100);">
                </div>
                <div>
                    <label class="form-label text-xs" for="sv-tas">TA sistólica (mmHg)</label>
                    <input type="number" min="40" max="300" class="form-input" id="sv-tas" name="signos[ta_sistolica]" value="<?= $sv('ta_sistolica') ?>">
                </div>
                <div>
                    <label class="form-label text-xs" for="sv-tad">TA diastólica (mmHg)</label>
                    <input type="number" min="20" max="200" class="form-input" id="sv-tad" name="signos[ta_diastolica]" value="<?= $sv('ta_diastolica') ?>">
                </div>
                <div>
                    <label class="form-label text-xs" for="sv-fc">FC (lpm)</label>
                    <input type="number" min="20" max="250" class="form-input" id="sv-fc" name="signos[frecuencia_cardiaca]" value="<?= $sv('frecuencia_cardiaca') ?>">
                </div>
                <div>
                    <label class="form-label text-xs" for="sv-fr">FR (rpm)</label>
                    <input type="number" min="5" max="80" class="form-input" id="sv-fr" name="signos[frecuencia_respiratoria]" value="<?= $sv('frecuencia_respiratoria') ?>">
                </div>
                <div>
                    <label class="form-label text-xs" for="sv-spo2">SpO₂ (%)</label>
                    <input type="number" min="50" max="100" class="form-input" id="sv-spo2" name="signos[saturacion_o2]" value="<?= $sv('saturacion_o2') ?>">
                </div>
                <div>
                    <label class="form-label text-xs" for="sv-temp">Temperatura (°C)</label>
                    <input type="number" step="0.1" min="30" max="45" class="form-input" id="sv-temp" name="signos[temperatura_c]" value="<?= $sv('temperatura_c') ?>">
                </div>
                <div>
                    <label class="form-label text-xs" for="sv-glu">Glucemia (mg/dL)</label>
                    <input type="number" min="10" max="1000" class="form-input" id="sv-glu" name="signos[glucemia_mg_dl]" value="<?= $sv('glucemia_mg_dl') ?>">
                </div>
                <div>
                    <label class="form-label text-xs" for="sv-dolor">Dolor (0–10)</label>
                    <input type="number" min="0" max="10" class="form-input" id="sv-dolor" name="signos[dolor_escala]" value="<?= $sv('dolor_escala') ?>">
                </div>
            </div>
        </div>

        <!-- 3. Examen Físico -->
        <div class="form-group mb-4">
            <label for="examen_fisico" class="form-label font-bold">3. Examen Físico</label>
            <textarea name="examen_fisico" id="examen_fisico" rows="4" class="form-control"
                placeholder="Hallazgos por sistemas..."><?= $v('examen_fisico') ?></textarea>
        </div>

        <!-- 4. Diagnósticos CIE-10 -->
        <div class="form-group mb-4 p-4 rounded-lg" style="border: 1px solid var(--border-color);">
            <label class="form-label font-bold mb-1 d-block">4. Diagnósticos (CIE-10)</label>
            <p class="text-xs text-muted mb-3">La firma exige exactamente <strong>un diagnóstico principal</strong>.</p>

            <div class="d-flex gap-2 mb-3 flex-wrap">
                <div style="position:relative; flex:1; min-width:240px;">
                    <input type="text" class="form-input" id="cie10-buscar" placeholder="Buscar por código o descripción (ej: J00, cefalea)..." autocomplete="off">
                    <div id="cie10-resultados" style="display:none; position:absolute; top:100%; left:0; right:0; z-index:50; background:var(--bg-surface); border:1px solid var(--border-color); border-radius:var(--radius-md); box-shadow:var(--shadow-lg); max-height:260px; overflow-y:auto;"></div>
                </div>
                <select class="form-select" id="cie10-tipo" style="max-width:220px;">
                    <option value="principal">Principal</option>
                    <option value="secundario">Secundario</option>
                    <option value="impresion_diagnostica">Impresión diagnóstica</option>
                </select>
            </div>

            <div id="dx-lista" class="d-flex flex-col gap-2"></div>
        </div>

        <!-- 5. Análisis / Evolución -->
        <div class="form-group mb-4">
            <label for="analisis_evolucion" class="form-label font-bold">5. Análisis y Evolución <span class="text-error">*</span></label>
            <textarea name="analisis_evolucion" id="analisis_evolucion" rows="4" class="form-control"
                placeholder="Análisis médico del caso (obligatorio para firmar)..."><?= $v('analisis_evolucion') ?></textarea>
        </div>

        <!-- 6. Plan de Manejo -->
        <div class="form-group mb-4">
            <label for="plan_manejo" class="form-label font-bold">6. Plan de Manejo / Conducta <span class="text-error">*</span></label>
            <textarea name="plan_manejo" id="plan_manejo" rows="3" class="form-control"
                placeholder="Tratamiento, recomendaciones, remisiones (obligatorio para firmar)..."><?= $v('plan_manejo') ?></textarea>
        </div>

        <!-- 7. Recomendaciones y Observaciones -->
        <div class="form__row form__row--2">
            <div class="form-group mb-4">
                <label for="recomendaciones" class="form-label font-bold">7. Recomendaciones al paciente</label>
                <textarea name="recomendaciones" id="recomendaciones" rows="2" class="form-control"><?= $v('recomendaciones') ?></textarea>
            </div>
            <div class="form-group mb-4">
                <label for="observaciones" class="form-label font-bold">8. Observaciones adicionales</label>
                <textarea name="observaciones" id="observaciones" rows="2" class="form-control"><?= $v('observaciones') ?></textarea>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-3 mt-4">
            <button type="submit" class="btn btn--primary flex-1 md-flex-none" aria-label="Guardar Borrador">
                💾 Guardar Borrador
            </button>
            <a href="<?= \Core\View::url('profesional/agenda') ?>" class="btn btn--outline-secondary flex-1 md-flex-none text-center">
                Volver a la Agenda
            </a>
            <button type="submit" formaction="<?= \Core\View::url('profesional/historia_clinica/finalizar') ?>" class="btn btn--success ml-auto flex-1 md-flex-none" aria-label="Cierre clínico" onclick="return confirm('¿Está seguro de cerrar la historia clínica? Esta acción es irreversible y sellará el documento con su huella de integridad.');">
                🔒 Firmar y Cerrar
            </button>
        </div>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var atencionId = document.querySelector('input[name="atencion_id"]').value;
        var storageKey = 'vita_hc_draft_' + atencionId;
        var form = document.getElementById('form-hc');

        // ================================================
        // Diagnósticos CIE-10
        // ================================================
        var diagnosticos = <?= json_encode(array_map(fn($d) => [
            'codigo' => $d['cie10_codigo'],
            'descripcion' => $d['descripcion'],
            'tipo' => $d['tipo'],
        ], $diagnosticos), JSON_UNESCAPED_UNICODE) ?>;

        var tipoLabels = { principal: 'Principal', secundario: 'Secundario', impresion_diagnostica: 'Impresión Dx' };

        function renderDx() {
            var cont = document.getElementById('dx-lista');
            if (!diagnosticos.length) {
                cont.innerHTML = '<p class="text-sm text-muted m-0">Sin diagnósticos registrados. Busca y agrega al menos un diagnóstico principal.</p>';
            } else {
                cont.innerHTML = diagnosticos.map(function (d, i) {
                    var esPrincipal = d.tipo === 'principal';
                    return '<div class="d-flex items-center gap-2 p-2 rounded-lg" style="border:1px solid var(--border-color);' + (esPrincipal ? 'background:var(--color-primary-light);' : '') + '">'
                        + '<span class="badge ' + (esPrincipal ? 'badge--primary' : '') + '" style="' + (esPrincipal ? '' : 'background:var(--gray-200);color:var(--text-secondary);') + 'font-size:10px;">' + (tipoLabels[d.tipo] || d.tipo) + '</span>'
                        + '<code class="font-bold">' + d.codigo + '</code>'
                        + '<span class="text-sm flex-1">' + d.descripcion + '</span>'
                        + '<button type="button" class="btn btn--icon btn--sm" data-idx="' + i + '" aria-label="Quitar diagnóstico">✕</button>'
                        + '</div>';
                }).join('');
                cont.querySelectorAll('button[data-idx]').forEach(function (b) {
                    b.addEventListener('click', function () {
                        diagnosticos.splice(parseInt(b.getAttribute('data-idx'), 10), 1);
                        renderDx();
                    });
                });
            }
            document.getElementById('diagnosticos_json').value = JSON.stringify(diagnosticos);
        }
        renderDx();

        // Buscador type-ahead
        var buscar = document.getElementById('cie10-buscar');
        var resultados = document.getElementById('cie10-resultados');
        var debounce = null;

        buscar.addEventListener('input', function () {
            clearTimeout(debounce);
            var q = buscar.value.trim();
            if (q.length < 2) { resultados.style.display = 'none'; return; }
            debounce = setTimeout(function () {
                fetch('<?= \Core\View::url('api/profesional/cie10') ?>&q=' + encodeURIComponent(q))
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (!data.resultados || !data.resultados.length) {
                            resultados.innerHTML = '<div class="p-3 text-sm text-muted">Sin resultados en el catálogo.</div>';
                        } else {
                            resultados.innerHTML = data.resultados.map(function (r) {
                                return '<button type="button" class="dropdown__item" style="display:block;width:100%;text-align:left;white-space:normal;" data-codigo="' + r.codigo + '" data-desc="' + r.descripcion.replace(/"/g, '&quot;') + '">'
                                    + '<code class="font-bold">' + r.codigo + '</code> <span class="text-sm">' + r.descripcion + '</span></button>';
                            }).join('');
                            resultados.querySelectorAll('button[data-codigo]').forEach(function (b) {
                                b.addEventListener('click', function () {
                                    var tipo = document.getElementById('cie10-tipo').value;
                                    var codigo = b.getAttribute('data-codigo');
                                    if (diagnosticos.some(function (d) { return d.codigo === codigo; })) {
                                        alert('Ese diagnóstico ya está en la lista.');
                                        return;
                                    }
                                    if (tipo === 'principal' && diagnosticos.some(function (d) { return d.tipo === 'principal'; })) {
                                        alert('Ya hay un diagnóstico principal. Quítalo primero o agrega este como secundario.');
                                        return;
                                    }
                                    diagnosticos.push({ codigo: codigo, descripcion: b.getAttribute('data-desc'), tipo: tipo });
                                    renderDx();
                                    buscar.value = '';
                                    resultados.style.display = 'none';
                                });
                            });
                        }
                        resultados.style.display = 'block';
                    });
            }, 250);
        });
        document.addEventListener('click', function (e) {
            if (!resultados.contains(e.target) && e.target !== buscar) resultados.style.display = 'none';
        });

        // ================================================
        // IMC calculado en vivo
        // ================================================
        function calcIMC() {
            var peso = parseFloat(document.getElementById('sv-peso').value);
            var talla = parseFloat(document.getElementById('sv-talla').value);
            var out = document.getElementById('sv-imc');
            out.value = (peso > 0 && talla > 0) ? (peso / Math.pow(talla / 100, 2)).toFixed(1) : '';
        }
        document.getElementById('sv-peso').addEventListener('input', calcIMC);
        document.getElementById('sv-talla').addEventListener('input', calcIMC);

        // ================================================
        // Autoguardado offline (localStorage) — patrón vigente
        // ================================================
        var campos = form.querySelectorAll('textarea, input[name^="signos"]');
        var draft = JSON.parse(localStorage.getItem(storageKey) || '{}');
        campos.forEach(function (el) {
            if (!el.value && draft[el.name]) el.value = draft[el.name];
            el.addEventListener('input', function () {
                var cur = JSON.parse(localStorage.getItem(storageKey) || '{}');
                cur[el.name] = el.value;
                localStorage.setItem(storageKey, JSON.stringify(cur));
            });
        });
        calcIMC();

        // Asegurar el JSON de diagnósticos en cada envío
        form.addEventListener('submit', function () {
            document.getElementById('diagnosticos_json').value = JSON.stringify(diagnosticos);
        });

        // Detector de red (patrón vigente)
        function updateNetworkStatus() {
            var botones = form.querySelectorAll('button[type="submit"]');
            if (!navigator.onLine) {
                if (!document.getElementById('offline-alert')) {
                    var alertMsg = document.createElement('div');
                    alertMsg.id = 'offline-alert';
                    alertMsg.className = 'alert alert--warning mb-4';
                    alertMsg.innerHTML = '<strong>⚠️ Sin conexión:</strong> tus datos se están guardando localmente (borrador automático).';
                    form.parentNode.insertBefore(alertMsg, form);
                }
                botones.forEach(function (b) { b.disabled = true; });
            } else {
                var alertMsg = document.getElementById('offline-alert');
                if (alertMsg) alertMsg.remove();
                botones.forEach(function (b) { b.disabled = false; });
            }
        }
        window.addEventListener('online', updateNetworkStatus);
        window.addEventListener('offline', updateNetworkStatus);
        updateNetworkStatus();
    });
</script>
