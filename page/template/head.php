<!DOCTYPE html>
<html lang="<?= e(APP_LANG) ?>"<?php foreach ($layout['structure']['attributes'] as $attribute => $attributeValue): ?> <?= e($attribute) ?>="<?= e($attributeValue) ?>"<?php endforeach; ?>>
<head>
    <meta charset="<?= e(APP_CHARSET) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <script src="js/boot.js"></script>
    <title><?= e($title) ?> — <?= e($layout['app']['title']) ?></title>
    <link rel="stylesheet" href="<?= e(FONT_AWESOME_URL) ?>">
    <style id="theme-style"><?= e($layout['theme']['css']) ?></style>
    <link rel="stylesheet" href="<?= e(APP_STYLESHEET) ?>">
    <style id="structure-style"><?= e($layout['structure']['css']) ?></style>
    <script defer src="js/menu.js"></script>
    <script defer src="js/search.js"></script>
    <script defer src="js/settings.js"></script>
    <script defer src="js/tools.js"></script>
    <script defer src="js/thumbnails.js"></script>
    <script defer src="js/context-menu.js"></script>
</head>
<body>
