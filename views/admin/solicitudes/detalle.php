<div class="dashboard-header" style="display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h1 class="dashboard-title">Detalle de Solicitud</h1>
        <p class="dashboard-subtitle">Código: <strong><?= htmlspecialchars($solicitud['code']) ?></strong></p>
    </div>
    <a href="?route=admin/solicitudes" class="btn-action btn-back">&laquo; Volver al Listado</a>
</div>

<div class="detail-layout">
    <!-- Grid principal de información -->
    <div class="detail-grid">
        <!-- Información de la Solicitud -->
        <div class="detail-card">
            <h3 class="card-title">Información del Servicio</h3>
            <ul class="info-list">
                <li><span class="info-label">Código:</span> <span class="info-value"><?= htmlspecialchars($solicitud['code']) ?></span></li>
                <li><span class="info-label">Especialidad:</span> <span class="info-value"><?= htmlspecialchars($solicitud['specialty']) ?></span></li>
                <li><span class="info-label">Modalidad:</span> <span class="info-value"><?= htmlspecialchars($solicitud['modality']) ?></span></li>
                <li><span class="info-label">Fecha Programada:</span> <span class="info-value"><?= htmlspecialchars($solicitud['snapshot']['scheduled_date']) ?></span></li>
                <li><span class="info-label">Horario:</span> <span class="info-value"><?= htmlspecialchars($solicitud['snapshot']['scheduled_time']) ?></span></li>
                <li><span class="info-label">Tarifa:</span> <span class="info-value">$<?= number_format($solicitud['amount'], 2, ',', '.') ?></span></li>
                <li>
                    <span class="info-label">Estado:</span>
                    <span class="status-badge badge-<?= htmlspecialchars($solicitud['status']['badge']) ?>">
                        <?= htmlspecialchars($solicitud['status']['name']) ?>
                    </span>
                </li>
                <li><span class="info-label">Tiempo en Estado:</span> <span class="info-value time-badge"><?= htmlspecialchars($solicitud['snapshot']['time_in_status']) ?></span></li>
            </ul>
        </div>

        <!-- Información del Paciente -->
        <div class="detail-card">
            <h3 class="card-title">Paciente</h3>
            <ul class="info-list">
                <li><span class="info-label">Nombre:</span> <span class="info-value"><?= htmlspecialchars($solicitud['patient']['name']) ?></span></li>
                <li><span class="info-label">Email:</span> <span class="info-value"><?= htmlspecialchars($solicitud['patient']['email']) ?></span></li>
                <li><span class="info-label">Teléfono:</span> <span class="info-value"><?= htmlspecialchars($solicitud['patient']['phone'] ?: 'No registrado') ?></span></li>
                <li><span class="info-label">Documento:</span> <span class="info-value"><?= htmlspecialchars($solicitud['patient']['document'] ?: 'No registrado') ?></span></li>
            </ul>
        </div>

        <!-- Información del Profesional -->
        <div class="detail-card">
            <h3 class="card-title">Profesional Asignado</h3>
            <ul class="info-list">
                <li><span class="info-label">Nombre:</span> <span class="info-value"><?= htmlspecialchars($solicitud['professional']['name']) ?></span></li>
            </ul>
        </div>

        <!-- Información Financiera -->
        <?php $finanzas = $finanzas ?? ['pagos' => [], 'liquidacion' => null]; ?>
        <div class="detail-card">
            <h3 class="card-title">Información Financiera</h3>

            <?php if (empty($finanzas['pagos'])): ?>
                <p class="text-muted" style="font-size:.85rem;">Sin pagos registrados.</p>
            <?php else: ?>
                <?php foreach ($finanzas['pagos'] as $pago): ?>
                <ul class="info-list" style="margin-bottom: .75rem;">
                    <li><span class="info-label">Pago #<?= (int)$pago['id'] ?>:</span>
                        <span class="info-value">$<?= number_format((float)$pago['monto'], 0, ',', '.') ?>
                            — <strong><?= htmlspecialchars($pago['estado']) ?></strong></span></li>
                    <li><span class="info-label">Referencia:</span>
                        <span class="info-value"><?= htmlspecialchars($pago['referencia_pago'] ?? '—') ?></span></li>
                    <?php if (!empty($pago['fecha_verificacion'])): ?>
                    <li><span class="info-label">Verificado:</span>
                        <span class="info-value"><?= htmlspecialchars($pago['fecha_verificacion']) ?>
                            <?= $pago['verificado_por_nombre'] ? 'por ' . htmlspecialchars($pago['verificado_por_nombre']) : '(pago in-app)' ?></span></li>
                    <?php endif; ?>
                </ul>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if (!empty($finanzas['liquidacion'])): $liq = $finanzas['liquidacion']; ?>
                <hr style="border:none; border-top:1px solid #e2e8f0; margin:.5rem 0;">
                <ul class="info-list">
                    <li><span class="info-label">Liquidación:</span>
                        <span class="info-value">#<?= (int)$liq['id'] ?> — <strong><?= htmlspecialchars(ucfirst($liq['estado'])) ?></strong></span></li>
                    <li><span class="info-label">Honorario Profesional:</span>
                        <span class="info-value">$<?= number_format((float)$liq['monto_profesional'], 0, ',', '.') ?></span></li>
                    <li><span class="info-label">Margen VitaHome:</span>
                        <span class="info-value">$<?= number_format((float)$liq['comision_plataforma'], 0, ',', '.') ?>
                            (<?= htmlspecialchars((string)$liq['porcentaje_comision']) ?>%)</span></li>
                </ul>
            <?php else: ?>
                <hr style="border:none; border-top:1px solid #e2e8f0; margin:.5rem 0;">
                <p class="text-muted" style="font-size:.85rem;">Sin liquidación generada (la atención aún no cierra).</p>
            <?php endif; ?>

            <?php
                // ── F-1 (06 §3.6 / §3.1): acciones administrativas del pago ──
                // Los guards duros viven en PagoAdminService; aquí solo se
                // ofrece la acción cuando el escenario aplica a simple vista.
                $ultimoPago      = $finanzas['pagos'][0] ?? null;
                $estadoUltPago   = $ultimoPago['estado'] ?? '';
                $sinLiquidacion  = empty($finanzas['liquidacion']);
                $sinProfesional  = ($solicitud['professional']['name'] ?? '') === 'Sin asignar';
                $puedeRevertir   = $ultimoPago && $estadoUltPago === 'Verificado' && $sinLiquidacion && $sinProfesional;
                $puedeAnular     = $ultimoPago && in_array($estadoUltPago, ['Pendiente', 'Rechazado'], true)
                                   && ($solicitud['status']['name'] ?? '') === 'Pago Pendiente';
            ?>
            <?php if ($puedeRevertir || $puedeAnular): ?>
                <hr style="border:none; border-top:1px solid #e2e8f0; margin:.5rem 0;">
                <?php if ($puedeRevertir): ?>
                    <form method="POST" action="<?= \Core\View::url('admin/pagos/revertir') ?>"
                          style="display:flex; gap:.5rem; align-items:flex-end; flex-wrap:wrap; margin-bottom:.5rem;"
                          onsubmit="return confirm('¿Revertir la aprobación de este pago? Volverá a revisión y la solicitud a Pago Pendiente.');">
                        <?= \Core\View::csrf() ?>
                        <input type="hidden" name="solicitud_id" value="<?= (int)$solicitud['id'] ?>">
                        <input type="text" name="motivo" class="form-input" required minlength="10" maxlength="255"
                               placeholder="Motivo de la reversa (auditado)" style="flex:1; min-width:200px;">
                        <button type="submit" class="btn btn--outline-error btn--sm"><?= \Core\View::component('icon', ['name' => 'undo', 'size' => 15]) ?> Revertir aprobación</button>
                    </form>
                <?php endif; ?>
                <?php if ($puedeAnular): ?>
                    <form method="POST" action="<?= \Core\View::url('admin/pagos/anular') ?>"
                          style="display:flex; gap:.5rem; align-items:flex-end; flex-wrap:wrap;"
                          onsubmit="return confirm('¿Anular este pago? La solicitud quedará cancelada por error operativo.');">
                        <?= \Core\View::csrf() ?>
                        <input type="hidden" name="solicitud_id" value="<?= (int)$solicitud['id'] ?>">
                        <input type="text" name="motivo" class="form-input" required minlength="10" maxlength="255"
                               placeholder="Motivo de la anulación (auditado)" style="flex:1; min-width:200px;">
                        <button type="submit" class="btn btn--outline-error btn--sm"><?= \Core\View::component('icon', ['name' => 'ban', 'size' => 15]) ?> Anular pago</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Notas -->
    <?php if (!empty($solicitud['notes']) || !empty($solicitud['patient_notes'])): ?>
    <div class="detail-card mt-2">
        <h3 class="card-title">Notas</h3>
        <?php if (!empty($solicitud['notes'])): ?>
            <div class="notes-block">
                <strong>Motivo de Consulta:</strong>
                <p><?= nl2br(htmlspecialchars($solicitud['notes'])) ?></p>
            </div>
        <?php endif; ?>
        <?php if (!empty($solicitud['patient_notes'])): ?>
            <div class="notes-block">
                <strong>Notas del Paciente:</strong>
                <p><?= nl2br(htmlspecialchars($solicitud['patient_notes'])) ?></p>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Historial de Estados -->
    <div class="detail-card mt-2">
        <h3 class="card-title">Historial de Transiciones</h3>
        <?php if (!empty($solicitud['history'])): ?>
            <div class="table-responsive">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Estado Anterior</th>
                            <th>Estado Nuevo</th>
                            <th>Ejecutado Por</th>
                            <th>Motivo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($solicitud['history'] as $entry): ?>
                            <tr>
                                <td><?= htmlspecialchars($entry['date']) ?></td>
                                <td><?= htmlspecialchars($entry['from']) ?></td>
                                <td><strong><?= htmlspecialchars($entry['to']) ?></strong></td>
                                <td><?= htmlspecialchars($entry['changed_by']) ?></td>
                                <td><?= htmlspecialchars($entry['reason'] ?: '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="empty-text">No hay transiciones registradas para esta solicitud.</p>
        <?php endif; ?>
    </div>

    <!-- Snapshot Técnico -->
    <div class="detail-card mt-2">
        <h3 class="card-title">Snapshot Operativo</h3>
        <ul class="info-list">
            <li><span class="info-label">Creada:</span> <span class="info-value"><?= htmlspecialchars($solicitud['snapshot']['created_at']) ?></span></li>
            <li><span class="info-label">Última Actualización:</span> <span class="info-value"><?= htmlspecialchars($solicitud['snapshot']['updated_at']) ?></span></li>
            <li><span class="info-label">Tiempo en Estado Actual:</span> <span class="info-value time-badge"><?= htmlspecialchars($solicitud['snapshot']['time_in_status']) ?></span></li>
        </ul>
    </div>
</div>

<style>
.dashboard-header { margin-bottom: 2rem; padding-bottom: 1rem; border-bottom: 1px solid var(--color-border, #e2e8f0); }
.dashboard-title { font-size: 1.8rem; color: var(--color-primary, #0F4C81); margin: 0; }
.dashboard-subtitle { color: var(--color-text-muted, #64748b); margin-top: 0.5rem; }

.btn-action { display: inline-block; padding: 0.5rem 1rem; color: #fff; text-decoration: none; border-radius: 4px; font-size: 0.9rem; font-weight: 600; transition: background 0.2s; }
.btn-back { background-color: var(--color-text-muted, #64748b); }
.btn-back:hover { background-color: #475569; }

.detail-layout { display: flex; flex-direction: column; gap: 0; }
.detail-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem; }
.detail-card { background: #fff; border: 1px solid var(--color-border, #e2e8f0); border-radius: 8px; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
.card-title { margin-top: 0; margin-bottom: 1rem; font-size: 1.15rem; color: var(--color-text-dark, #334155); border-bottom: 1px solid #f1f5f9; padding-bottom: 0.5rem; }
.mt-2 { margin-top: 1.5rem; }

.info-list { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 0.7rem; }
.info-list li { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px dashed #e2e8f0; padding-bottom: 0.4rem; }
.info-list li:last-child { border-bottom: none; }
.info-label { font-weight: 600; color: var(--color-text-muted, #64748b); font-size: 0.9rem; }
.info-value { color: var(--color-text-dark, #334155); font-weight: 500; font-size: 0.9rem; }

.status-badge { padding: 0.25rem 0.6rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
.badge-info     { background: #e0e7ff; color: #4338ca; }
.badge-success  { background: #dcfce7; color: #15803d; }
.badge-danger   { background: #fee2e2; color: #b91c1c; }
.badge-warning  { background: #fef9c3; color: #a16207; }
.badge-primary  { background: #dbeafe; color: #1d4ed8; }
.badge-muted    { background: #f1f5f9; color: #64748b; }
.time-badge { font-size: 0.85rem; color: var(--color-text-muted, #64748b); font-style: italic; }

.notes-block { margin-bottom: 1rem; }
.notes-block strong { display: block; margin-bottom: 0.3rem; color: var(--color-text-dark, #334155); }
.notes-block p { margin: 0; color: var(--color-text-muted, #64748b); line-height: 1.6; }

.table-responsive { overflow-x: auto; }
.history-table { width: 100%; border-collapse: collapse; }
.history-table th, .history-table td { padding: 0.7rem 0.8rem; text-align: left; border-bottom: 1px solid #e2e8f0; font-size: 0.85rem; }
.history-table th { background-color: #f8fafc; font-weight: 600; color: var(--color-text-dark, #334155); }
.history-table tr:hover { background-color: #f1f5f9; }

.empty-text { color: var(--color-text-muted, #64748b); font-style: italic; text-align: center; padding: 1.5rem 0; }
</style>
