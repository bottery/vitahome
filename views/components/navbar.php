<?php
/**
 * VitaHome MVP 1.0 — Componente: Navbar (Header Bar)
 * ============================================================
 * Archivo:     views/components/navbar.php
 * Descripción: Barra superior del layout principal.
 *              Hamburguesa + Logo (móvil) + Notificaciones + Usuario.
 *
 * Variables recibidas (via View::component):
 *   $_user        → Array con datos del usuario
 *   $_rol_id      → ID del rol
 *   $userName     → Nombre completo del usuario
 *   $userInitials → Iniciales (ej: "JR")
 *   $userRoleName → Nombre del rol (ej: "Paciente")
 *
 * Uso:
 *   <?= \Core\View::component('navbar', $data) ?>
 *
 * @package Views\Components
 * @version 1.0.0
 * @author  Frontend PWA VitaHome
 */

$_user        = $_user ?? [];
$userName     = $userName ?? 'Usuario';
$userInitials = $userInitials ?? 'U';
$userRoleName = $userRoleName ?? '';
$userAvatar   = $_user['avatar'] ?? '';
// Fotos gestionadas por Mi Perfil (PR-1) viven en storage/ y se sirven autenticadas
if ($userAvatar !== '' && preg_match('/^av_\d+_[a-f0-9]+\.(jpg|png)$/', (string)$userAvatar)) {
    $userAvatar = \Core\View::url('perfil/foto');
}
$userEmail    = $userEmail ?? ($_user['email'] ?? '');
?>

<nav class="header" role="navigation" aria-label="Barra superior">

    <!-- ==========================================
         TOGGLE SIDEBAR
         ========================================== -->
    <button
        class="header__toggle"
        id="sidebar-toggle"
        type="button"
        aria-label="Abrir menú de navegación"
        aria-expanded="false"
        aria-controls="sidebar"
    >
        <span class="header__toggle-icon" aria-hidden="true">
            <span></span>
            <span></span>
            <span></span>
        </span>
    </button>

    <!-- ==========================================
         BRAND (visible solo en móvil/tablet)
         ========================================== -->
    <a href="<?= \Core\View::url('') ?>" class="header__brand" aria-label="VitaHome - Inicio">
        <svg class="header__brand-icon" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" width="32" height="32" aria-hidden="true">
            <path d="M16 2L2 13h3v14h8V19h6v8h8V13h3L16 2z" fill="#0F4C81"/>
            <rect x="12" y="9" width="8" height="2.5" rx="1" fill="#FFFFFF"/>
            <rect x="14.75" y="6.25" width="2.5" height="8" rx="1" fill="#FFFFFF"/>
        </svg>
        <span>VitaHome</span>
    </a>

    <!-- ==========================================
         SPACER (empuja acciones a la derecha)
         ========================================== -->
    <div class="header__spacer"></div>

    <!-- ==========================================
         ACCIONES
         ========================================== -->
    <div class="header__actions">

        <!-- Notificaciones (Notification Center in-app) -->
        <?php
            $notifUsuarioId = (int)($_user['id'] ?? 0);
            $notifNoLeidas  = 0;
            $notifUltimas   = [];
            if ($notifUsuarioId > 0) {
                try {
                    $notifService  = new \App\Services\NotificationService();
                    $notifNoLeidas = $notifService->contarNoLeidas($notifUsuarioId);
                    $notifUltimas  = $notifService->ultimas($notifUsuarioId, 8);
                } catch (\Throwable $e) {
                    error_log('Navbar notificaciones: ' . $e->getMessage());
                }
            }
        ?>
        <div class="dropdown" id="notif-dropdown" style="position: relative;">
            <button
                class="header__action-btn"
                id="notifications-btn"
                type="button"
                aria-label="Notificaciones<?= $notifNoLeidas > 0 ? ' (' . $notifNoLeidas . ' sin leer)' : '' ?>"
                title="Notificaciones"
                aria-haspopup="true"
                aria-expanded="false"
                style="position: relative;"
            >
                <span aria-hidden="true"><?= \Core\View::component('icon', ['name' => 'bell', 'size' => 20]) ?></span>
                <?php if ($notifNoLeidas > 0): ?>
                    <span class="header__action-badge" style="position:absolute; top:2px; right:2px; min-width:16px; height:16px; padding:0 4px; border-radius:9999px; background:var(--color-error); color:#fff; font-size:10px; font-weight:700; display:flex; align-items:center; justify-content:center; line-height:1;">
                        <?= $notifNoLeidas > 9 ? '9+' : $notifNoLeidas ?>
                    </span>
                <?php endif; ?>
            </button>

            <div class="dropdown__menu" id="notif-dropdown-menu" role="menu" style="right:0; left:auto; min-width:320px; max-width:90vw;">
                <div class="dropdown__header d-flex justify-between items-center">
                    <span class="font-semibold">Notificaciones</span>
                    <?php if ($notifNoLeidas > 0): ?>
                        <form method="POST" action="<?= \Core\View::url('notificaciones/leidas') ?>" style="display:inline;">
                            <?= \Core\Csrf::tokenField() ?>
                            <button type="submit" class="text-xs" style="background:none;border:none;cursor:pointer;color:var(--color-primary);font-weight:600;">
                                Marcar todas leídas
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
                <div class="dropdown__divider"></div>

                <?php if (empty($notifUltimas)): ?>
                    <div class="p-4 text-center text-muted text-sm">
                        No tienes notificaciones todavía.
                    </div>
                <?php else: ?>
                    <div style="max-height: 340px; overflow-y: auto;">
                        <?php foreach ($notifUltimas as $notif): ?>
                            <a href="<?= \Core\View::url('notificaciones/ir?id=' . (int)$notif['id']) ?>"
                               class="dropdown__item"
                               role="menuitem"
                               style="display:block; white-space:normal; <?= $notif['leida'] ? 'opacity:.65;' : 'background:var(--color-primary-light);' ?>">
                                <span class="font-semibold text-sm d-block"><?= \Core\View::e($notif['titulo']) ?></span>
                                <span class="text-xs text-secondary d-block mt-1" style="line-height:1.4;"><?= \Core\View::e($notif['mensaje']) ?></span>
                                <span class="text-xs text-muted d-block mt-1"><?= \Core\View::e(substr((string)$notif['fecha_creacion'], 0, 16)) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ======================================
             USER DROPDOWN
             ====================================== -->
        <div class="dropdown" id="user-dropdown">
            <button
                class="header__user"
                id="user-dropdown-toggle"
                type="button"
                aria-haspopup="true"
                aria-expanded="false"
                aria-label="Menú de usuario"
            >
                <!-- Avatar -->
                <?php if (!empty($userAvatar)): ?>
                    <div class="avatar avatar--sm">
                        <img
                            src="<?= \Core\View::eAttr($userAvatar) ?>"
                            alt="<?= \Core\View::eAttr($userName) ?>"
                            loading="lazy"
                        >
                    </div>
                <?php else: ?>
                    <div class="avatar avatar--sm">
                        <?= \Core\View::e($userInitials) ?>
                    </div>
                <?php endif; ?>

                <!-- Nombre + Rol (oculto en móvil) -->
                <div class="hidden-mobile">
                    <div class="header__user-name"><?= \Core\View::e($userName) ?></div>
                    <div class="header__user-role"><?= \Core\View::e($userRoleName) ?></div>
                </div>

                <!-- Chevron -->
                <span class="hidden-mobile text-muted text-xs" aria-hidden="true">▾</span>
            </button>

            <!-- Menú dropdown -->
            <div class="dropdown__menu" id="user-dropdown-menu" role="menu">
                <!-- Info del usuario -->
                <div class="dropdown__header">
                    <?= \Core\View::e($userEmail ?? '') ?>
                </div>
                <div class="dropdown__divider"></div>

                <!-- Opciones -->
                <?php if ((int)($_rol_id ?? \Core\Session::getUserField('rol_id', 0)) === 1): ?>
                <a
                    href="<?= \Core\View::url('paciente/perfil') ?>"
                    class="dropdown__item"
                    role="menuitem"
                >
                    <span aria-hidden="true"><?= \Core\View::component('icon', ['name' => 'user', 'size' => 16]) ?></span>
                    Mi Perfil
                </a>
                <?php endif; ?>

                <?php if ((int)($_rol_id ?? \Core\Session::getUserField('rol_id', 0)) === 2): ?>
                <a
                    href="<?= \Core\View::url('profesional/perfil') ?>"
                    class="dropdown__item"
                    role="menuitem"
                >
                    <span aria-hidden="true"><?= \Core\View::component('icon', ['name' => 'user', 'size' => 16]) ?></span>
                    Mi Perfil
                </a>
                <?php endif; ?>

                <!-- Preferencias de notificación (N-2, todos los roles) -->
                <a
                    href="<?= \Core\View::url('notificaciones/preferencias') ?>"
                    class="dropdown__item"
                    role="menuitem"
                >
                    <span aria-hidden="true"><?= \Core\View::component('icon', ['name' => 'bell', 'size' => 16]) ?></span>
                    Notificaciones
                </a>

                <!-- Seguridad de la cuenta (I-2, todos los roles) -->
                <a
                    href="<?= \Core\View::url('cuenta/sesiones') ?>"
                    class="dropdown__item"
                    role="menuitem"
                >
                    <span aria-hidden="true"><?= \Core\View::component('icon', ['name' => 'shield', 'size' => 16]) ?></span>
                    Seguridad y sesiones
                </a>

                <div class="dropdown__divider"></div>

                <!-- Cerrar sesión -->
                <form method="POST" action="<?= \Core\View::url('auth/logout') ?>" style="display:inline;width:100%;">
                    <?= \Core\Csrf::tokenField() ?>
                    <button
                        type="submit"
                        class="dropdown__item dropdown__item--danger"
                        role="menuitem"
                        id="logout-btn"
                        style="background:none;border:none;font:inherit;color:inherit;cursor:pointer;width:100%;text-align:left;"
                    >
                        <span aria-hidden="true"><?= \Core\View::component('icon', ['name' => 'logout', 'size' => 16]) ?></span>
                        Cerrar Sesión
                    </button>
                </form>
            </div>
        </div>

    </div>

</nav>

<script>
    // Toggle del dropdown de notificaciones (independiente de app.js)
    (function () {
        var btn = document.getElementById('notifications-btn');
        var menu = document.getElementById('notif-dropdown-menu');
        if (!btn || !menu) return;

        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            var abierto = menu.classList.toggle('dropdown__menu--visible');
            btn.setAttribute('aria-expanded', abierto ? 'true' : 'false');
        });

        document.addEventListener('click', function (e) {
            if (!menu.contains(e.target) && e.target !== btn) {
                menu.classList.remove('dropdown__menu--visible');
                btn.setAttribute('aria-expanded', 'false');
            }
        });
    })();
</script>
