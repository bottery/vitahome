<?php
/**
 * Vista: Conciliación bancaria (F-4)
 * ============================================================
 * Carga del extracto CSV (referencia,monto[,fecha]) y cruce contra
 * los pagos aprobados. Lo que no cruza queda como PARTIDA EN
 * INVESTIGACIÓN hasta que alguien la resuelva con constancia.
 */
$corridas = $corridas ?? [];
$partidas = $partidas ?? [];
?>

<div class="panel">
    <div class="panel__header mb-6">
        <h1 class="text-2xl font-bold text-primary">Conciliación bancaria</h1>
        <p class="text-muted mt-1">Cruza el extracto del banco contra los pagos aprobados. Formato CSV: <code>referencia,monto,fecha</code> — la referencia es el código PAY- o la referencia que reportó el paciente.</p>
    </div>

    <!-- Cargar extracto -->
    <div class="card p-4 mb-6">
        <h3 class="font-bold mb-3 d-flex" style="align-items:center; gap:.5rem;">
            <span class="icon-chip icon-chip--primary"><?= \Core\View::component('icon', ['name' => 'upload', 'size' => 16]) ?></span>
            Cargar extracto
        </h3>
        <form method="POST" action="<?= \Core\View::url('contabilidad/conciliacion/cargar') ?>" enctype="multipart/form-data"
              class="d-flex gap-3" style="align-items:flex-end; flex-wrap:wrap;">
            <?= \Core\View::csrf() ?>
            <div class="form-group mb-0">
                <label class="form-label form-label--required">Archivo CSV (máx. 1 MB)</label>
                <input class="form-control" type="file" name="extracto" accept=".csv,text/csv,text/plain" required>
            </div>
            <button type="submit" class="btn btn--primary">
                <?= \Core\View::component('icon', ['name' => 'repeat', 'size' => 15]) ?> Conciliar
            </button>
        </form>
    </div>

    <!-- Partidas en investigación -->
    <h3 class="font-bold mb-3">Partidas en investigación (<?= count($partidas) ?>)</h3>
    <?php if (empty($partidas)): ?>
        <div class="alert alert--success mb-6 text-sm">
            <?= \Core\View::component('icon', ['name' => 'check-circle', 'size' => 15, 'class' => 'icon--success']) ?>
            Sin partidas abiertas: todo el extracto cruzado está explicado.
        </div>
    <?php else: ?>
        <div class="table-responsive mb-6">
            <table class="users-table" style="width:100%;">
                <thead>
                    <tr><th>Corrida</th><th>Referencia</th><th>Monto extracto</th><th>Pago</th><th>Diferencia</th><th>Resolver</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($partidas as $p): ?>
                    <tr>
                        <td class="text-sm"><?= \Core\View::e($p['conciliacion_codigo']) ?></td>
                        <td class="font-medium"><?= \Core\View::e($p['referencia']) ?></td>
                        <td class="money">$<?= number_format((float)$p['monto'], 0, ',', '.') ?></td>
                        <td class="text-sm"><?= $p['pago_codigo'] ? \Core\View::e($p['pago_codigo']) : '<span class="badge badge--warning">Sin pago</span>' ?></td>
                        <td class="text-sm"><?= $p['diferencia'] !== null ? '$' . number_format((float)$p['diferencia'], 0, ',', '.') : '—' ?></td>
                        <td>
                            <form method="POST" action="<?= \Core\View::url('contabilidad/conciliacion/resolver') ?>" style="display:inline;"
                                  onsubmit="var m = prompt('Resolución de la partida (qué era y cómo se aclara):'); if (m === null || m.trim().length < 10) { alert('Explica la resolución (mínimo 10 caracteres).'); return false; } this.querySelector('input[name=resolucion]').value = m.trim(); return true;">
                                <?= \Core\View::csrf() ?>
                                <input type="hidden" name="partida_id" value="<?= (int)$p['id'] ?>">
                                <input type="hidden" name="resolucion" value="">
                                <button type="submit" class="btn btn--secondary btn--xs">
                                    <?= \Core\View::component('icon', ['name' => 'check', 'size' => 13]) ?> Resolver
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <!-- Corridas -->
    <h3 class="font-bold mb-3">Corridas recientes</h3>
    <?php if (empty($corridas)): ?>
        <div class="empty-state py-6">
            <div class="empty-state__icon"><span class="icon-chip icon-chip--neutral icon-chip--lg"><?= \Core\View::component('icon', ['name' => 'repeat', 'size' => 30]) ?></span></div>
            <h3 class="empty-state__title">Sin conciliaciones todavía</h3>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="users-table" style="width:100%;">
                <thead>
                    <tr><th>Código</th><th>Extracto</th><th>Líneas</th><th>Cruzadas</th><th>Partidas</th><th>Cargó</th><th>Fecha</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($corridas as $c): ?>
                    <tr>
                        <td class="font-medium"><?= \Core\View::e($c['codigo']) ?></td>
                        <td class="text-sm"><?= \Core\View::e($c['extracto_nombre']) ?></td>
                        <td class="text-sm"><?= (int)$c['total_lineas'] ?></td>
                        <td><span class="badge badge--success"><?= (int)$c['total_cruzadas'] ?></span></td>
                        <td><span class="badge <?= (int)$c['total_partidas'] > 0 ? 'badge--warning' : 'badge--success' ?>"><?= (int)$c['total_partidas'] ?></span></td>
                        <td class="text-sm"><?= \Core\View::e($c['cargado_por_nombre']) ?></td>
                        <td class="text-sm"><?= \Core\View::e(substr((string)$c['fecha_carga'], 0, 16)) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
