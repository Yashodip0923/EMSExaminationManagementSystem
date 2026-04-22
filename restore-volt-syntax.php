<?php
$dirs = ['resources/views/livewire'];
$count = 0;

$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('resources/views/livewire'));
foreach ($iterator as $file) {
    if ($file->isDir() || $file->getExtension() !== 'php') continue;
    
    $content = file_get_contents($file->getPathname());
    
    // Reverse the regex pattern to restore the original Volt structure
    // We want to replace "new #[Layout(...)] class extends Component" 
    // to "#[Layout(...)]\nnew class extends Component"
    
    $patched = preg_replace("/new\s+#\[Layout\('([^']+)'\)\]\s+class/", "#[Layout('$1')]\nnew class", $content);
    
    if ($patched !== $content) {
        file_put_contents($file->getPathname(), $patched);
        echo "Restored Volt syntax in: " . $file->getFilename() . "\n";
        $count++;
    }
}

echo "Total restored: $count\n";
