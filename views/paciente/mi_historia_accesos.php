<?php
/**
 * Vista: ¿Quién ha visto mi historia? (Paciente) — CO-1, 04 §1.3
 * ============================================================
 * Transparencia del expediente: cada apertura de la historia
 * clínica del paciente, con quién la abrió, su rol y el motivo.
 */
$accesos = $accesos ?? [];
$motivos = [
    'atencion_activa' => 'Te estaba atendiendo', 'autoria' => 'Autor de tu historia',
    'consulta_propia' => 'Consulta tuya', 'auditoria' => 'Auditoría interna',
    'administrativo_autorizado' => 'Gestión administrativa autorizada',
];
?>

<div class="panel" style="max-width: 760px; margin: 0 auto;">
    <div class="panel__header mb-4">
        <h1 class="text-2xl font-bold text-primary d-flex" style="align-items:center; gap:.5rem;">
            <?= \Core\View::component('icon', ['name' => 'eye', 'size' => 24, 'class' => 'icon--primary']) ?>
            ¿Quién ha visto mi historia?
        </h1>
        <p class="text-muted mt-1">Tu historia clínica es tuya. Cada vez que alguien la abre, queda registrado aquí — con su nombre, su rol y el motivo del acceso.</p>
    </div>

    <?php if (empty($accesos)): ?>
        <div class="empty-state py-8">
            <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'shield', 'size' => 30]) ?></span></div>
            <h3 class="empty-state__title">Nadie ha abierto tu historia todavía</h3>
        </div>
    <?php else: ?>
        <div class="d-flex flex-col gap-2">
            <?php foreach ($accesos as $ac): ?>
                <div class="card p-3 d-flex justify-between items-center gap-2" style="flex-wrap:wrap;">
                    <div class="d-flex gap-3" style="align-items:center;">
                        <span class="icon-chip icon-chip--info"><?= \Core\View::component('icon', ['name' => 'user', 'size' => 15]) ?></span>
                        <div>
                            <div class="font-medium"><?= \Core\View::e($ac['lector']) ?></div>
                            <div class="text-xs text-muted"><?= ucfirst(\Core\View::e($ac['rol_en_acceso'])) ?> · <?= \Core\View::e($motivos[$ac['motivo_acceso']] ?? $ac['motivo_acceso']) ?></div>
                        </div>
                    </div>
                    <span class="text-sm text-secondary"><?= \Core\View::e(date('d/m/Y H:i', strtotime($ac['fecha']))) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="text-xs text-muted mt-4">
            <?= \Core\View::component('icon', ['name' => 'info', 'size' => 13, 'class' => 'icon--info']) ?>
            Se muestran los últimos 200 accesos. Si algo te parece extraño, contáctanos.
        </p>
    <?php endif; ?>
</div>
