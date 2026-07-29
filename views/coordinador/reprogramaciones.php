<?php
/**
 * Vista: Reprogramaciones (Coordinador) — O-4
 * ============================================================
 * Peticiones de reprogramación de citas ASIGNADAS cuyo profesional
 * no tenía disponible el nuevo horario (05 §6). Opciones:
 *   Aprobar   → aplica el horario conservando el profesional
 *   Reasignar → aplica el horario y libera al profesional (estado 1)
 *   Rechazar  → la cita queda como estaba (motivo obligatorio)
 */
$pendientes = $pendientes ?? [];
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Reprogramaciones</h1>
        <p class="text-muted mt-1">Peticiones de pacientes para mover citas ya asignadas: el profesional no tenía el nuevo horario, decide tú.</p>
    </div>

    <?php if (empty($pendientes)): ?>
        <div class="empty-state py-8">
            <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'calendar', 'size' => 30]) ?></span></div>
            <h3 class="empty-state__title">Sin peticiones pendientes</h3>
            <p class="empty-state__desc">Los cambios en los que el mismo profesional está disponible se aplican solos; aquí llegan los que necesitan tu decisión.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="users-table" style="width:100%;">
                <thead>
                    <tr><th>Solicitud</th><th>Paciente</th><th>Profesional</th><th>Actual</th><th>Propuesto</th><th>Motivo</th><th>Acciones</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($pendientes as $r): ?>
                    <tr>
                        <td class="font-medium"><?= \Core\View::e($r['codigo']) ?></td>
                        <td class="text-sm"><?= \Core\View::e($r['paciente']) ?></td>
                        <td class="text-sm"><?= \Core\View::e($r['profesional'] ?? 'Sin asignar') ?></td>
                        <td class="text-sm"><?= \Core\View::e(date('d/m/Y', strtotime($r['fecha_anterior']))) ?> <?= \Core\View::e(substr((string)$r['hora_anterior'], 0, 5)) ?></td>
                        <td class="text-sm font-medium"><?= \Core\View::e(date('d/m/Y', strtotime($r['fecha_propuesta']))) ?> <?= \Core\View::e(substr((string)$r['hora_propuesta_inicio'], 0, 5)) ?></td>
                        <td class="text-sm" style="max-width:220px;"><?= \Core\View::e($r['motivo']) ?></td>
                        <td>
                            <div class="d-flex gap-2 flex-wrap">
                                <form method="POST" action="<?= \Core\View::url('coordinador/reprogramaciones/resolver') ?>" style="display:inline;"
                                      onsubmit="return confirm('Aplicar el nuevo horario CONSERVANDO al profesional (aunque su rutina no lo cubra):\n¿Confirmas que lo acordaste con él?');">
                                    <?= \Core\View::csrf() ?>
                                    <input type="hidden" name="reprogramacion_id" value="<?= (int)$r['id'] ?>">
                                    <input type="hidden" name="accion" value="aprobar">
                                    <button type="submit" class="btn btn--secondary btn--xs"><?= \Core\View::component('icon', ['name' => 'check', 'size' => 13]) ?> Aprobar</button>
                                </form>
                                <form method="POST" action="<?= \Core\View::url('coordinador/reprogramaciones/resolver') ?>" style="display:inline;"
                                      onsubmit="return confirm('Aplicar el nuevo horario y LIBERAR al profesional: la solicitud vuelve a la cola de asignación. ¿Continuar?');">
                                    <?= \Core\View::csrf() ?>
                                    <input type="hidden" name="reprogramacion_id" value="<?= (int)$r['id'] ?>">
                                    <input type="hidden" name="accion" value="reasignar">
                                    <button type="submit" class="btn btn--outline-primary btn--xs"><?= \Core\View::component('icon', ['name' => 'repeat', 'size' => 13]) ?> Reasignar</button>
                                </form>
                                <form method="POST" action="<?= \Core\View::url('coordinador/reprogramaciones/resolver') ?>" style="display:inline;"
                                      onsubmit="var m = prompt('Motivo del rechazo (lo verá el paciente):'); if (m === null || m.trim() === '') { return false; } this.querySelector('input[name=motivo]').value = m.trim(); return true;">
                                    <?= \Core\View::csrf() ?>
                                    <input type="hidden" name="reprogramacion_id" value="<?= (int)$r['id'] ?>">
                                    <input type="hidden" name="accion" value="rechazar">
                                    <input type="hidden" name="motivo" value="">
                                    <button type="submit" class="btn btn--outline-error btn--xs"><?= \Core\View::component('icon', ['name' => 'x', 'size' => 13]) ?> Rechazar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
