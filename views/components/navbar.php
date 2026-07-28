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

        <!-- Notificaciones -->
        <button
            class="header__action-btn"
            id="notifications-btn"
            type="button"
            aria-label="Notificaciones"
            title="Notificaciones"
        >
            <span aria-hidden="true">🔔</span>
            <!-- Badge: se mostrará dinámicamente vía JS cuando haya notificaciones -->
            <!-- <span class="header__action-badge">3</span> -->
        </button>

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
                    <span aria-hidden="true">👤</span>
                    Mi Perfil
                </a>
                <?php endif; ?>

                <a
                    href="<?= \Core\View::url('soporte') ?>"
                    class="dropdown__item"
                    role="menuitem"
                >
                    <span aria-hidden="true">🎧</span>
                    Soporte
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
                        <span aria-hidden="true">🚪</span>
                        Cerrar Sesión
                    </button>
                </form>
            </div>
        </div>

    </div>

</nav>
