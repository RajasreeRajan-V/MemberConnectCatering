<?php

namespace App\Http\Controllers\ZoneAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    protected string $guard = 'zone_admin';
    protected string $role  = 'zone_admin';

    public function showLogin()
    {
        if (Auth::guard($this->guard)->check()) {
            return redirect()->route('zone-admin.dashboard');
        }
        return view('zone-admin.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $credentials = [
            'email'    => $request->email,
            'password' => $request->password,
            'role'     => $this->role,
        ];

        if (!Auth::guard($this->guard)->attempt($credentials)) {
            return back()->withErrors(['email' => 'Invalid email or password.'])->withInput();
        }

        $user = Auth::guard($this->guard)->user();

        if (!$user->is_active) {
            Auth::guard($this->guard)->logout();
            return back()->withErrors(['email' => 'Your account has been deactivated.'])->withInput();
        }

        $zoneAdmin = $user->zoneAdmin()->with('zone')->first();
        if (!$zoneAdmin || !$zoneAdmin->zone || !$zoneAdmin->zone->is_active) {
            Auth::guard($this->guard)->logout();
            return back()->withErrors(['email' => 'Your assigned zone is inactive or unassigned.'])->withInput();
        }

        $request->session()->regenerate();
        return redirect()->route('zone-admin.dashboard');
    }
}
