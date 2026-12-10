<?php

/**
 * Résultat de la recherche : titre, messages et liste des éléments.
 *
 * Inclus dans page/search.php (page complète) et renvoyé seul pendant la frappe (?partial=1).
 * Variables attendues : $search, $explorer, $tools. Aucun script ici : les scripts de la liste
 * (menu contextuel, miniatures) sont chargés une fois par page/search.php.
 */
?>
<nav class="breadcrumb" aria-label="Recherche">
    <ol class="breadcrumb-list">
        <li class="breadcrumb-item">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <?php if ($search['query'] === ''): ?>
                Recherche
            <?php else: ?>
                <?= e(number_format($search['total'], 0, ',', ' ')) ?> résultat<?= $search['total'] > 1 ? 's' : '' ?>
                pour « <?= e($search['query']) ?> »
            <?php endif; ?>
        </li>
    </ol>
</nav>

<?php if (!$search['indexed']): ?>
    <p class="explorer-message">
        L'index de tous les fichiers est en cours de création (quelques minutes). En attendant, la recherche
        ne porte que sur les dossiers déjà ouverts.
    </p>
<?php endif; ?>

<?php if ($search['error'] !== null): ?>
    <p class="explorer-message is-error"><?= e($search['error']) ?></p>
<?php elseif ($search['query'] === ''): ?>
    <p class="explorer-message">Tapez dans la barre de recherche : les résultats s'affichent dès la première lettre.</p>
<?php elseif ($explorer['state'] === 'empty'): ?>
    <p class="explorer-message">Aucun dossier ou fichier trouvé.</p>
<?php else: ?>
    <?php $skip_assets = true; require TEMPLATE_PATH . '/files.php'; ?>

    <?php if ($search['total'] > $search['shown'] && $search['shown'] >= $search['limit']): ?>
        <p class="explorer-message">
            Les <?= e(number_format($search['shown'], 0, ',', ' ')) ?> premiers résultats sont affichés :
            précisez la recherche pour affiner.
        </p>
    <?php endif; ?>
<?php endif; ?>

<?php if (!$search['complete']): ?>
    <p class="explorer-message is-error">Recherche interrompue (durée maximale atteinte) : résultats partiels.</p>
<?php endif; ?>

<?php if ($search['built_at'] !== null): ?>
    <p class="explorer-message">Index mis à jour le <?= e(date('d/m/Y à H:i', $search['built_at'])) ?>.</p>
<?php endif; ?>
