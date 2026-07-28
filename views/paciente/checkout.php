<?php
/**
 * Vista: Pago por Transferencia Bancaria
 * ============================================================
 * El paciente ve los datos bancarios de VitaHome, transfiere el
 * monto exacto usando el código de la solicitud como referencia
 * y sube el comprobante. Un coordinador lo verifica manualmente.
 */
$pago  = $pago ?? [];
$banco = $banco ?? [];

$monto        = (float)($pago['monto'] ?? 0);
$codigo       = $pago['solicitud_codigo'] ?? '';
$yaReportado  = !empty($pago['comprobante']);
?>

<div class="panel max-w-2xl mx-auto">
    <div class="panel__header">
        <h1 class="text-2xl font-bold text-primary">Pago por Transferencia</h1>
        <p class="text-muted mt-2">Transfiere el valor exacto y sube tu comprobante. Sin intermediarios ni tarjetas.</p>
    </div>

    <div class="p-5">

        <!-- Resumen del servicio -->
        <div class="mb-4 flex justify-between border-b pb-2">
            <span class="text-muted">Solicitud:</span>
            <span class="font-bold"><?= \Core\View::e($codigo) ?></span>
        </div>
        <div class="mb-4 flex justify-between border-b pb-2">
            <span class="text-muted">Especialidad:</span>
            <span><?= \Core\View::e($pago['especialidad'] ?? '') ?></span>
        </div>
        <div class="mb-4 flex justify-between border-b pb-2">
            <span class="text-muted">Modalidad:</span>
            <span><?= \Core\View::e(ucfirst($pago['modalidad'] ?? '')) ?></span>
        </div>

        <div class="mt-6 mb-6 bg-primary-light p-4 rounded-lg">
            <div class="flex justify-between items-center">
                <span class="font-bold text-lg">Total a transferir:</span>
                <span class="font-bold text-3xl text-primary">$<?= number_format($monto, 0, ',', '.') ?></span>
            </div>
        </div>

        <!-- Datos bancarios -->
        <div class="mb-6 p-4 rounded-lg" style="border: 1px solid var(--border-color); background: var(--bg-surface);">
            <h2 class="text-lg font-bold mb-3 text-primary">1. Transfiere a esta cuenta</h2>

            <?php
            $filas = [
                'Banco'          => $banco['entidad'] ?? '',
                'Tipo de cuenta' => $banco['tipo_cuenta'] ?? '',
                'Número'         => $banco['numero'] ?? '',
                'Titular'        => $banco['titular'] ?? '',
                'NIT'            => $banco['nit'] ?? '',
                'Referencia'     => $codigo,
            ];
            ?>
            <?php foreach ($filas as $label => $valor): ?>
                <?php if ($valor === '') continue; ?>
                <div class="flex justify-between items-center py-2" style="border-bottom: 1px dashed var(--border-color);">
                    <span class="text-muted text-sm"><?= \Core\View::e($label) ?>:</span>
                    <span class="d-flex items-center gap-2">
                        <span class="font-medium" id="copy-<?= md5($label) ?>"><?= \Core\View::e($valor) ?></span>
                        <button type="button" class="btn btn--icon btn--sm js-copy" data-copy="<?= \Core\View::eAttr($valor) ?>" title="Copiar" aria-label="Copiar <?= \Core\View::eAttr($label) ?>">
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                        </button>
                    </span>
                </div>
            <?php endforeach; ?>

            <p class="text-xs text-muted mt-3 mb-0" style="display:flex; align-items:flex-start; gap:6px;">
                <?= \Core\View::component('icon', ['name' => 'lightbulb', 'size' => 14, 'class' => 'icon--warning']) ?>
                <span>Usa el código <strong><?= \Core\View::e($codigo) ?></strong> como referencia o descripción de la transferencia para que podamos identificarla rápido.</span>
            </p>
        </div>

        <!-- Subir comprobante -->
        <div class="mb-4 p-4 rounded-lg" style="border: 1px solid var(--border-color); background: var(--bg-surface);">
            <h2 class="text-lg font-bold mb-1 text-primary">2. Sube tu comprobante</h2>

            <?php if ($yaReportado): ?>
                <div class="alert alert--info mb-3" role="status">
                    Ya recibimos un comprobante
                    (<?= \Core\View::e($pago['nombre_archivo_comprobante'] ?? 'archivo') ?>).
                    Está <strong>en verificación</strong> por un coordinador.
                    Si te equivocaste de archivo puedes subir otro y lo reemplazará.
                </div>
            <?php else: ?>
                <p class="text-sm text-muted mb-3">Foto o PDF de la transferencia (máx. 5 MB).</p>
            <?php endif; ?>

            <form action="<?= \Core\View::url('pagos/checkout') ?>" method="POST" enctype="multipart/form-data">
                <?= \Core\Csrf::tokenField() ?>
                <input type="hidden" name="pago_id" value="<?= \Core\View::eAttr($pago['id'] ?? (isset($_GET['id']) ? $_GET['id'] : 0)) ?>">

                <div class="form-group mb-4">
                    <label for="comprobante" class="form-label font-medium">Comprobante de transferencia <span class="text-error">*</span></label>
                    <input type="file" name="comprobante" id="comprobante" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf" required>
                </div>

                <div class="form-group mb-4">
                    <label for="referencia" class="form-label font-medium">Referencia o número de la transacción <span class="text-muted">(opcional)</span></label>
                    <input type="text" name="referencia" id="referencia" class="form-control" maxlength="100" placeholder="Ej: número de aprobación del banco">
                </div>

                <div class="form-actions flex gap-4">
                    <a href="<?= \Core\View::url('paciente/dashboard') ?>" class="btn btn--outline-primary w-1/3 text-center">
                        Volver
                    </a>
                    <button type="submit" class="btn btn--primary w-2/3 text-center text-lg shadow-md">
                        <?= $yaReportado ? 'Reemplazar comprobante' : 'Ya transferí — enviar comprobante' ?>
                    </button>
                </div>
            </form>
        </div>

        <p class="text-xs text-muted text-center">
            Tu solicitud pasará a búsqueda de profesional apenas un coordinador confirme la transferencia.
        </p>
    </div>
</div>

<script>
    // Botones "Copiar" de los datos bancarios
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.js-copy').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var texto = btn.getAttribute('data-copy') || '';
                function feedback() {
                    var original = btn.innerHTML;
                    btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m4.5 12.5 5 5L19.5 7"/></svg>';
                    setTimeout(function () { btn.innerHTML = original; }, 1200);
                }
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(texto).then(feedback);
                } else {
                    var ta = document.createElement('textarea');
                    ta.value = texto;
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    document.body.removeChild(ta);
                    feedback();
                }
            });
        });
    });
</script>
