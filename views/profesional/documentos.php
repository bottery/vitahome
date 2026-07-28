<?php
/**
 * Vista: Mis Documentos (Profesional) — PR-2
 * ============================================================
 * Subida de certificaciones y documentos legales con su ciclo:
 * Pendiente → Aprobado / Rechazado (con motivo). Vencido se deriva
 * de la fecha de vencimiento.
 */
$documentos = $documentos ?? [];
$tipos = $tipos ?? [];
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Mis Documentos</h1>
        <p class="text-muted mt-1">Certificaciones y soportes legales. La coordinación los verifica; con ellos vigentes puedes atender.</p>
    </div>

    <!-- Subir documento -->
    <details class="mb-6" open>
        <summary class="btn btn--primary" style="display:inline-flex; cursor:pointer;"><?= \Core\View::component('icon', ['name' => 'upload', 'size' => 16]) ?> Subir documento</summary>
        <form class="form mt-4 p-4 rounded-lg" style="border: 1px dashed var(--border-color);" method="POST"
              action="<?= \Core\View::url('profesional/documentos/subir') ?>" enctype="multipart/form-data">
            <?= \Core\View::csrf() ?>
            <div class="d-grid gap-4" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">
                <div class="form-group">
                    <label class="form-label form-label--required">Tipo</label>
                    <select class="form-select" name="tipo" required>
                        <option value="">Seleccionar…</option>
                        <?php foreach ($tipos as $clave => $label): ?>
                            <option value="<?= \Core\View::eAttr($clave) ?>"><?= \Core\View::e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Fecha de expedición</label>
                    <input class="form-input" type="date" name="fecha_expedicion">
                </div>
                <div class="form-group">
                    <label class="form-label">Fecha de vencimiento</label>
                    <input class="form-input" type="date" name="fecha_vencimiento">
                </div>
                <div class="form-group">
                    <label class="form-label form-label--required">Archivo (imagen o PDF)</label>
                    <input class="form-control" type="file" name="archivo" required
                           accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf">
                </div>
            </div>
            <button type="submit" class="btn btn--primary mt-4">Enviar a verificación</button>
        </form>
    </details>

    <!-- Listado -->
    <?php if (empty($documentos)): ?>
        <div class="empty-state py-8">
            <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'file-text', 'size' => 30]) ?></span></div>
            <h3 class="empty-state__title">Sin documentos</h3>
            <p class="empty-state__desc">Sube tu tarjeta profesional o RETHUS para completar tu perfil.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="users-table" style="width:100%;">
                <thead>
                    <tr><th>Tipo</th><th>Archivo</th><th>Vence</th><th>Estado</th><th>Detalle</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($documentos as $doc): ?>
                    <tr>
                        <td class="font-medium"><?= \Core\View::e($tipos[$doc['tipo_documento']] ?? $doc['tipo_documento']) ?></td>
                        <td>
                            <a href="<?= \Core\View::url('profesional/documentos/archivo?id=' . (int)$doc['id']) ?>" target="_blank" rel="noopener"
                               class="text-sm" style="color: var(--color-primary);">
                                <?= \Core\View::e($doc['nombre_archivo']) ?>
                            </a>
                        </td>
                        <td class="text-sm"><?= \Core\View::e($doc['fecha_vencimiento'] ?? '—') ?></td>
                        <td>
                            <?php if ((int)($doc['vencido'] ?? 0) === 1): ?>
                                <span class="badge badge--error">Vencido</span>
                            <?php elseif ($doc['estado'] === 'aprobado'): ?>
                                <span class="badge badge--success">Aprobado</span>
                            <?php elseif ($doc['estado'] === 'rechazado'): ?>
                                <span class="badge badge--error">Rechazado</span>
                            <?php else: ?>
                                <span class="badge badge--warning">Pendiente</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-xs text-secondary">
                            <?= $doc['estado'] === 'rechazado' ? \Core\View::e($doc['rechazado_motivo'] ?? '') : '' ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
