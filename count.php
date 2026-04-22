<?php
$c = file_get_contents('resources/views/livewire/layout/navigation.blade.php');
preg_match_all('/<div [^>]*>/i', $c, $m1);
preg_match_all('/<div>/i', $c, $m2);
preg_match_all('/<\/div>/i', $c, $m3);
echo '<div ...>: ' . count($m1[0]) . "\n";
echo '<div>: ' . count($m2[0]) . "\n";
echo 'Total open: ' . (count($m1[0]) + count($m2[0])) . "\n";
echo 'Total close: ' . count($m3[0]) . "\n";
