<?php

namespace App\Http\Controllers\Bacenta\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BacentaAuthController extends Controller
{
    public function showLoginForm()
    {
        return view('bacenta.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);
        if (Auth::guard('bacenta')->attempt($credentials)) {
            // A browser must not retain administrator access after switching accounts.
            Auth::guard('sonta')->logout();
        Auth::guard('web')->logout();
            $request->session()->forget(['url.intended', 'auth.password_confirmed_at']);
            $request->session()->regenerate();

            return redirect()->route('bacenta.dashboard');
        }

        return back()->withErrors(['username' => 'Invalid credentials']);
    }

    public function logout(Request $request)
    {
        Auth::guard('bacenta')->logout();
        Auth::guard('sonta')->logout();
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('welcome');
    }
}

