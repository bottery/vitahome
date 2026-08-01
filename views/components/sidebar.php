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
                ['icon' => 'dashboard', 'label' => 'Dashboard',          'route' => 'paciente/dashboard'],
                ['icon' => 'plus', 'label' => 'Solicitar Servicio',  'route' => 'paciente/solicitar'],
                ['icon' => 'clipboard', 'label' => 'Mis Solicitudes',    'route' => 'paciente/solicitudes'],
            ],
        ],
        [
            'title' => 'Calidad',
            'items' => [
                ['icon' => 'star', 'label' => 'Encuestas',          'route' => 'paciente/encuestas'],
            ],
        ],
        [
            'title' => 'Cuenta',
            'items' => [
                ['icon' => 'user', 'label' => 'Mi Perfil',          'route' => 'paciente/perfil'],
                ['icon' => 'eye',  'label' => 'Accesos a mi historia', 'route' => 'paciente/mi-historia/accesos'],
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
                ['icon' => 'calendar', 'label' => 'Mi Agenda',           'route' => 'profesional/agenda'],
                ['icon' => 'user',     'label' => 'Mi Perfil',           'route' => 'profesional/perfil'],
                ['icon' => 'clock', 'label' => 'Disponibilidad',      'route' => 'profesional/disponibilidad'],
                ['icon' => 'clipboard', 'label' => 'Mis Documentos',      'route' => 'profesional/documentos'],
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
                ['icon' => 'dashboard', 'label' => 'Dashboard',           'route' => 'coordinador/dashboard'],
                ['icon' => 'inbox', 'label' => 'Bandeja de Trabajo',  'route' => 'coordinador/bandeja'],
                ['icon' => 'star', 'label' => 'Novedades',           'route' => 'coordinador/novedades'],
                ['icon' => 'clipboard', 'label' => 'Documentos',         'route' => 'coordinador/documentos'],
                ['icon' => 'heart-pulse', 'label' => 'Órdenes médicas',   'route' => 'coordinador/ordenes'],
                ['icon' => 'video',    'label' => 'Telemedicina',       'route' => 'coordinador/telemedicina', 'flag' => 'telemedicine.enabled'],
                ['icon' => 'flask',    'label' => 'Laboratorio',        'route' => 'coordinador/laboratorio',  'flag' => 'laboratory.enabled'],
                ['icon' => 'pill',     'label' => 'Farmacia',           'route' => 'coordinador/farmacia',     'flag' => 'pharmacy.enabled'],
                ['icon' => 'repeat',   'label' => 'Reprogramaciones',   'route' => 'coordinador/reprogramaciones'],
                ['icon' => 'mail',     'label' => 'Comunicaciones',     'route' => 'comunicaciones'],
                ['icon' => 'users',    'label' => 'Fusión de pacientes', 'route' => 'coordinador/fusion'],
                ['icon' => 'money', 'label' => 'Reembolsos',          'route' => 'coordinador/reembolsos'],
                ['icon' => 'alert-triangle', 'label' => 'Incidentes',  'route' => 'coordinador/incidentes'],
                ['icon' => 'bell', 'label' => 'Alertas',             'route' => 'coordinador/alertas'],
                ['icon' => 'chart', 'label' => 'Analítica',           'route' => 'analitica'],
            ],
        ],
        [
            'title' => 'Equipo',
            'items' => [
                ['icon' => 'plus', 'label' => 'Registrar profesional', 'route' => 'admin/usuarios/crear'],
                ['icon' => 'users', 'label' => 'Usuarios',             'route' => 'admin/usuarios'],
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
                ['icon' => 'dashboard', 'label' => 'Dashboard',          'route' => 'admin/dashboard'],
                ['icon' => 'users', 'label' => 'Usuarios',            'route' => 'admin/usuarios'],
            ],
        ],
        [
            'title' => 'Operación',
            'items' => [
                ['icon' => 'mail',  'label' => 'Comunicaciones',      'route' => 'comunicaciones'],
                ['icon' => 'money', 'label' => 'Finanzas',            'route' => 'admin/finanzas'],
                ['icon' => 'wallet', 'label' => 'Nómina (lotes)',      'route' => 'contabilidad/lotes'],
                ['icon' => 'file-text', 'label' => 'Notas de ajuste',     'route' => 'contabilidad/notas'],
                ['icon' => 'money', 'label' => 'Reembolsos',          'route' => 'admin/reembolsos'],
                ['icon' => 'clipboard', 'label' => 'Solicitudes',         'route' => 'admin/solicitudes'],
            ],
        ],
        [
            'title' => 'Sistema',
            'items' => [
                ['icon' => 'chart',  'label' => 'Analítica',           'route' => 'analitica'],
                ['icon' => 'alert-triangle', 'label' => 'Incidentes',  'route' => 'coordinador/incidentes'],
                ['icon' => 'clock', 'label' => 'Feature Flags',       'route' => 'admin/flags'],
                ['icon' => 'search', 'label' => 'Auditoría',           'route' => 'auditoria'],
                ['icon' => 'key',    'label' => 'Accesos y seguridad', 'route' => 'auditoria/seguridad'],
                ['icon' => 'shield', 'label' => 'Integridad',          'route' => 'auditoria/integridad'],
                ['icon' => 'lock',   'label' => 'Retención',           'route' => 'auditoria/retencion'],
                ['icon' => 'alert-triangle', 'label' => 'Riesgos',      'route' => 'auditoria/riesgos'],
                ['icon' => 'file-text', 'label' => 'Políticas',         'route' => 'auditoria/politicas'],
            ],
        ],
    ],

    // ================================================================
    // ROL 6: AUDITOR (CO-1 — solo lectura, garantía estructural)
    // ================================================================
    6 => [
        [
            'title' => 'Compliance',
            'items' => [
                ['icon' => 'chart',  'label' => 'Analítica',          'route' => 'analitica'],
                ['icon' => 'search', 'label' => 'Auditoría',          'route' => 'auditoria'],
                ['icon' => 'key',    'label' => 'Accesos y seguridad', 'route' => 'auditoria/seguridad'],
                ['icon' => 'eye',    'label' => 'Lecturas clínicas',  'route' => 'auditoria/accesos'],
                ['icon' => 'shield', 'label' => 'Consentimientos',    'route' => 'auditoria/consentimientos'],
                ['icon' => 'shield', 'label' => 'Integridad',         'route' => 'auditoria/integridad'],
                ['icon' => 'lock',   'label' => 'Retención',          'route' => 'auditoria/retencion'],
                ['icon' => 'alert-triangle', 'label' => 'Riesgos',     'route' => 'auditoria/riesgos'],
                ['icon' => 'file-text', 'label' => 'Políticas',        'route' => 'auditoria/politicas'],
            ],
        ],
    ],

    // ================================================================
    // ROL 7: CONTABILIDAD (F-3 — segregación de funciones)
    // ================================================================
    7 => [
        [
            'title' => 'Contabilidad',
            'items' => [
                ['icon' => 'wallet',    'label' => 'Nómina (lotes)',   'route' => 'contabilidad/lotes'],
                ['icon' => 'file-text', 'label' => 'Notas de ajuste',  'route' => 'contabilidad/notas'],
                ['icon' => 'repeat',    'label' => 'Conciliación',     'route' => 'contabilidad/conciliacion'],
                ['icon' => 'lock',      'label' => 'Cierres',          'route' => 'contabilidad/cierres'],
                ['icon' => 'chart',     'label' => 'Analítica',        'route' => 'analitica'],
            ],
        ],
    ],
];

// Obtener la navegación del rol actual, ocultando secciones sin items
// disponibles. Los items con 'flag' solo aparecen con el feature flag
// encendido (lanzamiento por etapas: apagar el servicio lo oculta).
$flagService = new \App\Services\FeatureFlagService();
$navSections = array_filter(
    array_map(function ($section) use ($availableRoutes, $flagService) {
        $section['items'] = array_filter(
            $section['items'],
            fn($item) => in_array($item['route'], $availableRoutes, true)
                && (empty($item['flag']) || $flagService->isEnabled($item['flag']))
        );
        return $section;
    }, $navByRole[$_rol_id] ?? []),
    fn($section) => !empty($section['items'])
);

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
                            <span class="sidebar__nav-icon" aria-hidden="true"><?= \Core\View::component('icon', ['name' => $item['icon'], 'size' => 20]) ?></span>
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
                <span class="sidebar__nav-icon" aria-hidden="true"><?= \Core\View::component('icon', ['name' => 'logout', 'size' => 20]) ?></span>
                <span class="sidebar__nav-text">Cerrar Sesión</span>
            </button>
        </form>
    </div>

</div>
