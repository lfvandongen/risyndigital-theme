<?php
defined('ABSPATH') || exit;

// Contract: matching files of parent + child, keyed by relative path. A child file at the same path wins.
function risyn_files(string $pattern): array
{
    $files = [];
    foreach ([get_template_directory(), get_stylesheet_directory()] as $root) {
        foreach (glob("$root/$pattern") ?: [] as $file) {
            $files[substr($file, strlen($root) + 1)] = $file;
        }
    }
    ksort($files);
    return $files;
}

foreach (risyn_files('inc/*.php') as $risyn_file) {
    require_once $risyn_file;
}
