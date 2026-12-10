<?php

function control_404(): void
{
    http_response_code(404);

    $title  = 'Page introuvable';
    $layout = control_build_layout('');

    require PAGE_PATH . '/404.php';
}
