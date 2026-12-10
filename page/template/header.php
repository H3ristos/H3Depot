<header class="header">
    <div class="header-brand">
        <button type="button" class="header-burger" aria-label="Ouvrir le menu" aria-controls="sidebar" aria-expanded="false" data-menu-open>
            <i class="fa-solid fa-bars"></i>
        </button>
        <?php if ($layout['app']['logo']['type'] === 'image'): ?>
            <span class="header-logo"><img class="header-logo-image" src="<?= e($layout['app']['logo']['value']) ?>" alt=""></span>
        <?php else: ?>
            <span class="header-logo"><i class="<?= e($layout['app']['logo']['value']) ?>"></i></span>
        <?php endif; ?>
        <span class="header-title"><?= e($layout['app']['title']) ?></span>
    </div>

    <div class="header-search" role="search" data-delay="<?= max(0, (int) SEARCH_TYPING_DELAY) ?>">
        <i class="header-search-icon fa-solid fa-magnifying-glass"></i>
        <input class="header-search-input" type="search" placeholder="Rechercher..." aria-label="Rechercher" autocomplete="off"
               value="<?= e(($_GET['page'] ?? '') === 'search' ? (string) ($_GET['q'] ?? '') : '') ?>">
    </div>

    <div class="header-actions">
        <button type="button" class="header-settings" aria-label="Paramètres" aria-haspopup="dialog" data-settings-open>
            <i class="fa-solid fa-gear"></i>
        </button>
    </div>
</header>


<?php require TEMPLATE_PATH . '/settings.php'; ?>
