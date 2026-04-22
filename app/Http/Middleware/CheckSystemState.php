<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSystemState
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Fix for Livewire sending 'undefined' as socket ID before Echo stabilizes
        if ($request->header('X-Socket-ID') === 'undefined') {
            $request->headers->remove('X-Socket-ID');
        }

        $isAdmin = auth()->check() && auth()->user()->isAdmin();
        $isExemptLivewire = $request->hasHeader('X-Livewire') && 
                           (str_contains($request->header('Referer'), '/login') || 
                            str_contains($request->header('Referer'), '/maintenance') ||
                            str_contains($request->header('Referer'), '/register'));

        // Skip for admin or if it's the maintenance/login page (to avoid loops)
        if ($isAdmin || 
            $request->is('maintenance') || 
            $request->is('login') || 
            $request->is('logout') || 
            $request->is('register') || 
            $request->is('livewire/livewire.js') || 
            $request->is('livewire/livewire.min.js.map') ||
            $request->is('livewire/update') ||
            $isExemptLivewire) {
            return $next($request);
        }

        $maintenanceMode = \App\Models\GlobalSetting::get('maintenance_mode', 'off');
        $maintenanceUntil = \App\Models\GlobalSetting::get('maintenance_until');

        if ($maintenanceMode === 'on') {
            // Check if time has passed for time-based maintenance
            if ($maintenanceUntil && now()->greaterThan($maintenanceUntil)) {
                \App\Models\GlobalSetting::set('maintenance_mode', 'off');
                return $next($request);
            }
            
            return response()->view('maintenance', ['until' => $maintenanceUntil], 503);
        }

        if (\App\Models\GlobalSetting::get('site_construction_mode', false)) {
            return response()->view('construction', [], 503);
        }

        return $next($request);
    }
}
