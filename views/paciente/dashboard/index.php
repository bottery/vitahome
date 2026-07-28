<?php
/**
 * VitaHome MVP 1.0 — Vista: Dashboard (Paciente)
 * ============================================================
 * Archivo:     views/paciente/dashboard/index.php
 * Layout:      main.php
 * Descripción: Dashboard principal del paciente con atención activa,
 *              alertas y accesos rápidos.
 */

$paciente = $paciente ?? [];
$alertas_globales = $alertas_globales ?? [];
$atencion_activa = $atencion_activa ?? ['existe' => false];
$acciones_rapidas = $acciones_rapidas ?? [];
$historial_reciente = $historial_reciente ?? [];
$notificaciones_badge = $notificaciones_badge ?? ['encuestas_pendientes' => 0, 'documentos_nuevos' => 0];

$title = 'Dashboard del Paciente';
?>

<div class="pb-6">
    <!-- Header Personalizado -->
    <header class="mb-6 dashboard-header">
        <div class="flex justify-between items-center">
            <div>
                <p class="text-sm dashboard-header__subtitle">Bienvenido(a) a VitaHome</p>
                <h1 class="font-bold dashboard-header__title">Hola, <?= \Core\View::e($paciente['nombre_corto'] ?? 'Paciente') ?></h1>
            </div>
            <div class="text-right">
                <?php
                    $diasSemana = ['domingo','lunes','martes','miércoles','jueves','viernes','sábado'];
                    $meses = [1=>'enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
                    $fechaHoy = ucfirst($diasSemana[(int)date('w')]) . ' ' . date('j') . ' de ' . $meses[(int)date('n')];
                ?>
                <span class="text-xs dashboard-header__time" aria-label="Fecha de hoy">
                    <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="inline-block align-text-top mr-1" aria-hidden="true" role="img"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <?= $fechaHoy ?>
                </span>
            </div>
        </div>
    </header>

    <!-- Alertas Globales -->
    <?php if (!empty($alertas_globales)): ?>
        <section class="mb-6" aria-label="Alertas Importantes">
            <?php foreach ($alertas_globales as $alerta): ?>
                <?= \Core\View::component('shared/alert-banner', ['alerta' => $alerta]) ?>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <!-- Atención Activa (Foco Principal) -->
    <?php if ($atencion_activa['existe']): ?>
        <?= \Core\View::component('patient/hero-atencion-activa', ['atencion' => $atencion_activa]) ?>
    <?php else: ?>
        <!-- Empty State cuando no hay atención activa -->
        <section class="mb-6 text-center dashboard-empty" aria-labelledby="empty-state-title">
            <div class="mb-4 flex justify-center">
                <div class="dashboard-empty__icon-wrapper">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" role="img">
                        <path d="M22 12h-4l-3 9L9 3l-3 9H2"/>
                    </svg>
                </div>
            </div>
            <h2 id="empty-state-title" class="text-xl font-bold mb-2 text-primary">Todo tranquilo por aquí</h2>
            <p class="text-muted mb-6 text-sm dashboard-empty__text">No tienes servicios médicos en curso. ¿Necesitas atención en tu domicilio?</p>
            
            <a href="<?= \Core\View::url('paciente/solicitar') ?>" class="btn btn--primary btn--lg" style="border-radius: var(--radius-full); box-shadow: var(--shadow-md);">
                Solicitar Médico
            </a>
        </section>
    <?php endif; ?>

    <!-- Acciones Rápidas -->
    <?php if (!empty($acciones_rapidas)): ?>
        <section aria-labelledby="acciones-rapidas-title">
            <h3 id="acciones-rapidas-title" class="text-lg font-bold mb-3 mt-2 text-primary">¿Qué necesitas hacer?</h3>
            <div class="dashboard-actions-grid mb-6">
                <?php foreach ($acciones_rapidas as $accion): ?>
                    <a href="<?= \Core\View::url($accion['url'] ?? '#') ?>" class="text-center p-4 dashboard-action-btn">
                        <div class="mb-3 flex justify-center text-primary">
                            <div class="dashboard-action-btn__icon">
                                <?php if (($accion['icono'] ?? '') === 'plus-circle' || stripos($accion['label'] ?? '', 'nueva') !== false): ?>
                                    <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true" role="img"><circle cx="12" cy="12" r="10"/><path d="M12 8v8M8 12h8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                <?php else: ?>
                                    <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true" role="img"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                <?php endif; ?>
                            </div>
                        </div>
                        <span class="text-sm font-bold text-primary"><?= \Core\View::e($accion['label'] ?? 'Acción') ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- Documentos y Encuestas -->
    <section class="dashboard-actions-grid mb-6" aria-label="Gestión adicional">
        <div class="p-3 dashboard-docs-btn" style="opacity:.65; cursor:default;" title="Disponible próximamente">
            <div class="mr-3 text-secondary">
                <div class="dashboard-docs-btn__icon dashboard-docs-btn__icon--docs">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true" role="img"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6z" stroke-linejoin="round"/><path d="M14 2v6h6" stroke-linejoin="round"/></svg>
                </div>
            </div>
            <div>
                <div class="text-sm font-bold text-primary">Documentos</div>
                <?php if (($notificaciones_badge['documentos_nuevos'] ?? 0) > 0): ?>
                    <div class="text-xs font-bold text-success mt-1">
                        <?= $notificaciones_badge['documentos_nuevos'] ?> nuevos
                    </div>
                <?php else: ?>
                    <div class="text-xs text-muted mt-1">Próximamente</div>
                <?php endif; ?>
            </div>
        </div>
        <a href="<?= \Core\View::url('paciente/encuestas') ?>" class="p-3 dashboard-docs-btn">
            <div class="mr-3 text-warning">
                <div class="dashboard-docs-btn__icon dashboard-docs-btn__icon--survey">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true" role="img"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
            </div>
            <div>
                <div class="text-sm font-bold text-primary">Encuestas</div>
                <?php if (($notificaciones_badge['encuestas_pendientes'] ?? 0) > 0): ?>
                    <div class="text-xs font-bold text-warning mt-1">
                        <?= $notificaciones_badge['encuestas_pendientes'] ?> pendiente
                    </div>
                <?php else: ?>
                    <div class="text-xs text-muted mt-1">Completas</div>
                <?php endif; ?>
            </div>
        </a>
    </section>

    <!-- Historial -->
    <?php if (!empty($historial_reciente) || !$atencion_activa['existe']): ?>
        <section aria-labelledby="historial-title">
            <h3 id="historial-title" class="text-lg font-bold mb-3 mt-2 text-primary">Historial Reciente</h3>
            <?php if (empty($historial_reciente)): ?>
                <div class="p-5 text-center text-muted text-sm dashboard-history__empty">
                    Aún no tienes atenciones registradas en tu historial.
                </div>
            <?php else: ?>
                <?php \Core\View::addScript('js/dashboard.js'); \Core\View::addScript('js/patient.js'); ?>
<div class="dashboard-history overflow-hidden">
                    <ul class="dashboard-history__list">
                        <?php foreach ($historial_reciente as $item): ?>
                            <li class="dashboard-history__item">
                                <div class="flex justify-between items-center">
                                    <div>
                                        <div class="text-sm font-bold text-primary mb-1"><?= \Core\View::e($item['servicio'] ?? 'Servicio') ?></div>
                                        <div class="text-xs text-muted flex items-center gap-1">
                                            <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true" role="img"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                            <time datetime="<?= \Core\View::eAttr($item['fecha'] ?? '') ?>"><?= \Core\View::e($item['fecha'] ?? '') ?></time>
                                        </div>
                                    </div>
                                    <div class="text-xs font-semibold px-2 py-1 dashboard-history__badge">
                                        <?= \Core\View::e($item['estado'] ?? 'Finalizado') ?>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>

<script>
    // Polling inteligente para el ETA y el estado
    <?php if ($atencion_activa['existe']): ?>
        document.addEventListener('DOMContentLoaded', function() {
            let estadoActual = '<?= \Core\View::eAttr($atencion_activa['estado']['codigo'] ?? '') ?>';
            let interval = (estadoActual === 'en_camino') ? 15000 : 60000;
            let lastHash = null;
            
            setInterval(() => {
                fetch('<?= \Core\View::url('api/paciente/dashboard/status') ?>')
                    .then(res => res.json())
                    .then(data => {
                        if (lastHash === null) {
                            lastHash = data.hash;
                        } else if (data.hash !== lastHash) {
                            window.location.reload();
                        }
                    })
                    .catch(err => console.error('Error sincronizando estado de atención', err));
            }, interval);
        });
    <?php endif; ?>
</script>
