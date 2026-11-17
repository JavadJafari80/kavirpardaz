<?php

$css = file_get_contents(__DIR__.'/../public/css/all.min.css');
preg_match_all('/\.fa-([a-z0-9-]+):before/', $css, $matches);
$names = array_unique($matches[1]);
sort($names);

$icons = [];
foreach ($names as $name) {
    if (preg_match('/^(sr-only|solid|regular|brands|\d)/', $name)) {
        continue;
    }
    $icons[] = 'fas fa-'.$name;
}

$export = "<?php\n\nreturn ".var_export(array_values($icons), true).";\n";
file_put_contents(__DIR__.'/../config/fontawesome-solid-icons.php', $export);

echo 'Exported '.count($icons)." icons\n";
