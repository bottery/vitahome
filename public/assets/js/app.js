/**
 * VitaHome — app.js (shell de la aplicación)
 * ============================================================
 * Comportamiento del App Shell:
 *   - Menú hamburguesa (#sidebar-toggle):
 *       · Móvil/tablet (<1024px): abre el sidebar como overlay
 *         (.app__sidebar--open + .app__sidebar-overlay--visible).
 *       · Desktop (≥1024px): colapsa/expande el sidebar
 *         (.app--sidebar-collapsed en #app), con persistencia.
 *   - Cierre por overlay, tecla Escape o navegación (móvil).
 *
 * Los estados CSS ya existían en layout.css — este archivo los
 * conecta por primera vez.
 */
(function () {
    'use strict';

    var app     = document.getElementById('app');
    var sidebar = document.getElementById('sidebar');
    var overlay = document.getElementById('sidebar-overlay');
    var toggle  = document.getElementById('sidebar-toggle');

    if (!app || !sidebar || !toggle) {
        return;
    }

    var DESKTOP = window.matchMedia('(min-width: 1024px)');
    var STORAGE_KEY = 'vitahome.sidebar.collapsed';

    function abrirMovil() {
        sidebar.classList.add('app__sidebar--open');
        if (overlay) { overlay.classList.add('app__sidebar-overlay--visible'); }
        toggle.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
    }

    function cerrarMovil() {
        sidebar.classList.remove('app__sidebar--open');
        if (overlay) { overlay.classList.remove('app__sidebar-overlay--visible'); }
        toggle.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
    }

    function movilAbierto() {
        return sidebar.classList.contains('app__sidebar--open');
    }

    toggle.addEventListener('click', function () {
        if (DESKTOP.matches) {
            var colapsado = app.classList.toggle('app--sidebar-collapsed');
            try { localStorage.setItem(STORAGE_KEY, colapsado ? '1' : '0'); } catch (e) { /* privado */ }
        } else {
            movilAbierto() ? cerrarMovil() : abrirMovil();
        }
    });

    if (overlay) {
        overlay.addEventListener('click', cerrarMovil);
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && movilAbierto()) {
            cerrarMovil();
        }
    });

    // Navegar desde el sidebar en móvil cierra el menú
    sidebar.addEventListener('click', function (e) {
        if (!DESKTOP.matches && e.target.closest('a.sidebar__nav-item')) {
            cerrarMovil();
        }
    });

    // Al crecer a desktop, limpiar el estado móvil
    DESKTOP.addEventListener('change', function (e) {
        if (e.matches) {
            cerrarMovil();
        } else {
            app.classList.remove('app--sidebar-collapsed');
        }
    });

    // Restaurar preferencia de colapso en desktop
    try {
        if (DESKTOP.matches && localStorage.getItem(STORAGE_KEY) === '1') {
            app.classList.add('app--sidebar-collapsed');
        }
    } catch (e) { /* modo privado */ }
})();

/**
 * PWA — instalación (beforeinstallprompt).
 * La tarjeta #card-instalar-app (Mi Cuenta) permanece oculta hasta
 * que el navegador ofrezca instalar; el botón dispara el prompt.
 */
(function () {
    'use strict';

    var promptDiferido = null;

    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        promptDiferido = e;
        var card = document.getElementById('card-instalar-app');
        if (card) {
            card.style.display = '';
        }
    });

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('#btn-instalar-app');
        if (!btn || !promptDiferido) {
            return;
        }
        promptDiferido.prompt();
        promptDiferido.userChoice.then(function () {
            promptDiferido = null;
            var card = document.getElementById('card-instalar-app');
            if (card) {
                card.style.display = 'none';
            }
        });
    });

    window.addEventListener('appinstalled', function () {
        var card = document.getElementById('card-instalar-app');
        if (card) {
            card.style.display = 'none';
        }
    });
})();
