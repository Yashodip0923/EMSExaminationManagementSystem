<?php
$dirs = [
    'resources/views/livewire/student',
    'resources/views/livewire/admin'
];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) continue;
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));

    foreach ($iterator as $file) {
        if ($file->isDir() || $file->getExtension() !== 'php') continue;

        $content = file_get_contents($file->getPathname());
        $original = $content;

        if (strpos($content, 'new class extends Component') !== false && strpos($content, '#[Layout(\'layouts.app\')]') === false) {
            
            if (strpos($content, 'use Livewire\Attributes\Layout;') === false) {
                $content = preg_replace('/use Livewire\\\\Volt\\\\Component;/', "use Livewire\\Volt\\Component;\nuse Livewire\\Attributes\\Layout;", $content);
            }

            $content = preg_replace('/new class extends Component/', "#[Layout('layouts.app')]\nnew class extends Component", $content);
            file_put_contents($file->getPathname(), $content);
            echo 'Added Layout to ' . $file->getFilename() . PHP_EOL;
        }
    }
}
echo "Done.\n";
