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

// Rutas GET existentes (misma técnica que sidebar.php): nunca enlazar a un 404
$routesConfig = require dirname(__DIR__, 2) . '/config/routes.php';
$availableRoutes = [];
foreach ($routesConfig as $key => $val) {
    $parts = explode(':', $key);
    $availableRoutes[] = count($parts) > 1 ? $parts[1] : $parts[0];
}

/**
 * Navegación inferior por rol.
 * Máximo 5 items por buenas prácticas UX móvil.
 * Cada item: ['icon' => emoji, 'label' => texto corto, 'route' => ruta]
 */
$bottomNavByRole = [

    // Paciente: Inicio, Solicitar, Solicitudes, Encuestas, Perfil
    1 => [
        ['icon' => 'home', 'label' => 'Inicio',       'route' => 'paciente/dashboard'],
        ['icon' => 'plus', 'label' => 'Solicitar',     'route' => 'paciente/solicitar'],
        ['icon' => 'clipboard', 'label' => 'Solicitudes',   'route' => 'paciente/solicitudes'],
        ['icon' => 'star', 'label' => 'Encuestas',     'route' => 'paciente/encuestas'],
        ['icon' => 'user', 'label' => 'Perfil',        'route' => 'paciente/perfil'],
    ],

    // Profesional: Agenda, Disponibilidad
    2 => [
        ['icon' => 'calendar', 'label' => 'Agenda',         'route' => 'profesional/agenda'],
        ['icon' => 'clock', 'label' => 'Disponibilidad', 'route' => 'profesional/disponibilidad'],
    ],

    // Coordinador: Inicio, Bandeja, Alertas
    3 => [
        ['icon' => 'home', 'label' => 'Inicio',         'route' => 'coordinador/dashboard'],
        ['icon' => 'inbox', 'label' => 'Bandeja',         'route' => 'coordinador/bandeja'],
        ['icon' => 'bell', 'label' => 'Alertas',         'route' => 'coordinador/alertas'],
    ],

    // Admin: Inicio, Usuarios, Solicitudes, Finanzas
    4 => [
        ['icon' => 'home', 'label' => 'Inicio',         'route' => 'admin/dashboard'],
        ['icon' => 'users', 'label' => 'Usuarios',        'route' => 'admin/usuarios'],
        ['icon' => 'clipboard', 'label' => 'Solicitudes',     'route' => 'admin/solicitudes'],
        ['icon' => 'money', 'label' => 'Finanzas',        'route' => 'admin/finanzas'],
    ],
];

$bottomNavItems = array_filter(
    $bottomNavByRole[$_rol_id] ?? [],
    fn($item) => in_array($item['route'], $availableRoutes, true)
);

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
            <span class="bottom-nav__icon" aria-hidden="true"><?= \Core\View::component('icon', ['name' => $item['icon'], 'size' => 22]) ?></span>
            <span class="bottom-nav__label"><?= \Core\View::e($item['label']) ?></span>
        </a>
    <?php endforeach; ?>
</div>
