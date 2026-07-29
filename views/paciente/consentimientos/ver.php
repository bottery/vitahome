<?php
/**
 * Vista: Revisar y firmar consentimiento (Paciente) — C-5
 * ============================================================
 * Muestra el texto EXACTO congelado al solicitarse. El paciente
 * firma con trazo en pantalla (canvas) o con clic autenticado si
 * prefiere no dibujar. Lo firmado es inmutable.
 */
$con = $consentimiento ?? [];
$tipos = $tipos ?? [];
$esPendiente = ($con['estado'] ?? '') === 'pendiente';
$esAceptado = ($con['estado'] ?? '') === 'aceptado';
?>

<div class="panel" style="max-width: 760px; margin: 0 auto;">
    <div class="panel__header mb-4">
        <h1 class="text-2xl font-bold text-primary d-flex" style="align-items:center; gap:.5rem;">
            <?= \Core\View::component('icon', ['name' => 'shield', 'size' => 24, 'class' => 'icon--primary']) ?>
            <?= \Core\View::e($tipos[$con['tipo']] ?? 'Consentimiento') ?>
        </h1>
        <p class="text-muted mt-1">
            <?= \Core\View::e($con['codigo'] ?? '') ?> · Solicitud <?= \Core\View::e($con['solicitud_codigo'] ?? '') ?>
            · Solicitado por <?= \Core\View::e($con['profesional'] ?? '') ?>
        </p>
    </div>

    <?php if ($esAceptado): ?>
        <div class="alert alert--success mb-4">
            <?= \Core\View::component('icon', ['name' => 'check-circle', 'size' => 16, 'class' => 'icon--success']) ?>
            Firmado el <?= \Core\View::e(date('d/m/Y H:i', strtotime($con['aceptado_en']))) ?>
            (<?= $con['metodo_firma'] === 'firma_en_pantalla' ? 'firma en pantalla' : 'aceptación registrada' ?>).
        </div>
    <?php elseif (($con['estado'] ?? '') === 'anulado'): ?>
        <div class="alert alert--warning mb-4">
            <?= \Core\View::component('icon', ['name' => 'ban', 'size' => 16, 'class' => 'icon--warning']) ?>
            Este consentimiento fue anulado por el profesional<?= !empty($con['anulado_motivo']) ? ': ' . \Core\View::e($con['anulado_motivo']) : '' ?>.
        </div>
    <?php endif; ?>

    <!-- Texto congelado -->
    <div class="card p-4 mb-4" style="background: var(--gray-50); line-height: 1.7;">
        <?php foreach (preg_split('/\r?\n\r?\n/', (string)($con['contenido_render'] ?? '')) as $parrafo): ?>
            <?php if (trim($parrafo) !== ''): ?>
                <p class="text-sm mb-3"><?= nl2br(\Core\View::e(trim($parrafo))) ?></p>
            <?php endif; ?>
        <?php endforeach; ?>
        <p class="text-xs text-muted mb-0 mt-2">Plantilla v<?= (int)($con['plantilla_version'] ?? 1) ?> — este texto quedó congelado al momento de la solicitud.</p>
    </div>

    <?php if ($esPendiente): ?>
        <form method="POST" action="<?= \Core\View::url('paciente/consentimientos/firmar') ?>" id="form-firmar">
            <?= \Core\View::csrf() ?>
            <input type="hidden" name="consentimiento_id" value="<?= (int)$con['id'] ?>">
            <input type="hidden" name="firma_png" id="firma_png" value="">

            <div class="card p-4 mb-4">
                <label class="form-label">Tu firma (opcional — dibuja con el dedo o el mouse)</label>
                <canvas id="firma-canvas" width="640" height="180"
                        style="width:100%; max-width:640px; height:180px; border:1px dashed var(--border-color); border-radius:8px; background:#fff; touch-action:none; cursor:crosshair;"></canvas>
                <div class="d-flex gap-2 mt-2">
                    <button type="button" id="firma-limpiar" class="btn btn--secondary btn--sm">
                        <?= \Core\View::component('icon', ['name' => 'undo', 'size' => 14]) ?> Limpiar
                    </button>
                    <span class="text-xs text-muted" style="align-self:center;">Si no dibujas, tu aceptación quedará registrada con tu sesión autenticada.</span>
                </div>
            </div>

            <div class="d-flex gap-3">
                <a href="<?= \Core\View::url('paciente/solicitudes/detalle?id=' . (int)$con['solicitud_id']) ?>" class="btn btn--outline-primary" style="flex:1; text-align:center;">Volver</a>
                <button type="submit" class="btn btn--primary" style="flex:2;"
                        onclick="return confirm('Al firmar declaras que leíste y comprendiste el documento. Lo firmado es inmutable. ¿Firmar?');">
                    <?= \Core\View::component('icon', ['name' => 'check-circle', 'size' => 16]) ?> He leído y firmo
                </button>
            </div>
        </form>
    <?php else: ?>
        <div class="d-flex gap-3">
            <a href="<?= \Core\View::url('paciente/solicitudes/detalle?id=' . (int)$con['solicitud_id']) ?>" class="btn btn--outline-primary" style="flex:1; text-align:center;">Volver</a>
            <a href="<?= \Core\View::url('clinica/consentimiento?id=' . (int)$con['id']) ?>" target="_blank" rel="noopener" class="btn btn--primary" style="flex:1; text-align:center;">
                <?= \Core\View::component('icon', ['name' => 'file-text', 'size' => 16]) ?> Descargar PDF
            </a>
        </div>
    <?php endif; ?>
</div>

<?php if ($esPendiente): ?>
<script>
(function () {
    var canvas = document.getElementById('firma-canvas');
    var ctx = canvas.getContext('2d');
    ctx.lineWidth = 2.2;
    ctx.lineCap = 'round';
    ctx.strokeStyle = '#1f2937';
    var dibujando = false, huboTrazo = false;

    function pos(e) {
        var r = canvas.getBoundingClientRect();
        var p = e.touches ? e.touches[0] : e;
        return { x: (p.clientX - r.left) * (canvas.width / r.width), y: (p.clientY - r.top) * (canvas.height / r.height) };
    }
    function inicio(e) { dibujando = true; var p = pos(e); ctx.beginPath(); ctx.moveTo(p.x, p.y); e.preventDefault(); }
    function mover(e) { if (!dibujando) return; var p = pos(e); ctx.lineTo(p.x, p.y); ctx.stroke(); huboTrazo = true; e.preventDefault(); }
    function fin() { dibujando = false; }

    canvas.addEventListener('mousedown', inicio); canvas.addEventListener('mousemove', mover);
    canvas.addEventListener('mouseup', fin); canvas.addEventListener('mouseleave', fin);
    canvas.addEventListener('touchstart', inicio, {passive:false}); canvas.addEventListener('touchmove', mover, {passive:false});
    canvas.addEventListener('touchend', fin);

    document.getElementById('firma-limpiar').addEventListener('click', function () {
        ctx.clearRect(0, 0, canvas.width, canvas.height); huboTrazo = false;
    });

    document.getElementById('form-firmar').addEventListener('submit', function () {
        document.getElementById('firma_png').value = huboTrazo ? canvas.toDataURL('image/png') : '';
    });
})();
</script>
<?php endif; ?>
