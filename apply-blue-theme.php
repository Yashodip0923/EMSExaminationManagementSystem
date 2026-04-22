<?php
$dirs = [
    'resources/views',
    'tailwind.config.js'
];

$fontMap = [
    'inter' => 'nunito',
    'figtree' => 'nunito',
    'Inter' => 'Nunito',
    'Figtree' => 'Nunito',
];

function processDirectory($dir) {
    global $fontMap;
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($iterator as $file) {
        if ($file->isDir()) continue;
        $ext = $file->getExtension();
        if ($ext !== 'php' && $ext !== 'css') continue;
        
        $content = file_get_contents($file->getPathname());
        $original = $content;

        // Replace colors
        $content = str_replace('indigo-', 'blue-', $content);
        $content = str_replace('bg-indigo', 'bg-blue', $content);
        $content = str_replace('text-indigo', 'text-blue', $content);
        $content = str_replace('border-indigo', 'border-blue', $content);
        $content = str_replace('ring-indigo', 'ring-blue', $content);
        $content = str_replace('shadow-indigo', 'shadow-blue', $content);

        // Replace fonts in fonts.bunny.net URL
        $content = str_replace('family=inter:', 'family=nunito:', $content);
        $content = str_replace('family=figtree:', 'family=nunito:', $content);
        $content = str_replace('font-family: \'Inter\'', 'font-family: \'Nunito\'', $content);
        $content = str_replace('font-family: \'Figtree\'', 'font-family: \'Nunito\'', $content);

        if ($content !== $original) {
            file_put_contents($file->getPathname(), $content);
            echo "Updated styles in: " . $file->getPathname() . "\n";
        }
    }
}

processDirectory('resources/views');

// Update tailwind.config.js
$tailwindPath = 'tailwind.config.js';
if (file_exists($tailwindPath)) {
    $twContent = file_get_contents($tailwindPath);
    $newTwContent = str_replace('Figtree', 'Nunito', $twContent);
    if ($newTwContent !== $twContent) {
        file_put_contents($tailwindPath, $newTwContent);
        echo "Updated tailwind config\n";
    }
}

echo "Done running theme changes.\n";
