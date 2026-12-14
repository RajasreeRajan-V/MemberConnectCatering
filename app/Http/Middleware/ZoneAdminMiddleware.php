<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ZoneAdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('zone_admin');

        if (!$guard->check()) {
            return redirect()->route('zone-admin.login');
        }

        $user = $guard->user();

        if ($user->role !== 'zone_admin' || !$user->is_active) {
            $guard->logout();
            return redirect()->route('zone-admin.login')
                ->withErrors(['email' => $user->is_active ? 'Access denied.' : 'Your account has been deactivated.']);
        }

        $zoneAdmin = $user->zoneAdmin()->with('zone')->first();
        if (!$zoneAdmin || !$zoneAdmin->zone || !$zoneAdmin->zone->is_active) {
            $guard->logout();
            return redirect()->route('zone-admin.login')
                ->withErrors(['email' => 'Your assigned zone is inactive or unassigned.']);
        }

        Auth::shouldUse('zone_admin');

        View::share('rp', 'zone-admin.');
        View::share('panelLayout', 'zone-admin.layout');

        return $next($request);
    }
}
