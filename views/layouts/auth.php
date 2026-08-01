<?php
/**
 * VitaHome MVP 1.0 — Layout de Autenticación
 * ============================================================
 * Archivo:     views/layouts/auth.php
 * Descripción: Layout para pantallas públicas (login, recuperar
 *              contraseña). Centrado vertical, sin sidebar ni
 *              navegación. Diseño limpio institucional.
 *
 * Variables recibidas del Controller (via View::render):
 *   $content    → HTML de la vista hija renderizada
 *   $_csrf      → Campo hidden CSRF (string HTML)
 *   $_csrf_meta → Meta tag CSRF para JS (string HTML)
 *   $title      → Título de la página (opcional)
 *
 * Uso desde Controller:
 *   $this->view('auth/login', $data, 'auth');
 *
 * @package Views\Layouts
 * @version 1.0.0
 * @author  Frontend PWA VitaHome
 */

// Variables con defaults seguros
$title       = $title ?? 'VitaHome';
$description = $description ?? 'Plataforma de servicios médicos domiciliarios';
$_csrf_meta  = $_csrf_meta ?? '';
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
    <link rel="stylesheet" href="<?= \Core\View::asset('css/appskin.css') ?>">

    <!-- Fuente: Inter (system fallback si no carga) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
</head>

<body class="auth-body">

    <!-- Skip to content — Accesibilidad -->
    <a href="#main-content" class="skip-link">Ir al contenido principal</a>

    <!-- ============================================
         LAYOUT AUTENTICACIÓN
         ============================================
         Estructura:
         ┌──────────────────────────────┐
         │                              │
         │     ┌──────────────────┐     │
         │     │   🏥 VitaHome    │     │
         │     │   ─────────────  │     │
         │     │   [contenido]    │     │
         │     │                  │     │
         │     └──────────────────┘     │
         │                              │
         └──────────────────────────────┘
         ============================================ -->

    <main id="main-content" class="auth" role="main">
        <div class="auth__card">

            <!-- Logo -->
            <div class="auth__logo">
                <div class="auth__logo-icon" aria-hidden="true">
                    <svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" width="48" height="48">
                        <!-- Casa -->
                        <path d="M24 4L4 20h4v20h12V28h8v12h12V20h4L24 4z" fill="#0F4C81" opacity="0.9"/>
                        <!-- Cruz médica -->
                        <rect x="19" y="14" width="10" height="3" rx="1" fill="#FFFFFF"/>
                        <rect x="22.5" y="10.5" width="3" height="10" rx="1" fill="#FFFFFF"/>
                        <!-- Corazón pequeño -->
                        <path d="M24 24.5c-.5-.8-2-1.5-3-0.5s-0.5 2.5 3 4.5c3.5-2 4-3.5 3-4.5s-2.5-.3-3 .5z" fill="#2A9D8F" opacity="0.8"/>
                    </svg>
                </div>
                <span class="auth__logo-text">VitaHome</span>
            </div>

            <!-- Contenido de la vista hija (login, recuperar, etc.) -->
            <?= $content ?>

        </div>
    </main>

    <!-- ============================================
         TOAST CONTAINER (notificaciones)
         ============================================ -->
    <div id="toast-container" class="toast-container" aria-live="polite" aria-atomic="true"></div>

    <!-- ============================================
         JAVASCRIPT
         ============================================ -->
    <!-- PWA: registro del service worker (offline + instalable) -->
    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('sw.js').catch(function (e) {
                console.warn('SW no registrado:', e);
            });
        }
    </script>

</body>
</html>
