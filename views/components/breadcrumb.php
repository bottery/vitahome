<?php
/**
 * VitaHome MVP 1.0 — Componente: Breadcrumb
 * ============================================================
 * Archivo:     views/components/breadcrumb.php
 * Descripción: Migas de pan para navegación jerárquica.
 *              Muestra la ruta del usuario dentro de la app.
 *
 * Variables recibidas (via View::component):
 *   $items → Array de items del breadcrumb
 *            Cada item: ['label' => string, 'url' => string|null]
 *            El último item no lleva URL (es la página actual).
 *
 * Uso desde Controller (pasado como $data):
 *   $data['breadcrumb'] = [
 *       ['label' => 'Dashboard', 'url' => 'paciente/dashboard'],
 *       ['label' => 'Mis Solicitudes', 'url' => 'paciente/solicitudes'],
 *       ['label' => 'Detalle #SOL-001'],
 *   ];
 *
 * Uso directo:
 *   <?= \Core\View::component('breadcrumb', ['items' => $breadcrumb]) ?>
 *
 * @package Views\Components
 * @version 1.0.0
 * @author  Frontend PWA VitaHome
 */

$items = $items ?? [];

// No renderizar si hay menos de 2 items
if (count($items) < 2) {
    return;
}

$totalItems = count($items);
?>

<nav class="breadcrumb mb-4" aria-label="Ruta de navegación">
    <ol class="breadcrumb" itemscope itemtype="https://schema.org/BreadcrumbList">

        <?php foreach ($items as $index => $item): ?>
            <?php
                $isLast = ($index === $totalItems - 1);
                $label  = $item['label'] ?? '';
                $url    = $item['url'] ?? null;
                $position = $index + 1;
            ?>

            <li
                class="breadcrumb__item-wrapper"
                itemprop="itemListElement"
                itemscope
                itemtype="https://schema.org/ListItem"
                style="display: inline;"
            >
                <?php if ($isLast): ?>
                    <!-- Página actual (sin link) -->
                    <span
                        class="breadcrumb__item breadcrumb__item--active"
                        aria-current="page"
                        itemprop="name"
                    >
                        <?= \Core\View::e($label) ?>
                    </span>
                <?php elseif (!empty($url)): ?>
                    <!-- Item con link -->
                    <a
                        class="breadcrumb__item"
                        href="<?= \Core\View::url($url) ?>"
                        itemprop="item"
                    >
                        <span itemprop="name"><?= \Core\View::e($label) ?></span>
                    </a>
                <?php else: ?>
                    <!-- Item sin link (nivel intermedio sin URL) -->
                    <span class="breadcrumb__item" itemprop="name">
                        <?= \Core\View::e($label) ?>
                    </span>
                <?php endif; ?>

                <meta itemprop="position" content="<?= $position ?>">
            </li>

            <?php if (!$isLast): ?>
                <span class="breadcrumb__separator" aria-hidden="true">›</span>
            <?php endif; ?>

        <?php endforeach; ?>

    </ol>
</nav>
