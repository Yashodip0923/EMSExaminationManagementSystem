<?php

$dir = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('c:/xampp/htdocs/ExamManagementSystem/resources/views/livewire/student'));

foreach ($dir as $file) {
    if ($file->isDir()) continue;
    if ($file->getExtension() !== 'php') continue;

    $content = file_get_contents($file->getPathname());
    
    // Check if it has an app-layout tag and is NOT already wrapped in a main div
    if (strpos($content, '<x-app-layout>') !== false && strpos($content, '<div><x-app-layout>') === false) {
        $content = str_replace('<x-app-layout>', "<div>\n<x-app-layout>", $content);
        $content = str_replace('</x-app-layout>', "</x-app-layout>\n</div>", $content);
        file_put_contents($file->getPathname(), $content);
        echo "Fixed " . $file->getFilename() . "\n";
    }
}
echo "Done.";
