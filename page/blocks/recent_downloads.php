<?php if ($data['downloads'] === []): ?>
    <p class="home-empty">Aucun téléchargement récent</p>
<?php else: ?>
    <table class="downloads-table">
        <thead>
            <tr>
                <th class="downloads-col-icon" scope="col">Icône</th>
                <th scope="col">Nom</th>
                <th class="downloads-col-date" scope="col">Date</th>
                <th class="downloads-col-size" scope="col">Taille</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data['downloads'] as $download): ?>
                <tr>
                    <td class="downloads-col-icon">
                        <?php $icon = $download['icon']; require TEMPLATE_PATH . '/file_icon.php'; ?>
                    </td>
                    <td class="downloads-name"><?= e($download['name']) ?></td>
                    <td class="downloads-col-date"><?= e($download['date_label']) ?></td>
                    <td class="downloads-col-size"><?= e($download['size_label']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
