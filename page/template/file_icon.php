<?php if ($icon['type'] === 'image'): ?>
    <img class="file-icon" src="<?= e($icon['url']) ?>" alt="" loading="lazy">
<?php else: ?>
    <i class="file-icon file-icon-fallback <?= e($icon['value']) ?>"></i>
<?php endif; ?>
