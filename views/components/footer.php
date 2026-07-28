<?php
/**
 * VitaHome MVP 1.0 — Componente: Footer (Bottom Navigation Móvil)
 * ============================================================
 * Archivo:     views/components/footer.php
 * Descripción: Barra de navegación inferior visible solo en
 *              dispositivos móviles (<768px). Muestra las
 *              4-5 acciones principales según el rol.
 *
 * Variables recibidas (via View::component):
 *   $_rol_id → ID del rol (1=paciente, 2=profesional, 3=coordinador, 4=admin)
 *
 * Uso:
 *   <?= \Core\View::component('footer', ['_rol_id' => $_rol_id]) ?>
 *
 * @package Views\Components
 * @version 1.0.0
 * @author  Frontend PWA VitaHome
 */

$_rol_id = $_rol_id ?? 0;

// Ruta actual para marcar item activo
$currentRoute = $_GET['route'] ?? '';

/**
 * Navegación inferior por rol.
 * Máximo 5 items por buenas prácticas UX móvil.
 * Cada item: ['icon' => emoji, 'label' => texto corto, 'route' => ruta]
 */
$bottomNavByRole = [

    // Paciente: Inicio, Solicitar, Solicitudes, Historial, Perfil
    1 => [
        ['icon' => '🏠', 'label' => 'Inicio',       'route' => 'paciente/dashboard'],
        ['icon' => '➕', 'label' => 'Solicitar',     'route' => 'paciente/solicitar'],
        ['icon' => '📋', 'label' => 'Solicitudes',   'route' => 'paciente/solicitudes'],
        ['icon' => '📁', 'label' => 'Historial',     'route' => 'paciente/historial'],
        ['icon' => '👤', 'label' => 'Perfil',        'route' => 'paciente/perfil'],
    ],

    // Profesional: Inicio, Solicitudes, Agenda, Historial, Perfil
    2 => [
        ['icon' => '🏠', 'label' => 'Inicio',        'route' => 'profesional/dashboard'],
        ['icon' => '📋', 'label' => 'Solicitudes',    'route' => 'profesional/solicitudes'],
        ['icon' => '📅', 'label' => 'Agenda',         'route' => 'profesional/agenda'],
        ['icon' => '📁', 'label' => 'Atenciones',     'route' => 'profesional/historial'],
        ['icon' => '👤', 'label' => 'Perfil',         'route' => 'profesional/perfil'],
    ],

    // Coordinador: Inicio, Pagos, Solicitudes, Profesionales
    3 => [
        ['icon' => '🏠', 'label' => 'Inicio',         'route' => 'coordinador/dashboard'],
        ['icon' => '💳', 'label' => 'Pagos',           'route' => 'coordinador/pagos'],
        ['icon' => '📋', 'label' => 'Solicitudes',     'route' => 'coordinador/solicitudes'],
        ['icon' => '🩺', 'label' => 'Profesionales',   'route' => 'coordinador/profesionales'],
    ],

    // Admin: Inicio, Usuarios, Solicitudes, Reportes, Config
    4 => [
        ['icon' => '🏠', 'label' => 'Inicio',         'route' => 'admin/dashboard'],
        ['icon' => '👥', 'label' => 'Usuarios',        'route' => 'admin/usuarios'],
        ['icon' => '📋', 'label' => 'Solicitudes',     'route' => 'admin/solicitudes'],
        ['icon' => '📈', 'label' => 'Reportes',        'route' => 'admin/reportes'],
        ['icon' => '⚙️', 'label' => 'Config',          'route' => 'admin/configuracion'],
    ],
];

$bottomNavItems = $bottomNavByRole[$_rol_id] ?? [];

/**
 * Helper: determinar si una ruta es la activa (misma lógica que sidebar).
 */
if (!function_exists('isBottomNavActive')) {
    function isBottomNavActive(string $route, string $currentRoute): bool
    {
        if (empty($currentRoute)) {
            return false;
        }
        return $currentRoute === $route || str_starts_with($currentRoute, $route . '/');
    }
}
?>

<div class="bottom-nav">
    <?php foreach ($bottomNavItems as $item): ?>
        <?php
            $isActive = isBottomNavActive($item['route'], $currentRoute);
            $activeClass = $isActive ? ' bottom-nav__item--active' : '';
            $ariaCurrent = $isActive ? ' aria-current="page"' : '';
        ?>
        <a
            href="<?= \Core\View::url($item['route']) ?>"
            class="bottom-nav__item<?= $activeClass ?>"
            <?= $ariaCurrent ?>
            aria-label="<?= \Core\View::eAttr($item['label']) ?>"
        >
            <span class="bottom-nav__icon" aria-hidden="true"><?= $item['icon'] ?></span>
            <span class="bottom-nav__label"><?= \Core\View::e($item['label']) ?></span>
        </a>
    <?php endforeach; ?>
</div>
