<?php

function minify_css($input) {
    // Remove comments
    $input = preg_replace('!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $input);
    // Remove space after colons
    $input = str_replace(': ', ':', $input);
    // Remove whitespace
    $input = str_replace(array("\r\n", "\r", "\n", "\t", '  ', '    ', '    '), '', $input);
    return $input;
}

function minify_js($input) {
    // Simple JS minification (stripping comments and whitespace)
    // Note: This is not a full parser, be careful with regex
    $input = preg_replace('/(?:(?:\/\*(?:[^*]|(?:\*+[^*\/]))*\*+\/)|(?:(?<!\:|\\\|\')\/\/.*))/', '', $input);
    $input = str_replace(array("\r\n", "\r", "\n", "\t"), ' ', $input);
    $input = preg_replace('/\s+/', ' ', $input);
    return $input;
}

$assetsDir = __DIR__ . '/../../public/assets';
$distDir = __DIR__ . '/../../public/assets/dist';

if (!file_exists($distDir)) {
    mkdir($distDir, 0777, true);
    mkdir($distDir . '/css', 0777, true);
    mkdir($distDir . '/js', 0777, true);
}

// Minify CSS
$cssFiles = glob($assetsDir . '/css/*.css');
foreach ($cssFiles as $file) {
    $content = file_get_contents($file);
    $minified = minify_css($content);
    $filename = basename($file);
    file_put_contents($distDir . '/css/' . $filename, $minified);
    echo "Minified CSS: $filename\n";
}

// Minify JS
$jsFiles = glob($assetsDir . '/js/*.js');
foreach ($jsFiles as $file) {
    $content = file_get_contents($file);
    $minified = minify_js($content);
    $filename = basename($file);
    file_put_contents($distDir . '/js/' . $filename, $minified);
    echo "Minified JS: $filename\n";
}

echo "Minification complete.\n";
