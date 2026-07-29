<?php
/**
 * Vista: Verificador de integridad (CO-2)
 * ============================================================
 * Historial de corridas: sellos de evoluciones firmadas,
 * consentimientos aceptados, cierres contables y cadena de
 * auditoría (huecos nuevos). Ante anomalías, alerta crítica a
 * Admin y Auditor.
 */
$corridas = $corridas ?? [];
$puede_ejecutar = $puede_ejecutar ?? false;

$secciones = [
    'evoluciones'     => 'Evoluciones firmadas',
    'consentimientos' => 'Consentimientos',
    'cierres'         => 'Cierres contables',
    'auditoria'       => 'Cadena de auditoría',
];
?>

<div class="panel">
    <div class="panel__header mb-6 d-flex justify-between items-center flex-wrap gap-3">
        <div>
            <h1 class="text-2xl font-bold text-primary">Verificador de integridad</h1>
            <p class="text-muted mt-1">Recalcula los sellos criptográficos del sistema y vigila que nada haya cambiado después de sellarse.</p>
        </div>
        <?php if ($puede_ejecutar): ?>
        <form method="POST" action="<?= \Core\View::url('auditoria/verificar') ?>">
            <?= \Core\Csrf::tokenField() ?>
            <button type="submit" class="btn btn--primary btn--sm">
                <?= \Core\View::component('icon', ['name' => 'shield', 'size' => 14]) ?>
                Verificar ahora
            </button>
        </form>
        <?php endif; ?>
    </div>

    <?php if (empty($corridas)): ?>
        <div class="empty-state py-8">
            <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'shield', 'size' => 30]) ?></span></div>
            <h3 class="empty-state__title">Sin corridas todavía</h3>
            <p class="empty-state__text">El verificador corre a diario con el cron<?= $puede_ejecutar ? ' o bajo demanda con "Verificar ahora"' : '' ?>.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="users-table" style="width:100%;">
                <thead>
                    <tr><th>#</th><th>Fecha</th><th>Origen</th><th>Verificados</th><th>Resultado</th><th>Detalle</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($corridas as $c): ?>
                    <?php $detalle = json_decode((string)$c['detalle_json'], true) ?: []; ?>
                    <tr>
                        <td class="font-medium"><?= (int)$c['id'] ?></td>
                        <td class="text-sm"><?= \Core\View::e(substr((string)$c['ejecutada_en'], 0, 16)) ?></td>
                        <td class="text-sm"><?= $c['ejecutada_por'] ? \Core\View::e($c['ejecutor']) : 'Programada (cron)' ?></td>
                        <td class="text-sm"><?= number_format((int)$c['total_verificados'], 0, ',', '.') ?></td>
                        <td>
                            <?php if ($c['estado'] === 'ok'): ?>
                                <span class="badge badge--success">Todo intacto</span>
                            <?php else: ?>
                                <span class="badge badge--danger"><?= (int)$c['anomalias'] ?> anomalía(s)</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-xs">
                            <details>
                                <summary class="text-muted" style="cursor:pointer;">Por sección</summary>
                                <ul class="mt-1" style="list-style:none; padding:0;">
                                    <?php foreach ($secciones as $clave => $label): ?>
                                        <?php $s = $detalle[$clave] ?? null; if (!$s) continue; ?>
                                        <li>
                                            <?= $label ?>: <?= (int)($s['verificados'] ?? 0) ?> verificados,
                                            <?php if (empty($s['anomalias'])): ?>
                                                <span class="text-success">intactos</span>
                                            <?php else: ?>
                                                <span class="text-danger font-medium"><?= count($s['anomalias']) ?> anomalía(s):
                                                <?= \Core\View::e(implode(', ', array_map(
                                                    fn($a) => '#' . ($a['id'] ?? '?') . (isset($a['codigo']) ? ' ' . $a['codigo'] : '') . (isset($a['periodo']) ? ' ' . $a['periodo'] : ''),
                                                    array_slice($s['anomalias'], 0, 8)
                                                ))) ?><?= count($s['anomalias']) > 8 ? '…' : '' ?></span>
                                            <?php endif; ?>
                                            <?php if ($clave === 'auditoria' && isset($s['huecos_totales'])): ?>
                                                (huecos históricos conocidos: <?= count($s['huecos_baseline'] ?? []) ?>)
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </details>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <div class="card p-4 mt-6">
        <h3 class="font-semibold mb-2">Qué verifica cada corrida</h3>
        <ul class="text-sm text-muted" style="list-style:disc; padding-left:1.25rem;">
            <li><strong>Evoluciones firmadas:</strong> el hash de integridad (04 §3) se recalcula desde el contenido — si alguien alteró una historia después de la firma, se detecta.</li>
            <li><strong>Consentimientos aceptados:</strong> el sello SHA-256 del contenido congelado, método y momento de firma.</li>
            <li><strong>Cierres contables:</strong> la firma del resumen sellado de cada periodo cerrado (F-4).</li>
            <li><strong>Cadena de auditoría:</strong> huecos nuevos en los ids — una fila borrada del rastro deja hueco y dispara alerta.</li>
        </ul>
    </div>
</div>
