<a class="folder-tile<?= $tile['is_available'] ? '' : ' is-unavailable' ?>" href="<?= e($tile['url']) ?>"<?= !empty($tile['external']) ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
    <i class="folder-tile-icon <?= e($tile['icon']) ?>"></i>
    <span class="folder-tile-text">
        <span class="folder-tile-name"><?= e($tile['name']) ?></span>
        <?php if ($tile['size_label'] !== ''): ?>
            <span class="folder-tile-size"><?= e($tile['size_label']) ?></span>
        <?php endif; ?>
    </span>
</a>
