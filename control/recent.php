<?php

function control_recent(): void
{
    $title  = 'Récents';
    $layout = control_build_layout('recent');

    require PAGE_PATH . '/recent.php';
}
