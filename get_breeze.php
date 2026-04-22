<?php
$context = stream_context_create(['http' => ['user_agent' => 'Mozilla/5.0']]);
$content = file_get_contents('https://raw.githubusercontent.com/laravel/breeze/1.x/stubs/livewire-volt/resources/views/livewire/pages/auth/login.blade.php', false, $context);
if ($content === false) {
    echo "Failed to download";
} else {
    file_put_contents('breeze_login_stub.php', $content);
    echo "Downloaded";
}
