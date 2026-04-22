<?php
$dirs = ['resources/views/livewire'];
$count = 0;

$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('resources/views/livewire'));
foreach ($iterator as $file) {
    if ($file->isDir() || $file->getExtension() !== 'php') continue;
    
    $content = file_get_contents($file->getPathname());
    
    // Replace broken syntax with correct PHP 8 inline attribute syntax
    $patched = preg_replace("/#\[Layout\('([^']+)'\)\]\s+new class/s", "new #[Layout('$1')] class", $content);
    
    if ($patched !== $content) {
        file_put_contents($file->getPathname(), $patched);
        echo "Fixed Volt syntax in: " . $file->getFilename() . "\n";
        $count++;
    }
}

echo "Total fixed: $count\n";
