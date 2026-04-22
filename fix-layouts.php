<?php

$dir = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('c:/xampp/htdocs/ExamManagementSystem/resources/views/livewire/student'));

foreach ($dir as $file) {
    if ($file->isDir()) continue;
    if ($file->getExtension() !== 'php') continue;

    $content = file_get_contents($file->getPathname());
    
    // Remove the `<x-app-layout>` tags completely!
    $content = str_replace("<div>\n<x-app-layout>", "<div>", $content);
    $content = str_replace("</x-app-layout>\n</div>", "</div>", $content);
    $content = str_replace("<x-app-layout>", "<div>", $content);
    $content = str_replace("</x-app-layout>", "</div>", $content);
    
    file_put_contents($file->getPathname(), $content);
    echo "Fixed layout issue in " . $file->getFilename() . "\n";
}
echo "Done.";
