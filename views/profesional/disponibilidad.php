<div class="container mt-4">
    <div class="row mb-4">
        <div class="col-12">
            <h2>Gestión de Disponibilidad</h2>
            <p class="text-muted">Configure su horario habitual y gestione bloqueos excepcionales.</p>
        </div>
    </div>

    <!-- SECCIÓN 4: RESUMEN -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card text-white bg-primary mb-3">
                <div class="card-body">
                    <h5 class="card-title">Bloques Habituales</h5>
                    <p class="card-text fs-4"><?= count($rutina) ?> configurados</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-white bg-warning mb-3">
                <div class="card-body">
                    <h5 class="card-title">Bloqueos Activos</h5>
                    <p class="card-text fs-4"><?= count($bloqueos) ?> registros</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-white bg-info mb-3">
                <div class="card-body">
                    <h5 class="card-title">Última Actualización</h5>
                    <p class="card-text fs-4"><?= date('d/m/Y') ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- SECCIÓN 3: ACCIONES RÁPIDAS -->
    <div class="row mb-4">
        <div class="col-12">
            <button class="btn btn-outline-success me-2" onclick="openBloqueoModal('Vacaciones')"><i class="bi bi-airplane"></i> Nueva Vacación</button>
            <button class="btn btn-outline-danger me-2" onclick="openBloqueoModal('Incapacidad')"><i class="bi bi-bandaid"></i> Nueva Incapacidad</button>
            <button class="btn btn-outline-secondary" onclick="openBloqueoModal('Bloqueo Personal')"><i class="bi bi-lock"></i> Nuevo Bloqueo</button>
        </div>
    </div>

    <div class="row">
        <!-- SECCIÓN 1: HORARIO HABITUAL -->
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Horario Habitual</h5>
                </div>
                <div class="card-body">
                    <form id="form-disponibilidad" data-ajax="true" action="<?= \Core\View::url('profesional/disponibilidad/guardar') ?>" method="POST">
                        <?= $_csrf ?>
                        <div id="rutina-container">
                            <?php
                            $dias = [1=>'Lunes', 2=>'Martes', 3=>'Miércoles', 4=>'Jueves', 5=>'Viernes', 6=>'Sábado', 7=>'Domingo'];
                            foreach ($dias as $num => $nombre):
                                $bloquesDia = array_filter($rutina, fn($r) => $r['dia_semana'] == $num);
                            ?>
                            <div class="mb-3 border-bottom pb-2">
                                <h6><?= $nombre ?></h6>
                                <div id="dia-<?= $num ?>">
                                    <?php if(empty($bloquesDia)): ?>
                                        <p class="text-muted small no-bloques">Sin disponibilidad</p>
                                    <?php else: ?>
                                        <?php foreach($bloquesDia as $b): ?>
                                            <div class="input-group input-group-sm mb-2 bloque-row">
                                                <input type="hidden" name="bloques[<?= $num ?>][dia_semana][]" value="<?= $num ?>">
                                                <span class="input-group-text">De</span>
                                                <input type="time" class="form-control" name="bloques[<?= $num ?>][hora_inicio][]" value="<?= substr($b['hora_inicio'], 0, 5) ?>" required>
                                                <span class="input-group-text">a</span>
                                                <input type="time" class="form-control" name="bloques[<?= $num ?>][hora_fin][]" value="<?= substr($b['hora_fin'], 0, 5) ?>" required>
                                                <button class="btn btn-outline-danger btn-sm" type="button" onclick="this.closest('.bloque-row').remove()"><i class="bi bi-trash"></i></button>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                                <button type="button" class="btn btn-sm btn-link text-decoration-none" onclick="agregarBloque(<?= $num ?>)">+ Agregar bloque</button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="d-grid mt-3">
                            <button type="submit" class="btn btn-primary">Guardar Horario</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- SECCIÓN 2: BLOQUEOS -->
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Bloqueos / Excepciones</h5>
                </div>
                <div class="card-body">
                    <?php if(empty($bloqueos)): ?>
                        <div class="alert alert-info">No hay bloqueos activos.</div>
                    <?php else: ?>
                        <div class="list-group">
                            <?php foreach($bloqueos as $b): ?>
                                <div class="list-group-item list-group-item-action flex-column align-items-start">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1 fw-bold"><?= htmlspecialchars($b['motivo']) ?></h6>
                                        <small><span class="badge bg-<?= $b['motivo'] == 'Vacaciones' ? 'success' : ($b['motivo'] == 'Incapacidad' ? 'danger' : 'secondary') ?>"><?= $b['estado'] ?></span></small>
                                    </div>
                                    <p class="mb-1 small">
                                        <strong>Desde:</strong> <?= $b['fecha_inicio'] ?> <?= substr($b['hora_inicio'], 0, 5) ?><br>
                                        <strong>Hasta:</strong> <?= $b['fecha_fin'] ?> <?= substr($b['hora_fin'], 0, 5) ?>
                                    </p>
                                    <?php if($b['observaciones']): ?>
                                        <small class="text-muted d-block mb-2">Obs: <?= htmlspecialchars($b['observaciones']) ?></small>
                                    <?php endif; ?>
                                    <button class="btn btn-sm btn-outline-danger" onclick="eliminarBloqueo(<?= $b['id'] ?>)">Eliminar</button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Bloqueo -->
<div class="modal fade" id="modalBloqueo" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="form-bloqueo" data-ajax="true" action="<?= \Core\View::url('profesional/bloqueos/guardar') ?>" method="POST">
                <?= $_csrf ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="modalBloqueoTitle">Nuevo Bloqueo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Motivo</label>
                        <select name="motivo" id="bloqueo-motivo" class="form-select" required>
                            <option value="Vacaciones">Vacaciones</option>
                            <option value="Incapacidad">Incapacidad</option>
                            <option value="Bloqueo Personal">Bloqueo Personal</option>
                            <option value="Capacitación">Capacitación</option>
                            <option value="Congreso">Congreso</option>
                            <option value="Otro">Otro</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Fecha Inicio</label>
                            <input type="date" name="fecha_inicio" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Fecha Fin</label>
                            <input type="date" name="fecha_fin" class="form-control" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Hora Inicio</label>
                            <input type="time" name="hora_inicio" class="form-control" value="00:00" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Hora Fin</label>
                            <input type="time" name="hora_fin" class="form-control" value="23:59" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Observaciones</label>
                        <textarea name="observaciones" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function agregarBloque(dia) {
    const container = document.getElementById('dia-' + dia);
    const noBloques = container.querySelector('.no-bloques');
    if (noBloques) noBloques.remove();
    
    const html = `
        <div class="input-group input-group-sm mb-2 bloque-row">
            <input type="hidden" name="bloques[${dia}][dia_semana][]" value="${dia}">
            <span class="input-group-text">De</span>
            <input type="time" class="form-control" name="bloques[${dia}][hora_inicio][]" required>
            <span class="input-group-text">a</span>
            <input type="time" class="form-control" name="bloques[${dia}][hora_fin][]" required>
            <button class="btn btn-outline-danger btn-sm" type="button" onclick="this.closest('.bloque-row').remove()"><i class="bi bi-trash"></i></button>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
}

let modalBloqueo;
document.addEventListener('DOMContentLoaded', function() {
    modalBloqueo = new bootstrap.Modal(document.getElementById('modalBloqueo'));
    
    // Interceptar form de disponibilidad
    const formDisp = document.getElementById('form-disponibilidad');
    formDisp.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Re-estructurar datos para enviar array simple de bloques
        const formData = new FormData(formDisp);
        const bloques = [];
        const csrfToken = formData.get('csrf_token') || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        
        for (let dia = 1; dia <= 7; dia++) {
            const diassemana = formData.getAll(`bloques[${dia}][dia_semana][]`);
            const inicios = formData.getAll(`bloques[${dia}][hora_inicio][]`);
            const fines = formData.getAll(`bloques[${dia}][hora_fin][]`);
            
            for(let i=0; i<diassemana.length; i++) {
                bloques.push({
                    dia_semana: diassemana[i],
                    hora_inicio: inicios[i] + (inicios[i].length === 5 ? ':00' : ''),
                    hora_fin: fines[i] + (fines[i].length === 5 ? ':00' : '')
                });
            }
        }
        
        const Toast = window.Toast || { show: (m,t) => alert(m), success: m => alert('Success: '+m), error: m => alert('Error: '+m) };
        const loadingStr = 'Guardando disponibilidad...';
        if(window.Loading) window.Loading.show(loadingStr);
        
        fetch(formDisp.action, {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ bloques: bloques, csrf_token: csrfToken })
        })
        .then(res => res.json())
        .then(data => {
            if(window.Loading) window.Loading.hide();
            if (data.success) {
                Toast.success(data.message);
                setTimeout(() => location.reload(), 1000);
            } else {
                Toast.error(data.message);
            }
        })
        .catch(err => {
            if(window.Loading) window.Loading.hide();
            console.error(err);
            Toast.error('Error de red al guardar.');
        });
    });

    // Interceptar form de bloqueo
    const formBloq = document.getElementById('form-bloqueo');
    formBloq.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(formBloq);
        const Toast = window.Toast || { show: (m,t) => alert(m), success: m => alert('Success: '+m), error: m => alert('Error: '+m) };
        if(window.Loading) window.Loading.show('Registrando bloqueo...');
        
        const params = new URLSearchParams();
        for (const pair of formData) {
            params.append(pair[0], pair[1]);
        }
        
        fetch(formBloq.action, {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: params.toString()
        })
        .then(res => res.json())
        .then(data => {
            if(window.Loading) window.Loading.hide();
            if (data.success) {
                Toast.success(data.message);
                modalBloqueo.hide();
                setTimeout(() => location.reload(), 1000);
            } else {
                Toast.error(data.message);
            }
        })
        .catch(err => {
            if(window.Loading) window.Loading.hide();
            console.error(err);
            Toast.error('Error de red al guardar bloqueo.');
        });
    });
});

function openBloqueoModal(motivo) {
    document.getElementById('bloqueo-motivo').value = motivo;
    document.getElementById('form-bloqueo').reset();
    document.getElementById('bloqueo-motivo').value = motivo; 
    modalBloqueo.show();
}

function eliminarBloqueo(id) {
    if(!confirm('¿Seguro que desea eliminar este bloqueo?')) return;
    
    const Toast = window.Toast || { show: (m,t) => alert(m), success: m => alert('Success: '+m), error: m => alert('Error: '+m) };
    if(window.Loading) window.Loading.show('Eliminando...');
    
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const params = new URLSearchParams();
    params.append('id', id);
    if(csrfToken) params.append('csrf_token', csrfToken);
    
    fetch('<?= \Core\View::url('profesional/bloqueos/eliminar') ?>', {
        method: 'POST',
        headers: { 
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: params.toString()
    })
    .then(res => res.json())
    .then(data => {
        if(window.Loading) window.Loading.hide();
        if (data.success) {
            Toast.success(data.message);
            setTimeout(() => location.reload(), 1000);
        } else {
            Toast.error(data.message);
        }
    })
    .catch(err => {
        if(window.Loading) window.Loading.hide();
        console.error(err);
        Toast.error('Error de red al eliminar.');
    });
}
</script>
