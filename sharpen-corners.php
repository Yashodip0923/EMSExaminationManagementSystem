<?php
$dir = 'resources/views';
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));

$removals = [
    'sm:rounded-lg ',
    'sm:rounded-lg',
    'rounded-3xl ',
    'rounded-3xl',
    'rounded-2xl ',
    'rounded-2xl',
    'rounded-xl ',
    'rounded-xl',
    'rounded-lg ',
    'rounded-lg',
    'rounded-md ',
    'rounded-md',
    'rounded-sm ',
    'rounded-sm',
    'rounded ',
    'rounded'
];

foreach ($iterator as $file) {
    if ($file->isDir() || $file->getExtension() !== 'php') continue;
    
    $content = file_get_contents($file->getPathname());
    $original = $content;

    // We do NOT want to replace "rounded-full" because that's usually used for avatars or precise circles
    // So we temporally hide rounded-full
    $content = str_replace('rounded-full', '###ROUNDED_FULL_TEMP###', $content);

    foreach ($removals as $r) {
        $content = str_replace($r, '', $content);
    }

    $content = str_replace('###ROUNDED_FULL_TEMP###', 'rounded-full', $content);

    if ($content !== $original) {
        file_put_contents($file->getPathname(), $content);
        echo "Sharpened: " . $file->getPathname() . "\n";
    }
}
echo "Done sharpening components.\n";
