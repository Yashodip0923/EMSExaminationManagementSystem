<?php
$count = 0;
$dirs = ['resources/views/livewire'];
foreach ($dirs as $dir) {
    if (!is_dir($dir)) continue;
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($iterator as $file) {
        if ($file->isDir() || $file->getExtension() !== 'php') continue;
        $content = file_get_contents($file->getPathname());
        
        // Find wrongly placed attribute
        if (strpos($content, "#[Layout('layouts.app')]\nnew class extends Component") !== false) {
            $content = str_replace(
                "#[Layout('layouts.app')]\nnew class extends Component", 
                "new #[Layout('layouts.app')] class extends Component", 
                $content
            );
            file_put_contents($file->getPathname(), $content);
            echo 'Fixed Syntax Error in ' . $file->getFilename() . "\n";
            $count++;
        }
    }
}
echo "Total fixed: $count\n";
