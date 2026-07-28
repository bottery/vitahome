<?php
/**
 * Vista de Resumen Económico (Intención de Pago)
 */
$pago = $pago ?? [];
?>

<div class="panel max-w-2xl mx-auto">
    <div class="panel__header">
        <h1 class="text-2xl font-bold text-primary">Resumen Económico</h1>
        <p class="text-muted mt-2">Detalles de la atención médica solicitada.</p>
    </div>
    
    <div class="p-5">
        <div class="mb-6 flex items-center bg-warning-light text-warning-dark p-4 rounded-lg border border-warning" role="alert">
            <div class="mr-3 text-warning">
                <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
            </div>
            <div>
                <span class="font-bold">Pago Pendiente</span>
                <p class="text-sm">Por favor, revisa el resumen de tu solicitud.</p>
            </div>
        </div>

        <div class="mb-4 flex justify-between border-b pb-2">
            <span class="text-muted">Ticket de Solicitud:</span>
            <span class="font-bold"><?= \Core\View::e($pago['solicitud_codigo'] ?? '') ?></span>
        </div>
        
        <div class="mb-4 flex justify-between border-b pb-2">
            <span class="text-muted">Referencia de Pago:</span>
            <span class="font-bold text-primary"><?= \Core\View::e($pago['referencia_pago'] ?? '') ?></span>
        </div>
        
        <div class="mb-4 flex justify-between border-b pb-2">
            <span class="text-muted">Especialidad:</span>
            <span><?= \Core\View::e($pago['especialidad'] ?? '') ?></span>
        </div>
        
        <div class="mb-4 flex justify-between border-b pb-2">
            <span class="text-muted">Modalidad:</span>
            <span><?= \Core\View::e($pago['modalidad'] ?? '') ?></span>
        </div>
        
        <div class="mt-6 mb-2 bg-primary-light p-4 rounded-lg">
            <div class="flex justify-between items-center">
                <span class="font-bold text-lg">Total Oficial:</span>
                <span class="font-bold text-3xl text-primary">$<?= number_format($pago['monto'] ?? 0, 0, ',', '.') ?></span>
            </div>
        </div>

        <?php \Core\View::addScript('js/checkout.js'); ?>
<div class="checkout-container text-muted text-sm px-4">
            <em>Stripe Secure Checkout. Su tarjeta será autorizada por el monto total. Solo se debitará cuando el profesional acepte la solicitud.</em>
        </div>

        <div class="mt-8">
            <form action="<?= \Core\View::url('pagos/checkout') ?>" method="POST">
                <?= \Core\Csrf::tokenField() ?>
                <input type="hidden" name="pago_id" value="<?= \Core\View::eAttr($pago['id'] ?? (isset($_GET['id']) ? $_GET['id'] : 0)) ?>">
                <div class="form-actions flex gap-4">
                    <a href="<?= \Core\View::url('paciente/dashboard') ?>" class="btn btn--outline-primary w-1/3 text-center">
                        Cancelar
                    </a>
                    <button type="submit" class="btn btn--primary w-2/3 text-center text-lg shadow-md" style="background-color: #635bff;">
                        💳 Pagar con Stripe
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
