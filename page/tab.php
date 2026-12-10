<?php require TEMPLATE_PATH . '/head.php'; ?>
<?php require TEMPLATE_PATH . '/header.php'; ?>

<div class="layout">
    <?php require TEMPLATE_PATH . '/menu.php'; ?>

    <main class="content">
        <?php if ($blocks === []): ?>
            <p class="home-empty">Cet onglet ne contient aucun bloc.</p>
        <?php else: ?>
            <div class="tab-blocks">
                <?php foreach ($blocks as $block): ?>
                    <section class="tab-block tab-block-<?= e($block['type']) ?>" style="--span: <?= (int) $block['span'] ?>">
                        <?php if ($block['title'] !== ''): ?>
                            <h2 class="home-section-title"><?= e($block['title']) ?></h2>
                        <?php endif; ?>

                        <?php $data = $block['data']; require PAGE_PATH . '/blocks/' . $block['type'] . '.php'; ?>
                    </section>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

</body>
</html>
