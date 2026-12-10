<?php require TEMPLATE_PATH . '/head.php'; ?>
<?php require TEMPLATE_PATH . '/header.php'; ?>

<div class="layout">
    <?php require TEMPLATE_PATH . '/menu.php'; ?>

    <main class="content">
        <?php require TEMPLATE_PATH . '/tools.php'; ?>

        <div id="search-results">
            <?php require TEMPLATE_PATH . '/search_results.php'; ?>
        </div>

        <?php
        // Scripts de la liste, chargés une seule fois : le résultat est ensuite remplacé pendant la frappe
                require TEMPLATE_PATH . '/context_menu.php';
        ?>
    </main>
</div>

</body>
</html>
