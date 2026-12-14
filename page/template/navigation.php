<?php
// Barre de navigation principale
echo '<nav class="nav" aria-label="Navigation principale">';
foreach (MENU as $key => $item) {
    $class = ($key === $page) ? 'nav-item active' : 'nav-item';
    echo '<a class="' . $class . '" data-nav data-page="' . $key . '" href="' . page_url($key) . '">';
    echo icon($item[1]) . '<span>' . e($item[0]) . '</span></a>';
}
echo '</nav>';
