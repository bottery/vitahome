<?php
/**
 * VitaHome — Componente: Icono SVG
 * ============================================================
 * Set de iconos de línea (estilo Lucide/Feather, 24x24, stroke
 * currentColor). Regla estricta de visualización: NINGÚN emoji
 * en el cromo de la interfaz (botones, badges, títulos, estados
 * vacíos) — solo estos SVG, que heredan el color semántico del
 * contexto (currentColor) y se ven idénticos en todos los SO.
 *
 * Variables recibidas (via View::component):
 *   $name  → clave del icono
 *   $size  → tamaño en px (default 20)
 *   $class → clases CSS extra (p. ej. 'icon--success', 'icon--danger')
 *
 * Uso:
 *   <?= \Core\View::component('icon', ['name' => 'check-circle', 'size' => 18, 'class' => 'icon--success']) ?>
 */

$name  = $name ?? '';
$size  = (int)($size ?? 20);
$class = trim('icon ' . ($class ?? ''));

$paths = [
    // ── Navegación ──────────────────────────────
    'home'      => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h5v-6h4v6h5V9.5"/>',
    'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
    'plus'      => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
    'clipboard' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4a3 3 0 0 1 6 0"/><path d="M9 10h6M9 14h6M9 18h4"/>',
    'star'      => '<path d="m12 3 2.7 5.6 6.1.8-4.5 4.3 1.1 6-5.4-2.9-5.4 2.9 1.1-6L3.2 9.4l6.1-.8Z"/>',
    'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6.5 8-6.5s8 2.5 8 6.5"/>',
    'calendar'  => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/>',
    'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
    'inbox'     => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5h13L22 12v6a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-6Z"/>',
    'bell'      => '<path d="M18 9a6 6 0 1 0-12 0c0 6-2.5 7-2.5 7h17S18 15 18 9"/><path d="M10.3 20a2 2 0 0 0 3.4 0"/>',
    'users'     => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.5 3-5.5 6.5-5.5s6.5 2 6.5 5.5"/><path d="M16.5 4.9a3.5 3.5 0 0 1 0 6.2M18.5 14.9c2 .8 3 2.4 3 5.1"/>',
    'money'     => '<rect x="2" y="6" width="20" height="13" rx="2"/><circle cx="12" cy="12.5" r="3"/><path d="M6 10v.01M18 15v.01"/>',
    'logout'    => '<path d="M15 4h4a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-4"/><path d="M10 17l5-5-5-5M15 12H3"/>',
    'video'     => '<rect x="2" y="6" width="14" height="12" rx="2"/><path d="m16 10.5 6-3.5v10l-6-3.5"/>',
    'flask'     => '<path d="M10 3h4M11 3v6.5L5.5 19a1.8 1.8 0 0 0 1.6 2.7h9.8a1.8 1.8 0 0 0 1.6-2.7L13 9.5V3"/><path d="M7.5 15h9"/>',
    'pill'      => '<rect x="3.2" y="8.8" width="17.6" height="6.4" rx="3.2" transform="rotate(-45 12 12)"/><path d="m8.5 8.5 7 7"/>',

    // ── Estados y feedback ──────────────────────
    'check'          => '<path d="m4.5 12.5 5 5L19.5 7"/>',
    'check-circle'   => '<circle cx="12" cy="12" r="9"/><path d="m8 12.3 2.8 2.8L16.3 9.5"/>',
    'x'              => '<path d="M6 6l12 12M18 6 6 18"/>',
    'x-circle'       => '<circle cx="12" cy="12" r="9"/><path d="m9 9 6 6M15 9l-6 6"/>',
    'alert-triangle' => '<path d="M10.3 4.2 2.6 18a2 2 0 0 0 1.7 3h15.4a2 2 0 0 0 1.7-3L13.7 4.2a2 2 0 0 0-3.4 0Z"/><path d="M12 9v5M12 17.5v.01"/>',
    'alert-circle'   => '<circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5v.01"/>',
    'info'           => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7.5v.01"/>',
    'hourglass'      => '<path d="M7 3h10M7 21h10"/><path d="M8 3v3.5c0 2 1.6 3.2 4 5.5 2.4-2.3 4-3.5 4-5.5V3M8 21v-3.5c0-2 1.6-3.2 4-5.5 2.4 2.3 4 3.5 4 5.5V21"/>',
    'ban'            => '<circle cx="12" cy="12" r="9"/><path d="M5.7 5.7l12.6 12.6"/>',

    // ── Finanzas ────────────────────────────────
    'receipt'     => '<path d="M5 3h14v18l-2.3-1.5L14.4 21l-2.4-1.5L9.6 21l-2.3-1.5L5 21Z"/><path d="M9 8h6M9 12h6M13 16h2"/>',
    'refund'      => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 6 6v1a4 4 0 0 1-4 4h-5"/>',
    'undo'        => '<path d="M8 13 3 8l5-5"/><path d="M3 8h11a7 7 0 0 1 7 7v1"/>',
    'send-money'  => '<circle cx="9" cy="9.5" r="5.5"/><path d="M9 7v5M7.2 8h2.7a1.4 1.4 0 0 1 0 2.8H7.5"/><path d="m15 15 6 6M21 15.8V21h-5.2"/>',
    'wallet'      => '<path d="M20 7H5a2 2 0 0 1-2-2 2 2 0 0 1 2-2h13v4"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1V8a1 1 0 0 0-1-1"/><path d="M16.5 13.5h.01"/>',

    // ── Documentos y archivos ───────────────────
    'file-text'  => '<path d="M14 3H6a1.5 1.5 0 0 0-1.5 1.5v15A1.5 1.5 0 0 0 6 21h12a1.5 1.5 0 0 0 1.5-1.5V8.5Z"/><path d="M14 3v5.5h5.5"/><path d="M9 13h6M9 17h6"/>',
    'download'   => '<path d="M12 3v11M7.5 10 12 14.5 16.5 10"/><path d="M4 17v2.5A1.5 1.5 0 0 0 5.5 21h13a1.5 1.5 0 0 0 1.5-1.5V17"/>',
    'upload'     => '<path d="M12 14V3M7.5 7 12 2.5 16.5 7"/><path d="M4 17v2.5A1.5 1.5 0 0 0 5.5 21h13a1.5 1.5 0 0 0 1.5-1.5V17"/>',
    'paperclip'  => '<path d="m20 11.5-7.8 7.8a5 5 0 0 1-7-7L13 4.5a3.3 3.3 0 0 1 4.7 4.7L10 16.9a1.7 1.7 0 0 1-2.4-2.4l7.1-7"/>',
    'eye'        => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/>',
    'search'     => '<circle cx="11" cy="11" r="7"/><path d="m20.5 20.5-4.5-4.5"/>',

    // ── Clínico y operación ─────────────────────
    'heart-pulse' => '<path d="M12 20.5C6.5 16.5 3 13 3 9.2A4.8 4.8 0 0 1 7.8 4.5c1.7 0 3.3.9 4.2 2.3a5 5 0 0 1 4.2-2.3A4.8 4.8 0 0 1 21 9.2c0 3.8-3.5 7.3-9 11.3Z"/><path d="M6 12h3l1.5-3 2.5 5 1.5-2.5H18"/>',
    'stethoscope' => '<path d="M5 3v6a5 5 0 0 0 10 0V3"/><path d="M5 3H3.5M15 3h1.5"/><path d="M10 14v2.5a4.5 4.5 0 0 0 9 0V13"/><circle cx="19" cy="10.5" r="2.2"/>',
    'truck'       => '<path d="M2 6h12v11H2z"/><path d="M14 10h4l3 3v4h-7"/><circle cx="6.5" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
    'globe'       => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a14 14 0 0 1 0 18a14 14 0 0 1 0-18z"/>',
    'map-pin'     => '<path d="M12 21.5S5 15 5 10a7 7 0 0 1 14 0c0 5-7 11.5-7 11.5Z"/><circle cx="12" cy="10" r="2.8"/>',
    'phone'       => '<path d="M6.5 3.5h3l1.5 4-2.2 1.6a11.5 11.5 0 0 0 5.6 5.6l1.6-2.2 4 1.5v3a2 2 0 0 1-2.2 2A16.5 16.5 0 0 1 4.5 5.7a2 2 0 0 1 2-2.2Z"/>',
    'mail'        => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 7 8.5 6 8.5-6"/>',
    'shield'      => '<path d="M12 3 5 5.8v5.4c0 4.4 3 8 7 9.8 4-1.8 7-5.4 7-9.8V5.8Z"/><path d="m9 11.8 2.2 2.2L15.5 9.5"/>',
    'flag'        => '<path d="M5 21V4"/><path d="M5 4c4-2.3 6.5 2 10.5 0v9c-4 2.3-6.5-2-10.5 0"/>',
    'repeat'      => '<path d="m17 2 4 4-4 4"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><path d="m7 22-4-4 4-4"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/>',
    'chevron-right' => '<path d="m9 5 7 7-7 7"/>',
    'arrow-left'    => '<path d="M20 12H4M11 5l-7 7 7 7"/>',
    'arrow-right'   => '<path d="M4 12h16M13 5l7 7-7 7"/>',

    // ── Varios ──────────────────────────────────
    'lock'      => '<rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3M12 14.5v2.5"/>',
    'eye-off'   => '<path d="M4 4l16 16"/><path d="M10.6 5.8A9.8 9.8 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a17.6 17.6 0 0 1-2.4 3.2M6.6 6.6C4 8.4 2.5 12 2.5 12S6 18.5 12 18.5c1.5 0 2.9-.4 4.1-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
    'lightbulb' => '<path d="M9 18h6M10 21h4"/><path d="M12 3a6 6 0 0 1 4 10.5c-.8.7-1 1.5-1 2.5h-6c0-1-.2-1.8-1-2.5A6 6 0 0 1 12 3Z"/>',
    'sun'       => '<circle cx="12" cy="12" r="4"/><path d="M12 2.5v2.5M12 19v2.5M2.5 12H5M19 12h2.5M4.9 4.9l1.8 1.8M17.3 17.3l1.8 1.8M19.1 4.9l-1.8 1.8M6.7 17.3l-1.8 1.8"/>',
    'sparkles'  => '<path d="M12 4l1.7 4.5L18 10l-4.3 1.5L12 16l-1.7-4.5L6 10l4.3-1.5Z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8Z"/><path d="M5 3l.6 1.6L7.2 5l-1.6.6L5 7.2 4.4 5.6 2.8 5l1.6-.4Z"/>',
    'key'       => '<circle cx="7.5" cy="15.5" r="4.5"/><path d="m10.8 12.2 8.7-8.7M15 6l3 3M18 3l3 3"/>',
    'image'     => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.8"/><path d="m3.5 18 5-5 3.5 3.5L16 12.5l4.5 4.5"/>',
    'play'      => '<path d="M7 4.5v15l12-7.5Z"/>',
    'monitor'   => '<rect x="3" y="4.5" width="18" height="12.5" rx="2"/><path d="M9 21h6M12 17v4"/>',
    'chart'     => '<path d="M4 4v16h16"/><path d="M8 16v-5M12 16V8M16 16v-8"/>',
];

if (!isset($paths[$name])) {
    return;
}
?><svg class="<?= htmlspecialchars($class) ?>" width="<?= $size ?>" height="<?= $size ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $paths[$name] ?></svg>
