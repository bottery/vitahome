<div class="dashboard-header">
    <h1 class="dashboard-title">Gestión de Solicitudes Operativas</h1>
    <p class="dashboard-subtitle">Monitoreo centralizado de todos los servicios del sistema.</p>
</div>

<?php if (\Core\Session::hasFlash('error')): ?>
    <div class="alert alert-error">
        <?= \Core\Session::getFlash('error') ?>
    </div>
<?php endif; ?>

<!-- Filtros -->
<div class="filters-panel">
    <form method="GET" class="filters-form">
        <input type="hidden" name="route" value="admin/solicitudes">

        <div class="filter-group">
            <label for="filter-search">Buscar</label>
            <input type="text" id="filter-search" name="search" 
                   value="<?= htmlspecialchars($result['filters']['search']) ?>" 
                   placeholder="Código o nombre paciente...">
        </div>

        <div class="filter-group">
            <label for="filter-estado">Estado</label>
            <select id="filter-estado" name="estado">
                <option value="">Todos</option>
                <?php foreach ($estados as $est): ?>
                    <option value="<?= $est['id'] ?>" <?= $result['filters']['estado'] == (string)$est['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($est['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label for="filter-desde">Desde</label>
            <input type="date" id="filter-desde" name="fecha_desde" 
                   value="<?= htmlspecialchars($result['filters']['fecha_desde']) ?>">
        </div>

        <div class="filter-group">
            <label for="filter-hasta">Hasta</label>
            <input type="date" id="filter-hasta" name="fecha_hasta" 
                   value="<?= htmlspecialchars($result['filters']['fecha_hasta']) ?>">
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn-filter">Filtrar</button>
            <a href="?route=admin/solicitudes" class="btn-filter btn-clear">Limpiar</a>
        </div>
    </form>
</div>

<!-- Tabla de Solicitudes -->
<div class="solicitudes-container">
    <div class="table-responsive">
        <table class="solicitudes-table">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Paciente</th>
                    <th>Profesional</th>
                    <th>Especialidad</th>
                    <th>Fecha Programada</th>
                    <th>Estado</th>
                    <th>Tiempo en Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($result['data'] as $sol): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($sol['code']) ?></strong></td>
                        <td><?= htmlspecialchars($sol['patient']['name']) ?></td>
                        <td><?= htmlspecialchars($sol['professional']['name']) ?></td>
                        <td><?= htmlspecialchars($sol['specialty']) ?></td>
                        <td><?= htmlspecialchars($sol['snapshot']['scheduled_date']) ?> <?= htmlspecialchars($sol['snapshot']['scheduled_time']) ?></td>
                        <td><span class="status-badge badge-<?= htmlspecialchars($sol['status']['badge']) ?>"><?= htmlspecialchars($sol['status']['name']) ?></span></td>
                        <td><span class="time-badge"><?= htmlspecialchars($sol['snapshot']['time_in_status']) ?></span></td>
                        <td>
                            <a href="?route=admin/solicitudes/ver&id=<?= $sol['id'] ?>" class="btn-action">Ver Detalle</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($result['data'])): ?>
                    <tr>
                        <td colspan="8" class="empty-state">No se encontraron solicitudes con los filtros aplicados.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Paginación (DA-13) -->
    <?php $pag = $result['pagination']; ?>
    <div class="pagination-wrapper">
        <div class="pagination-info">
            Mostrando <?= count($result['data']) ?> de <?= $pag['total'] ?> solicitudes
        </div>
        <div class="pagination-controls">
            <?php
            // Construir query string preservando filtros
            $filterParams = http_build_query(array_filter($result['filters'], fn($v) => $v !== ''));
            $baseLink = '?route=admin/solicitudes' . ($filterParams ? '&' . $filterParams : '');
            ?>
            <?php if ($pag['page'] > 1): ?>
                <a href="<?= $baseLink ?>&page=<?= $pag['page'] - 1 ?>" class="btn-page">&laquo; Anterior</a>
            <?php else: ?>
                <span class="btn-page disabled">&laquo; Anterior</span>
            <?php endif; ?>

            <span class="page-current">Página <?= $pag['page'] ?> de <?= max(1, $pag['pages']) ?></span>

            <?php if ($pag['page'] < $pag['pages']): ?>
                <a href="<?= $baseLink ?>&page=<?= $pag['page'] + 1 ?>" class="btn-page">Siguiente &raquo;</a>
            <?php else: ?>
                <span class="btn-page disabled">Siguiente &raquo;</span>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.dashboard-header { margin-bottom: 2rem; padding-bottom: 1rem; border-bottom: 1px solid var(--color-border, #e2e8f0); }
.dashboard-title { font-size: 1.8rem; color: var(--color-primary, #0F4C81); margin: 0; }
.dashboard-subtitle { color: var(--color-text-muted, #64748b); margin-top: 0.5rem; }

.alert { padding: 1rem; border-radius: 8px; margin-bottom: 2rem; font-size: 0.95rem; }
.alert-error { background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

/* Filtros */
.filters-panel { background: #f8fafc; border: 1px solid var(--color-border, #e2e8f0); border-radius: 8px; padding: 1.25rem; margin-bottom: 1.5rem; }
.filters-form { display: flex; flex-wrap: wrap; gap: 1rem; align-items: flex-end; }
.filter-group { display: flex; flex-direction: column; gap: 0.3rem; flex: 1; min-width: 160px; }
.filter-group label { font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted, #64748b); text-transform: uppercase; letter-spacing: 0.03em; }
.filter-group input, .filter-group select { padding: 0.5rem 0.75rem; border: 1px solid var(--color-border, #cbd5e1); border-radius: 4px; font-size: 0.9rem; background: #fff; }
.filter-actions { display: flex; gap: 0.5rem; align-items: flex-end; }
.btn-filter { padding: 0.55rem 1rem; border: none; border-radius: 4px; font-size: 0.9rem; cursor: pointer; font-weight: 600; text-decoration: none; background: var(--color-primary, #0F4C81); color: #fff; transition: background 0.2s; }
.btn-filter:hover { background: #0c3d66; }
.btn-clear { background: #e2e8f0; color: #334155; }
.btn-clear:hover { background: #cbd5e1; }

/* Tabla */
.solicitudes-container { background: #fff; border: 1px solid var(--color-border, #e2e8f0); border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); overflow: hidden; }
.table-responsive { overflow-x: auto; }
.solicitudes-table { width: 100%; border-collapse: collapse; }
.solicitudes-table th, .solicitudes-table td { padding: 0.85rem 1rem; text-align: left; border-bottom: 1px solid var(--color-border, #e2e8f0); font-size: 0.9rem; }
.solicitudes-table th { background-color: #f8fafc; font-weight: 600; color: var(--color-text-dark, #334155); white-space: nowrap; }
.solicitudes-table tr:hover { background-color: #f1f5f9; }
.empty-state { text-align: center; padding: 3rem !important; color: var(--color-text-muted, #64748b); }

/* Badges de estado (semánticos, basados en status.badge del Service) */
.status-badge { padding: 0.25rem 0.6rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; white-space: nowrap; }
.badge-info     { background: #e0e7ff; color: #4338ca; }
.badge-success  { background: #dcfce7; color: #15803d; }
.badge-danger   { background: #fee2e2; color: #b91c1c; }
.badge-warning  { background: #fef9c3; color: #a16207; }
.badge-primary  { background: #dbeafe; color: #1d4ed8; }
.badge-muted    { background: #f1f5f9; color: #64748b; }

.time-badge { font-size: 0.8rem; color: var(--color-text-muted, #64748b); font-style: italic; }

.btn-action { display: inline-block; padding: 0.4rem 0.8rem; background-color: var(--color-primary, #0F4C81); color: #fff; text-decoration: none; border-radius: 4px; font-size: 0.85rem; transition: background 0.2s; white-space: nowrap; }
.btn-action:hover { background-color: #0c3d66; }

/* Paginación */
.pagination-wrapper { display: flex; justify-content: space-between; align-items: center; padding: 1rem; background-color: #f8fafc; border-top: 1px solid var(--color-border, #e2e8f0); }
.pagination-info { font-size: 0.9rem; color: var(--color-text-muted, #64748b); }
.pagination-controls { display: flex; gap: 0.5rem; align-items: center; }
.btn-page { padding: 0.4rem 0.8rem; border: 1px solid var(--color-border, #cbd5e1); background: #fff; color: var(--color-text-dark, #334155); text-decoration: none; border-radius: 4px; font-size: 0.9rem; transition: all 0.2s; }
.btn-page:hover:not(.disabled) { background: #f1f5f9; }
.btn-page.disabled { opacity: 0.5; cursor: not-allowed; background: #f8fafc; }
.page-current { font-size: 0.9rem; font-weight: 600; padding: 0 0.5rem; }
</style>
