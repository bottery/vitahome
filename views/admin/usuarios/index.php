<div class="dashboard-header d-flex justify-between items-center flex-wrap gap-4">
    <div>
        <h1 class="dashboard-title">Gestión de Usuarios</h1>
        <p class="dashboard-subtitle">Listado general de usuarios del sistema.</p>
    </div>
    <a href="<?= \Core\View::url('admin/usuarios/crear') ?>" class="btn btn--primary">
        <?= \Core\View::component('icon', ['name' => 'plus', 'size' => 16]) ?> Crear usuario
    </a>
</div>

<div class="users-container">
    <div class="table-responsive">
        <table class="users-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre Completo</th>
                    <th>Email</th>
                    <th>Rol</th>
                    <th>Documento</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usuarios['data'] as $user): ?>
                    <tr>
                        <td>#<?= htmlspecialchars((string)$user['id']) ?></td>
                        <td><?= htmlspecialchars($user['nombre'] . ' ' . $user['apellido']) ?></td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td><span class="role-badge role-<?= strtolower($user['rol_nombre']) ?>"><?= htmlspecialchars(ucfirst($user['rol_nombre'])) ?></span></td>
                        <td><?= htmlspecialchars((string)$user['documento_numero']) ?></td>
                        <td>
                            <?php if ($user['activo']): ?>
                                <span class="status-badge status-active">Activo</span>
                            <?php else: ?>
                                <span class="status-badge status-inactive">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="?route=admin/usuarios/ver&id=<?= $user['id'] ?>" class="btn-action">Ver / Gestionar</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($usuarios['data'])): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 2rem;">No hay usuarios registrados.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Paginación (DA-07) -->
    <div class="pagination-wrapper">
        <div class="pagination-info">
            Mostrando <?= count($usuarios['data']) ?> de <?= $usuarios['total'] ?> usuarios
        </div>
        <div class="pagination-controls">
            <?php if ($usuarios['current_page'] > 1): ?>
                <a href="?route=admin/usuarios&page=<?= $usuarios['current_page'] - 1 ?>" class="btn-page">&laquo; Anterior</a>
            <?php else: ?>
                <span class="btn-page disabled">&laquo; Anterior</span>
            <?php endif; ?>
            
            <span class="page-current">Página <?= $usuarios['current_page'] ?> de <?= max(1, $usuarios['total_pages']) ?></span>
            
            <?php if ($usuarios['current_page'] < $usuarios['total_pages']): ?>
                <a href="?route=admin/usuarios&page=<?= $usuarios['current_page'] + 1 ?>" class="btn-page">Siguiente &raquo;</a>
            <?php else: ?>
                <span class="btn-page disabled">Siguiente &raquo;</span>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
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
.users-container {
    background: #fff;
    border: 1px solid var(--color-border, #e2e8f0);
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    overflow: hidden;
}
.table-responsive {
    overflow-x: auto;
}
.users-table {
    width: 100%;
    border-collapse: collapse;
}
.users-table th, .users-table td {
    padding: 1rem;
    text-align: left;
    border-bottom: 1px solid var(--color-border, #e2e8f0);
}
.users-table th {
    background-color: #f8fafc;
    font-weight: 600;
    color: var(--color-text-dark, #334155);
}
.users-table tr:hover {
    background-color: #f1f5f9;
}
.role-badge {
    padding: 0.25rem 0.5rem;
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
}
.role-paciente { background: #e0e7ff; color: #4338ca; }
.role-profesional { background: #dcfce7; color: #15803d; }
.role-coordinador { background: #fef9c3; color: #a16207; }
.role-admin { background: #fee2e2; color: #b91c1c; }
.role-superadministrador { background: #fce7f3; color: #9d174d; }
.role-auditor { background: #e2e8f0; color: #334155; }
.role-contabilidad { background: #cffafe; color: #0e7490; }

.status-badge {
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: bold;
}
.status-active { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
.status-inactive { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }

.btn-action {
    display: inline-block;
    padding: 0.4rem 0.8rem;
    background-color: var(--color-primary, #0F4C81);
    color: #fff;
    text-decoration: none;
    border-radius: 4px;
    font-size: 0.85rem;
    transition: background 0.2s;
}
.btn-action:hover {
    background-color: #0c3d66;
}

.pagination-wrapper {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem;
    background-color: #f8fafc;
    border-top: 1px solid var(--color-border, #e2e8f0);
}
.pagination-info {
    font-size: 0.9rem;
    color: var(--color-text-muted, #64748b);
}
.pagination-controls {
    display: flex;
    gap: 0.5rem;
    align-items: center;
}
.btn-page {
    padding: 0.4rem 0.8rem;
    border: 1px solid var(--color-border, #cbd5e1);
    background: #fff;
    color: var(--color-text-dark, #334155);
    text-decoration: none;
    border-radius: 4px;
    font-size: 0.9rem;
    transition: all 0.2s;
}
.btn-page:hover:not(.disabled) {
    background: #f1f5f9;
}
.btn-page.disabled {
    opacity: 0.5;
    cursor: not-allowed;
    background: #f8fafc;
}
.page-current {
    font-size: 0.9rem;
    font-weight: 600;
    padding: 0 0.5rem;
}
</style>
