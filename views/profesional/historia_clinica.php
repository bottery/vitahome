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
$adendas = $adendas ?? [];
$firmada = ($evolucion['estado'] ?? '') === 'firmada';

$v = fn($k) => \Core\View::e($evolucion[$k] ?? '');
$sv = fn($k) => \Core\View::eAttr((string)($signos[$k] ?? ''));
?>

<div class="panel">
    <div class="panel__header mb-6 d-flex justify-between items-center flex-wrap gap-4">
        <div>
            <h1 class="text-2xl font-bold text-primary">Historia Clínica<?= $firmada ? '' : ' (Borrador)' ?></h1>
            <p class="text-muted mt-1">
                <?= $firmada
                    ? 'Documento firmado e inmutable. Las modificaciones se registran como adendas.'
                    : 'Evolución estructurada de la atención en curso.' ?>
            </p>
        </div>
        <div class="d-flex flex-col items-end gap-1">
            <span class="badge" style="background-color: <?= $firmada ? 'var(--color-success-light); color: var(--color-success-dark)' : 'var(--color-primary-light); color: var(--color-primary)' ?>;">
                <?= $firmada ? \Core\View::component('icon', ['name' => 'lock', 'size' => 13]) . ' Firmada' : \Core\View::e($estado) ?>
            </span>
            <?php if ($firmada && !empty($evolucion['hash_integridad'])): ?>
                <span class="text-xs text-muted" title="Huella de integridad SHA-256">
                    Huella: <?= \Core\View::e(substr($evolucion['hash_integridad'], 0, 16)) ?>…
                </span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Identificación y Motivo -->
    <div class="mb-6 p-4 bg-gray-50 rounded-lg" style="border: 1px solid var(--border-color);">
        <h2 class="text-lg font-bold mb-3" style="display:flex; align-items:center; gap:8px;"><?= \Core\View::component('icon', ['name' => 'user', 'size' => 18, 'class' => 'icon--primary']) ?> Identificación del Paciente</h2>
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
        <h2 class="text-lg font-bold mb-2" style="display:flex; align-items:center; gap:8px;"><?= \Core\View::component('icon', ['name' => 'file-text', 'size' => 18, 'class' => 'icon--primary']) ?> Motivo de Consulta</h2>
        <p class="m-0"><?= nl2br(\Core\View::e($motivoConsulta)) ?></p>
    </div>

    <?php if ($firmada): ?>
        <!-- ==========================================
             DOCUMENTO FIRMADO — SOLO LECTURA + ADENDAS (C-2)
             ========================================== -->
        <?php
            $secciones = [
                'Enfermedad Actual' => $evolucion['enfermedad_actual'] ?? '',
                'Examen Físico' => $evolucion['examen_fisico'] ?? '',
                'Análisis y Evolución' => $evolucion['analisis_evolucion'] ?? '',
                'Plan de Manejo' => $evolucion['plan_manejo'] ?? '',
                'Recomendaciones' => $evolucion['recomendaciones'] ?? '',
                'Observaciones' => $evolucion['observaciones'] ?? '',
            ];
        ?>

        <?php if ($signos): ?>
        <div class="mb-4 p-4 rounded-lg" style="border: 1px solid var(--border-color);">
            <h3 class="font-bold mb-2">Signos Vitales</h3>
            <div class="d-flex flex-wrap gap-4 text-sm">
                <?php
                $labels = ['peso_kg' => 'Peso', 'talla_cm' => 'Talla', 'imc' => 'IMC', 'ta_sistolica' => 'TAS', 'ta_diastolica' => 'TAD',
                           'frecuencia_cardiaca' => 'FC', 'frecuencia_respiratoria' => 'FR', 'saturacion_o2' => 'SpO₂',
                           'temperatura_c' => 'Temp', 'glucemia_mg_dl' => 'Glucemia', 'dolor_escala' => 'Dolor'];
                foreach ($labels as $k => $label):
                    if (($signos[$k] ?? null) === null) continue; ?>
                    <span><strong><?= $label ?>:</strong> <?= \Core\View::e((string)$signos[$k]) ?></span>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($diagnosticos)): ?>
        <div class="mb-4 p-4 rounded-lg" style="border: 1px solid var(--border-color);">
            <h3 class="font-bold mb-2">Diagnósticos (CIE-10)</h3>
            <?php foreach ($diagnosticos as $dx): ?>
                <div class="d-flex items-center gap-2 mb-1 text-sm">
                    <span class="badge <?= $dx['tipo'] === 'principal' ? 'badge--primary' : '' ?>" style="<?= $dx['tipo'] === 'principal' ? '' : 'background:var(--gray-200);color:var(--text-secondary);' ?>font-size:10px;">
                        <?= \Core\View::e(ucfirst(str_replace('_', ' ', $dx['tipo']))) ?>
                    </span>
                    <code class="font-bold"><?= \Core\View::e($dx['cie10_codigo']) ?></code>
                    <span><?= \Core\View::e($dx['descripcion']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php foreach ($secciones as $titulo => $texto): ?>
            <?php if (trim((string)$texto) === '') continue; ?>
            <div class="mb-4">
                <h3 class="font-bold mb-1"><?= $titulo ?></h3>
                <p class="m-0 p-3 rounded-lg text-sm" style="background: var(--gray-50); white-space: pre-wrap;"><?= \Core\View::e($texto) ?></p>
            </div>
        <?php endforeach; ?>

        <p class="text-xs text-muted mb-6">
            Firmada el <?= \Core\View::e(substr((string)$evolucion['firmada_en'], 0, 16)) ?>.
        </p>

        <!-- Adendas -->
        <div class="mb-6">
            <h2 class="text-lg font-bold text-primary mb-3">Adendas (<?= count($adendas) ?>)</h2>
            <?php if (empty($adendas)): ?>
                <p class="text-sm text-muted">Sin adendas.</p>
            <?php else: ?>
                <?php foreach ($adendas as $ad): ?>
                    <div class="mb-3 p-3 rounded-lg" style="border-left: 3px solid var(--color-secondary); background: var(--gray-50);">
                        <div class="d-flex justify-between flex-wrap gap-2 mb-1">
                            <span class="badge" style="background: var(--color-secondary-light); color: var(--color-secondary-dark); font-size: 10px;">
                                <?= \Core\View::e(ucfirst(str_replace('_', ' ', $ad['tipo']))) ?>
                            </span>
                            <span class="text-xs text-muted">
                                <?= \Core\View::e($ad['autor_nombre']) ?> · <?= \Core\View::e(substr((string)$ad['firmada_en'], 0, 16)) ?>
                            </span>
                        </div>
                        <p class="m-0 text-sm" style="white-space: pre-wrap;"><?= \Core\View::e($ad['contenido']) ?></p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- Nueva adenda (solo el firmante) -->
            <form method="POST" action="<?= \Core\View::url('profesional/historia_clinica/adenda') ?>" class="mt-4 p-4 rounded-lg" style="border: 1px dashed var(--border-color);">
                <?= \Core\View::csrf() ?>
                <input type="hidden" name="atencion_id" value="<?= (int)$atencionId ?>">
                <h3 class="font-bold mb-3">Agregar adenda</h3>
                <div class="d-flex flex-wrap gap-3 items-end">
                    <div>
                        <label class="form-label text-xs" for="adenda-tipo">Tipo</label>
                        <select class="form-select" id="adenda-tipo" name="tipo" required>
                            <option value="ampliacion">Ampliación</option>
                            <option value="correccion">Corrección</option>
                            <option value="aclaracion">Aclaración</option>
                            <option value="nota_seguimiento">Nota de seguimiento</option>
                        </select>
                    </div>
                    <div class="flex-1" style="min-width: 260px;">
                        <label class="form-label text-xs" for="adenda-contenido">Contenido</label>
                        <textarea class="form-textarea" id="adenda-contenido" name="contenido" rows="2" required></textarea>
                    </div>
                    <button type="submit" class="btn btn--primary btn--sm"
                            onclick="return confirm('La adenda se firma en este acto y no podrá editarse. ¿Continuar?');">
                        Firmar adenda
                    </button>
                </div>
            </form>
        </div>

        <a href="<?= \Core\View::url('profesional/agenda') ?>" class="btn btn--outline-secondary">Volver a la Agenda</a>

    <?php else: ?>

    <!-- ==========================================
         C-3: Antecedentes longitudinales (04 §6)
         ========================================== -->
    <?php
        $antecedentes = $antecedentes ?? [];
        $revisionAntecedentes = $revision_antecedentes ?? null;
        $tiposAntecedente = $tipos_antecedente ?? [];
        $evolucionId = (int)($evolucion['id'] ?? 0);
        $badgeAntecedente = ['activo' => 'badge--warning', 'resuelto' => 'badge--pago-verificado', 'descartado' => 'badge--cancelada'];
    ?>
    <div class="mb-6 p-4 rounded-lg" style="border: 1px solid var(--border-color);">
        <div class="d-flex justify-between items-center flex-wrap gap-2 mb-3">
            <h2 class="text-lg font-bold m-0" style="display:flex; align-items:center; gap:8px;">
                <?= \Core\View::component('icon', ['name' => 'heart-pulse', 'size' => 18, 'class' => 'icon--primary']) ?> Antecedentes del Paciente
            </h2>
            <?php if ($revisionAntecedentes): ?>
                <span class="badge badge--pago-verificado">
                    <?= \Core\View::component('icon', ['name' => 'check', 'size' => 13]) ?>
                    Interrogados: <?= $revisionAntecedentes['resultado'] === 'sin_cambios' ? 'sin cambios' : 'actualizados' ?>
                </span>
            <?php else: ?>
                <span class="badge badge--warning">
                    <?= \Core\View::component('icon', ['name' => 'alert-triangle', 'size' => 13]) ?> Revisión pendiente — requerida para firmar
                </span>
            <?php endif; ?>
        </div>

        <?php if (empty($antecedentes)): ?>
            <p class="text-sm text-muted mb-3">El expediente no registra antecedentes. Interrógalos y deja constancia.</p>
        <?php else: ?>
            <div class="d-flex flex-col gap-2 mb-3">
                <?php foreach ($antecedentes as $ant): ?>
                    <div class="d-flex justify-between items-center flex-wrap gap-2 p-2 rounded" style="background: var(--gray-50);">
                        <div class="text-sm">
                            <span class="font-semibold"><?= \Core\View::e($tiposAntecedente[$ant['tipo']] ?? $ant['tipo']) ?>:</span>
                            <?= \Core\View::e($ant['descripcion']) ?>
                            <span class="badge <?= $badgeAntecedente[$ant['estado']] ?? 'badge--neutral' ?> ml-1" style="font-size:10px;"><?= \Core\View::e(ucfirst($ant['estado'])) ?></span>
                        </div>
                        <?php if ($ant['estado'] === 'activo'): ?>
                            <form method="POST" action="<?= \Core\View::url('profesional/antecedentes/estado') ?>" style="display:inline;">
                                <?= \Core\View::csrf() ?>
                                <input type="hidden" name="atencion_id" value="<?= $atencionId ?>">
                                <input type="hidden" name="evolucion_id" value="<?= $evolucionId ?>">
                                <input type="hidden" name="antecedente_id" value="<?= (int)$ant['id'] ?>">
                                <input type="hidden" name="estado" value="resuelto">
                                <button type="submit" class="btn btn--ghost btn--xs" title="Marcar como resuelto en este encuentro">Resolver</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="d-flex flex-wrap gap-3 items-end">
            <!-- Agregar antecedente -->
            <form method="POST" action="<?= \Core\View::url('profesional/antecedentes/crear') ?>" class="d-flex flex-wrap gap-2 items-end flex-1" style="min-width: 280px;">
                <?= \Core\View::csrf() ?>
                <input type="hidden" name="atencion_id" value="<?= $atencionId ?>">
                <input type="hidden" name="evolucion_id" value="<?= $evolucionId ?>">
                <div>
                    <label class="form-label text-xs">Tipo</label>
                    <select name="tipo" class="form-select" required>
                        <?php foreach ($tiposAntecedente as $clave => $etiqueta): ?>
                            <option value="<?= \Core\View::eAttr($clave) ?>"><?= \Core\View::e($etiqueta) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex-1" style="min-width: 180px;">
                    <label class="form-label text-xs">Descripción</label>
                    <input type="text" name="descripcion" class="form-input" required minlength="3" maxlength="500" placeholder="Ej.: Hipertensión arterial en manejo">
                </div>
                <button type="submit" class="btn btn--secondary btn--sm"><?= \Core\View::component('icon', ['name' => 'plus', 'size' => 15]) ?> Agregar</button>
            </form>

            <?php if (!$revisionAntecedentes): ?>
            <!-- Constancia "sin cambios" -->
            <form method="POST" action="<?= \Core\View::url('profesional/antecedentes/revision') ?>">
                <?= \Core\View::csrf() ?>
                <input type="hidden" name="atencion_id" value="<?= $atencionId ?>">
                <input type="hidden" name="evolucion_id" value="<?= $evolucionId ?>">
                <input type="hidden" name="resultado" value="sin_cambios">
                <button type="submit" class="btn btn--outline-primary btn--sm">
                    <?= \Core\View::component('icon', ['name' => 'check', 'size' => 15]) ?> Interrogados, sin cambios
                </button>
            </form>
            <?php endif; ?>
        </div>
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
                <?= \Core\View::component('icon', ['name' => 'download', 'size' => 16]) ?> Guardar Borrador
            </button>
            <a href="<?= \Core\View::url('profesional/agenda') ?>" class="btn btn--outline-secondary flex-1 md-flex-none text-center">
                Volver a la Agenda
            </a>
            <button type="submit" formaction="<?= \Core\View::url('profesional/historia_clinica/finalizar') ?>" class="btn btn--success ml-auto flex-1 md-flex-none" aria-label="Cierre clínico" onclick="return confirm('¿Está seguro de cerrar la historia clínica? Esta acción es irreversible y sellará el documento con su huella de integridad.');">
                <?= \Core\View::component('icon', ['name' => 'lock', 'size' => 16]) ?> Firmar y Cerrar
            </button>
        </div>
    </form>

    <!-- ==========================================
         C-3: Prescripciones del encuentro (04 §4)
         ========================================== -->
    <?php
        $prescripciones = $prescripciones ?? [];
        $viasPrescripcion = $vias_prescripcion ?? [];
    ?>
    <div class="mt-6 p-4 rounded-lg" style="border: 1px solid var(--border-color);">
        <h2 class="text-lg font-bold mb-3" style="display:flex; align-items:center; gap:8px;">
            <?= \Core\View::component('icon', ['name' => 'stethoscope', 'size' => 18, 'class' => 'icon--primary']) ?> Prescripciones (Rx)
        </h2>

        <?php foreach ($prescripciones as $pr): ?>
            <div class="mb-3 p-3 rounded-lg" style="background: var(--gray-50); border: 1px solid var(--border-color);">
                <div class="d-flex justify-between items-center flex-wrap gap-2 mb-2">
                    <div>
                        <span class="font-bold"><?= \Core\View::e($pr['codigo']) ?></span>
                        <?php if ($pr['estado'] === 'anulada'): ?>
                            <span class="badge badge--danger ml-1"><?= \Core\View::component('icon', ['name' => 'ban', 'size' => 12]) ?> Anulada</span>
                        <?php else: ?>
                            <span class="badge badge--pago-verificado ml-1"><?= \Core\View::component('icon', ['name' => 'check-circle', 'size' => 12]) ?> Emitida</span>
                        <?php endif; ?>
                        <span class="text-xs text-muted ml-2"><?= \Core\View::e(substr((string)$pr['fecha_emision'], 0, 16)) ?></span>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="<?= \Core\View::url('clinica/formula?id=' . (int)$pr['id']) ?>" target="_blank" rel="noopener" class="btn btn--outline-primary btn--xs">
                            <?= \Core\View::component('icon', ['name' => 'file-text', 'size' => 13]) ?> Fórmula PDF
                        </a>
                        <?php if ($pr['estado'] === 'emitida'): ?>
                            <form method="POST" action="<?= \Core\View::url('profesional/prescripciones/anular') ?>" style="display:inline;"
                                  onsubmit="var m = prompt('Motivo de la anulación (la fórmula es inmutable; se anula y se emite otra):'); if (m === null || m.trim() === '') { return false; } this.querySelector('input[name=motivo]').value = m.trim(); return true;">
                                <?= \Core\View::csrf() ?>
                                <input type="hidden" name="atencion_id" value="<?= $atencionId ?>">
                                <input type="hidden" name="prescripcion_id" value="<?= (int)$pr['id'] ?>">
                                <input type="hidden" name="motivo" value="">
                                <button type="submit" class="btn btn--outline-error btn--xs"><?= \Core\View::component('icon', ['name' => 'ban', 'size' => 13]) ?> Anular</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                <ul class="text-sm m-0" style="padding-left: 1.2rem;">
                    <?php foreach ($pr['items'] as $item): ?>
                        <li>
                            <strong><?= \Core\View::e($item['medicamento_nombre']) ?></strong>
                            <?= $item['concentracion'] ? \Core\View::e($item['concentracion']) : '' ?> —
                            <?= \Core\View::e($item['dosis']) ?> · <?= \Core\View::e($viasPrescripcion[$item['via']] ?? $item['via']) ?> · <?= \Core\View::e($item['frecuencia']) ?>
                            <?= $item['duracion'] ? '· ' . \Core\View::e($item['duracion']) : '' ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endforeach; ?>

        <!-- Nueva fórmula -->
        <form method="POST" action="<?= \Core\View::url('profesional/prescripciones/crear') ?>" id="form-rx"
              onsubmit="return confirm('La fórmula se emite de forma inmutable y se notificará al paciente. ¿Emitir?');">
            <?= \Core\View::csrf() ?>
            <input type="hidden" name="atencion_id" value="<?= $atencionId ?>">
            <input type="hidden" name="evolucion_id" value="<?= $evolucionId ?>">

            <div id="rx-items" class="d-flex flex-col gap-3"></div>

            <template id="rx-item-template">
                <div class="p-3 rounded-lg rx-item" style="border: 1px dashed var(--border-color);">
                    <div class="d-grid gap-2" style="grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));">
                        <div>
                            <label class="form-label text-xs">Medicamento *</label>
                            <input type="text" name="medicamento_nombre[]" class="form-input" maxlength="200" placeholder="Ej.: Acetaminofén">
                        </div>
                        <div>
                            <label class="form-label text-xs">Concentración</label>
                            <input type="text" name="concentracion[]" class="form-input" maxlength="80" placeholder="500 mg">
                        </div>
                        <div>
                            <label class="form-label text-xs">Forma</label>
                            <input type="text" name="forma_farmaceutica[]" class="form-input" maxlength="80" placeholder="Tableta">
                        </div>
                        <div>
                            <label class="form-label text-xs">Dosis *</label>
                            <input type="text" name="dosis[]" class="form-input" maxlength="120" placeholder="1 tableta">
                        </div>
                        <div>
                            <label class="form-label text-xs">Vía</label>
                            <select name="via[]" class="form-select">
                                <?php foreach ($viasPrescripcion as $clave => $etiqueta): ?>
                                    <option value="<?= \Core\View::eAttr($clave) ?>"><?= \Core\View::e($etiqueta) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="form-label text-xs">Frecuencia *</label>
                            <input type="text" name="frecuencia[]" class="form-input" maxlength="120" placeholder="Cada 8 horas">
                        </div>
                        <div>
                            <label class="form-label text-xs">Duración</label>
                            <input type="text" name="duracion[]" class="form-input" maxlength="120" placeholder="5 días">
                        </div>
                        <div style="grid-column: 1 / -1;">
                            <label class="form-label text-xs">Indicaciones al paciente</label>
                            <input type="text" name="indicaciones[]" class="form-input" maxlength="500" placeholder="Tomar con alimentos…">
                        </div>
                    </div>
                </div>
            </template>

            <div class="d-flex flex-wrap gap-2 mt-3">
                <button type="button" class="btn btn--secondary btn--sm" id="rx-agregar">
                    <?= \Core\View::component('icon', ['name' => 'plus', 'size' => 15]) ?> Agregar medicamento
                </button>
                <button type="submit" class="btn btn--primary btn--sm">
                    <?= \Core\View::component('icon', ['name' => 'file-text', 'size' => 15]) ?> Emitir fórmula
                </button>
            </div>
        </form>
    </div>

    <!-- ==========================================
         C-4: Órdenes médicas del encuentro (04 §4)
         ========================================== -->
    <?php
        $ordenes = $ordenes ?? [];
        $tiposOrden = $tipos_orden ?? [];
        $badgeOrden = ['pendiente' => 'badge--warning', 'programada' => 'badge--info', 'ejecutada' => 'badge--success', 'cancelada' => 'badge--danger'];
    ?>
    <div class="mt-6 p-4 rounded-lg" style="border: 1px solid var(--border-color);">
        <h2 class="text-lg font-bold mb-3" style="display:flex; align-items:center; gap:8px;">
            <?= \Core\View::component('icon', ['name' => 'clipboard', 'size' => 18, 'class' => 'icon--primary']) ?> Órdenes médicas
        </h2>

        <?php foreach ($ordenes as $om): ?>
            <div class="mb-3 p-3 rounded-lg" style="background: var(--gray-50); border: 1px solid var(--border-color);">
                <div class="d-flex justify-between items-center flex-wrap gap-2">
                    <div>
                        <span class="font-bold"><?= \Core\View::e($om['codigo']) ?></span>
                        <span class="badge badge--info ml-1"><?= \Core\View::e($tiposOrden[$om['tipo']] ?? $om['tipo']) ?></span>
                        <span class="badge <?= $badgeOrden[$om['estado']] ?? 'badge--info' ?> ml-1"><?= ucfirst(\Core\View::e($om['estado'])) ?></span>
                    </div>
                    <?php if (in_array($om['estado'], ['pendiente', 'programada'], true)): ?>
                        <div class="d-flex gap-2 flex-wrap">
                            <?php if ($om['estado'] === 'pendiente'): ?>
                                <form method="POST" action="<?= \Core\View::url('profesional/ordenes/estado') ?>" style="display:inline;">
                                    <?= \Core\View::csrf() ?>
                                    <input type="hidden" name="atencion_id" value="<?= $atencionId ?>">
                                    <input type="hidden" name="orden_id" value="<?= (int)$om['id'] ?>">
                                    <input type="hidden" name="estado" value="programada">
                                    <button type="submit" class="btn btn--secondary btn--xs"><?= \Core\View::component('icon', ['name' => 'calendar', 'size' => 13]) ?> Programada</button>
                                </form>
                            <?php endif; ?>
                            <form method="POST" action="<?= \Core\View::url('profesional/ordenes/estado') ?>" enctype="multipart/form-data" style="display:inline-flex; gap:.4rem; align-items:center;">
                                <?= \Core\View::csrf() ?>
                                <input type="hidden" name="atencion_id" value="<?= $atencionId ?>">
                                <input type="hidden" name="orden_id" value="<?= (int)$om['id'] ?>">
                                <input type="hidden" name="estado" value="ejecutada">
                                <input type="file" name="resultado" class="form-control text-xs" style="max-width:180px;" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf">
                                <button type="submit" class="btn btn--outline-primary btn--xs"><?= \Core\View::component('icon', ['name' => 'check', 'size' => 13]) ?> Ejecutada</button>
                            </form>
                            <form method="POST" action="<?= \Core\View::url('profesional/ordenes/estado') ?>" style="display:inline;"
                                  onsubmit="var m = prompt('Motivo de la cancelación:'); if (m === null || m.trim() === '') { return false; } this.querySelector('input[name=motivo]').value = m.trim(); return true;">
                                <?= \Core\View::csrf() ?>
                                <input type="hidden" name="atencion_id" value="<?= $atencionId ?>">
                                <input type="hidden" name="orden_id" value="<?= (int)$om['id'] ?>">
                                <input type="hidden" name="estado" value="cancelada">
                                <input type="hidden" name="motivo" value="">
                                <button type="submit" class="btn btn--outline-error btn--xs"><?= \Core\View::component('icon', ['name' => 'ban', 'size' => 13]) ?> Cancelar</button>
                            </form>
                        </div>
                    <?php elseif (!empty($om['resultado_adjunto_id'])): ?>
                        <a href="<?= \Core\View::url('clinica/orden/resultado?id=' . (int)$om['id']) ?>" target="_blank" rel="noopener" class="btn btn--outline-primary btn--xs">
                            <?= \Core\View::component('icon', ['name' => 'paperclip', 'size' => 13]) ?> Resultado
                        </a>
                    <?php endif; ?>
                </div>
                <p class="text-sm m-0 mt-2"><?= \Core\View::e($om['detalle']) ?></p>
                <?php if (!empty($om['justificacion'])): ?>
                    <p class="text-xs text-muted m-0 mt-1">Justificación: <?= \Core\View::e($om['justificacion']) ?></p>
                <?php endif; ?>
                <?php if ($om['estado'] === 'cancelada' && !empty($om['cancelada_motivo'])): ?>
                    <p class="text-xs m-0 mt-1" style="color: var(--color-error);">Cancelada: <?= \Core\View::e($om['cancelada_motivo']) ?></p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <!-- Nueva orden -->
        <form method="POST" action="<?= \Core\View::url('profesional/ordenes/crear') ?>" class="mt-2">
            <?= \Core\View::csrf() ?>
            <input type="hidden" name="atencion_id" value="<?= $atencionId ?>">
            <input type="hidden" name="evolucion_id" value="<?= $evolucionId ?>">
            <div class="d-grid gap-2" style="grid-template-columns: minmax(150px, auto) 1fr;">
                <div>
                    <label class="form-label text-xs">Tipo *</label>
                    <select name="tipo" class="form-select" required>
                        <option value="">Seleccionar…</option>
                        <?php foreach ($tiposOrden as $clave => $etiqueta): ?>
                            <option value="<?= \Core\View::eAttr($clave) ?>"><?= \Core\View::e($etiqueta) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label text-xs">Qué se ordena *</label>
                    <input type="text" name="detalle" class="form-input" maxlength="500" required placeholder="Ej.: Hemograma completo y PCR">
                </div>
            </div>
            <div class="mt-2">
                <label class="form-label text-xs">Justificación</label>
                <input type="text" name="justificacion" class="form-input" maxlength="500" placeholder="Sustento clínico de la orden">
            </div>
            <button type="submit" class="btn btn--primary btn--sm mt-3">
                <?= \Core\View::component('icon', ['name' => 'clipboard', 'size' => 15]) ?> Emitir orden
            </button>
        </form>
    </div>

    <!-- ==========================================
         C-4: Incapacidades del encuentro (04 §4)
         ========================================== -->
    <?php
        $incapacidades = $incapacidades ?? [];
        $tiposIncapacidad = $tipos_incapacidad ?? [];
    ?>
    <div class="mt-6 p-4 rounded-lg" style="border: 1px solid var(--border-color);">
        <h2 class="text-lg font-bold mb-3" style="display:flex; align-items:center; gap:8px;">
            <?= \Core\View::component('icon', ['name' => 'file-text', 'size' => 18, 'class' => 'icon--primary']) ?> Incapacidades
        </h2>

        <?php foreach ($incapacidades as $inc): ?>
            <div class="mb-3 p-3 rounded-lg d-flex justify-between items-center flex-wrap gap-2" style="background: var(--gray-50); border: 1px solid var(--border-color);">
                <div>
                    <span class="font-bold"><?= \Core\View::e($inc['codigo']) ?></span>
                    <?php if ($inc['estado'] === 'anulada'): ?>
                        <span class="badge badge--danger ml-1"><?= \Core\View::component('icon', ['name' => 'ban', 'size' => 12]) ?> Anulada</span>
                    <?php else: ?>
                        <span class="badge badge--success ml-1"><?= \Core\View::component('icon', ['name' => 'check-circle', 'size' => 12]) ?> Emitida</span>
                    <?php endif; ?>
                    <span class="text-sm text-secondary ml-2">
                        <?= (int)$inc['dias'] ?> día(s) desde <?= \Core\View::e(date('d/m/Y', strtotime($inc['fecha_inicio']))) ?>
                        · <?= \Core\View::e($tiposIncapacidad[$inc['tipo']] ?? $inc['tipo']) ?> · CIE-10 <?= \Core\View::e($inc['motivo_cie10']) ?>
                    </span>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= \Core\View::url('clinica/incapacidad?id=' . (int)$inc['id']) ?>" target="_blank" rel="noopener" class="btn btn--outline-primary btn--xs">
                        <?= \Core\View::component('icon', ['name' => 'file-text', 'size' => 13]) ?> Certificado PDF
                    </a>
                    <?php if ($inc['estado'] === 'emitida'): ?>
                        <form method="POST" action="<?= \Core\View::url('profesional/incapacidades/anular') ?>" style="display:inline;"
                              onsubmit="var m = prompt('Motivo de la anulación (el certificado es inmutable; se anula y se emite otro):'); if (m === null || m.trim() === '') { return false; } this.querySelector('input[name=motivo]').value = m.trim(); return true;">
                            <?= \Core\View::csrf() ?>
                            <input type="hidden" name="atencion_id" value="<?= $atencionId ?>">
                            <input type="hidden" name="incapacidad_id" value="<?= (int)$inc['id'] ?>">
                            <input type="hidden" name="motivo" value="">
                            <button type="submit" class="btn btn--outline-error btn--xs"><?= \Core\View::component('icon', ['name' => 'ban', 'size' => 13]) ?> Anular</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <!-- Nueva incapacidad -->
        <form method="POST" action="<?= \Core\View::url('profesional/incapacidades/crear') ?>" class="mt-2"
              onsubmit="return confirm('El certificado se emite de forma inmutable con el diagnóstico principal CIE-10 y se notificará al paciente. ¿Emitir?');">
            <?= \Core\View::csrf() ?>
            <input type="hidden" name="atencion_id" value="<?= $atencionId ?>">
            <input type="hidden" name="evolucion_id" value="<?= $evolucionId ?>">
            <div class="d-grid gap-2" style="grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));">
                <div>
                    <label class="form-label text-xs">Tipo *</label>
                    <select name="tipo" class="form-select" required>
                        <?php foreach ($tiposIncapacidad as $clave => $etiqueta): ?>
                            <option value="<?= \Core\View::eAttr($clave) ?>"><?= \Core\View::e($etiqueta) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label text-xs">Desde *</label>
                    <input type="date" name="fecha_inicio" class="form-input" required value="<?= date('Y-m-d') ?>">
                </div>
                <div>
                    <label class="form-label text-xs">Días (1-180) *</label>
                    <input type="number" name="dias" class="form-input" min="1" max="180" required placeholder="3">
                </div>
            </div>
            <p class="text-xs text-muted mt-2 mb-0">
                <?= \Core\View::component('icon', ['name' => 'info', 'size' => 12, 'class' => 'icon--info']) ?>
                Se sustenta en el diagnóstico principal CIE-10 del encuentro — regístralo primero.
            </p>
            <button type="submit" class="btn btn--primary btn--sm mt-3">
                <?= \Core\View::component('icon', ['name' => 'file-text', 'size' => 15]) ?> Emitir incapacidad
            </button>
        </form>
    </div>

    <!-- ==========================================
         C-5: Consentimientos clínicos (04 §4)
         ========================================== -->
    <?php
        $consentimientos = $consentimientos ?? [];
        $tiposConsentimiento = $tipos_consentimiento ?? [];
        $solicitudIdHC = (int)($solicitud['id'] ?? 0);
        $badgeCon = ['pendiente' => 'badge--warning', 'aceptado' => 'badge--success', 'anulado' => 'badge--danger'];
        $tiposVivos = array_map(fn($c) => $c['tipo'], array_filter($consentimientos, fn($c) => in_array($c['estado'], ['pendiente', 'aceptado'], true)));
    ?>
    <div class="mt-6 p-4 rounded-lg" style="border: 1px solid var(--border-color);">
        <h2 class="text-lg font-bold mb-3" style="display:flex; align-items:center; gap:8px;">
            <?= \Core\View::component('icon', ['name' => 'shield', 'size' => 18, 'class' => 'icon--primary']) ?> Consentimientos clínicos
        </h2>

        <?php foreach ($consentimientos as $con): ?>
            <div class="mb-2 p-3 rounded-lg d-flex justify-between items-center flex-wrap gap-2" style="background: var(--gray-50); border: 1px solid var(--border-color);">
                <div>
                    <span class="font-bold"><?= \Core\View::e($con['codigo']) ?></span>
                    <span class="text-sm text-secondary ml-1"><?= \Core\View::e($tiposConsentimiento[$con['tipo']] ?? $con['tipo']) ?></span>
                    <span class="badge <?= $badgeCon[$con['estado']] ?? 'badge--info' ?> ml-1"><?= ucfirst(\Core\View::e($con['estado'])) ?></span>
                    <?php if ($con['estado'] === 'aceptado'): ?>
                        <span class="text-xs text-muted ml-1"><?= $con['metodo_firma'] === 'firma_en_pantalla' ? 'Trazo en pantalla' : 'Clic autenticado' ?> · <?= \Core\View::e(substr((string)$con['aceptado_en'], 0, 16)) ?></span>
                    <?php endif; ?>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= \Core\View::url('clinica/consentimiento?id=' . (int)$con['id']) ?>" target="_blank" rel="noopener" class="btn btn--outline-primary btn--xs">
                        <?= \Core\View::component('icon', ['name' => 'file-text', 'size' => 13]) ?> PDF
                    </a>
                    <?php if ($con['estado'] === 'pendiente'): ?>
                        <form method="POST" action="<?= \Core\View::url('profesional/consentimientos/anular') ?>" style="display:inline;"
                              onsubmit="var m = prompt('Motivo de la anulación:'); if (m === null || m.trim() === '') { return false; } this.querySelector('input[name=motivo]').value = m.trim(); return true;">
                            <?= \Core\View::csrf() ?>
                            <input type="hidden" name="atencion_id" value="<?= $atencionId ?>">
                            <input type="hidden" name="consentimiento_id" value="<?= (int)$con['id'] ?>">
                            <input type="hidden" name="motivo" value="">
                            <button type="submit" class="btn btn--outline-error btn--xs"><?= \Core\View::component('icon', ['name' => 'ban', 'size' => 13]) ?> Anular</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <!-- Solicitar consentimiento -->
        <form method="POST" action="<?= \Core\View::url('profesional/consentimientos/solicitar') ?>" class="mt-2 d-flex gap-2" style="align-items:flex-end; flex-wrap:wrap;">
            <?= \Core\View::csrf() ?>
            <input type="hidden" name="atencion_id" value="<?= $atencionId ?>">
            <input type="hidden" name="evolucion_id" value="<?= $evolucionId ?>">
            <input type="hidden" name="solicitud_id" value="<?= $solicitudIdHC ?>">
            <div>
                <label class="form-label text-xs">Tipo de consentimiento</label>
                <select name="tipo" class="form-select" required>
                    <option value="">Seleccionar…</option>
                    <?php foreach ($tiposConsentimiento as $clave => $etiqueta): ?>
                        <?php if (!in_array($clave, $tiposVivos, true)): ?>
                            <option value="<?= \Core\View::eAttr($clave) ?>"><?= \Core\View::e($etiqueta) ?></option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn--primary btn--sm">
                <?= \Core\View::component('icon', ['name' => 'send-money', 'size' => 15]) ?> Enviar a firma del paciente
            </button>
        </form>
        <p class="text-xs text-muted mt-2 mb-0">El paciente recibe el texto exacto de la plantilla vigente y firma desde su cuenta. Lo firmado es inmutable.</p>
    </div>
    <?php endif; ?>
</div>

<?php if (!$firmada): ?>
<script>
    // C-3: filas dinámicas de la fórmula
    document.addEventListener('DOMContentLoaded', function () {
        var btnRx = document.getElementById('rx-agregar');
        var contRx = document.getElementById('rx-items');
        var tplRx = document.getElementById('rx-item-template');
        if (btnRx && contRx && tplRx) {
            var agregarFila = function () { contRx.appendChild(tplRx.content.cloneNode(true)); };
            btnRx.addEventListener('click', agregarFila);
            agregarFila(); // primera fila lista para formular
        }
    });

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
                        + '<button type="button" class="btn btn--icon btn--sm" data-idx="' + i + '" aria-label="Quitar diagnóstico"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>'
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
                    alertMsg.innerHTML = '<strong>Sin conexión:</strong> tus datos se están guardando localmente (borrador automático).';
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

<?php endif; ?>
