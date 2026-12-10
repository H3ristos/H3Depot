<dl class="block-card block-stats">
    <?php foreach ($data['rows'] as $row): ?>
        <div class="block-stats-row">
            <dt><?= e($row['label']) ?></dt>
            <dd><?= e($row['value']) ?></dd>
        </div>
    <?php endforeach; ?>
</dl>
