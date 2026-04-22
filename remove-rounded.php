<?php
$dirs = [
    'resources/views/components',
    'resources/views/layouts',
    'resources/views/livewire/pages/auth'
];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) continue;
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($iterator as $file) {
        if ($file->isDir() || $file->getExtension() !== 'php') continue;
        
        $content = file_get_contents($file->getPathname());
        $newContent = str_replace(
            ['rounded-md', 'rounded-lg', 'sm:rounded-lg', 'rounded '], 
            ['', '', '', ''], 
            $content
        );
        
        if ($newContent !== $content) {
            file_put_contents($file->getPathname(), $newContent);
            echo "Removed rounding from: " . $file->getFilename() . "\n";
        }
    }
}
echo "Done.\n";
