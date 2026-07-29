<?php
/**
 * VitaHome MVP 1.0 — Layout Principal
 * ============================================================
 * Archivo:     views/layouts/main.php
 * Descripción: Layout para todas las pantallas autenticadas.
 *              Header + Sidebar + Contenido + Bottom Nav.
 *
 * Variables recibidas del Controller (via View::render):
 *   $content     → HTML de la vista hija renderizada
 *   $_user       → Array con datos del usuario autenticado
 *   $_rol_id     → ID del rol del usuario (int)
 *   $_flashes    → Array de flash messages ['type' => 'message']
 *   $_csrf       → Campo hidden CSRF (string HTML)
 *   $_csrf_meta  → Meta tag CSRF para JS (string HTML)
 *   $title       → Título de la página (opcional)
 *   $breadcrumb  → Array de breadcrumb [['label'=>'', 'url'=>'']] (opcional)
 *
 * Uso desde Controller:
 *   $this->view('paciente/dashboard', $data, 'main');
 *
 * @package Views\Layouts
 * @version 1.0.0
 * @author  Frontend PWA VitaHome
 */

// Variables con defaults seguros
$title       = $title ?? 'VitaHome';
$description = $description ?? 'Plataforma de servicios médicos domiciliarios';
$_user       = $_user ?? [];
$_rol_id     = $_rol_id ?? 0;
$_flashes    = $_flashes ?? [];
$_csrf_meta  = $_csrf_meta ?? '';
$breadcrumb  = $breadcrumb ?? [];

// Datos del usuario para el template
$userName    = ($_user['nombre'] ?? '') . ' ' . ($_user['apellido'] ?? '');
$userName    = trim($userName) ?: 'Usuario';
$userInitials = mb_strtoupper(
    mb_substr($_user['nombre'] ?? 'U', 0, 1) .
    mb_substr($_user['apellido'] ?? '', 0, 1)
);
$userEmail   = $_user['email'] ?? '';

// Mapa de rol_id a nombre legible
$roleNames = [
    1 => 'Paciente',
    2 => 'Profesional',
    3 => 'Coordinador',
    4 => 'Administrador',
    5 => 'Superadministrador',
    6 => 'Auditor',
    7 => 'Contabilidad',
];
$userRoleName = $roleNames[$_rol_id] ?? 'Usuario';
?>
<!DOCTYPE html>
<html lang="es" dir="ltr">
<head>
    <!-- ============================================
         META BÁSICO
         ============================================ -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <!-- SEO -->
    <title><?= \Core\View::e($title) ?> — VitaHome</title>
    <meta name="description" content="<?= \Core\View::eAttr($description) ?>">
    <meta name="robots" content="noindex, nofollow">

    <!-- ============================================
         PWA META
         ============================================ -->
    <meta name="theme-color" content="#0F4C81">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="VitaHome">

    <!-- Manifest -->
    <link rel="manifest" href="<?= \Core\View::asset('../manifest.json') ?>">

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="<?= \Core\View::asset('img/favicon.svg') ?>">
    <link rel="apple-touch-icon" href="<?= \Core\View::asset('icons/icon-192.png') ?>">

    <!-- ============================================
         CSRF META (para JavaScript fetch)
         ============================================ -->
    <?= $_csrf_meta ?>

    <!-- ============================================
         CSS — Design System
         ============================================ -->
    <link rel="stylesheet" href="<?= \Core\View::asset('css/variables.css') ?>">
    <link rel="stylesheet" href="<?= \Core\View::asset('css/reset.css') ?>">
    <link rel="stylesheet" href="<?= \Core\View::asset('css/layout.css') ?>">
    <link rel="stylesheet" href="<?= \Core\View::asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= \Core\View::asset('css/forms.css') ?>">
    <link rel="stylesheet" href="<?= \Core\View::asset('css/utilities.css') ?>">
    <link rel="stylesheet" href="<?= \Core\View::asset('css/responsive.css') ?>">
    <link rel="stylesheet" href="<?= \Core\View::asset('css/modern.css') ?>">

    <!-- Fuente: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
</head>

<body>

    <!-- Skip to content — Accesibilidad -->
    <a href="#main-content" class="skip-link">Ir al contenido principal</a>

    <!-- ============================================
         APP SHELL
         ============================================
         Estructura Desktop (≥1024px):
         ┌──────────┬───────────────────┐
         │          │     HEADER        │
         │ SIDEBAR  ├───────────────────┤
         │ (260px)  │                   │
         │          │   MAIN CONTENT    │
         │          │                   │
         └──────────┴───────────────────┘

         Estructura Mobile (<768px):
         ┌──────────────────────┐
         │      HEADER (64px)   │
         ├──────────────────────┤
         │                      │
         │      MAIN CONTENT    │
         │                      │
         ├──────────────────────┤
         │   BOTTOM NAV (60px)  │
         └──────────────────────┘
         ============================================ -->

    <div class="app" id="app">

        <!-- ========================================
             SIDEBAR
             ======================================== -->
        <aside class="app__sidebar" id="sidebar" aria-label="Menú de navegación">
            <?= \Core\View::component('sidebar', [
                '_user'      => $_user,
                '_rol_id'    => $_rol_id,
                'userName'   => $userName,
                'userInitials' => $userInitials,
                'userRoleName' => $userRoleName,
            ]) ?>
        </aside>

        <!-- Overlay del sidebar (móvil) -->
        <div class="app__sidebar-overlay" id="sidebar-overlay" aria-hidden="true"></div>

        <!-- ========================================
             HEADER
             ======================================== -->
        <header class="app__header" role="banner">
            <?= \Core\View::component('navbar', [
                '_user'       => $_user,
                '_rol_id'     => $_rol_id,
                'userName'    => $userName,
                'userInitials' => $userInitials,
                'userRoleName' => $userRoleName,
                'userEmail'   => $userEmail,
            ]) ?>
        </header>

        <!-- ========================================
             CONTENIDO PRINCIPAL
             ======================================== -->
        <main class="app__main" id="main-content" role="main">
            <div class="app__content">

                <!-- Breadcrumb (si se proporcionó) -->
                <?php if (!empty($breadcrumb)): ?>
                    <?= \Core\View::component('breadcrumb', ['items' => $breadcrumb]) ?>
                <?php endif; ?>

                <!-- Flash messages -->
                <?php if (!empty($_flashes)): ?>
                    <div class="mb-4" id="flash-messages">
                        <?php foreach ($_flashes as $type => $message): ?>
                            <?= \Core\View::component('alert', [
                                'type'    => $type,
                                'message' => $message,
                                'dismissible' => true,
                            ]) ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Contenido de la vista hija -->
                <?= $content ?>

            </div>
        </main>

        <!-- ========================================
             BOTTOM NAVIGATION (Móvil)
             ======================================== -->
        <nav class="app__bottom-nav visible-mobile" id="bottom-nav" aria-label="Navegación principal móvil">
            <?= \Core\View::component('footer', [
                '_rol_id' => $_rol_id,
            ]) ?>
        </nav>

    </div><!-- /.app -->

    <!-- ============================================
         TOAST CONTAINER (notificaciones flotantes)
         ============================================ -->
    <div id="toast-container" class="toast-container" aria-live="polite" aria-atomic="true"></div>

    <!-- ============================================
         MODAL CONTAINER (modales globales)
         ============================================ -->
    <div id="modal-container"></div>

    <!-- ============================================
         JAVASCRIPT
         ============================================ -->
    <!-- Scripts Globales (Vanilla JS) -->
    <script src="<?= \Core\View::asset('js/config.js') ?>"></script>
    <script src="<?= \Core\View::asset('js/storage.js') ?>"></script>
    <script src="<?= \Core\View::asset('js/eventbus.js') ?>"></script>
    <script src="<?= \Core\View::asset('js/api.js') ?>"></script>
    <script src="<?= \Core\View::asset('js/utils.js') ?>"></script>
    <script src="<?= \Core\View::asset('js/toast.js') ?>"></script>
    <script src="<?= \Core\View::asset('js/modal.js') ?>"></script>
    <script src="<?= \Core\View::asset('js/validation.js') ?>"></script>
    <script src="<?= \Core\View::asset('js/forms.js') ?>"></script>
    <script src="<?= \Core\View::asset('js/notifications.js') ?>"></script>
    <script src="<?= \Core\View::asset('js/app.js') ?>"></script>

    <!-- Scripts Modulares Específicos por Vista -->
    <?= \Core\View::renderScripts() ?>

</body>
</html>

