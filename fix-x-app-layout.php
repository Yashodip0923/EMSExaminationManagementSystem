<?php

$dirs = [
    'resources/views/livewire/student',
    'resources/views/livewire/admin'
];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) continue;
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));

    foreach ($iterator as $file) {
        if ($file->isDir()) continue;
        if ($file->getExtension() !== 'php') continue;

        $content = file_get_contents($file->getPathname());
        $original = $content;

        // Strip <x-app-layout> and replace with <div> to prevent Livewire double-rendering
        $content = str_replace("<x-app-layout>", "<div>", $content);
        $content = str_replace("</x-app-layout>", "</div>", $content);

        // Remove any double <div> strings that might have happened if it was already wrapped
        $content = str_replace("<div>\n<div>", "<div>", $content);
        $content = str_replace("</div>\n</div>", "</div>", $content);
        $content = str_replace("<div><div>", "<div>", $content);
        $content = str_replace("</div></div>", "</div>", $content);

        if ($content !== $original) {
            file_put_contents($file->getPathname(), $content);
            echo "Fixed layout double-wrapping in: " . $file->getFilename() . "\n";
        }
    }
}
echo "Done.\n";
