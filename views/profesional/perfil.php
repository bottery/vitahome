<?php
/**
 * Vista: Mi Perfil (Profesional) — PR-1
 * ============================================================
 * Autogestión (03 §4): biografía, foto, idiomas, vehículo y
 * contacto. Credenciales (registro médico, especialidades,
 * tarifas) SOLO lectura: cambiarlas exige verificación documental.
 */
$perfil = $perfil ?? [];
$niveles = $niveles_idioma ?? [];
$tiposVehiculo = $tipos_vehiculo ?? [];
$icv = $perfil['icv'] ?? [];
$aptitud = $perfil['aptitud'] ?? ['apto' => true, 'razones' => []];
$vehiculo = $perfil['vehiculo'] ?? null;
$tieneFoto = !empty($perfil['avatar']) && preg_match('/^av_\d+_[a-f0-9]+\.(jpg|png)$/', (string)$perfil['avatar']);
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Mi Perfil</h1>
        <p class="text-muted mt-1">Tu presentación ante los pacientes. Los datos verificados (registro, especialidades y tarifas) los gestiona la coordinación.</p>
    </div>

    <div class="d-grid gap-6" style="grid-template-columns: minmax(260px, 1fr) minmax(320px, 2fr); align-items:start;">

        <!-- ══ Columna izquierda: identidad + indicadores (solo lectura) ══ -->
        <div class="d-flex flex-col gap-4">

            <!-- Foto + identidad -->
            <div class="card p-4 text-center">
                <?php if ($tieneFoto): ?>
                    <img src="<?= \Core\View::url('perfil/foto') ?>" alt="Foto de perfil"
                         style="width:96px; height:96px; border-radius:50%; object-fit:cover; margin:0 auto; display:block; border:3px solid var(--color-primary-light, #dbeafe);">
                <?php else: ?>
                    <span class="icon-chip icon-chip--primary icon-chip--lg" style="width:96px; height:96px; margin:0 auto;">
                        <?= \Core\View::component('icon', ['name' => 'stethoscope', 'size' => 40]) ?>
                    </span>
                <?php endif; ?>
                <h2 class="text-lg font-bold mt-3"><?= \Core\View::e(($perfil['nombre'] ?? '') . ' ' . ($perfil['apellido'] ?? '')) ?></h2>
                <p class="text-sm text-secondary"><?= \Core\View::e($perfil['titulo_profesional'] ?? 'Profesional de salud') ?></p>

                <?php if (($aptitud['apto'] ?? false)): ?>
                    <span class="badge badge--success mt-2"><?= \Core\View::component('icon', ['name' => 'shield', 'size' => 12]) ?> Apto para atender</span>
                <?php else: ?>
                    <span class="badge badge--warning mt-2"><?= \Core\View::component('icon', ['name' => 'alert-triangle', 'size' => 12]) ?> Revisión pendiente</span>
                <?php endif; ?>

                <form class="mt-4" method="POST" action="<?= \Core\View::url('profesional/perfil/foto') ?>" enctype="multipart/form-data">
                    <?= \Core\View::csrf() ?>
                    <input class="form-control text-xs" type="file" name="foto" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required>
                    <button type="submit" class="btn btn--secondary btn--sm mt-2" style="width:100%;">
                        <?= \Core\View::component('icon', ['name' => 'image', 'size' => 14]) ?> Actualizar foto
                    </button>
                    <p class="text-xs text-muted mt-1">JPG o PNG, máximo 2 MB.</p>
                </form>
            </div>

            <!-- Indicadores propios -->
            <div class="card p-4">
                <h3 class="text-sm font-bold text-secondary mb-3" style="text-transform:uppercase; letter-spacing:.03em;">Mis indicadores</h3>
                <div class="d-grid gap-3" style="grid-template-columns: 1fr 1fr;">
                    <div>
                        <div class="text-2xl font-bold text-primary"><?= $icv['icv'] !== null ? \Core\View::e((string)$icv['icv']) : '—' ?></div>
                        <div class="text-xs text-muted">ICV (0-100)</div>
                    </div>
                    <div>
                        <div class="text-2xl font-bold text-primary"><?= $icv['promedio'] !== null ? number_format((float)$icv['promedio'], 1) : '—' ?></div>
                        <div class="text-xs text-muted">Calificación (1-5)</div>
                    </div>
                    <div>
                        <div class="text-2xl font-bold"><?= (int)($perfil['total_atenciones'] ?? 0) ?></div>
                        <div class="text-xs text-muted">Atenciones</div>
                    </div>
                    <div>
                        <div class="text-2xl font-bold"><?= (int)($icv['respondidas'] ?? 0) ?></div>
                        <div class="text-xs text-muted">Encuestas</div>
                    </div>
                </div>
                <?php if (!($aptitud['apto'] ?? true)): ?>
                    <div class="alert alert--warning mt-3 text-xs" style="padding:.5rem .75rem;">
                        <?php foreach (($aptitud['razones'] ?? []) as $razon): ?>
                            <div><?= \Core\View::e($razon) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Credenciales verificadas (solo lectura) -->
            <div class="card p-4">
                <h3 class="text-sm font-bold text-secondary mb-3" style="text-transform:uppercase; letter-spacing:.03em;">
                    <?= \Core\View::component('icon', ['name' => 'lock', 'size' => 13, 'class' => 'icon--muted']) ?> Datos verificados
                </h3>
                <dl class="text-sm" style="display:grid; grid-template-columns:auto 1fr; gap:.35rem .75rem;">
                    <dt class="text-muted">Registro</dt>
                    <dd class="font-medium"><?= \Core\View::e($perfil['registro_medico'] ?? '—') ?></dd>
                    <dt class="text-muted">Documento</dt>
                    <dd class="font-medium"><?= \Core\View::e(($perfil['documento_tipo'] ?? '') . ' ' . ($perfil['documento_numero'] ?? '')) ?></dd>
                    <dt class="text-muted">Universidad</dt>
                    <dd class="font-medium"><?= \Core\View::e($perfil['universidad'] ?? '—') ?></dd>
                    <dt class="text-muted">Experiencia</dt>
                    <dd class="font-medium"><?= $perfil['anos_experiencia'] !== null ? (int)$perfil['anos_experiencia'] . ' años' : '—' ?></dd>
                </dl>
                <?php if (!empty($perfil['especialidades'])): ?>
                    <div class="mt-3 d-flex gap-2" style="flex-wrap:wrap;">
                        <?php foreach ($perfil['especialidades'] as $esp): ?>
                            <span class="badge badge--info"><?= \Core\View::e($esp) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($perfil['modalidades'])): ?>
                    <div class="mt-3 text-sm">
                        <?php foreach ($perfil['modalidades'] as $mod): ?>
                            <div class="d-flex" style="justify-content:space-between;">
                                <span class="text-secondary"><?= \Core\View::e($mod['nombre']) ?></span>
                                <span class="font-medium money"><?= $mod['monto'] !== null ? '$' . number_format((float)$mod['monto'], 0, ',', '.') : '—' ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <p class="text-xs text-muted mt-3">¿Cambios en credenciales o tarifas? Escríbenos con el soporte documental — exigen verificación.</p>
            </div>
        </div>

        <!-- ══ Columna derecha: autogestión ══ -->
        <div class="d-flex flex-col gap-4">

            <!-- Contacto y biografía -->
            <div class="card p-4">
                <h3 class="font-bold mb-3 d-flex" style="align-items:center; gap:.5rem;">
                    <span class="icon-chip icon-chip--primary"><?= \Core\View::component('icon', ['name' => 'file-text', 'size' => 16]) ?></span>
                    Presentación y contacto
                </h3>
                <form class="form" method="POST" action="<?= \Core\View::url('profesional/perfil/datos') ?>">
                    <?= \Core\View::csrf() ?>
                    <div class="d-grid gap-4" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                        <div class="form-group">
                            <label class="form-label">Teléfono</label>
                            <input class="form-input" type="tel" name="telefono" maxlength="20"
                                   value="<?= \Core\View::eAttr($perfil['telefono'] ?? '') ?>" placeholder="300 000 0000">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Dirección de consultorio</label>
                            <input class="form-input" type="text" name="direccion_consultorio" maxlength="255"
                                   value="<?= \Core\View::eAttr($perfil['direccion_consultorio'] ?? '') ?>" placeholder="Solo si atiendes en consultorio">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Enlace de consulta virtual</label>
                        <input class="form-input" type="url" name="enlace_consulta_virtual" maxlength="500"
                               value="<?= \Core\View::eAttr($perfil['enlace_consulta_virtual'] ?? '') ?>" placeholder="https://meet…">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Biografía profesional</label>
                        <textarea class="form-textarea" name="biografia" rows="4" maxlength="2000"
                                  placeholder="Cuéntale a tus pacientes quién eres, tu enfoque y tu experiencia."><?= \Core\View::e($perfil['biografia'] ?? '') ?></textarea>
                        <p class="text-xs text-muted mt-1">Visible para los pacientes. Máximo 2000 caracteres.</p>
                    </div>
                    <button type="submit" class="btn btn--primary">Guardar cambios</button>
                </form>
            </div>

            <!-- Idiomas -->
            <div class="card p-4">
                <h3 class="font-bold mb-3 d-flex" style="align-items:center; gap:.5rem;">
                    <span class="icon-chip icon-chip--info"><?= \Core\View::component('icon', ['name' => 'globe', 'size' => 16]) ?></span>
                    Idiomas
                </h3>
                <form class="form" method="POST" action="<?= \Core\View::url('profesional/perfil/idiomas') ?>">
                    <?= \Core\View::csrf() ?>
                    <div id="idiomas-lista" class="d-flex flex-col gap-2">
                        <?php $filasIdioma = !empty($perfil['idiomas']) ? $perfil['idiomas'] : [['idioma' => '', 'nivel' => 'intermedio']]; ?>
                        <?php foreach ($filasIdioma as $fila): ?>
                        <div class="d-grid gap-2 idioma-fila" style="grid-template-columns: 2fr 1fr auto;">
                            <input class="form-input" type="text" name="idioma[]" maxlength="50"
                                   value="<?= \Core\View::eAttr($fila['idioma']) ?>" placeholder="Ej. Español, Inglés…">
                            <select class="form-select" name="nivel[]">
                                <?php foreach ($niveles as $clave => $label): ?>
                                    <option value="<?= \Core\View::eAttr($clave) ?>" <?= $fila['nivel'] === $clave ? 'selected' : '' ?>><?= \Core\View::e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="button" class="btn btn--secondary btn--sm js-quitar-idioma" aria-label="Quitar idioma">
                                <?= \Core\View::component('icon', ['name' => 'x', 'size' => 14]) ?>
                            </button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <template id="idioma-template">
                        <div class="d-grid gap-2 idioma-fila" style="grid-template-columns: 2fr 1fr auto;">
                            <input class="form-input" type="text" name="idioma[]" maxlength="50" placeholder="Ej. Inglés">
                            <select class="form-select" name="nivel[]">
                                <?php foreach ($niveles as $clave => $label): ?>
                                    <option value="<?= \Core\View::eAttr($clave) ?>" <?= $clave === 'intermedio' ? 'selected' : '' ?>><?= \Core\View::e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="button" class="btn btn--secondary btn--sm js-quitar-idioma" aria-label="Quitar idioma">
                                <?= \Core\View::component('icon', ['name' => 'x', 'size' => 14]) ?>
                            </button>
                        </div>
                    </template>
                    <div class="d-flex gap-2 mt-3">
                        <button type="button" id="btn-agregar-idioma" class="btn btn--secondary btn--sm">
                            <?= \Core\View::component('icon', ['name' => 'plus', 'size' => 14]) ?> Agregar idioma
                        </button>
                        <button type="submit" class="btn btn--primary btn--sm">Guardar idiomas</button>
                    </div>
                </form>
            </div>

            <!-- Vehículo -->
            <div class="card p-4">
                <h3 class="font-bold mb-3 d-flex" style="align-items:center; gap:.5rem;">
                    <span class="icon-chip icon-chip--warning"><?= \Core\View::component('icon', ['name' => 'truck', 'size' => 16]) ?></span>
                    Medio de transporte
                </h3>
                <p class="text-sm text-muted mb-3">Cómo te desplazas a los domicilios. Si usas moto o carro, registra la placa y el vencimiento del SOAT.</p>
                <form class="form" method="POST" action="<?= \Core\View::url('profesional/perfil/vehiculo') ?>">
                    <?= \Core\View::csrf() ?>
                    <div class="d-grid gap-4" style="grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));">
                        <div class="form-group">
                            <label class="form-label form-label--required">Tipo</label>
                            <select class="form-select" name="tipo" id="vehiculo-tipo" required>
                                <option value="">Seleccionar…</option>
                                <?php foreach ($tiposVehiculo as $clave => $label): ?>
                                    <option value="<?= \Core\View::eAttr($clave) ?>" <?= ($vehiculo['tipo'] ?? '') === $clave ? 'selected' : '' ?>><?= \Core\View::e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Placa</label>
                            <input class="form-input" type="text" name="placa" maxlength="10" style="text-transform:uppercase;"
                                   value="<?= \Core\View::eAttr($vehiculo['placa'] ?? '') ?>" placeholder="ABC123">
                        </div>
                        <div class="form-group">
                            <label class="form-label">SOAT vence</label>
                            <input class="form-input" type="date" name="soat_vencimiento"
                                   value="<?= \Core\View::eAttr($vehiculo['soat_vencimiento'] ?? '') ?>">
                        </div>
                    </div>
                    <button type="submit" class="btn btn--primary btn--sm">Guardar transporte</button>
                </form>
            </div>

            <!-- Certificado de ingresos (F-3) -->
            <div class="card p-4 d-flex" style="align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap;">
                <div class="d-flex" style="align-items:center; gap:.75rem;">
                    <span class="icon-chip icon-chip--success"><?= \Core\View::component('icon', ['name' => 'receipt', 'size' => 16]) ?></span>
                    <div>
                        <div class="font-medium">Certificado de ingresos</div>
                        <div class="text-xs text-muted">Honorarios girados por período — insumo para tu declaración.</div>
                    </div>
                </div>
                <form method="GET" action="<?= \Core\View::url('') ?>" class="d-flex gap-2" style="align-items:center; flex-wrap:wrap;" target="_blank">
                    <input type="hidden" name="route" value="profesional/certificado-ingresos">
                    <input class="form-input" type="date" name="desde" value="<?= date('Y-01-01') ?>" style="max-width:150px;">
                    <input class="form-input" type="date" name="hasta" value="<?= date('Y-m-d') ?>" style="max-width:150px;">
                    <button type="submit" class="btn btn--secondary btn--sm">
                        <?= \Core\View::component('icon', ['name' => 'download', 'size' => 14]) ?> PDF
                    </button>
                </form>
            </div>

            <!-- Acceso rápido a preferencias -->
            <div class="card p-4 d-flex" style="align-items:center; justify-content:space-between; gap:1rem;">
                <div class="d-flex" style="align-items:center; gap:.75rem;">
                    <span class="icon-chip icon-chip--neutral"><?= \Core\View::component('icon', ['name' => 'bell', 'size' => 16]) ?></span>
                    <div>
                        <div class="font-medium">Preferencias de notificación</div>
                        <div class="text-xs text-muted">Elige qué avisos quieres recibir por correo.</div>
                    </div>
                </div>
                <a class="btn btn--secondary btn--sm" href="<?= \Core\View::url('notificaciones/preferencias') ?>">
                    Configurar <?= \Core\View::component('icon', ['name' => 'chevron-right', 'size' => 14]) ?>
                </a>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var lista = document.getElementById('idiomas-lista');
    var tpl = document.getElementById('idioma-template');
    var btn = document.getElementById('btn-agregar-idioma');
    if (btn && tpl && lista) {
        btn.addEventListener('click', function () {
            lista.appendChild(tpl.content.cloneNode(true));
        });
    }
    if (lista) {
        lista.addEventListener('click', function (e) {
            var quitar = e.target.closest('.js-quitar-idioma');
            if (quitar) { quitar.closest('.idioma-fila').remove(); }
        });
    }
})();
</script>
