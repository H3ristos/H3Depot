<?php $storage = $data['storage']; ?>
<div class="block-card">
    <div class="block-storage-header">
        <span><?= e($storage['used_label']) ?> utilisés sur <?= e($storage['capacity_label']) ?></span>
        <strong><?= e($storage['percent_label']) ?></strong>
    </div>

    <progress class="block-storage-bar is-<?= e($storage['level']) ?>" max="100" value="<?= e($storage['percent']) ?>"></progress>

    <p class="block-storage-note">Disponible : <?= e($storage['available_label']) ?></p>

    <?php if ($storage['notice'] !== ''): ?>
        <p class="block-storage-notice"><i class="fa-solid fa-triangle-exclamation"></i> <?= e($storage['notice']) ?></p>
    <?php endif; ?>
</div>
