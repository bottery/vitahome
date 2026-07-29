<?php
/**
 * Vista: Lecturas clínicas (CO-1)
 * ============================================================
 * Registro de accesos a historias clínicas (04 §1.3): quién abrió
 * qué expediente, con qué rol y motivo. Solo lectura.
 */
$resultado = $resultado ?? ['filas' => [], 'total' => 0, 'pagina' => 1, 'paginas' => 1];
$motivos = [
    'atencion_activa' => 'Atención activa', 'autoria' => 'Autoría propia',
    'consulta_propia' => 'Consulta propia', 'auditoria' => 'Auditoría',
    'administrativo_autorizado' => 'Administrativo autorizado',
];
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Lecturas clínicas</h1>
        <p class="text-muted mt-1">Toda apertura de una historia clínica queda registrada con actor, rol y motivo. <?= number_format((int)$resultado['total'], 0, ',', '.') ?> lectura(s).</p>
    </div>

    <?php if (empty($resultado['filas'])): ?>
        <div class="empty-state py-8">
            <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'eye', 'size' => 30]) ?></span></div>
            <h3 class="empty-state__title">Sin lecturas registradas</h3>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="users-table" style="width:100%;">
                <thead>
                    <tr><th>Fecha</th><th>Lector</th><th>Rol</th><th>Paciente</th><th>Evolución</th><th>Motivo</th><th>IP</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($resultado['filas'] as $ac): ?>
                    <tr>
                        <td class="text-sm" style="white-space:nowrap;"><?= \Core\View::e(substr((string)$ac['fecha'], 0, 16)) ?></td>
                        <td class="text-sm font-medium"><?= \Core\View::e($ac['lector']) ?></td>
                        <td class="text-sm"><?= \Core\View::e(ucfirst($ac['rol_en_acceso'])) ?></td>
                        <td class="text-sm"><?= \Core\View::e($ac['paciente']) ?></td>
                        <td class="text-sm"><?= $ac['evolucion_id'] ? '#' . (int)$ac['evolucion_id'] : '—' ?></td>
                        <td><span class="badge badge--info"><?= \Core\View::e($motivos[$ac['motivo_acceso']] ?? $ac['motivo_acceso']) ?></span></td>
                        <td class="text-xs"><?= \Core\View::e($ac['ip'] ?? '—') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ((int)$resultado['paginas'] > 1): ?>
            <div class="d-flex gap-2 mt-4" style="align-items:center; justify-content:center;">
                <?php if ((int)$resultado['pagina'] > 1): ?>
                    <a class="btn btn--secondary btn--sm" href="<?= \Core\View::url('auditoria/accesos') . '&pagina=' . ((int)$resultado['pagina'] - 1) ?>">Anterior</a>
                <?php endif; ?>
                <span class="text-sm text-muted">Página <?= (int)$resultado['pagina'] ?> de <?= (int)$resultado['paginas'] ?></span>
                <?php if ((int)$resultado['pagina'] < (int)$resultado['paginas']): ?>
                    <a class="btn btn--secondary btn--sm" href="<?= \Core\View::url('auditoria/accesos') . '&pagina=' . ((int)$resultado['pagina'] + 1) ?>">Siguiente</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
