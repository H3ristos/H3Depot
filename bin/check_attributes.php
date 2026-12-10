<?php

/**
 * Diagnostic des attributs Windows (masqué / système) d'un dossier.
 *
 * Usage :  php bin/check_attributes.php "C:/"
 *
 * Affiche la commande utilisée, la sortie brute de cmd.exe et les éléments détectés comme
 * masqués ou système. À lancer avec le même PHP que le site.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../bootstrap.php';
depot_bootstrap('cli');

$directory = $argv[1] ?? '';
if ($directory === '' || !is_dir($directory)) {
    fwrite(STDERR, "Usage : php bin/check_attributes.php \"C:/\"\n");
    exit(1);
}

$directory = data_resolve_path($directory) ?? $directory;
echo 'Système          : ' . PHP_OS_FAMILY . "\n";
echo 'Dossier          : ' . $directory . "\n";
echo 'proc_open        : ' . (function_exists('proc_open') ? 'disponible' : 'DÉSACTIVÉ (php.ini : disable_functions)') . "\n";
echo 'COMSPEC          : ' . (getenv('COMSPEC') ?: '(absent, cmd.exe utilisé)') . "\n\n";

foreach (['h' => 'Hidden (dir /a:h)', 's' => 'System (dir /a:s)'] as $flag => $label) {
    $names = data_windows_attribute_names($directory, $flag);
    echo $label . ' : ' . ($names === null ? 'ÉCHEC du lancement de cmd.exe' : count($names) . ' élément(s)') . "\n";
    foreach ($names ?? [] as $name) {
        echo '   - ' . $name . "\n";
    }
}

$names = array_values(array_diff(scandir($directory) ?: [], ['.', '..']));
echo "\nRésultat final (ce qui sera masqué par défaut) :\n";
foreach (data_get_entry_attributes($directory, $names) as $name => $attr) {
    if ($attr['hidden'] || $attr['system']) {
        echo '   - ' . $name . '  [' . ($attr['hidden'] ? 'Hidden ' : '') . ($attr['system'] ? 'System' : '') . "]\n";
    }
}
