<?php if ($data['tiles'] === []): ?>
    <p class="home-empty">Aucun disque virtuel.</p>
<?php else: ?>
    <div class="folder-grid">
        <?php foreach ($data['tiles'] as $tile): ?>
            <?php require TEMPLATE_PATH . '/folder_tile.php'; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
