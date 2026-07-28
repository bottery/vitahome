<?php
/**
 * VitaHome MVP 1.0 — Componente: Sidebar
 * ============================================================
 * Archivo:     views/components/sidebar.php
 * Descripción: Navegación lateral con menú diferenciado por rol.
 *              Colapsable en desktop, overlay en móvil.
 *
 * Variables recibidas (via View::component):
 *   $_user        → Array con datos del usuario
 *   $_rol_id      → ID del rol (1=paciente, 2=profesional, 3=coordinador, 4=admin)
 *   $userName     → Nombre completo
 *   $userInitials → Iniciales
 *   $userRoleName → Nombre del rol legible
 *
 * Uso:
 *   <?= \Core\View::component('sidebar', $data) ?>
 *
 * @package Views\Components
 * @version 1.0.0
 * @author  Frontend PWA VitaHome
 */

$_rol_id      = $_rol_id ?? 0;
$userName     = $userName ?? 'Usuario';
$userInitials = $userInitials ?? 'U';
$userRoleName = $userRoleName ?? '';

// Ruta actual para marcar item activo
$currentRoute = $_GET['route'] ?? '';

// Extraer rutas disponibles directamente de la configuración para saber qué módulos existen
$routesConfig = require dirname(__DIR__, 2) . '/config/routes.php';
$availableRoutes = [];
foreach ($routesConfig as $key => $val) {
    $parts = explode(':', $key);
    $routePath = count($parts) > 1 ? $parts[1] : $parts[0];
    $availableRoutes[] = $routePath;
}

/**
 * Definición de navegación por rol.
 * Cada item: ['icon' => emoji, 'label' => texto, 'route' => ruta, 'badge' => null|int]
 * Cada sección: ['title' => título, 'items' => [...]]
 */
$navByRole = [

    // ================================================================
    // ROL 1: PACIENTE
    // ================================================================
    1 => [
        [
            'title' => 'Principal',
            'items' => [
                ['icon' => '📊', 'label' => 'Dashboard',          'route' => 'paciente/dashboard'],
                ['icon' => '➕', 'label' => 'Solicitar Servicio',  'route' => 'paciente/solicitar'],
                ['icon' => '📋', 'label' => 'Mis Solicitudes',    'route' => 'paciente/solicitudes'],
            ],
        ],
        [
            'title' => 'Historial',
            'items' => [
                ['icon' => '📁', 'label' => 'Historial',          'route' => 'paciente/historial'],
                ['icon' => '⭐', 'label' => 'Calificaciones',     'route' => 'paciente/calificaciones'],
            ],
        ],
        [
            'title' => 'Cuenta',
            'items' => [
                ['icon' => '👤', 'label' => 'Mi Perfil',          'route' => 'paciente/perfil'],
                ['icon' => '🎧', 'label' => 'Soporte',            'route' => 'paciente/soporte'],
            ],
        ],
    ],

    // ================================================================
    // ROL 2: PROFESIONAL
    // ================================================================
    2 => [
        [
            'title' => 'Principal',
            'items' => [
                ['icon' => '📊', 'label' => 'Dashboard',           'route' => 'profesional/dashboard'],
                ['icon' => '📋', 'label' => 'Solicitudes',         'route' => 'profesional/solicitudes'],
                ['icon' => '📅', 'label' => 'Mi Agenda',           'route' => 'profesional/agenda'],
            ],
        ],
        [
            'title' => 'Historial',
            'items' => [
                ['icon' => '📁', 'label' => 'Atenciones',          'route' => 'profesional/historial'],
            ],
        ],
        [
            'title' => 'Cuenta',
            'items' => [
                ['icon' => '👤', 'label' => 'Mi Perfil',           'route' => 'profesional/perfil'],
                ['icon' => '🎧', 'label' => 'Soporte',             'route' => 'profesional/soporte'],
            ],
        ],
    ],

    // ================================================================
    // ROL 3: COORDINADOR
    // ================================================================
    3 => [
        [
            'title' => 'Principal',
            'items' => [
                ['icon' => '📊', 'label' => 'Dashboard',           'route' => 'coordinador/dashboard'],
                ['icon' => '💳', 'label' => 'Pagos Pendientes',    'route' => 'coordinador/pagos'],
                ['icon' => '📋', 'label' => 'Solicitudes',         'route' => 'coordinador/solicitudes'],
            ],
        ],
        [
            'title' => 'Gestión',
            'items' => [
                ['icon' => '🩺', 'label' => 'Profesionales',       'route' => 'coordinador/profesionales'],
            ],
        ],
        [
            'title' => 'Cuenta',
            'items' => [
                ['icon' => '👤', 'label' => 'Mi Perfil',           'route' => 'coordinador/perfil'],
            ],
        ],
    ],

    // ================================================================
    // ROL 4: ADMINISTRADOR
    // ================================================================
    4 => [
        [
            'title' => 'Principal',
            'items' => [
                ['icon' => '📊', 'label' => 'Dashboard',          'route' => 'admin/dashboard'],
                ['icon' => '👥', 'label' => 'Usuarios',            'route' => 'admin/usuarios'],
            ],
        ],
        [
            'title' => 'Sistema',
            'items' => [
                ['icon' => '⚙️', 'label' => 'Configuración',      'route' => 'admin/configuracion'],
                ['icon' => '📈', 'label' => 'Reportes',            'route' => 'admin/reportes'],
                ['icon' => '🎫', 'label' => 'Tickets Soporte',    'route' => 'admin/tickets'],
            ],
        ],
        [
            'title' => 'Operación',
            'items' => [
                ['icon' => '💰', 'label' => 'Finanzas',            'route' => 'admin/finanzas'],
                ['icon' => '📋', 'label' => 'Solicitudes',         'route' => 'admin/solicitudes'],
                ['icon' => '🩺', 'label' => 'Profesionales',       'route' => 'admin/profesionales'],
            ],
        ],
    ],
];

// Obtener la navegación del rol actual
$navSections = $navByRole[$_rol_id] ?? [];

/**
 * Helper: determinar si una ruta es la activa.
 * Compara prefijo para soportar sub-rutas.
 */
if (!function_exists('isActiveRoute')) {
    function isActiveRoute(string $route, string $currentRoute): bool
    {
        if (empty($currentRoute)) {
            return false;
        }
        return $currentRoute === $route || str_starts_with($currentRoute, $route . '/');
    }
}
?>

<div class="sidebar" role="navigation" aria-label="Navegación principal">

    <!-- ==========================================
         BRAND / LOGO
         ========================================== -->
    <a href="<?= \Core\View::url('') ?>" class="sidebar__brand" aria-label="VitaHome - Inicio">
        <svg class="sidebar__brand-icon" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" width="40" height="40" aria-hidden="true">
            <rect width="40" height="40" rx="10" fill="#0F4C81"/>
            <path d="M20 8L8 17h2.5v12h7v-7h5v7h7V17H32L20 8z" fill="#FFFFFF"/>
            <rect x="16" y="13" width="8" height="2" rx="0.5" fill="#0F4C81"/>
            <rect x="18.5" y="10.5" width="3" height="7" rx="0.5" fill="#0F4C81"/>
        </svg>
        <span class="sidebar__brand-text">VitaHome</span>
    </a>

    <!-- ==========================================
         NAVEGACIÓN POR ROL
         ========================================== -->
    <nav class="sidebar__nav">
        <?php foreach ($navSections as $section): ?>
            <div class="sidebar__nav-section">

                <!-- Título de sección -->
                <div class="sidebar__nav-label" aria-hidden="true">
                    <?= \Core\View::e($section['title']) ?>
                </div>

                <!-- Items de navegación -->
                <?php foreach ($section['items'] as $item): ?>
                    <?php
                        $isActive = isActiveRoute($item['route'], $currentRoute);
                        $isAvailable = in_array($item['route'], $availableRoutes);
                        $activeClass = $isActive ? ' sidebar__nav-item--active' : '';
                        $ariaCurrent = $isActive ? ' aria-current="page"' : '';
                    ?>
                    <?php if ($isAvailable): ?>
                        <a
                            href="<?= \Core\View::url($item['route']) ?>"
                            class="sidebar__nav-item<?= $activeClass ?>"
                            <?= $ariaCurrent ?>
                        >
                            <span class="sidebar__nav-icon" aria-hidden="true"><?= $item['icon'] ?></span>
                            <span class="sidebar__nav-text"><?= \Core\View::e($item['label']) ?></span>

                            <?php if (!empty($item['badge'])): ?>
                                <span class="sidebar__nav-badge" aria-label="<?= (int)$item['badge'] ?> pendientes">
                                    <?= (int)$item['badge'] ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>

            </div>
        <?php endforeach; ?>
    </nav>

    <!-- ==========================================
         FOOTER DEL SIDEBAR
         ========================================== -->
    <div class="sidebar__footer">
        <form method="POST" action="<?= \Core\View::url('auth/logout') ?>" style="display:inline;">
            <?= \Core\Csrf::tokenField() ?>
            <button
                type="submit"
                class="sidebar__nav-item"
                id="sidebar-logout"
                style="background:none;border:none;font:inherit;color:inherit;cursor:pointer;width:100%;text-align:left;padding:inherit;"
            >
                <span class="sidebar__nav-icon" aria-hidden="true">🚪</span>
                <span class="sidebar__nav-text">Cerrar Sesión</span>
            </button>
        </form>
    </div>

</div>
