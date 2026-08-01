<?php
/**
 * VitaHome MVP 1.0 — Vista: Mi Perfil (Paciente)
 * ============================================================
 * Archivo:     views/paciente/perfil.php
 * Layout:      main.php
 * Épica 08:    Perfil de Paciente y Dependientes
 *
 * Variables:
 *   $perfil        → Datos usuario + paciente
 *   $beneficiarios → Dependientes del paciente
 *   $direcciones   → Direcciones de atención
 *   $ciudades      → Catálogo de ciudades
 */

$perfil        = $perfil ?? [];
$beneficiarios = $beneficiarios ?? [];
$direcciones   = $direcciones ?? [];
$ciudades      = $ciudades ?? [];

$parentescos = [
    'hijo' => 'Hijo', 'hija' => 'Hija', 'padre' => 'Padre', 'madre' => 'Madre',
    'conyuge' => 'Cónyuge', 'hermano' => 'Hermano', 'hermana' => 'Hermana', 'otro' => 'Otro'
];
$tiposDocumento = ['CC', 'CE', 'TI', 'PP', 'RC', 'PA'];
?>

<div class="panel">
    <div class="panel__header mb-6 d-flex justify-between items-center flex-wrap gap-4">
        <div>
            <h1 class="text-2xl font-bold text-primary">Mi Perfil</h1>
            <p class="text-muted mt-1">Administra tus datos personales, dependientes y direcciones de atención.</p>
            <?php if (!empty($perfil['uuid_publico'])): ?>
                <p class="text-xs text-muted mt-1">ID público: <code><?= \Core\View::e($perfil['uuid_publico']) ?></code></p>
            <?php endif; ?>
        </div>
        <a href="<?= \Core\View::url('paciente/perfil/exportar') ?>" class="btn btn--outline-primary btn--sm">
            <?= \Core\View::component('icon', ['name' => 'file-text', 'size' => 16]) ?> Descargar mis datos
        </a>
    </div>

    <!-- ==========================================
         SECCIÓN 1: Datos Personales
         ========================================== -->
    <div class="panel mb-8">
        <h2 class="text-xl font-semibold text-primary mb-4">Datos Personales</h2>

        <form class="form" method="POST" action="<?= \Core\View::url('paciente/perfil/actualizar') ?>">
            <?= \Core\View::csrf() ?>

            <div class="d-grid gap-4" style="grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));">
                <div class="form-group">
                    <label class="form-label">Nombre</label>
                    <input class="form-input" type="text" value="<?= \Core\View::eAttr(($perfil['nombre'] ?? '') . ' ' . ($perfil['apellido'] ?? '')) ?>" disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Correo</label>
                    <input class="form-input" type="email" value="<?= \Core\View::eAttr($perfil['email'] ?? '') ?>" disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Documento</label>
                    <input class="form-input" type="text" value="<?= \Core\View::eAttr(($perfil['documento_tipo'] ?? '') . ' ' . ($perfil['documento_numero'] ?? '')) ?>" disabled>
                </div>
                <div class="form-group">
                    <label class="form-label" for="perfil-telefono">Teléfono</label>
                    <input class="form-input" type="tel" id="perfil-telefono" name="telefono"
                           value="<?= \Core\View::eAttr($perfil['telefono'] ?? '') ?>" placeholder="300 000 0000">
                </div>
                <div class="form-group">
                    <label class="form-label" for="perfil-fnac">Fecha de nacimiento</label>
                    <input class="form-input" type="date" id="perfil-fnac" name="fecha_nacimiento"
                           value="<?= \Core\View::eAttr($perfil['fecha_nacimiento'] ?? '') ?>" max="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="perfil-genero">Género</label>
                    <select class="form-input" id="perfil-genero" name="genero">
                        <option value="">— Seleccionar —</option>
                        <option value="F" <?= ($perfil['genero'] ?? '') === 'F' ? 'selected' : '' ?>>Femenino</option>
                        <option value="M" <?= ($perfil['genero'] ?? '') === 'M' ? 'selected' : '' ?>>Masculino</option>
                        <option value="O" <?= ($perfil['genero'] ?? '') === 'O' ? 'selected' : '' ?>>Otro</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="perfil-sangre">Tipo de sangre</label>
                    <select class="form-input" id="perfil-sangre" name="tipo_sangre">
                        <option value="">— Seleccionar —</option>
                        <?php foreach (['O+','O-','A+','A-','B+','B-','AB+','AB-'] as $ts): ?>
                            <option value="<?= $ts ?>" <?= ($perfil['tipo_sangre'] ?? '') === $ts ? 'selected' : '' ?>><?= $ts ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <!-- P-5: perfil ampliado -->
                <div class="form-group">
                    <label class="form-label" for="perfil-ecivil">Estado civil</label>
                    <select class="form-input" id="perfil-ecivil" name="estado_civil">
                        <option value="">— Seleccionar —</option>
                        <?php foreach (['soltero' => 'Soltero(a)', 'casado' => 'Casado(a)', 'union_libre' => 'Unión libre', 'separado' => 'Separado(a)', 'divorciado' => 'Divorciado(a)', 'viudo' => 'Viudo(a)'] as $v => $l): ?>
                            <option value="<?= $v ?>" <?= ($perfil['estado_civil'] ?? '') === $v ? 'selected' : '' ?>><?= $l ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="perfil-nacionalidad">Nacionalidad</label>
                    <input class="form-input" type="text" id="perfil-nacionalidad" name="nacionalidad" maxlength="60"
                           value="<?= \Core\View::eAttr($perfil['nacionalidad'] ?? 'Colombiana') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="perfil-sexo">Sexo biológico</label>
                    <select class="form-input" id="perfil-sexo" name="sexo_biologico">
                        <option value="">— Seleccionar —</option>
                        <?php foreach (['femenino' => 'Femenino', 'masculino' => 'Masculino', 'intersexual' => 'Intersexual', 'no_informado' => 'Prefiero no informarlo'] as $v => $l): ?>
                            <option value="<?= $v ?>" <?= ($perfil['sexo_biologico'] ?? '') === $v ? 'selected' : '' ?>><?= $l ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="form-help text-xs text-muted">Dato clínico, separado de tu identidad de género.</span>
                </div>
            </div>

            <div class="d-grid gap-4 mt-4" style="grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));">
                <div class="form-group">
                    <label class="form-label" for="perfil-alergias">Alergias</label>
                    <textarea class="form-input" id="perfil-alergias" name="alergias" rows="2"
                              placeholder="Ej: penicilina, mariscos..."><?= \Core\View::e($perfil['alergias'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label" for="perfil-condiciones">Condiciones preexistentes</label>
                    <textarea class="form-input" id="perfil-condiciones" name="condiciones_preexistentes" rows="2"
                              placeholder="Ej: hipertensión, diabetes..."><?= \Core\View::e($perfil['condiciones_preexistentes'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label" for="perfil-ce-nombre">Contacto de emergencia</label>
                    <input class="form-input mb-2" type="text" id="perfil-ce-nombre" name="contacto_emergencia_nombre"
                           value="<?= \Core\View::eAttr($perfil['contacto_emergencia_nombre'] ?? '') ?>" placeholder="Nombre completo">
                    <input class="form-input" type="tel" name="contacto_emergencia_telefono"
                           value="<?= \Core\View::eAttr($perfil['contacto_emergencia_telefono'] ?? '') ?>" placeholder="Teléfono">
                </div>
            </div>

            <button type="submit" class="btn btn--primary mt-4">Guardar cambios</button>
        </form>
    </div>

    <!-- ==========================================
         SECCIÓN 2: Dependientes (Beneficiarios)
         ========================================== -->
    <div class="panel mb-8">
        <h2 class="text-xl font-semibold text-primary mb-4">Mis Dependientes</h2>

        <?php if (empty($beneficiarios)): ?>
            <div class="empty-state py-6">
                <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'users', 'size' => 30]) ?></span></div>
                <p class="empty-state__desc">Aún no has registrado dependientes. Agrégalos para solicitar servicios en su nombre.</p>
            </div>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table class="perfil-table">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Documento</th>
                            <th>Parentesco</th>
                            <th>Nacimiento</th>
                            <th>Estado</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($beneficiarios as $b): ?>
                        <tr>
                            <td><?= \Core\View::e($b['nombre'] . ' ' . $b['apellido']) ?></td>
                            <td><?= \Core\View::e($b['documento_tipo'] . ' ' . $b['documento_numero']) ?></td>
                            <td><?= \Core\View::e($parentescos[$b['parentesco']] ?? $b['parentesco']) ?></td>
                            <td><?= \Core\View::e($b['fecha_nacimiento'] ?? '—') ?></td>
                            <td>
                                <span class="badge <?= $b['activo'] ? 'badge--success' : 'badge--muted' ?>">
                                    <?= $b['activo'] ? 'Activo' : 'Inactivo' ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" action="<?= \Core\View::url('paciente/beneficiarios/toggle') ?>" style="display:inline;">
                                    <?= \Core\View::csrf() ?>
                                    <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                                    <button type="submit" class="btn btn--sm btn--outline">
                                        <?= $b['activo'] ? 'Desactivar' : 'Reactivar' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <details class="mt-4">
            <summary class="btn btn--secondary" style="display:inline-flex; cursor:pointer;"><?= \Core\View::component('icon', ['name' => 'plus', 'size' => 16]) ?> Agregar dependiente</summary>
            <form class="form mt-4" method="POST" action="<?= \Core\View::url('paciente/beneficiarios/crear') ?>">
                <?= \Core\View::csrf() ?>
                <div class="d-grid gap-4" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                    <div class="form-group">
                        <label class="form-label form-label--required">Nombre</label>
                        <input class="form-input" type="text" name="nombre" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label form-label--required">Apellido</label>
                        <input class="form-input" type="text" name="apellido" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label form-label--required">Tipo de documento</label>
                        <select class="form-input" name="documento_tipo" required>
                            <?php foreach ($tiposDocumento as $td): ?>
                                <option value="<?= $td ?>"><?= $td ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label form-label--required">Número de documento</label>
                        <input class="form-input" type="text" name="documento_numero" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label form-label--required">Parentesco</label>
                        <select class="form-input" name="parentesco" required>
                            <?php foreach ($parentescos as $val => $label): ?>
                                <option value="<?= $val ?>"><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Fecha de nacimiento</label>
                        <input class="form-input" type="date" name="fecha_nacimiento" max="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Género</label>
                        <select class="form-input" name="genero">
                            <option value="">— Seleccionar —</option>
                            <option value="F">Femenino</option>
                            <option value="M">Masculino</option>
                            <option value="O">Otro</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Alergias</label>
                        <input class="form-input" type="text" name="alergias">
                    </div>
                </div>
                <button type="submit" class="btn btn--primary mt-4">Registrar dependiente</button>
            </form>
        </details>
    </div>

    <!-- ==========================================
         SECCIÓN 3: Direcciones
         ========================================== -->
    <div class="panel">
        <h2 class="text-xl font-semibold text-primary mb-4">Mis Direcciones</h2>

        <?php if (empty($direcciones)): ?>
            <div class="empty-state py-6">
                <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'map-pin', 'size' => 30]) ?></span></div>
                <p class="empty-state__desc">Registra al menos una dirección para solicitar servicios a domicilio.</p>
            </div>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table class="perfil-table">
                    <thead>
                        <tr>
                            <th>Etiqueta</th>
                            <th>Dirección</th>
                            <th>Ciudad</th>
                            <th>Barrio</th>
                            <th>Estado</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($direcciones as $d): ?>
                        <tr>
                            <td>
                                <?= \Core\View::e($d['etiqueta'] ?? 'Dirección') ?>
                                <?php if ($d['principal']): ?>
                                    <span class="badge badge--info">Principal</span>
                                <?php endif; ?>
                            </td>
                            <td><?= \Core\View::e($d['direccion'] . ($d['complemento'] ? ' — ' . $d['complemento'] : '')) ?></td>
                            <td><?= \Core\View::e($d['ciudad']) ?></td>
                            <td><?= \Core\View::e($d['barrio'] ?? '—') ?></td>
                            <td>
                                <span class="badge <?= $d['activo'] ? 'badge--success' : 'badge--muted' ?>">
                                    <?= $d['activo'] ? 'Activa' : 'Inactiva' ?>
                                </span>
                            </td>
                            <td style="white-space:nowrap;">
                                <?php if ($d['activo'] && !$d['principal']): ?>
                                <form method="POST" action="<?= \Core\View::url('paciente/direcciones/principal') ?>" style="display:inline;">
                                    <?= \Core\View::csrf() ?>
                                    <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                                    <button type="submit" class="btn btn--sm btn--outline">Hacer principal</button>
                                </form>
                                <?php endif; ?>
                                <form method="POST" action="<?= \Core\View::url('paciente/direcciones/toggle') ?>" style="display:inline;">
                                    <?= \Core\View::csrf() ?>
                                    <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                                    <button type="submit" class="btn btn--sm btn--outline">
                                        <?= $d['activo'] ? 'Desactivar' : 'Reactivar' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <details class="mt-4">
            <summary class="btn btn--secondary" style="display:inline-flex; cursor:pointer;"><?= \Core\View::component('icon', ['name' => 'plus', 'size' => 16]) ?> Agregar dirección</summary>
            <form class="form mt-4" method="POST" action="<?= \Core\View::url('paciente/direcciones/crear') ?>">
                <?= \Core\View::csrf() ?>
                <div class="d-grid gap-4" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                    <div class="form-group">
                        <label class="form-label">Etiqueta</label>
                        <input class="form-input" type="text" name="etiqueta" placeholder="Casa, Oficina...">
                    </div>
                    <div class="form-group">
                        <label class="form-label form-label--required">Dirección</label>
                        <input class="form-input" type="text" name="direccion" placeholder="Calle 10 # 20-30" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Complemento</label>
                        <input class="form-input" type="text" name="complemento" placeholder="Apto 501, Torre B...">
                    </div>
                    <div class="form-group">
                        <label class="form-label form-label--required">Ciudad</label>
                        <select class="form-input" name="ciudad_id" required>
                            <option value="">— Seleccionar —</option>
                            <?php foreach ($ciudades as $c): ?>
                                <option value="<?= (int)$c['id'] ?>"><?= \Core\View::e($c['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Barrio</label>
                        <input class="form-input" type="text" name="barrio">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Indicaciones</label>
                        <input class="form-input" type="text" name="indicaciones" placeholder="Portería, referencias...">
                    </div>
                </div>
                <button type="submit" class="btn btn--primary mt-4">Registrar dirección</button>
            </form>
        </details>
    </div>

    <!-- ==========================================
         CONTACTOS DE EMERGENCIA (P-1)
         ========================================== -->
    <?php $contactos = $contactos ?? []; ?>
    <div class="panel p-6 mt-6">
        <h2 class="text-xl font-semibold text-primary mb-1">Contactos de Emergencia</h2>
        <p class="text-muted text-sm mb-4">A quién llamamos si algo ocurre durante una atención.</p>

        <?php if (empty($contactos)): ?>
            <div class="alert alert--warning mb-4">
                Aún no tienes contactos de emergencia registrados. Te recomendamos agregar al menos uno.
            </div>
        <?php else: ?>
            <div class="table-responsive mb-4">
                <table class="perfil-table">
                    <thead>
                        <tr><th>Nombre</th><th>Parentesco</th><th>Teléfono</th><th>Alterno</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($contactos as $ct): ?>
                        <tr>
                            <td>
                                <?= \Core\View::e($ct['nombre']) ?>
                                <?php if ((int)$ct['es_principal'] === 1): ?>
                                    <span class="badge badge--primary" style="font-size:10px;">Principal</span>
                                <?php endif; ?>
                            </td>
                            <td><?= \Core\View::e($ct['parentesco'] ?? '—') ?></td>
                            <td><?= \Core\View::e($ct['telefono']) ?></td>
                            <td><?= \Core\View::e($ct['telefono_alt'] ?? '—') ?></td>
                            <td class="text-right" style="white-space:nowrap;">
                                <?php if ((int)$ct['es_principal'] !== 1): ?>
                                    <form method="POST" action="<?= \Core\View::url('paciente/contactos/principal') ?>" style="display:inline;">
                                        <?= \Core\View::csrf() ?>
                                        <input type="hidden" name="id" value="<?= (int)$ct['id'] ?>">
                                        <button type="submit" class="btn btn--outline-primary btn--sm">Hacer principal</button>
                                    </form>
                                <?php endif; ?>
                                <form method="POST" action="<?= \Core\View::url('paciente/contactos/eliminar') ?>" style="display:inline;"
                                      onsubmit="return confirm('¿Eliminar este contacto de emergencia?');">
                                    <?= \Core\View::csrf() ?>
                                    <input type="hidden" name="id" value="<?= (int)$ct['id'] ?>">
                                    <button type="submit" class="btn btn--outline-error btn--sm">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <details>
            <summary class="btn btn--secondary" style="display:inline-flex; cursor:pointer;"><?= \Core\View::component('icon', ['name' => 'plus', 'size' => 16]) ?> Agregar contacto</summary>
            <form class="form mt-4" method="POST" action="<?= \Core\View::url('paciente/contactos/crear') ?>">
                <?= \Core\View::csrf() ?>
                <div class="d-grid gap-4" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">
                    <div class="form-group">
                        <label class="form-label form-label--required">Nombre</label>
                        <input class="form-input" type="text" name="nombre" required maxlength="100">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Parentesco</label>
                        <input class="form-input" type="text" name="parentesco" placeholder="Hijo, cónyuge..." maxlength="50">
                    </div>
                    <div class="form-group">
                        <label class="form-label form-label--required">Teléfono</label>
                        <input class="form-input" type="tel" name="telefono" required maxlength="20">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Teléfono alterno</label>
                        <input class="form-input" type="tel" name="telefono_alt" maxlength="20">
                    </div>
                </div>
                <button type="submit" class="btn btn--primary mt-4">Registrar contacto</button>
            </form>
        </details>
    </div>

    <!-- ==========================================
         FAMILIARES AUTORIZADOS (P-4)
         ========================================== -->
    <?php
    $familiares = $familiares ?? [];
    $autorizaciones = $autorizaciones ?? [];
    ?>
    <div class="panel p-6 mt-6">
        <h2 class="text-xl font-semibold text-primary mb-1">Familiares Autorizados</h2>
        <p class="text-muted text-sm mb-4">Personas autorizadas a recibir información administrativa, gestionar citas o acompañarte. Distinto de un beneficiario: el familiar autorizado gestiona o acompaña, no recibe servicios.</p>

        <?php if (empty($familiares)): ?>
            <div class="alert alert--info mb-4">Aún no has autorizado a nadie.</div>
        <?php else: ?>
            <div class="table-responsive mb-4">
                <table class="perfil-table">
                    <thead><tr><th>Nombre</th><th>Documento</th><th>Parentesco</th><th>Autorizado para</th><th>Vigencia</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($familiares as $fam): ?>
                        <?php $vigente = (int)$fam['vigente'] === 1; ?>
                        <tr<?= $vigente ? '' : ' style="opacity:.6;"' ?>>
                            <td><?= \Core\View::e($fam['nombre']) ?></td>
                            <td class="text-sm"><?= \Core\View::e($fam['documento']) ?></td>
                            <td class="text-sm"><?= \Core\View::e($fam['parentesco'] ?? '—') ?></td>
                            <td class="text-xs">
                                <?php foreach (explode(',', (string)$fam['autorizado_para']) as $aut): ?>
                                    <span class="badge badge--info" style="font-size:10px;"><?= \Core\View::e($autorizaciones[$aut] ?? $aut) ?></span>
                                <?php endforeach; ?>
                            </td>
                            <td class="text-sm">
                                <?php if ($vigente): ?>
                                    <span class="badge badge--success"><?= $fam['vigente_hasta'] ? 'Hasta ' . \Core\View::e($fam['vigente_hasta']) : 'Vigente' ?></span>
                                <?php else: ?>
                                    <span class="badge badge--muted">Revocada</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right">
                                <?php if ($vigente): ?>
                                <form method="POST" action="<?= \Core\View::url('paciente/familiares/revocar') ?>" style="display:inline;"
                                      onsubmit="return confirm('¿Revocar esta autorización? Quedará en el historial.');">
                                    <?= \Core\View::csrf() ?>
                                    <input type="hidden" name="id" value="<?= (int)$fam['id'] ?>">
                                    <button type="submit" class="btn btn--outline-error btn--sm">Revocar</button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <details>
            <summary class="btn btn--secondary" style="display:inline-flex; cursor:pointer;"><?= \Core\View::component('icon', ['name' => 'plus', 'size' => 16]) ?> Autorizar familiar</summary>
            <form class="form mt-4" method="POST" action="<?= \Core\View::url('paciente/familiares/autorizar') ?>">
                <?= \Core\View::csrf() ?>
                <div class="d-grid gap-4" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">
                    <div class="form-group">
                        <label class="form-label form-label--required">Nombre</label>
                        <input class="form-input" type="text" name="nombre" required maxlength="120">
                    </div>
                    <div class="form-group">
                        <label class="form-label form-label--required">Documento</label>
                        <input class="form-input" type="text" name="documento" required maxlength="30">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Parentesco</label>
                        <input class="form-input" type="text" name="parentesco" maxlength="50" placeholder="Hija, cónyuge...">
                    </div>
                    <div class="form-group">
                        <label class="form-label form-label--required">Teléfono</label>
                        <input class="form-input" type="tel" name="telefono" required maxlength="20">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Vigente hasta (opcional)</label>
                        <input class="form-input" type="date" name="vigente_hasta">
                    </div>
                </div>
                <div class="form-group mt-2">
                    <label class="form-label form-label--required">Autorizado para</label>
                    <div class="d-flex gap-4 flex-wrap">
                        <?php foreach ($autorizaciones as $clave => $label): ?>
                        <label class="d-flex items-center gap-2 text-sm" style="cursor:pointer;">
                            <input type="checkbox" name="autorizado_para[]" value="<?= \Core\View::e($clave) ?>">
                            <?= \Core\View::e($label) ?>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <button type="submit" class="btn btn--primary mt-3">Autorizar</button>
            </form>
        </details>
    </div>

    <!-- ==========================================
         MI ASEGURAMIENTO (P-2)
         ========================================== -->
    <?php
    $afiliaciones = $afiliaciones ?? [];
    $aseguradoras = $aseguradoras ?? [];
    $tiposAseg = \App\Services\AseguramientoService::TIPOS;
    ?>
    <div class="panel p-6 mt-6">
        <h2 class="text-xl font-semibold text-primary mb-1">Mi Aseguramiento</h2>
        <p class="text-muted text-sm mb-4">Declara tu EPS, medicina prepagada o seguro particular. Registrarlo no implica cobertura del servicio: es información para tu atención.</p>

        <?php if (empty($afiliaciones)): ?>
            <div class="alert alert--info mb-4">
                Aún no has declarado ninguna afiliación.
            </div>
        <?php else: ?>
            <div class="table-responsive mb-4">
                <table class="perfil-table">
                    <thead>
                        <tr><th>Aseguradora</th><th>Tipo</th><th>Nº afiliación</th><th>Vigencia</th><th>Estado</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($afiliaciones as $af): ?>
                        <?php $vigente = $af['vigente_hasta'] === null; ?>
                        <tr<?= $vigente ? '' : ' style="opacity:.6;"' ?>>
                            <td><?= \Core\View::e($af['aseguradora']) ?></td>
                            <td><?= \Core\View::e($tiposAseg[$af['tipo']] ?? $af['tipo']) ?></td>
                            <td><?= \Core\View::e($af['numero_afiliacion'] ?? '—') ?></td>
                            <td class="text-sm">
                                <?= \Core\View::e($af['vigente_desde']) ?>
                                <?= $vigente ? '' : ' → ' . \Core\View::e($af['vigente_hasta']) ?>
                            </td>
                            <td>
                                <?php if (!$vigente): ?>
                                    <span class="badge badge--muted">Historial</span>
                                <?php elseif ((int)$af['verificado'] === 1): ?>
                                    <span class="badge badge--success">Verificada</span>
                                <?php else: ?>
                                    <span class="badge badge--info">Declarada</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right">
                                <?php if ($vigente): ?>
                                    <form method="POST" action="<?= \Core\View::url('paciente/perfil/aseguramiento/retirar') ?>" style="display:inline;"
                                          onsubmit="return confirm('¿Retirar esta afiliación? Quedará en tu historial.');">
                                        <?= \Core\View::csrf() ?>
                                        <input type="hidden" name="id" value="<?= (int)$af['id'] ?>">
                                        <button type="submit" class="btn btn--outline-error btn--sm">Retirar</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <details>
            <summary class="btn btn--secondary" style="display:inline-flex; cursor:pointer;"><?= \Core\View::component('icon', ['name' => 'plus', 'size' => 16]) ?> Declarar afiliación</summary>
            <form class="form mt-4" method="POST" action="<?= \Core\View::url('paciente/perfil/aseguramiento') ?>">
                <?= \Core\View::csrf() ?>
                <div class="d-grid gap-4" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
                    <div class="form-group">
                        <label class="form-label form-label--required">Aseguradora</label>
                        <select class="form-select" name="aseguradora_id" required>
                            <option value="">Selecciona…</option>
                            <?php foreach ($aseguradoras as $tipo => $lista): ?>
                                <optgroup label="<?= \Core\View::e($tiposAseg[$tipo] ?? $tipo) ?>">
                                    <?php foreach ($lista as $a): ?>
                                        <option value="<?= (int)$a['id'] ?>"><?= \Core\View::e($a['nombre']) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Número de afiliación</label>
                        <input class="form-input" type="text" name="numero_afiliacion" maxlength="50" placeholder="Opcional">
                    </div>
                </div>
                <p class="text-muted text-xs mt-2">Si ya tienes una afiliación vigente del mismo tipo, la nueva la reemplaza y la anterior queda en tu historial.</p>
                <button type="submit" class="btn btn--primary mt-3">Declarar</button>
            </form>
        </details>
    </div>
</div>

<style>
.perfil-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.9rem;
}
.perfil-table th, .perfil-table td {
    padding: 0.6rem 0.9rem;
    text-align: left;
    border-bottom: 1px solid var(--color-border, #e2e8f0);
}
.perfil-table th {
    color: var(--color-text-muted, #64748b);
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}
.badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 0.72rem;
    font-weight: 600;
}
.badge--success { background: #dcfce7; color: #166534; }
.badge--muted   { background: #e2e8f0; color: #475569; }
.badge--info    { background: #e0f2fe; color: #075985; }
</style>
