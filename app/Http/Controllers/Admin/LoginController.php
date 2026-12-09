<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    protected string $guard = 'super_admin';
    protected string $role  = 'super_admin';

    public function showLogin()
    {
        if (Auth::guard($this->guard)->check()) {
            return redirect()->route('admin.dashboard');
        }
        return view('admin.login');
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
            'role'     => $this->role,   // wrong-role users can never log in here
        ];

        if (!Auth::guard($this->guard)->attempt($credentials)) {
            return back()->withErrors(['email' => 'Invalid email or password.'])->withInput();
        }

        if (!Auth::guard($this->guard)->user()->is_active) {
            Auth::guard($this->guard)->logout();
            return back()->withErrors(['email' => 'Your account has been deactivated.'])->withInput();
        }

        $request->session()->regenerate();
        return redirect()->route('admin.dashboard');
    }
}