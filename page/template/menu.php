<?php
$storage    = $layout['storage'];
?>
<div class="sidebar-backdrop" data-menu-close hidden></div>
<nav class="sidebar" id="sidebar" aria-label="Menu principal">
    <div class="sidebar-head">
        <span class="sidebar-head-brand">
            <?php if ($layout['app']['logo']['type'] === 'image'): ?>
                <span class="header-logo"><img class="header-logo-image" src="<?= e($layout['app']['logo']['value']) ?>" alt=""></span>
            <?php else: ?>
                <span class="header-logo"><i class="<?= e($layout['app']['logo']['value']) ?>"></i></span>
            <?php endif; ?>
            <span class="header-title"><?= e($layout['app']['title']) ?></span>
        </span>
        <button type="button" class="sidebar-close" aria-label="Fermer le menu" data-menu-close>
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <div class="sidebar-content">

        <?php foreach ($layout['menu']['top'] as $section): ?>
        <div class="sidebar-section">
            <?php if ($section['title'] !== ''): ?>
                <div class="sidebar-section-title"><?= e($section['title']) ?></div>
            <?php endif; ?>
            <?php foreach ($section['items'] as $item): ?>
                <a class="sidebar-item<?= $item['active'] ? ' is-active' : '' ?>" href="<?= e($item['url']) ?>" title="<?= e($item['label']) ?>">
                    <i class="sidebar-item-icon <?= e($item['icon']) ?>"></i>
                    <span class="sidebar-item-label"><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>

        <div class="sidebar-section">
            <div class="sidebar-section-title">Disques virtuels</div>
            <?php foreach ($layout['menu']['disks'] as $item): ?>
                <a class="sidebar-item<?= $item['active'] ? ' is-active' : '' ?><?= $item['state'] !== 'ok' ? ' is-unavailable' : '' ?>"
                   href="<?= e($item['url']) ?>"
                   title="<?= e($item['status_label'] !== '' ? $item['label'] . ' : ' . $item['status_label'] : $item['label']) ?>">
                    <i class="sidebar-item-icon <?= e($item['icon']) ?>"></i>
                    <span class="sidebar-item-label"><?= e($item['label']) ?></span>
                    <?php if ($item['state'] !== 'ok'): ?>
                        <i class="sidebar-item-warning fa-solid fa-triangle-exclamation"></i>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php foreach ($layout['menu']['bottom'] as $section): ?>
        <div class="sidebar-section">
            <?php if ($section['title'] !== ''): ?>
                <div class="sidebar-section-title"><?= e($section['title']) ?></div>
            <?php endif; ?>
            <?php foreach ($section['items'] as $item): ?>
                <a class="sidebar-item<?= $item['active'] ? ' is-active' : '' ?>" href="<?= e($item['url']) ?>" title="<?= e($item['label']) ?>">
                    <i class="sidebar-item-icon <?= e($item['icon']) ?>"></i>
                    <span class="sidebar-item-label"><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>

    </div>

    <div class="sidebar-storage">
        <div class="sidebar-storage-header">
            <span class="sidebar-storage-title">Stockage</span>
            <span class="sidebar-storage-percent"><?= e($storage['percent_label']) ?></span>
        </div>

        <progress class="sidebar-storage-bar is-<?= e($storage['level']) ?>" max="100" value="<?= e($storage['percent']) ?>"></progress>

        <dl class="sidebar-storage-details">
            <div class="sidebar-storage-row">
                <dt>Utilisé</dt>
                <dd><?= e($storage['used_label']) ?></dd>
            </div>
            <div class="sidebar-storage-row">
                <dt>Disponible</dt>
                <dd><?= e($storage['available_label']) ?></dd>
            </div>
            <div class="sidebar-storage-row">
                <dt>Capacité</dt>
                <dd><?= e($storage['capacity_label']) ?></dd>
            </div>
        </dl>

        <?php if ($storage['notice'] !== ''): ?>
            <div class="sidebar-storage-notice">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span><?= e($storage['notice']) ?></span>
            </div>
        <?php endif; ?>
    </div>
</nav>
