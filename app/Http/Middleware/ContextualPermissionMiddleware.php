<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ContextualPermissionMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        // Ensure active role is set in session from the database default if missing
        if (!session()->has('active_role_id') && auth()->user()->default_role_id) {
            session(['active_role_id' => auth()->user()->default_role_id]);
        }

        if (!auth()->user()->hasPermissionTo($permission)) {
            abort(403, "Your current active role does not have permission to access this resource. Please switch your role context if necessary.");
        }

        return $next($request);
    }
}
