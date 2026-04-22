<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\AuthorizedMachine;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class SecureMarksEntry
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        // Check for MFA verification in session
        if (!session('mfa_verified')) {
             return redirect()->route('admin.staff.mfa-verify', ['return_to' => $request->fullUrl()]);
        }

        // Check if machine is authorized (IP or Browser Token based)
        $ip = $request->ip();
        $token = $request->cookie('ems_device_token');

        $isAuthorized = AuthorizedMachine::where('user_id', $user->id)
            ->where('is_active', true)
            ->where('approval_status', 'approved')
            ->where(function($query) use ($ip, $token) {
                $query->where('ip_address', $ip);
                if ($token) {
                    $query->orWhere('browser_token', $token);
                }
            })
            ->exists();

        if (!$isAuthorized) {
            // Log this attempt
            if (method_exists($user, 'logActivity')) {
                $user->logActivity('unauthorized_machine_attempt', [
                    'ip' => $ip,
                    'browser_token' => $token ? Str::limit($token, 10) : 'none',
                    'ua' => $request->userAgent()
                ]);
            }
            
            abort(403, "Access Denied: Your current hardware/browser identity is NOT registered or approved for Marks Entry. (Node ID: {$ip})");
        }

        return $next($request);
    }
}
