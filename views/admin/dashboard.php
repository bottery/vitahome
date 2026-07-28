<?php \Core\View::addScript('js/dashboard.js'); ?>
<div class="dashboard-container">
    <h1 class="dashboard-title">Centro de Control Administrativo</h1>
    <p class="dashboard-subtitle">Bienvenido al Dashboard Ejecutivo, <?= htmlspecialchars(\Core\Session::getUserField('nombre') . ' ' . \Core\Session::getUserField('apellido')) ?>.</p>
</div>

<!-- Helper para renderizar tarjetas de KPI -->
<?php
function renderKpiCard(array $kpiData, bool $highlight = false): void {
    $isError = ($kpiData['status'] !== 'ok');
    $cardClass = 'kpi-card' . ($highlight ? ' highlight' : '') . ($isError ? ' error' : '');
    $value = $isError ? '—' : htmlspecialchars((string)$kpiData['value']);
    ?>
    <div class="<?= $cardClass ?>" id="<?= htmlspecialchars($kpiData['id']) ?>">
        <div class="kpi-title"><?= htmlspecialchars($kpiData['label']) ?></div>
        <?php if ($isError): ?>
            <div class="kpi-error-msg"><?= htmlspecialchars($kpiData['message'] ?? 'Error desconocido') ?></div>
        <?php else: ?>
            <div class="kpi-value"><?= $value ?></div>
        <?php endif; ?>
    </div>
    <?php
}
?>

<!-- Grid Principal de KPIs -->
<div class="kpi-grid">

    <!-- Sección: Lo que requiere atención HOY (jerarquía primero) -->
    <div class="kpi-section">
        <h2 class="section-title">Requiere Atención</h2>
        <div class="cards-wrapper">
            <?php renderKpiCard($kpis['finanzas']['pendientes'], true); ?>
            <?php renderKpiCard($kpis['operacion']['pendientes'], true); ?>
            <?php renderKpiCard($kpis['actividad']['servicios_hoy'], true); ?>
        </div>
    </div>

    <!-- Sección: Operación -->
    <div class="kpi-section">
        <h2 class="section-title">Operación</h2>
        <div class="cards-wrapper">
            <?php renderKpiCard($kpis['operacion']['totales']); ?>
            <?php renderKpiCard($kpis['operacion']['en_curso']); ?>
            <?php renderKpiCard($kpis['operacion']['finalizadas']); ?>
            <?php renderKpiCard($kpis['finanzas']['verificados']); ?>
        </div>
    </div>

    <!-- Sección: Usuarios -->
    <div class="kpi-section">
        <h2 class="section-title">Usuarios</h2>
        <div class="cards-wrapper">
            <?php renderKpiCard($kpis['usuarios']['total_pacientes']); ?>
            <?php renderKpiCard($kpis['usuarios']['total_profesionales']); ?>
            <?php renderKpiCard($kpis['usuarios']['total_coordinadores']); ?>
        </div>
    </div>

    <!-- Sección: Calidad e ICV (Épica 07, Slice 7.3) -->
    <?php if (is_array($icv ?? null)): ?>
    <div class="kpi-section">
        <h2 class="section-title">Calidad e ICV</h2>
        <div class="cards-wrapper">
            <div class="kpi-card highlight" id="kpi-icv-global">
                <div class="kpi-title">ICV Global (0-100)</div>
                <div class="kpi-value"><?= $icv['icv_global'] !== null ? htmlspecialchars((string)$icv['icv_global']) : '—' ?></div>
            </div>
            <div class="kpi-card" id="kpi-icv-respondidas">
                <div class="kpi-title">Encuestas Respondidas</div>
                <div class="kpi-value"><?= htmlspecialchars((string)$icv['respondidas']) ?></div>
            </div>
            <div class="kpi-card" id="kpi-icv-pendientes">
                <div class="kpi-title">Encuestas Pendientes</div>
                <div class="kpi-value"><?= htmlspecialchars((string)$icv['pendientes']) ?></div>
            </div>
            <div class="kpi-card" id="kpi-icv-tasa">
                <div class="kpi-title">Tasa de Respuesta</div>
                <div class="kpi-value"><?= htmlspecialchars((string)$icv['tasa_respuesta']) ?>%</div>
            </div>
        </div>

        <?php if (!empty($icvRanking)): ?>
        <div class="icv-ranking mt-4">
            <h3 class="section-title" style="font-size:1rem;">Ranking de Profesionales por ICV</h3>
            <div class="table-responsive">
            <table class="icv-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Profesional</th>
                        <th>ICV</th>
                        <th>Promedio (1-5)</th>
                        <th>Encuestas</th>
                        <th>Atenciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($icvRanking as $i => $prof): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= htmlspecialchars($prof['nombre']) ?></td>
                        <td><strong><?= $prof['icv'] !== null ? htmlspecialchars((string)$prof['icv']) : '—' ?></strong></td>
                        <td><?= $prof['promedio'] !== null ? htmlspecialchars((string)$prof['promedio']) : '—' ?></td>
                        <td><?= htmlspecialchars((string)$prof['encuestas_respondidas']) ?></td>
                        <td><?= htmlspecialchars((string)$prof['total_atenciones']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

</div>

<!-- Accesos Rápidos -->
<div class="quick-access-section">
    <h2 class="section-title">Accesos Rápidos</h2>
    <div class="cards-wrapper">
        <?php 
        $accesos = $kpis['accesos_rapidos'] ?? [];
        usort($accesos, fn($a, $b) => $a['order'] <=> $b['order']);
        foreach ($accesos as $link): 
        ?>
            <?php if (empty($link['coming_soon'])): ?>
                <a href="<?= htmlspecialchars($link['ruta']) ?>" class="quick-card" style="border-left: 4px solid <?= htmlspecialchars($link['color']) ?>;">
                    <span class="icon-chip" style="background: <?= htmlspecialchars($link['color']) ?>1A; color: <?= htmlspecialchars($link['color']) ?>;"><?= \Core\View::component('icon', ['name' => $link['icono'], 'size' => 22]) ?></span>
                    <div class="quick-card-content">
                        <strong><?= htmlspecialchars($link['titulo']) ?></strong>
                        <small><?= htmlspecialchars($link['descripcion']) ?></small>
                    </div>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</div>

<style>
/* Estilos básicos para el Stub Inicial del Dashboard */
.dashboard-header {
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid var(--color-border, #e2e8f0);
}
.dashboard-title {
    font-size: 1.8rem;
    color: var(--color-primary, #0F4C81);
    margin: 0;
}
.dashboard-subtitle {
    color: var(--color-text-muted, #64748b);
    margin-top: 0.5rem;
}
.kpi-grid {
    display: flex;
    flex-direction: column;
    gap: 2rem;
    margin-bottom: 3rem;
}
.section-title {
    font-size: 1.2rem;
    margin-bottom: 1rem;
    color: var(--color-text-dark, #334155);
}
.cards-wrapper {
    display: flex;
    flex-wrap: wrap;
    gap: 1rem;
}
.kpi-card {
    background-color: var(--color-bg-card, #ffffff);
    border: 1px solid var(--color-border, #e2e8f0);
    border-radius: 8px;
    padding: 1.5rem;
    flex: 1;
    min-width: 200px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}
.kpi-card.highlight {
    background-color: var(--color-primary-light, #e0f2fe);
    border-color: var(--color-primary, #0F4C81);
}
.kpi-card.error {
    border-color: #ef4444;
    background-color: #fef2f2;
}
.kpi-title {
    font-size: 0.9rem;
    color: var(--color-text-muted, #64748b);
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 0.5rem;
}
.kpi-value {
    font-size: 2rem;
    font-weight: bold;
    color: var(--color-primary, #0F4C81);
}
.kpi-error-msg {
    font-size: 0.85rem;
    color: #ef4444;
    margin-top: 0.5rem;
}
.quick-access-section {
    margin-top: 2rem;
    padding-top: 2rem;
    border-top: 1px solid var(--color-border, #e2e8f0);
}
.quick-card {
    display: flex;
    align-items: center;
    gap: 1rem;
    background-color: var(--color-bg-light, #f8fafc);
    border: 1px solid var(--color-border, #e2e8f0);
    border-radius: 8px;
    padding: 1rem;
    flex: 1;
    min-width: 200px;
    text-decoration: none;
    color: var(--color-text-dark, #334155);
    transition: all 0.2s;
    position: relative;
}
.quick-card:hover:not(.disabled) {
    background-color: #f1f5f9;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}
.quick-card.disabled {
    opacity: 0.6;
    cursor: not-allowed;
    background-color: #f1f5f9;
}
.quick-card .icon {
    font-size: 1.5rem;
}
.quick-card-content {
    display: flex;
    flex-direction: column;
}
.quick-card-content strong {
    font-weight: 600;
}
.quick-card-content small {
    color: var(--color-text-muted, #64748b);
    font-size: 0.8rem;
    margin-bottom: 0.25rem;
}
.icv-table {
    width: 100%;
    border-collapse: collapse;
    background-color: var(--color-bg-card, #ffffff);
    border: 1px solid var(--color-border, #e2e8f0);
    border-radius: 8px;
    overflow: hidden;
    font-size: 0.9rem;
}
.icv-table th, .icv-table td {
    padding: 0.6rem 1rem;
    text-align: left;
    border-bottom: 1px solid var(--color-border, #e2e8f0);
}
.icv-table th {
    background-color: var(--color-bg-light, #f8fafc);
    color: var(--color-text-muted, #64748b);
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}
.badge-coming-soon {
    display: inline-block;
    font-size: 0.65rem;
    background: #e2e8f0;
    color: #475569;
    padding: 2px 6px;
    border-radius: 4px;
    font-weight: bold;
    text-transform: uppercase;
    align-self: flex-start;
}
</style>
