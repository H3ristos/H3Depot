<?php

/**
 * Barre d'outils du disque : Affichage, Extensions, Éléments masqués, Trier.
 *
 * Variable attendue : $tools (voir control_build_tools).
 * Chaque choix est envoyé en POST (avec le jeton CSRF) à l'action d'enregistrement,
 * qui mémorise la préférence puis revient sur la page du disque.
 */

$action = e($tools['action_url']);

// Champs communs à tous les formulaires (le chemin permet de rester dans le même dossier)
$hidden = '<input type="hidden" name="csrf_token" value="' . e($tools['csrf_token']) . '">'
    . '<input type="hidden" name="disk" value="' . e($tools['disk_id']) . '">'
    . '<input type="hidden" name="path" value="' . e($tools['path']) . '">'
    . (($tools['search_query'] ?? '') !== '' ? '<input type="hidden" name="q" value="' . e($tools['search_query']) . '">' : '');

// Un choix d'un menu déroulant (bouton d'envoi)
$option = function (string $name, string $value, string $label, bool $selected): string {
    return '<button type="submit" class="tools-option' . ($selected ? ' is-selected' : '') . '"'
        . ' name="' . e($name) . '" value="' . e($value) . '"'
        . ' role="menuitemradio" aria-checked="' . ($selected ? 'true' : 'false') . '">'
        . '<i class="tools-option-check fa-solid fa-check"></i>'
        . '<span>' . e($label) . '</span>'
        . '</button>';
};

echo '<div class="tools" role="toolbar" aria-label="Options d\'affichage">';

// 1. Affichage
echo '<form class="tools-form" method="post" action="' . $action . '">';
echo $hidden;
echo '<details class="tools-menu">';
echo '<summary class="tools-button" title="Affichage">';
echo '<i class="tools-icon fa-solid fa-display"></i>';
echo '<span>Affichage</span>';
echo '<i class="tools-chevron fa-solid fa-chevron-down"></i>';
echo '</summary>';
echo '<div class="tools-popup" role="menu">';
foreach ($tools['view_modes'] as $value => $label) {
    echo $option('view_mode', (string) $value, $label, (string) $value === $tools['view_mode']);
}
echo '</div>';
echo '</details>';
echo '</form>';

// 2. Extensions (la valeur « 0 » est envoyée quand la case est décochée)
echo '<form class="tools-form" method="post" action="' . $action . '">';
echo $hidden;
echo '<input type="hidden" name="show_extensions" value="0">';
echo '<label class="tools-button tools-check' . ($tools['show_extensions'] ? ' is-on' : '') . '" title="Afficher les extensions">';
echo '<input type="checkbox" name="show_extensions" value="1" data-autosubmit'
    . ($tools['show_extensions'] ? ' checked' : '') . '>';
echo '<i class="tools-icon fa-solid fa-file-code"></i>';
echo '<span>Afficher les extensions</span>';
echo '</label>';
echo '<noscript><button type="submit" class="tools-button">Appliquer</button></noscript>';
echo '</form>';

// 3. Éléments masqués (même principe que les extensions)
echo '<form class="tools-form" method="post" action="' . $action . '">';
echo $hidden;
echo '<input type="hidden" name="show_hidden" value="0">';
echo '<label class="tools-button tools-check' . ($tools['show_hidden'] ? ' is-on' : '') . '" title="Éléments masqués">';
echo '<input type="checkbox" name="show_hidden" value="1" data-autosubmit'
    . ($tools['show_hidden'] ? ' checked' : '') . '>';
echo '<i class="tools-icon fa-solid fa-eye-slash"></i>';
echo '<span>Éléments masqués</span>';
echo '</label>';
echo '<noscript><button type="submit" class="tools-button">Appliquer</button></noscript>';
echo '</form>';

// 4. Trier
echo '<form class="tools-form" method="post" action="' . $action . '">';
echo $hidden;
echo '<details class="tools-menu">';
echo '<summary class="tools-button" title="Trier">';
echo '<i class="tools-icon fa-solid fa-up-down"></i>';
echo '<span>Trier</span>';
echo '<i class="tools-chevron fa-solid fa-chevron-down"></i>';
echo '</summary>';
echo '<div class="tools-popup" role="menu">';
foreach ($tools['sort_criteria'] as $value => $label) {
    echo $option('sort_by', (string) $value, $label, (string) $value === $tools['sort_by']);
}
echo '<div class="tools-separator" role="separator"></div>';
foreach ($tools['sort_orders'] as $value => $label) {
    echo $option('sort_order', (string) $value, $label, (string) $value === $tools['sort_order']);
}
echo '</div>';
echo '</details>';
echo '</form>';

echo '</div>';
