<?php

// Re-write the standardizer to be much more aggressive in removing custom color/shadow classes

$dir = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('c:/xampp/htdocs/ExamManagementSystem/resources/views'));

foreach ($dir as $file) {
    if ($file->isDir()) continue;
    if ($file->getExtension() !== 'php') continue;

    $original = file_get_contents($file->getPathname());
    $content = $original;

    // Standardize primary buttons to gray-800
    $content = preg_replace('/class="[^"]*?bg-indigo-600[^"]*?text-white[^"]*?"/', 'class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150"', $content);
    $content = preg_replace('/class="[^"]*?bg-blue-600[^"]*?text-white[^"]*?"/', 'class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150"', $content);
    
    // Remove complex shadows and rounded corners
    $content = str_replace('shadow-xl', 'shadow-sm', $content);
    $content = str_replace('shadow-lg', 'shadow-sm', $content);
    $content = str_replace('shadow-2xl', 'shadow-sm', $content);
    $content = str_replace('rounded-2xl', 'rounded-lg', $content);
    $content = str_replace('rounded-xl', 'rounded-md', $content);
    $content = str_replace('rounded-3xl', 'rounded-lg', $content);
    $content = str_replace('font-black', 'font-bold', $content);

    // Standardize input fields
    $content = preg_replace('/class="block w-full.*?border border-gray-200.*?bg-gray-50.*?"/', 'class="w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"', $content);
    $content = preg_replace('/class="w-full border-gray-300.*?bg-gray-50.*?"/', 'class="w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"', $content);
    $content = preg_replace('/class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm w-full.*?"/', 'class="w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"', $content);

    // Badges/Status
    $content = preg_replace('/class="[^"]*?bg-yellow-100 text-yellow-800[^"]*?"/', 'class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800"', $content);
    $content = preg_replace('/class="[^"]*?bg-green-100 text-green-800[^"]*?"/', 'class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800"', $content);
    $content = preg_replace('/class="[^"]*?bg-red-100 text-red-800[^"]*?"/', 'class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800"', $content);

    // Wrapper
    $content = str_replace('bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-100 p-6', 'bg-white overflow-hidden shadow-sm sm:rounded-lg', $content);
    $content = str_replace('overflow-x-auto bg-white rounded-lg shadow overflow-y-auto relative border rounded-lg', 'overflow-x-auto bg-white rounded-lg shadow overflow-y-auto relative', $content);

    if ($content !== $original) {
        file_put_contents($file->getPathname(), $content);
    }
}
echo "Aggressive standardization complete.\n";
