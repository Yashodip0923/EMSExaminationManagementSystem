<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class TestRender extends Command
{
    protected $signature = 'test:render {url} {--guest}';

    public function handle()
    {
        if (!$this->option('guest')) {
            $user = User::first();
            if ($user) {
                Auth::login($user);
            }
        }

        $request = Request::create($this->argument('url'), 'GET');
        $response = app()->handle($request);
        
        $this->info("Status Code: " . $response->getStatusCode());
        echo substr($response->getContent(), 0, 1500) . "\n";
        
        if ($response->getStatusCode() == 500) {
            $this->error("500 ERROR CAUGHT!");
            file_put_contents('render_error_log.html', $response->getContent());
        }
    }
}
