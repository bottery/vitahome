<?php
/**
 * Vista: Crear Usuario Interno (Admin)
 * ============================================================
 * Alta de profesionales y coordinadores con contraseña temporal.
 * Para profesionales captura el perfil operativo mínimo
 * (especialidad, modalidades y tarifa) para que puedan operar
 * apenas configuren su disponibilidad.
 */
$especialidades  = $especialidades ?? [];
$modalidades     = $modalidades ?? [];
$rolesPermitidos = $rolesPermitidos ?? [2, 3];

// Roles internos que se crean desde este módulo (los pacientes se
// registran solos). El controlador pasa cuáles puede otorgar el actor:
// coordinador → solo profesional; admin → todos salvo superadmin.
$catalogoRoles = [
    2 => ['nombre' => 'Profesional de la salud', 'desc' => 'Presta los servicios médicos a domicilio'],
    3 => ['nombre' => 'Coordinador operativo',   'desc' => 'Gestiona solicitudes, asignaciones y verificación de pagos'],
    4 => ['nombre' => 'Administrador',            'desc' => 'Gestión completa de la plataforma'],
    7 => ['nombre' => 'Contabilidad',             'desc' => 'Nómina, conciliación y cierres (segregación de funciones)'],
    6 => ['nombre' => 'Auditor',                  'desc' => 'Solo lectura estructural para auditoría y cumplimiento'],
    5 => ['nombre' => 'Superadministrador',       'desc' => 'Control total, incluidos permisos críticos'],
];
$rolesDisponibles = array_filter($catalogoRoles, fn($rid) => in_array($rid, $rolesPermitidos, true), ARRAY_FILTER_USE_KEY);
$soloProfesional  = $rolesPermitidos === [2];
?>

<div class="panel max-w-2xl mx-auto">
    <div class="panel__header">
        <h1 class="text-2xl font-bold text-primary"><?= $soloProfesional ? 'Registrar Profesional' : 'Crear Usuario' ?></h1>
        <p class="text-muted mt-2">
            <?= $soloProfesional
                ? 'Alta de profesionales de la salud. Se generará una contraseña temporal que deberás compartir de forma segura.'
                : 'Alta de usuarios internos. Se generará una contraseña temporal que deberás compartir de forma segura.' ?>
        </p>
    </div>

    <form class="p-5" method="POST" action="<?= \Core\View::url('admin/usuarios/crear') ?>">
        <?= \Core\Csrf::tokenField() ?>

        <div class="form__section">
            <h2 class="form__section-title">Rol y Datos Personales</h2>

            <div class="form-group">
                <label class="form-label form-label--required" for="rol_id">Rol</label>
                <select class="form-select" id="rol_id" name="rol_id" required onchange="toggleCamposProfesional(this.value)" <?= $soloProfesional ? 'aria-readonly="true"' : '' ?>>
                    <?php if (!$soloProfesional): ?>
                        <option value="">Seleccione un rol</option>
                    <?php endif; ?>
                    <?php foreach ($rolesDisponibles as $rid => $rol): ?>
                        <option value="<?= (int)$rid ?>" data-desc="<?= \Core\View::e($rol['desc']) ?>" <?= $soloProfesional && $rid === 2 ? 'selected' : '' ?>><?= \Core\View::e($rol['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="form-help text-xs text-muted" id="rol-desc"><?= $soloProfesional
                    ? 'Como coordinador solo puedes registrar profesionales de la salud.'
                    : 'Los pacientes no se crean aquí: se registran solos desde la página pública.' ?></span>
            </div>

            <div class="form__row form__row--2">
                <div class="form-group">
                    <label class="form-label form-label--required" for="nombre">Nombre</label>
                    <input type="text" class="form-input" id="nombre" name="nombre" required maxlength="100">
                </div>
                <div class="form-group">
                    <label class="form-label form-label--required" for="apellido">Apellido</label>
                    <input type="text" class="form-input" id="apellido" name="apellido" required maxlength="100">
                </div>
            </div>

            <div class="form__row form__row--2">
                <div class="form-group">
                    <label class="form-label form-label--required" for="documento_tipo">Tipo de Documento</label>
                    <select class="form-select" id="documento_tipo" name="documento_tipo" required>
                        <option value="CC">Cédula de Ciudadanía</option>
                        <option value="CE">Cédula de Extranjería</option>
                        <option value="PP">Pasaporte</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label form-label--required" for="documento_numero">Número de Documento</label>
                    <input type="text" class="form-input" id="documento_numero" name="documento_numero" required maxlength="20">
                </div>
            </div>

            <div class="form__row form__row--2">
                <div class="form-group">
                    <label class="form-label form-label--required" for="email">Correo electrónico</label>
                    <input type="email" class="form-input" id="email" name="email" required maxlength="255">
                </div>
                <div class="form-group">
                    <label class="form-label" for="telefono">Teléfono <span class="text-muted">(opcional)</span></label>
                    <input type="tel" class="form-input" id="telefono" name="telefono" maxlength="20">
                </div>
            </div>
        </div>

        <!-- Perfil profesional (solo rol 2) -->
        <div class="form__section" id="campos-profesional" style="display:none;">
            <h2 class="form__section-title">Perfil Profesional</h2>

            <div class="form__row form__row--2">
                <div class="form-group">
                    <label class="form-label" for="registro_medico">Registro médico / profesional</label>
                    <input type="text" class="form-input" id="registro_medico" name="registro_medico" maxlength="50">
                </div>
                <div class="form-group">
                    <label class="form-label" for="titulo_profesional">Título profesional</label>
                    <input type="text" class="form-input" id="titulo_profesional" name="titulo_profesional" maxlength="150" placeholder="Ej: Médico General">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label form-label--required" for="especialidad_id">Especialidad</label>
                <select class="form-select" id="especialidad_id" name="especialidad_id">
                    <option value="">Seleccione una especialidad</option>
                    <?php foreach ($especialidades as $esp): ?>
                        <option value="<?= (int)$esp['id'] ?>"><?= \Core\View::e($esp['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label form-label--required">Modalidades que atiende</label>
                <div class="d-flex flex-wrap gap-4">
                    <?php foreach ($modalidades as $mod): ?>
                        <label class="d-flex items-center gap-2">
                            <input type="checkbox" name="modalidades[]" value="<?= (int)$mod['id'] ?>">
                            <span><?= \Core\View::e(ucfirst($mod['nombre'])) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label form-label--required" for="tarifa">Tarifa por servicio (COP)</label>
                <input type="number" class="form-input" id="tarifa" name="tarifa" min="0" step="1000" placeholder="Ej: 120000">
                <span class="form-help text-xs text-muted">Se aplica a todas las modalidades seleccionadas. El profesional podrá gestionar su disponibilidad al ingresar.</span>
            </div>
        </div>

        <div class="form-actions">
            <a href="<?= \Core\View::url('admin/usuarios') ?>" class="btn btn--outline-primary">Cancelar</a>
            <button type="submit" class="btn btn--primary">Crear usuario</button>
        </div>
    </form>
</div>

<script>
    function toggleCamposProfesional(rolId) {
        var seccion = document.getElementById('campos-profesional');
        var esProfesional = rolId === '2';
        seccion.style.display = esProfesional ? 'block' : 'none';
        document.getElementById('especialidad_id').required = esProfesional;
        document.getElementById('tarifa').required = esProfesional;

        var sel = document.getElementById('rol_id');
        var opcion = sel.options[sel.selectedIndex];
        var ayuda = document.getElementById('rol-desc');
        ayuda.textContent = (opcion && opcion.dataset.desc)
            ? opcion.dataset.desc
            : ayuda.textContent;
    }

    // Si el rol viene preseleccionado (coordinador: solo profesional),
    // mostrar de una vez el perfil profesional
    (function () {
        var sel = document.getElementById('rol_id');
        if (sel.value) toggleCamposProfesional(sel.value);
    })();
</script>
